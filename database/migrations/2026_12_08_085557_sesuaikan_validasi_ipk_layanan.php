<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Terapkan validasi IPK 0.00–4.00 dengan pemisah titik (.) maks 2 desimal
     * tanpa nol di depan pada Layanan 10 (Cuti Akademik) dan Layanan 12 (Pindah Universitas).
     */
    public function up(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('kolom_layanan')) {
            return;
        }

        $layananIds = DB::table('layanan')
            ->whereIn('kode', ['10', '12'])
            ->pluck('id');

        if ($layananIds->isEmpty()) {
            return;
        }

        DB::table('kolom_layanan')
            ->whereIn('layanan_id', $layananIds)
            ->where('nama_kolom', 'ipk')
            ->update([
                'aturan_validasi' => json_encode([
                    'required',
                    'numeric',
                    'min:0',
                    'max:4',
                    'regex:/^(?:0|[1-9]\d*)(?:\.\d{1,2})?$/',
                ]),
                'updated_at' => now(),
            ]);
    }

    /**
     * Kembalikan aturan validasi IPK sebelumnya pada Layanan 10 dan Layanan 12.
     */
    public function down(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('kolom_layanan')) {
            return;
        }

        $waktu = now();

        $layanan10Id = DB::table('layanan')->where('kode', '10')->value('id');
        if ($layanan10Id !== null) {
            DB::table('kolom_layanan')
                ->where('layanan_id', $layanan10Id)
                ->where('nama_kolom', 'ipk')
                ->update([
                    'aturan_validasi' => json_encode([
                        'required',
                        'numeric',
                        'min:0',
                        'max:4',
                        'regex:/^\d+(\.\d{1,2})?$/',
                    ]),
                    'updated_at' => $waktu,
                ]);
        }

        $layanan12Id = DB::table('layanan')->where('kode', '12')->value('id');
        if ($layanan12Id !== null) {
            DB::table('kolom_layanan')
                ->where('layanan_id', $layanan12Id)
                ->where('nama_kolom', 'ipk')
                ->update([
                    'aturan_validasi' => json_encode(['required', 'string', 'max:10']),
                    'updated_at' => $waktu,
                ]);
        }
    }
};
