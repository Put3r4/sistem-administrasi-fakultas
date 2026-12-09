<?php

namespace App\Models;

use App\Enums\JenisRuangan;
use Database\Factories\RuanganFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Ruangan extends Model
{
    /** @use HasFactory<RuanganFactory> */
    use HasFactory;

    protected $table = 'ruangan';

    protected $fillable = [
        'parent_id',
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

    public function induk(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function anak(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('nama');
    }

    public function apakahGedung(): bool
    {
        return $this->jenis === JenisRuangan::Gedung;
    }

    /**
     * @return Collection<int, Ruangan>
     */
    public function ruangAnakAktif(): Collection
    {
        return $this->anak()->where('aktif', true)->orderBy('nama')->get();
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

    /**
     * Saring ruangan aktif yang merupakan laboratorium berdasarkan jenis ruangan
     * atau kata kunci "laboratorium" pada nama ruangan (case-insensitive).
     */
    public function scopeLaboratoriumTerdaftar(Builder $query): Builder
    {
        return $query->where('aktif', true)
            ->where(function (Builder $q): void {
                $q->where('jenis', JenisRuangan::Laboratorium->value)
                    ->orWhereRaw('LOWER(nama) LIKE ?', ['%laboratorium%']);
            })
            ->orderBy('nama');
    }

    public function scopeGedungAktif(Builder $query): Builder
    {
        return $query->where('aktif', true)
            ->where('jenis', JenisRuangan::Gedung->value)
            ->whereNull('parent_id')
            ->orderBy('nama');
    }

    public function scopePinjamable(Builder $query): Builder
    {
        return $query->where('aktif', true)
            ->where('jenis', '!=', JenisRuangan::Gedung->value)
            ->orderBy('nama');
    }

    /**
     * Gedung/lingkup atau ruang mandiri (tanpa induk) untuk dropdown kalender.
     * Sub-ruang dipilih di formulir, bukan di daftar kalender.
     */
    public function scopeUntukKalenderUtama(Builder $query): Builder
    {
        return $query->where('aktif', true)
            ->where(function (Builder $q): void {
                $q->where('jenis', JenisRuangan::Gedung->value)
                    ->orWhereNull('parent_id');
            })
            ->orderBy('nama');
    }
}
