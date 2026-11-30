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
        // 1. Tabel Penghitung Nomor Peminjaman (No-gap lock)
        Schema::create('penghitung_nomor_peminjaman', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20); // 'ruangan' atau 'inventaris'
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->unsignedInteger('nomor_terakhir')->default(0);
            $table->timestamps();

            $table->unique(['jenis', 'tahun', 'bulan']);
        });

        // 2. Tabel Peminjaman Ruangan
        Schema::create('peminjaman_ruangan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_peminjaman', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ruangan_id')->constrained('ruangan')->restrictOnDelete();
            $table->date('tanggal_pinjam');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->unsignedSmallInteger('durasi_menit')->default(120); // Maksimal 240 menit (4 jam)
            $table->text('keperluan');
            $table->string('nama_organisasi', 150)->nullable();
            $table->foreignId('surat_pengantar_berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->unsignedSmallInteger('jumlah_peserta')->nullable();
            $table->string('status', 30)->default('diajukan'); // StatusPeminjamanRuangan
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('disetujui_pada')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->text('catatan_admin')->nullable();
            $table->foreignId('dokumen_id')->nullable()->constrained('dokumen')->nullOnDelete();
            $table->timestamps();

            $table->index(['ruangan_id', 'tanggal_pinjam', 'status']);
        });

        // 3. Tabel Peminjaman Inventaris (Master)
        Schema::create('peminjaman_inventaris', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_peminjaman', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('tanggal_pinjam');
            $table->date('rencana_kembali');
            $table->dateTime('tanggal_realisasi_kembali')->nullable();
            $table->text('keperluan');
            $table->string('nama_organisasi', 150)->nullable();
            $table->foreignId('surat_pengantar_berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->string('status', 30)->default('diajukan'); // StatusPeminjamanInventaris
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('disetujui_pada')->nullable();
            $table->foreignId('petugas_serah_terima_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('diserahkan_pada')->nullable();
            $table->text('catatan_serah_terima')->nullable();
            $table->foreignId('petugas_pengembalian_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan_pengembalian')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->foreignId('dokumen_id')->nullable()->constrained('dokumen')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'status', 'rencana_kembali']);
        });

        // 4. Tabel Detail Peminjaman Inventaris (Barang & Kuantitas)
        Schema::create('detail_peminjaman_inventaris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peminjaman_id')->constrained('peminjaman_inventaris')->cascadeOnDelete();
            $table->foreignId('inventaris_id')->constrained('inventaris')->restrictOnDelete();
            $table->unsignedInteger('jumlah_pinjam')->default(1);
            $table->unsignedInteger('jumlah_kembali_layak')->default(0);
            $table->unsignedInteger('jumlah_rusak')->default(0);
            $table->unsignedInteger('jumlah_hilang')->default(0);
            $table->string('kondisi_awal')->nullable();
            $table->string('kondisi_akhir')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_peminjaman_inventaris');
        Schema::dropIfExists('peminjaman_inventaris');
        Schema::dropIfExists('peminjaman_ruangan');
        Schema::dropIfExists('penghitung_nomor_peminjaman');
    }
};
