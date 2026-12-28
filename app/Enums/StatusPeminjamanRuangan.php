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
            self::Disetujui => 'Dipinjam',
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

    /**
     * Nomor langkah stepper utama (1–5). Langkah 3 (Foto Selesai) ditentukan
     * oleh model PeminjamanRuangan saat melewati jam selesai atau foto perlu diulang.
     * Null jika di luar alur normal (Ditolak / Dibatalkan).
     */
    public function langkahStepper(): ?int
    {
        return match ($this) {
            self::Diajukan, self::PerluRevisi => 1,
            self::Disetujui, self::Digunakan => 2,
            self::MenungguVerifikasiSelesai => 4,
            self::Selesai => 5,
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
        return in_array($this, [self::PerluRevisi, self::Disetujui], true);
    }

    /**
     * Status yang menempati slot kalender & dianggap bentrok (hanya setelah disetujui).
     * Diajukan / Perlu Revisi / Dibatalkan / Ditolak / Selesai tidak menempati kalender.
     *
     * @return list<string>
     */
    public static function statusMenempatiKalender(): array
    {
        return [
            self::Disetujui->value,
            self::Digunakan->value,
            self::MenungguVerifikasiSelesai->value,
        ];
    }
}
