<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnggotaKelompok extends Model
{
    use HasFactory;

    protected $table = 'anggota_kelompok';

    protected $fillable = [
        'pengajuan_id',
        'user_id',
        'nama',
        'nim',
        'prodi_id',
        'kontak',
        'urutan',
        'is_ketua',
        'peran',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'is_ketua' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (AnggotaKelompok $anggota) {
            if (! empty($anggota->nim)) {
                if (! ctype_digit((string) $anggota->nim) || strlen((string) $anggota->nim) > 20) {
                    throw new \DomainException('NIM anggota harus berupa deretan angka dengan panjang maksimal 20 digit.');
                }
            }

            // Larangan anggota ganda (NIM sama) dalam pengajuan yang sama
            if ($anggota->pengajuan_id && ! empty($anggota->nim)) {
                $duplikat = static::where('pengajuan_id', $anggota->pengajuan_id)
                    ->where('nim', $anggota->nim)
                    ->when($anggota->id, fn ($q) => $q->where('id', '!=', $anggota->id))
                    ->exists();

                if ($duplikat) {
                    throw new \DomainException("NIM {$anggota->nim} sudah terdaftar dalam anggota kelompok pengajuan ini.");
                }
            }
        });
    }

    /**
     * Validasi daftar anggota kelompok berdasarkan konfigurasi layanan.
     *
     * @param  array<int, array<string, mixed>>  $daftarAnggota
     *
     * @throws \DomainException
     */
    public static function validasiBatasDanKeunikan(Layanan $layanan, array $daftarAnggota): void
    {
        $jumlah = count($daftarAnggota);

        $min = $layanan->bisa_kelompok && $layanan->min_anggota ? $layanan->min_anggota : 2;
        $max = $layanan->bisa_kelompok && $layanan->max_anggota ? $layanan->max_anggota : 5;

        if ($jumlah < $min || $jumlah > $max) {
            throw new \DomainException("Jumlah anggota kelompok harus antara {$min} sampai {$max} orang.");
        }

        $nims = [];
        foreach ($daftarAnggota as $idx => $anggota) {
            $nim = $anggota['nim'] ?? null;
            if (! $nim || ! ctype_digit((string) $nim) || strlen((string) $nim) > 20) {
                throw new \DomainException('NIM anggota pada baris '.($idx + 1).' harus berupa deretan angka maksimal 20 digit.');
            }

            if (in_array($nim, $nims, true)) {
                throw new \DomainException("Terdapat NIM ganda ({$nim}) dalam daftar anggota kelompok.");
            }

            $nims[] = $nim;
        }
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }
}
