<?php

namespace App\Enums;

enum StatusTagihanMahasiswa: string
{
    case BelumLunas = 'belum_lunas';
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case PerluRevisi = 'perlu_revisi';
    case Lunas = 'lunas';
    case TidakBayar = 'tidak_bayar';
    case Dibatalkan = 'dibatalkan';

    /**
     * Label bahasa Indonesia untuk status tagihan mahasiswa.
     */
    public function label(): string
    {
        return match ($this) {
            self::BelumLunas => 'Belum Lunas',
            self::MenungguVerifikasi => 'Menunggu Verifikasi',
            self::PerluRevisi => 'Perlu Revisi',
            self::Lunas => 'Lunas',
            self::TidakBayar => 'Tidak Bayar',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /**
     * Apakah status ini mengizinkan mahasiswa mengirim atau mengunggah ulang bukti pembayaran.
     */
    public function apakahBisaDibayar(): bool
    {
        return in_array($this, [self::BelumLunas, self::PerluRevisi], true);
    }

    /**
     * Apakah status ini terhitung dalam kelompok statistik "Belum Lunas" (masih aktif berjalan).
     */
    public function apakahTergolongBelumLunas(): bool
    {
        return in_array($this, [self::BelumLunas, self::MenungguVerifikasi, self::PerluRevisi], true);
    }

    /**
     * Kelas warna badge untuk tampilan tabel dan kartu.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::BelumLunas => 'bg-[#FDF4E7] text-[#945B00] border-[#F0CFA0]',
            self::MenungguVerifikasi => 'bg-[#EDF2FA] text-[#1D4E89] border-[#C5D6F2]',
            self::PerluRevisi => 'bg-[#FBEAE8] text-[#B3261E] border-[#F2C3BE]',
            self::Lunas => 'bg-[#EAF5ED] text-[#1E6B37] border-[#B6DFCA]',
            self::TidakBayar => 'bg-[#2E2C29] text-white border-[#191919]',
            self::Dibatalkan => 'bg-[#F0EDE8] text-[#66625C] border-[#C9C5BE]',
        };
    }
}
