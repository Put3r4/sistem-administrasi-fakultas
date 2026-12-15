<?php

namespace App\Models;

use Database\Factories\KelengkapanInventarisFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KelengkapanInventaris extends Model
{
    /** @use HasFactory<KelengkapanInventarisFactory> */
    use HasFactory;

    protected $table = 'kelengkapan_inventaris';

    protected $fillable = [
        'inventaris_id',
        'nama',
        'kode',
        'jumlah',
        'urutan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'urutan' => 'integer',
        ];
    }

    public function inventaris(): BelongsTo
    {
        return $this->belongsTo(Inventaris::class, 'inventaris_id');
    }
}
