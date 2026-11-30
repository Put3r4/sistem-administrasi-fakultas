<?php

namespace App\Policies;

use App\Enums\PeranKode;
use App\Models\RelasiAkademik;
use App\Models\User;

class RelasiAkademikPolicy
{
    /**
     * Tentukan apakah pengguna diizinkan melihat relasi akademik.
     */
    public function view(User $user, RelasiAkademik $relasi): bool
    {
        if ($user->punyaPeran(PeranKode::SuperAdmin)) {
            return true;
        }

        if ((int) $user->id === (int) $relasi->mahasiswa_id) {
            return true;
        }

        if ((int) $user->id === (int) $relasi->dosen_id) {
            return true;
        }

        return false;
    }

    /**
     * Tentukan apakah pengguna diizinkan mengajukan relasi PA atau Pembimbing.
     * Hanya mahasiswa untuk dirinya sendiri. Super Admin TIDAK boleh.
     */
    public function create(User $user): bool
    {
        return $user->punyaPeran(PeranKode::Mahasiswa);
    }

    /**
     * Tentukan apakah pengguna diizinkan mengonfirmasi relasi akademik.
     * HANYA dosen yang dituju pada relasi tersebut.
     * Super Admin TIDAK otomatis lolos.
     */
    public function konfirmasi(User $user, RelasiAkademik $relasi): bool
    {
        return $user->punyaPeran(PeranKode::Dosen)
            && (int) $user->id === (int) $relasi->dosen_id;
    }

    /**
     * Tentukan apakah pengguna diizinkan menolak pengajuan relasi akademik.
     * HANYA dosen yang dituju pada relasi tersebut.
     */
    public function tolak(User $user, RelasiAkademik $relasi): bool
    {
        return $user->punyaPeran(PeranKode::Dosen)
            && (int) $user->id === (int) $relasi->dosen_id;
    }

    /**
     * Tentukan apakah pengguna diizinkan mengakhiri relasi akademik.
     * Diizinkan untuk Super Admin atau dosen pada relasi tersebut.
     */
    public function akhiri(User $user, RelasiAkademik $relasi): bool
    {
        if ($user->punyaPeran(PeranKode::SuperAdmin)) {
            return true;
        }

        return $user->punyaPeran(PeranKode::Dosen)
            && (int) $user->id === (int) $relasi->dosen_id;
    }

    /**
     * Tentukan apakah pengguna diizinkan melakukan override / penetapan langsung relasi.
     * Khusus Super Admin dengan alasan wajib.
     */
    public function override(User $user): bool
    {
        return $user->punyaPeran(PeranKode::SuperAdmin);
    }
}
