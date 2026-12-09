<?php

namespace App\Policies;

use App\Enums\PeranKode;
use App\Models\TagihanMahasiswa;
use App\Models\User;

class TagihanMahasiswaPolicy
{
    /**
     * Izinkan Super Admin melakukan tindakan administratif (kecuali kirim pembayaran milik mahasiswa).
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($ability !== 'bayar' && $user->punyaPeran(PeranKode::SuperAdmin)) {
            return true;
        }

        return null;
    }

    /**
     * Lihat detail tagihan mahasiswa.
     */
    public function view(User $user, TagihanMahasiswa $tagihanMahasiswa): bool
    {
        if ($user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan])) {
            return true;
        }

        return (int) $tagihanMahasiswa->user_id === (int) $user->id;
    }

    /**
     * Kirim / unggah bukti pembayaran (khusus mahasiswa pemilik tagihan).
     */
    public function bayar(User $user, TagihanMahasiswa $tagihanMahasiswa): bool
    {
        return (int) $tagihanMahasiswa->user_id === (int) $user->id
            && $user->punyaPeran(PeranKode::Mahasiswa);
    }

    /**
     * Unduh kwitansi tagihan resmi.
     */
    public function unduhKwitansi(User $user, TagihanMahasiswa $tagihanMahasiswa): bool
    {
        $dokumen = $tagihanMahasiswa->dokumen;
        if ($dokumen && ! $dokumen->isSah()) {
            return $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin]);
        }

        return $this->view($user, $tagihanMahasiswa);
    }

    /**
     * Buka kembali akses bayar bagi mahasiswa berstatus Tidak Bayar.
     */
    public function bukaAkses(User $user, TagihanMahasiswa $tagihanMahasiswa): bool
    {
        return $user->punyaPeran(PeranKode::AdminFakultas);
    }

    /**
     * Verifikasi atau kembalikan revisi bukti pembayaran mahasiswa.
     */
    public function verifikasi(User $user, TagihanMahasiswa $tagihanMahasiswa): bool
    {
        return $user->punyaPeran(PeranKode::AdminFakultas);
    }
}
