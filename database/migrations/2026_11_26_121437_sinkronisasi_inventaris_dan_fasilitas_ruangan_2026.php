<?php

use Database\Seeders\InventarisAwalSeeder;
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
        if (Schema::hasTable('inventaris')) {
            $terpakaiIds = Schema::hasTable('detail_peminjaman_inventaris')
                ? DB::table('detail_peminjaman_inventaris')->pluck('inventaris_id')->all()
                : [];

            DB::table('inventaris')
                ->when(! empty($terpakaiIds), fn ($q) => $q->whereNotIn('id', $terpakaiIds))
                ->delete();
        }

        if (Schema::hasTable('prodi')) {
            $tseIds = DB::table('prodi')
                ->where('kode', 'TSE')
                ->orWhere('nama', 'like', '%Sistem Energi%')
                ->pluck('id')
                ->all();

            foreach ($tseIds as $tseId) {
                $dipakaiMahasiswa = Schema::hasTable('profil_mahasiswa')
                    && DB::table('profil_mahasiswa')->where('prodi_id', $tseId)->exists();
                $dipakaiDosen = Schema::hasTable('profil_dosen')
                    && DB::table('profil_dosen')->where('prodi_id', $tseId)->exists();
                $dipakaiJabatan = Schema::hasTable('jabatan_dosen')
                    && DB::table('jabatan_dosen')->where('prodi_id', $tseId)->exists();
                $dipakaiPrestasi = Schema::hasTable('prestasi_mahasiswa')
                    && DB::table('prestasi_mahasiswa')->where('prodi_id', $tseId)->exists();

                if (! $dipakaiMahasiswa && ! $dipakaiDosen && ! $dipakaiJabatan && ! $dipakaiPrestasi) {
                    DB::table('prodi')->where('id', $tseId)->delete();
                }
            }
        }

        if (Schema::hasTable('ruangan') && Schema::hasTable('fasilitas_ruangan') && DB::table('ruangan')->exists()) {
            (new InventarisAwalSeeder)->run();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Sinkronisasi data master tidak mengembalikan item demo lama
    }
};
