<?php

namespace App\Models;

use Database\Factories\RiwayatTagihanMahasiswaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatTagihanMahasiswa extends Model
{
    /** @use HasFactory<RiwayatTagihanMahasiswaFactory> */
    use HasFactory;

    protected $table = 'riwayat_tagihan_mahasiswa';

    public $timestamps = false;

    protected $fillable = [
        'tagihan_mahasiswa_id',
        'status_dari',
        'status_ke',
        'catatan',
        'dilakukan_oleh',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function tagihanMahasiswa(): BelongsTo
    {
        return $this->belongsTo(TagihanMahasiswa::class, 'tagihan_mahasiswa_id');
    }

    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dilakukan_oleh');
    }
}
