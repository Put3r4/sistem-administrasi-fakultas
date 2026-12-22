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

    /**
     * Daftar kode klasifikasi surat dinas yang termasuk pada deret kategori ini.
     *
     * @return list<KodeSurat>
     */
    public function kodeSuratTercakup(): array
    {
        return match ($this) {
            self::Permohonan => [
                KodeSurat::SPP,
                KodeSurat::STD,
                KodeSurat::STM,
                KodeSurat::PIK,
                KodeSurat::SKT,
                KodeSurat::SE,
                KodeSurat::FCA,
                KodeSurat::FAK,
                KodeSurat::SKL,
                KodeSurat::OB,
                KodeSurat::AK,
            ],
            self::Peminjaman => [
                KodeSurat::PP,
                KodeSurat::DISP,
            ],
            self::Keuangan => [
                KodeSurat::PA,
                KodeSurat::SR,
            ],
        };
    }

    /**
     * Kode surat perwakilan untuk pratinjau format nomor surat berikutnya.
     */
    public function kodeContoh(): KodeSurat
    {
        return match ($this) {
            self::Permohonan => KodeSurat::SPP,
            self::Peminjaman => KodeSurat::PP,
            self::Keuangan => KodeSurat::PA,
        };
    }

    /**
     * Ringkasan cakupan dokumen pada kategori deret ini.
     */
    public function deskripsiCakupan(): string
    {
        return match ($this) {
            self::Permohonan => 'Surat keterangan, pengantar, observasi, magang, cuti, SKL, izin penelitian/pengabdian, surat tugas, dan izin kegiatan.',
            self::Peminjaman => 'Surat permohonan peminjaman gedung (PP) dan lembar disposisi peminjaman ruangan serta inventaris (DISP).',
            self::Keuangan => 'Kwitansi resmi pembayaran praktikum (PA) dan pembayaran skripsi (SR).',
        };
    }
}
