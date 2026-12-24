<?php

use App\Enums\KategoriNomorSurat;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah indeks tahun kalender pada dokumen, pisahkan kategori SKL secara aman,
     * dan selaraskan baris penghitung 4 kategori per tahun kalender tanpa mengubah
     * nomor surat yang sudah terbit.
     */
    public function up(): void
    {
        Schema::table('dokumen', function (Blueprint $table) {
            $table->index(['kategori_nomor', 'tahun'], 'dokumen_kategori_nomor_tahun_index');
        });

        $tahunDariCounter = DB::table('penghitung_nomor_surat')
            ->select('tahun')
            ->distinct()
            ->pluck('tahun');

        $tahunDariDokumen = DB::table('dokumen')
            ->whereNotNull('nomor_surat')
            ->whereNotNull('tahun')
            ->where('kode_surat', '!=', 'SPY')
            ->select('tahun')
            ->distinct()
            ->pluck('tahun');

        $daftarTahun = $tahunDariCounter
            ->merge($tahunDariDokumen)
            ->map(static fn ($tahun): int => (int) $tahun)
            ->filter(static fn (int $tahun): bool => $tahun >= 2020)
            ->unique()
            ->sort()
            ->values();

        $sekarang = now();

        // Jaga agar penghitung permohonan tidak pernah turun sebelum metadata SKL dipisahkan.
        foreach ($daftarTahun as $tahun) {
            $maxPermohonanSebelum = (int) (DB::table('dokumen')
                ->where('tahun', $tahun)
                ->whereNotNull('nomor_surat')
                ->where('kode_surat', '!=', 'SPY')
                ->where(function ($query): void {
                    $query->where('kategori_nomor', KategoriNomorSurat::Permohonan->value)
                        ->orWhere(function ($fallback): void {
                            $fallback->whereNull('kategori_nomor')
                                ->whereNotIn('kode_surat', ['DISP', 'PA', 'SR']);
                        });
                })
                ->max('nomor_urut') ?? 0);

            $barisPermohonan = DB::table('penghitung_nomor_surat')
                ->where('kategori_nomor', KategoriNomorSurat::Permohonan->value)
                ->where('tahun', $tahun)
                ->first();

            if (! $barisPermohonan) {
                DB::table('penghitung_nomor_surat')->insert([
                    'kode_surat' => '',
                    'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
                    'tahun' => $tahun,
                    'nomor_terakhir' => $maxPermohonanSebelum,
                    'nomor_awal' => 1,
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ]);
            } elseif ((int) $barisPermohonan->nomor_terakhir < $maxPermohonanSebelum) {
                DB::table('penghitung_nomor_surat')
                    ->where('id', $barisPermohonan->id)
                    ->update([
                        'nomor_terakhir' => $maxPermohonanSebelum,
                        'updated_at' => $sekarang,
                    ]);
            }
        }

        // Perbarui metadata kategori_nomor khusus SKL lama tanpa menyentuh nomor_surat.
        DB::table('dokumen')
            ->whereNotNull('nomor_surat')
            ->where('kode_surat', 'SKL')
            ->where(function ($query): void {
                $query->whereNull('kategori_nomor')
                    ->orWhere('kategori_nomor', '!=', KategoriNomorSurat::Skl->value);
            })
            ->update([
                'kategori_nomor' => KategoriNomorSurat::Skl->value,
            ]);

        // Pastikan seluruh 4 kategori tersedia dan tidak di bawah nomor_urut dokumen terbit pada tiap tahun kalender.
        foreach ($daftarTahun as $tahun) {
            foreach (KategoriNomorSurat::cases() as $kategori) {
                $maxDokumen = (int) (DB::table('dokumen')
                    ->where('tahun', $tahun)
                    ->whereNotNull('nomor_surat')
                    ->where('kode_surat', '!=', 'SPY')
                    ->where('kategori_nomor', $kategori->value)
                    ->max('nomor_urut') ?? 0);

                $baris = DB::table('penghitung_nomor_surat')
                    ->where('kategori_nomor', $kategori->value)
                    ->where('tahun', $tahun)
                    ->first();

                if (! $baris) {
                    DB::table('penghitung_nomor_surat')->insert([
                        'kode_surat' => '',
                        'kategori_nomor' => $kategori->value,
                        'tahun' => $tahun,
                        'nomor_terakhir' => $maxDokumen,
                        'nomor_awal' => 1,
                        'created_at' => $sekarang,
                        'updated_at' => $sekarang,
                    ]);
                } elseif ((int) $baris->nomor_terakhir < $maxDokumen) {
                    DB::table('penghitung_nomor_surat')
                        ->where('id', $baris->id)
                        ->update([
                            'nomor_terakhir' => $maxDokumen,
                            'updated_at' => $sekarang,
                        ]);
                }
            }
        }
    }

    /**
     * Hapus indeks tambahan; data penghitung dan klasifikasi SKL dipertahankan
     * agar tidak menurunkan urutan nomor surat yang sudah terbit.
     */
    public function down(): void
    {
        Schema::table('dokumen', function (Blueprint $table) {
            $table->dropIndex('dokumen_kategori_nomor_tahun_index');
        });
    }
};
