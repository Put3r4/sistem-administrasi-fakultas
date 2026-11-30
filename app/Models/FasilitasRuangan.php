<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FasilitasRuangan extends Model
{
    protected $table = 'fasilitas_ruangan';

    protected $fillable = [
        'ruangan_id',
        'nama',
        'jumlah',
        'kondisi',
        'keterangan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
        ];
    }

    /**
     * Ruangan tempat fasilitas/aset ini berada secara tetap.
     */
    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }
}
