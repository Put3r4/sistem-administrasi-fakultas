<?php

namespace App\Providers;

use App\Enums\PeranKode;
use App\Models\Berkas;
use App\Models\JabatanDosen;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Policies\BerkasPolicy;
use App\Policies\JabatanDosenPolicy;
use App\Policies\PeminjamanInventarisPolicy;
use App\Policies\PeminjamanRuanganPolicy;
use App\Policies\PengajuanPolicy;
use App\Policies\PeriodeAkademikPolicy;
use App\Policies\RelasiAkademikPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        require_once app_path('Support/helpers.php');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Registrasi eksplisit Policy
        Gate::policy(Berkas::class, BerkasPolicy::class);
        Gate::policy(Pengajuan::class, PengajuanPolicy::class);
        Gate::policy(RelasiAkademik::class, RelasiAkademikPolicy::class);
        Gate::policy(JabatanDosen::class, JabatanDosenPolicy::class);
        Gate::policy(PeminjamanRuangan::class, PeminjamanRuanganPolicy::class);
        Gate::policy(PeminjamanInventaris::class, PeminjamanInventarisPolicy::class);
        Gate::policy(PeriodeAkademik::class, PeriodeAkademikPolicy::class);

        // 1. Verifikasi akun (setujui/tolak): Super Admin
        Gate::define('verifikasi-akun', function (User $user) {
            return $user->punyaPeran(PeranKode::SuperAdmin);
        });

        // 2. Kelola akun (nonaktifkan, aktifkan, perpanjang, reset 2FA, hapus permanen): Super Admin
        Gate::define('kelola-akun', function (User $user) {
            return $user->punyaPeran(PeranKode::SuperAdmin);
        });

        // 3. Lihat daftar akun: Super Admin
        Gate::define('lihat-daftar-akun', function (User $user) {
            return $user->punyaPeran(PeranKode::SuperAdmin);
        });

        // 4. Kelola jabatan dosen (tetapkan, akhiri): Super Admin & Dekan
        Gate::define('kelola-jabatan-dosen', function (User $user) {
            return $user->punyaPeran(PeranKode::SuperAdmin)
                || $user->punyaPeran(PeranKode::Dekan);
        });

        // 5. Lihat jabatan dosen: Super Admin, Admin Fak, Dekan, Wakil Dekan
        Gate::define('lihat-jabatan-dosen', function (User $user) {
            return $user->punyaPeran(PeranKode::SuperAdmin)
                || $user->punyaPeran(PeranKode::AdminFakultas)
                || $user->punyaPeran(PeranKode::Dekan)
                || $user->punyaPeran(PeranKode::WakilDekan);
        });

        // 6. Ajukan relasi PA atau Pembimbing: Mahasiswa untuk dirinya sendiri
        // Super Admin TIDAK otomatis lolos
        Gate::define('ajukan-relasi', function (User $user) {
            return $user->punyaPeran(PeranKode::Mahasiswa);
        });

        // 7. Konfirmasi relasi: HANYA dosen yang dituju
        // Super Admin TIDAK otomatis lolos
        Gate::define('konfirmasi-relasi', function (User $user, ?RelasiAkademik $relasi = null) {
            if (! $user->punyaPeran(PeranKode::Dosen)) {
                return false;
            }

            if ($relasi === null) {
                return true;
            }

            return (int) $user->id === (int) $relasi->dosen_id;
        });

        // Tolak relasi: HANYA dosen yang dituju
        Gate::define('tolak-relasi', function (User $user, ?RelasiAkademik $relasi = null) {
            if (! $user->punyaPeran(PeranKode::Dosen)) {
                return false;
            }

            if ($relasi === null) {
                return true;
            }

            return (int) $user->id === (int) $relasi->dosen_id;
        });

        // 8. Akhiri relasi: Super Admin atau Dosen pada relasi itu
        Gate::define('akhiri-relasi', function (User $user, ?RelasiAkademik $relasi = null) {
            if ($user->punyaPeran(PeranKode::SuperAdmin)) {
                return true;
            }

            if ($relasi === null) {
                return $user->punyaPeran(PeranKode::Dosen);
            }

            return $user->punyaPeran(PeranKode::Dosen)
                && (int) $user->id === (int) $relasi->dosen_id;
        });

        // 9. Tetapkan atau ubah relasi langsung (override, alasan wajib): Super Admin
        Gate::define('override-relasi', function (User $user) {
            return $user->punyaPeran(PeranKode::SuperAdmin);
        });

        // 10. Master data (prodi, ruangan, kategori, inventaris): Lihat
        Gate::define('lihat-master-data', function (User $user) {
            return $user->punyaPeran(PeranKode::SuperAdmin)
                || $user->punyaPeran(PeranKode::AdminFakultas)
                || $user->punyaPeran(PeranKode::Dekan)
                || $user->punyaPeran(PeranKode::WakilDekan);
        });

        // 11. Master data: Tambah, ubah, hapus (kelola)
        Gate::define('kelola-master-data', function (User $user) {
            return $user->punyaPeran(PeranKode::SuperAdmin);
        });

        // 12. Audit log: Super Admin (lihat semua) & Dekan (lihat saja)
        Gate::define('lihat-audit-log', function (User $user) {
            return $user->punyaPeran(PeranKode::SuperAdmin)
                || $user->punyaPeran(PeranKode::Dekan);
        });

        // Kelola audit log: Tidak ada yang boleh (immutable)
        Gate::define('kelola-audit-log', function () {
            return false;
        });

        // Alias kompatibilitas
        Gate::define('akses-super-admin', function (User $user) {
            return $user->punyaPeran(PeranKode::SuperAdmin);
        });

        // 13. Periode Akademik: Lihat (Dekan, Wadek, Super Admin, Admin Fak)
        Gate::define('lihat-periode-akademik', function (User $user) {
            return $user->punyaPeran([
                PeranKode::Dekan,
                PeranKode::WakilDekan,
                PeranKode::SuperAdmin,
                PeranKode::AdminFakultas,
            ]);
        });

        // 14. Periode Akademik: Kelola & Otorisasi Perubahan (Hanya Dekan & Super Admin)
        Gate::define('kelola-periode-akademik', function (User $user) {
            return $user->punyaPeran([
                PeranKode::Dekan,
                PeranKode::SuperAdmin,
            ]);
        });
    }
}
