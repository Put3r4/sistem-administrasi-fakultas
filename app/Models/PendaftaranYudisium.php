<?php

namespace App\Models;

use App\Enums\TahapYudisium;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PendaftaranYudisium extends Model
{
    use HasFactory;

    /** Bobot SKS standar Tugas Akhir / Skripsi program sarjana. */
    public const SKS_TUGAS_AKHIR = 6;

    protected $table = 'pendaftaran_yudisium';

    protected $guarded = ['id'];

    protected $casts = [
        'ipk_kumulatif' => 'decimal:2',
        'total_sks_lulus' => 'integer',
        'tanggal_lulus' => 'date',
        'syarat_sks_lengkap' => 'boolean',
        'syarat_bebas_tunggakan' => 'boolean',
        'syarat_nilai_lengkap' => 'boolean',
        'syarat_naskah_skripsi' => 'boolean',
        'syarat_rekomendasi_kelulusan' => 'boolean',
        'ipk_riil' => 'decimal:2',
        'sks_riil' => 'integer',
        'syarat_tidak_ada_de' => 'boolean',
        'syarat_keuangan_lunas' => 'boolean',
        'kurikulum_universitas' => 'boolean',
        'kurikulum_fakultas' => 'boolean',
        'kurikulum_prodi' => 'boolean',
        'kurikulum_peminatan' => 'boolean',
        'kurikulum_pilihan' => 'boolean',
        'kurikulum_pkl_ppl_magang' => 'boolean',
        'tahap' => TahapYudisium::class,
        'ttd_pa_waktu' => 'datetime',
        'ttd_kaprodi_waktu' => 'datetime',
        'diverifikasi_pa_pada' => 'datetime',
    ];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    public function dosenPa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_pa_id');
    }

    public function kaprodi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kaprodi_id');
    }

    public function pengajuanTurnitin(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_turnitin_id');
    }

    public function dokumenPersetujuan(): BelongsTo
    {
        return $this->belongsTo(Dokumen::class, 'dokumen_persetujuan_id');
    }

    /**
     * Konversi nilai Tugas Akhir (angka 2.00–4.00 atau huruf mutu lama) menjadi bobot angka skala 4.00.
     */
    public static function konversiNilaiTaAngka(mixed $nilaiTa): ?float
    {
        if ($nilaiTa === null) {
            return null;
        }

        $teks = strtoupper(trim(str_replace(',', '.', (string) $nilaiTa)));
        if ($teks === '') {
            return null;
        }

        if (is_numeric($teks)) {
            $angka = (float) $teks;

            return ($angka >= 0.0 && $angka <= 4.0) ? $angka : null;
        }

        return match ($teks) {
            'A' => 4.00,
            'A-' => 3.75,
            'B+' => 3.50,
            'B' => 3.00,
            'B-' => 2.75,
            'C+' => 2.50,
            'C' => 2.00,
            'D' => 1.00,
            'E' => 0.00,
            default => null,
        };
    }

    /**
     * Hitung estimasi IPK Kumulatif dari IPK Riil (sebelum TA), Nilai Tugas Akhir (bobot 6 SKS), dan Total SKS Lulus (sudah termasuk TA).
     * Rumus: ((IPK Riil × (Total SKS − 6)) + (Nilai TA × 6)) / Total SKS.
     */
    public static function hitungEstimasiIpkKumulatif(
        ?float $ipkRiil,
        mixed $nilaiTa,
        ?int $totalSks = null,
        int $sksTa = self::SKS_TUGAS_AKHIR
    ): ?float {
        if ($ipkRiil === null) {
            return null;
        }

        $angkaTa = self::konversiNilaiTaAngka($nilaiTa);
        if ($angkaTa === null) {
            return round($ipkRiil, 2);
        }

        if ($totalSks === null || $totalSks <= $sksTa) {
            return null;
        }

        $sksNonTa = $totalSks - $sksTa;
        $hasil = (($ipkRiil * $sksNonTa) + ($angkaTa * $sksTa)) / $totalSks;

        return round(max(2.0, min(4.0, $hasil)), 2);
    }

    /**
     * Ambil estimasi IPK Kumulatif untuk pendaftaran yudisium ini.
     */
    public function estimasiIpkKumulatif(?int $totalSksLulus = null): ?float
    {
        if ($this->ipk_riil === null) {
            return null;
        }

        $sksTotal = ($totalSksLulus !== null && $totalSksLulus > self::SKS_TUGAS_AKHIR)
            ? $totalSksLulus
            : ($this->total_sks_lulus !== null ? (int) $this->total_sks_lulus : ($this->sks_riil !== null ? (int) $this->sks_riil : null));

        return self::hitungEstimasiIpkKumulatif(
            (float) $this->ipk_riil,
            $this->nilai_ta,
            $sksTotal
        );
    }
}
