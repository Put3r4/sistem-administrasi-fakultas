<?php

namespace App\Enums;

enum StatusPeminjamanInventaris: string
{
    case Diajukan = 'diajukan';
    case PerluRevisi = 'perlu_revisi';
    case Disetujui = 'disetujui'; // legacy; happy-path baru: Diajukan → Dipinjam
    case Dipinjam = 'dipinjam';
    case MenungguKonfirmasi = 'menunggu_konfirmasi'; // legacy; diganti Dikembalikan
    case Dikembalikan = 'dikembalikan';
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
            self::PerluRevisi => 'Perlu Revisi',
            self::Disetujui => 'Disetujui',
            self::Dipinjam => 'Sedang Dipinjam',
            self::MenungguKonfirmasi => 'Dikembalikan',
            self::Dikembalikan => 'Dikembalikan',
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
            self::Diajukan, self::MenungguKonfirmasi, self::Dikembalikan, self::PerluRevisi => 'peringatan',
            self::Disetujui, self::Dipinjam, self::Selesai => 'sukses',
            self::Terlambat, self::Ditolak, self::Dibatalkan => 'bahaya',
            self::SelesaiCatatan => 'info',
        };
    }

    /**
     * Nomor langkah stepper utama (1–4). Null jika di luar happy path.
     */
    public function langkahStepper(): ?int
    {
        return match ($this) {
            self::Diajukan, self::PerluRevisi => 1,
            self::Disetujui, self::Dipinjam, self::Terlambat => 2,
            self::MenungguKonfirmasi, self::Dikembalikan => 3,
            self::Selesai, self::SelesaiCatatan => 4,
            default => null,
        };
    }

    /**
     * Status yang boleh dibatalkan langsung oleh pemohon (selaras permohonan surat).
     */
    public function bisaDibatalkanPemohon(): bool
    {
        return in_array($this, [self::Diajukan, self::PerluRevisi, self::Ditolak], true);
    }

    /**
     * Status yang boleh dibatalkan oleh petugas verifikasi (admin/kalab).
     * Belum tersedia saat baru Diajukan — gunakan Setujui / Kembalikan untuk Revisi dulu.
     */
    public function bisaDibatalkanPetugas(): bool
    {
        return in_array($this, [
            self::PerluRevisi,
            self::Disetujui,
            self::Dipinjam,
        ], true);
    }

    /**
     * Status yang masih menahan stok (sudah dialokasi / masih keluar).
     *
     * @return list<string>
     */
    public static function statusMenahanStok(): array
    {
        return [
            self::Disetujui->value,
            self::Dipinjam->value,
            self::MenungguKonfirmasi->value,
            self::Dikembalikan->value,
            self::Terlambat->value,
        ];
    }
}
