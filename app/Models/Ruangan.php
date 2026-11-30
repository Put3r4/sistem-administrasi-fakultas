<?php

namespace App\Models;

use App\Enums\JenisRuangan;
use Database\Factories\RuanganFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ruangan extends Model
{
    /** @use HasFactory<RuanganFactory> */
    use HasFactory;

    protected $table = 'ruangan';

    protected $fillable = [
        'nama',
        'jenis',
        'keterangan',
        'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisRuangan::class,
            'aktif' => 'boolean',
        ];
    }

    /**
     * Inventaris yang ditempatkan pada ruangan ini (kompatibilitas lama).
     */
    public function inventaris(): HasMany
    {
        return $this->hasMany(Inventaris::class, 'ruangan_id');
    }

    /**
     * Fasilitas / inventaris tetap di dalam ruangan yang ikut terpinjam saat ruangan dipinjam.
     */
    public function fasilitas(): HasMany
    {
        return $this->hasMany(FasilitasRuangan::class, 'ruangan_id');
    }

    /**
     * Program studi yang berwenang menaungi ruangan laboratorium ini (cakupan Kepala Lab).
     */
    public function prodis(): BelongsToMany
    {
        return $this->belongsToMany(Prodi::class, 'ruangan_prodi')->withTimestamps();
    }
}
