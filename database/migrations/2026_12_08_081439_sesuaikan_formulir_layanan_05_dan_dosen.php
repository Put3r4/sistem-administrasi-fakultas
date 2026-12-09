<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sesuaikan formulir dan persyaratan layanan 05_rekomendasi_prodi,
     * 05_surat_tugas_dosen, 05_izin_penelitian_dosen, dan 05_izin_pengabdian_dosen.
     */
    public function up(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('kolom_layanan')) {
            return;
        }

        $sekarang = now();

        // 1. Surat Rekomendasi Program Studi: instansi_tujuan menjadi opsional
        $rekomendasiId = DB::table('layanan')->where('kode', '05_rekomendasi_prodi')->value('id');
        if ($rekomendasiId !== null) {
            DB::table('kolom_layanan')
                ->where('layanan_id', $rekomendasiId)
                ->where('nama_kolom', 'instansi_tujuan')
                ->update([
                    'label' => 'Instansi / Lembaga yang Dituju (Opsional)',
                    'aturan_validasi' => json_encode(['nullable', 'string', 'max:255']),
                    'wajib' => false,
                    'updated_at' => $sekarang,
                ]);
        }

        // 2. Surat Tugas Dosen: WA otomatis dari akun, gabungkan tanggal & jam (waktu_mulai/waktu_selesai), undangan opsional
        $stdId = DB::table('layanan')->where('kode', '05_surat_tugas_dosen')->value('id');
        if ($stdId !== null) {
            DB::table('kolom_layanan')
                ->where('layanan_id', $stdId)
                ->where('nama_kolom', 'no_hp')
                ->update([
                    'tipe_kolom' => 'otomatis_dari_akun',
                    'aturan_validasi' => json_encode(['required', 'string', 'max:30']),
                    'wajib' => true,
                    'updated_at' => $sekarang,
                ]);

            DB::table('kolom_layanan')
                ->where('layanan_id', $stdId)
                ->where('nama_kolom', 'waktu')
                ->delete();

            DB::table('kolom_layanan')
                ->where('layanan_id', $stdId)
                ->where('nama_kolom', 'tanggal_mulai')
                ->update([
                    'urutan' => 9,
                    'updated_at' => $sekarang,
                ]);

            DB::table('kolom_layanan')->updateOrInsert(
                [
                    'layanan_id' => $stdId,
                    'nama_kolom' => 'waktu_mulai',
                ],
                [
                    'label' => 'Jam Mulai Kegiatan (WITA)',
                    'tipe_kolom' => 'teks',
                    'aturan_validasi' => json_encode(['required', 'string', 'max:20']),
                    'nilai_pilihan' => null,
                    'urutan' => 10,
                    'wajib' => true,
                    'kondisi_kolom' => null,
                    'kondisi_nilai' => null,
                    'kondisi_operator' => '=',
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ]
            );

            DB::table('kolom_layanan')
                ->where('layanan_id', $stdId)
                ->where('nama_kolom', 'tanggal_selesai')
                ->update([
                    'urutan' => 11,
                    'updated_at' => $sekarang,
                ]);

            DB::table('kolom_layanan')->updateOrInsert(
                [
                    'layanan_id' => $stdId,
                    'nama_kolom' => 'waktu_selesai',
                ],
                [
                    'label' => 'Jam Selesai Kegiatan (WITA)',
                    'tipe_kolom' => 'teks',
                    'aturan_validasi' => json_encode(['required', 'string', 'max:20']),
                    'nilai_pilihan' => null,
                    'urutan' => 12,
                    'wajib' => true,
                    'kondisi_kolom' => null,
                    'kondisi_nilai' => null,
                    'kondisi_operator' => '=',
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ]
            );

            if (Schema::hasTable('persyaratan_layanan')) {
                DB::table('persyaratan_layanan')
                    ->where('layanan_id', $stdId)
                    ->where('kode_slot', 'undangan_kegiatan')
                    ->update([
                        'nama_persyaratan' => 'Surat Undangan Resmi Kegiatan (Opsional)',
                        'deskripsi' => 'Surat undangan resmi dari pihak penyelenggara kegiatan (jika tersedia)',
                        'wajib' => false,
                        'updated_at' => $sekarang,
                    ]);
            }
        }

        // 3. Surat Izin Penelitian & Pengabdian Dosen: WA otomatis dari akun
        $layananDosenIds = DB::table('layanan')
            ->whereIn('kode', ['05_izin_penelitian_dosen', '05_izin_pengabdian_dosen'])
            ->pluck('id');

        if ($layananDosenIds->isNotEmpty()) {
            DB::table('kolom_layanan')
                ->whereIn('layanan_id', $layananDosenIds)
                ->where('nama_kolom', 'no_hp')
                ->update([
                    'tipe_kolom' => 'otomatis_dari_akun',
                    'aturan_validasi' => json_encode(['required', 'string', 'max:30']),
                    'wajib' => true,
                    'updated_at' => $sekarang,
                ]);
        }
    }

    /**
     * Kembalikan definisi formulir dan persyaratan layanan 05 & dosen ke kondisi sebelumnya.
     */
    public function down(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('kolom_layanan')) {
            return;
        }

        $sekarang = now();

        $rekomendasiId = DB::table('layanan')->where('kode', '05_rekomendasi_prodi')->value('id');
        if ($rekomendasiId !== null) {
            DB::table('kolom_layanan')
                ->where('layanan_id', $rekomendasiId)
                ->where('nama_kolom', 'instansi_tujuan')
                ->update([
                    'label' => 'Instansi / Lembaga yang Dituju',
                    'aturan_validasi' => json_encode(['required', 'string', 'max:255']),
                    'wajib' => true,
                    'updated_at' => $sekarang,
                ]);
        }

        $stdId = DB::table('layanan')->where('kode', '05_surat_tugas_dosen')->value('id');
        if ($stdId !== null) {
            DB::table('kolom_layanan')
                ->where('layanan_id', $stdId)
                ->where('nama_kolom', 'no_hp')
                ->update([
                    'tipe_kolom' => 'teks',
                    'aturan_validasi' => json_encode(['required', 'string', 'digits_between:1,13']),
                    'wajib' => true,
                    'updated_at' => $sekarang,
                ]);

            DB::table('kolom_layanan')
                ->where('layanan_id', $stdId)
                ->whereIn('nama_kolom', ['waktu_mulai', 'waktu_selesai'])
                ->delete();

            DB::table('kolom_layanan')
                ->where('layanan_id', $stdId)
                ->where('nama_kolom', 'tanggal_selesai')
                ->update([
                    'urutan' => 10,
                    'updated_at' => $sekarang,
                ]);

            DB::table('kolom_layanan')->updateOrInsert(
                [
                    'layanan_id' => $stdId,
                    'nama_kolom' => 'waktu',
                ],
                [
                    'label' => 'Waktu / Jam Kegiatan WITA',
                    'tipe_kolom' => 'teks',
                    'aturan_validasi' => json_encode(['required', 'string', 'max:50']),
                    'nilai_pilihan' => null,
                    'urutan' => 11,
                    'wajib' => true,
                    'kondisi_kolom' => null,
                    'kondisi_nilai' => null,
                    'kondisi_operator' => '=',
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ]
            );

            if (Schema::hasTable('persyaratan_layanan')) {
                DB::table('persyaratan_layanan')
                    ->where('layanan_id', $stdId)
                    ->where('kode_slot', 'undangan_kegiatan')
                    ->update([
                        'nama_persyaratan' => 'Surat Undangan Resmi Kegiatan',
                        'deskripsi' => 'Surat undangan resmi dari pihak penyelenggara kegiatan',
                        'wajib' => true,
                        'updated_at' => $sekarang,
                    ]);
            }
        }

        $layananDosenIds = DB::table('layanan')
            ->whereIn('kode', ['05_izin_penelitian_dosen', '05_izin_pengabdian_dosen'])
            ->pluck('id');

        if ($layananDosenIds->isNotEmpty()) {
            DB::table('kolom_layanan')
                ->whereIn('layanan_id', $layananDosenIds)
                ->where('nama_kolom', 'no_hp')
                ->update([
                    'tipe_kolom' => 'teks',
                    'aturan_validasi' => json_encode(['required', 'string', 'digits_between:1,13']),
                    'wajib' => true,
                    'updated_at' => $sekarang,
                ]);
        }
    }
};
