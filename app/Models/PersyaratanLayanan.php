<?php

namespace App\Models;

use App\Enums\KelasBerkas;
use App\Enums\TahapUnggahPersyaratan;
use App\Services\TemplatePersyaratanService;
use Database\Factories\PersyaratanLayananFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PersyaratanLayanan extends Model
{
    /** @use HasFactory<PersyaratanLayananFactory> */
    use HasFactory;

    protected $table = 'persyaratan_layanan';

    protected $fillable = [
        'layanan_id',
        'kode_slot',
        'nama_persyaratan',
        'deskripsi',
        'wajib',
        'tahap_unggah',
        'format_diizinkan',
        'kelas_berkas',
        'ukuran_maks_mb',
        'template_path',
        'template_varian',
        'is_active',
        'urutan',
        'kondisi_kolom',
        'kondisi_nilai',
        'kondisi_operator',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'wajib' => 'boolean',
            'tahap_unggah' => TahapUnggahPersyaratan::class,
            'kelas_berkas' => KelasBerkas::class,
            'ukuran_maks_mb' => 'integer',
            'template_varian' => 'array',
            'is_active' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'layanan_id');
    }

    public function berkas(): HasMany
    {
        return $this->hasMany(Berkas::class, 'persyaratan_id');
    }

    public function statusPengajuan(): HasMany
    {
        return $this->hasMany(StatusPersyaratanPengajuan::class, 'persyaratan_id');
    }

    /**
     * Periksa apakah persyaratan ini diunggah pada tahap awal (sebelum verifikasi fakultas).
     */
    public function adalahTahapAwal(): bool
    {
        return ! $this->adalahPascaPersetujuan();
    }

    /**
     * Periksa apakah persyaratan ini baru diunggah pada tahap Kirim Persetujuan (pasca TTD Dekan).
     */
    public function adalahPascaPersetujuan(): bool
    {
        $nilai = $this->tahap_unggah instanceof TahapUnggahPersyaratan
            ? $this->tahap_unggah->value
            : (string) ($this->tahap_unggah ?? TahapUnggahPersyaratan::Awal->value);

        return $nilai === TahapUnggahPersyaratan::PascaPersetujuan->value;
    }

    /**
     * Periksa apakah persyaratan ini wajib dipenuhi berdasarkan kondisi formulir.
     *
     * @param  array<string, mixed>  $formData
     */
    /**
     * Konfigurasi persyaratan berkas untuk validasi sisi klien pada formulir pengajuan.
     *
     * @return array{label: string, tipe: string, wajib: bool, kondisi: array{kolom: string, nilai: string, operator: string}|null}
     */
    public function konfigurasiKlien(): array
    {
        return [
            'label' => $this->nama_persyaratan,
            'tipe' => 'berkas',
            'wajib' => (bool) $this->wajib,
            'kondisi' => empty($this->kondisi_kolom) ? null : [
                'kolom' => $this->kondisi_kolom,
                'nilai' => is_array($this->kondisi_nilai) ? implode(',', $this->kondisi_nilai) : (string) $this->kondisi_nilai,
                'operator' => $this->kondisi_operator ?: '=',
            ],
        ];
    }

    /**
     * Path absolut template unduh untuk pengguna tertentu (varian Prodi otomatis).
     */
    public function templateUntuk(?User $pengguna = null): ?string
    {
        return app(TemplatePersyaratanService::class)->pathUntuk($this, $pengguna);
    }

    /**
     * Path absolut pratinjau PDF template untuk pengguna tertentu (varian Prodi otomatis).
     */
    public function templatePratinjauUntuk(?User $pengguna = null): ?string
    {
        return app(TemplatePersyaratanService::class)->pathPratinjauUntuk($this, $pengguna);
    }

    public function apakahWajib(array $formData = []): bool
    {
        if (! $this->wajib) {
            return false;
        }

        if (empty($this->kondisi_kolom)) {
            return true;
        }

        $nilaiAktual = $formData[$this->kondisi_kolom] ?? null;
        $operator = $this->kondisi_operator ?: '=';

        return match ($operator) {
            '=', '==' => (string) $nilaiAktual === (string) $this->kondisi_nilai,
            '!=', '<>' => (string) $nilaiAktual !== (string) $this->kondisi_nilai,
            'in' => in_array($nilaiAktual, is_array($this->kondisi_nilai) ? $this->kondisi_nilai : array_map('trim', explode(',', (string) $this->kondisi_nilai)), true),
            default => (string) $nilaiAktual === (string) $this->kondisi_nilai,
        };
    }
}
