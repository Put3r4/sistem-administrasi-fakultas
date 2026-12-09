<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sesuaikan kolom formulir dan template persyaratan Permohonan Pindah Universitas (Layanan 12).
     */
    public function up(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('kolom_layanan')) {
            return;
        }

        $layananId = DB::table('layanan')->where('kode', '12')->value('id');
        if ($layananId === null) {
            return;
        }

        $waktu = now();

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'sks_lulus')
            ->update([
                'label' => 'Jumlah SKS yang Sudah Ditempuh',
                'updated_at' => $waktu,
            ]);

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'tahun_akademik_pindah')
            ->update([
                'aturan_validasi' => json_encode(['required', 'regex:/^\d{4}\/\d{4}$/']),
                'updated_at' => $waktu,
            ]);

        if (Schema::hasTable('persyaratan_layanan')) {
            DB::table('persyaratan_layanan')
                ->where('layanan_id', $layananId)
                ->where('kode_slot', 'pindah_formulir_paraf')
                ->update([
                    'template_path' => 'formulir-unduh/pindah-universitas/formulir-pindah-universitas.docx',
                    'template_varian' => json_encode(['pdf' => 'formulir-unduh/pindah-universitas/formulir-pindah-universitas.pdf']),
                    'updated_at' => $waktu,
                ]);
        }
    }

    /**
     * Kembalikan definisi awal kolom formulir dan template persyaratan Layanan 12.
     */
    public function down(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('kolom_layanan')) {
            return;
        }

        $layananId = DB::table('layanan')->where('kode', '12')->value('id');
        if ($layananId === null) {
            return;
        }

        $waktu = now();

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'sks_lulus')
            ->update([
                'label' => 'Jumlah SKS Lulus',
                'updated_at' => $waktu,
            ]);

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'tahun_akademik_pindah')
            ->update([
                'aturan_validasi' => json_encode(['required', 'string', 'max:20']),
                'updated_at' => $waktu,
            ]);

        if (Schema::hasTable('persyaratan_layanan')) {
            DB::table('persyaratan_layanan')
                ->where('layanan_id', $layananId)
                ->where('kode_slot', 'pindah_formulir_paraf')
                ->update([
                    'template_path' => 'surat-terbit/docx/12-formulir-pindah-universitas.docx',
                    'template_varian' => json_encode(['pdf' => 'surat-terbit/pdf/12-formulir-pindah-universitas.pdf']),
                    'updated_at' => $waktu,
                ]);
        }
    }
};
