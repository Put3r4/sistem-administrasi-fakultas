<?php

use App\Enums\StatusTagihan;
use App\Enums\StatusTagihanMahasiswa;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi 7 tabel modul Tagihan (Master Data, Tagihan Induk, Penerima & Riwayat).
     */
    public function up(): void
    {
        Schema::create('rekening_tagihan_prodi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->unique()->constrained('prodi')->cascadeOnDelete();
            $table->string('nama_bank', 80);
            $table->string('nomor_rekening', 50);
            $table->string('atas_nama_rekening', 150);
            $table->text('catatan_pembayaran')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('master_item_tagihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
            $table->string('kategori', 20);
            $table->string('nama_item', 150);
            $table->unsignedBigInteger('nominal_default');
            $table->unsignedInteger('urutan')->default(1);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['prodi_id', 'kategori', 'aktif']);
        });

        Schema::create('tagihan', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('kategori', 20);
            $table->string('judul', 180);
            $table->foreignId('periode_akademik_id')->constrained('periode_akademik')->restrictOnDelete();
            $table->text('keterangan')->nullable();
            $table->date('batas_bayar')->nullable();
            $table->string('status', 20)->default(StatusTagihan::Aktif->value);
            $table->foreignId('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->foreignId('ditutup_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditutup_pada')->nullable();
            $table->timestamps();

            $table->index(['kategori', 'status']);
            $table->index('periode_akademik_id');
            $table->index('batas_bayar');
        });

        Schema::create('tagihan_prodi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tagihan_id')->constrained('tagihan')->cascadeOnDelete();
            $table->foreignId('prodi_id')->constrained('prodi')->restrictOnDelete();
            $table->string('nama_bank', 80);
            $table->string('nomor_rekening', 50);
            $table->string('atas_nama_rekening', 150);
            $table->text('catatan_pembayaran')->nullable();
            $table->timestamps();

            $table->unique(['tagihan_id', 'prodi_id']);
        });

        Schema::create('item_tagihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tagihan_prodi_id')->constrained('tagihan_prodi')->cascadeOnDelete();
            $table->string('nama_item', 150);
            $table->unsignedBigInteger('nominal');
            $table->unsignedInteger('urutan')->default(1);
            $table->timestamps();

            $table->index(['tagihan_prodi_id', 'urutan']);
        });

        Schema::create('tagihan_mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tagihan_id')->constrained('tagihan')->cascadeOnDelete();
            $table->foreignId('tagihan_prodi_id')->constrained('tagihan_prodi')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->json('rincian_snapshot');
            $table->unsignedBigInteger('nominal_total');
            $table->string('status', 30)->default(StatusTagihanMahasiswa::BelumLunas->value);
            $table->date('tanggal_transfer')->nullable();
            $table->foreignId('berkas_krs_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->foreignId('berkas_bukti_transfer_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->foreignId('berkas_bukti_siakad_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->timestamp('diajukan_pada')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->foreignId('dokumen_id')->nullable()->constrained('dokumen')->nullOnDelete();
            $table->date('batas_bayar_khusus')->nullable();
            $table->foreignId('dibuka_kembali_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dibuka_kembali_pada')->nullable();
            $table->text('alasan_buka_kembali')->nullable();
            $table->timestamps();

            $table->unique(['tagihan_id', 'user_id']);
            $table->index(['tagihan_id', 'status']);
            $table->index(['user_id', 'status']);
            $table->index('dokumen_id');
        });

        Schema::create('riwayat_tagihan_mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tagihan_mahasiswa_id')->constrained('tagihan_mahasiswa')->cascadeOnDelete();
            $table->string('status_dari', 30)->nullable();
            $table->string('status_ke', 30);
            $table->text('catatan')->nullable();
            $table->foreignId('dilakukan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tagihan_mahasiswa_id', 'created_at']);
        });
    }

    /**
     * Gulirkan balik seluruh tabel modul Tagihan.
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_tagihan_mahasiswa');
        Schema::dropIfExists('tagihan_mahasiswa');
        Schema::dropIfExists('item_tagihan');
        Schema::dropIfExists('tagihan_prodi');
        Schema::dropIfExists('tagihan');
        Schema::dropIfExists('master_item_tagihan');
        Schema::dropIfExists('rekening_tagihan_prodi');
    }
};
