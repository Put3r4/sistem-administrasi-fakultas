<?php

namespace App\Services;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusRelasi;
use App\Models\AuditLog;
use App\Models\Dokumen;
use App\Models\JabatanDosen;
use App\Models\LinimasaPengajuan;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\PrestasiMahasiswa;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AkunService
{
    /**
     * Memeriksa apakah akun pernah terlibat dalam data bermakna bisnis.
     *
     * Pada Tahap M2, data bermakna bisnis meliputi:
     * 1. Pernah memiliki relasi akademik terkonfirmasi atau telah berakhir (sebagai mahasiswa atau dosen).
     * 2. Pernah menetapkan jabatan struktural (ditetapkan_oleh).
     * 3. Pernah memegang jabatan struktural (dosen_id).
     */
    public function punyaRiwayat(User $user): bool
    {
        // 1. Pemeriksaan relasi akademik (PA / Pembimbing)
        $punyaRelasiMahasiswa = $user->relasiSebagaiMahasiswa()
            ->whereIn('status', [StatusRelasi::Dikonfirmasi->value, StatusRelasi::Berakhir->value])
            ->exists();

        if ($punyaRelasiMahasiswa) {
            return true;
        }

        $punyaRelasiDosen = $user->relasiSebagaiDosen()
            ->whereIn('status', [StatusRelasi::Dikonfirmasi->value, StatusRelasi::Berakhir->value])
            ->exists();

        if ($punyaRelasiDosen) {
            return true;
        }

        // 2. Pemeriksaan jabatan struktural (sebagai pemegang jabatan atau pejabat yang menetapkan)
        $pernahMenetapkanJabatan = JabatanDosen::where('ditetapkan_oleh', $user->id)->exists();
        if ($pernahMenetapkanJabatan) {
            return true;
        }

        $pernahMemegangJabatan = $user->jabatanDosen()->exists();
        if ($pernahMemegangJabatan) {
            return true;
        }

        // 3. Pemeriksaan Riwayat Layanan & Administrasi Dokumen (Milestone 3 Live Engine)
        // - Pernah mengajukan permohonan layanan akademik
        if (Pengajuan::where('user_id', $user->id)->exists()) {
            return true;
        }

        // - Pernah memverifikasi permohonan atau tercatat dalam linimasa tindakan
        $pernahMemprosesPengajuan = Pengajuan::where('diproses_oleh', $user->id)
            ->orWhere('disetujui_oleh', $user->id)
            ->orWhere('ditolak_oleh', $user->id)
            ->exists();

        if ($pernahMemprosesPengajuan || LinimasaPengajuan::where('pelaku_id', $user->id)->exists()) {
            return true;
        }

        // - Terlibat dalam penerbitan atau pembatalan dokumen resmi ber-QR
        if (Dokumen::where('diterbitkan_oleh', $user->id)->orWhere('dibatalkan_oleh', $user->id)->exists()) {
            return true;
        }

        // - Peminjaman ruangan atau inventaris laboratorium (Milestone 4)
        if (PeminjamanRuangan::where('user_id', $user->id)->exists()
            || PeminjamanInventaris::where('user_id', $user->id)->exists()
        ) {
            return true;
        }

        // - Pendaftaran yudisium (sebagai dosen PA; pengajuan mahasiswa sudah tercakup di Pengajuan) atau pencatatan prestasi mahasiswa
        if (Schema::hasTable('pendaftaran_yudisium') && PendaftaranYudisium::where('dosen_pa_id', $user->id)->exists()) {
            return true;
        }
        if (Schema::hasTable('prestasi_mahasiswa') && PrestasiMahasiswa::where('user_id', $user->id)->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Hapus permanen akun pengguna.
     *
     * - Akun TANPA riwayat: dihapus total beserta profil, berkas fisik, dan perannya.
     * - Akun BERRIWAYAT: dianonimkan untuk menjaga integritas data dan foreign keys.
     *
     * @return array{jalur: string, pesan: string}
     *
     * @throws \InvalidArgumentException
     */
    public function hapusPermanen(User $user, string $alasan, ?User $pelaku = null): array
    {
        // Cegah menghapus akun sendiri
        if ($pelaku && (int) $pelaku->id === (int) $user->id) {
            throw new \InvalidArgumentException('Anda tidak dapat menghapus akun Anda sendiri.');
        }

        // Cegah menghapus Super Admin terakhir yang aktif
        if ($user->punyaPeranDiDb(PeranKode::SuperAdmin)) {
            $jumlahSuperAdminAktif = User::whereHas('perans', fn ($q) => $q->where('kode', PeranKode::SuperAdmin->value))
                ->where('status_akun', StatusAkun::Aktif->value)
                ->count();

            if ($jumlahSuperAdminAktif <= 1) {
                throw new \InvalidArgumentException('Tidak dapat menghapus Super Admin terakhir yang aktif.');
            }
        }

        $punyaRiwayat = $this->punyaRiwayat($user);
        $jalur = $punyaRiwayat ? 'anonimkan' : 'hapus_total';

        // Audit log dicatat SEBELUM aksi penghapusan untuk mencatat data historis akun
        $user->loadMissing('perans');
        AuditLog::catat(
            aksi: 'hapus_akun',
            objekTipe: 'User',
            objekId: (string) $user->id,
            data: [
                'nama' => $user->nama,
                'email' => $user->email,
                'peran' => $user->perans->pluck('kode')->all(),
                'alasan' => $alasan,
                'jalur' => $jalur,
                'dilakukan_oleh' => $pelaku?->nama,
            ],
            pelaku: $pelaku
        );

        if ($punyaRiwayat) {
            $this->anonimkanAkun($user);

            return [
                'jalur' => 'anonimkan',
                'pesan' => "Akun {$user->nama} berhasil dianonimkan karena memiliki riwayat relasi atau jabatan akademik.",
            ];
        }

        $this->hapusTotalAkun($user);

        return [
            'jalur' => 'hapus_total',
            'pesan' => 'Akun berhasil dihapus total secara permanen dari sistem.',
        ];
    }

    /**
     * Jalur Anonimkan akun berriwayat.
     */
    protected function anonimkanAkun(User $user): void
    {
        DB::transaction(function () use ($user) {
            // Hapus berkas fisik profil jika ada di disk
            $this->hapusBerkasFisikProfil($user);

            // Putuskan semua sesi aktif pengguna
            $this->putuskanSesiPengguna($user);

            // Anonimkan profil
            if ($user->profilMahasiswa) {
                $user->profilMahasiswa->delete();
            }
            if ($user->profilDosen) {
                $user->profilDosen->delete();
            }
            if ($user->profilPejabat) {
                $user->profilPejabat->delete();
            }

            // Anonimkan atribut identitas pengguna
            $user->nama = 'Pengguna Dihapus';
            $user->email = 'deleted-user-'.$user->id.'-'.Str::lower(Str::random(8)).'@anonymized.invalid';
            $user->password = Hash::make(Str::random(40));
            $user->status_akun = StatusAkun::Nonaktif->value;
            $user->dianonimkan_pada = now();
            $user->remember_token = Str::random(60);
            $user->two_factor_secret = null;
            $user->two_factor_recovery_codes = null;
            $user->two_factor_confirmed_at = null;
            $user->save();
        });
    }

    /**
     * Jalur Hapus Total akun tanpa riwayat.
     */
    protected function hapusTotalAkun(User $user): void
    {
        DB::transaction(function () use ($user) {
            // Hapus berkas fisik profil
            $this->hapusBerkasFisikProfil($user);

            // Putuskan semua sesi
            $this->putuskanSesiPengguna($user);

            // Hapus relasi profil
            $user->profilMahasiswa()?->delete();
            $user->profilDosen()?->delete();
            $user->profilPejabat()?->delete();

            // Hapus relasi akademik yang belum dikonfirmasi/ditolak jika ada
            $user->relasiSebagaiMahasiswa()->delete();
            $user->relasiSebagaiDosen()->delete();

            // Lepaskan peran
            $user->perans()->detach();

            // Hapus rekaman pengguna
            $user->delete();
        });
    }

    /**
     * Putuskan semua sesi pengguna di tabel sessions dan acak remember token.
     */
    public function putuskanSesiPengguna(User $user): void
    {
        $user->forceFill([
            'remember_token' => Str::random(60),
        ])->saveQuietly();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
    }

    /**
     * Hapus berkas fisik profil dari disk penyimpanan lokal.
     */
    protected function hapusBerkasFisikProfil(User $user): void
    {
        if (Schema::hasTable('berkas_profil') && Schema::hasTable('berkas')) {
            $berkasProfils = DB::table('berkas_profil')
                ->join('berkas', 'berkas_profil.berkas_id', '=', 'berkas.id')
                ->where('berkas_profil.user_id', $user->id)
                ->select('berkas.id', 'berkas.path_privat')
                ->get();

            foreach ($berkasProfils as $bp) {
                if ($bp->path_privat && Storage::disk('local')->exists($bp->path_privat)) {
                    Storage::disk('local')->delete($bp->path_privat);
                }
                DB::table('berkas_profil')->where('berkas_id', $bp->id)->delete();
                DB::table('berkas')->where('id', $bp->id)->delete();
            }
        }
    }
}
