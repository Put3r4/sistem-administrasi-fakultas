<?php

namespace App\Models;

use App\Enums\KategoriNomorSurat;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PenghitungNomorSurat extends Model
{
    use HasFactory;

    protected $table = 'penghitung_nomor_surat';

    protected $fillable = [
        'kode_surat',
        'kategori_nomor',
        'tahun',
        'nomor_terakhir',
        'nomor_awal',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kategori_nomor' => KategoriNomorSurat::class,
            'tahun' => 'integer',
            'nomor_terakhir' => 'integer',
            'nomor_awal' => 'integer',
        ];
    }
}
