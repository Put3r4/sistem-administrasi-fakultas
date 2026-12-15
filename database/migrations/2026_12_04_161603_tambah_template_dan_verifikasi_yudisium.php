<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Template unduh per slot, checklist resmi Form 06 (IPK/SKS riil + kurikulum),
     * tahap verifikasi bertingkat PA lalu Kaprodi, dan penilaian berkas PA.
     */
    public function up(): void
    {
        Schema::table('persyaratan_layanan', function (Blueprint $table) {
            $table->string('template_path')->nullable()->after('ukuran_maks_mb');
            $table->json('template_varian')->nullable()->after('template_path');
            $table->boolean('is_active')->default(true);
        });

        Schema::table('pendaftaran_yudisium', function (Blueprint $table) {
            $table->decimal('ipk_riil', 4, 2)->nullable();
            $table->unsignedInteger('sks_riil')->nullable();
            $table->boolean('syarat_tidak_ada_de')->default(false);
            $table->boolean('syarat_keuangan_lunas')->default(false);
            $table->boolean('kurikulum_universitas')->default(false);
            $table->boolean('kurikulum_fakultas')->default(false);
            $table->boolean('kurikulum_prodi')->default(false);
            $table->boolean('kurikulum_peminatan')->default(false);
            $table->boolean('kurikulum_pilihan')->default(false);
            $table->boolean('kurikulum_pkl_ppl_magang')->default(false);
            $table->string('tahap', 30)->default('Persiapan');
            $table->string('status_kaprodi')->default('Menunggu');
            $table->foreignId('kaprodi_id')->nullable()->after('dosen_pa_id')->constrained('users')->nullOnDelete();
            $table->foreignUuid('pengajuan_turnitin_id')->nullable()->after('judul_skripsi_en')->constrained('pengajuan')->nullOnDelete();
            $table->foreignId('dokumen_persetujuan_id')->nullable()->constrained('dokumen')->nullOnDelete();
            $table->string('ttd_pa_nama')->nullable();
            $table->string('ttd_pa_jabatan')->nullable();
            $table->string('ttd_pa_nidn')->nullable();
            $table->timestamp('ttd_pa_waktu')->nullable();
            $table->string('ttd_kaprodi_nama')->nullable();
            $table->string('ttd_kaprodi_jabatan')->nullable();
            $table->string('ttd_kaprodi_nidn')->nullable();
            $table->timestamp('ttd_kaprodi_waktu')->nullable();
            $table->text('catatan_kaprodi')->nullable();
        });

        Schema::table('persetujuan_dosen_pa_yudisium', function (Blueprint $table) {
            $table->decimal('ipk_riil', 4, 2)->nullable();
            $table->unsignedInteger('sks_riil')->nullable();
            $table->boolean('syarat_tidak_ada_de')->default(false);
            $table->boolean('syarat_keuangan_lunas')->default(false);
            $table->boolean('kurikulum_universitas')->default(false);
            $table->boolean('kurikulum_fakultas')->default(false);
            $table->boolean('kurikulum_prodi')->default(false);
            $table->boolean('kurikulum_peminatan')->default(false);
            $table->boolean('kurikulum_pilihan')->default(false);
            $table->boolean('kurikulum_pkl_ppl_magang')->default(false);
        });

        Schema::create('penilaian_persyaratan_pa', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $table->foreignId('persyaratan_id')->constrained('persyaratan_layanan')->cascadeOnDelete();
            $table->foreignId('berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->string('status')->default('Menunggu');
            $table->text('catatan')->nullable();
            $table->foreignId('dosen_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dinilai_pada')->nullable();
            $table->timestamps();
            $table->unique(['pengajuan_id', 'persyaratan_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penilaian_persyaratan_pa');

        Schema::table('persetujuan_dosen_pa_yudisium', function (Blueprint $table) {
            $table->dropColumn(['ipk_riil', 'sks_riil', 'syarat_tidak_ada_de', 'syarat_keuangan_lunas', 'kurikulum_universitas', 'kurikulum_fakultas', 'kurikulum_prodi', 'kurikulum_peminatan', 'kurikulum_pilihan', 'kurikulum_pkl_ppl_magang']);
        });

        Schema::table('pendaftaran_yudisium', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dokumen_persetujuan_id');
            $table->dropConstrainedForeignId('pengajuan_turnitin_id');
            $table->dropConstrainedForeignId('kaprodi_id');
            $table->dropColumn(['ipk_riil', 'sks_riil', 'syarat_tidak_ada_de', 'syarat_keuangan_lunas', 'kurikulum_universitas', 'kurikulum_fakultas', 'kurikulum_prodi', 'kurikulum_peminatan', 'kurikulum_pilihan', 'kurikulum_pkl_ppl_magang', 'tahap', 'status_kaprodi', 'ttd_pa_nama', 'ttd_pa_jabatan', 'ttd_pa_nidn', 'ttd_pa_waktu', 'ttd_kaprodi_nama', 'ttd_kaprodi_jabatan', 'ttd_kaprodi_nidn', 'ttd_kaprodi_waktu', 'catatan_kaprodi']);
        });

        Schema::table('persyaratan_layanan', function (Blueprint $table) {
            $table->dropColumn(['template_path', 'template_varian', 'is_active']);
        });
    }
};
