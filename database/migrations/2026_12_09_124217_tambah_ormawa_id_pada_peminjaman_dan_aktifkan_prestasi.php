<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah tautan ormawa pada peminjaman dan aktifkan layanan prestasi di katalog.
     */
    public function up(): void
    {
        if (Schema::hasTable('peminjaman_ruangan') && ! Schema::hasColumn('peminjaman_ruangan', 'ormawa_id')) {
            Schema::table('peminjaman_ruangan', function (Blueprint $table) {
                $table->foreignId('ormawa_id')->nullable()->after('nama_organisasi')->constrained('ormawa')->nullOnDelete();
            });
        }

        if (Schema::hasTable('peminjaman_inventaris') && ! Schema::hasColumn('peminjaman_inventaris', 'ormawa_id')) {
            Schema::table('peminjaman_inventaris', function (Blueprint $table) {
                $table->foreignId('ormawa_id')->nullable()->after('nama_organisasi')->constrained('ormawa')->nullOnDelete();
            });
        }

        if (Schema::hasTable('layanan')) {
            DB::table('layanan')
                ->where(function ($query) {
                    $query->where('kode', '19')->orWhere('slug', 'prestasi-mahasiswa');
                })
                ->update([
                    'is_active' => true,
                    'updated_at' => now(),
                ]);
        }

        if (Schema::hasTable('kolom_layanan') && Schema::hasTable('layanan')) {
            $layananGedungId = DB::table('layanan')->where('kode', '05_peminjaman_gedung')->value('id');
            if ($layananGedungId !== null) {
                $waktu = now();
                $adaOrmawaId = DB::table('kolom_layanan')
                    ->where('layanan_id', $layananGedungId)
                    ->where('nama_kolom', 'ormawa_id')
                    ->exists();

                if (! $adaOrmawaId) {
                    DB::table('kolom_layanan')
                        ->where('layanan_id', $layananGedungId)
                        ->where('nama_kolom', 'nama_ormawa')
                        ->update([
                            'nama_kolom' => 'ormawa_id',
                            'label' => 'Organisasi Mahasiswa (Ormawa)',
                            'tipe_kolom' => 'pilihan',
                            'aturan_validasi' => json_encode(['required', 'integer']),
                            'nilai_pilihan' => null,
                            'updated_at' => $waktu,
                        ]);
                }
            }
        }
    }

    /**
     * Batalkan perubahan tautan ormawa dan nonaktifkan kembali layanan prestasi.
     */
    public function down(): void
    {
        if (Schema::hasTable('peminjaman_ruangan') && Schema::hasColumn('peminjaman_ruangan', 'ormawa_id')) {
            Schema::table('peminjaman_ruangan', function (Blueprint $table) {
                $table->dropConstrainedForeignId('ormawa_id');
            });
        }

        if (Schema::hasTable('peminjaman_inventaris') && Schema::hasColumn('peminjaman_inventaris', 'ormawa_id')) {
            Schema::table('peminjaman_inventaris', function (Blueprint $table) {
                $table->dropConstrainedForeignId('ormawa_id');
            });
        }

        if (Schema::hasTable('layanan')) {
            DB::table('layanan')
                ->where(function ($query) {
                    $query->where('kode', '19')->orWhere('slug', 'prestasi-mahasiswa');
                })
                ->update([
                    'is_active' => false,
                    'updated_at' => now(),
                ]);
        }

        if (Schema::hasTable('kolom_layanan') && Schema::hasTable('layanan')) {
            $layananGedungId = DB::table('layanan')->where('kode', '05_peminjaman_gedung')->value('id');
            if ($layananGedungId !== null) {
                DB::table('kolom_layanan')
                    ->where('layanan_id', $layananGedungId)
                    ->where('nama_kolom', 'ormawa_id')
                    ->update([
                        'nama_kolom' => 'nama_ormawa',
                        'label' => 'Nama Organisasi Mahasiswa',
                        'tipe_kolom' => 'teks',
                        'aturan_validasi' => json_encode(['required', 'string', 'max:150']),
                        'updated_at' => now(),
                    ]);
            }
        }
    }
};
