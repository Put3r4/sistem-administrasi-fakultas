<?php

namespace App\Console\Commands;

use App\Services\PeminjamanInventarisService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CekKeterlambatanPeminjaman extends Command
{
    /**
     * Nama dan signature perintah konsol.
     */
    protected $signature = 'peminjaman:cek-terlambat';

    /**
     * Deskripsi perintah konsol.
     */
    protected $description = 'Periksa peminjaman inventaris yang melewati batas tanggal rencana pengembalian dan tandai sebagai Terlambat.';

    /**
     * Eksekusi perintah konsol.
     */
    public function handle(PeminjamanInventarisService $inventarisService): int
    {
        $acuanWita = Carbon::now('Asia/Makassar');
        $hariIniWita = $acuanWita->toDateString();
        $this->info("Menjalankan pemeriksaan keterlambatan peminjaman inventaris per {$hariIniWita} WITA...");

        $jumlahDiproses = $inventarisService->sinkronkanKeterlambatan($acuanWita);

        $this->info("Pemeriksaan selesai. Sebanyak {$jumlahDiproses} peminjaman inventaris berhasil ditandai sebagai Terlambat.");

        return Command::SUCCESS;
    }
}
