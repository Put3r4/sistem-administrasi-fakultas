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
        // 1. Tabel Riwayat Perubahan Status Peminjaman (Append-Only)
        Schema::create('riwayat_peminjaman', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20); // 'ruangan' atau 'inventaris'
            $table->unsignedBigInteger('peminjaman_id');
            $table->string('dari', 50)->nullable();
            $table->string('ke', 50);
            $table->foreignId('pelaku_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['jenis', 'peminjaman_id']);
        });

        // 2. Tabel Pemetaan Cakupan Kepala Lab (Ruangan Laboratorium <-> Program Studi)
        Schema::create('ruangan_prodi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ruangan_id')->constrained('ruangan')->cascadeOnDelete();
            $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['ruangan_id', 'prodi_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ruangan_prodi');
        Schema::dropIfExists('riwayat_peminjaman');
    }
};
