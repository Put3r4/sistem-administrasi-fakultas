<?php

use App\Enums\TipeKolom;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sesuaikan persyaratan cuti, deskripsi bebas pustaka, dan kolom rincian data Penelitian TA.
     */
    public function up(): void
    {
        $waktu = now();

        if (Schema::hasTable('persyaratan_layanan') && Schema::hasTable('layanan')) {
            $layananCutiId = DB::table('layanan')->where('kode', '10')->value('id');
            if ($layananCutiId !== null) {
                DB::table('persyaratan_layanan')
                    ->where('layanan_id', $layananCutiId)
                    ->where('kode_slot', 'cuti_ket_fakultas')
                    ->update([
                        'wajib' => false,
                        'updated_at' => $waktu,
                    ]);

                DB::table('persyaratan_layanan')
                    ->where('layanan_id', $layananCutiId)
                    ->where('kode_slot', 'cuti_bebas_pustaka')
                    ->update([
                        'deskripsi' => 'Lakukan permintaan di surat di Perpustakaan Universitas, scan dan upload',
                        'updated_at' => $waktu,
                    ]);
            }
        }

        if (Schema::hasTable('kolom_layanan') && Schema::hasTable('layanan')) {
            $layananTaId = DB::table('layanan')->where('kode', '06')->value('id');
            if ($layananTaId !== null) {
                $ada = DB::table('kolom_layanan')
                    ->where('layanan_id', $layananTaId)
                    ->where('nama_kolom', 'rincian_data')
                    ->exists();

                if (! $ada) {
                    DB::table('kolom_layanan')->insert([
                        'layanan_id' => $layananTaId,
                        'nama_kolom' => 'rincian_data',
                        'label' => 'Uraikan Data Penelitian yang Dibutuhkan',
                        'tipe_kolom' => TipeKolom::AreaTeks->value,
                        'aturan_validasi' => json_encode(['required', 'string', 'min:5', 'max:1000']),
                        'nilai_pilihan' => null,
                        'urutan' => 6,
                        'wajib' => true,
                        'created_at' => $waktu,
                        'updated_at' => $waktu,
                    ]);
                }

                foreach ([
                    'pembimbing_1_id' => 7,
                    'pembimbing_2_id' => 8,
                    'nama_instansi' => 9,
                    'alamat_instansi' => 10,
                    'tanggal_mulai' => 11,
                    'tanggal_selesai' => 12,
                ] as $namaKolom => $urutan) {
                    DB::table('kolom_layanan')
                        ->where('layanan_id', $layananTaId)
                        ->where('nama_kolom', $namaKolom)
                        ->update([
                            'urutan' => $urutan,
                            'updated_at' => $waktu,
                        ]);
                }
            }
        }
    }

    /**
     * Kembalikan persyaratan cuti dan hapus kolom rincian data Penelitian TA.
     */
    public function down(): void
    {
        $waktu = now();

        if (Schema::hasTable('persyaratan_layanan') && Schema::hasTable('layanan')) {
            $layananCutiId = DB::table('layanan')->where('kode', '10')->value('id');
            if ($layananCutiId !== null) {
                DB::table('persyaratan_layanan')
                    ->where('layanan_id', $layananCutiId)
                    ->where('kode_slot', 'cuti_ket_fakultas')
                    ->update([
                        'wajib' => true,
                        'updated_at' => $waktu,
                    ]);

                DB::table('persyaratan_layanan')
                    ->where('layanan_id', $layananCutiId)
                    ->where('kode_slot', 'cuti_bebas_pustaka')
                    ->update([
                        'deskripsi' => 'Surat keterangan bebas pinjaman perpustakaan',
                        'updated_at' => $waktu,
                    ]);
            }
        }

        if (Schema::hasTable('kolom_layanan') && Schema::hasTable('layanan')) {
            $layananTaId = DB::table('layanan')->where('kode', '06')->value('id');
            if ($layananTaId !== null) {
                DB::table('kolom_layanan')
                    ->where('layanan_id', $layananTaId)
                    ->where('nama_kolom', 'rincian_data')
                    ->delete();
            }
        }
    }
};
