<?php

namespace App\Enums;

enum StatusPengajuan: string
{
    case Draf = 'Draf';
    case Diajukan = 'Diajukan';
    case DalamVerifikasi = 'Dalam Verifikasi';
    case PerluRevisi = 'Perlu Revisi';
    case Disetujui = 'Disetujui';
    case MenungguTtdLuar = 'Menunggu TTD Luar';
    case MenungguKonfirmasiAkhir = 'Menunggu Konfirmasi Akhir';
    case Diterbitkan = 'Diterbitkan';
    case Selesai = 'Selesai';
    case Ditolak = 'Ditolak';
    case Dibatalkan = 'Dibatalkan';

    /**
     * Label resmi bahasa Indonesia untuk status pengajuan.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf Permohonan',
            self::Diajukan => 'Telah Diajukan',
            self::DalamVerifikasi => 'Sedang Diverifikasi',
            self::PerluRevisi => 'Perlu Revisi Berkas',
            self::Disetujui => 'Disetujui',
            self::MenungguTtdLuar => 'Menunggu TTD & Paraf Luar',
            self::MenungguKonfirmasiAkhir => 'Menunggu Konfirmasi Akhir',
            self::Diterbitkan => 'Dokumen Diterbitkan',
            self::Selesai => 'Permohonan Selesai',
            self::Ditolak => 'Permohonan Ditolak',
            self::Dibatalkan => 'Permohonan Dibatalkan',
        };
    }

    /**
     * Daftar status pengajuan yang belum/tidak masuk alur verifikasi fakultas.
     *
     * @return list<self>
     */
    public static function statusNonVerifikasi(): array
    {
        return [
            self::Draf,
            self::Dibatalkan,
        ];
    }

    /**
     * Daftar nilai string status yang dikecualikan dari antrean verifikasi.
     *
     * @return list<string>
     */
    public static function nilaiNonVerifikasi(): array
    {
        return [
            self::Draf->value,
            self::Dibatalkan->value,
        ];
    }

    /**
     * Tentukan apakah status ini masih Draf atau telah Dibatalkan.
     */
    public function adalahDrafAtauDibatalkan(): bool
    {
        return in_array($this, self::statusNonVerifikasi(), true);
    }

    /**
     * Varian warna badge antarmuka UI.
     */
    public function badgeVarian(): string
    {
        return match ($this) {
            self::Draf => 'abu',
            self::Diajukan => 'biru',
            self::DalamVerifikasi => 'kuning',
            self::PerluRevisi => 'oranye',
            self::Disetujui => 'sukses',
            self::MenungguTtdLuar => 'kuning',
            self::MenungguKonfirmasiAkhir => 'biru',
            self::Diterbitkan => 'info',
            self::Selesai => 'sukses',
            self::Ditolak, self::Dibatalkan => 'merah',
        };
    }
}
