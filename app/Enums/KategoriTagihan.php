<?php

namespace App\Enums;

enum KategoriTagihan: string
{
    case Praktikum = 'praktikum';
    case Skripsi = 'skripsi';

    /**
     * Label bahasa Indonesia untuk kategori tagihan.
     */
    public function label(): string
    {
        return match ($this) {
            self::Praktikum => 'Praktikum',
            self::Skripsi => 'Skripsi',
        };
    }

    /**
     * Kode klasifikasi surat resmi kwitansi untuk kategori ini.
     */
    public function kodeSurat(): KodeSurat
    {
        return match ($this) {
            self::Praktikum => KodeSurat::PA,
            self::Skripsi => KodeSurat::SR,
        };
    }

    /**
     * Kelas badge ringkas untuk tampilan antarmuka.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Praktikum => 'bg-[#EDF2FA] text-[#1D4E89] border-[#C5D6F2]',
            self::Skripsi => 'bg-[#F5EEF8] text-[#6B21A8] border-[#DFC7EC]',
        };
    }
}
