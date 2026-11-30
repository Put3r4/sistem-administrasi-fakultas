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
        Schema::create('layanan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama', 150);
            $table->string('slug', 150)->unique();
            $table->string('kelompok', 50);
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(false);
            $table->string('kode_surat_bawaan', 10)->nullable();
            $table->string('kerangka_pdf', 30)->default('kerangka_1');
            $table->integer('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('kolom_layanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('layanan_id')->constrained('layanan')->cascadeOnDelete();
            $table->string('nama_kolom', 50);
            $table->string('label', 100);
            $table->string('tipe_kolom', 30)->default('teks');
            $table->text('aturan_validasi')->nullable();
            $table->json('nilai_pilihan')->nullable();
            $table->integer('urutan')->default(0);
            $table->boolean('wajib')->default(true);
            $table->timestamps();

            $table->index(['layanan_id', 'nama_kolom']);
        });

        Schema::create('persyaratan_layanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('layanan_id')->constrained('layanan')->cascadeOnDelete();
            $table->string('kode_slot', 50);
            $table->string('nama_persyaratan', 150);
            $table->text('deskripsi')->nullable();
            $table->boolean('wajib')->default(true);
            $table->string('format_diizinkan', 100)->default('PDF, JPG, PNG');
            $table->string('kelas_berkas', 10)->default('bukti');
            $table->integer('ukuran_maks_mb')->default(2);
            $table->integer('urutan')->default(0);
            $table->timestamps();

            $table->index(['layanan_id', 'kode_slot']);
        });

        Schema::create('langkah_layanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('layanan_id')->constrained('layanan')->cascadeOnDelete();
            $table->string('nama_langkah', 100);
            $table->string('tipe_langkah', 30);
            $table->string('peran_pelaku', 50)->default('admin_fakultas');
            $table->integer('urutan')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['layanan_id', 'urutan']);
        });

        Schema::create('jadwal_layanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periode_akademik')->cascadeOnDelete();
            $table->foreignId('layanan_id')->constrained('layanan')->cascadeOnDelete();
            $table->dateTime('tanggal_buka');
            $table->dateTime('tanggal_tutup');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['periode_id', 'layanan_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal_layanan');
        Schema::dropIfExists('langkah_layanan');
        Schema::dropIfExists('persyaratan_layanan');
        Schema::dropIfExists('kolom_layanan');
        Schema::dropIfExists('layanan');
    }
};
