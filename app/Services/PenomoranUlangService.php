<?php

namespace App\Services;

use App\Enums\KodeSurat;
use App\Models\AuditLog;
use App\Models\Dokumen;
use App\Models\PenghitungNomorSurat;
use App\Models\PeriodeAkademik;
use App\Models\User;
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
    ) {}

    /**
     * Urutkan ulang surat dinas yang sudah terbit menjadi satu deret per tahun akademik.
     *
     * @return array{diubah: int, pdf_berhasil: int, pdf_gagal: list<array{id: int, nomor: string, alasan: string}>}
     */
    public function jalankan(bool $gambarUlangPdf = true, ?User $pelaku = null): array
    {
        $dokumen = Dokumen::query()
            ->with(['pengajuan.periode', 'pengajuan.layanan'])
            ->where('kode_surat', '!=', KodeSurat::DISP->value)
            ->where(function ($query): void {
                $query->whereNull('jenis_dokumen')
                    ->orWhereNotIn('jenis_dokumen', ['disposisi_ruangan', 'disposisi_inventaris']);
            })
            ->orderBy('diterbitkan_pada')
            ->orderBy('id')
            ->get();

        /** @var Collection<int, Collection<int, Dokumen>> $kelompok */
        $kelompok = $dokumen->groupBy(fn (Dokumen $item): int => $this->tahunAkademikUntuk($item));

        /** @var list<array{dokumen: Dokumen, tahun: int, urut: int, nomor_lama: string, nomor_baru: string}> $rencana */
        $rencana = [];

        foreach ($kelompok as $tahun => $daftar) {
            $urut = 0;
            foreach ($daftar as $item) {
                $urut++;
                $nomorLama = (string) $item->nomor_surat;
                $rencana[] = [
                    'dokumen' => $item,
                    'tahun' => (int) $tahun,
                    'urut' => $urut,
                    'nomor_lama' => $nomorLama,
                    'nomor_baru' => $this->penomoranService->gantiSegmenAwal($nomorLama, $urut),
                ];
            }
        }

        $diubah = 0;

        DB::transaction(function () use ($rencana, $kelompok, &$diubah): void {
            foreach ($rencana as $baris) {
                $baris['dokumen']->nomor_surat = 'TMP-'.$baris['dokumen']->id;
                $baris['dokumen']->save();
            }

            foreach ($rencana as $baris) {
                $dokumen = $baris['dokumen'];
                $berubah = $dokumen->nomor_urut !== $baris['urut']
                    || $baris['nomor_lama'] !== $baris['nomor_baru']
                    || (int) $dokumen->tahun_akademik !== $baris['tahun'];

                $dokumen->nomor_surat = $baris['nomor_baru'];
                $dokumen->nomor_urut = $baris['urut'];
                $dokumen->tahun_akademik = $baris['tahun'];
                $dokumen->save();

                if ($berubah) {
                    $diubah++;
                }
            }

            foreach ($kelompok as $tahun => $daftar) {
                PenghitungNomorSurat::query()->updateOrCreate(
                    ['tahun' => (int) $tahun],
                    [
                        'kode_surat' => '',
                        'nomor_terakhir' => $daftar->count(),
                        'nomor_awal' => 1,
                    ]
                );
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
            'tahun-akademik',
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
     * Tentukan tahun mulai akademik sebuah surat yang sudah terbit.
     */
    public function tahunAkademikUntuk(Dokumen $dokumen): int
    {
        $periodePengajuan = $dokumen->pengajuan?->periode;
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
