<?php

namespace App\Enums;

enum KodeSurat: string
{
    case SPP = 'SPP';
    case STD = 'STD';
    case STM = 'STM';
    case PIK = 'PIK';
    case PP = 'PP';
    case DISP = 'DISP';
    case SKT = 'SKT';
    case SE = 'SE';
    case FCA = 'FCA';
    case FAK = 'FAK';
    case SKL = 'SKL';
    case OB = 'OB';
    case AK = 'AK';
    case PA = 'PA';
    case SR = 'SR';
    case CT = 'CT';
    case REM = 'REM';
    case YUD = 'YUD';
    case KWT = 'KWT';
    case SPY = 'SPY';
    case FRM = 'FRM';

    /**
     * Label resmi klasifikasi surat dinas FRS UTS.
     */
    public function label(): string
    {
        return match ($this) {
            self::SPP => 'Surat Pengantar Permohonan (SPP)',
            self::STD => 'Surat Tugas Dosen (STD)',
            self::STM => 'Surat Tugas Mahasiswa (STM)',
            self::PIK => 'Permohonan Izin Kunjungan (PIK)',
            self::PP => 'Permohonan Peminjaman (PP)',
            self::DISP => 'Lembar Disposisi (DISP)',
            self::SKT => 'Surat Keterangan Turnitin (SKT)',
            self::SE => 'Surat Edaran Dekanat (SE)',
            self::FCA => 'Formulir Cuti Akademik (FCA)',
            self::FAK => 'Formulir Aktif Kuliah Kembali (FAK)',
            self::SKL => 'Surat Keterangan Lulus (SKL)',
            self::OB => 'Surat Izin Observasi (OB)',
            self::AK => 'Permohonan Izin Penelitian Dosen (AK)',
            self::PA => 'Kwitansi Pembayaran Praktikum (PA)',
            self::SR => 'Kwitansi Pembayaran Skripsi (SR)',
            self::CT => 'Kwitansi Pembayaran Cuti Akademik (CT)',
            self::REM => 'Kwitansi Pembayaran Ujian Remedial (REM)',
            self::YUD => 'Kwitansi Pembayaran Yudisium (YUD)',
            self::KWT => 'Kwitansi Pembayaran Layanan (KWT)',
            self::SPY => 'Surat Persetujuan Yudisium (SPY)',
            self::FRM => 'Formulir Pendaftaran Remedial (FRM)',
        };
    }

    /**
     * Kategori deret penomoran surat untuk kode klasifikasi ini.
     */
    public function kategoriNomor(): KategoriNomorSurat
    {
        return match ($this) {
            self::DISP => KategoriNomorSurat::Peminjaman,
            self::SKL => KategoriNomorSurat::Skl,
            self::PA, self::SR, self::CT, self::REM, self::YUD, self::KWT => KategoriNomorSurat::Keuangan,
            default => KategoriNomorSurat::Permohonan,
        };
    }
}
