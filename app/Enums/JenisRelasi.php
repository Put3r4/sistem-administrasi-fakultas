<?php

namespace App\Enums;

enum JenisRelasi: string
{
    case Pa = 'pa';
    case Pembimbing1 = 'pembimbing_1';
    case Pembimbing2 = 'pembimbing_2';

    /**
     * Dapatkan label bahasa Indonesia untuk jenis relasi akademik.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pa => 'Dosen Pembimbing Akademik',
            self::Pembimbing1 => 'Dosen Pembimbing Tugas Akhir',
            self::Pembimbing2 => 'Dosen Pembimbing 2 (Arsip)',
        };
    }
}
