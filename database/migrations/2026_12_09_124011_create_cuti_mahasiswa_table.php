<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi.
     */
    public function up(): void
    {
        Schema::create('cuti_mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('jenis', 40);
            $table->string('status', 30)->default('berlangsung');
            // Tabel pengajuan memakai UUID (char 36) sebagai primary key.
            $table->char('pengajuan_id', 36)->nullable();
            $table->char('pengajuan_aktif_kembali_id', 36)->nullable();
            $table->string('semester_mulai', 40)->nullable();
            $table->string('tahun_akademik_mulai', 20)->nullable();
            $table->unsignedTinyInteger('durasi_semester')->default(1);
            $table->string('tahun_akademik_aktif', 20)->nullable();
            $table->text('alasan')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dimulai_pada')->nullable();
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamps();

            $table->foreign('pengajuan_id')->references('id')->on('pengajuan')->nullOnDelete();
            $table->foreign('pengajuan_aktif_kembali_id')->references('id')->on('pengajuan')->nullOnDelete();
            $table->index(['user_id', 'status']);
            $table->index(['jenis', 'status']);
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('cuti_mahasiswa');
    }
};
