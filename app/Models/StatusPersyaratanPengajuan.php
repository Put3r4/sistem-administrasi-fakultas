<?php

namespace App\Models;

use App\Enums\StatusPersyaratan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatusPersyaratanPengajuan extends Model
{
    use HasFactory;

    protected $table = 'status_persyaratan_pengajuan';

    protected $fillable = [
        'pengajuan_id',
        'persyaratan_id',
        'status',
        'catatan_revisi',
        'diverifikasi_oleh',
        'diverifikasi_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusPersyaratan::class,
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    public function persyaratan(): BelongsTo
    {
        return $this->belongsTo(PersyaratanLayanan::class, 'persyaratan_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }
}
