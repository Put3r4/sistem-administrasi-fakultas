<?php

namespace App\Models;

use App\Enums\JenisRelasi;
use App\Enums\StatusRelasi;
use Database\Factories\RelasiAkademikFactory;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RelasiAkademik extends Model
{
    /** @use HasFactory<RelasiAkademikFactory> */
    use HasFactory;

    protected $table = 'relasi_akademik';

    protected $fillable = [
        'mahasiswa_id',
        'dosen_id',
        'jenis',
        'status',
        'diajukan_oleh',
        'dikonfirmasi_pada',
        'alasan_penolakan',
        'mulai',
        'berakhir',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisRelasi::class,
            'status' => StatusRelasi::class,
            'dikonfirmasi_pada' => 'datetime',
            'mulai' => 'date',
            'berakhir' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (RelasiAkademik $relasi) {
            // Aturan aplikasi: per mahasiswa hanya satu relasi aktif (status dikonfirmasi tanpa berakhir / belum kedaluwarsa) untuk setiap jenis.
            if ($relasi->apakahAktif()) {
                $jenisValue = $relasi->jenis instanceof JenisRelasi ? $relasi->jenis->value : (string) $relasi->jenis;
                $statusDikonfirmasi = StatusRelasi::Dikonfirmasi->value;

                $adaRelasiLain = static::where('mahasiswa_id', $relasi->mahasiswa_id)
                    ->where('jenis', $jenisValue)
                    ->where('status', $statusDikonfirmasi)
                    ->where(function (Builder $query) {
                        $query->whereNull('berakhir')
                            ->orWhere('berakhir', '>=', now()->toDateString());
                    })
                    ->when($relasi->exists, fn (Builder $q) => $q->where('id', '!=', $relasi->id))
                    ->exists();

                if ($adaRelasiLain) {
                    throw new DomainException("Mahasiswa hanya boleh memiliki satu relasi aktif untuk jenis {$jenisValue}.");
                }
            }
        });
    }

    /**
     * Scope untuk relasi yang aktif (berstatus dikonfirmasi dan belum berakhir).
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', StatusRelasi::Dikonfirmasi->value)
            ->where(function (Builder $q) {
                $q->whereNull('berakhir')
                    ->orWhere('berakhir', '>=', now()->toDateString());
            });
    }

    /**
     * Periksa apakah relasi berstatus aktif.
     */
    public function apakahAktif(): bool
    {
        $statusValue = $this->status instanceof StatusRelasi ? $this->status->value : (string) $this->status;

        if ($statusValue !== StatusRelasi::Dikonfirmasi->value) {
            return false;
        }

        if ($this->berakhir === null) {
            return true;
        }

        return $this->berakhir->isFuture() || $this->berakhir->isToday();
    }

    /**
     * Relasi ke mahasiswa.
     */
    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    /**
     * Relasi ke dosen yang dituju.
     */
    public function dosen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }

    /**
     * Relasi ke pengguna yang mengajukan relasi.
     */
    public function diajukanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }
}
