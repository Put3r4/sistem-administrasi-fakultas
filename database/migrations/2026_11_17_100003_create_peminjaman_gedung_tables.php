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
        Schema::create('peminjaman_gedung', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $table->foreignId('dokumen_pengantar_id')->nullable()->constrained('dokumen')->nullOnDelete();
            $table->foreignId('dokumen_izin_id')->nullable()->constrained('dokumen')->nullOnDelete();
            $table->string('jenis_pemohon', 30)->default('perorangan'); // perorangan / ormawa
            $table->string('nama_ormawa', 150)->nullable();
            $table->string('nama_gedung', 150);
            $table->text('ruangan_digunakan');
            $table->text('agenda_kegiatan');
            $table->date('tanggal_mulai');
            $table->string('waktu_mulai', 30)->nullable();
            $table->date('tanggal_selesai');
            $table->string('waktu_selesai', 30)->nullable();
            $table->string('pejabat_tujuan_nama', 150)->nullable();
            $table->string('pejabat_tujuan_jabatan', 150)->nullable();
            $table->text('instansi_tujuan_alamat')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('peminjaman_gedung');
    }
};
