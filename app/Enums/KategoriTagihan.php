<?php

namespace App\Enums;

enum KategoriTagihan: string
{
    case Praktikum = 'praktikum';
    case Skripsi = 'skripsi';
    case Cuti = 'cuti';

    /**
     * Label bahasa Indonesia untuk kategori tagihan.
     */
    public function label(): string
    {
        return match ($this) {
            self::Praktikum => 'Praktikum',
            self::Skripsi => 'Skripsi',
            self::Cuti => 'Cuti Akademik',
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
            self::Cuti => KodeSurat::CT,
        };
    }

    /**
     * Kelas badge ringkas untuk tampilan antarmuka.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Praktikum => 'bg-status-info-bg text-status-info border-status-info-border',
            self::Skripsi => 'bg-carrara text-carbon border-slate-warm',
            self::Cuti => 'bg-status-warning-bg text-status-warning border-status-warning-border',
        };
    }
}
