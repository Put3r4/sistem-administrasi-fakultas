<?php

namespace App\Enums;

enum KategoriNomorSurat: string
{
    case Permohonan = 'permohonan';
    case Peminjaman = 'peminjaman';
    case Keuangan = 'keuangan';

    /**
     * Label lengkap kategori deret penomoran surat dinas FRS UTS.
     */
    public function label(): string
    {
        return match ($this) {
            self::Permohonan => 'Layanan Permohonan',
            self::Peminjaman => 'Peminjaman (Inventaris, Gedung & Lab)',
            self::Keuangan => 'Kwitansi Pembayaran',
        };
    }

    /**
     * Label ringkas kategori penomoran untuk badge dan tabel.
     */
    public function labelSingkat(): string
    {
        return match ($this) {
            self::Permohonan => 'Layanan Permohonan',
            self::Peminjaman => 'Peminjaman',
            self::Keuangan => 'Kwitansi',
        };
    }
}
