<?php

namespace App\Models;

use Database\Factories\ProfilDosenFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilDosen extends Model
{
    /** @use HasFactory<ProfilDosenFactory> */
    use HasFactory;

    protected $table = 'profil_dosen';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'nidn',
        'prodi_id',
        'gelar',
        'no_wa',
        'is_pembimbing_akademik',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_pembimbing_akademik' => 'boolean',
        ];
    }

    /**
     * Alias kompatibilitas untuk nomor WhatsApp aktif dosen.
     */
    public function getNoHpAttribute(): ?string
    {
        return $this->no_wa;
    }

    /**
     * Relasi ke akun user pemilik profil.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke program studi homebase dosen.
     */
    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }
}
