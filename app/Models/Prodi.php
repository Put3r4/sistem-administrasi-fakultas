<?php

namespace App\Models;

use Database\Factories\ProdiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
