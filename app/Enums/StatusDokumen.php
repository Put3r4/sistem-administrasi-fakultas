<?php

namespace App\Enums;

enum StatusDokumen: string
{
    case Sah = 'Sah';
    case Dibatalkan = 'Dibatalkan';

    /**
     * Label resmi bahasa Indonesia untuk status keabsahan dokumen resmi.
     */
    public function label(): string
    {
        return match ($this) {
            self::Sah => 'Dokumen Sah & Berlaku',
            self::Dibatalkan => 'Dokumen Telah Dibatalkan',
        };
    }

    /**
     * Varian warna badge antarmuka UI.
     */
    public function badgeVarian(): string
    {
        return match ($this) {
            self::Sah => 'sukses',
            self::Dibatalkan => 'merah',
        };
    }
}
