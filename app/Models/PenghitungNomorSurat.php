<?php

namespace App\Models;

use App\Enums\KodeSurat;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PenghitungNomorSurat extends Model
{
    use HasFactory;

    protected $table = 'penghitung_nomor_surat';

    protected $fillable = [
        'kode_surat',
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
            'kode_surat' => KodeSurat::class,
            'tahun' => 'integer',
            'nomor_terakhir' => 'integer',
            'nomor_awal' => 'integer',
        ];
    }
}
