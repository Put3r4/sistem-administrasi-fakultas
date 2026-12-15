<?php

namespace App\Models;

use App\Enums\StatusPermohonanPerubahanData;
use Database\Factories\PermohonanPerubahanDataFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PermohonanPerubahanData extends Model
{
    /** @use HasFactory<PermohonanPerubahanDataFactory> */
    use HasFactory;

    protected $table = 'permohonan_perubahan_data';

    protected $fillable = [
        'user_id',
        'status',
        'alasan',
        'berkas_bukti_id',
        'diputuskan_oleh',
        'diputuskan_pada',
        'catatan_keputusan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusPermohonanPerubahanData::class,
            'diputuskan_pada' => 'datetime',
        ];
    }

    /**
     * Pemohon perubahan data.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Pejabat yang memutuskan permohonan.
     */
    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    /**
     * Berkas bukti pendukung permohonan.
     */
    public function bukti(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'berkas_bukti_id');
    }

    /**
     * Daftar kolom identitas yang diminta untuk diubah.
     */
    public function items(): HasMany
    {
        return $this->hasMany(ItemPermohonanPerubahanData::class, 'permohonan_id');
    }

    /**
     * Permohonan yang masih menunggu keputusan.
     */
    public function scopeMenunggu(Builder $query): Builder
    {
        return $query->where('status', StatusPermohonanPerubahanData::Menunggu->value);
    }

    /**
     * Apakah permohonan masih menunggu keputusan.
     */
    public function masihMenunggu(): bool
    {
        return $this->status === StatusPermohonanPerubahanData::Menunggu;
    }
}
