<?php

namespace App\Models;

use Database\Factories\ProfilMahasiswaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class ProfilMahasiswa extends Model
{
    /** @use HasFactory<ProfilMahasiswaFactory> */
    use HasFactory;

    /**
     * Jumlah angkatan aktif yang ditawarkan pada formulir registrasi (7 tahun masa studi maksimal S1 + 1 tahun toleransi cuti).
     */
    public const JUMLAH_TAHUN_ANGKATAN = 8;

    protected $table = 'profil_mahasiswa';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'nim',
        'prodi_id',
        'angkatan',
        'tempat_lahir',
        'tanggal_lahir',
        'alamat',
        'no_wa',
        'dosen_pa_sementara_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
        ];
    }

    /**
     * Relasi ke akun user pemilik profil.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke program studi mahasiswa.
     */
    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    /**
     * Accessor no_hp (alias untuk no_wa).
     */
    public function getNoHpAttribute(): ?string
    {
        return $this->no_wa;
    }

    /**
     * Hitung semester berjalan mahasiswa berdasarkan angkatan dan periode sekarang.
     */
    public function getSemesterBerjalanAttribute(): int
    {
        $angkatan = (int) $this->angkatan;
        if (! $angkatan) {
            return 1;
        }

        $tahunSekarang = now()->year;
        $bulanSekarang = now()->month;

        // Semester ganjil: Sept-Jan, genap: Feb-Agustus
        $selisihTahun = max(0, $tahunSekarang - $angkatan);
        $semester = ($selisihTahun * 2) + ($bulanSekarang >= 9 || $bulanSekarang <= 1 ? 1 : 2);

        return max(1, min(14, $semester));
    }

    /**
     * Relasi ke dosen PA sementara yang dipilih saat registrasi.
     */
    public function dosenPaSementara(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_pa_sementara_id');
    }

    /**
     * Tahun angkatan dari dua digit awal NIM. Contoh: 241001049 menjadi 2024.
     */
    public static function angkatanDariNim(?string $nim): ?string
    {
        if ($nim === null || ! preg_match('/^(\d{2})/', $nim, $cocok)) {
            return null;
        }

        return (string) (2000 + (int) $cocok[1]);
    }

    /**
     * Hasilkan daftar tahun angkatan masuk secara dinamis (terbaru ke terlama).
     * Menggabungkan tahun mulai periode akademik aktif dengan waktu real-time
     * agar selalu bertambah dan bergeser otomatis dalam jangka panjang.
     *
     * @return list<int>
     */
    public static function daftarAngkatanTersedia(?int $jumlahTahun = null): array
    {
        $jumlah = max(1, $jumlahTahun ?? self::JUMLAH_TAHUN_ANGKATAN);
        $tahunSekarang = now()->year;
        $tahunPeriodeAktif = null;

        try {
            if (Schema::hasTable('periode_akademik')) {
                $tahunPeriodeAktif = PeriodeAkademik::aktif()?->tahun_mulai;
            }
        } catch (\Throwable) {
            $tahunPeriodeAktif = null;
        }

        $tahunTertinggi = max($tahunSekarang, (int) ($tahunPeriodeAktif ?? 0));
        $tahunTerendah = $tahunTertinggi - ($jumlah - 1);

        return range($tahunTertinggi, $tahunTerendah);
    }
}
