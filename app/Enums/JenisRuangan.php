<?php

namespace App\Enums;

enum JenisRuangan: string
{
    case Gedung = 'gedung';
    case RuangKelas = 'ruang_kelas';
    case Laboratorium = 'laboratorium';
    case RuangSeminar = 'ruang_seminar';
    case Lainnya = 'lainnya';

    /**
     * Dapatkan label bahasa Indonesia untuk jenis ruangan.
     */
    public function label(): string
    {
        return match ($this) {
            self::Gedung => 'Gedung / Lingkup',
            self::RuangKelas => 'Ruang Kelas',
            self::Laboratorium => 'Laboratorium',
            self::RuangSeminar => 'Ruang Seminar',
            self::Lainnya => 'Lainnya',
        };
    }

    public function apakahInduk(): bool
    {
        return $this === self::Gedung;
    }
}
