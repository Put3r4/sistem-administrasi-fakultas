<?php

namespace App\Enums;

enum KategoriNomorSurat: string
{
    case Permohonan = 'permohonan';
    case Peminjaman = 'peminjaman';
    case Skl = 'skl';
    case Keuangan = 'keuangan';

    /**
     * Label lengkap kategori deret penomoran surat dinas FRS UTS.
     */
    public function label(): string
    {
        return match ($this) {
            self::Permohonan => 'Layanan Permohonan',
            self::Peminjaman => 'Peminjaman (Ruangan & Inventaris Fakultas)',
            self::Skl => 'Surat Keterangan Lulus (SKL)',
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
            self::Skl => 'SKL',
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
                KodeSurat::PP,
                KodeSurat::PIK,
                KodeSurat::SKT,
                KodeSurat::SE,
                KodeSurat::FCA,
                KodeSurat::FAK,
                KodeSurat::OB,
                KodeSurat::AK,
            ],
            self::Peminjaman => [
                KodeSurat::DISP,
            ],
            self::Skl => [
                KodeSurat::SKL,
            ],
            self::Keuangan => [
                KodeSurat::PA,
                KodeSurat::SR,
                KodeSurat::CT,
                KodeSurat::REM,
                KodeSurat::YUD,
                KodeSurat::KWT,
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
            self::Peminjaman => KodeSurat::DISP,
            self::Skl => KodeSurat::SKL,
            self::Keuangan => KodeSurat::PA,
        };
    }

    /**
     * Ringkasan cakupan dokumen pada kategori deret ini.
     */
    public function deskripsiCakupan(): string
    {
        return match ($this) {
            self::Permohonan => 'Surat keterangan, pengantar, observasi, magang, cuti, izin penelitian/pengabdian, surat tugas, permohonan gedung luar (PP), izin kegiatan (PIK), dan Turnitin.',
            self::Peminjaman => 'Lembar disposisi peminjaman ruangan dan inventaris yang dikelola Fakultas (DISP).',
            self::Skl => 'Deret penomoran tersendiri untuk Surat Keterangan Lulus (SKL) mahasiswa yudisium.',
            self::Keuangan => 'Kwitansi resmi pembayaran praktikum (PA), skripsi (SR), cuti akademik (CT), ujian remedial (REM), yudisium (YUD), dan layanan fakultas (KWT).',
        };
    }
}
