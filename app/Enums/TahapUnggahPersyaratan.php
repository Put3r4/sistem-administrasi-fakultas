<?php

namespace App\Enums;

enum TahapUnggahPersyaratan: string
{
    case Awal = 'awal';
    case PascaPersetujuan = 'pasca_persetujuan';

    /**
     * Label resmi bahasa Indonesia untuk tahap unggah berkas persyaratan.
     */
    public function label(): string
    {
        return match ($this) {
            self::Awal => 'Tahap Unggah Berkas Awal',
            self::PascaPersetujuan => 'Tahap Kirim Persetujuan (Pasca TTD Dekan)',
        };
    }
}
