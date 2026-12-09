<?php

namespace App\Enums;

enum JenisBerkas: string
{
    case Ktm = 'ktm';
    case Identitas = 'identitas';
    case SkJabatan = 'sk_jabatan';
    case Krs = 'krs';
    case Pengajuan = 'pengajuan';
    case Persyaratan = 'persyaratan';
    case DokumenTerbit = 'dokumen_terbit';
    case SelfiePeminjaman = 'selfie_peminjaman';
    case BuktiPerubahanData = 'bukti_perubahan_data';
    case DokumenOrmawa = 'dokumen_ormawa';
    case BuktiPembayaranTagihan = 'bukti_pembayaran_tagihan';
    case Lainnya = 'lainnya';

    /**
     * Dapatkan label bahasa Indonesia untuk jenis berkas.
     */
    public function label(): string
    {
        return match ($this) {
            self::Ktm => 'Kartu Tanda Mahasiswa (KTM)',
            self::Identitas => 'Identitas Resmi (KTP/SIM)',
            self::SkJabatan => 'Surat Keputusan Jabatan',
            self::Krs => 'Kartu Rencana Studi (KRS)',
            self::Pengajuan => 'Berkas Pengajuan Layanan',
            self::Persyaratan => 'Berkas Persyaratan Layanan',
            self::DokumenTerbit => 'Dokumen Terbit Resmi',
            self::SelfiePeminjaman => 'Foto Selfie Peminjaman (Privat)',
            self::BuktiPerubahanData => 'Bukti Pendukung Perubahan Data Identitas',
            self::DokumenOrmawa => 'Dokumen Organisasi Mahasiswa (Ormawa)',
            self::BuktiPembayaranTagihan => 'Bukti Pembayaran Tagihan',
            self::Lainnya => 'Berkas Lainnya',
        };
    }
}
