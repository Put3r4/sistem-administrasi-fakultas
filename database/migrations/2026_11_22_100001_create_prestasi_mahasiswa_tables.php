<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi tabel prestasi mahasiswa dan riwayat verifikasinya.
     */
    public function up(): void
    {
        Schema::create('prestasi_mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
            $table->string('nama_kompetisi');
            $table->string('jenis_prestasi')->default('akademik');
            $table->string('tingkat_prestasi')->default('nasional');
            $table->string('capaian');
            $table->string('nama_kegiatan');
            $table->date('tanggal_kompetisi');
            $table->string('tempat')->nullable();
            $table->string('nama_pembimbing')->nullable();
            $table->string('url_kegiatan')->nullable();
            $table->string('nomor_wa')->nullable();
            $table->string('status')->default('menunggu');
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->foreignId('berkas_sertifikat_id')->constrained('berkas')->cascadeOnDelete();
            $table->foreignId('berkas_dokumentasi_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['prodi_id', 'status']);
            $table->index(['nama_kompetisi', 'tanggal_kompetisi']);
        });

        Schema::create('prestasi_riwayat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prestasi_id')->constrained('prestasi_mahasiswa')->cascadeOnDelete();
            $table->string('aksi');
            $table->text('catatan')->nullable();
            $table->foreignId('aktor_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('waktu');
            $table->timestamps();

            $table->index(['prestasi_id', 'aksi']);
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('prestasi_riwayat');
        Schema::dropIfExists('prestasi_mahasiswa');
    }
};
