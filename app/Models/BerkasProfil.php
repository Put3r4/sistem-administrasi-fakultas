<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BerkasProfil extends Model
{
    use HasFactory;

    protected $table = 'berkas_profil';

    protected $fillable = [
        'user_id',
        'jenis',
        'periode_id',
        'berkas_id',
    ];

    /**
     * Pengguna pemilik berkas profil.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Berkas fisik yang ditautkan.
     */
    public function berkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'berkas_id');
    }

    /**
     * Periode akademik berkas profil ditautkan.
     */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeAkademik::class, 'periode_id');
    }
}
