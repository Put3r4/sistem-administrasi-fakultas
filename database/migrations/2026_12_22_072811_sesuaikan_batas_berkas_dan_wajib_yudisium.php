<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $layananId = DB::table('layanan')
            ->where('kode', '15_16')
            ->orWhere('slug', 'yudisium')
            ->value('id');

        if (! $layananId) {
            return;
        }

        DB::table('persyaratan_layanan')
            ->where('layanan_id', $layananId)
            ->where('kode_slot', '!=', 'bukti_bayar_yudisium')
            ->update(['ukuran_maks_mb' => 2]);

        DB::table('persyaratan_layanan')
            ->where('layanan_id', $layananId)
            ->where('kode_slot', 'bukti_bayar_yudisium')
            ->update(['ukuran_maks_mb' => 5]);

        DB::table('persyaratan_layanan')
            ->where('layanan_id', $layananId)
            ->where('kode_slot', 'surat_lunas_spp_bebas_beasiswa')
            ->update(['wajib' => false]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $layananId = DB::table('layanan')
            ->where('kode', '15_16')
            ->orWhere('slug', 'yudisium')
            ->value('id');

        if (! $layananId) {
            return;
        }

        DB::table('persyaratan_layanan')
            ->where('layanan_id', $layananId)
            ->update(['ukuran_maks_mb' => 5]);

        DB::table('persyaratan_layanan')
            ->where('layanan_id', $layananId)
            ->where('kode_slot', 'surat_lunas_spp_bebas_beasiswa')
            ->update(['wajib' => true]);
    }
};
