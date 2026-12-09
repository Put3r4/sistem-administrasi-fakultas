<?php

namespace App\Models;

use Database\Factories\ItemTagihanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemTagihan extends Model
{
    /** @use HasFactory<ItemTagihanFactory> */
    use HasFactory;

    protected $table = 'item_tagihan';

    protected $fillable = [
        'tagihan_prodi_id',
        'nama_item',
        'nominal',
        'urutan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'urutan' => 'integer',
        ];
    }

    public function tagihanProdi(): BelongsTo
    {
        return $this->belongsTo(TagihanProdi::class, 'tagihan_prodi_id');
    }
}
