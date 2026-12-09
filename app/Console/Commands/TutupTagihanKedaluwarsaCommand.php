<?php

namespace App\Console\Commands;

use App\Services\TagihanService;
use Illuminate\Console\Command;

class TutupTagihanKedaluwarsaCommand extends Command
{
    /**
     * Nama dan signature perintah Artisan.
     */
    protected $signature = 'frs:tutup-tagihan-kedaluwarsa';

    /**
     * Deskripsi perintah.
     */
    protected $description = 'Tutup otomatis tagihan mahasiswa (Belum Lunas / Perlu Revisi) yang telah melewati batas pembayaran menjadi Tidak Bayar.';

    /**
     * Jalankan pemeriksaan penutupan tagihan kedaluwarsa.
     */
    public function handle(TagihanService $tagihanService): int
    {
        $jumlah = $tagihanService->tutupTagihanKedaluwarsa();

        $this->info("Penutupan tagihan kedaluwarsa selesai. Jumlah tagihan diubah menjadi Tidak Bayar: {$jumlah}.");

        return self::SUCCESS;
    }
}
