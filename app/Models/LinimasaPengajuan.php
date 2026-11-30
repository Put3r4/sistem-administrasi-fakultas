<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LinimasaPengajuan extends Model
{
    use HasFactory;

    protected $table = 'linimasa_pengajuan';

    public $timestamps = false;

    protected $fillable = [
        'pengajuan_id',
        'status_dari',
        'status_ke',
        'pelaku_id',
        'peran_pelaku',
        'aksi',
        'catatan',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelaku_id');
    }
}
