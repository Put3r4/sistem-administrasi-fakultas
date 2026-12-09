<?php

namespace App\Enums;

enum PerihalKontak: string
{
    case PengajuanKerjasama = 'pengajuan_kerjasama';
    case KunjunganNarasumber = 'kunjungan_narasumber';
    case PertanyaanLayanan = 'pertanyaan_layanan';
    case PeminjamanFasilitas = 'peminjaman_fasilitas';
    case VerifikasiDokumen = 'verifikasi_dokumen';
    case KendalaSistem = 'kendala_sistem';
    case Lainnya = 'lainnya';

    /**
     * Label resmi perihal pesan kontak publik.
     */
    public function label(): string
    {
        return match ($this) {
            self::PengajuanKerjasama => 'Pengajuan Kerja Sama & Kemitraan (MoU / Magang / Riset)',
            self::KunjunganNarasumber => 'Permohonan Kunjungan, Narasumber, atau Kegiatan',
            self::PertanyaanLayanan => 'Pertanyaan Layanan & Administrasi Fakultas',
            self::PeminjamanFasilitas => 'Konfirmasi Peminjaman Lab / Ruangan',
            self::VerifikasiDokumen => 'Verifikasi Dokumen Resmi & Surat Dinas',
            self::KendalaSistem => 'Kendala Akun, Login & Sistem',
            self::Lainnya => 'Lainnya / Informasi Umum & Saran Fakultas',
        };
    }
}
