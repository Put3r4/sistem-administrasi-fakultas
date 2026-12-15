<?php

namespace App\Enums;

enum StatusPermohonanPerubahanData: string
{
    case Menunggu = 'menunggu';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';

    /**
     * Dapatkan label bahasa Indonesia untuk status permohonan.
     */
    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu Keputusan',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /**
     * Varian warna badge antarmuka UI.
     */
    public function varianBadge(): string
    {
        return match ($this) {
            self::Menunggu => 'peringatan',
            self::Disetujui => 'sukses',
            self::Ditolak => 'bahaya',
            self::Dibatalkan => 'netral',
        };
    }
}
