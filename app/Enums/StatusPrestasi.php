<?php

namespace App\Enums;

enum StatusPrestasi: string
{
    case Menunggu = 'menunggu';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';

    /**
     * Label resmi status verifikasi prestasi.
     */
    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu Verifikasi',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
        };
    }

    /**
     * Kelas lencana status untuk tampilan Tailwind.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Menunggu => 'bg-amber-100 text-amber-800 border-amber-200',
            self::Disetujui => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            self::Ditolak => 'bg-rose-100 text-rose-800 border-rose-200',
        };
    }
}
