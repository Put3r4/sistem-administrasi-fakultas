<?php

namespace App\Enums;

enum StatusPeminjamanRuangan: string
{
    case Diajukan = 'diajukan';
    case PerluRevisi = 'perlu_revisi';
    case Disetujui = 'disetujui';
    case Digunakan = 'digunakan';
    case MenungguVerifikasiSelesai = 'menunggu_verifikasi_selesai';
    case Ditolak = 'ditolak';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    /**
     * Dapatkan label bahasa Indonesia untuk status peminjaman ruangan.
     */
    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Diajukan',
            self::PerluRevisi => 'Perlu Revisi',
            self::Disetujui => 'Disetujui',
            self::Digunakan => 'Sedang Digunakan',
            self::MenungguVerifikasiSelesai => 'Menunggu Verifikasi Selesai',
            self::Ditolak => 'Ditolak',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /**
     * Varian warna badge antarmuka.
     */
    public function varianBadge(): string
    {
        return match ($this) {
            self::Diajukan, self::PerluRevisi, self::MenungguVerifikasiSelesai => 'peringatan',
            self::Disetujui => 'sukses',
            self::Digunakan => 'info',
            self::Ditolak, self::Dibatalkan => 'bahaya',
            self::Selesai => 'netral',
        };
    }
}
