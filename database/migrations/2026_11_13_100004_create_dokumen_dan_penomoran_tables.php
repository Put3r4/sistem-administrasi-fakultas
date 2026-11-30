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
        Schema::create('penghitung_nomor_tiket', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
            $table->unsignedInteger('nomor_terakhir')->default(0);
            $table->timestamps();
        });

        Schema::create('penghitung_nomor_surat', function (Blueprint $table) {
            $table->id();
            $table->string('kode_surat', 10);
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('nomor_terakhir')->default(0);
            $table->unsignedInteger('nomor_awal')->default(1);
            $table->timestamps();

            $table->unique(['kode_surat', 'tahun']);
        });

        Schema::create('dokumen', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignUuid('pengajuan_id')->constrained('pengajuan')->restrictOnDelete();
            $table->string('nomor_surat', 100)->unique();
            $table->string('kode_surat', 10);
            $table->unsignedInteger('nomor_urut');
            $table->unsignedSmallInteger('tahun');
            $table->string('token_qr', 32)->unique();
            $table->string('hash_sha256', 64)->index();
            $table->string('path_berkas', 255);
            $table->unsignedBigInteger('ukuran_bita');
            $table->string('mime_type', 50)->default('application/pdf');
            $table->json('penandatangan_snapshot');
            $table->json('tembusan')->nullable();
            $table->string('status', 15)->default('Sah');
            $table->foreignId('diterbitkan_oleh')->constrained('users')->restrictOnDelete();
            $table->dateTime('diterbitkan_pada');
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->text('alasan_pembatalan')->nullable();
            $table->foreignId('menggantikan_dokumen_id')->nullable()->constrained('dokumen')->nullOnDelete();
            $table->foreignId('dokumen_pengganti_id')->nullable()->constrained('dokumen')->nullOnDelete();
            $table->unsignedTinyInteger('versi_skema_qr')->default(1);
            $table->timestamps();

            $table->index(['kode_surat', 'tahun']);
            $table->index(['status', 'diterbitkan_pada']);
        });

        Schema::create('audit_verifikasi_qr', function (Blueprint $table) {
            $table->id();
            $table->string('token_qr', 32)->index();
            $table->string('status_hasil', 20);
            $table->string('ip_hash', 64)->nullable();
            $table->text('user_agent')->nullable();
            $table->dateTime('accessed_at')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_verifikasi_qr');
        Schema::dropIfExists('dokumen');
        Schema::dropIfExists('penghitung_nomor_surat');
        Schema::dropIfExists('penghitung_nomor_tiket');
    }
};
