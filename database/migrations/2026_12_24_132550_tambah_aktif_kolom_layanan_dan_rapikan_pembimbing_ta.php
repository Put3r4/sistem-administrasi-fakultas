<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan penanda aktif pada kolom_layanan dan selaraskan kolom Pembimbing Tugas Akhir
     * agar formulir baru hanya meminta 1 Dosen Pembimbing Tugas Akhir (tanpa menghapus data arsip lama).
     */
    public function up(): void
    {
        if (Schema::hasTable('kolom_layanan') && ! Schema::hasColumn('kolom_layanan', 'aktif')) {
            Schema::table('kolom_layanan', function (Blueprint $table): void {
                $table->boolean('aktif')->default(true)->after('wajib');
            });
        }

        if (Schema::hasTable('layanan') && Schema::hasTable('kolom_layanan')) {
            $layananIds = DB::table('layanan')
                ->whereIn('kode', ['06', '13'])
                ->pluck('id')
                ->all();

            if ($layananIds !== []) {
                DB::table('kolom_layanan')
                    ->whereIn('layanan_id', $layananIds)
                    ->where('nama_kolom', 'pembimbing_2_id')
                    ->update([
                        'aktif' => false,
                        'wajib' => false,
                    ]);

                DB::table('kolom_layanan')
                    ->whereIn('layanan_id', $layananIds)
                    ->where('nama_kolom', 'pembimbing_1_id')
                    ->update([
                        'label' => 'Dosen Pembimbing Tugas Akhir',
                    ]);
            }
        }
    }

    /**
     * Kembalikan perubahan kolom aktif.
     */
    public function down(): void
    {
        if (Schema::hasTable('kolom_layanan') && Schema::hasColumn('kolom_layanan', 'aktif')) {
            Schema::table('kolom_layanan', function (Blueprint $table): void {
                $table->dropColumn('aktif');
            });
        }
    }
};
