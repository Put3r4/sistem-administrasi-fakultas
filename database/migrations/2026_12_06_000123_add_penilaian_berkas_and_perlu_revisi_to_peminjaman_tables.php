<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('peminjaman_inventaris', function (Blueprint $table) {
            $table->json('penilaian_berkas')->nullable()->after('alasan_penolakan');
        });

        Schema::table('peminjaman_ruangan', function (Blueprint $table) {
            $table->json('penilaian_berkas')->nullable()->after('alasan_penolakan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('peminjaman_inventaris', function (Blueprint $table) {
            $table->dropColumn('penilaian_berkas');
        });

        Schema::table('peminjaman_ruangan', function (Blueprint $table) {
            $table->dropColumn('penilaian_berkas');
        });
    }
};
