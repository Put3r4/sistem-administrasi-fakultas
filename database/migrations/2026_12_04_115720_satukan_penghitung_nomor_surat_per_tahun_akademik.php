<?php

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
        Schema::table('dokumen', function (Blueprint $table) {
            $table->unsignedSmallInteger('tahun_akademik')->nullable()->after('tahun');
            $table->index('tahun_akademik');
        });

        Schema::table('penghitung_nomor_surat', function (Blueprint $table) {
            $table->dropUnique(['kode_surat', 'tahun']);
        });

        $daftarTahun = DB::table('penghitung_nomor_surat')->select('tahun')->distinct()->pluck('tahun');

        foreach ($daftarTahun as $tahun) {
            $baris = DB::table('penghitung_nomor_surat')
                ->where('tahun', $tahun)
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
            $table->unique('tahun');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penghitung_nomor_surat', function (Blueprint $table) {
            $table->dropUnique(['tahun']);
        });

        Schema::table('penghitung_nomor_surat', function (Blueprint $table) {
            $table->unique(['kode_surat', 'tahun']);
        });

        Schema::table('dokumen', function (Blueprint $table) {
            $table->dropIndex(['tahun_akademik']);
            $table->dropColumn('tahun_akademik');
        });
    }
};
