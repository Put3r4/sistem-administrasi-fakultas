<?php

namespace App\Http\Controllers;

use App\Enums\JenisBerkas;
use App\Enums\KelasBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\TahapYudisium;
use App\Enums\TipeKolom;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\KolomLayanan;
use App\Models\Layanan;
use App\Models\LinimasaPengajuan;
use App\Models\Ormawa;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\StatusPersyaratanPengajuan;
use App\Services\BerkasService;
use App\Services\CutiMahasiswaService;
use App\Services\NormalisasiService;
use App\Services\PembayaranLayananService;
use App\Services\PenerbitanService;
use App\Services\PengajuanService;
use App\Services\PengaturanService;
use App\Services\PersetujuanTtdLuarService;
use App\Services\RemedialService;
use App\Services\TransisiStatusService;
use App\Services\YudisiumService;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AntreanVerifikasiController extends Controller
{
    public function __construct(
        protected TransisiStatusService $transisiStatusService,
        protected PenerbitanService $penerbitanService
    ) {}

    /**
     * Tampilkan daftar antrean verifikasi permohonan fakultas.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin, PeranKode::Dekan, PeranKode::WakilDekan])) {
            abort(403, 'Akses antrean verifikasi hanya untuk staf Tata Usaha dan Pimpinan Fakultas.');
        }

        $layananId = $request->query('layanan_id');
        $status = $request->query('status', 'antrean');
        $cari = $request->query('q');

        $query = Pengajuan::with(['user.profilMahasiswa.prodi', 'user.profilDosen.prodi', 'layanan', 'diprosesOleh'])
            ->bukanDrafAtauDibatalkan()
            ->latest();

        if ($layananId && $layananId !== 'semua') {
            $query->where('layanan_id', $layananId);
        }

        if ($status === 'antrean') {
            $query->where(function ($q) {
                $q->whereIn('status', [
                    StatusPengajuan::Diajukan,
                    StatusPengajuan::DalamVerifikasi,
                    StatusPengajuan::MenungguKonfirmasiAkhir,
                ])->orWhere(function ($sub) {
                    $sub->where('status', StatusPengajuan::Disetujui)
                        ->whereHas('layanan', fn ($lq) => $lq->where('kerangka_pdf', '!=', 'tanpa_dokumen'))
                        ->whereDoesntHave('dokumenTerbitAktif');
                });
            });
        } elseif ($status === 'Ditolak') {
            $query->whereIn('status', [
                StatusPengajuan::Ditolak,
                StatusPengajuan::PerluRevisi,
            ]);
        } elseif ($status && $status !== 'semua') {
            $query->where('status', $status);
        }

        if ($cari) {
            $query->where(function ($q) use ($cari) {
                $q->where('nomor_tiket', 'like', "%{$cari}%")
                    ->orWhereHas('user', function ($uq) use ($cari) {
                        $uq->where('nama', 'like', "%{$cari}%")
                            ->orWhereHas('profilMahasiswa', fn ($pq) => $pq->where('nim', 'like', "%{$cari}%"))
                            ->orWhereHas('profilDosen', fn ($dq) => $dq->where('nidn', 'like', "%{$cari}%"));
                    })
                    ->orWhereHas('layanan', function ($lq) use ($cari) {
                        $lq->where('nama', 'like', "%{$cari}%");
                    });
            });
        }

        $daftarAntrean = $query->paginate(15)->withQueryString();

        $statistik = [
            'menunggu' => Pengajuan::whereIn('status', [StatusPengajuan::Diajukan, StatusPengajuan::MenungguKonfirmasiAkhir])->count(),
            'sedang_proses' => Pengajuan::whereIn('status', [StatusPengajuan::DalamVerifikasi, StatusPengajuan::MenungguTtdLuar])->count(),
            'perlu_revisi' => Pengajuan::whereIn('status', [StatusPengajuan::Ditolak, StatusPengajuan::PerluRevisi])->count(),
            'diterbitkan' => Pengajuan::whereIn('status', [StatusPengajuan::Diterbitkan, StatusPengajuan::Selesai])->count(),
        ];

        $daftarLayanan = Layanan::where('is_active', true)->orderBy('urutan')->get();

        return view('dasbor.admin-fakultas.antrean', [
            'daftarAntrean' => $daftarAntrean,
            'statistik' => $statistik,
            'daftarLayanan' => $daftarLayanan,
            'statusAktif' => $status,
            'layananDipilih' => $layananId ?? 'semua',
            'kataKunci' => $cari,
        ]);
    }

    /**
     * Pastikan pengajuan bukan berstatus Draf atau Dibatalkan sebelum diproses pada antrean verifikasi.
     */
    protected function pastikanBisaDiverifikasi(Pengajuan $pengajuan): void
    {
        if ($pengajuan->adalahDrafAtauDibatalkan()) {
            abort(403, 'Pengajuan berstatus Draf atau Dibatalkan tidak tersedia pada antrean verifikasi.');
        }
    }

    /**
     * Tampilkan detail pemeriksaan permohonan antrean verifikasi.
     */
    public function show(Pengajuan $pengajuan): View
    {
        $user = Auth::user();
        abort_unless(
            $user && $user->punyaPeran([
                PeranKode::AdminFakultas,
                PeranKode::SuperAdmin,
                PeranKode::Dekan,
                PeranKode::WakilDekan,
            ]),
            403,
            'Anda tidak memiliki wewenang untuk membuka halaman antrean verifikasi staf.'
        );
        $this->pastikanBisaDiverifikasi($pengajuan);
        Gate::authorize('view', $pengajuan);

        // Jika status masih Diajukan, otomatis kunci atau tandai Dalam Verifikasi
        if ($pengajuan->status === StatusPengajuan::Diajukan && $user->punyaPeran(PeranKode::AdminFakultas)) {
            $pengajuan = $this->transisiStatusService->mulaiVerifikasi($pengajuan, $user);
        }

        $pengajuan->load([
            'user.profilMahasiswa.prodi',
            'user.profilDosen.prodi',
            'layanan.kolom' => fn ($q) => $q->orderBy('urutan'),
            'layanan.persyaratan' => fn ($q) => $q->orderBy('urutan'),
            'pengajuanSebelumnya',
            'statusPersyaratan.persyaratan',
            'berkas.persyaratan',
            'berkas.diunggahOleh',
            'anggotaKelompok',
            'linimasa.pelaku',
            'catatanInternal.user',
            'dokumen.dibatalkanOleh',
            'dokumenSah',
            'dokumenSahSemua.berkas',
            'dokumenTerbitAktif.berkas',
            'dokumenTerbitAktifSemua.berkas',
            'dokumenKwitansi',
            'diprosesOleh',
            'ditolakOleh',
            'yudisium.dokumenPersetujuan',
        ]);

        $kolomIsianEditable = $this->kolomIsianBolehDieditAdmin($pengajuan);
        $layananBerYth = $this->layananBerYth($pengajuan->layanan?->kode);
        $bolehKoreksiIsian = $this->bolehKoreksiIsianFormulir($pengajuan, Auth::user());
        $slotBolehDigantiAdmin = ($pengajuan->layanan?->persyaratan ?? collect())
            ->mapWithKeys(fn (PersyaratanLayanan $syarat): array => [
                $syarat->id => $this->bolehGantiBerkasSlotAdmin($pengajuan, $syarat, Auth::user()),
            ])
            ->all();
        $ormawaTerkait = null;
        if ($pengajuan->layanan?->kode === 'sk-ormawa' || $pengajuan->layanan?->slug === 'sk-ormawa') {
            $ormawaTerkait = Ormawa::query()
                ->where('pengajuan_terakhir_id', $pengajuan->id)
                ->orWhereHas('riwayat', fn ($q) => $q->where('pengajuan_id', $pengajuan->id))
                ->first();
        }
        $laporanTurnitin = $pengajuan->layanan?->kode === '13'
            ? $pengajuan->resolusiLaporanTurnitin()
            : ['aktif' => null, 'riwayat' => collect()];
        $slotLaporanAdmin = $pengajuan->layanan?->persyaratan
            ->first(fn (PersyaratanLayanan $syarat): bool => $syarat->kelas_berkas === KelasBerkas::Admin);
        $ukuranMaksLaporanTurnitinMb = max(1, (int) ($slotLaporanAdmin?->ukuran_maks_mb ?? KelasBerkas::Admin->ukuranMaksMb()));

        $pembayaranService = app(PembayaranLayananService::class);
        $infoPembayaran = null;
        if ($pembayaranService->apakahLayananBerbayar($pengajuan)) {
            $berkasBayar = $pembayaranService->berkasBayar($pengajuan);
            $dokKwitansi = $pengajuan->dokumenKwitansi?->isSah() ? $pengajuan->dokumenKwitansi : null;
            $nominalBayar = $pembayaranService->nominalPembayaran($pengajuan);
            $rincianTarif = null;

            if ($pengajuan->adalahLayananRemedial()) {
                $totalSksRem = $pembayaranService->totalSksRemedial($pengajuan);
                $tarifSksRem = $pembayaranService->tarifPerSksRemedial($pengajuan);
                if ($totalSksRem > 0) {
                    $rincianTarif = "{$totalSksRem} SKS × Rp ".number_format($tarifSksRem, 0, ',', '.');
                }
            } elseif ($pengajuan->layanan?->kode === '10' || $pengajuan->layanan?->slug === 'cuti-akademik') {
                $durasiCuti = $pembayaranService->durasiSemesterCuti($pengajuan);
                $tarifCuti = $pembayaranService->tarifPerSemesterCuti($pengajuan);
                $prodiCuti = $pengajuan->user?->profilMahasiswa?->prodi?->nama ?? ($pengajuan->snapshot_data['pemohon']['prodi'] ?? '');
                $rincianTarif = "{$durasiCuti} Semester × Rp ".number_format($tarifCuti, 0, ',', '.').($prodiCuti !== '' ? " ({$prodiCuti})" : '');
            }

            $infoPembayaran = [
                'sumber_dana' => $pembayaranService->labelSumberDana($pengajuan),
                'status' => $pembayaranService->statusBayar($pengajuan),
                'nominal' => $nominalBayar,
                'rincian_tarif' => $rincianTarif,
                'rekening_tujuan' => $pembayaranService->rekeningTujuanTampil($pengajuan),
                'berkas_url' => $berkasBayar ? route('berkas.lihat', $berkasBayar->id) : null,
                'kwitansi' => $dokKwitansi,
            ];
        }

        $ttdLuarService = app(PersetujuanTtdLuarService::class);
        $butuhTtdLuar = $pengajuan->butuhAlurTtdLuar();
        $riwayatCutiSistem = null;
        if ($pengajuan->layanan?->kode === '10' || $pengajuan->layanan?->slug === 'cuti-akademik') {
            $riwayatSnapshot = $pengajuan->snapshot_data['riwayat_cuti_sistem'] ?? null;
            $riwayatCutiSistem = is_array($riwayatSnapshot)
                ? $riwayatSnapshot
                : ($pengajuan->user !== null
                    ? app(CutiMahasiswaService::class)->ringkasanRiwayatCutiOtomatis($pengajuan->user, $pengajuan->id)
                    : null);
        }

        return view('dasbor.admin-fakultas.detail-antrean', [
            'pengajuan' => $pengajuan,
            'layanan' => $pengajuan->layanan,
            'infoPembayaran' => $infoPembayaran,
            'ormawaTerkait' => $ormawaTerkait,
            'riwayatCutiSistem' => $riwayatCutiSistem,
            'butuhTtdLuar' => $butuhTtdLuar,
            'konfigTtdLuar' => $butuhTtdLuar ? $ttdLuarService->konfigurasiAlur($pengajuan) : null,
            'dataTtdLuar' => $butuhTtdLuar ? $ttdLuarService->dataPengesahan($pengajuan) : [],
            'syaratScanTtdLuar' => $butuhTtdLuar ? $ttdLuarService->persyaratanPascaPersetujuanUtama($pengajuan) : null,
            'berkasScanTtdLuar' => $butuhTtdLuar ? $ttdLuarService->berkasScanAktif($pengajuan) : null,
            'pengesahanInternalTtdLuarLengkap' => $butuhTtdLuar ? $ttdLuarService->pengesahanInternalLengkap($pengajuan) : true,
            'bisaSahkanPaTtdLuar' => $butuhTtdLuar && $ttdLuarService->bolehSahkanDosenPa(Auth::user(), $pengajuan),
            'bisaSahkanKaprodiTtdLuar' => $butuhTtdLuar && $ttdLuarService->bolehSahkanKaprodi(Auth::user(), $pengajuan),
            'statusPersyaratan' => $pengajuan->statusPersyaratan->keyBy('persyaratan_id'),
            'berkasAktif' => $pengajuan->berkas->where('aktif', true)->keyBy('persyaratan_id'),
            'berkasPerSlot' => $pengajuan->berkas
                ->whereNotNull('persyaratan_id')
                ->groupBy('persyaratan_id')
                ->map(static fn ($grup) => BerkasService::ringkasDuaVersiSlot($grup)['daftar']),
            'laporanTurnitinAktif' => $laporanTurnitin['aktif'],
            'riwayatLaporanTurnitin' => $laporanTurnitin['riwayat'],
            'ukuranMaksLaporanTurnitinMb' => $ukuranMaksLaporanTurnitinMb,
            'rincianForm' => $pengajuan->rincianFormUntukTampilan([
                'nama',
                'nim',
                'prodi',
                'semester',
                'tahun_akademik',
                'anggota_kelompok',
                'kontak_simpan',
                'kontak_cetak',
                'whatsapp_simpan',
                'whatsapp_cetak',
            ]),
            'kolomIsianEditable' => $kolomIsianEditable,
            'layananBerYth' => $layananBerYth,
            'slotBolehDigantiAdmin' => $slotBolehDigantiAdmin,
            'bisaEditIsianFormulir' => $bolehKoreksiIsian
                && ($kolomIsianEditable->isNotEmpty() || $layananBerYth),
        ]);
    }

    /**
     * Tentukan apakah Admin Fakultas / Super Admin boleh mengganti berkas pada slot tertentu.
     */
    protected function bolehGantiBerkasSlotAdmin(Pengajuan $pengajuan, PersyaratanLayanan $persyaratan, mixed $user): bool
    {
        if (! $user || ! method_exists($user, 'punyaPeran')) {
            return false;
        }

        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin])) {
            return false;
        }

        if (! in_array($pengajuan->status, [
            StatusPengajuan::Diajukan,
            StatusPengajuan::DalamVerifikasi,
            StatusPengajuan::PerluRevisi,
        ], true)) {
            return false;
        }

        if ($pengajuan->dokumenTerbitAktif()->exists()) {
            return false;
        }

        if ((int) $persyaratan->layanan_id !== (int) $pengajuan->layanan_id) {
            return false;
        }

        if ($persyaratan->kelas_berkas === KelasBerkas::Admin) {
            return false;
        }

        if ($persyaratan->kode_slot === YudisiumService::KODE_SLOT_SURAT_PERSETUJUAN) {
            return false;
        }

        if ($persyaratan->kode_slot === YudisiumService::KODE_SLOT_TRANSKRIP_PA) {
            $pengajuan->loadMissing('yudisium');
            $yudisium = $pengajuan->yudisium;
            if (
                $yudisium
                && (
                    $yudisium->status_pa === 'Disetujui'
                    || $yudisium->status_kaprodi === 'Disetujui'
                    || $yudisium->tahap === TahapYudisium::SiapDiajukan
                )
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Ganti berkas persyaratan pengajuan secara manual oleh Admin Fakultas / Super Admin dengan kunci aman.
     */
    public function gantiBerkas(
        Request $request,
        Pengajuan $pengajuan,
        PersyaratanLayanan $persyaratan,
        BerkasService $berkasService
    ): RedirectResponse {
        $this->pastikanBisaDiverifikasi($pengajuan);
        $user = Auth::user();

        if (! $user || ! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin])) {
            abort(403, 'Hanya Admin Fakultas atau Super Admin yang dapat mengganti berkas persyaratan pengajuan.');
        }

        if (! $this->bolehGantiBerkasSlotAdmin($pengajuan, $persyaratan, $user)) {
            abort(403, 'Slot berkas ini terkunci atau pengajuan sudah disetujui / diterbitkan sehingga berkas tidak dapat diganti.');
        }

        $validated = $request->validate([
            'berkas' => ['required', 'file'],
            'alasan_penggantian' => ['nullable', 'string', 'max:500'],
        ], [
            'berkas.required' => 'Pilih berkas pengganti terlebih dahulu.',
            'berkas.file' => 'Berkas pengganti tidak valid.',
            'alasan_penggantian.max' => 'Alasan penggantian maksimal 500 karakter.',
        ]);

        $alasan = trim((string) ($validated['alasan_penggantian'] ?? ''));

        $berkasBaru = $berkasService->simpanBerkasPengajuan(
            file: $request->file('berkas'),
            persyaratan: $persyaratan,
            pengajuan: $pengajuan,
            pengunggah: $user,
            metadataTambahan: [
                'diganti_oleh_staf' => true,
                'diganti_oleh_id' => (int) $user->id,
                'alasan_penggantian' => $alasan !== '' ? $alasan : null,
            ],
        );

        DB::transaction(function () use ($pengajuan, $persyaratan, $berkasBaru, $user, $alasan): void {
            $statusSlot = StatusPersyaratanPengajuan::query()
                ->where('pengajuan_id', $pengajuan->id)
                ->where('persyaratan_id', $persyaratan->id)
                ->first();

            if ($statusSlot && $statusSlot->status === StatusPersyaratan::Ditolak) {
                $statusSlot->update([
                    'status' => StatusPersyaratan::Menunggu,
                    'catatan_revisi' => null,
                    'diverifikasi_oleh' => $user->id,
                    'diverifikasi_pada' => now(),
                ]);
            }

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => $pengajuan->status->value,
                'status_ke' => $pengajuan->status->value,
                'pelaku_id' => $user->id,
                'peran_pelaku' => $this->kodePeranPelaku($user),
                'aksi' => 'Ganti Berkas oleh Staf',
                'catatan' => "Berkas pada slot {$persyaratan->nama_persyaratan} diganti menjadi {$berkasBaru->nama_asli} (versi {$berkasBaru->versi})."
                    .($alasan !== '' ? " Alasan: {$alasan}" : ''),
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'ganti_berkas_pengajuan_admin',
                'pengajuan',
                (string) $pengajuan->id,
                [
                    'nomor_tiket' => $pengajuan->nomor_tiket,
                    'persyaratan_id' => $persyaratan->id,
                    'kode_slot' => $persyaratan->kode_slot,
                    'berkas_id' => $berkasBaru->id,
                    'nama_asli' => $berkasBaru->nama_asli,
                    'versi' => $berkasBaru->versi,
                    'alasan' => $alasan !== '' ? $alasan : null,
                ],
                $user
            );
        });

        return back()
            ->with('status_berkas', "Berkas pada slot '{$persyaratan->nama_persyaratan}' berhasil diganti (versi {$berkasBaru->versi}).")
            ->withFragment('seksi-penilaian-berkas');
    }

    /**
     * Berikan penilaian per slot persyaratan berkas.
     */
    public function nilaiPersyaratan(Request $request, Pengajuan $pengajuan, PersyaratanLayanan $persyaratan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $statusStr = (string) $request->input('status');
        $statusEnum = match ($statusStr) {
            'Menunggu', 'batal' => StatusPersyaratan::Menunggu,
            'Ditolak', 'revisi' => StatusPersyaratan::Ditolak,
            default => throw ValidationException::withMessages([
                'status' => 'Status penilaian tidak valid. Gunakan Revisi Berkas atau batalkan tanda.',
            ]),
        };
        $catatan = $request->input('catatan_revisi');

        $record = $this->transisiStatusService->nilaiPersyaratan($pengajuan, $persyaratan, $statusEnum, $catatan, Auth::user());

        $labelStatus = match ($record->status) {
            StatusPersyaratan::Ditolak => 'Perlu Revisi',
            StatusPersyaratan::Sesuai => 'Sesuai',
            default => 'Belum Ditandai',
        };

        return back()
            ->with('status_berkas', "Status persyaratan '{$persyaratan->nama_persyaratan}' berhasil diperbarui menjadi {$labelStatus}.")
            ->withFragment('seksi-penilaian-berkas');
    }

    /**
     * Ubah status pengajuan menjadi Perlu Revisi.
     */
    public function mintaRevisi(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $validated = $request->validate([
            'alasan_revisi' => 'required|string|min:3',
        ], [
            'alasan_revisi.required' => 'Alasan permintaan revisi wajib diisi.',
        ]);

        $this->transisiStatusService->mintaRevisi($pengajuan, $validated['alasan_revisi'], Auth::user());

        return redirect()->route('dasbor.admin-fakultas.antrean.index')
            ->with('status', "Pengajuan tiket {$pengajuan->nomor_tiket} telah dikembalikan ke pemohon untuk perbaikan (revisi).");
    }

    /**
     * Setujui pengajuan sekaligus terbitkan dokumen resmi (1 langkah atomik).
     */
    public function setujui(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $catatan = $request->input('catatan_persetujuan');
        $hasil = $this->transisiStatusService->setujuiDanTerbitkan(
            $pengajuan,
            Auth::user(),
            $this->penerbitanService,
            $catatan
        );

        $pengajuan->loadMissing(['layanan', 'dokumenKwitansi']);
        $redirect = redirect()->route('dasbor.admin-fakultas.antrean.show', $pengajuan->id);
        $kwitansiSah = $hasil['pengajuan']->fresh(['dokumenKwitansi'])?->dokumenKwitansi;
        $infoKwitansi = ($kwitansiSah && $kwitansiSah->isSah())
            ? " Dana pembayaran tercatat otomatis dan kwitansi {$kwitansiSah->nomor_surat} diterbitkan."
            : '';

        if ($hasil['dokumen'] !== null) {
            $nomorDokumen = $hasil['dokumen']->nomor_surat ?? $hasil['dokumen']->nomor_dokumen ?? '-';
            if ($hasil['pengajuan']->status === StatusPengajuan::MenungguTtdLuar) {
                $pesan = "Pengajuan tiket {$pengajuan->nomor_tiket} berhasil disetujui. Lembar Persetujuan ber-TTD Dekan ({$nomorDokumen}) telah diterbitkan untuk dicetak dan dilengkapi TTD/paraf pihak terkait oleh pemohon.{$infoKwitansi}";
                $redirect = $redirect->withFragment('seksi-ttd-luar');
            } else {
                $pesan = "Pengajuan tiket {$pengajuan->nomor_tiket} berhasil disetujui dan dokumen resmi langsung diterbitkan dengan nomor {$nomorDokumen}.{$infoKwitansi}";
            }
        } elseif ($pengajuan->adalahLayananTurnitin()) {
            $pesan = "Berkas tiket {$pengajuan->nomor_tiket} telah disetujui (Sesuai). Silakan input hasil uji & unggah laporan Turnitin untuk menerbitkan surat keterangan.";
            $redirect = $redirect->withFragment('seksi-turnitin');
        } else {
            $pesan = "Pengajuan tiket {$pengajuan->nomor_tiket} berhasil disetujui.{$infoKwitansi}";
        }

        return $redirect->with('status', $pesan);
    }

    /**
     * Kembalikan pengajuan ke pemohon untuk revisi (bukan tolak permanen).
     */
    public function tolak(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $validated = $request->validate([
            'alasan_penolakan' => ['nullable', 'string', 'min:3', 'max:1000'],
        ], [
            'alasan_penolakan.min' => 'Catatan revisi minimal 3 karakter.',
            'alasan_penolakan.max' => 'Catatan revisi maksimal 1000 karakter.',
        ]);

        $alasan = trim((string) ($validated['alasan_penolakan'] ?? ''));
        if ($alasan === '') {
            $pengajuan->loadMissing(['layanan.persyaratan', 'statusPersyaratan']);
            $baris = $pengajuan->layanan?->persyaratan
                ->reject(fn ($syarat) => $syarat->kelas_berkas === KelasBerkas::Admin)
                ->filter(fn ($syarat) => ($pengajuan->statusPersyaratan->firstWhere('persyaratan_id', $syarat->id)?->status) === StatusPersyaratan::Ditolak)
                ->values()
                ->map(function ($syarat, $idx) use ($pengajuan) {
                    $item = $pengajuan->statusPersyaratan->firstWhere('persyaratan_id', $syarat->id);
                    $catatan = trim((string) ($item?->catatan_revisi ?? '')) ?: 'Perlu diperbaiki.';

                    return ($idx + 1).'. '.$syarat->nama_persyaratan.': '.$catatan;
                }) ?? collect();

            $alasan = $baris->isNotEmpty()
                ? "Mohon perbaiki berkas berikut:\n".$baris->implode("\n")
                : '';
        }

        if ($alasan === '') {
            throw ValidationException::withMessages([
                'alasan_penolakan' => 'Catatan revisi wajib diisi jika tidak ada berkas yang ditandai Revisi Berkas.',
            ]);
        }

        $this->transisiStatusService->mintaRevisi($pengajuan, $alasan, Auth::user());

        return redirect()->route('dasbor.admin-fakultas.antrean.index')
            ->with('status', "Pengajuan tiket {$pengajuan->nomor_tiket} dikembalikan ke pemohon untuk perbaikan (revisi).");
    }

    /**
     * Simpan catatan internal staf.
     */
    public function simpanCatatanInternal(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $user = Auth::user();
        abort_unless(
            $user && $user->punyaPeran([
                PeranKode::AdminFakultas,
                PeranKode::SuperAdmin,
                PeranKode::Dekan,
                PeranKode::WakilDekan,
            ]),
            403,
            'Anda tidak memiliki wewenang untuk menulis catatan internal pada antrean fakultas.'
        );
        $this->pastikanBisaDiverifikasi($pengajuan);

        $catatan = $request->input('catatan');
        $this->transisiStatusService->tambahCatatanInternal($pengajuan, $user, $catatan);

        return back()
            ->with('status_catatan', 'Catatan internal berhasil ditambahkan.')
            ->withFragment('seksi-catatan-internal');
    }

    /**
     * Lepaskan kunci pemeriksaan pengajuan.
     */
    public function lepaskanKunci(Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $this->transisiStatusService->lepaskanKunci($pengajuan, Auth::user());

        return redirect()->route('dasbor.admin-fakultas.antrean.index')
            ->with('status', 'Kunci pemeriksaan pengajuan telah dilepaskan.');
    }

    /**
     * Tampilkan pratinjau PDF bertanda PRATINJAU sebelum penerbitan resmi.
     */
    public function pratinjau(Request $request, Pengajuan $pengajuan): Response
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        if ($pengajuan->layanan?->kerangka_pdf === 'tanpa_dokumen') {
            abort(400, 'Layanan ini berjenis input-only (tanpa dokumen dinas).');
        }

        $overrideData = [];
        $adalahYudisium = $pengajuan->layanan?->kode === YudisiumService::KODE_LAYANAN_YUDISIUM
            || $pengajuan->layanan?->slug === 'yudisium';

        if ($adalahYudisium) {
            if ($request->filled('ipk')) {
                $ipkMentah = trim((string) $request->query('ipk'));
                if (KolomLayanan::pesanGalatIpk($ipkMentah, 'IPK Kumulatif', 2.0, 4.0) === null) {
                    $overrideData['ipk'] = (float) str_replace(',', '.', $ipkMentah);
                }
            }

            if ($request->filled('tanggal_lulus')) {
                $tanggalMentah = trim((string) $request->query('tanggal_lulus'));
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMentah) === 1) {
                    try {
                        $parsed = Carbon::createFromFormat('Y-m-d', $tanggalMentah);
                        if ($parsed !== false && $parsed->format('Y-m-d') === $tanggalMentah) {
                            $overrideData['tanggal_lulus'] = $tanggalMentah;
                        }
                    } catch (\Throwable) {
                        // Abaikan tanggal tidak valid untuk pratinjau sementara.
                    }
                }
            }
        }

        try {
            $jenisPratinjau = trim((string) $request->query('jenis_pratinjau', ''));
            $binary = $this->penerbitanService->pratinjau($pengajuan, Auth::user(), $overrideData, $jenisPratinjau)->output();
        } catch (\Throwable $e) {
            report($e);

            return response(
                'Pratinjau PDF gagal dibuat. Periksa isian pengajuan (terutama tanggal) lalu coba lagi.',
                422,
                ['Content-Type' => 'text/plain; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']
            );
        }

        if (! str_starts_with($binary, '%PDF-')) {
            return response(
                'Pratinjau PDF gagal dibuat. Periksa isian pengajuan lalu coba lagi.',
                422,
                ['Content-Type' => 'text/plain; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']
            );
        }

        $namaBerkas = str_replace(['"', "\r", "\n"], '', 'Pratinjau_'.($pengajuan->nomor_tiket ?? 'Draf').'.pdf');

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$namaBerkas.'"',
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Terbitkan dokumen resmi secara permanen.
     */
    public function terbitkan(Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        if ($pengajuan->layanan?->kerangka_pdf === 'tanpa_dokumen') {
            return redirect()->route('dasbor.admin-fakultas.antrean.show', $pengajuan->id)
                ->with('error', 'Layanan ini berjenis input-only dan tidak menghasilkan dokumen dinas fisik.');
        }

        $user = Auth::user();
        $adalahYudisium = $pengajuan->layanan?->kode === YudisiumService::KODE_LAYANAN_YUDISIUM
            || $pengajuan->layanan?->slug === 'yudisium';

        $dokumen = DB::transaction(function () use ($pengajuan, $user, $adalahYudisium) {
            if ($adalahYudisium) {
                app(YudisiumService::class)->tandaiPersyaratanYudisiumSesuai($pengajuan, $user);
            }

            app(PembayaranLayananService::class)->sinkronkanVerifikasiOtomatisDariPengajuan($pengajuan, $user);

            return $this->penerbitanService->terbitkan($pengajuan, $user);
        });

        $nomorDokumen = $dokumen->nomor_surat ?? $dokumen->nomor_dokumen ?? '-';

        return redirect()->route('dasbor.admin-fakultas.antrean.show', $pengajuan->id)
            ->with('status', "Dokumen resmi berhasil diterbitkan dengan nomor {$nomorDokumen}.");
    }

    /**
     * Koreksi semester pemohon pada pengajuan dengan jejak audit dan linimasa.
     */
    public function koreksiSemester(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $user = Auth::user();
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin])) {
            abort(403, 'Anda tidak memiliki wewenang untuk mengoreksi semester pengajuan.');
        }

        if (! $this->bolehKoreksiIsianFormulir($pengajuan, $user)) {
            abort(403, 'Semester pengajuan tidak dapat dikoreksi setelah dokumen diterbitkan atau pengajuan selesai.');
        }

        $validated = $request->validate([
            'semester' => 'required',
            'alasan_koreksi' => 'required|string|min:3',
        ], [
            'alasan_koreksi.required' => 'Alasan koreksi semester wajib dicatat untuk audit.',
        ]);

        $snapshot = $pengajuan->snapshot_data ?? [];
        $semesterLama = $snapshot['pemohon']['semester'] ?? '-';
        $semesterBaru = app(NormalisasiService::class)->formatSemester($validated['semester']);

        $snapshot['pemohon']['semester'] = $semesterBaru;
        if (isset($snapshot['data_form']['semester'])) {
            $snapshot['data_form']['semester'] = $semesterBaru;
        }

        $pengajuan->snapshot_data = $snapshot;
        $pengajuan->save();

        AuditLog::catat(
            'koreksi_semester',
            'pengajuan',
            (string) $pengajuan->id,
            [
                'nomor_tiket' => $pengajuan->nomor_tiket,
                'semester_lama' => $semesterLama,
                'semester_baru' => $semesterBaru,
                'alasan' => $validated['alasan_koreksi'],
            ],
            $user
        );

        LinimasaPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'status_dari' => $pengajuan->status->value,
            'status_ke' => $pengajuan->status->value,
            'pelaku_id' => $user->id,
            'peran_pelaku' => $this->kodePeranPelaku($user),
            'aksi' => 'Koreksi Semester',
            'catatan' => "Semester pemohon dikoreksi dari {$semesterLama} menjadi {$semesterBaru}. Alasan: {$validated['alasan_koreksi']}",
            'created_at' => now(),
        ]);

        return back()->with('status', "Semester berhasil dikoreksi menjadi {$semesterBaru}.");
    }

    /**
     * Simpan pilihan penerima surat (Instansi Tujuan / Nama Pejabat) oleh admin saat verifikasi.
     */
    public function simpanPenerima(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $user = Auth::user();
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin])) {
            abort(403, 'Anda tidak memiliki wewenang untuk mengubah penerima surat.');
        }

        $kodeLayanan = $pengajuan->layanan?->kode;
        if (! $this->layananBerYth($kodeLayanan)) {
            abort(400, 'Layanan ini tidak memiliki penerima surat ber-Yth.');
        }

        if (! $this->bolehKoreksiIsianFormulir($pengajuan, $user)) {
            abort(403, 'Penerima surat tidak dapat diubah pada status pengajuan saat ini.');
        }

        $validator = Validator::make($request->all(), [
            'pencantuman_penerima' => ['required', 'in:instansi,nama_pejabat'],
            'nama_pimpinan_tujuan' => ['nullable', 'string', 'max:150'],
            'jabatan_pimpinan_tujuan' => ['nullable', 'string', 'max:150'],
            'jenis_tujuan_gedung' => ['nullable', 'string', 'max:255'],
            'instansi_tujuan_alamat' => ['nullable', 'string', 'max:500'],
            'penerima_gedung' => ['nullable', 'string', 'max:500'],
        ]);

        $validator->after(function (\Illuminate\Validation\Validator $validator) use ($request, $kodeLayanan, $pengajuan): void {
            if ($request->input('pencantuman_penerima') === 'nama_pejabat') {
                $namaPimpinan = trim((string) $request->input('nama_pimpinan_tujuan', ''));
                $jabatanPimpinan = trim((string) $request->input('jabatan_pimpinan_tujuan', ''));

                if ($namaPimpinan === '' && $jabatanPimpinan === '') {
                    $validator->errors()->add(
                        'nama_pimpinan_tujuan',
                        'Isi Nama Pimpinan Tujuan atau Jabatan Tujuan jika memilih Nama Pejabat.'
                    );
                }
            }

            if ($kodeLayanan !== '05_peminjaman_gedung') {
                return;
            }

            $modeGedung = trim((string) (
                $request->input('mode_layanan_gedung')
                ?? ($pengajuan->snapshot_data['data_form']['mode_layanan_gedung'] ?? '')
            ));
            if ($modeGedung === PenerbitanService::MODE_GEDUNG_IZIN_SAJA) {
                return;
            }

            $jenisTujuan = trim((string) $request->input('jenis_tujuan_gedung', ''));
            $opsiJenis = [
                PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
                PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA,
            ];

            if ($jenisTujuan === '' || ! in_array($jenisTujuan, $opsiJenis, true)) {
                $validator->errors()->add('jenis_tujuan_gedung', 'Pilih tujuan surat gedung yang valid.');

                return;
            }

            if ($jenisTujuan === PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA
                && trim((string) $request->input('instansi_tujuan_alamat', '')) === '') {
                $validator->errors()->add(
                    'instansi_tujuan_alamat',
                    'Alamat / instansi tujuan wajib diisi jika memilih Lainnya.'
                );
            }
        });

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->withFragment('seksi-penerima-surat');
        }

        $validated = $validator->validated();
        $pencantuman = $validated['pencantuman_penerima'];
        $namaPimpinan = trim((string) ($validated['nama_pimpinan_tujuan'] ?? ''));
        $jabatanPimpinan = trim((string) ($validated['jabatan_pimpinan_tujuan'] ?? ''));

        $snapshot = $pengajuan->snapshot_data ?? [];
        $dataFormLama = $snapshot['data_form'] ?? [];
        $snapshot['data_form'] = array_merge($dataFormLama, [
            'pencantuman_penerima' => $pencantuman,
            'nama_pimpinan_tujuan' => $namaPimpinan !== '' ? $namaPimpinan : null,
            'jabatan_pimpinan_tujuan' => $jabatanPimpinan !== '' ? $jabatanPimpinan : null,
        ]);

        if ($kodeLayanan === '05_peminjaman_gedung') {
            $modeGedung = trim((string) ($snapshot['data_form']['mode_layanan_gedung'] ?? ''));
            if ($modeGedung !== PenerbitanService::MODE_GEDUNG_IZIN_SAJA) {
                $jenisTujuan = trim((string) ($validated['jenis_tujuan_gedung'] ?? ''));
                $alamatTujuan = trim((string) ($validated['instansi_tujuan_alamat'] ?? ''));

                $snapshot['data_form']['jenis_tujuan_gedung'] = $jenisTujuan;

                if ($jenisTujuan === PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA) {
                    $snapshot['data_form']['instansi_tujuan_alamat'] = $alamatTujuan;
                    $snapshot['data_form']['penerima_gedung'] = $alamatTujuan;
                } else {
                    $snapshot['data_form']['instansi_tujuan_alamat'] = null;
                    $snapshot['data_form']['penerima_gedung'] = PenerbitanService::PENERIMA_GEDUNG_DEFAULT;
                }
            }
        }

        $pengajuan->snapshot_data = $snapshot;
        $pengajuan->save();

        AuditLog::catat(
            'ubah_penerima_surat',
            'pengajuan',
            (string) $pengajuan->id,
            [
                'nomor_tiket' => $pengajuan->nomor_tiket,
                'pencantuman_penerima' => $pencantuman,
                'nama_pimpinan_tujuan' => $namaPimpinan !== '' ? $namaPimpinan : null,
                'jabatan_pimpinan_tujuan' => $jabatanPimpinan !== '' ? $jabatanPimpinan : null,
                'penerima_gedung' => $snapshot['data_form']['penerima_gedung'] ?? null,
            ],
            $user
        );

        LinimasaPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'status_dari' => $pengajuan->status->value,
            'status_ke' => $pengajuan->status->value,
            'pelaku_id' => $user->id,
            'peran_pelaku' => $this->kodePeranPelaku($user),
            'aksi' => 'Ubah Penerima Surat',
            'catatan' => $pencantuman === 'nama_pejabat'
                ? "Penerima surat diubah menjadi Nama Pejabat ({$jabatanPimpinan}".($namaPimpinan !== '' ? " / {$namaPimpinan}" : '').').'
                : 'Penerima surat diatur sebagai Instansi Tujuan saja.',
            'created_at' => now(),
        ]);

        return back()
            ->with('status_penerima', 'Penerima surat berhasil disimpan. Pratinjau dokumen akan memakai penerima terbaru.')
            ->withFragment('seksi-penerima-surat');
    }

    /**
     * Koreksi isian formulir surat (snapshot data_form) oleh Admin Fakultas.
     */
    public function editIsianFormulir(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $user = Auth::user();
        if (! $this->bolehKoreksiIsianFormulir($pengajuan, $user)) {
            abort(403, 'Isian formulir tidak dapat dikoreksi pada layanan atau status pengajuan saat ini.');
        }

        $kolomEditable = $this->kolomIsianBolehDieditAdmin($pengajuan);
        $kodeLayanan = $pengajuan->layanan?->kode;
        $berYth = $this->layananBerYth($kodeLayanan);

        if ($kolomEditable->isEmpty() && ! $berYth) {
            abort(400, 'Tidak ada kolom isian yang dapat dikoreksi pada layanan ini.');
        }

        if ($kodeLayanan === '10') {
            $pengajuanService = app(PengajuanService::class);
            $penggabungan = [];
            if (trim((string) $request->input('durasi_semester', '')) === '') {
                $penggabungan['durasi_semester'] = '1 Semester';
            }
            if ($request->filled('tahun_akademik_mulai')) {
                $tahunNormal = $pengajuanService->normalisasiTahunAkademikCuti($request->input('tahun_akademik_mulai'));
                if ($tahunNormal !== null) {
                    $penggabungan['tahun_akademik_mulai'] = $tahunNormal;
                }
            }
            if ($penggabungan !== []) {
                $request->merge($penggabungan);
            }
        } elseif ($kodeLayanan === '11' && $request->filled('tahun_akademik_aktif')) {
            $tahunNormal = app(PengajuanService::class)->normalisasiTahunAkademikCuti($request->input('tahun_akademik_aktif'));
            if ($tahunNormal !== null) {
                $request->merge(['tahun_akademik_aktif' => $tahunNormal]);
            }
        } elseif ($kodeLayanan === '12' && $request->filled('tahun_akademik_pindah')) {
            $tahunNormal = app(PengajuanService::class)->normalisasiTahunAkademikCuti($request->input('tahun_akademik_pindah'));
            if ($tahunNormal !== null) {
                $request->merge(['tahun_akademik_pindah' => $tahunNormal]);
            }
        }

        $rules = [];
        $attributes = [];
        $labelTambahan = [];

        if ($berYth) {
            $rules['pencantuman_penerima'] = ['required', 'in:instansi,nama_pejabat'];
            $rules['nama_pimpinan_tujuan'] = ['nullable', 'string', 'max:150'];
            $rules['jabatan_pimpinan_tujuan'] = ['nullable', 'string', 'max:150'];
            $attributes['pencantuman_penerima'] = 'Pencantuman Penerima';
            $attributes['nama_pimpinan_tujuan'] = 'Nama Pimpinan Tujuan';
            $attributes['jabatan_pimpinan_tujuan'] = 'Jabatan Tujuan';
            $labelTambahan = $attributes;
        }

        foreach ($kolomEditable as $kolom) {
            if ($kolom->apakahKolomIpk()) {
                $aturan = ['nullable'];
            } else {
                $aturan = $kolom->daftarAturanValidasi();
                if ($aturan === []) {
                    $aturan = $kolom->wajib ? ['required', 'string'] : ['nullable', 'string'];
                }

                // Kolom bersyarat divalidasi wajib hanya saat kondisinya aktif.
                if (! empty($kolom->kondisi_kolom)) {
                    $aturan = array_values(array_filter(
                        $aturan,
                        static fn (string $rule): bool => ! in_array($rule, ['required', 'required_if'], true)
                            && ! str_starts_with($rule, 'required')
                    ));
                    if ($aturan === []) {
                        $aturan = ['nullable', 'string'];
                    } elseif (! in_array('nullable', $aturan, true)) {
                        array_unshift($aturan, 'nullable');
                    }
                }
            }

            $rules[$kolom->nama_kolom] = $aturan;
            $attributes[$kolom->nama_kolom] = $kolom->label;
            $labelTambahan[$kolom->nama_kolom] = $kolom->label;
        }

        $validator = Validator::make($request->all(), $rules, [], $attributes);

        $validator->after(function (\Illuminate\Validation\Validator $validator) use ($kolomEditable, $request, $berYth, $kodeLayanan): void {
            $dataRequest = $request->all();

            foreach ($kolomEditable as $kolom) {
                if ($validator->errors()->has($kolom->nama_kolom)) {
                    continue;
                }

                if (! $kolom->apakahAktif($dataRequest)) {
                    continue;
                }

                $nilaiKolom = $request->input($kolom->nama_kolom);
                if ($kolom->wajib && ($nilaiKolom === null || (is_scalar($nilaiKolom) && trim((string) $nilaiKolom) === ''))) {
                    $validator->errors()->add($kolom->nama_kolom, "{$kolom->label} wajib diisi.");

                    continue;
                }

                $pesan = $kolom->pesanGalatAturan($nilaiKolom);
                if ($pesan !== null) {
                    $validator->errors()->add($kolom->nama_kolom, $pesan);
                }
            }

            // Validasi rentang tanggal dan jam (format 24 jam WITA) lintas kolom
            $tglMulaiStr = trim((string) $request->input('tanggal_mulai', ''));
            $tglSelesaiStr = trim((string) $request->input('tanggal_selesai', ''));
            $dtMulai = null;
            $dtSelesai = null;

            if ($tglMulaiStr !== '' && ! $validator->errors()->has('tanggal_mulai')) {
                try {
                    $dtMulai = Carbon::parse($tglMulaiStr);
                } catch (\Throwable) {
                    $validator->errors()->add('tanggal_mulai', 'Format tanggal mulai tidak valid.');
                }
            }

            if ($tglSelesaiStr !== '' && ! $validator->errors()->has('tanggal_selesai')) {
                try {
                    $dtSelesai = Carbon::parse($tglSelesaiStr);
                } catch (\Throwable) {
                    $validator->errors()->add('tanggal_selesai', 'Format tanggal selesai tidak valid.');
                }
            }

            if ($dtMulai !== null && $dtSelesai !== null && $dtSelesai->lt($dtMulai)) {
                $validator->errors()->add('tanggal_selesai', 'Tanggal selesai tidak boleh sebelum tanggal mulai.');
            }

            $menitJam = [];
            foreach (['waktu_mulai' => 'Jam mulai', 'waktu_selesai' => 'Jam selesai'] as $kunciJam => $labelJam) {
                $nilaiJam = trim((string) $request->input($kunciJam, ''));
                if ($nilaiJam === '' || $validator->errors()->has($kunciJam)) {
                    continue;
                }

                if (! preg_match('/^([01]?\d|2[0-3])[.:]([0-5]\d)$/', $nilaiJam, $cocokJam)) {
                    $validator->errors()->add($kunciJam, "{$labelJam} harus berformat 24 jam (HH.MM), contoh 08.30.");

                    continue;
                }

                $menitJam[$kunciJam] = ((int) $cocokJam[1] * 60) + (int) $cocokJam[2];
            }

            if (
                isset($menitJam['waktu_mulai'], $menitJam['waktu_selesai'])
                && $menitJam['waktu_selesai'] <= $menitJam['waktu_mulai']
                && $dtMulai !== null
                && $dtSelesai !== null
                && $dtMulai->isSameDay($dtSelesai)
            ) {
                $validator->errors()->add('waktu_selesai', 'Jam selesai harus lebih akhir dari jam mulai pada hari yang sama.');
            }

            if ($kodeLayanan === '05_peminjaman_gedung') {
                $modeGedung = trim((string) $request->input(
                    'mode_layanan_gedung',
                    PenerbitanService::MODE_GEDUNG_GABUNGAN
                ));
                if (
                    $modeGedung !== PenerbitanService::MODE_GEDUNG_IZIN_SAJA
                    && trim((string) $request->input('jenis_tujuan_gedung', '')) === PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA
                    && trim((string) $request->input('instansi_tujuan_alamat', '')) === ''
                    && ! $validator->errors()->has('instansi_tujuan_alamat')
                ) {
                    $validator->errors()->add(
                        'instansi_tujuan_alamat',
                        'Alamat / Instansi Tujuan wajib diisi jika memilih Lainnya.'
                    );
                }
            }

            if (! $berYth || $request->input('pencantuman_penerima') !== 'nama_pejabat') {
                return;
            }

            $namaPimpinan = trim((string) $request->input('nama_pimpinan_tujuan', ''));
            $jabatanPimpinan = trim((string) $request->input('jabatan_pimpinan_tujuan', ''));
            if ($namaPimpinan === '' && $jabatanPimpinan === '') {
                $validator->errors()->add(
                    'nama_pimpinan_tujuan',
                    'Isi Nama Pimpinan Tujuan atau Jabatan Tujuan jika memilih Nama Pejabat.'
                );
            }
        });

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('buka_edit_isian', true)
                ->withFragment('seksi-rincian-isian');
        }

        $validated = $validator->validated();

        $snapshot = $pengajuan->snapshot_data ?? [];
        $dataFormLama = is_array($snapshot['data_form'] ?? null) ? $snapshot['data_form'] : [];
        $perubahan = [];

        if ($berYth) {
            $pencantuman = $validated['pencantuman_penerima'];
            $namaPimpinan = trim((string) ($validated['nama_pimpinan_tujuan'] ?? ''));
            $jabatanPimpinan = trim((string) ($validated['jabatan_pimpinan_tujuan'] ?? ''));
            if ($pencantuman !== 'nama_pejabat') {
                $namaPimpinan = '';
                $jabatanPimpinan = '';
            }

            $nilaiTambahan = [
                'pencantuman_penerima' => $pencantuman,
                'nama_pimpinan_tujuan' => $namaPimpinan !== '' ? $namaPimpinan : null,
                'jabatan_pimpinan_tujuan' => $jabatanPimpinan !== '' ? $jabatanPimpinan : null,
            ];

            foreach ($nilaiTambahan as $kunci => $nilaiBaru) {
                $nilaiLama = $dataFormLama[$kunci] ?? null;
                $lamaNormal = is_string($nilaiLama) ? trim($nilaiLama) : $nilaiLama;
                $lamaNormal = $lamaNormal === '' ? null : $lamaNormal;

                if ((string) ($lamaNormal ?? '') === (string) ($nilaiBaru ?? '')) {
                    continue;
                }

                $perubahan[$kunci] = [
                    'label' => $labelTambahan[$kunci] ?? $kunci,
                    'sebelum' => $lamaNormal,
                    'sesudah' => $nilaiBaru,
                ];
                $dataFormLama[$kunci] = $nilaiBaru;
            }
        }

        foreach ($kolomEditable as $kolom) {
            $kunci = $kolom->nama_kolom;
            $nilaiBaru = $validated[$kunci] ?? null;
            if (is_string($nilaiBaru)) {
                $nilaiBaru = trim($nilaiBaru);
                if ($nilaiBaru === '') {
                    $nilaiBaru = null;
                } elseif (
                    in_array($kunci, ['waktu_mulai', 'waktu_selesai'], true)
                    && preg_match('/^([01]?\d|2[0-3])[.:]([0-5]\d)$/', $nilaiBaru, $cocokJam)
                ) {
                    $nilaiBaru = sprintf('%02d.%s', (int) $cocokJam[1], $cocokJam[2]);
                }
            }

            // Data request setelah merge sementara dipakai untuk evaluasi kondisi kolom.
            $dataEvaluasi = array_merge($dataFormLama, $validated);
            if (! $kolom->apakahAktif($dataEvaluasi)) {
                $nilaiBaru = null;
            }

            $nilaiLama = $dataFormLama[$kunci] ?? null;
            $lamaNormal = is_string($nilaiLama) ? trim($nilaiLama) : $nilaiLama;
            $lamaNormal = $lamaNormal === '' ? null : $lamaNormal;

            if ((string) ($lamaNormal ?? '') === (string) ($nilaiBaru ?? '')) {
                continue;
            }

            $perubahan[$kunci] = [
                'label' => $kolom->label,
                'sebelum' => $lamaNormal,
                'sesudah' => $nilaiBaru,
            ];
            $dataFormLama[$kunci] = $nilaiBaru;
        }

        if ($kodeLayanan === '10') {
            $dataFormLama['durasi_semester'] = '1 Semester';
        }

        if ($kodeLayanan === '05_peminjaman_gedung') {
            $modeGedung = trim((string) ($dataFormLama['mode_layanan_gedung'] ?? ''));
            if ($modeGedung === '') {
                $dataFormLama['mode_layanan_gedung'] = PenerbitanService::MODE_GEDUNG_GABUNGAN;
                $modeGedung = PenerbitanService::MODE_GEDUNG_GABUNGAN;
            }

            if ($modeGedung === PenerbitanService::MODE_GEDUNG_IZIN_SAJA) {
                $dataFormLama['jenis_tujuan_gedung'] = null;
                $dataFormLama['instansi_tujuan_alamat'] = null;
                $dataFormLama['penerima_gedung'] = null;
                $dataFormLama['nama_gedung'] = null;
                $dataFormLama['ruangan_digunakan'] = null;
            } else {
                $dataFormLama['tempat_kegiatan'] = null;
                $jenisTujuan = trim((string) ($dataFormLama['jenis_tujuan_gedung'] ?? ''));
                $alamatTujuan = trim((string) ($dataFormLama['instansi_tujuan_alamat'] ?? ''));

                if ($jenisTujuan === PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA) {
                    $dataFormLama['penerima_gedung'] = $alamatTujuan !== '' ? $alamatTujuan : '-';
                } else {
                    $dataFormLama['jenis_tujuan_gedung'] = $jenisTujuan !== ''
                        ? $jenisTujuan
                        : PenerbitanService::PENERIMA_GEDUNG_DEFAULT;
                    $dataFormLama['instansi_tujuan_alamat'] = null;
                    $dataFormLama['penerima_gedung'] = PenerbitanService::PENERIMA_GEDUNG_DEFAULT;
                }
            }
        }

        if ($perubahan === []) {
            return back()
                ->withErrors(['isian_formulir' => 'Tidak ada perubahan isian yang disimpan. Ubah minimal satu kolom sebelum menyimpan.'])
                ->withInput()
                ->with('buka_edit_isian', true)
                ->withFragment('seksi-rincian-isian');
        }

        $snapshot['data_form'] = $dataFormLama;
        $pengajuan->snapshot_data = $snapshot;
        $pengajuan->save();

        AuditLog::catat(
            'koreksi_isian_formulir',
            'pengajuan',
            (string) $pengajuan->id,
            [
                'nomor_tiket' => $pengajuan->nomor_tiket,
                'layanan_kode' => $pengajuan->layanan?->kode,
                'perubahan' => $perubahan,
            ],
            $user
        );

        $daftarLabel = collect($perubahan)->pluck('label')->implode(', ');

        LinimasaPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'status_dari' => $pengajuan->status->value,
            'status_ke' => $pengajuan->status->value,
            'pelaku_id' => $user->id,
            'peran_pelaku' => $this->kodePeranPelaku($user),
            'aksi' => 'Koreksi Isian Formulir',
            'catatan' => "Isian dikoreksi: {$daftarLabel}.",
            'created_at' => now(),
        ]);

        return back()
            ->with('status_isian', 'Isian formulir berhasil dikoreksi. Pratinjau dokumen akan memakai data terbaru.')
            ->withFragment('seksi-rincian-isian');
    }

    /**
     * Tentukan kode peran pelaku aktual untuk pencatatan linimasa.
     */
    protected function kodePeranPelaku(mixed $user): string
    {
        if (! $user || ! method_exists($user, 'punyaPeran')) {
            return 'admin_fakultas';
        }

        if ($user->punyaPeran(PeranKode::Dekan)) {
            return PeranKode::Dekan->value;
        }

        if ($user->punyaPeran(PeranKode::SuperAdmin)) {
            return PeranKode::SuperAdmin->value;
        }

        return PeranKode::AdminFakultas->value;
    }

    /**
     * Apakah admin berwenang mengoreksi isian formulir pada status pengajuan saat ini.
     */
    protected function bolehKoreksiIsianFormulir(Pengajuan $pengajuan, mixed $user): bool
    {
        if (! $user || ! method_exists($user, 'punyaPeran')) {
            return false;
        }

        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin])) {
            return false;
        }

        if (in_array($pengajuan->status, [
            StatusPengajuan::Diterbitkan,
            StatusPengajuan::Selesai,
            StatusPengajuan::Ditolak,
            StatusPengajuan::PerluRevisi,
        ], true)) {
            return false;
        }

        $pengajuan->loadMissing('layanan');
        if ($pengajuan->status === StatusPengajuan::Disetujui && $pengajuan->layanan?->kerangka_pdf === 'tanpa_dokumen') {
            return false;
        }

        if ($pengajuan->dokumenTerbitAktif()->exists()) {
            return false;
        }

        return true;
    }

    /**
     * Kolom teks/angka/tanggal/pilihan yang boleh dikoreksi (bukan dosen, identitas otomatis, atau kelompok).
     *
     * @return Collection<int, KolomLayanan>
     */
    protected function kolomIsianBolehDieditAdmin(Pengajuan $pengajuan): Collection
    {
        $pengajuan->loadMissing(['layanan.kolom' => fn ($q) => $q->orderBy('urutan')]);

        if ($pengajuan->layanan === null) {
            return collect();
        }

        $tipeBoleh = [
            TipeKolom::Teks,
            TipeKolom::AreaTeks,
            TipeKolom::Angka,
            TipeKolom::Tanggal,
            TipeKolom::Pilihan,
            TipeKolom::Persen,
        ];

        $isTurnitin = $pengajuan->layanan->kode === '13' || $pengajuan->layanan->slug === 'cek-turnitin';
        $isYudisium = $pengajuan->layanan->kode === YudisiumService::KODE_LAYANAN_YUDISIUM || $pengajuan->layanan->slug === 'yudisium';
        $isRemedial = $pengajuan->layanan->kode === '17_18' || $pengajuan->layanan->slug === 'remedial';

        return $pengajuan->layanan->kolom
            ->filter(function (KolomLayanan $kolom) use ($tipeBoleh, $isTurnitin, $isYudisium, $isRemedial): bool {
                if ($isTurnitin && in_array($kolom->nama_kolom, ['pengajuan_ke', 'pengajuan_sebelumnya_id'], true)) {
                    return false;
                }

                // Data akademik yudisium yang sudah disetujui Dosen PA & Kaprodi tidak boleh diubah langsung oleh admin.
                if ($isYudisium && in_array($kolom->nama_kolom, ['nilai_ta', 'judul_skripsi', 'judul_skripsi_en'], true)) {
                    return false;
                }

                // Total SKS remedial dihitung dari rincian mata kuliah dan memengaruhi biaya.
                if ($isRemedial && $kolom->nama_kolom === 'total_sks') {
                    return false;
                }

                return in_array($kolom->tipe_kolom, $tipeBoleh, true);
            })
            ->values();
    }

    /**
     * @return list<string>
     */
    protected function daftarKodeLayananBerYth(): array
    {
        return [
            '05_data_penelitian',
            '05_kunjungan_industri',
            '06',
            '07',
            '08',
            '05_izin_penelitian_dosen',
            '05_izin_pengabdian_dosen',
            '05_peminjaman_gedung',
        ];
    }

    protected function layananBerYth(?string $kode): bool
    {
        return $kode !== null && in_array($kode, $this->daftarKodeLayananBerYth(), true);
    }

    /**
     * Simpan hasil pemeriksaan Turnitin beserta laporan lengkap PDF dan langsung terbitkan SKT resmi (Tahap 2 -> Tahap 3).
     */
    public function catatHasilTurnitin(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $user = Auth::user();
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin])) {
            abort(403, 'Hanya Admin Fakultas atau Pimpinan yang berwenang mencatat hasil Turnitin.');
        }

        $pengajuan->loadMissing(['layanan.persyaratan', 'statusPersyaratan']);

        if (in_array($pengajuan->status, [StatusPengajuan::Diterbitkan, StatusPengajuan::Selesai], true)) {
            return back()
                ->withErrors(['turnitin' => 'Hasil Turnitin terkunci karena Surat Keterangan resmi telah diterbitkan. Gunakan fitur Batalkan Dokumen terlebih dahulu jika perlu mengubah hasil.'])
                ->withFragment('seksi-turnitin');
        }

        if ($pengajuan->status !== StatusPengajuan::Disetujui) {
            return back()
                ->withErrors(['turnitin' => 'Berkas persyaratan pemohon wajib disetujui terlebih dahulu sebelum menginput hasil uji Turnitin.'])
                ->withFragment('seksi-turnitin');
        }

        $persyaratanPemohonIds = $pengajuan->layanan?->persyaratan
            ->reject(fn (PersyaratanLayanan $syarat): bool => $syarat->kelas_berkas === KelasBerkas::Admin)
            ->pluck('id')
            ->all() ?? [];

        $adaBerkasRevisi = $pengajuan->statusPersyaratan->contains(
            fn ($item): bool => $item->status === StatusPersyaratan::Ditolak
                && in_array($item->persyaratan_id, $persyaratanPemohonIds, true)
        );

        if ($adaBerkasRevisi) {
            return back()
                ->withErrors(['turnitin' => 'Masih ada berkas yang ditandai Revisi Berkas. Batalkan tanda revisi atau kembalikan pengajuan ke pemohon terlebih dahulu.'])
                ->withFragment('seksi-turnitin');
        }

        $snapshot = $pengajuan->snapshot_data ?? [];
        $hasilAda = $snapshot['hasil_turnitin'] ?? null;

        $persyaratanAdmin = $pengajuan->layanan?->persyaratan
            ->first(fn (PersyaratanLayanan $syarat): bool => $syarat->kelas_berkas === KelasBerkas::Admin);
        $ukuranMaksMb = max(1, (int) ($persyaratanAdmin?->ukuran_maks_mb ?? KelasBerkas::Admin->ukuranMaksMb()));
        $ukuranMaksKb = $ukuranMaksMb * 1024;

        $laporanEksisting = $pengajuan->resolusiLaporanTurnitin()['aktif'];

        $rules = [
            'persentase_similaritas' => ['required', 'integer', 'min:0', 'max:100'],
            'tanggal_pemeriksaan' => ['required'],
            'laporan_turnitin' => [
                $laporanEksisting !== null ? 'nullable' : 'required',
                'file',
                'mimes:pdf',
                'mimetypes:application/pdf,application/x-pdf',
                "max:{$ukuranMaksKb}",
            ],
            'catatan' => ['nullable', 'string'],
        ];

        if ($hasilAda) {
            $rules['alasan_koreksi'] = ['required', 'string', 'min:3'];
        }

        $validator = Validator::make($request->all(), $rules, [
            'persentase_similaritas.required' => 'Persentase kemiripan Turnitin wajib diisi.',
            'persentase_similaritas.integer' => 'Persentase kemiripan harus berupa angka bulat tanpa koma.',
            'persentase_similaritas.min' => 'Persentase kemiripan minimal 0%.',
            'persentase_similaritas.max' => 'Persentase kemiripan maksimal 100%.',
            'tanggal_pemeriksaan.required' => 'Tanggal pemeriksaan Turnitin wajib diisi.',
            'laporan_turnitin.required' => 'Laporan lengkap asli Turnitin (PDF hasil Turnitin + naskah) wajib diunggah.',
            'laporan_turnitin.mimes' => 'Laporan Turnitin harus berupa dokumen format PDF.',
            'laporan_turnitin.mimetypes' => 'Isi berkas laporan Turnitin harus berupa dokumen PDF yang sah.',
            'laporan_turnitin.max' => "Ukuran file laporan Turnitin maksimal {$ukuranMaksMb} MB.",
            'alasan_koreksi.required' => 'Alasan koreksi persentase wajib dicatat untuk jejak audit.',
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->withFragment('seksi-turnitin');
        }

        $validated = $validator->validated();

        $persen = (int) $validated['persentase_similaritas'];
        $ambangBatas = app(PengaturanService::class)->ambangBatasTurnitin();

        // Status kelolosan & klasifikasi dihitung otomatis dari persentase vs ambang batas (admin tidak dapat override).
        $isLolos = ($persen <= $ambangBatas);
        $statusKelolosan = $isLolos ? 'LOLOS' : 'TIDAK LOLOS';

        if ($isLolos) {
            $kategori = 'Tidak Terindikasi Plagiat';
            $anjuran = "Naskah memenuhi syarat indeks kesamaan (≤ {$ambangBatas}%) dan direkomendasikan untuk melanjutkan ke tahapan akademik berikutnya.";
        } elseif ($persen <= max($ambangBatas + 1, 49) && $persen < 50) {
            $kategori = 'Revisi Minor';
            $anjuran = 'Disarankan melakukan sitasi ulang dan parafrase pada bagian yang terindikasi memiliki kesamaan minor sebelum mengajukan pemeriksaan ulang.';
        } elseif ($persen <= 74) {
            $kategori = 'Revisi Mayor';
            $anjuran = 'Disarankan merekonstruksi paragraf dan pembahasan substansial bersama Dosen Pembimbing sebelum mengajukan pemeriksaan ulang.';
        } else {
            $kategori = 'Revisi Total';
            $anjuran = 'Naskah memiliki tingkat kemiripan sangat tinggi. Mahasiswa wajib melakukan penulisan ulang naskah tugas akhir secara komprehensif.';
        }

        $tanggalPemeriksaan = $validated['tanggal_pemeriksaan'];
        try {
            $tanggalFormatted = Carbon::parse($tanggalPemeriksaan)->format('d/m/Y');
        } catch (\Throwable) {
            $tanggalFormatted = $tanggalPemeriksaan;
        }

        $berkasBaruDiunggah = null;
        if ($request->hasFile('laporan_turnitin')) {
            $file = $request->file('laporan_turnitin');
            $tahun = now()->year;
            $bulan = sprintf('%02d', now()->month);
            $namaFileAcak = 'TURNITIN_'.strtoupper(Str::random(12)).'.pdf';
            $relPath = Storage::disk('local')->putFileAs("turnitin/{$tahun}/{$bulan}", $file, $namaFileAcak);

            $berkasBaruDiunggah = [
                'nama_asli' => app(BerkasService::class)->sanitasiNamaBerkas($file->getClientOriginalName(), 'pdf'),
                'path_privat' => $relPath,
                'ukuran' => (int) $file->getSize(),
                'hash_sha256' => hash_file('sha256', $file->getRealPath()),
            ];
        }

        try {
            $dokumen = DB::transaction(function () use (
                $pengajuan,
                $user,
                $snapshot,
                $hasilAda,
                $persyaratanAdmin,
                $persyaratanPemohonIds,
                $laporanEksisting,
                $berkasBaruDiunggah,
                $persen,
                $ambangBatas,
                $statusKelolosan,
                $kategori,
                $tanggalFormatted,
                $anjuran,
                $validated
            ) {
                $berkasId = null;
                $versiBaru = null;

                if ($berkasBaruDiunggah !== null) {
                    Pengajuan::query()->whereKey($pengajuan->id)->lockForUpdate()->first();

                    $idsLama = collect([$laporanEksisting?->id, $hasilAda['laporan_berkas_id'] ?? null])
                        ->filter()
                        ->unique()
                        ->values()
                        ->all();

                    $querySlot = Berkas::where('pengajuan_id', $pengajuan->id)
                        ->where(function ($q) use ($persyaratanAdmin, $idsLama): void {
                            if ($persyaratanAdmin !== null) {
                                $q->where('persyaratan_id', $persyaratanAdmin->id);
                                if ($idsLama !== []) {
                                    $q->orWhereIn('id', $idsLama);
                                }
                            } elseif ($idsLama !== []) {
                                $q->whereIn('id', $idsLama);
                            } else {
                                $q->whereRaw('1 = 0');
                            }
                        });

                    $berkasSlotEksisting = (clone $querySlot)
                        ->orderByDesc('versi')
                        ->orderByDesc('id')
                        ->get();

                    $berkasSebelumnya = $berkasSlotEksisting->firstWhere('aktif', true) ?? $berkasSlotEksisting->first();
                    $versiBaru = $berkasSebelumnya instanceof Berkas ? ((int) $berkasSebelumnya->versi) + 1 : 1;

                    $berkas = Berkas::create([
                        'pengajuan_id' => $pengajuan->id,
                        'persyaratan_id' => $persyaratanAdmin?->id,
                        'jenis' => JenisBerkas::Persyaratan->value,
                        'nama_asli' => $berkasBaruDiunggah['nama_asli'],
                        'path_privat' => $berkasBaruDiunggah['path_privat'],
                        'mime' => 'application/pdf',
                        'ukuran' => $berkasBaruDiunggah['ukuran'],
                        'hash_sha256' => $berkasBaruDiunggah['hash_sha256'],
                        'versi' => $versiBaru,
                        'aktif' => true,
                        'sensitif' => true,
                        'metadata' => [
                            BerkasService::META_PERNAH_DIAJUKAN => true,
                        ],
                        'diunggah_oleh' => $user->id,
                    ]);

                    app(BerkasService::class)->pangkasKeMaksimalDuaBerkas(
                        kandidat: $berkasSlotEksisting,
                        berkasAktifId: (int) $berkas->id,
                        berkasSebelumnyaId: $berkasSebelumnya instanceof Berkas ? (int) $berkasSebelumnya->id : null,
                    );

                    $berkasId = $berkas->id;
                }

                // Pastikan seluruh berkas persyaratan pemohon tercatat Sesuai sebelum penerbitan
                foreach ($persyaratanPemohonIds as $syaratId) {
                    StatusPersyaratanPengajuan::updateOrCreate(
                        [
                            'pengajuan_id' => $pengajuan->id,
                            'persyaratan_id' => $syaratId,
                        ],
                        [
                            'status' => StatusPersyaratan::Sesuai,
                            'catatan_revisi' => null,
                            'diverifikasi_oleh' => $user->id,
                            'diverifikasi_pada' => now(),
                        ]
                    );
                }

                $hasilBaru = [
                    'persentase_similaritas' => $persen,
                    'ambang_batas' => $ambangBatas,
                    'status_kelolosan' => $statusKelolosan,
                    'pernyataan' => $statusKelolosan,
                    'kategori' => $kategori,
                    'tanggal_pemeriksaan' => $tanggalFormatted,
                    'keterangan_anjuran' => $anjuran,
                    'catatan' => $validated['catatan'] ?? null,
                    'laporan_berkas_id' => $berkasId ?? $laporanEksisting?->id ?? ($hasilAda['laporan_berkas_id'] ?? null),
                    'dicatat_oleh' => $user->name,
                    'dicatat_pada' => now()->toIso8601String(),
                ];

                $snapshot['hasil_turnitin'] = $hasilBaru;
                $snapshot['data_form']['hasil_turnitin'] = $hasilBaru;
                $pengajuan->snapshot_data = $snapshot;
                $pengajuan->save();

                if ($hasilAda) {
                    $persentaseLama = Pengajuan::bulatkanPersentaseTurnitin($hasilAda['persentase_similaritas'] ?? null) ?? 0;

                    AuditLog::catat(
                        'koreksi_hasil_turnitin',
                        'pengajuan',
                        (string) $pengajuan->id,
                        [
                            'nomor_tiket' => $pengajuan->nomor_tiket,
                            'persentase_lama' => $persentaseLama,
                            'persentase_baru' => $persen,
                            'alasan' => $validated['alasan_koreksi'],
                            'laporan_diperbarui' => $berkasId !== null,
                            'laporan_versi' => $versiBaru,
                        ],
                        $user
                    );

                    LinimasaPengajuan::create([
                        'pengajuan_id' => $pengajuan->id,
                        'status_dari' => StatusPengajuan::Disetujui->value,
                        'status_ke' => StatusPengajuan::Disetujui->value,
                        'pelaku_id' => $user->id,
                        'peran_pelaku' => $this->kodePeranPelaku($user),
                        'aksi' => 'Koreksi Hasil Turnitin',
                        'catatan' => "Persentase Turnitin dikoreksi dari {$persentaseLama}% menjadi {$persen}%."
                            .($versiBaru !== null ? " Laporan lengkap diperbarui ke versi {$versiBaru}." : '')
                            ." Alasan: {$validated['alasan_koreksi']}",
                        'created_at' => now(),
                    ]);
                } else {
                    AuditLog::catat(
                        'catat_hasil_turnitin',
                        'pengajuan',
                        (string) $pengajuan->id,
                        [
                            'nomor_tiket' => $pengajuan->nomor_tiket,
                            'persentase' => $persen,
                            'status' => $statusKelolosan,
                            'kategori' => $kategori,
                            'laporan_berkas_id' => $hasilBaru['laporan_berkas_id'],
                        ],
                        $user
                    );

                    LinimasaPengajuan::create([
                        'pengajuan_id' => $pengajuan->id,
                        'status_dari' => StatusPengajuan::Disetujui->value,
                        'status_ke' => StatusPengajuan::Disetujui->value,
                        'pelaku_id' => $user->id,
                        'peran_pelaku' => $this->kodePeranPelaku($user),
                        'aksi' => 'Catat Hasil Turnitin',
                        'catatan' => "Hasil pemeriksaan Turnitin dicatat: {$persen}% ({$statusKelolosan} - {$kategori}).",
                        'created_at' => now(),
                    ]);
                }

                // 1 langkah atomik: langsung terbitkan Surat Keterangan Hasil Uji Kemiripan (Tahap 3: Selesai)
                return $this->penerbitanService->terbitkan($pengajuan->fresh(), $user);
            });
        } catch (\Throwable $exception) {
            if ($berkasBaruDiunggah !== null && Storage::disk('local')->exists($berkasBaruDiunggah['path_privat'])) {
                Storage::disk('local')->delete($berkasBaruDiunggah['path_privat']);
            }

            throw $exception;
        }

        return back()
            ->with('status_turnitin', "Hasil Turnitin ({$persen}% — {$statusKelolosan} / {$kategori}) berhasil disimpan dan Surat Keterangan resmi {$dokumen->nomor_surat} telah diterbitkan ke mahasiswa.")
            ->withFragment('seksi-turnitin');
    }

    /**
     * Simpan data kelulusan resmi yudisium (IPK Kumulatif, Total SKS Lulus, Tanggal Lulus) sebelum penerbitan SKL.
     */
    public function simpanKelulusanYudisium(Request $request, Pengajuan $pengajuan, YudisiumService $yudisiumService): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $user = Auth::user();
        if (! $user || ! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin])) {
            abort(403, 'Anda tidak memiliki wewenang untuk menyimpan data kelulusan yudisium.');
        }

        if ($pengajuan->layanan?->kode !== YudisiumService::KODE_LAYANAN_YUDISIUM && $pengajuan->layanan?->slug !== 'yudisium') {
            abort(404);
        }

        if (in_array($pengajuan->status->value, ['Diterbitkan', 'Selesai', 'Ditolak'], true)) {
            throw ValidationException::withMessages([
                'yudisium' => 'Data kelulusan tidak dapat diubah karena pengajuan sudah berada pada status akhir.',
            ]);
        }

        $validated = $request->validate([
            'ipk' => [
                'required',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $pesan = KolomLayanan::pesanGalatIpk($value, 'IPK Kumulatif', 2.0, 4.0);
                    if ($pesan !== null) {
                        $fail($pesan);
                    }
                },
            ],
            'total_sks' => ['required', 'integer', 'min:144'],
            'tanggal_lulus' => ['required', 'date'],
            'aksi' => ['nullable', 'in:simpan,terbitkan'],
        ], [
            'ipk.required' => 'IPK Kumulatif wajib diisi.',
            'total_sks.required' => 'Total SKS Lulus wajib diisi.',
            'total_sks.integer' => 'Total SKS Lulus harus berupa angka bulat.',
            'total_sks.min' => 'Total SKS kelulusan program sarjana minimal 144 SKS.',
            'tanggal_lulus.required' => 'Tanggal Lulus wajib diisi.',
            'tanggal_lulus.date' => 'Format Tanggal Lulus tidak valid.',
        ]);

        $ipk = (float) str_replace(',', '.', trim((string) $validated['ipk']));
        $aksi = (string) ($validated['aksi'] ?? 'simpan');

        if ($aksi === 'terbitkan') {
            $hasil = $yudisiumService->simpanDanTerbitkanSkl(
                $pengajuan,
                $user,
                $ipk,
                (int) $validated['total_sks'],
                (string) $validated['tanggal_lulus'],
                $this->penerbitanService
            );

            $nomorDokumen = $hasil['dokumen']->nomor_surat ?? '-';

            return redirect()->route('dasbor.admin-fakultas.antrean.show', $pengajuan->id)
                ->with('status', "Pengajuan tiket {$pengajuan->nomor_tiket} berhasil disetujui dan SKL resmi diterbitkan dengan nomor {$nomorDokumen}.");
        }

        $yudisiumService->inputManualKelulusanAdmin(
            $pengajuan,
            $user,
            $ipk,
            (int) $validated['total_sks'],
            (string) $validated['tanggal_lulus']
        );

        return back()
            ->with('status_yudisium', 'Data kelulusan yudisium berhasil disimpan. Periksa pratinjau SKL lalu klik Setujui & Terbitkan SKL jika sudah sesuai.')
            ->withFragment('seksi-yudisium');
    }

    /**
     * Kembalikan pengajuan yudisium ke Ketua Program Studi untuk verifikasi/koreksi nilai
     * sambil membatalkan Surat Persetujuan Yudisium (SPY) sebelumnya secara otomatis.
     */
    public function kembalikanYudisiumKeKaprodi(
        Request $request,
        Pengajuan $pengajuan,
        YudisiumService $yudisiumService
    ): RedirectResponse {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $user = Auth::user();
        if (! $user || ! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin])) {
            abort(403, 'Anda tidak memiliki wewenang untuk mengembalikan yudisium ke Ketua Program Studi.');
        }

        if ($pengajuan->layanan?->kode !== YudisiumService::KODE_LAYANAN_YUDISIUM && $pengajuan->layanan?->slug !== 'yudisium') {
            abort(404);
        }

        $validated = $request->validate([
            'alasan_pengembalian' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'alasan_pengembalian.required' => 'Alasan pengembalian ke Kaprodi wajib diisi.',
            'alasan_pengembalian.min' => 'Alasan pengembalian minimal 5 karakter.',
            'alasan_pengembalian.max' => 'Alasan pengembalian maksimal 1000 karakter.',
        ]);

        $yudisiumService->kembalikanKeKaprodi($pengajuan, $user, $validated['alasan_pengembalian']);

        return redirect()->route('dasbor.admin-fakultas.antrean.show', $pengajuan->id)
            ->with('status_yudisium', 'Pengajuan yudisium berhasil dikembalikan ke Ketua Program Studi. Surat Persetujuan Yudisium sebelumnya telah dibatalkan otomatis.')
            ->withFragment('seksi-yudisium');
    }

    /**
     * Sahkan TTD digital a.n. Ketua Program Studi pada Formulir Pendaftaran Remedial
     * oleh Admin Fakultas, Dekan, Wakil Dekan, atau Super Admin (Kaprodi tetap berhak mencabut).
     */
    public function sahkanRemedial(
        Request $request,
        Pengajuan $pengajuan,
        RemedialService $remedialService
    ): RedirectResponse {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $user = Auth::user();
        if (! $user || ! $remedialService->bolehSahkanKaprodi($user, $pengajuan)) {
            abort(403, 'Anda tidak berwenang mengesahkan Formulir Pendaftaran Remedial ini.');
        }

        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $dokumen = $remedialService->sahkanKaprodi($pengajuan, $user, $validated['catatan'] ?? null);

        return back()
            ->with('status_remedial', "Formulir Pendaftaran Remedial ({$dokumen->nomor_surat}) berhasil disahkan secara digital.")
            ->withFragment('seksi-remedial');
    }

    /**
     * Cabut pengesahan TTD digital Kaprodi pada Formulir Pendaftaran Remedial (khusus Kaprodi prodi terkait / Super Admin).
     */
    public function cabutRemedial(
        Request $request,
        Pengajuan $pengajuan,
        RemedialService $remedialService
    ): RedirectResponse {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $user = Auth::user();
        if (! $user || ! $remedialService->bolehCabutPengesahanKaprodi($user, $pengajuan)) {
            abort(403, 'Hanya Ketua Program Studi terkait atau Super Admin yang berwenang mencabut pengesahan Kaprodi.');
        }

        $validated = $request->validate([
            'alasan_pencabutan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'alasan_pencabutan.required' => 'Alasan pencabutan pengesahan Kaprodi wajib diisi.',
            'alasan_pencabutan.min' => 'Alasan pencabutan minimal 5 karakter.',
        ]);

        $remedialService->cabutPengesahanKaprodi($pengajuan, $user, $validated['alasan_pencabutan']);

        return back()
            ->with('status_remedial', 'Pengesahan TTD digital Kaprodi pada Formulir Pendaftaran Remedial berhasil dicabut.')
            ->withFragment('seksi-remedial');
    }

    /**
     * Sahkan paraf digital a.n. Dosen PA oleh Admin Fakultas / Pimpinan (fallback saat PA berhalangan).
     */
    public function sahkanPaTtdLuar(
        Request $request,
        Pengajuan $pengajuan,
        PersetujuanTtdLuarService $ttdLuarService
    ): RedirectResponse {
        $this->pastikanBisaDiverifikasi($pengajuan);
        $user = Auth::user();
        abort_unless($user && $ttdLuarService->bolehSahkanDosenPa($user, $pengajuan), 403);

        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $ttdLuarService->sahkanDosenPa($pengajuan, $user, $validated['catatan'] ?? null);

        return back()
            ->with('status', 'Paraf digital a.n. Dosen Pembimbing Akademik berhasil disahkan.')
            ->withFragment('seksi-ttd-luar');
    }

    /**
     * Sahkan TTD digital a.n. Ketua Program Studi oleh Admin Fakultas / Pimpinan (fallback saat Kaprodi berhalangan).
     */
    public function sahkanKaprodiTtdLuar(
        Request $request,
        Pengajuan $pengajuan,
        PersetujuanTtdLuarService $ttdLuarService
    ): RedirectResponse {
        $this->pastikanBisaDiverifikasi($pengajuan);
        $user = Auth::user();
        abort_unless($user && $ttdLuarService->bolehSahkanKaprodi($user, $pengajuan), 403);

        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $ttdLuarService->sahkanKaprodi($pengajuan, $user, $validated['catatan'] ?? null);

        return back()
            ->with('status', 'TTD digital a.n. Ketua Program Studi berhasil disahkan.')
            ->withFragment('seksi-ttd-luar');
    }

    /**
     * Minta mahasiswa mengunggah ulang hasil scan berparaf tanpa membatalkan nomor surat atau TTD Dekan.
     */
    public function mintaUnggahUlangScan(
        Request $request,
        Pengajuan $pengajuan,
        PersetujuanTtdLuarService $ttdLuarService
    ): RedirectResponse {
        $this->pastikanBisaDiverifikasi($pengajuan);
        $user = Auth::user();
        abort_unless($user && $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin]), 403);

        $validated = $request->validate([
            'catatan_revisi_scan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'catatan_revisi_scan.required' => 'Alasan permintaan unggah ulang scan wajib diisi.',
            'catatan_revisi_scan.min' => 'Alasan permintaan unggah ulang scan minimal 5 karakter.',
        ]);

        $ttdLuarService->mintaUnggahUlangScan($pengajuan, $validated['catatan_revisi_scan'], $user);

        return redirect()->route('dasbor.admin-fakultas.antrean.show', $pengajuan->id)
            ->with('status', 'Permintaan unggah ulang scan persetujuan telah dikirim ke pemohon tanpa membatalkan TTD Dekan.');
    }

    /**
     * Konfirmasi akhir kelengkapan scan berparaf -> ubah status Dokumen menjadi Sah Final dan Pengajuan Selesai.
     */
    public function konfirmasiSelesaiTtdLuar(
        Request $request,
        Pengajuan $pengajuan,
        PersetujuanTtdLuarService $ttdLuarService
    ): RedirectResponse {
        $this->pastikanBisaDiverifikasi($pengajuan);
        $user = Auth::user();
        abort_unless($user && $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin]), 403);

        $validated = $request->validate([
            'cek_kode_kontrol' => ['nullable', 'boolean'],
            'cek_data_identitas' => ['nullable', 'boolean'],
            'cek_paraf_lengkap' => ['nullable', 'boolean'],
            'cek_keterbacaan' => ['nullable', 'boolean'],
            'catatan_konfirmasi' => ['nullable', 'string', 'max:1000'],
        ]);

        $checklist = [
            'kode_kontrol_cocok' => (bool) ($validated['cek_kode_kontrol'] ?? false),
            'data_identitas_sesuai' => (bool) ($validated['cek_data_identitas'] ?? false),
            'ttd_paraf_lengkap' => (bool) ($validated['cek_paraf_lengkap'] ?? false),
            'scan_terbaca_utuh' => (bool) ($validated['cek_keterbacaan'] ?? false),
        ];

        $ttdLuarService->konfirmasiSelesai(
            pengajuan: $pengajuan,
            admin: $user,
            checklist: $checklist,
            catatan: $validated['catatan_konfirmasi'] ?? null
        );

        return redirect()->route('dasbor.admin-fakultas.antrean.show', $pengajuan->id)
            ->with('status', "Permohonan {$pengajuan->nomor_tiket} telah dikonfirmasi Selesai. Status verifikasi QR dokumen kini Sah & Lengkap.");
    }
}
