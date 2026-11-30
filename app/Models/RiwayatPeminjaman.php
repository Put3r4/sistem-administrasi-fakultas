<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPeminjaman extends Model
{
    use HasFactory;

    protected $table = 'riwayat_peminjaman';

    public const UPDATED_AT = null;

    protected $fillable = [
        'jenis',
        'peminjaman_id',
        'dari',
        'ke',
        'pelaku_id',
        'catatan',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'peminjaman_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new DomainException('Riwayat peminjaman bersifat append-only dan tidak boleh diubah.');
        });

        static::deleting(function () {
            throw new DomainException('Riwayat peminjaman bersifat permanen dan tidak boleh dihapus.');
        });
    }

    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelaku_id');
    }

    /**
     * Catat log riwayat perubahan status peminjaman secara append-only.
     */
    public static function catat(
        string $jenis,
        int $peminjamanId,
        ?string $dari,
        string $ke,
        ?User $pelaku = null,
        ?string $catatan = null
    ): self {
        return static::create([
            'jenis' => $jenis,
            'peminjaman_id' => $peminjamanId,
            'dari' => $dari,
            'ke' => $ke,
            'pelaku_id' => $pelaku?->id,
            'catatan' => $catatan,
            'created_at' => now(),
        ]);
    }
}
