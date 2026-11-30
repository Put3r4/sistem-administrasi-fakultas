<?php

namespace App\Models;

use Database\Factories\ProfilPejabatFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilPejabat extends Model
{
    /** @use HasFactory<ProfilPejabatFactory> */
    use HasFactory;

    protected $table = 'profil_pejabat';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'nip_nidn',
        'jabatan_struktural',
        'no_wa',
    ];

    /**
     * Alias atribut agar kompatibel dengan penerbitan dan cetak surat dinas.
     */
    public function getNamaGelarAttribute(): ?string
    {
        return $this->user?->name;
    }

    public function getNidnAttribute(): ?string
    {
        return $this->nip_nidn;
    }

    public function getNipAttribute(): ?string
    {
        return $this->nip_nidn;
    }

    public function getJabatanAttribute(): ?string
    {
        return $this->jabatan_struktural;
    }

    /**
     * Relasi ke akun user pemilik profil.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
