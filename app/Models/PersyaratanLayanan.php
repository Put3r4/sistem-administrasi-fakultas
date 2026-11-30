<?php

namespace App\Models;

use App\Enums\KelasBerkas;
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
        'format_diizinkan',
        'kelas_berkas',
        'ukuran_maks_mb',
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
            'kelas_berkas' => KelasBerkas::class,
            'ukuran_maks_mb' => 'integer',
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
     * Periksa apakah persyaratan ini wajib dipenuhi berdasarkan kondisi formulir.
     *
     * @param  array<string, mixed>  $formData
     */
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
