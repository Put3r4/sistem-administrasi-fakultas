<?php

namespace App\Providers;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Listeners\KirimNotifikasiWebPush;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\JabatanDosen;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\PermohonanPerubahanData;
use App\Models\RelasiAkademik;
use App\Models\Tagihan;
use App\Models\TagihanMahasiswa;
use App\Models\User;
use App\Policies\BerkasPolicy;
use App\Policies\DokumenPolicy;
use App\Policies\JabatanDosenPolicy;
use App\Policies\PeminjamanInventarisPolicy;
use App\Policies\PeminjamanRuanganPolicy;
use App\Policies\PengajuanPolicy;
use App\Policies\PeriodeAkademikPolicy;
use App\Policies\RelasiAkademikPolicy;
use App\Policies\TagihanMahasiswaPolicy;
use App\Policies\TagihanPolicy;
use App\Services\PerubahanDataService;
use App\Support\SesiKeamananHelper;
use App\Support\Vite as AppVite;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Vite as LaravelVite;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        require_once app_path('Support/helpers.php');

        $this->app->singleton(LaravelVite::class, AppVite::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $trustedProxies = trim((string) config('frs.trusted_proxies', ''));
        if ($trustedProxies !== '') {
            TrustProxies::at($trustedProxies === '*'
                ? '*'
                : array_values(array_filter(array_map('trim', explode(',', $trustedProxies)))));
        }

        if ($this->app->isProduction() || str_starts_with((string) config('app.url', ''), 'https://')) {
            URL::forceScheme('https');
        }

        Auth::resolved(function ($auth): void {
            $guard = $auth->guard('web');
            if ($guard instanceof SessionGuard) {
                $guard->setRememberDuration(SesiKeamananHelper::durasiIngatSayaMenit());
            }
        });

        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard !== 'web' || ! request()->hasSession()) {
                return;
            }

            $guard = Auth::guard('web');
            $viaRecaller = $guard instanceof SessionGuard && $guard->viaRemember();

            if ($event->remember || $viaRecaller) {
                session()->put(SesiKeamananHelper::SESSION_KEY_INGAT_SAYA, true);
            }

            session()->put(SesiKeamananHelper::SESSION_KEY_AKTIVITAS_SERVER, now()->getTimestamp());
        });

        Event::listen(NotificationSent::class, KirimNotifikasiWebPush::class);

        // Registrasi eksplisit Policy
        Gate::policy(Berkas::class, BerkasPolicy::class);
        Gate::policy(Dokumen::class, DokumenPolicy::class);
        Gate::policy(Pengajuan::class, PengajuanPolicy::class);
        Gate::policy(RelasiAkademik::class, RelasiAkademikPolicy::class);
        Gate::policy(JabatanDosen::class, JabatanDosenPolicy::class);
        Gate::policy(PeminjamanRuangan::class, PeminjamanRuanganPolicy::class);
        Gate::policy(PeminjamanInventaris::class, PeminjamanInventarisPolicy::class);
        Gate::policy(PeriodeAkademik::class, PeriodeAkademikPolicy::class);
        Gate::policy(Tagihan::class, TagihanPolicy::class);
        Gate::policy(TagihanMahasiswa::class, TagihanMahasiswaPolicy::class);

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

        // 11. Master data: Tambah, ubah, hapus (kelola) — prodi, kategori, dll.: Super Admin & Dekan
        Gate::define('kelola-master-data', function (User $user) {
            return $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::Dekan]);
        });

        // 11a0. Master data ruangan/gedung + fasilitas tetap: Super Admin, Admin Fakultas & Dekan
        Gate::define('kelola-ruangan', function (User $user) {
            return $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas, PeranKode::Dekan]);
        });

        // 11a. Inventaris barang fakultas: Super Admin, Admin Fakultas & Dekan
        Gate::define('kelola-inventaris', function (User $user) {
            return $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas, PeranKode::Dekan]);
        });

        // 11b. Kelengkapan barang inventaris (kabel, remote, dll.): Super Admin, Admin Fakultas & Dekan
        Gate::define('kelola-kelengkapan-inventaris', function (User $user) {
            return $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas, PeranKode::Dekan]);
        });

        // 11c. Master data Organisasi Mahasiswa (Ormawa) & arsip dokumennya: Super Admin, Admin Fakultas & Dekan
        Gate::define('kelola-ormawa', function (User $user) {
            return $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas, PeranKode::Dekan]);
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

        // 12b. Permohonan perubahan data identitas: antrean dapat dilihat Super Admin & Admin Fakultas
        Gate::define('lihat-antrean-perubahan-data', function (User $user) {
            return $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas]);
        });

        // Putuskan permohonan tertentu: bukan miliknya sendiri; permohonan staf hanya oleh Super Admin
        Gate::define('putuskan-perubahan-data', function (User $user, ?PermohonanPerubahanData $permohonan = null) {
            if ($permohonan === null) {
                return $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas]);
            }

            return app(PerubahanDataService::class)->bolehMemutuskan($user, $permohonan);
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

        // 14. Periode Akademik: Kelola (Dekan, Super Admin, Admin Fakultas)
        Gate::define('kelola-periode-akademik', function (User $user) {
            return $user->punyaPeran([
                PeranKode::Dekan,
                PeranKode::SuperAdmin,
                PeranKode::AdminFakultas,
            ]);
        });

        // 14b. Penomoran Surat: Lihat (Dekan, Wadek, Super Admin, Admin Fak)
        Gate::define('lihat-penomoran-surat', function (User $user): bool {
            return $user->punyaPeran([
                PeranKode::Dekan,
                PeranKode::WakilDekan,
                PeranKode::SuperAdmin,
                PeranKode::AdminFakultas,
            ]);
        });

        // 14c. Penomoran Surat: Ubah nomor urut terakhir (khusus Super Admin)
        Gate::define('kelola-penomoran-surat', function (User $user): bool {
            return $user->punyaPeran(PeranKode::SuperAdmin);
        });

        // 15. Tugas Jabatan & Penugasan Dosen
        Gate::define('tugas-kaprodi', function (User $user) {
            return $user->punyaPeran(PeranKode::Dosen) && $user->punyaJabatan(JenisJabatan::Kaprodi);
        });

        Gate::define('tugas-sekprodi', function (User $user) {
            return $user->punyaPeran(PeranKode::Dosen) && $user->punyaJabatan(JenisJabatan::Sekprodi);
        });

        Gate::define('tugas-dosen-pa', function (User $user) {
            return $user->punyaPeran(PeranKode::Dosen) && $user->apakahDosenPaAktif();
        });

        Gate::define('tugas-verifikasi-yudisium', function (User $user) {
            if (! $user->punyaPeran(PeranKode::Dosen)) {
                return false;
            }

            return $user->apakahDosenPaAktif() || $user->punyaJabatan(JenisJabatan::Kaprodi);
        });

        Gate::define('tugas-pembimbing', function (User $user) {
            return $user->punyaPeran(PeranKode::Dosen) && $user->apakahPembimbingAktif();
        });

        Gate::define('tugas-kepala-lab', function (User $user) {
            return $user->punyaPeran(PeranKode::Dosen) && $user->apakahKepalaLabAktif();
        });

        Gate::define('tugas-jabatan-dosen', function (User $user) {
            return $user->punyaPeran(PeranKode::Dosen) && $user->apakahPunyaTugasJabatan();
        });

        // 16. Modul Tagihan (Praktikum & Skripsi)
        Gate::define('kelola-tagihan', function (User $user): bool {
            return $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas]);
        });

        Gate::define('verifikasi-tagihan', function (User $user): bool {
            return $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas]);
        });

        Gate::define('lihat-rekap-tagihan', function (User $user): bool {
            return $user->punyaPeran([
                PeranKode::SuperAdmin,
                PeranKode::AdminFakultas,
                PeranKode::Dekan,
                PeranKode::WakilDekan,
            ]);
        });

        Gate::define('kelola-master-tagihan', function (User $user): bool {
            return $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas, PeranKode::Dekan]);
        });

        // 17. Modul Cuti Akademik (Lihat: Super Admin, Admin Fak, Dekan, Wadek; Kelola: Super Admin, Admin Fak, Dekan)
        Gate::define('lihat-cuti-akademik', function (User $user): bool {
            return $user->punyaPeran([
                PeranKode::SuperAdmin,
                PeranKode::AdminFakultas,
                PeranKode::Dekan,
                PeranKode::WakilDekan,
            ]);
        });

        Gate::define('kelola-cuti-akademik', function (User $user): bool {
            return $user->punyaPeran([
                PeranKode::SuperAdmin,
                PeranKode::AdminFakultas,
                PeranKode::Dekan,
            ]);
        });
    }
}
