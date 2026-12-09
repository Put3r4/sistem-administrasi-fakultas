<?php

use App\Enums\KategoriNomorSurat;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('penghitung_nomor_surat', function (Blueprint $table) {
            $table->string('kategori_nomor', 20)->default(KategoriNomorSurat::Permohonan->value)->after('kode_surat');
        });

        Schema::table('penghitung_nomor_surat', function (Blueprint $table) {
            $table->dropUnique(['tahun']);
        });

        DB::table('penghitung_nomor_surat')->update([
            'kode_surat' => '',
            'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
        ]);

        $daftarTahun = DB::table('penghitung_nomor_surat')->select('tahun')->distinct()->pluck('tahun');
        $sekarang = now();

        foreach ($daftarTahun as $tahun) {
            $sudahAda = DB::table('penghitung_nomor_surat')
                ->where('kategori_nomor', KategoriNomorSurat::Peminjaman->value)
                ->where('tahun', $tahun)
                ->exists();

            if (! $sudahAda) {
                DB::table('penghitung_nomor_surat')->insert([
                    'kode_surat' => '',
                    'kategori_nomor' => KategoriNomorSurat::Peminjaman->value,
                    'tahun' => (int) $tahun,
                    'nomor_terakhir' => 0,
                    'nomor_awal' => 1,
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ]);
            }
        }

        Schema::table('penghitung_nomor_surat', function (Blueprint $table) {
            $table->unique(['kategori_nomor', 'tahun']);
        });

        Schema::table('dokumen', function (Blueprint $table) {
            $table->string('kategori_nomor', 20)->nullable()->after('kode_surat');
            $table->index(['kategori_nomor', 'tahun_akademik']);
        });

        DB::table('dokumen')
            ->whereNotNull('nomor_surat')
            ->where(function ($query): void {
                $query->whereIn('kode_surat', ['PP', 'DISP'])
                    ->orWhereIn('jenis_dokumen', ['disposisi_ruangan', 'disposisi_inventaris']);
            })
            ->update([
                'kategori_nomor' => KategoriNomorSurat::Peminjaman->value,
            ]);

        DB::table('dokumen')
            ->whereNotNull('nomor_surat')
            ->where('kode_surat', '!=', 'SPY')
            ->whereNull('kategori_nomor')
            ->update([
                'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dokumen', function (Blueprint $table) {
            $table->dropIndex(['kategori_nomor', 'tahun_akademik']);
            $table->dropColumn('kategori_nomor');
        });

        Schema::table('penghitung_nomor_surat', function (Blueprint $table) {
            $table->dropUnique(['kategori_nomor', 'tahun']);
        });

        $daftarTahun = DB::table('penghitung_nomor_surat')->select('tahun')->distinct()->pluck('tahun');
        foreach ($daftarTahun as $tahun) {
            $baris = DB::table('penghitung_nomor_surat')
                ->where('tahun', $tahun)
                ->orderByRaw("CASE WHEN kategori_nomor = 'permohonan' THEN 0 ELSE 1 END")
                ->orderByDesc('nomor_terakhir')
                ->orderBy('id')
                ->get();

            if ($baris->isEmpty()) {
                continue;
            }

            $simpanId = $baris->first()->id;
            $nomorTertinggi = (int) $baris->max('nomor_terakhir');

            DB::table('penghitung_nomor_surat')
                ->where('tahun', $tahun)
                ->where('id', '!=', $simpanId)
                ->delete();

            DB::table('penghitung_nomor_surat')
                ->where('id', $simpanId)
                ->update([
                    'kode_surat' => '',
                    'nomor_terakhir' => $nomorTertinggi,
                ]);
        }

        Schema::table('penghitung_nomor_surat', function (Blueprint $table) {
            $table->dropColumn('kategori_nomor');
            $table->unique('tahun');
        });
    }
};
