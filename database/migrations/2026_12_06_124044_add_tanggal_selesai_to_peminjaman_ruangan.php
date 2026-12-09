<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminjaman_ruangan', function (Blueprint $table) {
            $table->date('tanggal_selesai')->nullable()->after('tanggal_pinjam');
        });

        DB::table('peminjaman_ruangan')
            ->whereNull('tanggal_selesai')
            ->update([
                'tanggal_selesai' => DB::raw('tanggal_pinjam'),
            ]);

        Schema::table('peminjaman_ruangan', function (Blueprint $table) {
            $table->date('tanggal_selesai')->nullable(false)->change();
            $table->unsignedInteger('durasi_menit')->default(120)->change();
            $table->index(['tanggal_pinjam', 'tanggal_selesai', 'status'], 'peminjaman_ruangan_rentang_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('peminjaman_ruangan', function (Blueprint $table) {
            $table->dropIndex('peminjaman_ruangan_rentang_status_index');
            $table->unsignedSmallInteger('durasi_menit')->default(120)->change();
            $table->dropColumn('tanggal_selesai');
        });
    }
};
