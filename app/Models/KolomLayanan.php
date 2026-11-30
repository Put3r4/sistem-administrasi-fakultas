<?php

namespace App\Models;

use App\Enums\TipeKolom;
use Database\Factories\KolomLayananFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KolomLayanan extends Model
{
    /** @use HasFactory<KolomLayananFactory> */
    use HasFactory;

    protected $table = 'kolom_layanan';

    protected $fillable = [
        'layanan_id',
        'nama_kolom',
        'label',
        'tipe_kolom',
        'aturan_validasi',
        'nilai_pilihan',
        'urutan',
        'wajib',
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
            'tipe_kolom' => TipeKolom::class,
            'nilai_pilihan' => 'array',
            'urutan' => 'integer',
            'wajib' => 'boolean',
        ];
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'layanan_id');
    }

    /**
     * Periksa apakah kolom ini aktif dievaluasi berdasarkan data masukan formulir.
     *
     * @param  array<string, mixed>  $formData
     */
    public function apakahAktif(array $formData = []): bool
    {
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
