<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPeminjamanRuangan extends Model
{
    protected $table = 'detail_peminjaman_ruangan';

    protected $fillable = [
        'peminjaman_ruangan_id',
        'ruangan_id',
    ];

    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(PeminjamanRuangan::class, 'peminjaman_ruangan_id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }
}
