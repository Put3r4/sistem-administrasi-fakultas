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
        Schema::create('pendaftaran_yudisium', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $table->foreignId('dosen_pa_id')->constrained('users')->cascadeOnDelete();
            $table->text('judul_skripsi_id')->nullable();
            $table->text('judul_skripsi_en')->nullable();
            $table->string('pembimbing_nama')->nullable();
            $table->string('penguji_1_nama')->nullable();
            $table->string('penguji_2_nama')->nullable();
            $table->string('nilai_ta')->nullable();
            $table->string('predikat_ta')->nullable();
            $table->string('ukuran_toga', 10)->nullable();
            $table->text('pesan_kesan')->nullable();
            $table->decimal('ipk_kumulatif', 3, 2)->nullable();
            $table->unsignedSmallInteger('total_sks_lulus')->nullable();
            $table->date('tanggal_lulus')->nullable();
            $table->string('status_pa', 30)->default('Menunggu');
            $table->boolean('syarat_sks_lengkap')->default(false);
            $table->boolean('syarat_bebas_tunggakan')->default(false);
            $table->boolean('syarat_nilai_lengkap')->default(false);
            $table->boolean('syarat_naskah_skripsi')->default(false);
            $table->boolean('syarat_rekomendasi_kelulusan')->default(false);
            $table->text('catatan_pa')->nullable();
            $table->timestamp('diverifikasi_pa_pada')->nullable();
            $table->timestamps();
        });

        Schema::create('persetujuan_dosen_pa_yudisium', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $table->foreignId('dosen_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('syarat_sks_lengkap')->default(false);
            $table->boolean('syarat_bebas_tunggakan')->default(false);
            $table->boolean('syarat_nilai_lengkap')->default(false);
            $table->boolean('syarat_naskah_skripsi')->default(false);
            $table->boolean('syarat_rekomendasi_kelulusan')->default(false);
            $table->string('status', 30)->default('Menunggu');
            $table->text('catatan')->nullable();
            $table->timestamp('disetujui_pada')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('persetujuan_dosen_pa_yudisium');
        Schema::dropIfExists('pendaftaran_yudisium');
    }
};
