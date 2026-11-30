<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalLayanan extends Model
{
    use HasFactory;

    protected $table = 'jadwal_layanan';

    protected $fillable = [
        'periode_id',
        'layanan_id',
        'tanggal_buka',
        'tanggal_tutup',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_buka' => 'datetime',
            'tanggal_tutup' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeAkademik::class, 'periode_id');
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'layanan_id');
    }

    /**
     * Cek apakah saat ini jadwal sedang terbuka untuk permohonan.
     */
    public function isTerbuka(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $sekarang = now();

        return $sekarang->between($this->tanggal_buka, $this->tanggal_tutup);
    }
}
