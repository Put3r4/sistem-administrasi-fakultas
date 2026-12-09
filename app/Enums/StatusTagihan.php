<?php

namespace App\Enums;

enum StatusTagihan: string
{
    case Aktif = 'aktif';
    case Ditutup = 'ditutup';

    /**
     * Label bahasa Indonesia untuk status tagihan induk.
     */
    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Ditutup => 'Ditutup',
        };
    }

    /**
     * Kelas badge status tagihan induk.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Aktif => 'bg-[#EAF5ED] text-[#1E6B37] border-[#B6DFCA]',
            self::Ditutup => 'bg-[#F0EDE8] text-[#66625C] border-[#C9C5BE]',
        };
    }
}
