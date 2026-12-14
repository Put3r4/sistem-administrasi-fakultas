<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Putusan digital Kaprodi sudah diganti TTD basah. Normalisasi tahap lama
     * MenungguKaprodi agar tidak tersangkut di antrean usang.
     */
    public function up(): void
    {
        if (! Schema::hasTable('pendaftaran_yudisium')) {
            return;
        }

        DB::table('pendaftaran_yudisium')
            ->where('tahap', 'MenungguKaprodi')
            ->where('status_pa', 'Disetujui')
            ->update(['tahap' => 'SiapDiajukan']);

        DB::table('pendaftaran_yudisium')
            ->where('tahap', 'MenungguKaprodi')
            ->update(['tahap' => 'VerifikasiPa']);
    }

    public function down(): void
    {
        // Tidak dikembalikan: tahap lama MenungguKaprodi sudah tidak dipakai.
    }
};
