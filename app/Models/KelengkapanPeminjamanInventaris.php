<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KelengkapanPeminjamanInventaris extends Model
{
    public const KONDISI_KEMBALI = 'kembali';

    public const KONDISI_RUSAK = 'rusak';

    public const KONDISI_HILANG = 'hilang';

    protected $table = 'kelengkapan_peminjaman_inventaris';

    protected $fillable = [
        'detail_peminjaman_id',
        'nama',
        'kode',
        'jumlah',
        'urutan',
        'kondisi_kembali',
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

    /**
     * @return array<int, string>
     */
    public static function daftarKondisi(): array
    {
        return [self::KONDISI_KEMBALI, self::KONDISI_RUSAK, self::KONDISI_HILANG];
    }

    public function detail(): BelongsTo
    {
        return $this->belongsTo(DetailPeminjamanInventaris::class, 'detail_peminjaman_id');
    }
}
