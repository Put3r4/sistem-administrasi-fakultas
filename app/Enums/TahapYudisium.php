<?php

namespace App\Enums;

enum TahapYudisium: string
{
    case Persiapan = 'Persiapan';
    case VerifikasiPa = 'VerifikasiPa';
    case RevisiMahasiswa = 'RevisiMahasiswa';
    case MenungguKaprodi = 'MenungguKaprodi';
    case SiapDiajukan = 'SiapDiajukan';

    public function label(): string
    {
        return match ($this) {
            self::Persiapan => 'Persiapan',
            self::VerifikasiPa => 'Verifikasi PA',
            self::RevisiMahasiswa => 'Perlu Revisi oleh Mahasiswa',
            self::MenungguKaprodi => 'Tahap lama (Menunggu Kaprodi)',
            self::SiapDiajukan => 'Siap Diajukan ke Fakultas',
        };
    }
}
