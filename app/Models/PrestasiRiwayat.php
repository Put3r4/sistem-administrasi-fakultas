<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrestasiRiwayat extends Model
{
    use HasFactory;

    protected $table = 'prestasi_riwayat';

    protected $fillable = [
        'prestasi_id',
        'aksi',
        'catatan',
        'aktor_id',
        'waktu',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
        ];
    }

    /**
     * Prestasi yang bersangkutan.
     */
    public function prestasi(): BelongsTo
    {
        return $this->belongsTo(PrestasiMahasiswa::class, 'prestasi_id');
    }

    /**
     * Pengguna aktor pencatat riwayat (mahasiswa / admin).
     */
    public function aktor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aktor_id');
    }
}
