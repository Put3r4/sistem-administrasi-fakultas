<?php

namespace App\Models;

use App\Enums\JenisBerkas;
use App\Enums\KodeSurat;
use App\Enums\StatusDokumen;
use Database\Factories\DokumenFactory;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Dokumen extends Model
{
    /** @use HasFactory<DokumenFactory> */
    use HasFactory;

    protected $table = 'dokumen';

    protected $fillable = [
        'uuid',
        'pengajuan_id',
        'jenis_dokumen',
        'nomor_surat',
        'kode_surat',
        'nomor_urut',
        'tahun',
        'token_qr',
        'hash_sha256',
        'path_berkas',
        'ukuran_bita',
        'mime_type',
        'penandatangan_snapshot',
        'tembusan',
        'status',
        'diterbitkan_oleh',
        'diterbitkan_pada',
        'dibatalkan_oleh',
        'dibatalkan_pada',
        'alasan_pembatalan',
        'menggantikan_dokumen_id',
        'dokumen_pengganti_id',
        'versi_skema_qr',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusDokumen::class,
            'kode_surat' => KodeSurat::class,
            'penandatangan_snapshot' => 'array',
            'tembusan' => 'array',
            'diterbitkan_pada' => 'datetime',
            'dibatalkan_pada' => 'datetime',
            'nomor_urut' => 'integer',
            'tahun' => 'integer',
            'ukuran_bita' => 'integer',
            'versi_skema_qr' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Dokumen $dokumen) {
            if (empty($dokumen->uuid)) {
                $dokumen->uuid = (string) Str::uuid();
            }
            if (empty($dokumen->token_qr)) {
                $dokumen->token_qr = Str::random(32);
            }
        });

        static::deleting(function () {
            throw new DomainException('Dokumen terbit bersifat permanen dan tidak boleh dihapus fisik.');
        });
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    public function peminjamanRuangan(): HasOne
    {
        return $this->hasOne(PeminjamanRuangan::class, 'dokumen_id');
    }

    public function peminjamanInventaris(): HasOne
    {
        return $this->hasOne(PeminjamanInventaris::class, 'dokumen_id');
    }

    public function peminjamanGedungPengantar(): HasOne
    {
        return $this->hasOne(PeminjamanGedung::class, 'dokumen_pengantar_id');
    }

    public function peminjamanGedungIzin(): HasOne
    {
        return $this->hasOne(PeminjamanGedung::class, 'dokumen_izin_id');
    }

    public function diterbitkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterbitkan_oleh');
    }

    public function dibatalkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    public function menggantikan(): BelongsTo
    {
        return $this->belongsTo(Dokumen::class, 'menggantikan_dokumen_id');
    }

    public function dokumenPengganti(): BelongsTo
    {
        return $this->belongsTo(Dokumen::class, 'dokumen_pengganti_id');
    }

    public function getNomorDokumenAttribute(): string
    {
        return $this->nomor_surat;
    }

    public function getTokenVerifikasiAttribute(): string
    {
        return $this->token_qr;
    }

    public function getTanggalTerbitAttribute(): ?Carbon
    {
        return $this->diterbitkan_pada;
    }

    public function getBerkasIdAttribute(): ?int
    {
        return $this->berkas?->id;
    }

    public function berkas(): HasOne
    {
        return $this->hasOne(Berkas::class, 'pengajuan_id', 'pengajuan_id')
            ->where('jenis', JenisBerkas::DokumenTerbit->value)
            ->latestOfMany();
    }

    /**
     * Cek apakah dokumen masih sah dan berlaku.
     */
    public function isSah(): bool
    {
        return $this->status === StatusDokumen::Sah;
    }

    /**
     * Cek apakah dokumen telah dibatalkan.
     */
    public function isDibatalkan(): bool
    {
        return $this->status === StatusDokumen::Dibatalkan;
    }
}
