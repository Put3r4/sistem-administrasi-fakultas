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

        // 4. Kepala Lab yang cakupan prodinya menaungi salah satu ruangan di detail
        if ($user->punyaPeran(PeranKode::Dosen)) {
            $peminjaman->loadMissing(['details.ruangan.prodis', 'ruangan.prodis']);
            $prodiIds = $peminjaman->details
                ->flatMap(fn ($d) => $d->ruangan?->prodis?->pluck('id') ?? collect())
                ->merge($peminjaman->ruangan?->prodis?->pluck('id') ?? collect())
                ->unique()
                ->filter()
                ->values()
                ->all();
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

        if ($user->punyaPeran(PeranKode::Dosen)) {
            $peminjaman->loadMissing(['details.ruangan', 'ruangan']);
            $ruangs = $peminjaman->details->map(fn ($d) => $d->ruangan)->filter();
            if ($ruangs->isEmpty() && $peminjaman->ruangan) {
                $ruangs = collect([$peminjaman->ruangan]);
            }

            if ($ruangs->isEmpty()) {
                return false;
            }

            return $ruangs->every(fn ($r) => $user->isKepalaLabUntukRuangan($r));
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
     * Tentukan apakah pengguna dapat memverifikasi penyelesaian atau menolak swafoto peminjaman ruangan.
     */
    public function verifikasiSelesai(User $user, PeminjamanRuangan $peminjaman): bool
    {
        return $this->setujui($user, $peminjaman);
    }

    /**
     * Tentukan apakah pengguna dapat membatalkan permohonan peminjaman ruangan.
     * Pemohon (atau Super Admin) dapat membatalkan miliknya saat Diajukan, Perlu Revisi, atau Ditolak.
     */
    public function batalkan(User $user, PeminjamanRuangan $peminjaman): bool
    {
        if ($peminjaman->user_id !== $user->id && ! $user->punyaPeran(PeranKode::SuperAdmin)) {
            return false;
        }

        return $peminjaman->status?->bisaDibatalkanPemohon() ?? false;
    }

    /**
     * Petugas verifikasi (Admin Fakultas / Super Admin / Kepala Lab cakupan) membatalkan permohonan.
     */
    public function batalkanOlehPetugas(User $user, PeminjamanRuangan $peminjaman): bool
    {
        if (! ($peminjaman->status?->bisaDibatalkanPetugas() ?? false)) {
            return false;
        }

        return $this->setujui($user, $peminjaman);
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
