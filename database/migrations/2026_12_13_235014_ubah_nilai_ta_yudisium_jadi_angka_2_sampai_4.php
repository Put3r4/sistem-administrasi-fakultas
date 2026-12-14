<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nilai Tugas Akhir pada yudisium: angka 2.00–4.00, maks 2 desimal (titik).
     */
    public function up(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('kolom_layanan')) {
            return;
        }

        $layananId = DB::table('layanan')->where('kode', '15_16')->value('id');
        if ($layananId === null) {
            return;
        }

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'nilai_ta')
            ->update([
                'label' => 'Nilai Tugas Akhir',
                'tipe_kolom' => 'teks',
                'aturan_validasi' => json_encode(['required', 'numeric', 'min:2', 'max:4', 'regex:/^(?:0|[1-9]\d*)(?:\.\d{1,2})?$/']),
                'nilai_pilihan' => null,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('kolom_layanan')) {
            return;
        }

        $layananId = DB::table('layanan')->where('kode', '15_16')->value('id');
        if ($layananId === null) {
            return;
        }

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'nilai_ta')
            ->update([
                'label' => 'Nilai Tugas Akhir / Skripsi',
                'tipe_kolom' => 'pilihan',
                'aturan_validasi' => json_encode(['required', 'in:A,A-,B+,B']),
                'nilai_pilihan' => json_encode(['A', 'A-', 'B+', 'B']),
                'updated_at' => now(),
            ]);
    }
};
