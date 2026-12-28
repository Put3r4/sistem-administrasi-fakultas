<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('persyaratan_layanan')) {
            return;
        }

        $sekarang = now();

        // 1. Layanan 10 (Permohonan Cuti Akademik)
        $layanan10Id = DB::table('layanan')->where('kode', '10')->value('id');
        if ($layanan10Id !== null) {
            if (Schema::hasColumn('persyaratan_layanan', 'tahap_unggah')) {
                DB::table('persyaratan_layanan')
                    ->where('layanan_id', $layanan10Id)
                    ->where('kode_slot', 'cuti_formulir_ttd')
                    ->update([
                        'tahap_unggah' => 'pasca_persetujuan',
                        'ukuran_maks_mb' => 5,
                        'deskripsi' => 'Unggah hasil pindaian Formulir Cuti Akademik ber-TTD Dekan yang telah ditandatangani Orang Tua / Wali.',
                        'updated_at' => $sekarang,
                    ]);
            }

            DB::table('persyaratan_layanan')
                ->where('layanan_id', $layanan10Id)
                ->where('kode_slot', 'cuti_ket_fakultas')
                ->update([
                    'deskripsi' => 'Riwayat cuti diverifikasi otomatis dari sistem Fakultas (opsional unggah manual bila ada arsip lama sebelum sistem digital).',
                    'updated_at' => $sekarang,
                ]);

            if (Schema::hasTable('langkah_layanan')) {
                $this->sinkronkanLangkah($layanan10Id, [
                    1 => [
                        'nama_langkah' => 'Isian Formulir Permohonan Cuti Akademik',
                        'tipe_langkah' => 'isi_formulir',
                        'peran_pelaku' => 'mahasiswa',
                    ],
                    2 => [
                        'nama_langkah' => 'Unggah Berkas Syarat Awal & Bukti Bayar 25% SPP',
                        'tipe_langkah' => 'unggah_berkas',
                        'peran_pelaku' => 'mahasiswa',
                    ],
                    3 => [
                        'nama_langkah' => 'Kirim Persetujuan (TTD Digital Dekan & Scan TTD Orang Tua/Wali)',
                        'tipe_langkah' => 'unggah_ulang_berkas_ttd',
                        'peran_pelaku' => 'mahasiswa',
                    ],
                    4 => [
                        'nama_langkah' => 'Konfirmasi Akhir Kelengkapan Berkas oleh Fakultas',
                        'tipe_langkah' => 'verifikasi_admin',
                        'peran_pelaku' => 'admin_fakultas',
                    ],
                ], $sekarang);
            }
        }

        // 2. Layanan 11 (Permohonan Aktif Kuliah Kembali)
        $layanan11Id = DB::table('layanan')->where('kode', '11')->value('id');
        if ($layanan11Id !== null) {
            if (Schema::hasColumn('persyaratan_layanan', 'tahap_unggah')) {
                DB::table('persyaratan_layanan')
                    ->where('layanan_id', $layanan11Id)
                    ->where('kode_slot', 'aktif_formulir_ttd')
                    ->update([
                        'tahap_unggah' => 'pasca_persetujuan',
                        'ukuran_maks_mb' => 5,
                        'deskripsi' => 'Unggah hasil pindaian Formulir Aktif Kuliah Kembali ber-TTD Dekan yang telah ditandatangani Orang Tua / Wali.',
                        'updated_at' => $sekarang,
                    ]);
            }

            if (Schema::hasTable('langkah_layanan')) {
                $this->sinkronkanLangkah($layanan11Id, [
                    1 => [
                        'nama_langkah' => 'Isian Formulir Aktif Kuliah Kembali',
                        'tipe_langkah' => 'isi_formulir',
                        'peran_pelaku' => 'mahasiswa',
                    ],
                    2 => [
                        'nama_langkah' => 'Unggah Berkas Syarat Awal',
                        'tipe_langkah' => 'unggah_berkas',
                        'peran_pelaku' => 'mahasiswa',
                    ],
                    3 => [
                        'nama_langkah' => 'Kirim Persetujuan (TTD Digital Dekan & Scan TTD Orang Tua/Wali)',
                        'tipe_langkah' => 'unggah_ulang_berkas_ttd',
                        'peran_pelaku' => 'mahasiswa',
                    ],
                    4 => [
                        'nama_langkah' => 'Konfirmasi Akhir Kelengkapan Berkas oleh Fakultas',
                        'tipe_langkah' => 'verifikasi_admin',
                        'peran_pelaku' => 'admin_fakultas',
                    ],
                ], $sekarang);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('persyaratan_layanan') || ! Schema::hasColumn('persyaratan_layanan', 'tahap_unggah')) {
            return;
        }

        $sekarang = now();

        $layanan10Id = DB::table('layanan')->where('kode', '10')->value('id');
        if ($layanan10Id !== null) {
            DB::table('persyaratan_layanan')
                ->where('layanan_id', $layanan10Id)
                ->where('kode_slot', 'cuti_formulir_ttd')
                ->update([
                    'tahap_unggah' => 'awal',
                    'ukuran_maks_mb' => 2,
                    'deskripsi' => 'Pindaian formulir bermaterai yang telah ditandatangani orang tua',
                    'updated_at' => $sekarang,
                ]);
        }

        $layanan11Id = DB::table('layanan')->where('kode', '11')->value('id');
        if ($layanan11Id !== null) {
            DB::table('persyaratan_layanan')
                ->where('layanan_id', $layanan11Id)
                ->where('kode_slot', 'aktif_formulir_ttd')
                ->update([
                    'tahap_unggah' => 'awal',
                    'ukuran_maks_mb' => 2,
                    'deskripsi' => 'Formulir permohonan aktif kembali bertanda tangan orang tua/wali',
                    'updated_at' => $sekarang,
                ]);
        }
    }

    /**
     * @param  array<int, array{nama_langkah: string, tipe_langkah: string, peran_pelaku: string}>  $daftarLangkah
     */
    private function sinkronkanLangkah(int $layananId, array $daftarLangkah, mixed $waktu): void
    {
        foreach ($daftarLangkah as $urutan => $item) {
            $ada = DB::table('langkah_layanan')
                ->where('layanan_id', $layananId)
                ->where('urutan', $urutan)
                ->exists();

            if ($ada) {
                DB::table('langkah_layanan')
                    ->where('layanan_id', $layananId)
                    ->where('urutan', $urutan)
                    ->update([
                        'nama_langkah' => $item['nama_langkah'],
                        'tipe_langkah' => $item['tipe_langkah'],
                        'peran_pelaku' => $item['peran_pelaku'],
                        'is_active' => true,
                        'updated_at' => $waktu,
                    ]);
            } else {
                DB::table('langkah_layanan')->insert([
                    'layanan_id' => $layananId,
                    'urutan' => $urutan,
                    'nama_langkah' => $item['nama_langkah'],
                    'tipe_langkah' => $item['tipe_langkah'],
                    'peran_pelaku' => $item['peran_pelaku'],
                    'is_active' => true,
                    'created_at' => $waktu,
                    'updated_at' => $waktu,
                ]);
            }
        }
    }
};
