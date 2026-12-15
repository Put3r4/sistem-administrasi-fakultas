<?php

namespace App\Enums;

enum ModePenandatanganan: string
{
    case AtasNama = 'AtasNama';
    case PejabatLangsung = 'PejabatLangsung';

    /**
     * Dapatkan label representasi mode penandatanganan dokumen resmi.
     */
    public function label(): string
    {
        return match ($this) {
            self::AtasNama => 'Atas Nama Dekan oleh Admin / Penandatangan Fakultas',
            self::PejabatLangsung => 'Pejabat Langsung (Ditandatangani oleh Dekan / Pimpinan Terkait)',
        };
    }
}
