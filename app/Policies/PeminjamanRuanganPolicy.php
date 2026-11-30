<?php

namespace App\Policies;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\PeminjamanRuangan;
use App\Models\User;

class PeminjamanRuanganPolicy
{
    /**
     * Tentukan apakah pengguna dapat melihat daftar peminjaman miliknya atau antrean.
     */
    public function viewAny(User $user): bool
    {
        return $user->aksesAktif();
    }

    /**
     * Tentukan apakah pengguna dapat melihat detail permohonan peminjaman ruangan tertentu.
     */
    public function view(User $user, PeminjamanRuangan $peminjaman): bool
    {
        // 1. Pemohon pemilik peminjaman
        if ($peminjaman->user_id === $user->id) {
            return true;
        }

        // 2. Super Admin & Admin Fakultas berwenang melihat semua
        if ($user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            return true;
        }

        // 3. Pimpinan (Dekan & Wakil Dekan) melihat semua
        if ($user->punyaPeran([PeranKode::Dekan, PeranKode::WakilDekan])) {
            return true;
        }

        // 4. Kepala Lab yang cakupan prodinya menaungi ruangan laboratorium ini
        if ($user->punyaPeran(PeranKode::Dosen)) {
            $prodiIds = $peminjaman->ruangan?->prodis()->pluck('prodi.id')->toArray() ?? [];
            if (! empty($prodiIds)) {
                $isKalabCakupan = $user->jabatanAktif()
                    ->where('jenis', JenisJabatan::KepalaLab)
                    ->whereIn('prodi_id', $prodiIds)
                    ->exists();

                if ($isKalabCakupan) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Tentukan apakah pengguna dapat mengajukan peminjaman ruangan.
     * Hanya akun aktif dengan peran Mahasiswa atau Dosen.
     */
    public function create(User $user): bool
    {
        if (! $user->aksesAktif()) {
            return false;
        }

        return $user->punyaPeran([PeranKode::Mahasiswa, PeranKode::Dosen]);
    }

    /**
     * Tentukan apakah pengguna dapat menyetujui peminjaman ruangan.
     * Admin Fakultas & Super Admin berwenang untuk semua ruangan.
     * Kepala Lab berwenang hanya untuk ruangan laboratorium dalam cakupan prodinya.
     * Dekan, Wakil Dekan, Mahasiswa, dan Dosen biasa dilarang (deny by default -> 403).
     */
    public function setujui(User $user, PeminjamanRuangan $peminjaman): bool
    {
        if (! $user->aksesAktif()) {
            return false;
        }

        if ($user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            return true;
        }

        if ($user->punyaPeran(PeranKode::Dosen) && $peminjaman->ruangan) {
            return $user->isKepalaLabUntukRuangan($peminjaman->ruangan);
        }

        return false;
    }

    /**
     * Tentukan apakah pengguna dapat menolak peminjaman ruangan.
     */
    public function tolak(User $user, PeminjamanRuangan $peminjaman): bool
    {
        return $this->setujui($user, $peminjaman);
    }

    /**
     * Tentukan apakah pengguna dapat membatalkan permohonan peminjaman ruangan.
     * Pemohon hanya dapat membatalkan miliknya dan hanya selama status masih Diajukan.
     */
    public function batalkan(User $user, PeminjamanRuangan $peminjaman): bool
    {
        if ($peminjaman->user_id !== $user->id && ! $user->punyaPeran(PeranKode::SuperAdmin)) {
            return false;
        }

        return $peminjaman->status === StatusPeminjamanRuangan::Diajukan;
    }

    /**
     * Tentukan apakah pengguna dapat mengunduh dokumen lembar disposisi.
     */
    public function unduhDisposisi(User $user, PeminjamanRuangan $peminjaman): bool
    {
        if ($peminjaman->status !== StatusPeminjamanRuangan::Disetujui && $peminjaman->status !== StatusPeminjamanRuangan::Selesai) {
            return false;
        }

        if (! $peminjaman->dokumen_id) {
            return false;
        }

        return $this->view($user, $peminjaman);
    }
}
