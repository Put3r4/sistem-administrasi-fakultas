<?php

namespace App\Policies;

use App\Enums\PeranKode;
use App\Models\Tagihan;
use App\Models\User;

class TagihanPolicy
{
    /**
     * Izinkan Super Admin melakukan seluruh tindakan.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->punyaPeran(PeranKode::SuperAdmin)) {
            return true;
        }

        return null;
    }

    /**
     * Lihat daftar tagihan & statistik rekap.
     */
    public function viewAny(User $user): bool
    {
        return $user->punyaPeran([
            PeranKode::AdminFakultas,
            PeranKode::Dekan,
            PeranKode::WakilDekan,
        ]);
    }

    /**
     * Lihat detail tagihan.
     */
    public function view(User $user, Tagihan $tagihan): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Buat tagihan baru.
     */
    public function create(User $user): bool
    {
        return $user->punyaPeran(PeranKode::AdminFakultas);
    }

    /**
     * Ubah tagihan atau kelola penerima.
     */
    public function update(User $user, Tagihan $tagihan): bool
    {
        return $user->punyaPeran(PeranKode::AdminFakultas);
    }

    /**
     * Tutup tagihan secara manual.
     */
    public function tutup(User $user, Tagihan $tagihan): bool
    {
        return $user->punyaPeran(PeranKode::AdminFakultas);
    }

    /**
     * Ekspor rekapitulasi tagihan ke Excel.
     */
    public function ekspor(User $user): bool
    {
        return $this->viewAny($user);
    }
}
