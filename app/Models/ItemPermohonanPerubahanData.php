<?php

namespace App\Models;

use App\Enums\KolomIdentitas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemPermohonanPerubahanData extends Model
{
    protected $table = 'item_permohonan_perubahan_data';

    protected $fillable = [
        'permohonan_id',
        'kolom',
        'nilai_lama',
        'nilai_baru',
    ];

    /**
     * Permohonan induk.
     */
    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(PermohonanPerubahanData::class, 'permohonan_id');
    }

    /**
     * Definisi kolom identitas untuk item ini.
     */
    public function kolomIdentitas(): ?KolomIdentitas
    {
        return KolomIdentitas::tryFrom((string) $this->kolom);
    }

    /**
     * Label kolom bahasa Indonesia.
     */
    public function labelKolom(): string
    {
        return $this->kolomIdentitas()?->label() ?? (string) $this->kolom;
    }

    /**
     * Nilai lama yang ramah dibaca pengguna.
     */
    public function tampilLama(): string
    {
        return $this->kolomIdentitas()?->tampilkan($this->nilai_lama) ?? (string) $this->nilai_lama;
    }

    /**
     * Nilai baru yang ramah dibaca pengguna.
     */
    public function tampilBaru(): string
    {
        return $this->kolomIdentitas()?->tampilkan($this->nilai_baru) ?? (string) $this->nilai_baru;
    }
}
