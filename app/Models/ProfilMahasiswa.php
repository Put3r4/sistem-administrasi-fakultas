<?php

namespace App\Models;

use Database\Factories\ProfilMahasiswaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilMahasiswa extends Model
{
    /** @use HasFactory<ProfilMahasiswaFactory> */
    use HasFactory;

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
}
