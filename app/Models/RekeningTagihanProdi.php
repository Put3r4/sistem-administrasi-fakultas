<?php

namespace App\Models;

use Database\Factories\RekeningTagihanProdiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekeningTagihanProdi extends Model
{
    /** @use HasFactory<RekeningTagihanProdiFactory> */
    use HasFactory;

    protected $table = 'rekening_tagihan_prodi';

    protected $fillable = [
        'prodi_id',
        'nama_bank',
        'nomor_rekening',
        'atas_nama_rekening',
        'catatan_pembayaran',
        'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }
}
