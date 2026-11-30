<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenghitungNomorPeminjaman extends Model
{
    protected $table = 'penghitung_nomor_peminjaman';

    protected $fillable = [
        'jenis',
        'tahun',
        'bulan',
        'nomor_terakhir',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'nomor_terakhir' => 'integer',
        ];
    }
}
