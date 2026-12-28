<?php

namespace App\Policies;

use App\Enums\PeranKode;
use App\Models\Dokumen;
use App\Models\User;

class DokumenPolicy
{
    /**
     * Izinkan Super Admin melakukan tindakan baca/unduh, tetapi pembatalan tetap tunduk pada aturan batalkan().
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($ability !== 'batalkan' && $user->punyaPeran(PeranKode::SuperAdmin)) {
            return true;
        }

        return null;
    }

    /**
     * Tentukan apakah pengguna dapat melihat dokumen.
     */
    public function view(User $user, Dokumen $dokumen): bool
    {
        if ($user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan])) {
            return true;
        }

        // Mahasiswa / Dosen hanya dokumen miliknya sendiri
        if ($dokumen->pengajuan_id && $dokumen->pengajuan?->user_id === $user->id) {
            return true;
        }

        // Kaprodi atau Dosen PA terkait berhak melihat dokumen formulir/persetujuan mahasiswa bimbingannya
        if ($user->punyaPeran(PeranKode::Dosen) && $dokumen->pengajuan?->user) {
            if ($dokumen->isFormulirRemedial() && $user->apakahKaprodiDari($dokumen->pengajuan->user)) {
                return true;
            }

            if ($dokumen->pengajuan->butuhAlurTtdLuar() && (
                $user->apakahKaprodiDari($dokumen->pengajuan->user)
                || $user->apakahDosenPaDari($dokumen->pengajuan->user)
            )) {
                return true;
            }
        }

        if ($dokumen->peminjamanRuangan && $dokumen->peminjamanRuangan->user_id === $user->id) {
            return true;
        }

        if ($dokumen->peminjamanInventaris && $dokumen->peminjamanInventaris->user_id === $user->id) {
            return true;
        }

        if ($dokumen->tagihanMahasiswa && (int) $dokumen->tagihanMahasiswa->user_id === (int) $user->id) {
            return true;
        }

        return false;
    }

    /**
     * Tentukan apakah pengguna dapat mengunduh dokumen.
     */
    public function unduh(User $user, Dokumen $dokumen): bool
    {
        // Dokumen dibatalkan hanya boleh diunduh staf/pimpinan; dokumen Menunggu Pengesahan Luar boleh diunduh pemohon untuk dicetak
        if (! $dokumen->isAktifAtauMenungguPengesahanLuar()) {
            return $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin]);
        }

        return $this->view($user, $dokumen);
    }

    /**
     * Tentukan apakah pengguna berwenang membatalkan dokumen resmi.
     * Admin Fakultas, Dekan, dan Super Admin berwenang membatalkan dokumen resmi terbit.
     */
    public function batalkan(User $user, Dokumen $dokumen): bool
    {
        if ($dokumen->isSuratPersetujuanYudisium() || $dokumen->isFormulirRemedial()) {
            return false;
        }

        return $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin]);
    }
}
