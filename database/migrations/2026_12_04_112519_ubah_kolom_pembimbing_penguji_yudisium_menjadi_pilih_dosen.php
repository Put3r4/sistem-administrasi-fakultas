<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ubah isian nama pembimbing dan penguji yudisium menjadi pemilih dosen.
     */
    public function up(): void
    {
        if (! Schema::hasTable('kolom_layanan')) {
            return;
        }

        DB::table('kolom_layanan')
            ->whereIn('nama_kolom', ['pembimbing_nama', 'penguji_1_nama', 'penguji_2_nama'])
            ->update([
                'tipe_kolom' => 'pilih_dosen',
                'aturan_validasi' => json_encode(['required', 'exists:users,id']),
            ]);
    }

    /**
     * Kembalikan isian pembimbing dan penguji menjadi teks bebas.
     */
    public function down(): void
    {
        if (! Schema::hasTable('kolom_layanan')) {
            return;
        }

        DB::table('kolom_layanan')
            ->whereIn('nama_kolom', ['pembimbing_nama', 'penguji_1_nama', 'penguji_2_nama'])
            ->update([
                'tipe_kolom' => 'teks',
                'aturan_validasi' => json_encode(['required', 'string', 'max:150']),
            ]);
    }
};
