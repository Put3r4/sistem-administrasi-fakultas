<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersetujuanDosenPaYudisium extends Model
{
    use HasFactory;

    protected $table = 'persetujuan_dosen_pa_yudisium';

    protected $guarded = ['id'];

    protected $casts = [
        'syarat_sks_lengkap' => 'boolean',
        'syarat_bebas_tunggakan' => 'boolean',
        'syarat_nilai_lengkap' => 'boolean',
        'syarat_naskah_skripsi' => 'boolean',
        'syarat_rekomendasi_kelulusan' => 'boolean',
        'ipk_riil' => 'decimal:2',
        'sks_riil' => 'integer',
        'syarat_tidak_ada_de' => 'boolean',
        'syarat_keuangan_lunas' => 'boolean',
        'kurikulum_universitas' => 'boolean',
        'kurikulum_fakultas' => 'boolean',
        'kurikulum_prodi' => 'boolean',
        'kurikulum_peminatan' => 'boolean',
        'kurikulum_pilihan' => 'boolean',
        'kurikulum_pkl_ppl_magang' => 'boolean',
        'disetujui_pada' => 'datetime',
    ];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }
}
