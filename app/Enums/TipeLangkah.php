<?php

namespace App\Enums;

enum TipeLangkah: string
{
    case IsiFormulir = 'isi_formulir';
    case UnggahBerkas = 'unggah_berkas';
    case VerifikasiAdmin = 'verifikasi_admin';
    case PersetujuanPejabat = 'persetujuan_pejabat';
    case UnduhFormulirCetak = 'unduh_formulir_cetak';
    case UnggahUlangBerkasTtd = 'unggah_ulang_berkas_ttd';
    case KonfirmasiPembayaran = 'konfirmasi_pembayaran';
    case PenerbitanDokumen = 'penerbitan_dokumen';

    /**
     * Label tahapan alur generik.
     */
    public function label(): string
    {
        return match ($this) {
            self::IsiFormulir => 'Pengisian Formulir Permohonan',
            self::UnggahBerkas => 'Pengunggahan Berkas Persyaratan',
            self::VerifikasiAdmin => 'Verifikasi Berkas oleh Admin FRS',
            self::PersetujuanPejabat => 'Persetujuan Pejabat Berwenang',
            self::UnduhFormulirCetak => 'Pengunduhan Formulir Cetak',
            self::UnggahUlangBerkasTtd => 'Unggah Ulang Berkas Bertanda Tangan',
            self::KonfirmasiPembayaran => 'Konfirmasi Pembayaran Administrasi',
            self::PenerbitanDokumen => 'Penerbitan Dokumen Resmi Ber-QR',
        };
    }
}
