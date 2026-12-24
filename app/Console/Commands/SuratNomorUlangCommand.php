<?php

namespace App\Console\Commands;

use App\Services\PenomoranUlangService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('surat:nomor-ulang {--tanpa-pdf : Hanya ubah nomor di basis data tanpa menggambar ulang PDF}')]
#[Description('Urutkan ulang nomor surat dinas menjadi 4 deret kategori (Permohonan, Peminjaman, SKL, Keuangan) per tahun kalender')]
class SuratNomorUlangCommand extends Command
{
    /**
     * Jalankan penomoran ulang surat yang sudah terbit.
     */
    public function handle(PenomoranUlangService $penomoranUlangService): int
    {
        if (app()->isProduction()) {
            $this->error('DITOLAK: Perintah surat:nomor-ulang dilarang dijalankan di lingkungan production karena mengubah nomor surat yang sudah terbit.');

            return self::FAILURE;
        }

        $hasil = $penomoranUlangService->jalankan(
            gambarUlangPdf: ! $this->option('tanpa-pdf'),
        );

        $this->info("Surat yang nomor atau tahun akademiknya diselaraskan: {$hasil['diubah']}.");
        $this->info("PDF yang digambar ulang: {$hasil['pdf_berhasil']}.");

        foreach ($hasil['pdf_gagal'] as $gagal) {
            $this->warn("PDF dokumen #{$gagal['id']} ({$gagal['nomor']}) tidak digambar ulang: {$gagal['alasan']}");
        }

        return self::SUCCESS;
    }
}
