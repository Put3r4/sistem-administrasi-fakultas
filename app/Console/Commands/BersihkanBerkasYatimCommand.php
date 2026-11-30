<?php

namespace App\Console\Commands;

use App\Services\BerkasService;
use Illuminate\Console\Command;

class BersihkanBerkasYatimCommand extends Command
{
    /**
     * Nama dan tanda tangan perintah console.
     *
     * @var string
     */
    protected $signature = 'frs:bersihkan-berkas-yatim {--hari=7 : Batas usia berkas draf dalam hari kalender}';

    /**
     * Deskripsi perintah console.
     *
     * @var string
     */
    protected $description = 'Bersihkan berkas draf yatim tanpa pengajuan yang lebih tua dari batas hari yang ditentukan';

    /**
     * Eksekusi perintah console.
     */
    public function handle(BerkasService $berkasService): int
    {
        $hari = (int) $this->option('hari');
        $this->info("Memulai pembersihan berkas draf yatim yang lebih tua dari {$hari} hari...");

        $jumlahDihapus = $berkasService->bersihkanBerkasYatim($hari);

        $this->info("Pembersihan selesai. Sebanyak {$jumlahDihapus} berkas yatim berhasil dihapus dari storage privat dan basis data.");

        return self::SUCCESS;
    }
}
