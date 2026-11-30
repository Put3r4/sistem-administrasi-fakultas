<?php

namespace App\Policies;

use App\Enums\PeranKode;
use App\Models\JabatanDosen;
use App\Models\User;

class JabatanDosenPolicy
{
    /**
     * Tentukan apakah pengguna diizinkan melihat daftar jabatan dosen.
     * Super Admin, Admin Fakultas, Dekan, dan Wakil Dekan diizinkan.
     */
    public function viewAny(User $user): bool
    {
        return $user->punyaPeran(PeranKode::SuperAdmin)
            || $user->punyaPeran(PeranKode::AdminFakultas)
            || $user->punyaPeran(PeranKode::Dekan)
            || $user->punyaPeran(PeranKode::WakilDekan);
    }

    /**
     * Tentukan apakah pengguna diizinkan melihat detail jabatan dosen.
     */
    public function view(User $user, JabatanDosen $jabatan): bool
    {
        if ($this->viewAny($user)) {
            return true;
        }

        return (int) $user->id === (int) $jabatan->dosen_id;
    }

    /**
     * Tentukan apakah pengguna diizinkan menetapkan jabatan dosen.
     * Hanya Super Admin dan Dekan yang diizinkan.
     */
    public function create(User $user): bool
    {
        return $user->punyaPeran(PeranKode::SuperAdmin)
            || $user->punyaPeran(PeranKode::Dekan);
    }

    /**
     * Tentukan apakah pengguna diizinkan mengubah / memperbarui jabatan dosen.
     * Hanya Super Admin dan Dekan yang diizinkan.
     */
    public function update(User $user, JabatanDosen $jabatan): bool
    {
        return $user->punyaPeran(PeranKode::SuperAdmin)
            || $user->punyaPeran(PeranKode::Dekan);
    }

    /**
     * Tentukan apakah pengguna diizinkan mengakhiri / menghapus jabatan dosen.
     * Hanya Super Admin dan Dekan yang diizinkan.
     */
    public function delete(User $user, JabatanDosen $jabatan): bool
    {
        return $user->punyaPeran(PeranKode::SuperAdmin)
            || $user->punyaPeran(PeranKode::Dekan);
    }
}
