<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Arahkan slot formulir bertanda tangan orang tua/wali pada Layanan 11
     * ke template formulir kosong tanpa TTD elektronik QR Dekan.
     */
    public function up(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('persyaratan_layanan')) {
            return;
        }

        $layananId = DB::table('layanan')->where('kode', '11')->value('id');
        if ($layananId === null) {
            return;
        }

        DB::table('persyaratan_layanan')
            ->where('layanan_id', $layananId)
            ->where('kode_slot', 'aktif_formulir_ttd')
            ->update([
                'template_path' => 'formulir-unduh/aktif-kembali/formulir-aktif-kembali.docx',
                'template_varian' => json_encode([
                    'pdf' => 'formulir-unduh/aktif-kembali/formulir-aktif-kembali.pdf',
                ]),
                'updated_at' => now(),
            ]);
    }

    /**
     * Kembalikan referensi template slot aktif_formulir_ttd ke kondisi sebelumnya.
     */
    public function down(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('persyaratan_layanan')) {
            return;
        }

        $layananId = DB::table('layanan')->where('kode', '11')->value('id');
        if ($layananId === null) {
            return;
        }

        DB::table('persyaratan_layanan')
            ->where('layanan_id', $layananId)
            ->where('kode_slot', 'aktif_formulir_ttd')
            ->update([
                'template_path' => 'surat-terbit/docx/11-formulir-aktif-kembali.docx',
                'template_varian' => json_encode([
                    'pdf' => 'surat-terbit/pdf/11-formulir-aktif-kembali.pdf',
                ]),
                'updated_at' => now(),
            ]);
    }
};
