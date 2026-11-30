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
        Schema::create('pengajuan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nomor_tiket', 30)->nullable()->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('layanan_id')->constrained('layanan')->restrictOnDelete();
            $table->foreignId('periode_id')->nullable()->constrained('periode_akademik')->nullOnDelete();
            $table->string('status', 25)->default('Draf')->index();
            $table->string('langkah_saat_ini', 50)->nullable();
            $table->json('snapshot_data')->nullable();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('diproses_pada')->nullable();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('disetujui_pada')->nullable();
            $table->foreignId('ditolak_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('ditolak_pada')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->boolean('permohonan_batal')->default(false);
            $table->text('alasan_permohonan_batal')->nullable();
            $table->dateTime('diunduh_pertama_pada')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['layanan_id', 'status']);
        });

        Schema::create('anggota_kelompok', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $table->string('nama', 150);
            $table->string('nim', 20);
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
            $table->string('kontak', 20)->nullable();
            $table->tinyInteger('urutan')->default(1);
            $table->boolean('is_ketua')->default(false);
            $table->timestamps();

            $table->index(['pengajuan_id', 'urutan']);
        });

        Schema::create('status_persyaratan_pengajuan', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $table->foreignId('persyaratan_id')->constrained('persyaratan_layanan')->restrictOnDelete();
            $table->string('status', 15)->default('Menunggu');
            $table->text('catatan_revisi')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('diverifikasi_pada')->nullable();
            $table->timestamps();

            $table->index(['pengajuan_id', 'persyaratan_id']);
        });

        Schema::create('linimasa_pengajuan', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $table->string('status_dari', 30)->nullable();
            $table->string('status_ke', 30);
            $table->foreignId('pelaku_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('peran_pelaku', 30);
            $table->string('aksi', 50);
            $table->text('catatan')->nullable();
            $table->dateTime('created_at');

            $table->index(['pengajuan_id', 'created_at']);
        });

        Schema::create('catatan_internal', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('catatan');
            $table->timestamps();

            $table->index(['pengajuan_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catatan_internal');
        Schema::dropIfExists('linimasa_pengajuan');
        Schema::dropIfExists('status_persyaratan_pengajuan');
        Schema::dropIfExists('anggota_kelompok');
        Schema::dropIfExists('pengajuan');
    }
};
