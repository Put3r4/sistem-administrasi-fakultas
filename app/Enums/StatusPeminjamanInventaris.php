<?php

namespace App\Enums;

enum StatusPeminjamanInventaris: string
{
    case Diajukan = 'diajukan';
    case Disetujui = 'disetujui';
    case Dipinjam = 'dipinjam';
    case MenungguKonfirmasi = 'menunggu_konfirmasi';
    case Terlambat = 'terlambat';
    case Selesai = 'selesai';
    case SelesaiCatatan = 'selesai_catatan';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';

    /**
     * Dapatkan label bahasa Indonesia untuk status peminjaman inventaris.
     */
    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Diajukan',
            self::Disetujui => 'Disetujui',
            self::Dipinjam => 'Sedang Dipinjam',
            self::MenungguKonfirmasi => 'Menunggu Konfirmasi Kembali',
            self::Terlambat => 'Terlambat Pengembalian',
            self::Selesai => 'Selesai',
            self::SelesaiCatatan => 'Selesai dengan Catatan',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /**
     * Varian warna badge antarmuka.
     */
    public function varianBadge(): string
    {
        return match ($this) {
            self::Diajukan, self::MenungguKonfirmasi => 'peringatan',
            self::Disetujui, self::Dipinjam, self::Selesai => 'sukses',
            self::Terlambat, self::Ditolak, self::Dibatalkan => 'bahaya',
            self::SelesaiCatatan => 'info',
        };
    }
}
