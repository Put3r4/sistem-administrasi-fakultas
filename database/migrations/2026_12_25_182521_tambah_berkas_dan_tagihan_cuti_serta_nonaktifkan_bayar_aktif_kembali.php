<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah tautan SK cuti resmi dan tagihan otomatis pada cuti_mahasiswa,
     * serta nonaktifkan slot pembayaran fakultas pada Layanan 11 (Aktif Kuliah Kembali).
     */
    public function up(): void
    {
        if (Schema::hasTable('cuti_mahasiswa')) {
            Schema::table('cuti_mahasiswa', function (Blueprint $table): void {
                if (! Schema::hasColumn('cuti_mahasiswa', 'berkas_sk_id')) {
                    $table->foreignId('berkas_sk_id')
                        ->nullable()
                        ->after('pengajuan_aktif_kembali_id')
                        ->constrained('berkas')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('cuti_mahasiswa', 'tagihan_mahasiswa_id')) {
                    $table->foreignId('tagihan_mahasiswa_id')
                        ->nullable()
                        ->after('berkas_sk_id')
                        ->constrained('tagihan_mahasiswa')
                        ->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('persyaratan_layanan')) {
            DB::table('persyaratan_layanan')
                ->where('kode_slot', 'aktif_bukti_bayar_spp')
                ->update([
                    'wajib' => false,
                    'is_active' => false,
                ]);
        }
    }

    /**
     * Gulirkan balik perubahan kolom tambahan pada cuti_mahasiswa.
     */
    public function down(): void
    {
        if (Schema::hasTable('cuti_mahasiswa')) {
            Schema::table('cuti_mahasiswa', function (Blueprint $table): void {
                if (Schema::hasColumn('cuti_mahasiswa', 'tagihan_mahasiswa_id')) {
                    $table->dropConstrainedForeignId('tagihan_mahasiswa_id');
                }

                if (Schema::hasColumn('cuti_mahasiswa', 'berkas_sk_id')) {
                    $table->dropConstrainedForeignId('berkas_sk_id');
                }
            });
        }

        if (Schema::hasTable('persyaratan_layanan')) {
            DB::table('persyaratan_layanan')
                ->where('kode_slot', 'aktif_bukti_bayar_spp')
                ->update([
                    'wajib' => true,
                    'is_active' => true,
                ]);
        }
    }
};
