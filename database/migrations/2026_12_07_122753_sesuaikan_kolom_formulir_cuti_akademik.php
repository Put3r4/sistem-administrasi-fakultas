<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sesuaikan kolom formulir Permohonan Cuti Akademik (Layanan 10).
     */
    public function up(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('kolom_layanan')) {
            return;
        }

        $layananId = DB::table('layanan')->where('kode', '10')->value('id');
        if ($layananId === null) {
            return;
        }

        $waktu = now();

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'sks_lulus')
            ->update([
                'label' => 'Jumlah SKS yang Sudah Ditempuh',
                'aturan_validasi' => json_encode(['required', 'integer', 'min:0', 'max:160']),
                'updated_at' => $waktu,
            ]);

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'ipk')
            ->update([
                'aturan_validasi' => json_encode(['required', 'numeric', 'min:0', 'max:4', 'regex:/^\d+(\.\d{1,2})?$/']),
                'updated_at' => $waktu,
            ]);

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'durasi_semester')
            ->update([
                'aturan_validasi' => json_encode(['required', 'in:1 Semester']),
                'nilai_pilihan' => json_encode(['1 Semester']),
                'updated_at' => $waktu,
            ]);

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'tahun_akademik_mulai')
            ->update([
                'aturan_validasi' => json_encode(['required', 'regex:/^\d{4}\/\d{4}$/']),
                'updated_at' => $waktu,
            ]);
    }

    /**
     * Kembalikan definisi awal kolom formulir Permohonan Cuti Akademik (Layanan 10).
     */
    public function down(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('kolom_layanan')) {
            return;
        }

        $layananId = DB::table('layanan')->where('kode', '10')->value('id');
        if ($layananId === null) {
            return;
        }

        $waktu = now();

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'sks_lulus')
            ->update([
                'label' => 'Jumlah SKS Lulus',
                'aturan_validasi' => json_encode(['required', 'integer', 'min:0', 'max:160']),
                'updated_at' => $waktu,
            ]);

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'ipk')
            ->update([
                'aturan_validasi' => json_encode(['required', 'string', 'max:10']),
                'updated_at' => $waktu,
            ]);

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'durasi_semester')
            ->update([
                'aturan_validasi' => json_encode(['required', 'in:1 Semester,2 Semester']),
                'nilai_pilihan' => json_encode(['1 Semester', '2 Semester']),
                'updated_at' => $waktu,
            ]);

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'tahun_akademik_mulai')
            ->update([
                'aturan_validasi' => json_encode(['required', 'string', 'max:20']),
                'updated_at' => $waktu,
            ]);
    }
};
