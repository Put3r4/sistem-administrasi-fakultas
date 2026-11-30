<?php

namespace App\Enums;

enum JenisRuangan: string
{
    case Laboratorium = 'laboratorium';
    case RuangSeminar = 'ruang_seminar';
    case Lainnya = 'lainnya';

    /**
     * Dapatkan label bahasa Indonesia untuk jenis ruangan.
     */
    public function label(): string
    {
        return match ($this) {
            self::Laboratorium => 'Laboratorium',
            self::RuangSeminar => 'Ruang Seminar',
            self::Lainnya => 'Lainnya',
        };
    }
}
