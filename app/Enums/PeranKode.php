<?php

namespace App\Enums;

enum PeranKode: string
{
    case SuperAdmin = 'super_admin';
    case AdminFakultas = 'admin_fakultas';
    case Mahasiswa = 'mahasiswa';
    case Dosen = 'dosen';
    case Dekan = 'dekan';
    case WakilDekan = 'wakil_dekan';

    /**
     * Dapatkan label bahasa Indonesia untuk peran.
     */
    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::AdminFakultas => 'Admin Fakultas',
            self::Mahasiswa => 'Mahasiswa',
            self::Dosen => 'Dosen',
            self::Dekan => 'Dekan',
            self::WakilDekan => 'Wakil Dekan',
        };
    }
}
