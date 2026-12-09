<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hapus kolom isian manual dosen pengampu pada Layanan 07 dan jadikan pemilih dosen wajib.
     */
    public function up(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('kolom_layanan')) {
            return;
        }

        $layananId = DB::table('layanan')->where('kode', '07')->value('id');
        if ($layananId === null) {
            return;
        }

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'dosen_pengampu')
            ->delete();

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'dosen_pengampu_id')
            ->update([
                'label' => 'Dosen Pengampu',
                'aturan_validasi' => json_encode(['required', 'exists:users,id']),
                'wajib' => true,
                'updated_at' => now(),
            ]);
    }

    /**
     * Kembalikan kolom isian manual dosen pengampu dan opsionalitas pemilih dosen pada Layanan 07.
     */
    public function down(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('kolom_layanan')) {
            return;
        }

        $layananId = DB::table('layanan')->where('kode', '07')->value('id');
        if ($layananId === null) {
            return;
        }

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'dosen_pengampu_id')
            ->update([
                'label' => 'Dosen Pengampu (Akun)',
                'aturan_validasi' => json_encode(['nullable']),
                'wajib' => false,
                'updated_at' => now(),
            ]);

        DB::table('kolom_layanan')->updateOrInsert(
            [
                'layanan_id' => $layananId,
                'nama_kolom' => 'dosen_pengampu',
            ],
            [
                'label' => 'Nama Dosen Pengampu (Manual / Luar Sistem)',
                'tipe_kolom' => 'teks',
                'aturan_validasi' => json_encode(['nullable', 'string', 'max:150']),
                'nilai_pilihan' => null,
                'urutan' => 11,
                'wajib' => false,
                'kondisi_kolom' => null,
                'kondisi_nilai' => null,
                'kondisi_operator' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
};
