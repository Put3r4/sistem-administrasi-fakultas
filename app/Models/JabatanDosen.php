<?php

namespace App\Models;

use App\Enums\JenisJabatan;
use Database\Factories\JabatanDosenFactory;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JabatanDosen extends Model
{
    /** @use HasFactory<JabatanDosenFactory> */
    use HasFactory;

    protected $table = 'jabatan_dosen';

    protected $fillable = [
        'dosen_id',
        'jenis',
        'prodi_id',
        'nama_lab',
        'mulai',
        'berakhir',
        'diakhiri_pada',
        'diakhiri_oleh',
        'alasan_pengakhiran',
        'ditetapkan_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisJabatan::class,
            'mulai' => 'date',
            'berakhir' => 'date',
            'diakhiri_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (JabatanDosen $jabatan) {
            // Aturan aplikasi: untuk satu prodi hanya boleh ada satu jabatan aktif (berakhir kosong / belum kedaluwarsa) per jenis.
            if ($jabatan->apakahAktif()) {
                $jenisValue = $jabatan->jenis instanceof JenisJabatan ? $jabatan->jenis->value : (string) $jabatan->jenis;

                $adaJabatanLain = static::where('prodi_id', $jabatan->prodi_id)
                    ->where('jenis', $jenisValue)
                    ->where(function (Builder $query) {
                        $query->whereNull('berakhir')
                            ->orWhere('berakhir', '>=', now()->toDateString());
                    })
                    ->when($jabatan->exists, fn (Builder $q) => $q->where('id', '!=', $jabatan->id))
                    ->exists();

                if ($adaJabatanLain) {
                    throw new DomainException("Untuk program studi ini hanya boleh ada satu jabatan {$jenisValue} yang sedang aktif.");
                }

                // Aturan pimpinan prodi: Kaprodi dan Sekprodi tidak dapat dirangkap oleh 1 dosen yang sama (maksimal 1 posisi pimpinan prodi aktif per dosen).
                $jabatanPimpinanProdi = [
                    JenisJabatan::Kaprodi->value,
                    JenisJabatan::Sekprodi->value,
                ];

                if (in_array($jenisValue, $jabatanPimpinanProdi, true)) {
                    $rangkapPimpinan = static::where('dosen_id', $jabatan->dosen_id)
                        ->whereIn('jenis', $jabatanPimpinanProdi)
                        ->where(function (Builder $query) {
                            $query->whereNull('berakhir')
                                ->orWhere('berakhir', '>=', now()->toDateString());
                        })
                        ->when($jabatan->exists, fn (Builder $q) => $q->where('id', '!=', $jabatan->id))
                        ->first();

                    if ($rangkapPimpinan) {
                        $jenisBaruLabel = JenisJabatan::from($jenisValue)->label();
                        $jenisAktifEnum = $rangkapPimpinan->jenis instanceof JenisJabatan
                            ? $rangkapPimpinan->jenis
                            : JenisJabatan::from((string) $rangkapPimpinan->jenis);
                        $jenisAktifLabel = $jenisAktifEnum->label();

                        throw new DomainException("Satu dosen tidak dapat merangkap jabatan {$jenisBaruLabel} karena saat ini masih aktif menjabat sebagai {$jenisAktifLabel}.");
                    }
                }
            }
        });
    }

    /**
     * Scope untuk jabatan yang aktif saat ini.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('berakhir')
                ->orWhere('berakhir', '>=', now()->toDateString());
        });
    }

    /**
     * Periksa apakah record jabatan ini aktif.
     */
    public function apakahAktif(): bool
    {
        if ($this->berakhir === null) {
            return true;
        }

        return $this->berakhir->isFuture() || $this->berakhir->isToday();
    }

    /**
     * Relasi ke user dosen.
     */
    public function dosen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }

    /**
     * Relasi ke program studi.
     */
    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    /**
     * Relasi ke user yang menetapkan jabatan (Super Admin / Dekan).
     */
    public function ditetapkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditetapkan_oleh');
    }

    /**
     * Relasi ke user yang mengakhiri atau mengganti jabatan.
     */
    public function diakhiriOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diakhiri_oleh');
    }
}
