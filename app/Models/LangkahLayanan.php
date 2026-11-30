<?php

namespace App\Models;

use App\Enums\TipeLangkah;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LangkahLayanan extends Model
{
    use HasFactory;

    protected $table = 'langkah_layanan';

    protected $fillable = [
        'layanan_id',
        'nama_langkah',
        'tipe_langkah',
        'peran_pelaku',
        'urutan',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipe_langkah' => TipeLangkah::class,
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'layanan_id');
    }
}
