<?php

namespace App\Policies;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusPeminjamanInventaris;
use App\Models\PeminjamanInventaris;
use App\Models\User;

class PeminjamanInventarisPolicy
{
    /**
     * Tentukan apakah pengguna dapat melihat daftar peminjaman miliknya atau antrean.
     */
    public function viewAny(User $user): bool
    {
        return $user->aksesAktif();
    }

    /**
     * Tentukan apakah pengguna dapat melihat detail permohonan peminjaman inventaris tertentu.
     */
    public function view(User $user, PeminjamanInventaris $peminjaman): bool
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

        // 4. Kepala Lab yang cakupan prodinya menaungi salah satu/semua barang
        if ($user->punyaPeran(PeranKode::Dosen)) {
            $peminjaman->loadMissing('details.inventaris.ruangan.prodis');
            $prodiIdsBarang = $peminjaman->details->flatMap(function ($d) {
                return $d->inventaris?->ruangan?->prodis->pluck('id') ?? collect();
            })->unique()->toArray();

            if (! empty($prodiIdsBarang)) {
                $isKalabCakupan = $user->jabatanAktif()
                    ->where('jenis', JenisJabatan::KepalaLab)
                    ->whereIn('prodi_id', $prodiIdsBarang)
                    ->exists();

                if ($isKalabCakupan) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Tentukan apakah pengguna dapat menyetujui peminjaman inventaris.
     * Admin Fakultas & Super Admin berwenang untuk semua barang.
     * Kepala Lab berwenang HANYA bila SEMUA barang berada di ruangan dalam cakupannya.
     * Dekan, Wakil Dekan, Mahasiswa, dan Dosen biasa dilarang (deny by default -> 403).
     */
    public function setujui(User $user, PeminjamanInventaris $peminjaman): bool
    {
        if (! $user->aksesAktif()) {
            return false;
        }

        if ($user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            return true;
        }

        if ($user->punyaPeran(PeranKode::Dosen)) {
            return $user->isKepalaLabUntukPeminjamanInventaris($peminjaman);
        }

        return false;
    }

    /**
     * Tentukan apakah pengguna dapat menolak peminjaman inventaris.
     */
    public function tolak(User $user, PeminjamanInventaris $peminjaman): bool
    {
        return $this->setujui($user, $peminjaman);
    }

    /**
     * Tentukan apakah pengguna dapat mencatat serah terima fisik barang.
     */
    public function serahTerima(User $user, PeminjamanInventaris $peminjaman): bool
    {
        if (! $user->aksesAktif()) {
            return false;
        }

        if ($user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            return true;
        }

        if ($user->punyaPeran(PeranKode::Dosen)) {
            return $user->isKepalaLabUntukPeminjamanInventaris($peminjaman);
        }

        return false;
    }

    /**
     * Tentukan apakah pengguna dapat mengonfirmasi pengembalian barang.
     */
    public function konfirmasiPengembalian(User $user, PeminjamanInventaris $peminjaman): bool
    {
        if (! $user->aksesAktif()) {
            return false;
        }

        if ($user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            return true;
        }

        if ($user->punyaPeran(PeranKode::Dosen)) {
            return $user->isKepalaLabUntukPeminjamanInventaris($peminjaman);
        }

        return false;
    }

    /**
     * Tentukan apakah pengguna dapat mengajukan peminjaman inventaris.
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
     * Tentukan apakah pengguna dapat membatalkan permohonan peminjaman inventaris.
     * Pemohon (atau Super Admin) dapat membatalkan miliknya saat Diajukan, Perlu Revisi, atau Ditolak.
     */
    public function batalkan(User $user, PeminjamanInventaris $peminjaman): bool
    {
        if ($peminjaman->user_id !== $user->id && ! $user->punyaPeran(PeranKode::SuperAdmin)) {
            return false;
        }

        return $peminjaman->status?->bisaDibatalkanPemohon() ?? false;
    }

    /**
     * Petugas verifikasi (Admin Fakultas / Super Admin / Kepala Lab cakupan) membatalkan permohonan.
     */
    public function batalkanOlehPetugas(User $user, PeminjamanInventaris $peminjaman): bool
    {
        if (! ($peminjaman->status?->bisaDibatalkanPetugas() ?? false)) {
            return false;
        }

        return $this->setujui($user, $peminjaman);
    }

    /**
     * Swafoto pengajuan kini wajib di form ajukan; endpoint legacy dinonaktifkan.
     */
    public function unggahSelfieMulai(User $user, PeminjamanInventaris $peminjaman): bool
    {
        return false;
    }

    /**
     * Swafoto pengembalian: hanya pemohon, saat barang Sedang Dipinjam atau Terlambat.
     */
    public function unggahSelfieKembali(User $user, PeminjamanInventaris $peminjaman): bool
    {
        return $user->aksesAktif()
            && (int) $peminjaman->user_id === (int) $user->id
            && in_array($peminjaman->status, [
                StatusPeminjamanInventaris::Dipinjam,
                StatusPeminjamanInventaris::Terlambat,
            ], true);
    }

    /**
     * Tentukan apakah pengguna dapat mengunduh dokumen lembar disposisi.
     */
    public function unduhDisposisi(User $user, PeminjamanInventaris $peminjaman): bool
    {
        if (! in_array($peminjaman->status, [
            StatusPeminjamanInventaris::Disetujui,
            StatusPeminjamanInventaris::Dipinjam,
            StatusPeminjamanInventaris::Dikembalikan,
            StatusPeminjamanInventaris::MenungguKonfirmasi,
            StatusPeminjamanInventaris::Terlambat,
            StatusPeminjamanInventaris::Selesai,
            StatusPeminjamanInventaris::SelesaiCatatan,
        ], true)) {
            return false;
        }

        if (! $peminjaman->dokumen_id) {
            return false;
        }

        return $this->view($user, $peminjaman);
    }
}
