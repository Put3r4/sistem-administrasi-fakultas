<?php

namespace App\Policies;

use App\Enums\JenisBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Models\Berkas;
use App\Models\PeminjamanInventaris;
use App\Models\PermohonanPerubahanData;
use App\Models\PrestasiMahasiswa;
use App\Models\User;
use App\Services\PerubahanDataService;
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

        // 1b. Berkas persyaratan pada pengajuan Draf yudisium dapat dilihat PA/Kaprodi setelah dikirim
        if ($berkas->pengajuan_id && $jenisValue !== JenisBerkas::DokumenTerbit->value) {
            $pengajuan = $berkas->pengajuan;
            if ($pengajuan && (int) $pengajuan->user_id === (int) $user->id) {
                return true;
            }
            if ($pengajuan && $pengajuan->adalahDrafAtauDibatalkan()) {
                $pengajuan->loadMissing(['yudisium', 'layanan']);
                $tahap = $pengajuan->yudisium?->tahap;
                $drafYudisium = ($pengajuan->layanan?->kode === '15_16' || $pengajuan->layanan?->slug === 'yudisium')
                    && $tahap !== null
                    && $tahap !== TahapYudisium::Persiapan->value;

                $dosenTerkait = ($pengajuan->yudisium && (int) $pengajuan->yudisium->dosen_pa_id === (int) $user->id)
                    || ($pengajuan->yudisium && (int) $pengajuan->yudisium->kaprodi_id === (int) $user->id)
                    || ($user->punyaPeran(PeranKode::Dosen) && $user->apakahKaprodiDari($pengajuan->user));

                if (! ($drafYudisium && $dosenTerkait && $user->punyaPeran([PeranKode::Dosen, PeranKode::SuperAdmin]))) {
                    return false;
                }
            }
        }

        // 1c. Bukti pendukung permohonan perubahan data identitas: hanya pemutus yang berwenang atas permohonan tersebut
        if ($jenisValue === JenisBerkas::BuktiPerubahanData->value) {
            $permohonan = PermohonanPerubahanData::with('user')->where('berkas_bukti_id', $berkas->id)->first();

            return $permohonan !== null && app(PerubahanDataService::class)->bolehMemutuskan($user, $permohonan);
        }

        // 2. Super Admin memiliki hak akses penuh ke seluruh berkas sistem
        if ($user->punyaPeran(PeranKode::SuperAdmin)) {
            return true;
        }

        // 2b. Swafoto peminjaman inventaris: siapa pun yang berhak melihat peminjaman terkait (petugas, Kalab, pimpinan)
        if ($jenisValue === JenisBerkas::SelfiePeminjaman->value) {
            $peminjamanInventaris = PeminjamanInventaris::query()
                ->where('selfie_mulai_berkas_id', $berkas->id)
                ->orWhere('selfie_selesai_berkas_id', $berkas->id)
                ->first();

            if ($peminjamanInventaris) {
                return $user->can('view', $peminjamanInventaris);
            }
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

            // Dosen Berjabatan (Kaprodi/Sekprodi) & Dosen PA/Pembimbing
            if ($pengajuan && $pengajuan->user) {
                $pemohon = $pengajuan->user;

                // Kaprodi atau Sekprodi prodi pemohon
                if ($user->apakahKaprodiDari($pemohon) || $user->apakahSekprodiDari($pemohon)) {
                    return true;
                }

                // Dosen PA atau Pembimbing yang relasinya telah terkonfirmasi
                if ($user->apakahDosenPaDari($pemohon) || $user->apakahPembimbingDari($pemohon)) {
                    return true;
                }

                // Dosen PA yang ditunjuk pada pendaftaran yudisium mahasiswa ini
                if ($pengajuan->yudisium && (int) $pengajuan->yudisium->dosen_pa_id === (int) $user->id) {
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

        // Jika berkas terikat pada pengajuan: hanya boleh dihapus saat status Draf, Perlu Revisi, atau Ditolak
        if ($berkas->pengajuan_id) {
            $pengajuan = $berkas->pengajuan;
            if (! $pengajuan) {
                return true;
            }

            return in_array($pengajuan->status, [StatusPengajuan::Draf, StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak], true);
        }

        return true;
    }
}
