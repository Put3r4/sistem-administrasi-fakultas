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
        };
    }
}
