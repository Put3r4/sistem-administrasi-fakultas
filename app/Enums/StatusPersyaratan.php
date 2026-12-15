<?php

namespace App\Enums;

enum StatusPersyaratan: string
{
    case Menunggu = 'Menunggu';
    case Sesuai = 'Sesuai';
    case Ditolak = 'Ditolak';

    /**
     * Label resmi bahasa Indonesia untuk status penilaian persyaratan.
     */
    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu Penilaian',
            self::Sesuai => 'Memenuhi Syarat',
            self::Ditolak => 'Perlu Revisi',
        };
    }

    /**
     * Varian warna badge antarmuka UI.
     */
    public function badgeVarian(): string
    {
        return match ($this) {
            self::Menunggu => 'kuning',
            self::Sesuai => 'sukses',
            self::Ditolak => 'peringatan',
        };
    }
}
