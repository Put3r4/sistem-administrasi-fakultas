<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PenghitungNomorTiket extends Model
{
    use HasFactory;

    protected $table = 'penghitung_nomor_tiket';

    protected $fillable = [
        'tahun',
        'nomor_terakhir',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'nomor_terakhir' => 'integer',
        ];
    }
}
