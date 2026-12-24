<?php

namespace App\Services;

use App\Enums\KategoriNomorSurat;
use App\Enums\KodeSurat;
use App\Models\AuditLog;
use App\Models\Dokumen;
use App\Models\PenghitungNomorSurat;
use App\Models\PeriodeAkademik;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class PenomoranUlangService
{
    public function __construct(
        protected PenomoranService $penomoranService,
        protected PenerbitanService $penerbitanService,
        protected NormalisasiService $normalisasiService,
    ) {}

    /**
     * Urutkan ulang surat dinas yang sudah terbit menjadi 4 deret kategori
     * (Permohonan, Peminjaman, SKL, Keuangan) per tahun kalender (12 bulan, Jan-Des).
     *
     * @return array{diubah: int, pdf_berhasil: int, pdf_gagal: list<array{id: int, nomor: string, alasan: string}>}
     */
    public function jalankan(bool $gambarUlangPdf = true, ?User $pelaku = null): array
    {
        $dokumen = Dokumen::query()
            ->with(['pengajuan.periode', 'pengajuan.layanan', 'peminjamanRuangan', 'peminjamanInventaris', 'tagihanMahasiswa.tagihan.periode'])
            ->whereNotNull('nomor_surat')
            ->where('kode_surat', '!=', 'SPY')
            ->orderBy('diterbitkan_pada')
            ->orderBy('id')
            ->get();

        /** @var Collection<string, Collection<int, Dokumen>> $kelompok */
        $kelompok = $dokumen->groupBy(function (Dokumen $item): string {
            $tahun = $this->tahunKalenderUntuk($item);
            $kategori = $this->kategoriUntuk($item);

            return "{$tahun}|{$kategori->value}";
        });

        $penghitungAda = PenghitungNomorSurat::query()
            ->get()
            ->keyBy(fn (PenghitungNomorSurat $item): string => "{$item->tahun}|{$item->kategori_nomor->value}");

        /** @var list<array{dokumen: Dokumen, tahun: int, tahun_akademik: int, kategori: KategoriNomorSurat, urut: int, nomor_lama: string, nomor_baru: string}> $rencana */
        $rencana = [];

        /** @var array<int, array<string, array{nomor_terakhir: int, nomor_awal: int}>> $ringkasanTahun */
        $ringkasanTahun = [];

        foreach ($kelompok as $kunci => $daftar) {
            [$tahunStr, $kategoriStr] = explode('|', (string) $kunci, 2);
            $tahun = (int) $tahunStr;
            $kategori = KategoriNomorSurat::from($kategoriStr);

            if (! isset($ringkasanTahun[$tahun])) {
                $ringkasanTahun[$tahun] = [];
                foreach (KategoriNomorSurat::cases() as $kat) {
                    /** @var PenghitungNomorSurat|null $counterAda */
                    $counterAda = $penghitungAda->get("{$tahun}|{$kat->value}");
                    $nomorAwalAda = max(1, (int) ($counterAda?->nomor_awal ?? 1));
                    $ringkasanTahun[$tahun][$kat->value] = [
                        'nomor_terakhir' => max((int) ($counterAda?->nomor_terakhir ?? 0), $nomorAwalAda - 1),
                        'nomor_awal' => $nomorAwalAda,
                    ];
                }
            }

            $nomorAwal = $ringkasanTahun[$tahun][$kategori->value]['nomor_awal'];
            $urut = $nomorAwal - 1;

            foreach ($daftar as $item) {
                $urut++;
                $nomorLama = (string) $item->nomor_surat;
                $nomorBaru = $this->bangunNomorBaru($item, $nomorLama, $urut);

                $rencana[] = [
                    'dokumen' => $item,
                    'tahun' => $tahun,
                    'tahun_akademik' => $this->tahunAkademikUntuk($item),
                    'kategori' => $kategori,
                    'urut' => $urut,
                    'nomor_lama' => $nomorLama,
                    'nomor_baru' => $nomorBaru,
                ];
            }

            $ringkasanTahun[$tahun][$kategori->value]['nomor_terakhir'] = $urut;
        }

        $diubah = 0;

        DB::transaction(function () use ($rencana, $ringkasanTahun, &$diubah): void {
            foreach ($rencana as $baris) {
                $baris['dokumen']->nomor_surat = 'TMP-'.$baris['dokumen']->id;
                $baris['dokumen']->save();
            }

            foreach ($rencana as $baris) {
                $dokumen = $baris['dokumen'];
                $kategoriSekarang = $dokumen->kategori_nomor instanceof KategoriNomorSurat
                    ? $dokumen->kategori_nomor->value
                    : (string) $dokumen->kategori_nomor;

                $berubah = $dokumen->nomor_urut !== $baris['urut']
                    || $baris['nomor_lama'] !== $baris['nomor_baru']
                    || (int) $dokumen->tahun !== $baris['tahun']
                    || (int) $dokumen->tahun_akademik !== $baris['tahun_akademik']
                    || $kategoriSekarang !== $baris['kategori']->value;

                $dokumen->nomor_surat = $baris['nomor_baru'];
                $dokumen->nomor_urut = $baris['urut'];
                $dokumen->tahun = $baris['tahun'];
                $dokumen->tahun_akademik = $baris['tahun_akademik'];
                $dokumen->kategori_nomor = $baris['kategori'];
                $dokumen->save();

                if ($berubah) {
                    $diubah++;
                }
            }

            foreach ($ringkasanTahun as $tahun => $perKategori) {
                foreach ($perKategori as $kategoriVal => $detail) {
                    PenghitungNomorSurat::query()->updateOrCreate(
                        [
                            'kategori_nomor' => $kategoriVal,
                            'tahun' => (int) $tahun,
                        ],
                        [
                            'kode_surat' => '',
                            'nomor_terakhir' => $detail['nomor_terakhir'],
                            'nomor_awal' => $detail['nomor_awal'],
                        ]
                    );
                }
            }
        });

        $pdfBerhasil = 0;
        /** @var list<array{id: int, nomor: string, alasan: string}> $pdfGagal */
        $pdfGagal = [];

        if ($gambarUlangPdf) {
            foreach ($rencana as $baris) {
                if ($baris['nomor_lama'] === $baris['nomor_baru']) {
                    continue;
                }

                $dokumen = $baris['dokumen']->fresh();
                if (! $dokumen) {
                    continue;
                }

                try {
                    $this->penerbitanService->gambarUlangArsip($dokumen, $pelaku);
                    $pdfBerhasil++;
                } catch (ValidationException $e) {
                    $pdfGagal[] = [
                        'id' => $dokumen->id,
                        'nomor' => $baris['nomor_baru'],
                        'alasan' => collect($e->errors())->flatten()->implode(' '),
                    ];
                } catch (Throwable $e) {
                    $pdfGagal[] = [
                        'id' => $dokumen->id,
                        'nomor' => $baris['nomor_baru'],
                        'alasan' => $e->getMessage(),
                    ];
                }
            }
        }

        AuditLog::catat(
            'nomor_ulang_surat',
            'dokumen',
            'tahun-kalender',
            [
                'diubah' => $diubah,
                'pdf_berhasil' => $pdfBerhasil,
                'pdf_gagal' => count($pdfGagal),
            ],
            $pelaku
        );

        return [
            'diubah' => $diubah,
            'pdf_berhasil' => $pdfBerhasil,
            'pdf_gagal' => $pdfGagal,
        ];
    }

    /**
     * Tentukan kategori penomoran surat untuk sebuah dokumen.
     */
    public function kategoriUntuk(Dokumen $dokumen): KategoriNomorSurat
    {
        $jenis = strtolower((string) $dokumen->jenis_dokumen);
        if (in_array($jenis, ['disposisi_ruangan', 'disposisi_inventaris'], true)) {
            return KategoriNomorSurat::Peminjaman;
        }
        if ($jenis === 'kwitansi_tagihan') {
            return KategoriNomorSurat::Keuangan;
        }

        $kode = $dokumen->kode_surat instanceof KodeSurat
            ? $dokumen->kode_surat
            : KodeSurat::tryFrom(strtoupper((string) $dokumen->kode_surat));

        return $kode?->kategoriNomor() ?? KategoriNomorSurat::Permohonan;
    }

    /**
     * Tentukan tahun kalender sebuah surat yang sudah terbit.
     */
    public function tahunKalenderUntuk(Dokumen $dokumen): int
    {
        $saat = $dokumen->diterbitkan_pada ?? $dokumen->created_at;
        if ($saat instanceof CarbonInterface) {
            return (int) $saat->copy()->timezone('Asia/Makassar')->year;
        }

        return (int) ($dokumen->tahun ?: now('Asia/Makassar')->year);
    }

    /**
     * Susun nomor surat baru dengan mempertahankan kode, bulan, dan tahun untuk surat dinas,
     * atau mengonversi nomor disposisi legacy menjadi format surat dinas resmi.
     */
    protected function bangunNomorBaru(Dokumen $dokumen, string $nomorLama, int $urut): string
    {
        if (preg_match('/^\d+\/UTS\/FRS\//', $nomorLama) === 1) {
            return $this->penomoranService->gantiSegmenAwal($nomorLama, $urut);
        }

        $tanggal = $dokumen->diterbitkan_pada ?? $dokumen->created_at ?? Carbon::now('Asia/Makassar');
        $kode = $dokumen->kode_surat instanceof KodeSurat
            ? $dokumen->kode_surat->value
            : ((string) $dokumen->kode_surat !== '' ? (string) $dokumen->kode_surat : KodeSurat::DISP->value);
        $bulanRomawi = $this->normalisasiService->formatBulanRomawi($tanggal);

        return sprintf('%s/UTS/FRS/%s/%s/%d', $this->penomoranService->formatNomorUrut($urut), $kode, $bulanRomawi, $tanggal->year);
    }

    /**
     * Tentukan tahun mulai akademik sebuah surat yang sudah terbit.
     */
    public function tahunAkademikUntuk(Dokumen $dokumen): int
    {
        $periodePengajuan = $dokumen->pengajuan?->periode ?? $dokumen->tagihanMahasiswa?->tagihan?->periode;
        if ($periodePengajuan) {
            return (int) $periodePengajuan->tahun_mulai;
        }

        $saat = $dokumen->diterbitkan_pada ?? $dokumen->created_at;
        if ($saat instanceof CarbonInterface) {
            $periode = PeriodeAkademik::query()
                ->whereDate('tanggal_mulai', '<=', $saat->toDateString())
                ->whereDate('tanggal_selesai', '>=', $saat->toDateString())
                ->orderByDesc('is_active')
                ->orderBy('id')
                ->first();

            if ($periode) {
                return (int) $periode->tahun_mulai;
            }

            return ((int) $saat->month >= 8) ? (int) $saat->year : (int) $saat->year - 1;
        }

        return (int) ($dokumen->tahun ?: now()->year);
    }
}
