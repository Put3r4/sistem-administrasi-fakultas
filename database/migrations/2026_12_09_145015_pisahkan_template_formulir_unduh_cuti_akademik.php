<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Arahkan slot formulir bertanda tangan orang tua/wali pada Layanan 10
     * ke template formulir kosong tanpa TTD elektronik QR Dekan.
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
            ->where('kode_slot', 'cuti_formulir_ttd')
            ->update([
                'template_path' => 'formulir-unduh/cuti-akademik/formulir-cuti-akademik.docx',
                'template_varian' => json_encode([
                    'pdf' => 'formulir-unduh/cuti-akademik/formulir-cuti-akademik.pdf',
                ]),
                'updated_at' => now(),
            ]);
    }

    /**
     * Kembalikan referensi template slot cuti_formulir_ttd ke kondisi sebelumnya.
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
            ->where('kode_slot', 'cuti_formulir_ttd')
            ->update([
                'template_path' => 'surat-terbit/docx/10-formulir-cuti-akademik.docx',
                'template_varian' => json_encode([
                    'pdf' => 'surat-terbit/pdf/10-formulir-cuti-akademik.pdf',
                ]),
                'updated_at' => now(),
            ]);
    }
};
