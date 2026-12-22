<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tautkan template surat keterangan belum pernah cuti akademik
     * ke slot persyaratan cuti_ket_fakultas pada Layanan 10.
     */
    public function up(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('persyaratan_layanan')) {
            return;
        }

        $layananId = DB::table('layanan')->where('kode', '10')->value('id');
        if ($layananId === null) {
            return;
        }

        DB::table('persyaratan_layanan')
            ->where('layanan_id', $layananId)
            ->where('kode_slot', 'cuti_ket_fakultas')
            ->update([
                'template_path' => 'formulir-unduh/cuti-akademik/surat-keterangan-belum-pernah-cuti.docx',
                'template_varian' => json_encode([
                    'pdf' => 'formulir-unduh/cuti-akademik/surat-keterangan-belum-pernah-cuti.pdf',
                ]),
                'updated_at' => now(),
            ]);
    }

    /**
     * Lepaskan referensi template dari slot cuti_ket_fakultas.
     */
    public function down(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('persyaratan_layanan')) {
            return;
        }

        $layananId = DB::table('layanan')->where('kode', '10')->value('id');
        if ($layananId === null) {
            return;
        }

        DB::table('persyaratan_layanan')
            ->where('layanan_id', $layananId)
            ->where('kode_slot', 'cuti_ket_fakultas')
            ->update([
                'template_path' => null,
                'template_varian' => null,
                'updated_at' => now(),
            ]);
    }
};
