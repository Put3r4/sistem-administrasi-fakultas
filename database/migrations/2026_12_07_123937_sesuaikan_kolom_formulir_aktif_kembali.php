<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sesuaikan kolom Tahun Akademik Aktif pada Formulir Permohonan Aktif Kuliah Kembali (Layanan 11).
     */
    public function up(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('kolom_layanan')) {
            return;
        }

        $layananId = DB::table('layanan')->where('kode', '11')->value('id');
        if ($layananId === null) {
            return;
        }

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'tahun_akademik_aktif')
            ->update([
                'aturan_validasi' => json_encode(['required', 'regex:/^\d{4}\/\d{4}$/']),
                'updated_at' => now(),
            ]);
    }

    /**
     * Kembalikan definisi awal kolom Tahun Akademik Aktif pada Layanan 11.
     */
    public function down(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('kolom_layanan')) {
            return;
        }

        $layananId = DB::table('layanan')->where('kode', '11')->value('id');
        if ($layananId === null) {
            return;
        }

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'tahun_akademik_aktif')
            ->update([
                'aturan_validasi' => json_encode(['required', 'string', 'max:20']),
                'updated_at' => now(),
            ]);
    }
};
