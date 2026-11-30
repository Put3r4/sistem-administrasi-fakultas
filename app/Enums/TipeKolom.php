<?php

namespace App\Enums;

enum TipeKolom: string
{
    case Teks = 'teks';
    case AreaTeks = 'area_teks';
    case Angka = 'angka';
    case Tanggal = 'tanggal';
    case RentangTanggal = 'rentang_tanggal';
    case Pilihan = 'pilihan';
    case PilihanBertingkat = 'pilihan_bertingkat';
    case AnggotaKelompok = 'anggota_kelompok';
    case OtomatisDariAkun = 'otomatis_dari_akun';
    case UnggahBerkas = 'unggah_berkas';
    case PilihDosen = 'pilih_dosen';
    case Persen = 'persen';

    /**
     * Label komponen formulir input dinamis.
     */
    public function label(): string
    {
        return match ($this) {
            self::Teks => 'Teks Singkat',
            self::AreaTeks => 'Teks Paragraf / Area Teks',
            self::Angka => 'Nilai Numerik',
            self::Tanggal => 'Pilihan Tanggal',
            self::RentangTanggal => 'Rentang Tanggal Mulai & Selesai',
            self::Pilihan => 'Pilihan Dropdown',
            self::PilihanBertingkat => 'Pilihan Dropdown Bertingkat',
            self::AnggotaKelompok => 'Daftar Anggota Kelompok',
            self::OtomatisDariAkun => 'Otomatis dari Akun Pengguna',
            self::UnggahBerkas => 'Slot Unggah Berkas',
            self::PilihDosen => 'Pemilih Dosen Aktif',
            self::Persen => 'Nilai Persentase (%)',
        };
    }
}
