<?php

namespace App\Models;

use App\Enums\KodeSurat;
use App\Enums\ModePenandatanganan;
use App\Enums\TahapUnggahPersyaratan;
use Database\Factories\LayananFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Layanan extends Model
{
    /** @use HasFactory<LayananFactory> */
    use HasFactory;

    protected $table = 'layanan';

    protected $fillable = [
        'kode',
        'nama',
        'slug',
        'kelompok',
        'sub_kategori',
        'deskripsi',
        'is_active',
        'kode_surat_bawaan',
        'kerangka_pdf',
        'mode_penandatanganan',
        'butuh_periode',
        'bisa_kelompok',
        'min_anggota',
        'max_anggota',
        'template_pdf',
        'urutan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'kode_surat_bawaan' => KodeSurat::class,
            'mode_penandatanganan' => ModePenandatanganan::class,
            'butuh_periode' => 'boolean',
            'bisa_kelompok' => 'boolean',
            'min_anggota' => 'integer',
            'max_anggota' => 'integer',
            'urutan' => 'integer',
        ];
    }

    public function kolomLayanan(): HasMany
    {
        return $this->hasMany(KolomLayanan::class, 'layanan_id')->orderBy('urutan');
    }

    public function kolom(): HasMany
    {
        return $this->kolomLayanan();
    }

    public function getAktifAttribute(): bool
    {
        return (bool) $this->is_active;
    }

    /**
     * Batas jumlah anggota kelompok yang berlaku, dipakai bersama oleh formulir dan validasi server.
     *
     * @return array{min: int, max: int}
     */
    public function batasAnggota(): array
    {
        if (! $this->bisa_kelompok) {
            return ['min' => 2, 'max' => 5];
        }

        return [
            'min' => (int) ($this->min_anggota ?: 2),
            'max' => (int) ($this->max_anggota ?: 5),
        ];
    }

    public function persyaratan(): HasMany
    {
        return $this->hasMany(PersyaratanLayanan::class, 'layanan_id')->orderBy('urutan');
    }

    /**
     * Periksa apakah layanan ini memakai alur 2-tahap (TTD Dekan lalu unggah scan TTD/paraf luar).
     */
    public function butuhTtdLuarPascaDekan(): bool
    {
        if ($this->relationLoaded('persyaratan')) {
            return $this->persyaratan->contains(
                static fn (PersyaratanLayanan $syarat): bool => $syarat->is_active !== false && $syarat->adalahPascaPersetujuan()
            );
        }

        return $this->persyaratan()
            ->where('is_active', true)
            ->where('tahap_unggah', TahapUnggahPersyaratan::PascaPersetujuan->value)
            ->exists();
    }

    public function langkah(): HasMany
    {
        return $this->hasMany(LangkahLayanan::class, 'layanan_id')->orderBy('urutan');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalLayanan::class, 'layanan_id');
    }

    public function pengajuans(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'layanan_id');
    }

    /**
     * Periksa apakah layanan ini sedang dibuka untuk pengajuan.
     * - Layanan nonaktif (is_active = false) selalu tertutup.
     * - Layanan tanpa kebutuhan periode (butuh_periode = false) selalu terbuka jika aktif.
     * - Layanan dengan kebutuhan periode (butuh_periode = true) memerlukan jadwal aktif di periode akademik aktif.
     */
    public function apakahTerbuka(?PeriodeAkademik $periode = null): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if (! $this->butuh_periode) {
            return true;
        }

        $periode = $periode ?? PeriodeAkademik::aktif();
        if (! $periode) {
            return false;
        }

        $jadwal = $this->jadwal()
            ->where('periode_id', $periode->id)
            ->where('is_active', true)
            ->first();

        return $jadwal ? $jadwal->isTerbuka() : false;
    }

    /**
     * Dapatkan keterangan teks rentang jadwal operasional layanan.
     */
    public function keteranganJadwal(?PeriodeAkademik $periode = null): string
    {
        if (! $this->is_active) {
            return 'Layanan Ditutup';
        }

        if (! $this->butuh_periode) {
            return 'Selalu Terbuka';
        }

        $periode = $periode ?? PeriodeAkademik::aktif();
        if (! $periode) {
            return 'Periode Akademik Belum Aktif';
        }

        $jadwal = $this->jadwal()
            ->where('periode_id', $periode->id)
            ->where('is_active', true)
            ->first();

        if (! $jadwal) {
            return 'Jadwal Belum Ditetapkan';
        }

        $buka = $jadwal->tanggal_buka?->setTimezone('Asia/Makassar')->format('d/m/Y H:i') ?? '-';
        $tutup = $jadwal->tanggal_tutup?->setTimezone('Asia/Makassar')->format('d/m/Y H:i') ?? '-';

        return "Buka: {$buka} s.d. {$tutup} WITA";
    }
}
