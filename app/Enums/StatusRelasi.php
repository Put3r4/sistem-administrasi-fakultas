<?php

namespace App\Enums;

enum StatusRelasi: string
{
    case MenungguKonfirmasi = 'menunggu_konfirmasi';
    case Dikonfirmasi = 'dikonfirmasi';
    case Ditolak = 'ditolak';
    case Berakhir = 'berakhir';

    /**
     * Dapatkan label bahasa Indonesia untuk status relasi akademik.
     */
    public function label(): string
    {
        return match ($this) {
            self::MenungguKonfirmasi => 'Menunggu Konfirmasi',
            self::Dikonfirmasi => 'Dikonfirmasi',
            self::Ditolak => 'Ditolak',
            self::Berakhir => 'Berakhir',
        };
    }
}
