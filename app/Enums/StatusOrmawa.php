<?php

namespace App\Enums;

enum StatusOrmawa: string
{
    case Aktif = 'Aktif';
    case Demisioner = 'Demisioner';
    case Nonaktif = 'Nonaktif';

    /**
     * Dapatkan label status kepengurusan ormawa.
     */
    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Demisioner => 'Demisioner',
            self::Nonaktif => 'Nonaktif',
        };
    }

    /**
     * Dapatkan kelas warna lencana status.
     */
    public function warnaLencana(): string
    {
        return match ($this) {
            self::Aktif => 'bg-[#EAF5ED] text-[#1E6B37] border-[#B6DFCA]',
            self::Demisioner => 'bg-[#FEF7E8] text-[#945B00] border-[#F7DCB0]',
            self::Nonaktif => 'bg-[#F0EDE8] text-neutral-600 border-[#C9C5BE]',
        };
    }
}
