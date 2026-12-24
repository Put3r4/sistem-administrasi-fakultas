<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel konfigurasi fitur per program studi (mis. seminar_magang, pembayaran_praktikum).
     */
    public function up(): void
    {
        if (! Schema::hasTable('fitur_prodi')) {
            Schema::create('fitur_prodi', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
                $table->string('kode_fitur', 60);
                $table->boolean('aktif')->default(true);
                $table->timestamps();

                $table->unique(['prodi_id', 'kode_fitur']);
            });
        }
    }

    /**
     * Hapus tabel fitur_prodi.
     */
    public function down(): void
    {
        Schema::dropIfExists('fitur_prodi');
    }
};
