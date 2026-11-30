<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Kolom pendukung konfigurasi sub-katalog jika belum ada
        Schema::table('layanan', function (Blueprint $table) {
            if (! Schema::hasColumn('layanan', 'sub_kategori')) {
                $table->string('sub_kategori', 50)->nullable()->after('kelompok');
            }
        });

        // 2. Nonaktifkan / arsipkan layanan Semester Pendek tanpa merusak integritas foreign key pengajuan lama
        DB::table('layanan')
            ->where('slug', 'semester-pendek')
            ->orWhere('kode', '18')
            ->update(['is_active' => false]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('layanan', function (Blueprint $table) {
            if (Schema::hasColumn('layanan', 'sub_kategori')) {
                $table->dropColumn('sub_kategori');
            }
        });
    }
};
