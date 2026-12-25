<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrasi aditif Kelompok H:
     * 1. Kolom inspeksi keluar (kondisi_keluar, catatan_keluar) pada kelengkapan_peminjaman_inventaris.
     * 2. Kolom penanda override batas jam 18.00 WITA (lewati_batas_jam, catatan_lewati_batas) pada peminjaman_ruangan.
     * 3. Slot wajib sk_pengurus pada layanan sk-ormawa dan nonaktifkan lpj_kegiatan tanpa menghapus baris lama.
     * 4. Seed idempoten 6 Ormawa baku fakultas (belum terverifikasi SK sehingga tidak tampil pada dropdown peminjaman).
     */
    public function up(): void
    {
        if (Schema::hasTable('kelengkapan_peminjaman_inventaris')) {
            Schema::table('kelengkapan_peminjaman_inventaris', function (Blueprint $table): void {
                if (! Schema::hasColumn('kelengkapan_peminjaman_inventaris', 'kondisi_keluar')) {
                    $table->string('kondisi_keluar', 30)->default('baik')->after('urutan');
                }
                if (! Schema::hasColumn('kelengkapan_peminjaman_inventaris', 'catatan_keluar')) {
                    $table->string('catatan_keluar', 255)->nullable()->after('kondisi_keluar');
                }
            });
        }

        if (Schema::hasTable('peminjaman_ruangan')) {
            Schema::table('peminjaman_ruangan', function (Blueprint $table): void {
                if (! Schema::hasColumn('peminjaman_ruangan', 'lewati_batas_jam')) {
                    $table->boolean('lewati_batas_jam')->default(false)->after('durasi_menit');
                }
                if (! Schema::hasColumn('peminjaman_ruangan', 'catatan_lewati_batas')) {
                    $table->string('catatan_lewati_batas', 255)->nullable()->after('lewati_batas_jam');
                }
            });
        }

        if (Schema::hasTable('layanan') && Schema::hasTable('persyaratan_layanan')) {
            $layananOrmawaId = DB::table('layanan')
                ->where('slug', 'sk-ormawa')
                ->orWhere('kode', 'sk-ormawa')
                ->value('id');

            if ($layananOrmawaId) {
                $sekarang = now();

                $adaSkPengurus = DB::table('persyaratan_layanan')
                    ->where('layanan_id', $layananOrmawaId)
                    ->where('kode_slot', 'sk_pengurus')
                    ->exists();

                if ($adaSkPengurus) {
                    DB::table('persyaratan_layanan')
                        ->where('layanan_id', $layananOrmawaId)
                        ->where('kode_slot', 'sk_pengurus')
                        ->update([
                            'nama_persyaratan' => 'SK Kepengurusan Ormawa',
                            'deskripsi' => 'Surat Keputusan (SK) kepengurusan resmi organisasi mahasiswa',
                            'wajib' => true,
                            'format_diizinkan' => 'PDF, JPG, PNG',
                            'kelas_berkas' => 'bukti',
                            'ukuran_maks_mb' => 10,
                            'urutan' => 3,
                            'is_active' => true,
                            'updated_at' => $sekarang,
                        ]);
                } else {
                    DB::table('persyaratan_layanan')->insert([
                        'layanan_id' => $layananOrmawaId,
                        'kode_slot' => 'sk_pengurus',
                        'nama_persyaratan' => 'SK Kepengurusan Ormawa',
                        'deskripsi' => 'Surat Keputusan (SK) kepengurusan resmi organisasi mahasiswa',
                        'wajib' => true,
                        'format_diizinkan' => 'PDF, JPG, PNG',
                        'kelas_berkas' => 'bukti',
                        'ukuran_maks_mb' => 10,
                        'urutan' => 3,
                        'is_active' => true,
                        'created_at' => $sekarang,
                        'updated_at' => $sekarang,
                    ]);
                }

                // Jangan hapus baris lpj_kegiatan agar arsip pengajuan lama tetap utuh; cukup nonaktifkan.
                DB::table('persyaratan_layanan')
                    ->where('layanan_id', $layananOrmawaId)
                    ->where('kode_slot', 'lpj_kegiatan')
                    ->update([
                        'wajib' => false,
                        'is_active' => false,
                        'urutan' => 5,
                        'updated_at' => $sekarang,
                    ]);
            }
        }

        if (Schema::hasTable('ormawa')) {
            $sekarang = now();
            $daftarBaku = [
                ['nama' => 'Badan Eksekutif Mahasiswa FRS', 'jenis' => 'BEM'],
                ['nama' => 'Dewan Perwakilan Mahasiswa FRS', 'jenis' => 'DPM'],
                ['nama' => 'Himpunan Mahasiswa Informatika (HMIT)', 'jenis' => 'Himpunan'],
                ['nama' => 'Himpunan Mahasiswa Teknik Industri (HMTI)', 'jenis' => 'Himpunan'],
                ['nama' => 'Himpunan Mahasiswa Teknik Elektro (Astro)', 'jenis' => 'Himpunan'],
                ['nama' => 'Himpunan Mahasiswa Teknik Mesin (HMM)', 'jenis' => 'Himpunan'],
            ];

            foreach ($daftarBaku as $item) {
                $sudahAda = DB::table('ormawa')
                    ->whereRaw('LOWER(nama) = ?', [mb_strtolower($item['nama'])])
                    ->exists();

                if ($sudahAda) {
                    continue;
                }

                DB::table('ormawa')->insert([
                    'nama' => $item['nama'],
                    'jenis' => $item['jenis'],
                    'status' => 'Aktif',
                    'nomor_sk' => null,
                    'pengajuan_terakhir_id' => null,
                    'catatan' => 'Entitas baku fakultas. Menunggu verifikasi SK kepengurusan resmi sebelum tampil pada pilihan layanan atas nama Ormawa.',
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('kelengkapan_peminjaman_inventaris')) {
            Schema::table('kelengkapan_peminjaman_inventaris', function (Blueprint $table): void {
                $kolom = array_values(array_filter([
                    Schema::hasColumn('kelengkapan_peminjaman_inventaris', 'kondisi_keluar') ? 'kondisi_keluar' : null,
                    Schema::hasColumn('kelengkapan_peminjaman_inventaris', 'catatan_keluar') ? 'catatan_keluar' : null,
                ]));
                if ($kolom !== []) {
                    $table->dropColumn($kolom);
                }
            });
        }

        if (Schema::hasTable('peminjaman_ruangan')) {
            Schema::table('peminjaman_ruangan', function (Blueprint $table): void {
                $kolom = array_values(array_filter([
                    Schema::hasColumn('peminjaman_ruangan', 'lewati_batas_jam') ? 'lewati_batas_jam' : null,
                    Schema::hasColumn('peminjaman_ruangan', 'catatan_lewati_batas') ? 'catatan_lewati_batas' : null,
                ]));
                if ($kolom !== []) {
                    $table->dropColumn($kolom);
                }
            });
        }
    }
};
