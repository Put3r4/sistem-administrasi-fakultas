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
        // 1. Tambah kolom selfie pada peminjaman_ruangan
        Schema::table('peminjaman_ruangan', function (Blueprint $table) {
            $table->foreignId('selfie_mulai_berkas_id')
                ->nullable()
                ->after('dokumen_id')
                ->constrained('berkas')
                ->nullOnDelete();

            $table->foreignId('selfie_selesai_berkas_id')
                ->nullable()
                ->after('selfie_mulai_berkas_id')
                ->constrained('berkas')
                ->nullOnDelete();
        });

        // 2. Tambah kolom selfie pada peminjaman_inventaris
        Schema::table('peminjaman_inventaris', function (Blueprint $table) {
            $table->foreignId('selfie_mulai_berkas_id')
                ->nullable()
                ->after('dokumen_id')
                ->constrained('berkas')
                ->nullOnDelete();

            $table->foreignId('selfie_selesai_berkas_id')
                ->nullable()
                ->after('selfie_mulai_berkas_id')
                ->constrained('berkas')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('peminjaman_ruangan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('selfie_selesai_berkas_id');
            $table->dropConstrainedForeignId('selfie_mulai_berkas_id');
        });

        Schema::table('peminjaman_inventaris', function (Blueprint $table) {
            $table->dropConstrainedForeignId('selfie_selesai_berkas_id');
            $table->dropConstrainedForeignId('selfie_mulai_berkas_id');
        });
    }
};
