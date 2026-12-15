<?php

namespace App\Models;

use App\Enums\StatusPersyaratan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenilaianPersyaratanPa extends Model
{
    use HasFactory;

    protected $table = 'penilaian_persyaratan_pa';

    protected $fillable = [
        'pengajuan_id',
        'persyaratan_id',
        'berkas_id',
        'status',
        'catatan',
        'dosen_id',
        'dinilai_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusPersyaratan::class,
            'dinilai_pada' => 'datetime',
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

    public function berkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'berkas_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }
}
