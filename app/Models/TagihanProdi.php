<?php

namespace App\Models;

use Database\Factories\TagihanProdiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TagihanProdi extends Model
{
    /** @use HasFactory<TagihanProdiFactory> */
    use HasFactory;

    protected $table = 'tagihan_prodi';

    protected $fillable = [
        'tagihan_id',
        'prodi_id',
        'nama_bank',
        'nomor_rekening',
        'atas_nama_rekening',
        'catatan_pembayaran',
    ];

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class, 'tagihan_id');
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ItemTagihan::class, 'tagihan_prodi_id')->orderBy('urutan')->orderBy('id');
    }

    public function tagihanMahasiswa(): HasMany
    {
        return $this->hasMany(TagihanMahasiswa::class, 'tagihan_prodi_id');
    }

    /**
     * Hitung total nominal seluruh item pada konfigurasi prodi ini.
     */
    public function totalNominal(): int
    {
        return (int) $this->items->sum('nominal');
    }
}
