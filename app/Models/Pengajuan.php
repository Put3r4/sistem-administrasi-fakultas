<?php

namespace App\Models;

use App\Enums\StatusPengajuan;
use Database\Factories\PengajuanFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Pengajuan extends Model
{
    /** @use HasFactory<PengajuanFactory> */
    use HasFactory, HasUuids;

    protected $table = 'pengajuan';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'nomor_tiket',
        'user_id',
        'layanan_id',
        'periode_id',
        'pengajuan_sebelumnya_id',
        'status',
        'langkah_saat_ini',
        'snapshot_data',
        'diproses_oleh',
        'diproses_pada',
        'disetujui_oleh',
        'disetujui_pada',
        'ditolak_oleh',
        'ditolak_pada',
        'alasan_penolakan',
        'permohonan_batal',
        'alasan_permohonan_batal',
        'diunduh_pertama_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusPengajuan::class,
            'snapshot_data' => 'array',
            'diproses_pada' => 'datetime',
            'disetujui_pada' => 'datetime',
            'ditolak_pada' => 'datetime',
            'diunduh_pertama_pada' => 'datetime',
            'permohonan_batal' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Pengajuan $pengajuan) {
            if (empty($pengajuan->id)) {
                $pengajuan->id = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'layanan_id');
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeAkademik::class, 'periode_id');
    }

    public function pengajuanSebelumnya(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_sebelumnya_id');
    }

    public function pengajuanBerikutnya(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'pengajuan_sebelumnya_id');
    }

    public function pengajuanTurunan(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'pengajuan_sebelumnya_id');
    }

    public function diprosesOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public function disetujuiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function ditolakOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditolak_oleh');
    }

    public function anggotaKelompok(): HasMany
    {
        return $this->hasMany(AnggotaKelompok::class, 'pengajuan_id')->orderBy('urutan');
    }

    public function statusPersyaratan(): HasMany
    {
        return $this->hasMany(StatusPersyaratanPengajuan::class, 'pengajuan_id');
    }

    public function berkas(): HasMany
    {
        return $this->hasMany(Berkas::class, 'pengajuan_id');
    }

    public function peminjamanGedung(): HasOne
    {
        return $this->hasOne(PeminjamanGedung::class, 'pengajuan_id');
    }

    public function yudisium(): HasOne
    {
        return $this->hasOne(PendaftaranYudisium::class, 'pengajuan_id');
    }

    public function persetujuanDosenPaYudisium(): HasOne
    {
        return $this->hasOne(PersetujuanDosenPaYudisium::class, 'pengajuan_id');
    }

    public function persetujuanDosenPa(): HasOne
    {
        return $this->hasOne(PersetujuanDosenPaYudisium::class, 'pengajuan_id');
    }

    public function berkasAktif(): HasMany
    {
        return $this->hasMany(Berkas::class, 'pengajuan_id')->where('aktif', true);
    }

    public function linimasa(): HasMany
    {
        return $this->hasMany(LinimasaPengajuan::class, 'pengajuan_id')->orderBy('created_at');
    }

    public function catatanInternal(): HasMany
    {
        return $this->hasMany(CatatanInternal::class, 'pengajuan_id')->orderBy('created_at', 'desc');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(Dokumen::class, 'pengajuan_id')->orderBy('created_at', 'desc');
    }

    public function dokumenSah(): HasOne
    {
        return $this->hasOne(Dokumen::class, 'pengajuan_id')->where('status', 'Sah');
    }
}
