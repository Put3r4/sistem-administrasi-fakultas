<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nomor Surat Persetujuan Cuti Lalu dan berkas terkait hanya aktif untuk Cuti Resmi.
     * Perbaiki juga kondisi persyaratan yang memakai nama kolom lama (jenis_cuti).
     */
    public function up(): void
    {
        if (! Schema::hasTable('layanan')) {
            return;
        }

        $layananId = DB::table('layanan')->where('kode', '11')->value('id');
        if ($layananId === null) {
            return;
        }

        $waktu = now();

        if (Schema::hasTable('kolom_layanan')) {
            DB::table('kolom_layanan')
                ->where('layanan_id', $layananId)
                ->where('nama_kolom', 'nomor_surat_cuti')
                ->update([
                    'wajib' => true,
                    'aturan_validasi' => json_encode(['nullable', 'string', 'max:100']),
                    'kondisi_kolom' => 'kategori_pemohon',
                    'kondisi_nilai' => 'Cuti Resmi',
                    'kondisi_operator' => '=',
                    'updated_at' => $waktu,
                ]);
        }

        if (Schema::hasTable('persyaratan_layanan')) {
            DB::table('persyaratan_layanan')
                ->where('layanan_id', $layananId)
                ->where('kode_slot', 'aktif_surat_cuti')
                ->update([
                    'kondisi_kolom' => 'kategori_pemohon',
                    'kondisi_nilai' => 'Cuti Resmi',
                    'kondisi_operator' => '=',
                    'updated_at' => $waktu,
                ]);

            DB::table('persyaratan_layanan')
                ->where('layanan_id', $layananId)
                ->where('kode_slot', 'aktif_ket_kaprodi')
                ->update([
                    'kondisi_kolom' => 'kategori_pemohon',
                    'kondisi_nilai' => 'Dicutikan Kampus / Non-Aktif',
                    'kondisi_operator' => '=',
                    'updated_at' => $waktu,
                ]);
        }
    }

    /**
     * Kembalikan definisi sebelumnya.
     */
    public function down(): void
    {
        if (! Schema::hasTable('layanan')) {
            return;
        }

        $layananId = DB::table('layanan')->where('kode', '11')->value('id');
        if ($layananId === null) {
            return;
        }

        $waktu = now();

        if (Schema::hasTable('kolom_layanan')) {
            DB::table('kolom_layanan')
                ->where('layanan_id', $layananId)
                ->where('nama_kolom', 'nomor_surat_cuti')
                ->update([
                    'wajib' => false,
                    'aturan_validasi' => json_encode(['nullable', 'string', 'max:100']),
                    'kondisi_kolom' => null,
                    'kondisi_nilai' => null,
                    'kondisi_operator' => '=',
                    'updated_at' => $waktu,
                ]);
        }

        if (Schema::hasTable('persyaratan_layanan')) {
            DB::table('persyaratan_layanan')
                ->where('layanan_id', $layananId)
                ->where('kode_slot', 'aktif_surat_cuti')
                ->update([
                    'kondisi_kolom' => 'jenis_cuti',
                    'kondisi_nilai' => 'Cuti Resmi',
                    'kondisi_operator' => '=',
                    'updated_at' => $waktu,
                ]);

            DB::table('persyaratan_layanan')
                ->where('layanan_id', $layananId)
                ->where('kode_slot', 'aktif_ket_kaprodi')
                ->update([
                    'kondisi_kolom' => 'jenis_cuti',
                    'kondisi_nilai' => 'Dicutikan Kampus',
                    'kondisi_operator' => '=',
                    'updated_at' => $waktu,
                ]);
        }
    }
};
