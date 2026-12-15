<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetailPeminjamanInventaris extends Model
{
    use HasFactory;

    protected $table = 'detail_peminjaman_inventaris';

    protected $fillable = [
        'peminjaman_id',
        'inventaris_id',
        'jumlah_pinjam',
        'jumlah_kembali_layak',
        'jumlah_rusak',
        'jumlah_hilang',
        'kondisi_awal',
        'kondisi_akhir',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_pinjam' => 'integer',
            'jumlah_kembali_layak' => 'integer',
            'jumlah_rusak' => 'integer',
            'jumlah_hilang' => 'integer',
        ];
    }

    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(PeminjamanInventaris::class, 'peminjaman_id');
    }

    public function inventaris(): BelongsTo
    {
        return $this->belongsTo(Inventaris::class, 'inventaris_id');
    }

    /**
     * Snapshot kelengkapan yang ikut dipinjam bersama barang ini.
     */
    public function kelengkapan(): HasMany
    {
        return $this->hasMany(KelengkapanPeminjamanInventaris::class, 'detail_peminjaman_id')->orderBy('urutan')->orderBy('id');
    }
}
