<?php

namespace App\Policies;

use App\Enums\JenisBerkas;
use App\Enums\KelasBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Models\Berkas;
use App\Models\CutiMahasiswa;
use App\Models\OrmawaDokumen;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\PermohonanPerubahanData;
use App\Models\PrestasiMahasiswa;
use App\Models\TagihanMahasiswa;
use App\Models\User;
use App\Services\BerkasService;
use App\Services\PerubahanDataService;
use App\Services\YudisiumService;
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

        // 1a. Laporan asli Turnitin (slot admin): hanya staf fakultas yang dapat mengakses sebelum pengajuan diterbitkan (Tahap 3)
        if ($berkas->pengajuan_id && $jenisValue !== JenisBerkas::DokumenTerbit->value) {
            $berkas->loadMissing(['persyaratan', 'pengajuan.layanan']);
            $pengajuanLaporan = $berkas->pengajuan;
            $adalahLaporanTurnitin = $pengajuanLaporan?->adalahLayananTurnitin()
                && (
                    $berkas->persyaratan?->kelas_berkas === KelasBerkas::Admin
                    || $berkas->persyaratan?->kode_slot === 'turnitin_laporan'
                    || (string) ($pengajuanLaporan->snapshot_data['hasil_turnitin']['laporan_berkas_id'] ?? '') === (string) $berkas->id
                );

            if ($adalahLaporanTurnitin && ! $pengajuanLaporan->sudahSelesaiTurnitin()) {
                return $user->punyaPeran([
                    PeranKode::SuperAdmin,
                    PeranKode::AdminFakultas,
                    PeranKode::Dekan,
                    PeranKode::WakilDekan,
                ]);
            }
        }

        // 1b. Berkas pada pengajuan Draf/Dibatalkan: non-pemilik dikunci, kecuali PA/Kaprodi yudisium pasca Isi Data
        // (status pengajuan yudisium tetap Draf saat tahap VerifikasiPa).
        if ($berkas->pengajuan_id && $jenisValue !== JenisBerkas::DokumenTerbit->value) {
            $pengajuan = $berkas->pengajuan;
            if ($pengajuan && (int) $pengajuan->user_id === (int) $user->id) {
                return true;
            }
            if ($pengajuan && $pengajuan->adalahDrafAtauDibatalkan()) {
                $pengajuan->loadMissing(['yudisium', 'layanan', 'user']);
                $tahapVal = $pengajuan->yudisium?->tahap instanceof TahapYudisium
                    ? $pengajuan->yudisium->tahap->value
                    : (string) ($pengajuan->yudisium?->tahap ?? '');
                $drafYudisiumPascaPersiapan = ($pengajuan->layanan?->kode === '15_16' || $pengajuan->layanan?->slug === 'yudisium')
                    && $tahapVal !== ''
                    && $tahapVal !== TahapYudisium::Persiapan->value;

                $dosenTerkait = ($pengajuan->yudisium && (int) $pengajuan->yudisium->dosen_pa_id === (int) $user->id)
                    || ($pengajuan->yudisium && (int) ($pengajuan->yudisium->kaprodi_id ?? 0) === (int) $user->id)
                    || ($user->punyaPeran(PeranKode::Dosen) && $user->apakahKaprodiDari($pengajuan->user));

                if (! ($drafYudisiumPascaPersiapan && $dosenTerkait && $user->punyaPeran([PeranKode::Dosen, PeranKode::SuperAdmin]))) {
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

        // 2b. Berkas peminjaman (swafoto + surat pengantar inventaris/ruangan): ikut hak lihat peminjaman terkait
        $aksesPeminjaman = $this->bolehLihatBerkasPeminjaman($user, $berkas);
        if ($aksesPeminjaman !== null) {
            return $aksesPeminjaman;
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

        // 4. Hak akses untuk berkas pendataan prestasi mahasiswa (aktif maupun riwayat tepat sebelumnya)
        if (Schema::hasTable('prestasi_mahasiswa')) {
            $prestasi = PrestasiMahasiswa::where('berkas_sertifikat_id', $berkas->id)
                ->orWhere('berkas_dokumentasi_id', $berkas->id)
                ->first();

            if (! $prestasi) {
                $prestasiId = (int) ($berkas->metadata['prestasi_id'] ?? 0);
                if ($prestasiId > 0) {
                    $prestasi = PrestasiMahasiswa::find($prestasiId);
                }
            }

            if ($prestasi) {
                if ((int) $prestasi->user_id === (int) $user->id) {
                    return true;
                }

                if ($user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin])) {
                    return true;
                }
            }
        }

        // 5. Hak akses untuk dokumen arsip Master Data Ormawa
        if (Schema::hasTable('ormawa_dokumen') && OrmawaDokumen::where('berkas_id', $berkas->id)->exists()) {
            return $user->punyaPeran([
                PeranKode::AdminFakultas,
                PeranKode::Dekan,
                PeranKode::WakilDekan,
                PeranKode::SuperAdmin,
            ]);
        }

        // 6. Hak akses untuk berkas pembayaran tagihan mahasiswa (aktif maupun riwayat revisi)
        if (Schema::hasTable('tagihan_mahasiswa')) {
            $tagihanMahasiswa = TagihanMahasiswa::where('berkas_krs_id', $berkas->id)
                ->orWhere('berkas_bukti_transfer_id', $berkas->id)
                ->orWhere('berkas_bukti_siakad_id', $berkas->id)
                ->first();

            if (! $tagihanMahasiswa && str_starts_with((string) $berkas->path_privat, 'berkas_privat/tagihan/')) {
                $tagihanMahasiswaId = (int) ($berkas->metadata['tagihan_mahasiswa_id'] ?? 0);
                if ($tagihanMahasiswaId > 0) {
                    $tagihanMahasiswa = TagihanMahasiswa::find($tagihanMahasiswaId);
                }
            }

            if ($tagihanMahasiswa) {
                if ((int) $tagihanMahasiswa->user_id === (int) $user->id) {
                    return true;
                }

                if ($user->punyaPeran([
                    PeranKode::AdminFakultas,
                    PeranKode::Dekan,
                    PeranKode::WakilDekan,
                    PeranKode::SuperAdmin,
                ])) {
                    return true;
                }
            }
        }

        // 7. Hak akses untuk berkas SK Cuti resmi pada catatan cuti_mahasiswa
        if (Schema::hasTable('cuti_mahasiswa') && Schema::hasColumn('cuti_mahasiswa', 'berkas_sk_id')) {
            $cutiCatatan = CutiMahasiswa::where('berkas_sk_id', $berkas->id)->first();
            if ($cutiCatatan) {
                if ((int) $cutiCatatan->user_id === (int) $user->id) {
                    return true;
                }

                if ($user->punyaPeran([
                    PeranKode::AdminFakultas,
                    PeranKode::Dekan,
                    PeranKode::WakilDekan,
                    PeranKode::SuperAdmin,
                ])) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * null = bukan berkas lampiran peminjaman; true/false = keputusan akses.
     */
    private function bolehLihatBerkasPeminjaman(User $user, Berkas $berkas): ?bool
    {
        $inventaris = PeminjamanInventaris::query()
            ->where(function ($query) use ($berkas): void {
                $query->where('selfie_mulai_berkas_id', $berkas->id)
                    ->orWhere('selfie_selesai_berkas_id', $berkas->id)
                    ->orWhere('surat_pengantar_berkas_id', $berkas->id);
            })
            ->first();

        if ($inventaris) {
            return $user->can('view', $inventaris);
        }

        $ruangan = PeminjamanRuangan::query()
            ->where(function ($query) use ($berkas): void {
                $query->where('selfie_mulai_berkas_id', $berkas->id)
                    ->orWhere('selfie_selesai_berkas_id', $berkas->id)
                    ->orWhere('surat_pengantar_berkas_id', $berkas->id);
            })
            ->first();

        if ($ruangan) {
            return $user->can('view', $ruangan);
        }

        // Riwayat berkas revisi peminjaman via metadata
        $jenisPeminjaman = $berkas->metadata['peminjaman_jenis'] ?? null;
        $peminjamanId = (int) ($berkas->metadata['peminjaman_id'] ?? 0);
        if ($peminjamanId > 0) {
            if ($jenisPeminjaman === 'inventaris') {
                $inventarisMeta = PeminjamanInventaris::find($peminjamanId);
                if ($inventarisMeta) {
                    return $user->can('view', $inventarisMeta);
                }
            } elseif ($jenisPeminjaman === 'ruangan') {
                $ruanganMeta = PeminjamanRuangan::find($peminjamanId);
                if ($ruanganMeta) {
                    return $user->can('view', $ruanganMeta);
                }
            }
        }

        // Fallback data lama: berkas dikembalikan yang tercatat di JSON penilaian_berkas
        $berkasIdInt = (int) $berkas->id;
        $inventarisRiwayat = PeminjamanInventaris::query()
            ->whereNotNull('penilaian_berkas')
            ->where(function ($query) use ($berkasIdInt): void {
                $query->where('penilaian_berkas->surat_pengantar->berkas_id', $berkasIdInt)
                    ->orWhere('penilaian_berkas->selfie_mulai->berkas_id', $berkasIdInt)
                    ->orWhere('penilaian_berkas->selfie_selesai->berkas_id', $berkasIdInt);
            })
            ->first();

        if ($inventarisRiwayat) {
            return $user->can('view', $inventarisRiwayat);
        }

        $ruanganRiwayat = PeminjamanRuangan::query()
            ->whereNotNull('penilaian_berkas')
            ->where(function ($query) use ($berkasIdInt): void {
                $query->where('penilaian_berkas->surat_pengantar->berkas_id', $berkasIdInt)
                    ->orWhere('penilaian_berkas->selfie_mulai->berkas_id', $berkasIdInt)
                    ->orWhere('penilaian_berkas->selfie_selesai->berkas_id', $berkasIdInt);
            })
            ->first();

        if ($ruanganRiwayat) {
            return $user->can('view', $ruanganRiwayat);
        }

        return null;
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
        $jenisValue = $berkas->jenis instanceof JenisBerkas ? $berkas->jenis->value : (string) $berkas->jenis;
        $berkas->loadMissing('persyaratan');

        // Surat Persetujuan Yudisium terbit otomatis (PA & Kaprodi) tidak boleh dihapus manual.
        if (
            $jenisValue === JenisBerkas::DokumenTerbit->value
            && $berkas->persyaratan?->kode_slot === YudisiumService::KODE_SLOT_SURAT_PERSETUJUAN
        ) {
            return false;
        }

        // Hanya pengunggah atau Super Admin yang dapat menghapus berkas draf
        if ((int) $user->id !== (int) $berkas->diunggah_oleh && ! $user->punyaPeran(PeranKode::SuperAdmin)) {
            return false;
        }

        // Jika berkas terikat pada pengajuan: hanya boleh dihapus saat berkas aktif dan status Draf, Perlu Revisi, atau Ditolak
        if ($berkas->pengajuan_id) {
            if (! $berkas->aktif) {
                return false;
            }

            $pengajuan = $berkas->pengajuan;
            if (! $pengajuan) {
                return true;
            }

            if (in_array($pengajuan->yudisium?->tahap, [TahapYudisium::VerifikasiPa, TahapYudisium::MenungguKaprodi], true)) {
                return false;
            }

            return in_array($pengajuan->status, [StatusPengajuan::Draf, StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak], true);
        }

        // Berkas non-pengajuan (profil KTM/identitas, selfie/surat peminjaman, bukti tagihan, prestasi, perubahan data, ormawa, dokumen terbit)
        // tidak boleh dihapus langsung melalui endpoint hapus draf bila masih terikat atau bukan jenis berkas draf sementara.
        $jenisDrafSaja = [
            JenisBerkas::Persyaratan->value,
            JenisBerkas::Pengajuan->value,
        ];

        if (! in_array($jenisValue, $jenisDrafSaja, true)) {
            return false;
        }

        if (app(BerkasService::class)->berkasDireferensikanAktif($berkas)) {
            return false;
        }

        return true;
    }
}
