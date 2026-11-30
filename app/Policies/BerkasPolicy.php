<?php

namespace App\Policies;

use App\Enums\JenisBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Models\Berkas;
use App\Models\PrestasiMahasiswa;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class BerkasPolicy
{
    /**
     * Tentukan apakah pengguna diizinkan melihat / pratinjau berkas privat.
     */
    public function view(User $user, Berkas $berkas): bool
    {
        // 0. Jika berkas adalah dokumen resmi yang telah dibatalkan/dinonaktifkan, pemohon dikunci total
        $jenisValue = $berkas->jenis instanceof JenisBerkas ? $berkas->jenis->value : (string) $berkas->jenis;
        if ($jenisValue === JenisBerkas::DokumenTerbit->value && ! $berkas->aktif) {
            return $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas, PeranKode::Dekan]);
        }

        // 1. Pemilik / pengunggah berkas selalu berhak melihat berkasnya sendiri
        if ((int) $user->id === (int) $berkas->diunggah_oleh) {
            return true;
        }

        // 2. Super Admin memiliki hak akses penuh ke seluruh berkas sistem
        if ($user->punyaPeran(PeranKode::SuperAdmin)) {
            return true;
        }

        // 3. Hak akses khusus untuk berkas pengajuan layanan
        if ($berkas->pengajuan_id) {
            $pengajuan = $berkas->pengajuan;

            // Pemilik pengajuan berhak melihat seluruh berkas pengajuannya
            if ($pengajuan && (int) $pengajuan->user_id === (int) $user->id) {
                return true;
            }

            // Admin Fakultas, Dekan, dan Wakil Dekan berhak melihat berkas pengajuan
            if ($user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan])) {
                return true;
            }

            // Dosen Berjabatan (Kaprodi/Sekprodi/Kepala Lab) & Dosen PA/Pembimbing
            if ($pengajuan && $pengajuan->user) {
                $pemohon = $pengajuan->user;

                // Kaprodi prodi pemohon
                if ($user->apakahKaprodiDari($pemohon)) {
                    return true;
                }

                // Dosen PA atau Pembimbing yang relasinya telah terkonfirmasi
                if ($user->apakahDosenPaDari($pemohon) || $user->apakahPembimbingDari($pemohon)) {
                    return true;
                }
            }
        }

        // 4. Hak akses untuk berkas pendataan prestasi mahasiswa
        if (Schema::hasTable('prestasi_mahasiswa')) {
            $prestasi = PrestasiMahasiswa::where('berkas_sertifikat_id', $berkas->id)
                ->orWhere('berkas_dokumentasi_id', $berkas->id)
                ->first();

            if ($prestasi) {
                if ((int) $prestasi->user_id === (int) $user->id) {
                    return true;
                }

                if ($user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin])) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Tentukan apakah pengguna diizinkan mengunduh berkas fisik privat.
     */
    public function download(User $user, Berkas $berkas): bool
    {
        return $this->view($user, $berkas);
    }

    /**
     * Tentukan apakah pengguna diizinkan mengunggah berkas baru.
     */
    public function create(User $user): bool
    {
        return $user->aksesAktif();
    }

    /**
     * Tentukan apakah pengguna diizinkan menghapus berkas unggahan.
     * Berkas pengajuan hanya dapat dihapus selama pengajuan masih Draf atau Perlu Revisi.
     */
    public function delete(User $user, Berkas $berkas): bool
    {
        // Hanya pengunggah atau Super Admin yang dapat menghapus berkas draf
        if ((int) $user->id !== (int) $berkas->diunggah_oleh && ! $user->punyaPeran(PeranKode::SuperAdmin)) {
            return false;
        }

        // Jika berkas terikat pada pengajuan: hanya boleh dihapus saat status Draf atau Perlu Revisi
        if ($berkas->pengajuan_id) {
            $pengajuan = $berkas->pengajuan;
            if (! $pengajuan) {
                return true;
            }

            return in_array($pengajuan->status, [StatusPengajuan::Draf, StatusPengajuan::PerluRevisi], true);
        }

        return true;
    }
}
