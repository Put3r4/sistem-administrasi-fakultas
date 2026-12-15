<?php

namespace App\Models;

use App\Enums\TahapYudisium;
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
        'tahap' => TahapYudisium::class,
        'ttd_pa_waktu' => 'datetime',
        'ttd_kaprodi_waktu' => 'datetime',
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

    public function kaprodi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kaprodi_id');
    }

    public function pengajuanTurnitin(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_turnitin_id');
    }

    public function dokumenPersetujuan(): BelongsTo
    {
        return $this->belongsTo(Dokumen::class, 'dokumen_persetujuan_id');
    }
}
