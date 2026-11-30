<?php

namespace App\Policies;

use App\Enums\ModePenandatanganan;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\User;

class PengajuanPolicy
{
    /**
     * Tentukan apakah pengguna dapat melihat daftar pengajuan miliknya atau antrean.
     */
    public function viewAny(User $user): bool
    {
        return $user->aksesAktif();
    }

    /**
     * Tentukan apakah pengguna dapat melihat detail pengajuan tertentu.
     */
    public function view(User $user, Pengajuan $pengajuan): bool
    {
        // 1. Pemohon pemilik pengajuan
        if ($pengajuan->user_id === $user->id) {
            return true;
        }

        // 2. Admin Fakultas dan Super Admin dapat melihat semua pengajuan
        if ($user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            return true;
        }

        // 3. Dekan dan Wakil Dekan
        if ($user->punyaPeran([PeranKode::Dekan, PeranKode::WakilDekan])) {
            return true;
        }

        // 4. Dosen berjabatan (misal Kaprodi prodi pemohon)
        if ($user->punyaPeran(PeranKode::Dosen) && $user->dosenBerjabatan()) {
            return true;
        }

        // 5. Dosen Pembimbing Akademik / Skripsi yang terkonfirmasi
        if ($user->punyaPeran(PeranKode::Dosen)) {
            $isRelasiAktif = $user->bimbinganSebagaiDosen()
                ->where('mahasiswa_id', $pengajuan->user_id)
                ->where('status', 'dikonfirmasi')
                ->exists();

            if ($isRelasiAktif) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tentukan apakah pengguna dapat membuat pengajuan untuk layanan ini.
     */
    public function create(User $user, ?Layanan $layanan = null): bool
    {
        if (! $user->aksesAktif()) {
            return false;
        }

        if ($layanan) {
            if (! $layanan->aktif) {
                return false;
            }

            // Validasi kelompok layanan
            if ($layanan->kelompok === 'dosen' && ! $user->punyaPeran(PeranKode::Dosen)) {
                return false;
            }

            // Validasi jadwal operasional layanan
            if ($layanan->butuh_periode && ! $layanan->apakahTerbuka()) {
                return false;
            }
        }

        return true;
    }

    /**
     * Tentukan apakah pengguna dapat mengubah atau memperbarui isian pengajuan (Draf / Perlu Revisi).
     */
    public function update(User $user, Pengajuan $pengajuan): bool
    {
        if ($pengajuan->user_id !== $user->id) {
            return false;
        }

        return in_array($pengajuan->status, [StatusPengajuan::Draf, StatusPengajuan::PerluRevisi], true);
    }

    /**
     * Tentukan apakah pengguna dapat membatalkan pengajuan.
     */
    public function batalkan(User $user, Pengajuan $pengajuan): bool
    {
        if ($pengajuan->user_id !== $user->id) {
            return false;
        }

        // Pemohon hanya dapat membatalkan langsung saat Draf atau Diajukan
        return in_array($pengajuan->status, [StatusPengajuan::Draf, StatusPengajuan::Diajukan], true);
    }

    /**
     * Tentukan apakah pengguna berwenang memverifikasi pengajuan.
     * Admin Fakultas bertindak sebagai verifikator utama serta fallback saat pejabat lain berhalangan.
     */
    public function verifikasi(User $user, Pengajuan $pengajuan): bool
    {
        if (! $user->aksesAktif()) {
            return false;
        }

        // Admin Fakultas dan Super Admin selalu berwenang (termasuk sebagai fallback saat pejabat lain berhalangan)
        if ($user->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin])) {
            return true;
        }

        // Dekan dan Wakil Dekan
        if ($user->punyaPeran([PeranKode::Dekan, PeranKode::WakilDekan])) {
            return true;
        }

        // Kaprodi prodi pemohon
        if ($user->punyaPeran(PeranKode::Dosen) && $user->dosenBerjabatan()) {
            return true;
        }

        return false;
    }

    /**
     * Tentukan apakah pengguna berwenang menerbitkan dokumen resmi untuk pengajuan ini.
     */
    public function terbitkan(User $user, Pengajuan $pengajuan): bool
    {
        if (! $user->aksesAktif()) {
            return false;
        }

        $mode = $pengajuan->layanan?->mode_penandatanganan ?? ModePenandatanganan::AtasNama;
        if (is_string($mode)) {
            $mode = ModePenandatanganan::tryFrom($mode) ?? ModePenandatanganan::AtasNama;
        }

        if ($mode === ModePenandatanganan::PejabatLangsung) {
            return $user->punyaPeran([PeranKode::Dekan, PeranKode::SuperAdmin]);
        }

        return $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin]);
    }
}
