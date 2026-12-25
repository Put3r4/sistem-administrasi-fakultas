<?php

namespace App\Models;

use App\Enums\TahapYudisium;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PendaftaranYudisium extends Model
{
    use HasFactory;

    /** Bobot SKS standar Tugas Akhir / Skripsi program sarjana (referensi historis). */
    public const SKS_TUGAS_AKHIR = 6;

    /**
     * Tabel konversi nilai resmi UTS: nilai angka (0–100), nilai mutu, angka mutu (skala 4,00), dan kategori.
     *
     * @var array<string, array{rentang: string, min: float, max: float, bobot: float, bobot_teks: string, kategori: string}>
     */
    public const TABEL_NILAI_TA = [
        'A' => ['rentang' => '85 - 100', 'min' => 85.0, 'max' => 100.0, 'bobot' => 4.00, 'bobot_teks' => '4,00', 'kategori' => 'Sangat Istimewa'],
        'A-' => ['rentang' => '80 - 84,99', 'min' => 80.0, 'max' => 84.99, 'bobot' => 3.75, 'bobot_teks' => '3,75', 'kategori' => 'Istimewa'],
        'B+' => ['rentang' => '75 - 79,99', 'min' => 75.0, 'max' => 79.99, 'bobot' => 3.50, 'bobot_teks' => '3,50', 'kategori' => 'Sangat Baik'],
        'B' => ['rentang' => '70 - 74,99', 'min' => 70.0, 'max' => 74.99, 'bobot' => 3.00, 'bobot_teks' => '3,00', 'kategori' => 'Baik'],
        'B-' => ['rentang' => '65 - 69,99', 'min' => 65.0, 'max' => 69.99, 'bobot' => 2.75, 'bobot_teks' => '2,75', 'kategori' => 'Hampir Baik'],
        'C+' => ['rentang' => '60 - 64,99', 'min' => 60.0, 'max' => 64.99, 'bobot' => 2.50, 'bobot_teks' => '2,50', 'kategori' => 'Lebih dari Cukup'],
        'C' => ['rentang' => '50 - 59,99', 'min' => 50.0, 'max' => 59.99, 'bobot' => 2.00, 'bobot_teks' => '2,00', 'kategori' => 'Cukup'],
        'D' => ['rentang' => '40 - 49,99', 'min' => 40.0, 'max' => 49.99, 'bobot' => 1.00, 'bobot_teks' => '1,00', 'kategori' => 'Kurang'],
        'E' => ['rentang' => 'di bawah 40', 'min' => 0.0, 'max' => 39.99, 'bobot' => 0.00, 'bobot_teks' => '0,00', 'kategori' => 'Gagal'],
    ];

    /** Pilihan nilai mutu Tugas Akhir yang memenuhi ambang minimal B pada pendaftaran yudisium. */
    public const OPSI_NILAI_TA_LULUS = ['A', 'A-', 'B+', 'B'];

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
     * Daftar opsi dropdown Nilai Tugas Akhir resmi dengan batas minimum B (tanpa kategori di bawah B).
     *
     * @return array<string, string>
     */
    public static function opsiDropdownNilaiTa(): array
    {
        $opsi = [];

        foreach (self::OPSI_NILAI_TA_LULUS as $huruf) {
            $baris = self::TABEL_NILAI_TA[$huruf];
            $opsi[$huruf] = "{$huruf} ({$baris['rentang']} | {$baris['bobot_teks']} — {$baris['kategori']})";
        }

        return $opsi;
    }

    /**
     * Periksa apakah nilai mutu Tugas Akhir memenuhi ambang minimal B (A, A-, B+, atau B).
     */
    public static function apakahNilaiTaMemenuhiBatas(mixed $nilaiTa): bool
    {
        if ($nilaiTa === null || ! is_scalar($nilaiTa)) {
            return false;
        }

        return in_array(strtoupper(trim((string) $nilaiTa)), self::OPSI_NILAI_TA_LULUS, true);
    }

    /**
     * Konversi nilai angka skala 0–100 ke huruf mutu, bobot skala 4,00, dan kategori sesuai tabel resmi.
     *
     * @return array{huruf: string, rentang: string, bobot: float, bobot_teks: string, kategori: string, memenuhi_batas: bool}|null
     */
    public static function konversiNilaiTaDariAngka100(float $skor): ?array
    {
        if ($skor < 0.0 || $skor > 100.0) {
            return null;
        }

        $huruf = match (true) {
            $skor >= 85.0 => 'A',
            $skor >= 80.0 => 'A-',
            $skor >= 75.0 => 'B+',
            $skor >= 70.0 => 'B',
            $skor >= 65.0 => 'B-',
            $skor >= 60.0 => 'C+',
            $skor >= 50.0 => 'C',
            $skor >= 40.0 => 'D',
            default => 'E',
        };

        $baris = self::TABEL_NILAI_TA[$huruf];

        return [
            'huruf' => $huruf,
            'rentang' => $baris['rentang'],
            'bobot' => $baris['bobot'],
            'bobot_teks' => $baris['bobot_teks'],
            'kategori' => $baris['kategori'],
            'memenuhi_batas' => in_array($huruf, self::OPSI_NILAI_TA_LULUS, true),
        ];
    }

    /**
     * Ambil rincian rasio tabel nilai resmi dari nilai mutu (A..E) maupun bobot angka lama (skala 4,00).
     *
     * @return array{huruf: string, rentang: string, bobot: float, bobot_teks: string, kategori: string, memenuhi_batas: bool}|null
     */
    public static function infoNilaiTa(mixed $nilaiTa): ?array
    {
        if ($nilaiTa === null || ! is_scalar($nilaiTa)) {
            return null;
        }

        $teks = strtoupper(trim((string) $nilaiTa));
        if ($teks === '') {
            return null;
        }

        if (isset(self::TABEL_NILAI_TA[$teks])) {
            $baris = self::TABEL_NILAI_TA[$teks];

            return [
                'huruf' => $teks,
                'rentang' => $baris['rentang'],
                'bobot' => $baris['bobot'],
                'bobot_teks' => $baris['bobot_teks'],
                'kategori' => $baris['kategori'],
                'memenuhi_batas' => in_array($teks, self::OPSI_NILAI_TA_LULUS, true),
            ];
        }

        $teksAngka = str_replace(',', '.', $teks);
        if (is_numeric($teksAngka)) {
            $angka = (float) $teksAngka;
            foreach (self::TABEL_NILAI_TA as $huruf => $baris) {
                if (abs($angka - $baris['bobot']) < 0.001) {
                    return [
                        'huruf' => $huruf,
                        'rentang' => $baris['rentang'],
                        'bobot' => $baris['bobot'],
                        'bobot_teks' => $baris['bobot_teks'],
                        'kategori' => $baris['kategori'],
                        'memenuhi_batas' => in_array($huruf, self::OPSI_NILAI_TA_LULUS, true),
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Ambil kategori / predikat resmi dari nilai Tugas Akhir (mis. Sangat Istimewa, Istimewa, Sangat Baik, Baik).
     */
    public static function predikatNilaiTa(mixed $nilaiTa): ?string
    {
        return self::infoNilaiTa($nilaiTa)['kategori'] ?? null;
    }

    /**
     * Label ringkas Nilai Tugas Akhir beserta rasio resmi untuk tampilan UI (tetap aman untuk nilai lama).
     */
    public static function labelNilaiTa(mixed $nilaiTa): string
    {
        if ($nilaiTa === null || ! is_scalar($nilaiTa)) {
            return '-';
        }

        $teks = trim((string) $nilaiTa);
        if ($teks === '') {
            return '-';
        }

        $info = self::infoNilaiTa($teks);
        if ($info !== null) {
            return "{$info['huruf']} ({$info['rentang']} | {$info['bobot_teks']} — {$info['kategori']})";
        }

        return $teks;
    }

    /**
     * Konversi nilai Tugas Akhir (huruf mutu resmi atau angka lama skala 4.00) menjadi bobot angka skala 4.00.
     */
    public static function konversiNilaiTaAngka(mixed $nilaiTa): ?float
    {
        if ($nilaiTa === null || ! is_scalar($nilaiTa)) {
            return null;
        }

        $teks = strtoupper(trim(str_replace(',', '.', (string) $nilaiTa)));
        if ($teks === '') {
            return null;
        }

        if (isset(self::TABEL_NILAI_TA[$teks])) {
            return self::TABEL_NILAI_TA[$teks]['bobot'];
        }

        if (is_numeric($teks)) {
            $angka = (float) $teks;

            return ($angka >= 0.0 && $angka <= 4.0) ? $angka : null;
        }

        return null;
    }

    /**
     * Ambil IPK Kumulatif langsung dari IPK Riil transkrip.
     * IPK Riil dan SKS Riil pada transkrip sudah termasuk nilai Tugas Akhir sehingga tidak dikurangi/ditambah bobot 6 SKS lagi.
     */
    public static function hitungEstimasiIpkKumulatif(
        ?float $ipkRiil,
        mixed $nilaiTa = null,
        ?int $totalSks = null,
        int $sksTa = self::SKS_TUGAS_AKHIR
    ): ?float {
        if ($ipkRiil === null) {
            return null;
        }

        return round(max(2.0, min(4.0, $ipkRiil)), 2);
    }

    /**
     * Ambil estimasi IPK Kumulatif untuk pendaftaran yudisium ini (langsung mengikuti IPK Riil transkrip).
     */
    public function estimasiIpkKumulatif(?int $totalSksLulus = null): ?float
    {
        if ($this->ipk_riil === null) {
            return null;
        }

        return self::hitungEstimasiIpkKumulatif(
            (float) $this->ipk_riil,
            $this->nilai_ta,
            $totalSksLulus
        );
    }
}
