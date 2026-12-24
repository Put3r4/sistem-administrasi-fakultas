<?php

namespace App\Models;

use Database\Factories\ProdiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Prodi extends Model
{
    /** @use HasFactory<ProdiFactory> */
    use HasFactory;

    protected $table = 'prodi';

    protected $fillable = [
        'kode',
        'nama',
    ];

    /**
     * Profil mahasiswa pada program studi ini.
     */
    public function mahasiswa(): HasMany
    {
        return $this->hasMany(ProfilMahasiswa::class, 'prodi_id');
    }

    /**
     * Profil dosen pada program studi ini.
     */
    public function dosen(): HasMany
    {
        return $this->hasMany(ProfilDosen::class, 'prodi_id');
    }

    /**
     * Riwayat dan jabatan dosen pada prodi ini.
     */
    public function jabatanDosen(): HasMany
    {
        return $this->hasMany(JabatanDosen::class, 'prodi_id');
    }

    /**
     * Ruangan laboratorium dalam cakupan wewenang prodi ini.
     */
    public function ruangans(): BelongsToMany
    {
        return $this->belongsToMany(Ruangan::class, 'ruangan_prodi')->withTimestamps();
    }

    /**
     * Rekening master penerimaan tagihan praktikum prodi ini.
     */
    public function rekeningTagihan(): HasOne
    {
        return $this->hasOne(RekeningTagihanProdi::class, 'prodi_id');
    }

    /**
     * Katalog master item tarif tagihan prodi ini.
     */
    public function masterItemTagihan(): HasMany
    {
        return $this->hasMany(MasterItemTagihan::class, 'prodi_id');
    }

    /**
     * Daftar konfigurasi tagihan per prodi.
     */
    public function tagihanProdi(): HasMany
    {
        return $this->hasMany(TagihanProdi::class, 'prodi_id');
    }

    /**
     * Konfigurasi fitur opsional per program studi.
     */
    public function fiturProdi(): HasMany
    {
        return $this->hasMany(FiturProdi::class, 'prodi_id');
    }

    /**
     * Periksa apakah fitur tertentu aktif pada program studi ini.
     */
    public function fiturAktif(string $kodeFitur): bool
    {
        if ($this->relationLoaded('fiturProdi')) {
            $entri = $this->fiturProdi->firstWhere('kode_fitur', $kodeFitur);

            return $entri === null ? true : (bool) $entri->aktif;
        }

        return FiturProdi::aktifUntukProdi($this->id, $kodeFitur);
    }
}
