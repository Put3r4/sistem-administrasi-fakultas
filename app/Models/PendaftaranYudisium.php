<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PendaftaranYudisium extends Model
{
    use HasFactory;

    protected $table = 'pendaftaran_yudisium';

    protected $guarded = ['id'];

    protected $casts = [
        'ipk_kumulatif' => 'decimal:2',
        'total_sks_lulus' => 'integer',
        'tanggal_lulus' => 'date',
        'syarat_sks_lengkap' => 'boolean',
        'syarat_bebas_tunggakan' => 'boolean',
        'syarat_nilai_lengkap' => 'boolean',
        'syarat_naskah_skripsi' => 'boolean',
        'syarat_rekomendasi_kelulusan' => 'boolean',
        'diverifikasi_pa_pada' => 'datetime',
    ];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    public function dosenPa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_pa_id');
    }
}
