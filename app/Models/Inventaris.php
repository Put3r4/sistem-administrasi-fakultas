<?php

namespace App\Models;

use App\Enums\StatusPeminjamanInventaris;
use Database\Factories\InventarisFactory;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Inventaris extends Model
{
    /** @use HasFactory<InventarisFactory> */
    use HasFactory;

    protected $table = 'inventaris';

    protected $fillable = [
        'kode',
        'nama',
        'kategori_id',
        'ruangan_id',
        'total',
        'tersedia',
        'aktif',
        'foto_path',
    ];

    protected $appends = [
        'sedang_dipinjam',
        'rusak_atau_hilang',
        'foto_url',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total' => 'integer',
            'tersedia' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Inventaris $inv) {
            if (empty($inv->token_qr)) {
                $inv->token_qr = Str::random(32);
            }
        });

        static::saving(function (Inventaris $inv) {
            if ($inv->tersedia < 0) {
                throw new DomainException('Jumlah tersedia tidak boleh bernilai negatif.');
            }

            if ($inv->tersedia > $inv->total) {
                throw new DomainException('Jumlah tersedia tidak boleh lebih besar dari total inventaris.');
            }
        });
    }

    /**
     * URL publik halaman detail inventaris (hasil scan QR).
     */
    public function urlPublik(): string
    {
        return url('/inventaris/'.$this->token_qr);
    }

    /**
     * Kategori dari inventaris ini.
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriInventaris::class, 'kategori_id');
    }

    /**
     * Ruangan lokasi inventaris ditempatkan.
     */
    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    /**
     * Riwayat detail peminjaman inventaris ini.
     */
    public function details(): HasMany
    {
        return $this->hasMany(DetailPeminjamanInventaris::class, 'inventaris_id');
    }

    /**
     * Kelengkapan yang melekat pada barang ini (tidak memiliki stok sendiri).
     */
    public function kelengkapan(): HasMany
    {
        return $this->hasMany(KelengkapanInventaris::class, 'inventaris_id')->orderBy('urutan')->orderBy('id');
    }

    /**
     * Hitung jumlah unit barang yang sedang aktif dipinjam (stok masih dialokasi).
     */
    public function jumlahSedangDipinjam(): int
    {
        return (int) DetailPeminjamanInventaris::where('inventaris_id', $this->id)
            ->whereHas('peminjaman', fn ($q) => $q->whereIn('status', StatusPeminjamanInventaris::statusMenahanStok()))
            ->sum('jumlah_pinjam');
    }

    /**
     * Hitung akumulasi barang rusak dan hilang dari peminjaman yang telah selesai dengan catatan.
     */
    public function akumulasiRusakAtauHilang(): int
    {
        return (int) DetailPeminjamanInventaris::where('inventaris_id', $this->id)
            ->whereHas('peminjaman', fn ($q) => $q->where('status', StatusPeminjamanInventaris::SelesaiCatatan->value))
            ->sum(DB::raw('jumlah_rusak + jumlah_hilang'));
    }

    /**
     * Hitung selisih antara total, tersedia, dan yang sedang dipinjam sebagai 'tidak tersedia (rusak atau hilang)'.
     */
    public function jumlahRusakAtauHilang(): int
    {
        return max(0, $this->total - $this->tersedia - $this->jumlahSedangDipinjam());
    }

    /**
     * Accessor untuk atribut append sedang_dipinjam.
     */
    public function getSedangDipinjamAttribute(): int
    {
        return $this->jumlahSedangDipinjam();
    }

    /**
     * Accessor untuk atribut append rusak_atau_hilang.
     */
    public function getRusakAtauHilangAttribute(): int
    {
        return $this->jumlahRusakAtauHilang();
    }

    /**
     * URL publik foto barang (null jika belum diunggah atau file tidak ada di disk).
     *
     * Menggunakan path root-relative agar tetap benar di Herd (.test) maupun localhost.
     */
    public function getFotoUrlAttribute(): ?string
    {
        if (! $this->foto_path) {
            return null;
        }

        if (! Storage::disk('public')->exists($this->foto_path)) {
            return null;
        }

        return '/storage/'.ltrim($this->foto_path, '/');
    }
}
