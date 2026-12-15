<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pemeriksaan keunikan lintas peran untuk nomor induk dan nomor WhatsApp.
 *
 * NIM (mahasiswa), NIDN (dosen), dan NIP/NIDN (pejabat) dipakai sebagai satu
 * kumpulan nomor induk: nilai yang sama tidak boleh dipakai dua akun berbeda
 * meskipun perannya beda. Nomor WhatsApp juga unik lintas ketiga profil itu.
 * Akun yang sudah dihapus permanen tidak menghalangi pemakaian kembali,
 * karena baris profilnya sudah dihapus baik jalur hapus-total maupun anonimkan.
 */
class IdentitasAkunUnik
{
    public const PESAN_NOMOR_INDUK = 'Nomor induk ini sudah terdaftar pada akun lain.';

    public const PESAN_NOMOR_WHATSAPP = 'Nomor WhatsApp sudah digunakan akun lain.';

    /**
     * Apakah nomor induk ini sudah dipakai akun selain $kecualiUserId.
     */
    public static function nomorIndukDipakai(mixed $nilai, ?int $kecualiUserId = null): bool
    {
        $bersih = self::bersihkanNomor($nilai);

        if ($bersih === '') {
            return false;
        }

        $tabelKolom = [
            ['profil_mahasiswa', 'nim'],
            ['profil_dosen', 'nidn'],
            ['profil_pejabat', 'nip_nidn'],
        ];

        foreach ($tabelKolom as [$tabel, $kolom]) {
            if (! Schema::hasTable($tabel) || ! Schema::hasColumn($tabel, $kolom)) {
                continue;
            }

            $query = DB::table($tabel)->where($kolom, $bersih);

            if ($kecualiUserId !== null) {
                $query->where('user_id', '!=', $kecualiUserId);
            }

            if ($query->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Apakah nomor WhatsApp ini sudah dipakai akun selain $kecualiUserId.
     */
    public static function nomorWaDipakai(mixed $nilai, ?int $kecualiUserId = null): bool
    {
        $bersih = self::bersihkanNomor($nilai);

        if ($bersih === '') {
            return false;
        }

        foreach (['profil_mahasiswa', 'profil_dosen', 'profil_pejabat'] as $tabel) {
            if (! Schema::hasTable($tabel) || ! Schema::hasColumn($tabel, 'no_wa')) {
                continue;
            }

            $query = DB::table($tabel)->where('no_wa', $bersih);

            if ($kecualiUserId !== null) {
                $query->where('user_id', '!=', $kecualiUserId);
            }

            if ($query->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Aturan validasi untuk nomor induk unik lintas peran.
     */
    public static function aturanNomorInduk(?int $kecualiUserId = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($kecualiUserId): void {
            if (self::nomorIndukDipakai($value, $kecualiUserId)) {
                $fail(self::PESAN_NOMOR_INDUK);
            }
        };
    }

    /**
     * Aturan validasi untuk nomor WhatsApp unik lintas peran.
     */
    public static function aturanNoWa(?int $kecualiUserId = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($kecualiUserId): void {
            if (self::nomorWaDipakai($value, $kecualiUserId)) {
                $fail(self::PESAN_NOMOR_WHATSAPP);
            }
        };
    }

    private static function bersihkanNomor(mixed $nilai): string
    {
        if (! is_scalar($nilai)) {
            return '';
        }

        $teks = trim((string) $nilai);

        return preg_replace('/[^0-9]/', '', $teks) ?? $teks;
    }
}
