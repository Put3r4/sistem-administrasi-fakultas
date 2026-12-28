<?php

namespace App\Http\Controllers;

use App\Enums\KategoriTagihan;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\StatusTagihanMahasiswa;
use App\Models\AuditLog;
use App\Models\LinimasaPengajuan;
use App\Models\MasterItemTagihan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\PersyaratanLayanan;
use App\Models\Prodi;
use App\Models\RekeningTagihanProdi;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\TagihanMahasiswa;
use App\Notifications\PerluRevisi;
use App\Services\BerkasService;
use App\Services\PembayaranEksporService;
use App\Services\PembayaranLayananService;
use App\Services\PengaturanService;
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

    /**
     * Daftar kategori yang dapat diatur pada panel terpadu Biaya & Rekening Pembayaran
     * (Aktif Kuliah Kembali dikecualikan karena tidak dipungut biaya fakultas).
     *
     * @var list<string>
     */
    public const JENIS_PENGATURAN_PEMBAYARAN = ['cuti', 'yudisium', 'remedial', 'skripsi', 'praktikum'];

    public function __construct(
        protected PembayaranLayananService $pembayaranService,
        protected PembayaranEksporService $pembayaranEksporService,
        protected PengaturanService $pengaturanService,
    ) {}

    /**
     * Tampilkan antrean verifikasi pembayaran layanan, tagihan, piutang,
     * pengaturan terpadu biaya & rekening, serta filter ekspor Excel.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user || ! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            abort(403, 'Akses ditolak. Anda tidak berwenang mengakses antrean pembayaran.');
        }

        $sumber = (string) $request->input('sumber', 'layanan');
        if (! in_array($sumber, ['layanan', 'tagihan', 'pengaturan'], true)) {
            $sumber = 'layanan';
        }

        $statusFilter = (string) $request->input('status', 'semua');
        if (! in_array($statusFilter, ['semua', 'menunggu', 'lunas', 'ditolak', 'piutang'], true)) {
            $statusFilter = 'semua';
        }

        $layananFilter = (string) $request->input('layanan', 'semua');
        if (! in_array($layananFilter, ['semua', 'cuti', 'aktif_kembali', 'remedial', 'yudisium'], true)) {
            $layananFilter = 'semua';
        }

        $periodeFilter = (string) $request->input('periode_id', 'semua');
        $tanggalMulai = trim((string) $request->input('tanggal_mulai', ''));
        $tanggalSelesai = trim((string) $request->input('tanggal_selesai', ''));
        $cari = (string) $request->input('q', '');
        $jenisPengaturanAktif = (string) $request->input('jenis', old('jenis_pengaturan', 'yudisium'));
        if (! in_array($jenisPengaturanAktif, self::JENIS_PENGATURAN_PEMBAYARAN, true)) {
            $jenisPengaturanAktif = 'yudisium';
        }

        $query = $this->pembayaranService->queryDasar();
        $this->pembayaranService->terapkanFilter($query, [
            'q' => $cari,
            'layanan' => $layananFilter,
            'status' => $statusFilter,
            'periode_id' => $periodeFilter,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
        ]);

        $daftarPengajuan = $query->latest()->paginate(15)->withQueryString();

        // Statistik keseluruhan layanan pembayaran (Cuti, Remedial & Yudisium + riwayat lama)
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

        $piutangLayanan = $this->pembayaranService->hitungPiutangLayanan($semuaPengajuanBayar);

        // Statistik + antrean Tagihan Praktikum / Skripsi / Cuti
        $tagihanMenungguCount = 0;
        $tagihanLunasCount = 0;
        $tagihanNominalLunas = 0;
        $piutangTagihanNominal = 0;
        $piutangTagihanCount = 0;
        $antreanTagihan = collect();

        if (Schema::hasTable('tagihan_mahasiswa')) {
            $statusPiutangTagihan = [
                StatusTagihanMahasiswa::BelumLunas->value,
                StatusTagihanMahasiswa::PerluRevisi->value,
                StatusTagihanMahasiswa::MenungguVerifikasi->value,
                StatusTagihanMahasiswa::TidakBayar->value,
            ];

            $tagihanMenungguCount = TagihanMahasiswa::query()
                ->where('status', StatusTagihanMahasiswa::MenungguVerifikasi->value)
                ->count();
            $tagihanLunasCount = TagihanMahasiswa::query()
                ->where('status', StatusTagihanMahasiswa::Lunas->value)
                ->count();
            $tagihanNominalLunas = (int) TagihanMahasiswa::query()
                ->where('status', StatusTagihanMahasiswa::Lunas->value)
                ->sum('nominal_total');
            $piutangTagihanCount = TagihanMahasiswa::query()
                ->whereIn('status', $statusPiutangTagihan)
                ->count();
            $piutangTagihanNominal = (int) TagihanMahasiswa::query()
                ->whereIn('status', $statusPiutangTagihan)
                ->sum('nominal_total');

            $antreanTagihan = TagihanMahasiswa::query()
                ->with(['tagihan.periode', 'tagihanProdi.prodi', 'user.profilMahasiswa', 'dokumen'])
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

        $daftarPeriode = Schema::hasTable('periode_akademik')
            ? PeriodeAkademik::query()->orderByDesc('tahun_mulai')->orderByDesc('id')->get()
            : collect();

        $daftarTahunAkademik = $daftarPeriode
            ->map(fn (PeriodeAkademik $p): string => "{$p->tahun_mulai}/{$p->tahun_selesai}")
            ->filter(fn (string $v): bool => $v !== '/')
            ->unique()
            ->values();

        $daftarProdi = Schema::hasTable('prodi')
            ? Prodi::query()
                ->with([
                    'rekeningTagihan',
                    'masterItemTagihan' => fn ($q) => $q
                        ->where('kategori', KategoriTagihan::Praktikum->value)
                        ->orderBy('urutan')
                        ->orderBy('nama_item'),
                ])
                ->orderBy('nama')
                ->get()
            : collect();

        $pengaturanPembayaran = $this->pengaturanService->ringkasanPengaturanPembayaran();
        $biayaCutiPerProdi = $this->pengaturanService->daftarBiayaCutiPerProdi($daftarProdi);

        $prodiPraktikumPayload = $daftarProdi->mapWithKeys(function (Prodi $prodi): array {
            $rek = $prodi->rekeningTagihan;

            return [
                (string) $prodi->id => [
                    'id' => $prodi->id,
                    'nama' => $prodi->nama,
                    'nama_bank' => $rek?->nama_bank ?? '',
                    'nomor_rekening' => $rek?->nomor_rekening ?? '',
                    'atas_nama_rekening' => $rek?->atas_nama_rekening ?? '',
                    'items' => $prodi->masterItemTagihan->map(fn (MasterItemTagihan $item): array => [
                        'id' => $item->id,
                        'nama_item' => $item->nama_item,
                        'nominal_default' => (int) $item->nominal_default,
                        'aktif' => (bool) $item->aktif,
                    ])->values()->all(),
                ],
            ];
        })->all();

        return view('dasbor.admin-fakultas.pembayaran', [
            'daftarPengajuan' => $daftarPengajuan,
            'pembayaranService' => $this->pembayaranService,
            'menungguCount' => $menungguCount + $tagihanMenungguCount,
            'lunasCount' => $lunasCount + $tagihanLunasCount,
            'ditolakCount' => $ditolakCount,
            'nominalLunasTotal' => $nominalLunasTotal + $tagihanNominalLunas,
            'piutangTotal' => $piutangLayanan['nominal'] + $piutangTagihanNominal,
            'piutangCount' => $piutangLayanan['jumlah'] + $piutangTagihanCount,
            'piutangLayananNominal' => $piutangLayanan['nominal'],
            'piutangLayananCount' => $piutangLayanan['jumlah'],
            'piutangLayananTanpaNominal' => $piutangLayanan['tanpa_nominal_count'],
            'piutangTagihanNominal' => $piutangTagihanNominal,
            'piutangTagihanCount' => $piutangTagihanCount,
            'menungguLayananCount' => $menungguCount,
            'menungguTagihanCount' => $tagihanMenungguCount,
            'antreanTagihan' => $antreanTagihan,
            'sumber' => $sumber,
            'statusFilter' => $statusFilter,
            'layananFilter' => $layananFilter,
            'periodeFilter' => $periodeFilter,
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'cari' => $cari,
            'daftarPeriode' => $daftarPeriode,
            'daftarTahunAkademik' => $daftarTahunAkademik,
            'daftarProdi' => $daftarProdi,
            'pengaturanPembayaran' => $pengaturanPembayaran,
            'biayaCutiPerProdi' => $biayaCutiPerProdi,
            'prodiPraktikumPayload' => $prodiPraktikumPayload,
            'jenisPengaturanAktif' => $jenisPengaturanAktif,
            'adalahSuperAdmin' => $user->punyaPeran(PeranKode::SuperAdmin),
        ]);
    }

    /**
     * Simpan pengaturan biaya & rekening tujuan secara terpusat berdasarkan jenis pembayaran terpilih.
     * Perubahan hanya berlaku untuk transaksi/tagihan baru dan tidak mengubah riwayat lama.
     */
    public function simpanPengaturan(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            abort(403, 'Akses ditolak. Hanya Admin Fakultas atau Super Admin yang berwenang mengatur biaya dan rekening pembayaran.');
        }

        $input = $request->all();
        if (array_key_exists('nominal', $input) && trim((string) $input['nominal']) !== '') {
            $input['nominal'] = $this->pembayaranService->normalisasiInputNominal($input['nominal']);
        }
        if (isset($input['biaya_cuti_prodi']) && is_array($input['biaya_cuti_prodi'])) {
            foreach ($input['biaya_cuti_prodi'] as $prodiKey => $nilaiProdi) {
                if (trim((string) $nilaiProdi) !== '') {
                    $input['biaya_cuti_prodi'][$prodiKey] = $this->pembayaranService->normalisasiInputNominal($nilaiProdi);
                }
            }
        }

        $jenis = (string) ($input['jenis_pengaturan'] ?? '');
        $rules = [
            'jenis_pengaturan' => ['required', 'in:'.implode(',', self::JENIS_PENGATURAN_PEMBAYARAN)],
            'nama_bank' => ['required', 'string', 'max:80'],
            'nomor_rekening' => ['required', 'string', 'max:50'],
            'atas_nama_rekening' => ['required', 'string', 'max:150'],
        ];

        if ($jenis === 'praktikum') {
            $rules['prodi_id'] = ['required', 'integer', 'exists:prodi,id'];
        } elseif ($jenis === 'cuti') {
            $rules['nominal'] = ['required_without:biaya_cuti_prodi', 'nullable', 'integer', 'min:1', 'max:1000000000'];
            $rules['biaya_cuti_prodi'] = ['required_without:nominal', 'nullable', 'array', 'min:1'];
            $rules['biaya_cuti_prodi.*'] = ['required', 'integer', 'min:1', 'max:1000000000'];
        } else {
            $rules['nominal'] = ['required', 'integer', 'min:1', 'max:1000000000'];
        }

        $validator = Validator::make($input, $rules, [
            'jenis_pengaturan.required' => 'Pilih jenis pembayaran terlebih dahulu.',
            'jenis_pengaturan.in' => 'Jenis pembayaran tidak didukung pada pengaturan tarif fakultas.',
            'nominal.required' => 'Nominal biaya wajib diisi.',
            'nominal.required_without' => 'Minimal isi tarif cuti per prodi atau tarif bawaan cuti.',
            'nominal.integer' => 'Nominal biaya harus berupa angka bulat dalam Rupiah.',
            'nominal.min' => 'Nominal biaya minimal Rp 1.',
            'biaya_cuti_prodi.required_without' => 'Tarif biaya cuti per program studi wajib diisi.',
            'biaya_cuti_prodi.*.required' => 'Tarif biaya cuti pada setiap program studi wajib diisi.',
            'biaya_cuti_prodi.*.integer' => 'Tarif biaya cuti per program studi harus berupa angka bulat dalam Rupiah.',
            'biaya_cuti_prodi.*.min' => 'Tarif biaya cuti per program studi minimal Rp 1.',
            'biaya_cuti_prodi.*.max' => 'Tarif biaya cuti per program studi melebihi batas maksimal.',
            'nama_bank.required' => 'Nama bank wajib diisi.',
            'nomor_rekening.required' => 'Nomor rekening wajib diisi.',
            'atas_nama_rekening.required' => 'Atas nama rekening wajib diisi.',
            'prodi_id.required' => 'Program studi wajib dipilih untuk rekening praktikum.',
        ]);

        if ($jenis === 'cuti' && isset($input['biaya_cuti_prodi']) && is_array($input['biaya_cuti_prodi'])) {
            $validator->after(function (\Illuminate\Validation\Validator $val) use ($input): void {
                $prodiIdsValid = Prodi::query()->pluck('id')->map(fn ($id): string => (string) $id)->all();
                foreach (array_keys($input['biaya_cuti_prodi']) as $prodiIdKey) {
                    if (! in_array((string) $prodiIdKey, $prodiIdsValid, true)) {
                        $val->errors()->add('biaya_cuti_prodi', 'Program studi yang dipilih untuk tarif cuti tidak valid.');
                        break;
                    }
                }
            });
        }

        $validated = $validator->validate();

        $bank = trim($validated['nama_bank']);
        $nomor = trim($validated['nomor_rekening']);
        $atasNama = trim($validated['atas_nama_rekening']);

        if ($jenis === 'praktikum') {
            $prodi = Prodi::findOrFail((int) $validated['prodi_id']);
            $rekening = RekeningTagihanProdi::query()->updateOrCreate(
                ['prodi_id' => $prodi->id],
                [
                    'nama_bank' => $bank,
                    'nomor_rekening' => $nomor,
                    'atas_nama_rekening' => $atasNama,
                    'aktif' => true,
                ]
            );

            AuditLog::catat(
                aksi: 'ubah_pengaturan_pembayaran',
                objekTipe: 'rekening_tagihan_prodi',
                objekId: (string) $rekening->id,
                data: [
                    'jenis' => 'praktikum',
                    'prodi_id' => $prodi->id,
                    'prodi_nama' => $prodi->nama,
                    'nama_bank' => $bank,
                    'nomor_rekening' => $nomor,
                    'atas_nama_rekening' => $atasNama,
                ],
                pelaku: $user
            );

            return redirect()
                ->route('dasbor.admin-fakultas.pembayaran', [
                    'sumber' => 'pengaturan',
                    'jenis' => 'praktikum',
                    'prodi_id' => $prodi->id,
                ])
                ->with('sukses', "Rekening Praktikum Program Studi {$prodi->nama} berhasil diperbarui.");
        }

        if ($jenis === 'cuti') {
            $lama = $this->pengaturanService->ringkasanPengaturanPembayaran()['cuti'] ?? [];
            $pasanganCuti = [
                'cuti_rekening_bank' => $bank,
                'cuti_rekening_nomor' => $nomor,
                'cuti_rekening_atas_nama' => $atasNama,
            ];

            if (! empty($validated['nominal'])) {
                $pasanganCuti['cuti_biaya'] = (string) (int) $validated['nominal'];
            }

            $tarifProdiBaru = [];
            if (! empty($validated['biaya_cuti_prodi']) && is_array($validated['biaya_cuti_prodi'])) {
                foreach ($validated['biaya_cuti_prodi'] as $prodiIdKey => $nominalProdi) {
                    $prodiIdInt = (int) $prodiIdKey;
                    $nominalInt = (int) $nominalProdi;
                    $pasanganCuti[$this->pengaturanService->kunciBiayaCutiProdi($prodiIdInt)] = (string) $nominalInt;
                    $tarifProdiBaru[(string) $prodiIdInt] = $nominalInt;
                }
            }

            $this->simpanKunciPengaturan($pasanganCuti, $user->id);

            AuditLog::catat(
                aksi: 'ubah_pengaturan_pembayaran',
                objekTipe: 'pengaturan_sistem',
                objekId: 'cuti',
                data: [
                    'jenis' => 'cuti',
                    'lama' => $lama,
                    'baru' => [
                        'nominal_default' => ! empty($validated['nominal']) ? (int) $validated['nominal'] : $this->pengaturanService->biayaCuti(),
                        'per_prodi' => $tarifProdiBaru,
                        'nama_bank' => $bank,
                        'nomor_rekening' => $nomor,
                        'atas_nama_rekening' => $atasNama,
                    ],
                ],
                pelaku: $user
            );

            return redirect()
                ->route('dasbor.admin-fakultas.pembayaran', [
                    'sumber' => 'pengaturan',
                    'jenis' => 'cuti',
                ])
                ->with('sukses', 'Tarif Cuti Akademik per Program Studi dan rekening bersama berhasil diperbarui. Pengajuan dan tagihan lama tetap menggunakan nominal saat diterbitkan.');
        }

        $nominalBaru = (int) $validated['nominal'];
        $lama = $this->pengaturanService->ringkasanPengaturanPembayaran()[$jenis] ?? [];

        match ($jenis) {
            'yudisium' => $this->simpanKunciPengaturan([
                'yudisium_biaya' => (string) $nominalBaru,
                'yudisium_rekening_bank' => $bank,
                'yudisium_rekening_nomor' => $nomor,
                'yudisium_rekening_atas_nama' => $atasNama,
            ], $user->id),
            'remedial' => $this->simpanKunciPengaturan([
                'remedial_biaya_per_sks' => (string) $nominalBaru,
                'remedial_rekening_bank' => $bank,
                'remedial_rekening_nomor' => $nomor,
                'remedial_rekening_atas_nama' => $atasNama,
            ], $user->id),
            'skripsi' => $this->simpanKunciPengaturan([
                'skripsi_biaya_default' => (string) $nominalBaru,
                'rekening_fakultas_bank' => $bank,
                'rekening_fakultas_nomor' => $nomor,
                'rekening_fakultas_atas_nama' => $atasNama,
            ], $user->id),
        };

        if ($jenis === 'yudisium' && Schema::hasTable('persyaratan_layanan')) {
            $biayaFormat = number_format($nominalBaru, 0, ',', '.');
            PersyaratanLayanan::query()
                ->where('kode_slot', 'bukti_bayar_yudisium')
                ->update([
                    'nama_persyaratan' => "Bukti Struk Bayar Yudisium Rp {$biayaFormat}",
                ]);
        }

        $labelJenis = $this->pengaturanService->ringkasanPengaturanPembayaran()[$jenis]['label'] ?? ucfirst($jenis);

        AuditLog::catat(
            aksi: 'ubah_pengaturan_pembayaran',
            objekTipe: 'pengaturan_sistem',
            objekId: $jenis,
            data: [
                'jenis' => $jenis,
                'lama' => $lama,
                'baru' => [
                    'nominal' => $nominalBaru,
                    'nama_bank' => $bank,
                    'nomor_rekening' => $nomor,
                    'atas_nama_rekening' => $atasNama,
                ],
            ],
            pelaku: $user
        );

        return redirect()
            ->route('dasbor.admin-fakultas.pembayaran', [
                'sumber' => 'pengaturan',
                'jenis' => $jenis,
            ])
            ->with('sukses', "Biaya dan rekening {$labelJenis} berhasil diperbarui. Tagihan dan pengajuan lama tetap menggunakan nominal saat diterbitkan.");
    }

    /**
     * Tambah atau perbarui item tarif Praktikum per prodi langsung dari panel terpadu menu Pembayaran.
     */
    public function simpanItemPraktikum(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            abort(403, 'Akses ditolak.');
        }

        $input = $request->all();
        if (array_key_exists('nominal_default', $input) && trim((string) $input['nominal_default']) !== '') {
            $input['nominal_default'] = $this->pembayaranService->normalisasiInputNominal($input['nominal_default']);
        }

        $validated = Validator::make($input, [
            'item_id' => ['nullable', 'integer', 'exists:master_item_tagihan,id'],
            'prodi_id' => ['required', 'integer', 'exists:prodi,id'],
            'nama_item' => ['required', 'string', 'max:150'],
            'nominal_default' => ['required', 'integer', 'min:1', 'max:1000000000'],
        ], [
            'prodi_id.required' => 'Program studi wajib dipilih.',
            'nama_item.required' => 'Nama item praktikum wajib diisi.',
            'nominal_default.required' => 'Nominal tarif praktikum wajib diisi.',
            'nominal_default.integer' => 'Nominal tarif praktikum harus berupa angka bulat.',
        ])->validate();

        if (! empty($validated['item_id'])) {
            $item = MasterItemTagihan::findOrFail((int) $validated['item_id']);
            $item->update([
                'prodi_id' => (int) $validated['prodi_id'],
                'kategori' => KategoriTagihan::Praktikum->value,
                'nama_item' => trim($validated['nama_item']),
                'nominal_default' => (int) $validated['nominal_default'],
                'aktif' => true,
            ]);
            $aksi = 'ubah_master_item_tagihan';
            $pesan = 'Tarif praktikum berhasil diperbarui.';
        } else {
            $urutan = ((int) MasterItemTagihan::where('prodi_id', (int) $validated['prodi_id'])
                ->where('kategori', KategoriTagihan::Praktikum->value)
                ->max('urutan')) + 1;

            $item = MasterItemTagihan::create([
                'prodi_id' => (int) $validated['prodi_id'],
                'kategori' => KategoriTagihan::Praktikum->value,
                'nama_item' => trim($validated['nama_item']),
                'nominal_default' => (int) $validated['nominal_default'],
                'urutan' => $urutan,
                'aktif' => true,
            ]);
            $aksi = 'tambah_master_item_tagihan';
            $pesan = 'Tarif praktikum berhasil ditambahkan.';
        }

        AuditLog::catat(
            aksi: $aksi,
            objekTipe: 'master_item_tagihan',
            objekId: (string) $item->id,
            data: [
                'prodi_id' => $item->prodi_id,
                'kategori' => KategoriTagihan::Praktikum->value,
                'nama_item' => $item->nama_item,
                'nominal_default' => $item->nominal_default,
            ],
            pelaku: $user
        );

        return redirect()
            ->route('dasbor.admin-fakultas.pembayaran', [
                'sumber' => 'pengaturan',
                'jenis' => 'praktikum',
                'prodi_id' => $item->prodi_id,
            ])
            ->with('sukses', $pesan);
    }

    /**
     * Hapus item tarif default Praktikum dari panel terpadu menu Pembayaran.
     */
    public function hapusItemPraktikum(Request $request, MasterItemTagihan $item): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            abort(403, 'Akses ditolak.');
        }

        $prodiId = $item->prodi_id;
        $dataAudit = [
            'prodi_id' => $item->prodi_id,
            'nama_item' => $item->nama_item,
            'nominal_default' => $item->nominal_default,
        ];
        $id = $item->id;
        $item->delete();

        AuditLog::catat(
            aksi: 'hapus_master_item_tagihan',
            objekTipe: 'master_item_tagihan',
            objekId: (string) $id,
            data: $dataAudit,
            pelaku: $user
        );

        return redirect()
            ->route('dasbor.admin-fakultas.pembayaran', [
                'sumber' => 'pengaturan',
                'jenis' => 'praktikum',
                'prodi_id' => $prodiId,
            ])
            ->with('sukses', 'Tarif praktikum berhasil dihapus.');
    }

    /**
     * Konfirmasi pembayaran telah lunas oleh Admin Fakultas / Super Admin beserta penerbitan kwitansi otomatis.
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

        $pengajuan->loadMissing(['layanan', 'statusPersyaratan.persyaratan', 'user.profilMahasiswa']);
        $nominalBawaan = $this->pembayaranService->nominalPembayaran($pengajuan);
        $butuhNominalFallback = $nominalBawaan <= 0;

        $inputDisiapkan = $request->all();
        if ($butuhNominalFallback && array_key_exists('nominal_bayar', $inputDisiapkan)) {
            $inputDisiapkan['nominal_bayar'] = $this->pembayaranService->normalisasiInputNominal($inputDisiapkan['nominal_bayar']);
        }

        $rules = [
            'catatan_pembayaran' => ['nullable', 'string', 'max:500'],
        ];
        if ($butuhNominalFallback) {
            $rules['nominal_bayar'] = ['required', 'integer', 'min:1', 'max:1000000000'];
        }

        $validated = Validator::make($inputDisiapkan, $rules, [
            'nominal_bayar.required' => 'Nominal uang masuk wajib diisi untuk transaksi historis tanpa tarif baku.',
            'nominal_bayar.integer' => 'Nominal uang masuk harus berupa angka bulat dalam Rupiah.',
            'nominal_bayar.min' => 'Nominal uang masuk minimal Rp 1.',
            'nominal_bayar.max' => 'Nominal uang masuk melebihi batas maksimal yang diizinkan.',
            'catatan_pembayaran.max' => 'Catatan verifikasi maksimal 500 karakter.',
        ])->validate();

        // Verifikasi rutin otomatis menggunakan nominal baku dari tarif terdaftar (tanpa input manual)
        $nominalFinal = $butuhNominalFallback
            ? (int) $validated['nominal_bayar']
            : $nominalBawaan;

        $nominalTersimpan = $this->pembayaranService->verifikasiLunas(
            $pengajuan,
            $user,
            $nominalFinal,
            $validated['catatan_pembayaran'] ?? null
        );

        $pengajuan->refresh()->loadMissing('dokumenKwitansi');
        $nominalFormatted = number_format($nominalTersimpan, 0, ',', '.');
        $infoKwitansi = $pengajuan->dokumenKwitansi?->nomor_surat
            ? " Kwitansi {$pengajuan->dokumenKwitansi->nomor_surat} diterbitkan otomatis."
            : '';

        return back()->with(
            'sukses',
            "Pembayaran {$this->pembayaranService->labelSumberDana($pengajuan)} untuk tiket {$pengajuan->nomor_tiket} sebesar Rp {$nominalFormatted} berhasil diverifikasi lunas.{$infoKwitansi}"
        );
    }

    /**
     * Koreksi nominal uang masuk pada pembayaran yang sudah berstatus Lunas Sah (khusus Super Admin).
     */
    public function perbaruiNominal(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->punyaPeran(PeranKode::SuperAdmin)) {
            abort(403, 'Akses ditolak. Koreksi nominal pembayaran pasca-lunas hanya diizinkan untuk Super Admin.');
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

        if (
            in_array($pengajuan->status, [
                StatusPengajuan::MenungguTtdLuar,
                StatusPengajuan::MenungguKonfirmasiAkhir,
                StatusPengajuan::Diterbitkan,
                StatusPengajuan::Selesai,
            ], true)
            || $pengajuan->dokumenTerbitAktif()->exists()
        ) {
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

        $pengajuan->loadMissing(['layanan.persyaratan', 'statusPersyaratan.persyaratan', 'user', 'dokumenKwitansi']);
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

        if ($pengajuan->dokumenKwitansi && $pengajuan->dokumenKwitansi->isSah()) {
            $pengajuan->dokumenKwitansi->update([
                'status' => StatusDokumen::Dibatalkan,
                'dibatalkan_oleh' => $user->id,
                'dibatalkan_pada' => now(),
                'alasan_pembatalan' => "Bukti pembayaran ditolak: {$alasan}",
            ]);
            $pengajuan->forceFill(['dokumen_kwitansi_id' => null])->save();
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
     * Ekspor rekapitulasi pembayaran beserta label sumber dana, piutang, dan filter lengkap (.xlsx).
     */
    public function ekspor(Request $request): Response
    {
        $user = $request->user();
        if (! $user || ! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            abort(403, 'Akses ditolak.');
        }

        $scope = (string) ($request->input('scope') ?? $request->input('kategori') ?? PembayaranEksporService::SCOPE_SEMUA);
        $filter = [
            'q' => $request->input('q'),
            'status' => $request->input('status', 'semua'),
            'layanan' => $request->input('layanan', 'semua'),
            'periode_id' => $request->input('periode_id', 'semua'),
            'tahun_akademik' => $request->input('tahun_akademik', 'semua'),
            'tanggal_mulai' => $request->input('tanggal_mulai'),
            'tanggal_selesai' => $request->input('tanggal_selesai'),
        ];

        $binaryXlsx = $this->pembayaranEksporService->eksporXlsx($user, $scope, $filter);
        $prefix = match ($scope) {
            PembayaranEksporService::SCOPE_CUTI => 'rekap_pembayaran_cuti_akademik_',
            PembayaranEksporService::SCOPE_AKTIF_KEMBALI => 'rekap_pembayaran_aktif_kembali_',
            PembayaranEksporService::SCOPE_REMEDIAL => 'rekap_pembayaran_remedial_',
            PembayaranEksporService::SCOPE_YUDISIUM => 'rekap_pembayaran_yudisium_',
            PembayaranEksporService::SCOPE_LAYANAN => 'rekap_pembayaran_layanan_',
            PembayaranEksporService::SCOPE_TAGIHAN => 'rekap_pembayaran_tagihan_',
            PembayaranEksporService::SCOPE_PRAKTIKUM => 'rekap_pembayaran_praktikum_',
            PembayaranEksporService::SCOPE_SKRIPSI => 'rekap_pembayaran_skripsi_',
            PembayaranEksporService::SCOPE_TAGIHAN_CUTI => 'rekap_pembayaran_tagihan_cuti_',
            default => 'rekap_pembayaran_sumber_dana_',
        };
        $filename = $prefix.now('Asia/Makassar')->format('Ymd_His').'.xlsx';

        return response($binaryXlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Simpan sekelompok kunci pengaturan sistem secara atomik.
     *
     * @param  array<string, string>  $pasangan
     */
    protected function simpanKunciPengaturan(array $pasangan, int $userId): void
    {
        foreach ($pasangan as $kunci => $nilai) {
            $this->pengaturanService->set($kunci, $nilai, $userId);
        }
    }
}
