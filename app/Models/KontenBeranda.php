<?php

namespace App\Models;

use App\Enums\PeranKode;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class KontenBeranda extends Model
{
    use HasFactory;

    protected $table = 'konten_beranda';

    protected $fillable = [
        'judul',
        'slug',
        'kategori',
        'target_peran',
        'ringkasan',
        'isi',
        'gambar_sampul',
        'lampiran_path',
        'lampiran_nama',
        'status',
        'disematkan',
        'penulis_id',
        'diterbitkan_pada',
        'mulai_tayang',
        'selesai_tayang',
        'notifikasi_terkirim_pada',
    ];

    protected $casts = [
        'target_peran' => 'array',
        'disematkan' => 'boolean',
        'diterbitkan_pada' => 'datetime',
        'mulai_tayang' => 'datetime',
        'selesai_tayang' => 'datetime',
        'notifikasi_terkirim_pada' => 'datetime',
    ];

    /**
     * Relasi ke penulis pengumuman (User).
     */
    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penulis_id');
    }

    /**
     * Scope untuk pengumuman berstatus tayang.
     */
    public function scopeTayang(Builder $query): Builder
    {
        return $query->where('status', 'tayang');
    }

    /**
     * Scope untuk pengumuman tayang yang aktif pada rentang waktu WITA saat ini.
     */
    public function scopeAktifWita(Builder $query): Builder
    {
        $sekarangUtc = now('Asia/Makassar')->setTimezone(config('app.timezone', 'UTC'));

        return $query->where('status', 'tayang')
            ->where(function (Builder $q) use ($sekarangUtc) {
                $q->whereNull('mulai_tayang')->orWhere('mulai_tayang', '<=', $sekarangUtc);
            })
            ->where(function (Builder $q) use ($sekarangUtc) {
                $q->whereNull('selesai_tayang')->orWhere('selesai_tayang', '>=', $sekarangUtc);
            });
    }

    /**
     * Scope untuk pengumuman yang ditujukan kepada salah satu peran pengguna (atau semua peran).
     *
     * @param  string|array<int, string>  $peranCodes
     */
    public function scopeUntukPeran(Builder $query, string|array $peranCodes): Builder
    {
        $codes = array_values(array_unique(array_filter((array) $peranCodes)));

        return $query->where(function (Builder $q) use ($codes) {
            $q->whereNull('target_peran')
                ->orWhereJsonLength('target_peran', 0)
                ->orWhereJsonContains('target_peran', 'semua');

            foreach ($codes as $kode) {
                $q->orWhereJsonContains('target_peran', $kode);
            }
        });
    }

    /**
     * Scope untuk konten yang disematkan (sticky).
     */
    public function scopeDisematkan(Builder $query): Builder
    {
        return $query->where('disematkan', true);
    }

    /**
     * Cek apakah pengumuman berstatus tayang.
     */
    public function isTayang(): bool
    {
        return $this->status === 'tayang';
    }

    /**
     * Cek apakah pengumuman sedang berada dalam rentang waktu aktif WITA.
     */
    public function isSedangTayangWita(): bool
    {
        if (! $this->isTayang()) {
            return false;
        }

        $sekarang = Carbon::now('Asia/Makassar');

        if ($this->mulai_tayang && $this->mulai_tayang->copy()->setTimezone('Asia/Makassar')->gt($sekarang)) {
            return false;
        }

        if ($this->selesai_tayang && $this->selesai_tayang->copy()->setTimezone('Asia/Makassar')->lt($sekarang)) {
            return false;
        }

        return true;
    }

    /**
     * Cek apakah pengumuman dapat dilihat oleh peran tertentu.
     */
    public function isUntukPeran(string $kodePeran): bool
    {
        $targets = $this->target_peran ?? [];
        if (empty($targets) || in_array('semua', $targets, true)) {
            return true;
        }

        return in_array($kodePeran, $targets, true);
    }

    /**
     * Label status jadwal pengumuman berbahasa Indonesia (WITA).
     */
    public function statusJadwalLabel(): string
    {
        if ($this->status !== 'tayang') {
            return 'Draf';
        }

        $sekarang = Carbon::now('Asia/Makassar');

        if ($this->mulai_tayang && $this->mulai_tayang->copy()->setTimezone('Asia/Makassar')->gt($sekarang)) {
            return 'Terjadwal';
        }

        if ($this->selesai_tayang && $this->selesai_tayang->copy()->setTimezone('Asia/Makassar')->lt($sekarang)) {
            return 'Berakhir';
        }

        return 'Tayang Aktif';
    }

    /**
     * Format rentang waktu pengumuman dalam format Indonesia & zona waktu WITA.
     */
    public function formatRentangWita(): string
    {
        $mulai = $this->mulai_tayang
            ? $this->mulai_tayang->copy()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d F Y, H.i').' WITA'
            : null;
        $selesai = $this->selesai_tayang
            ? $this->selesai_tayang->copy()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d F Y, H.i').' WITA'
            : null;

        if ($mulai && $selesai) {
            return "{$mulai} s.d. {$selesai}";
        }

        if ($mulai) {
            return "Mulai {$mulai}";
        }

        if ($selesai) {
            return "Berlaku hingga {$selesai}";
        }

        return $this->diterbitkan_pada
            ? $this->diterbitkan_pada->copy()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d F Y, H.i').' WITA'
            : 'Belum dijadwalkan';
    }

    /**
     * Daftar label peran penerima yang diformat rapi.
     *
     * @return array<int, string>
     */
    public function targetPeranLabels(): array
    {
        $targets = $this->target_peran ?? [];
        if (empty($targets) || in_array('semua', $targets, true)) {
            return ['Semua Peran'];
        }

        $peta = [
            PeranKode::Mahasiswa->value => 'Mahasiswa',
            PeranKode::Dosen->value => 'Dosen',
            PeranKode::AdminFakultas->value => 'Admin Fakultas',
            PeranKode::Dekan->value => 'Dekan',
            PeranKode::WakilDekan->value => 'Wakil Dekan',
            PeranKode::SuperAdmin->value => 'Super Admin',
        ];

        return array_values(array_map(fn ($kode) => $peta[$kode] ?? ucfirst((string) $kode), $targets));
    }

    /**
     * Render isi Markdown secara aman (menghapus HTML berbahaya dan script XSS).
     */
    public function renderMarkdown(): string
    {
        return (string) Str::markdown($this->isi ?? '', [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    /**
     * Accessor URL gambar sampul publik.
     */
    public function getGambarUrlAttribute(): ?string
    {
        if (! $this->gambar_sampul) {
            return null;
        }

        return Storage::disk('public')->url($this->gambar_sampul);
    }
}
