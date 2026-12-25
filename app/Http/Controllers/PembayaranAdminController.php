<?php

namespace App\Http\Controllers;

use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\StatusTagihanMahasiswa;
use App\Models\AuditLog;
use App\Models\LinimasaPengajuan;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\TagihanMahasiswa;
use App\Notifications\PerluRevisi;
use App\Services\BerkasService;
use App\Services\PembayaranEksporService;
use App\Services\PembayaranLayananService;
use App\Support\LencanaMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PembayaranAdminController extends Controller
{
    /**
     * Kode layanan yang difokuskan pada menu verifikasi pembayaran.
     *
     * @var list<string>
     */
    public const KODE_LAYANAN_FOKUS = PembayaranLayananService::KODE_LAYANAN_FOKUS;

    public function __construct(
        protected PembayaranLayananService $pembayaranService,
        protected PembayaranEksporService $pembayaranEksporService,
    ) {}

    /**
     * Tampilkan antrean dan rekapitulasi verifikasi bukti pembayaran layanan administrasi
     * serta antrean Tagihan Praktikum/Skripsi.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user || ! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            abort(403, 'Akses ditolak. Anda tidak berwenang mengakses antrean pembayaran.');
        }

        $sumber = $request->input('sumber', 'layanan');
        if (! in_array($sumber, ['layanan', 'tagihan'], true)) {
            $sumber = 'layanan';
        }

        $statusFilter = (string) $request->input('status', 'semua');
        if (! in_array($statusFilter, ['semua', 'menunggu', 'lunas', 'ditolak'], true)) {
            $statusFilter = 'semua';
        }

        $layananFilter = (string) $request->input('layanan', 'semua');
        if (! in_array($layananFilter, ['semua', 'cuti', 'aktif_kembali', 'remedial', 'yudisium'], true)) {
            $layananFilter = 'semua';
        }

        $cari = (string) $request->input('q', '');

        $query = $this->pembayaranService->queryDasar();
        $this->pembayaranService->terapkanFilter($query, [
            'q' => $cari,
            'layanan' => $layananFilter,
            'status' => $statusFilter,
        ]);

        $daftarPengajuan = $query->latest()->paginate(15)->withQueryString();

        // Statistik keseluruhan layanan pembayaran (Cuti, Aktif Kembali, Remedial & Yudisium)
        $semuaPengajuanBayar = $this->pembayaranService->queryDasar()->get();

        $menungguCount = 0;
        $lunasCount = 0;
        $ditolakCount = 0;
        $nominalLunasTotal = 0;

        foreach ($semuaPengajuanBayar as $p) {
            $statusBayar = $this->pembayaranService->statusBayar($p);
            $nominal = $this->pembayaranService->nominalPembayaran($p);

            if ($statusBayar === 'lunas') {
                $lunasCount++;
                $nominalLunasTotal += $nominal;
            } elseif ($statusBayar === 'ditolak') {
                $ditolakCount++;
            } else {
                $menungguCount++;
            }
        }

        // Statistik + antrean Tagihan Praktikum / Skripsi
        $tagihanMenungguCount = 0;
        $tagihanLunasCount = 0;
        $tagihanNominalLunas = 0;
        $antreanTagihan = collect();

        if (Schema::hasTable('tagihan_mahasiswa')) {
            $tagihanMenungguCount = TagihanMahasiswa::query()
                ->where('status', StatusTagihanMahasiswa::MenungguVerifikasi->value)
                ->count();
            $tagihanLunasCount = TagihanMahasiswa::query()
                ->where('status', StatusTagihanMahasiswa::Lunas->value)
                ->count();
            $tagihanNominalLunas = (int) TagihanMahasiswa::query()
                ->where('status', StatusTagihanMahasiswa::Lunas->value)
                ->sum('nominal_total');

            $antreanTagihan = TagihanMahasiswa::query()
                ->with(['tagihan.periode', 'tagihanProdi.prodi', 'user.profilMahasiswa'])
                ->whereIn('status', [
                    StatusTagihanMahasiswa::MenungguVerifikasi->value,
                    StatusTagihanMahasiswa::PerluRevisi->value,
                ])
                ->when($request->filled('q'), function ($q) use ($cari): void {
                    $cariBersih = trim($cari);
                    $q->whereHas('user', function ($u) use ($cariBersih): void {
                        $u->where('nama', 'like', "%{$cariBersih}%")
                            ->orWhereHas('profilMahasiswa', fn ($m) => $m->where('nim', 'like', "%{$cariBersih}%"));
                    });
                })
                ->orderByRaw("CASE WHEN status = 'menunggu_verifikasi' THEN 0 ELSE 1 END")
                ->orderByDesc('diajukan_pada')
                ->limit(20)
                ->get();
        }

        return view('dasbor.admin-fakultas.pembayaran', [
            'daftarPengajuan' => $daftarPengajuan,
            'pembayaranService' => $this->pembayaranService,
            'menungguCount' => $menungguCount + $tagihanMenungguCount,
            'lunasCount' => $lunasCount + $tagihanLunasCount,
            'ditolakCount' => $ditolakCount,
            'nominalLunasTotal' => $nominalLunasTotal + $tagihanNominalLunas,
            'menungguLayananCount' => $menungguCount,
            'menungguTagihanCount' => $tagihanMenungguCount,
            'antreanTagihan' => $antreanTagihan,
            'sumber' => $sumber,
            'statusFilter' => $statusFilter,
            'layananFilter' => $layananFilter,
            'cari' => $cari,
        ]);
    }

    /**
     * Konfirmasi pembayaran telah lunas oleh Admin Fakultas / Super Admin beserta pencatatan nominal masuk.
     */
    public function verifikasi(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            abort(403, 'Akses ditolak.');
        }

        if ($pengajuan->adalahDrafAtauDibatalkan()) {
            abort(403, 'Pengajuan berstatus Draf atau Dibatalkan tidak dapat diverifikasi pembayarannya.');
        }

        if (! $this->pembayaranService->apakahLayananBerbayar($pengajuan)) {
            abort(403, 'Layanan pada pengajuan ini bukan layanan berbayar.');
        }

        $pengajuan->loadMissing(['layanan', 'statusPersyaratan.persyaratan']);
        $nominalBawaan = $this->pembayaranService->nominalPembayaran($pengajuan);
        $wajibNominal = $this->pembayaranService->apakahNominalWajibPadaVerifikasi(
            $pengajuan,
            $request->exists('nominal_bayar')
        );

        $inputDisiapkan = $request->all();
        if (array_key_exists('nominal_bayar', $inputDisiapkan)) {
            $inputDisiapkan['nominal_bayar'] = $this->pembayaranService->normalisasiInputNominal($inputDisiapkan['nominal_bayar']);
        }

        $aturanNominal = $wajibNominal
            ? ['required', 'integer', 'min:1', 'max:1000000000']
            : ['nullable', 'integer', 'min:1', 'max:1000000000'];

        $validated = Validator::make($inputDisiapkan, [
            'nominal_bayar' => $aturanNominal,
            'catatan_pembayaran' => ['nullable', 'string', 'max:500'],
        ], [
            'nominal_bayar.required' => 'Nominal uang masuk wajib diisi sebelum mengonfirmasi verifikasi pembayaran.',
            'nominal_bayar.integer' => 'Nominal uang masuk harus berupa angka bulat dalam Rupiah.',
            'nominal_bayar.min' => 'Nominal uang masuk minimal Rp 1.',
            'nominal_bayar.max' => 'Nominal uang masuk melebihi batas maksimal yang diizinkan.',
            'catatan_pembayaran.max' => 'Catatan verifikasi maksimal 500 karakter.',
        ])->validate();

        $nominalInput = isset($validated['nominal_bayar'])
            ? (int) $validated['nominal_bayar']
            : ($nominalBawaan > 0 ? $nominalBawaan : null);

        $nominalTersimpan = $this->pembayaranService->verifikasiLunas(
            $pengajuan,
            $user,
            $nominalInput,
            $validated['catatan_pembayaran'] ?? null
        );

        $nominalFormatted = number_format($nominalTersimpan, 0, ',', '.');

        return back()->with(
            'sukses',
            "Pembayaran {$this->pembayaranService->labelSumberDana($pengajuan)} untuk tiket {$pengajuan->nomor_tiket} sebesar Rp {$nominalFormatted} berhasil diverifikasi lunas."
        );
    }

    /**
     * Input atau perbarui nominal uang masuk pada pembayaran yang sudah berstatus Lunas Sah.
     */
    public function perbaruiNominal(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            abort(403, 'Akses ditolak.');
        }

        if ($pengajuan->adalahDrafAtauDibatalkan()) {
            abort(403, 'Pengajuan berstatus Draf atau Dibatalkan tidak dapat diperbarui nominal pembayarannya.');
        }

        if (! $this->pembayaranService->apakahLayananBerbayar($pengajuan)) {
            abort(403, 'Layanan pada pengajuan ini bukan layanan berbayar.');
        }

        $pengajuan->loadMissing(['layanan', 'statusPersyaratan.persyaratan']);
        if ($this->pembayaranService->statusBayar($pengajuan) !== 'lunas') {
            abort(403, 'Pembaruan nominal hanya tersedia untuk pembayaran yang sudah berstatus Lunas Sah.');
        }

        $nominalLama = $this->pembayaranService->nominalPembayaran($pengajuan);
        $inputDisiapkan = $request->all();
        if (array_key_exists('nominal_bayar', $inputDisiapkan)) {
            $inputDisiapkan['nominal_bayar'] = $this->pembayaranService->normalisasiInputNominal($inputDisiapkan['nominal_bayar']);
        }

        $validated = Validator::make($inputDisiapkan, [
            'nominal_bayar' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'alasan_koreksi' => $nominalLama > 0
                ? ['required', 'string', 'min:5', 'max:500']
                : ['nullable', 'string', 'max:500'],
            'catatan_pembayaran' => ['nullable', 'string', 'max:500'],
        ], [
            'nominal_bayar.required' => 'Nominal uang masuk wajib diisi.',
            'nominal_bayar.integer' => 'Nominal uang masuk harus berupa angka bulat dalam Rupiah.',
            'nominal_bayar.min' => 'Nominal uang masuk minimal Rp 1.',
            'nominal_bayar.max' => 'Nominal uang masuk melebihi batas maksimal yang diizinkan.',
            'alasan_koreksi.required' => 'Alasan perubahan nominal wajib diisi untuk audit keuangan.',
            'alasan_koreksi.min' => 'Alasan perubahan nominal minimal 5 karakter.',
        ])->validate();

        $nominalBaru = (int) $validated['nominal_bayar'];

        $this->pembayaranService->perbaruiNominal(
            $pengajuan,
            $user,
            $nominalBaru,
            $validated['alasan_koreksi'] ?? null,
            $validated['catatan_pembayaran'] ?? null
        );

        $nominalFormatted = number_format($nominalBaru, 0, ',', '.');

        return back()->with(
            'sukses',
            "Nominal pembayaran tiket {$pengajuan->nomor_tiket} berhasil disimpan sebesar Rp {$nominalFormatted}."
        );
    }

    /**
     * Tolak bukti pembayaran dan minta unggah ulang dengan alasan wajib.
     */
    public function tolak(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            abort(403, 'Akses ditolak.');
        }

        if ($pengajuan->adalahDrafAtauDibatalkan()) {
            abort(403, 'Pengajuan berstatus Draf atau Dibatalkan tidak dapat ditolak pembayarannya.');
        }

        if (in_array($pengajuan->status, [StatusPengajuan::Diterbitkan, StatusPengajuan::Selesai], true) || $pengajuan->dokumenSah()->exists()) {
            abort(403, 'Pengajuan yang dokumen resminya sudah diterbitkan tidak dapat ditolak pembayarannya.');
        }

        if (! $this->pembayaranService->apakahLayananBerbayar($pengajuan)) {
            abort(403, 'Layanan pada pengajuan ini bukan layanan berbayar.');
        }

        $request->validate([
            'alasan_penolakan' => 'required|string|min:5|max:500',
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan bukti pembayaran wajib diisi.',
            'alasan_penolakan.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $pengajuan->loadMissing(['layanan.persyaratan', 'statusPersyaratan.persyaratan', 'user']);
        $alasan = $request->input('alasan_penolakan');
        $statusBayar = $this->pembayaranService->temukanStatusSyaratBayar($pengajuan);
        if ($statusBayar) {
            $statusBayar->update([
                'status' => StatusPersyaratan::Ditolak,
                'catatan_revisi' => $alasan,
                'diverifikasi_oleh' => $user->id,
                'diverifikasi_pada' => now(),
            ]);
        } else {
            $persyaratanBayar = $pengajuan->layanan?->persyaratan
                ?->first(fn (PersyaratanLayanan $p): bool => str_contains($p->kode_slot ?? '', 'bayar'));

            if ($persyaratanBayar) {
                StatusPersyaratanPengajuan::updateOrCreate(
                    [
                        'pengajuan_id' => $pengajuan->id,
                        'persyaratan_id' => $persyaratanBayar->id,
                    ],
                    [
                        'status' => StatusPersyaratan::Ditolak,
                        'catatan_revisi' => $alasan,
                        'diverifikasi_oleh' => $user->id,
                        'diverifikasi_pada' => now(),
                    ]
                );
            }
        }

        $statusDari = $pengajuan->status->value;
        if (in_array($pengajuan->status, [StatusPengajuan::Diajukan, StatusPengajuan::DalamVerifikasi, StatusPengajuan::Disetujui], true)) {
            $pengajuan->status = StatusPengajuan::PerluRevisi;
            $pengajuan->langkah_saat_ini = 'verifikasi_admin';
            $pengajuan->alasan_penolakan = $alasan;
            $pengajuan->diproses_oleh = null;
            $pengajuan->diproses_pada = null;
            $pengajuan->disetujui_oleh = null;
            $pengajuan->disetujui_pada = null;
            $pengajuan->save();

            app(BerkasService::class)->tandaiBerkasPengajuanDikembalikan($pengajuan);
        }
        $statusKe = $pengajuan->status->value;

        $peranPelaku = $user->punyaPeran(PeranKode::SuperAdmin)
            ? PeranKode::SuperAdmin->value
            : PeranKode::AdminFakultas->value;
        $sumberDana = $this->pembayaranService->labelSumberDana($pengajuan);

        LinimasaPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'pelaku_id' => $user->id,
            'peran_pelaku' => $peranPelaku,
            'aksi' => 'Tolak Pembayaran',
            'status_dari' => $statusDari,
            'status_ke' => $statusKe,
            'catatan' => "Bukti pembayaran {$sumberDana} ditolak: {$alasan}. Pemohon diminta mengunggah ulang bukti transfer valid.",
            'created_at' => now(),
        ]);

        AuditLog::catat(
            'tolak_bukti_pembayaran',
            'pengajuan',
            (string) $pengajuan->id,
            [
                'nomor_tiket' => $pengajuan->nomor_tiket,
                'sumber_dana' => $sumberDana,
                'alasan' => $alasan,
            ],
            $user
        );

        if ($pengajuan->user) {
            $pengajuan->user->notify(new PerluRevisi($pengajuan, "Bukti pembayaran {$sumberDana} ditolak: {$alasan}"));
            LencanaMenu::bersihkanUntukUser($pengajuan->user);
        }

        LencanaMenu::bersihkanStafAdministrasi();

        return back()->with('sukses', "Bukti pembayaran tiket {$pengajuan->nomor_tiket} ditolak dan pemohon diminta melakukan revisi.");
    }

    /**
     * Ekspor rekapitulasi pembayaran beserta label sumber dana dalam format Excel (.xlsx).
     */
    public function ekspor(Request $request): Response
    {
        $user = $request->user();
        if (! $user || ! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            abort(403, 'Akses ditolak.');
        }

        $scope = (string) $request->input('scope', PembayaranEksporService::SCOPE_SEMUA);
        $filter = [
            'q' => $request->input('q'),
            'status' => $request->input('status', 'semua'),
            'layanan' => $request->input('layanan', 'semua'),
        ];

        $binaryXlsx = $this->pembayaranEksporService->eksporXlsx($user, $scope, $filter);
        $prefix = match ($scope) {
            PembayaranEksporService::SCOPE_CUTI => 'rekap_pembayaran_cuti_akademik_',
            PembayaranEksporService::SCOPE_AKTIF_KEMBALI => 'rekap_pembayaran_aktif_kembali_',
            PembayaranEksporService::SCOPE_REMEDIAL => 'rekap_pembayaran_remedial_',
            PembayaranEksporService::SCOPE_YUDISIUM => 'rekap_pembayaran_yudisium_',
            PembayaranEksporService::SCOPE_LAYANAN => 'rekap_pembayaran_layanan_',
            PembayaranEksporService::SCOPE_TAGIHAN => 'rekap_pembayaran_tagihan_',
            default => 'rekap_pembayaran_sumber_dana_',
        };
        $filename = $prefix.now('Asia/Makassar')->format('Ymd_His').'.xlsx';

        return response($binaryXlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
