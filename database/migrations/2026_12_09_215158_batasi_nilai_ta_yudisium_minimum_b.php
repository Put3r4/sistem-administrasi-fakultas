<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nilai Tugas Akhir / Skripsi pada Pendaftaran Yudisium hanya menerima A s.d. B.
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
                'aturan_validasi' => json_encode(['required', 'in:A,A-,B+,B']),
                'nilai_pilihan' => json_encode(['A', 'A-', 'B+', 'B']),
                'updated_at' => now(),
            ]);
    }

    /**
     * Kembalikan pilihan nilai TA termasuk B-, C+, dan C.
     */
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
                'aturan_validasi' => json_encode(['required', 'in:A,A-,B+,B,B-,C+,C']),
                'nilai_pilihan' => json_encode(['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C']),
                'updated_at' => now(),
            ]);
    }
};
