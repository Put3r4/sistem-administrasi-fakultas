<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom nominal_pembayaran pada tabel pengajuan.
     */
    public function up(): void
    {
        if (Schema::hasTable('pengajuan') && ! Schema::hasColumn('pengajuan', 'nominal_pembayaran')) {
            Schema::table('pengajuan', function (Blueprint $table) {
                $table->unsignedBigInteger('nominal_pembayaran')->nullable()->after('snapshot_data');
            });
        }
    }

    /**
     * Hapus kolom nominal_pembayaran dari tabel pengajuan.
     */
    public function down(): void
    {
        if (Schema::hasTable('pengajuan') && Schema::hasColumn('pengajuan', 'nominal_pembayaran')) {
            Schema::table('pengajuan', function (Blueprint $table) {
                $table->dropColumn('nominal_pembayaran');
            });
        }
    }
};
