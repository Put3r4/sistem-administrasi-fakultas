<?php

namespace App\Enums;

enum JenisPrestasi: string
{
    case Akademik = 'akademik';
    case NonAkademik = 'non_akademik';

    /**
     * Label resmi jenis prestasi mahasiswa.
     */
    public function label(): string
    {
        return match ($this) {
            self::Akademik => 'Bidang Akademik dan Riset',
            self::NonAkademik => 'Bidang Non-Akademik / Seni / Olahraga',
        };
    }

    /**
     * Konversi teks masukan bebas atau spreadsheet ke enum.
     */
    public static function fromInput(?string $value): self
    {
        if (! $value) {
            return self::Akademik;
        }

        $clean = strtolower(trim($value));
        if (str_contains($clean, 'non') || str_contains($clean, 'seni') || str_contains($clean, 'olahraga')) {
            return self::NonAkademik;
        }

        return self::Akademik;
    }
}
