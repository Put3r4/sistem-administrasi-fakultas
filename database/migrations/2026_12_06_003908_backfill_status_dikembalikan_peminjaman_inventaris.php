<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('peminjaman_inventaris')
            ->where('status', 'menunggu_konfirmasi')
            ->update(['status' => 'dikembalikan']);

        DB::table('riwayat_peminjaman')
            ->where('jenis', 'inventaris')
            ->where('ke', 'menunggu_konfirmasi')
            ->update(['ke' => 'dikembalikan']);
    }

    public function down(): void
    {
        DB::table('peminjaman_inventaris')
            ->where('status', 'dikembalikan')
            ->update(['status' => 'menunggu_konfirmasi']);

        DB::table('riwayat_peminjaman')
            ->where('jenis', 'inventaris')
            ->where('ke', 'dikembalikan')
            ->update(['ke' => 'menunggu_konfirmasi']);
    }
};
