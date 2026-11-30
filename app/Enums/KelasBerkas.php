<?php

namespace App\Enums;

enum KelasBerkas: string
{
    case Naskah = 'naskah';
    case Bukti = 'bukti';
    case Admin = 'admin';

    /**
     * Label resmi bahasa Indonesia untuk kelas berkas.
     */
    public function label(): string
    {
        return match ($this) {
            self::Naskah => 'Naskah Karya Ilmiah',
            self::Bukti => 'Dokumen Bukti / Pengantar',
            self::Admin => 'Dokumen Unggahan Admin / Hasil Pengecekan',
        };
    }

    /**
     * Ukuran maksimum bawaan dalam Megabita (MB).
     */
    public function ukuranMaksMb(): int
    {
        return match ($this) {
            self::Naskah => 10,
            self::Bukti => 2,
            self::Admin => 25,
        };
    }
}
