<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class FiturProdi extends Model
{
    public const FITUR_SEMINAR_MAGANG = 'seminar_magang';

    public const FITUR_PEMBAYARAN_PRAKTIKUM = 'pembayaran_praktikum';

    protected $table = 'fitur_prodi';

    protected $fillable = [
        'prodi_id',
        'kode_fitur',
        'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    /**
     * Daftar katalog fitur opsional per program studi.
     *
     * @return array<string, array{label: string, deskripsi: string}>
     */
    public static function daftarKatalog(): array
    {
        return [
            self::FITUR_SEMINAR_MAGANG => [
                'label' => 'Magang / Seminar Magang',
                'deskripsi' => 'Aktifkan layanan permohonan Magang / PKL / MBKM untuk mahasiswa program studi ini.',
            ],
            self::FITUR_PEMBAYARAN_PRAKTIKUM => [
                'label' => 'Pembayaran Praktikum',
                'deskripsi' => 'Aktifkan penerbitan tagihan kategori Praktikum untuk mahasiswa program studi ini.',
            ],
        ];
    }

    /**
     * Periksa apakah suatu fitur aktif pada program studi tertentu.
     * Bawaan bernilai true bila belum pernah dikonfigurasi (kompatibel dengan data lama).
     */
    public static function aktifUntukProdi(?int $prodiId, string $kodeFitur): bool
    {
        if ($prodiId === null || $prodiId <= 0 || ! Schema::hasTable('fitur_prodi')) {
            return true;
        }

        $entri = self::query()
            ->where('prodi_id', $prodiId)
            ->where('kode_fitur', $kodeFitur)
            ->first();

        return $entri === null ? true : (bool) $entri->aktif;
    }
}
