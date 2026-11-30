<?php

namespace App\Enums;

enum TingkatPrestasi: string
{
    case InternalKampus = 'internal_kampus';
    case KabupatenKota = 'kabupaten_kota';
    case Provinsi = 'provinsi';
    case Regional = 'regional';
    case Nasional = 'nasional';
    case Internasional = 'internasional';

    /**
     * Label resmi tingkat prestasi mahasiswa.
     */
    public function label(): string
    {
        return match ($this) {
            self::InternalKampus => 'Tingkat Internal Kampus',
            self::KabupatenKota => 'Tingkat Kabupaten / Kota',
            self::Provinsi => 'Tingkat Provinsi',
            self::Regional => 'Tingkat Regional/Wilayah',
            self::Nasional => 'Tingkat Nasional',
            self::Internasional => 'Tingkat Internasional',
        };
    }

    /**
     * Konversi teks masukan bebas atau spreadsheet ke enum.
     */
    public static function fromInput(?string $value): self
    {
        if (! $value) {
            return self::Nasional;
        }

        $clean = strtolower(trim($value));
        if (str_contains($clean, 'internasional')) {
            return self::Internasional;
        }
        if (str_contains($clean, 'nasional')) {
            return self::Nasional;
        }
        if (str_contains($clean, 'regional') || str_contains($clean, 'wilayah')) {
            return self::Regional;
        }
        if (str_contains($clean, 'provinsi')) {
            return self::Provinsi;
        }
        if (str_contains($clean, 'kabupaten') || str_contains($clean, 'kota')) {
            return self::KabupatenKota;
        }
        if (str_contains($clean, 'internal') || str_contains($clean, 'kampus')) {
            return self::InternalKampus;
        }

        return self::tryFrom($clean) ?? self::Nasional;
    }
}
