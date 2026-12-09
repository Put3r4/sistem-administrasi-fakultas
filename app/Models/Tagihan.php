<?php

namespace App\Models;

use App\Enums\KategoriTagihan;
use App\Enums\StatusTagihan;
use Database\Factories\TagihanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Tagihan extends Model
{
    /** @use HasFactory<TagihanFactory> */
    use HasFactory;

    protected $table = 'tagihan';

    protected $fillable = [
        'uuid',
        'kategori',
        'judul',
        'periode_akademik_id',
        'keterangan',
        'batas_bayar',
        'status',
        'dibuat_oleh',
        'ditutup_oleh',
        'ditutup_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kategori' => KategoriTagihan::class,
            'status' => StatusTagihan::class,
            'batas_bayar' => 'date',
            'ditutup_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Tagihan $tagihan): void {
            if (empty($tagihan->uuid)) {
                $tagihan->uuid = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeAkademik::class, 'periode_akademik_id');
    }

    public function tagihanProdi(): HasMany
    {
        return $this->hasMany(TagihanProdi::class, 'tagihan_id');
    }

    public function tagihanMahasiswa(): HasMany
    {
        return $this->hasMany(TagihanMahasiswa::class, 'tagihan_id');
    }

    public function penerima(): HasMany
    {
        return $this->tagihanMahasiswa();
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function ditutupOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditutup_oleh');
    }
}
