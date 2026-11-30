<?php

namespace App\Enums;

enum JenisJabatan: string
{
    case Kaprodi = 'kaprodi';
    case Sekprodi = 'sekprodi';
    case KepalaLab = 'kepala_lab';

    /**
     * Dapatkan label bahasa Indonesia untuk jenis jabatan dosen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Kaprodi => 'Ketua Program Studi',
            self::Sekprodi => 'Sekretaris Program Studi',
            self::KepalaLab => 'Kepala Laboratorium',
        };
    }
}
