<?php

namespace App\Policies;

use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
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
        // 1. Pemohon pemilik pengajuan selalu berhak melihat pengajuannya sendiri (termasuk Draf & Dibatalkan)
        if ((int) $pengajuan->user_id === (int) $user->id) {
            return true;
        }

        // Pengajuan Draf yudisium boleh dilihat PA/Kaprodi setelah mahasiswa mengirim ke PA
        if ($pengajuan->adalahDrafAtauDibatalkan()) {
            $pengajuan->loadMissing(['yudisium', 'layanan']);
            $tahap = $pengajuan->yudisium?->tahap;
            $tahapVal = $tahap instanceof TahapYudisium ? $tahap->value : (string) ($tahap ?? '');
            $drafYudisium = ($pengajuan->layanan?->kode === '15_16' || $pengajuan->layanan?->slug === 'yudisium')
                && $tahapVal !== ''
                && $tahapVal !== TahapYudisium::Persiapan->value;

            $dosenTerkait = ($pengajuan->yudisium && (int) $pengajuan->yudisium->dosen_pa_id === (int) $user->id)
                || ($pengajuan->yudisium && (int) $pengajuan->yudisium->kaprodi_id === (int) $user->id)
                || ($user->punyaPeran(PeranKode::Dosen) && $user->apakahKaprodiDari($pengajuan->user));

            if (! ($drafYudisium && $dosenTerkait && $user->punyaPeran([PeranKode::Dosen, PeranKode::SuperAdmin]))) {
                return false;
            }
        }

        // 2. Admin Fakultas dan Super Admin dapat melihat semua pengajuan yang telah diajukan
        if ($user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            return true;
        }

        // 3. Dekan dan Wakil Dekan
        if ($user->punyaPeran([PeranKode::Dekan, PeranKode::WakilDekan])) {
            return true;
        }

        // 4. Dosen berjabatan struktural prodi atau pembimbing akademik/skripsi terkait
        if ($user->punyaPeran(PeranKode::Dosen)) {
            $pemohon = $pengajuan->user;

            if ($pemohon && (
                $user->apakahKaprodiDari($pemohon)
                || $user->apakahSekprodiDari($pemohon)
                || $user->apakahDosenPaDari($pemohon)
                || $user->apakahPembimbingDari($pemohon)
            )) {
                return true;
            }

            if ($pengajuan->yudisium && (int) $pengajuan->yudisium->dosen_pa_id === (int) $user->id) {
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

            // Pembatasan layanan 05_* khusus untuk konteks peran Dosen
            $ruteDosen = request()->routeIs('dasbor.dosen.*');
            $ruteMahasiswa = request()->routeIs('dasbor.mahasiswa.*');
            $peranAktif = str_replace('-', '_', strtolower((string) session('peran_aktif', '')));
            $sebagaiDosen = $user->punyaPeran(PeranKode::Dosen) && (
                $ruteDosen
                || (! $ruteMahasiswa && ! ($user->punyaPeran(PeranKode::Mahasiswa) && $peranAktif === 'mahasiswa'))
            );

            if ($sebagaiDosen && $layanan->kode === '05_data_penelitian') {
                return false;
            }

            if ($sebagaiDosen && $layanan->kode === '05_kunjungan_industri' && ! $user->apakahPimpinanProdiAktif()) {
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
     * Tentukan apakah pengguna dapat mengubah atau memperbarui isian pengajuan (Draf / Perlu Revisi / Ditolak).
     */
    public function update(User $user, Pengajuan $pengajuan): bool
    {
        if ($pengajuan->user_id !== $user->id) {
            return false;
        }

        return in_array($pengajuan->status, [StatusPengajuan::Draf, StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak], true);
    }

    /**
     * Tentukan apakah pengguna dapat membatalkan pengajuan.
     */
    public function batalkan(User $user, Pengajuan $pengajuan): bool
    {
        if ($pengajuan->user_id !== $user->id) {
            return false;
        }

        // Pemohon dapat membatalkan langsung saat Draf, Diajukan, Perlu Revisi, atau Ditolak
        return in_array($pengajuan->status, [StatusPengajuan::Draf, StatusPengajuan::Diajukan, StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak], true);
    }

    /**
     * Tentukan apakah pengguna berwenang memverifikasi pengajuan.
     * Admin Fakultas bertindak sebagai verifikator utama serta fallback saat pejabat lain berhalangan.
     */
    public function verifikasi(User $user, Pengajuan $pengajuan): bool
    {
        if (! $user->aksesAktif() || $pengajuan->adalahDrafAtauDibatalkan()) {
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
        $pemohon = $pengajuan->user;
        if ($user->punyaPeran(PeranKode::Dosen) && $pemohon && $user->apakahKaprodiDari($pemohon)) {
            return true;
        }

        return false;
    }

    /**
     * Tentukan apakah pengguna berwenang menerbitkan dokumen resmi untuk pengajuan ini.
     */
    public function terbitkan(User $user, Pengajuan $pengajuan): bool
    {
        if (! $user->aksesAktif() || $pengajuan->adalahDrafAtauDibatalkan()) {
            return false;
        }

        return $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin]);
    }
}
