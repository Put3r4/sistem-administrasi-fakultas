<?php

namespace App\Services;

use App\Enums\KategoriTagihan;
use App\Enums\PeranKode;
use App\Enums\StatusTagihanMahasiswa;
use App\Models\Pengajuan;
use App\Models\TagihanMahasiswa;
use App\Models\User;
use App\Support\XlsxWorkbook;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Ekspor rekapitulasi pembayaran layanan administrasi dan tagihan ke Excel (.xlsx)
 * dengan pelabelan sumber dana yang jelas per jenis layanan dan kategori tagihan.
 */
class PembayaranEksporService
{
    public const SCOPE_SEMUA = 'semua';

    public const SCOPE_LAYANAN = 'layanan';

    public const SCOPE_CUTI = 'cuti';

    public const SCOPE_AKTIF_KEMBALI = 'aktif_kembali';

    public const SCOPE_REMEDIAL = 'remedial';

    public const SCOPE_YUDISIUM = 'yudisium';

    public const SCOPE_TAGIHAN = 'tagihan';

    public function __construct(
        protected PembayaranLayananService $pembayaranLayananService,
        protected NormalisasiService $normalisasiService,
    ) {}

    /**
     * Pastikan pengguna memiliki hak ekspor pada menu Pembayaran.
     *
     * @throws AuthorizationException
     */
    public function otorisasi(User $user): void
    {
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin])) {
            throw new AuthorizationException('Anda tidak memiliki wewenang untuk mengekspor rekapitulasi pembayaran.');
        }
    }

    /**
     * Hasilkan binary file .xlsx multi-sheet dengan label Sumber Dana yang terpisah jelas.
     *
     * @param  array{q?: string|null, status?: string|null, layanan?: string|null}  $filter
     */
    public function eksporXlsx(User $user, string $scope = self::SCOPE_SEMUA, array $filter = []): string
    {
        $this->otorisasi($user);

        $scopeValid = in_array($scope, [
            self::SCOPE_SEMUA,
            self::SCOPE_LAYANAN,
            self::SCOPE_CUTI,
            self::SCOPE_AKTIF_KEMBALI,
            self::SCOPE_REMEDIAL,
            self::SCOPE_YUDISIUM,
            self::SCOPE_TAGIHAN,
        ], true) ? $scope : self::SCOPE_SEMUA;

        $sertakanLayanan = $scopeValid !== self::SCOPE_TAGIHAN;
        $sertakanTagihan = in_array($scopeValid, [self::SCOPE_SEMUA, self::SCOPE_TAGIHAN], true);

        $dataLayanan = $sertakanLayanan
            ? $this->ambilDataLayanan($scopeValid, $filter)
            : collect();

        $dataTagihan = $sertakanTagihan
            ? $this->ambilDataTagihan($filter)
            : collect();

        $sheets = [];
        $sheets[] = [
            'nama' => 'Ringkasan Sumber Dana',
            'headers' => [
                'Sumber Dana',
                'Jumlah Transaksi',
                'Sudah Lunas',
                'Menunggu / Revisi',
                'Total Dana Masuk Lunas (Rp)',
                'Keterangan',
            ],
            'rows' => $this->bangunBarisRingkasan($dataLayanan, $dataTagihan, $sertakanLayanan, $sertakanTagihan),
        ];

        if ($sertakanLayanan) {
            $namaSheetLayanan = match ($scopeValid) {
                self::SCOPE_CUTI => 'Cuti Akademik (25% SPP)',
                self::SCOPE_AKTIF_KEMBALI => 'Aktif Kuliah Kembali',
                self::SCOPE_REMEDIAL => 'Ujian Remedial',
                self::SCOPE_YUDISIUM => 'Yudisium',
                default => 'Pembayaran Layanan',
            };

            $sheets[] = [
                'nama' => $namaSheetLayanan,
                'headers' => [
                    'No',
                    'Sumber Dana',
                    'Nomor Tiket',
                    'Nama Layanan',
                    'NIM',
                    'Nama Mahasiswa',
                    'Program Studi',
                    'Angkatan',
                    'Nominal (Rp)',
                    'Status Verifikasi',
                    'Tanggal Pengajuan',
                    'Tanggal Verifikasi',
                    'Verifikator',
                    'Catatan Verifikasi',
                ],
                'rows' => $this->formatBarisLayanan($dataLayanan),
            ];
        }

        if ($sertakanTagihan) {
            $sheets[] = [
                'nama' => 'Tagihan Praktikum & Skripsi',
                'headers' => [
                    'No',
                    'Sumber Dana',
                    'Judul Tagihan',
                    'Periode Akademik',
                    'NIM',
                    'Nama Mahasiswa',
                    'Program Studi',
                    'Angkatan',
                    'Nominal (Rp)',
                    'Bank Tujuan',
                    'No. Rekening Tujuan',
                    'Status Pembayaran',
                    'Tanggal Transfer',
                    'Tanggal Lunas',
                    'No. Kwitansi',
                    'Verifikator',
                ],
                'rows' => $this->formatBarisTagihan($dataTagihan),
            ];
        }

        return XlsxWorkbook::buat($sheets);
    }

    /**
     * Ambil koleksi pengajuan pembayaran layanan sesuai scope dan filter.
     *
     * @param  array{q?: string|null, status?: string|null, layanan?: string|null}  $filter
     * @return Collection<int, Pengajuan>
     */
    protected function ambilDataLayanan(string $scope, array $filter): Collection
    {
        $layananFilter = match ($scope) {
            self::SCOPE_CUTI => 'cuti',
            self::SCOPE_AKTIF_KEMBALI => 'aktif_kembali',
            self::SCOPE_REMEDIAL => 'remedial',
            self::SCOPE_YUDISIUM => 'yudisium',
            self::SCOPE_LAYANAN => (string) ($filter['layanan'] ?? 'semua'),
            default => 'semua',
        };

        $statusFilter = $scope === self::SCOPE_SEMUA
            ? 'semua'
            : (string) ($filter['status'] ?? 'semua');

        $query = $this->pembayaranLayananService->queryDasar();
        $this->pembayaranLayananService->terapkanFilter($query, [
            'q' => $filter['q'] ?? null,
            'layanan' => $layananFilter,
            'status' => $statusFilter,
        ]);

        return $query->latest()->get();
    }

    /**
     * Ambil koleksi Tagihan Praktikum & Skripsi untuk tab/sheet rekap sumber dana.
     *
     * @param  array{q?: string|null, status?: string|null, layanan?: string|null}  $filter
     * @return Collection<int, TagihanMahasiswa>
     */
    protected function ambilDataTagihan(array $filter): Collection
    {
        if (! Schema::hasTable('tagihan_mahasiswa')) {
            return collect();
        }

        $query = TagihanMahasiswa::query()
            ->with([
                'tagihan.periode',
                'tagihanProdi.prodi',
                'user.profilMahasiswa.prodi',
                'dokumen',
                'diverifikasiOleh',
            ])
            ->where('status', '!=', StatusTagihanMahasiswa::Dibatalkan->value);

        $cari = trim((string) ($filter['q'] ?? ''));
        if ($cari !== '') {
            $query->whereHas('user', function ($u) use ($cari): void {
                $u->where('nama', 'like', "%{$cari}%")
                    ->orWhereHas('profilMahasiswa', fn ($m) => $m->where('nim', 'like', "%{$cari}%"));
            });
        }

        return $query->orderByDesc('tagihan_id')->orderBy('id')->get();
    }

    /**
     * Bangun baris ringkasan rekap per sumber dana agar asal pemasukan mudah diaudit.
     *
     * @param  Collection<int, Pengajuan>  $dataLayanan
     * @param  Collection<int, TagihanMahasiswa>  $dataTagihan
     * @return list<list<array{nilai: string|int, tipe: string}>>
     */
    protected function bangunBarisRingkasan(
        Collection $dataLayanan,
        Collection $dataTagihan,
        bool $sertakanLayanan,
        bool $sertakanTagihan
    ): array {
        $baris = [];
        $grandTotalLunas = 0;
        $grandJumlahTransaksi = 0;
        $grandJumlahLunas = 0;
        $grandJumlahMenungguRevisi = 0;

        if ($sertakanLayanan) {
            $kelompokLayanan = $dataLayanan->groupBy(
                fn (Pengajuan $p): string => $this->pembayaranLayananService->labelSumberDana($p)
            );

            $urutanStandar = [
                'Cuti Akademik (25% SPP)',
                'Aktif Kuliah Kembali (SPP Daftar Ulang)',
                'Ujian Remedial',
                'Yudisium',
            ];

            $labelTersedia = $kelompokLayanan->keys()->all();
            $urutanTampil = array_values(array_unique(array_merge(
                array_values(array_intersect($urutanStandar, $labelTersedia)),
                array_values(array_diff($labelTersedia, $urutanStandar))
            )));

            foreach ($urutanTampil as $labelSumber) {
                /** @var Collection<int, Pengajuan> $items */
                $items = $kelompokLayanan->get($labelSumber, collect());
                $lunas = $items->filter(fn (Pengajuan $p): bool => $this->pembayaranLayananService->statusBayar($p) === 'lunas');
                $menungguAtauRevisi = $items->count() - $lunas->count();
                $totalNominalLunas = (int) $lunas->sum(fn (Pengajuan $p): int => $this->pembayaranLayananService->nominalPembayaran($p));

                $grandJumlahTransaksi += $items->count();
                $grandJumlahLunas += $lunas->count();
                $grandJumlahMenungguRevisi += $menungguAtauRevisi;
                $grandTotalLunas += $totalNominalLunas;

                $baris[] = [
                    XlsxWorkbook::selTeks($labelSumber),
                    XlsxWorkbook::selAngka($items->count()),
                    XlsxWorkbook::selAngka($lunas->count()),
                    XlsxWorkbook::selAngka($menungguAtauRevisi),
                    XlsxWorkbook::selAngka($totalNominalLunas),
                    XlsxWorkbook::selTeks('Pembayaran Layanan Administrasi'),
                ];
            }
        }

        if ($sertakanTagihan) {
            foreach ([KategoriTagihan::Praktikum, KategoriTagihan::Skripsi, KategoriTagihan::Cuti] as $kategori) {
                $items = $dataTagihan->filter(fn (TagihanMahasiswa $tm): bool => $tm->tagihan?->kategori === $kategori);
                $lunas = $items->where('status', StatusTagihanMahasiswa::Lunas);
                $menungguAtauRevisi = $items->whereIn('status', [
                    StatusTagihanMahasiswa::BelumLunas,
                    StatusTagihanMahasiswa::PerluRevisi,
                    StatusTagihanMahasiswa::MenungguVerifikasi,
                    StatusTagihanMahasiswa::TidakBayar,
                ])->count();
                $totalNominalLunas = (int) $lunas->sum('nominal_total');

                $grandJumlahTransaksi += $items->count();
                $grandJumlahLunas += $lunas->count();
                $grandJumlahMenungguRevisi += $menungguAtauRevisi;
                $grandTotalLunas += $totalNominalLunas;

                $baris[] = [
                    XlsxWorkbook::selTeks('Tagihan '.$kategori->label()),
                    XlsxWorkbook::selAngka($items->count()),
                    XlsxWorkbook::selAngka($lunas->count()),
                    XlsxWorkbook::selAngka($menungguAtauRevisi),
                    XlsxWorkbook::selAngka($totalNominalLunas),
                    XlsxWorkbook::selTeks('Modul Tagihan '.$kategori->label()),
                ];
            }
        }

        $baris[] = [
            XlsxWorkbook::selTeks('TOTAL KESELURUHAN DANA MASUK'),
            XlsxWorkbook::selAngka($grandJumlahTransaksi),
            XlsxWorkbook::selAngka($grandJumlahLunas),
            XlsxWorkbook::selAngka($grandJumlahMenungguRevisi),
            XlsxWorkbook::selAngka($grandTotalLunas),
            XlsxWorkbook::selTeks('Diekspor '.now('Asia/Makassar')->format('d/m/Y H.i').' WITA'),
        ];

        return $baris;
    }

    /**
     * Format detail baris pembayaran layanan dengan kolom Sumber Dana yang eksplisit.
     *
     * @param  Collection<int, Pengajuan>  $dataLayanan
     * @return list<list<array{nilai: string|int, tipe: string}>>
     */
    protected function formatBarisLayanan(Collection $dataLayanan): array
    {
        $rows = [];
        $nomor = 1;

        foreach ($dataLayanan as $p) {
            $statusKey = $this->pembayaranLayananService->statusBayar($p);
            $statusLabel = match ($statusKey) {
                'lunas' => 'Lunas Sah',
                'ditolak' => 'Perlu Revisi',
                default => 'Menunggu Validasi',
            };

            $statusSyarat = $this->pembayaranLayananService->temukanStatusSyaratBayar($p);
            $nominal = $this->pembayaranLayananService->nominalPembayaran($p);
            $profil = $p->user?->profilMahasiswa;
            $catatan = $statusKey === 'ditolak'
                ? ($statusSyarat?->catatan_revisi ?? '-')
                : ($this->pembayaranLayananService->catatanPembayaran($p) ?? '-');

            $rows[] = [
                XlsxWorkbook::selAngka($nomor++),
                XlsxWorkbook::selTeks($this->pembayaranLayananService->labelSumberDana($p)),
                XlsxWorkbook::selTeks((string) ($p->nomor_tiket ?? '-')),
                XlsxWorkbook::selTeks((string) ($p->layanan?->nama ?? '-')),
                XlsxWorkbook::selTeks((string) ($profil?->nim ?? '-')),
                XlsxWorkbook::selTeks((string) ($p->user?->nama ?? '-')),
                XlsxWorkbook::selTeks((string) ($profil?->prodi?->nama ?? '-')),
                XlsxWorkbook::selTeks((string) ($profil?->angkatan ?? '-')),
                XlsxWorkbook::selAngka($nominal),
                XlsxWorkbook::selTeks($statusLabel),
                XlsxWorkbook::selTeks($p->created_at?->timezone('Asia/Makassar')->format('Y-m-d H:i') ?? '-'),
                XlsxWorkbook::selTeks($statusSyarat?->diverifikasi_pada?->timezone('Asia/Makassar')->format('Y-m-d H:i') ?? '-'),
                XlsxWorkbook::selTeks((string) ($statusSyarat?->verifikator?->nama ?? '-')),
                XlsxWorkbook::selTeks((string) $catatan),
            ];
        }

        return $rows;
    }

    /**
     * Format detail baris tagihan Praktikum & Skripsi dengan kolom Sumber Dana.
     *
     * @param  Collection<int, TagihanMahasiswa>  $dataTagihan
     * @return list<list<array{nilai: string|int, tipe: string}>>
     */
    protected function formatBarisTagihan(Collection $dataTagihan): array
    {
        $rows = [];
        $nomor = 1;

        foreach ($dataTagihan as $tm) {
            $tagihan = $tm->tagihan;
            $tp = $tm->tagihanProdi;
            $user = $tm->user;
            $profil = $user?->profilMahasiswa;
            $sumberDana = $tagihan?->kategori ? 'Tagihan '.$tagihan->kategori->label() : 'Tagihan';

            $rows[] = [
                XlsxWorkbook::selAngka($nomor++),
                XlsxWorkbook::selTeks($sumberDana),
                XlsxWorkbook::selTeks((string) ($tagihan?->judul ?? '-')),
                XlsxWorkbook::selTeks((string) ($tagihan?->periode?->nama ?? '-')),
                XlsxWorkbook::selTeks((string) ($profil?->nim ?? '-')),
                XlsxWorkbook::selTeks((string) ($user?->nama ?? '-')),
                XlsxWorkbook::selTeks((string) ($tp?->prodi?->nama ?? $profil?->prodi?->nama ?? '-')),
                XlsxWorkbook::selTeks((string) ($profil?->angkatan ?? '-')),
                XlsxWorkbook::selAngka((int) $tm->nominal_total),
                XlsxWorkbook::selTeks((string) ($tp?->nama_bank ?? '-')),
                XlsxWorkbook::selTeks((string) ($tp?->nomor_rekening ?? '-')),
                XlsxWorkbook::selTeks($tm->status->label()),
                XlsxWorkbook::selTeks($tm->tanggal_transfer?->format('Y-m-d') ?? '-'),
                XlsxWorkbook::selTeks($tm->diverifikasi_pada?->timezone('Asia/Makassar')->format('Y-m-d H:i') ?? '-'),
                XlsxWorkbook::selTeks((string) ($tm->dokumen?->nomor_surat ?? '-')),
                XlsxWorkbook::selTeks((string) ($tm->diverifikasiOleh?->nama ?? '-')),
            ];
        }

        return $rows;
    }
}
