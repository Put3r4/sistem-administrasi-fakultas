<?php

namespace App\Policies;

use App\Enums\PeranKode;
use App\Models\PeriodeAkademik;
use App\Models\User;

class PeriodeAkademikPolicy
{
    /**
     * Tentukan apakah pengguna dapat melihat daftar periode akademik.
     */
    public function viewAny(User $user): bool
    {
        return $user->punyaPeran([
            PeranKode::Dekan,
            PeranKode::WakilDekan,
            PeranKode::SuperAdmin,
            PeranKode::AdminFakultas,
        ]);
    }

    /**
     * Tentukan apakah pengguna dapat melihat rincian periode akademik.
     */
    public function view(User $user, PeriodeAkademik $periode): bool
    {
        return $user->punyaPeran([
            PeranKode::Dekan,
            PeranKode::WakilDekan,
            PeranKode::SuperAdmin,
            PeranKode::AdminFakultas,
        ]);
    }

    /**
     * Tentukan apakah pengguna dapat membuat periode akademik baru.
     */
    public function create(User $user): bool
    {
        return $user->punyaPeran([
            PeranKode::Dekan,
            PeranKode::SuperAdmin,
            PeranKode::AdminFakultas,
        ]);
    }

    /**
     * Tentukan apakah pengguna dapat mengubah data periode akademik.
     */
    public function update(User $user, ?PeriodeAkademik $periode = null): bool
    {
        return $user->punyaPeran([
            PeranKode::Dekan,
            PeranKode::SuperAdmin,
            PeranKode::AdminFakultas,
        ]);
    }

    /**
     * Tentukan apakah pengguna dapat menghapus periode akademik.
     */
    public function delete(User $user, ?PeriodeAkademik $periode = null): bool
    {
        return $user->punyaPeran([
            PeranKode::Dekan,
            PeranKode::SuperAdmin,
            PeranKode::AdminFakultas,
        ]);
    }

    /**
     * Tentukan apakah pengguna dapat mengaktifkan periode akademik.
     */
    public function aktifkan(User $user, ?PeriodeAkademik $periode = null): bool
    {
        return $user->punyaPeran([
            PeranKode::Dekan,
            PeranKode::SuperAdmin,
            PeranKode::AdminFakultas,
        ]);
    }

    /**
     * Tentukan apakah pengguna dapat mengatur jadwal operasional layanan.
     */
    public function kelolaJadwal(User $user): bool
    {
        return $user->punyaPeran([
            PeranKode::Dekan,
            PeranKode::SuperAdmin,
            PeranKode::AdminFakultas,
        ]);
    }

    /**
     * Tentukan apakah pengguna dapat mengelola agenda kalender akademik.
     */
    public function kelolaAgenda(User $user): bool
    {
        return $user->punyaPeran([
            PeranKode::Dekan,
            PeranKode::SuperAdmin,
            PeranKode::AdminFakultas,
        ]);
    }
}
