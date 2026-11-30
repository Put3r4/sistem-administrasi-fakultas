<?php

namespace App\Enums;

enum StatusAkun: string
{
    case Menunggu = 'menunggu';
    case Aktif = 'aktif';
    case Ditolak = 'ditolak';
    case Nonaktif = 'nonaktif';

    /**
     * Dapatkan label bahasa Indonesia untuk status akun.
     */
    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu Verifikasi',
            self::Aktif => 'Aktif',
            self::Ditolak => 'Ditolak',
            self::Nonaktif => 'Nonaktif',
        };
    }
}
