<?php

namespace App\Models;

use App\Enums\KategoriTagihan;
use Database\Factories\MasterItemTagihanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MasterItemTagihan extends Model
{
    /** @use HasFactory<MasterItemTagihanFactory> */
    use HasFactory;

    protected $table = 'master_item_tagihan';

    protected $fillable = [
        'prodi_id',
        'kategori',
        'nama_item',
        'nominal_default',
        'urutan',
        'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kategori' => KategoriTagihan::class,
            'nominal_default' => 'integer',
            'urutan' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }
}
