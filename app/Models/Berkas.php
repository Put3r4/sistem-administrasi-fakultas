<?php

namespace App\Models;

use App\Enums\JenisBerkas;
use Database\Factories\BerkasFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Berkas extends Model
{
    /** @use HasFactory<BerkasFactory> */
    use HasFactory;

    protected $table = 'berkas';

    protected $fillable = [
        'pengajuan_id',
        'persyaratan_id',
        'jenis',
        'versi',
        'aktif',
        'path_privat',
        'nama_asli',
        'mime',
        'ukuran',
        'hash_sha256',
        'sensitif',
        'metadata',
        'dihapus_retensi_pada',
        'diunggah_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisBerkas::class,
            'versi' => 'integer',
            'aktif' => 'boolean',
            'sensitif' => 'boolean',
            'ukuran' => 'integer',
            'metadata' => 'array',
            'dihapus_retensi_pada' => 'datetime',
        ];
    }

    /**
     * Pengguna yang mengunggah berkas.
     */
    public function diunggahOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }

    /**
     * Pengajuan layanan tempat berkas ini dilampirkan.
     */
    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    /**
     * Definisi persyaratan layanan slot berkas ini.
     */
    public function persyaratan(): BelongsTo
    {
        return $this->belongsTo(PersyaratanLayanan::class, 'persyaratan_id');
    }

    /**
     * Relasi ke penautan profil berkas.
     */
    public function berkasProfil(): HasMany
    {
        return $this->hasMany(BerkasProfil::class, 'berkas_id');
    }

    /**
     * Periksa apakah berkas fisik sudah dibersihkan otomatis oleh retensi kedaluwarsa.
     */
    public function sudahDihapusRetensi(): bool
    {
        return $this->dihapus_retensi_pada !== null;
    }

    /**
     * Format ukuran berkas dari byte menjadi teks ringkas (KB/MB).
     */
    public function ukuranTerformat(): string
    {
        $bytes = max(0, (int) $this->ukuran);

        if ($bytes < 1024 * 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return number_format($bytes / 1024 / 1024, 2).' MB';
    }
}
