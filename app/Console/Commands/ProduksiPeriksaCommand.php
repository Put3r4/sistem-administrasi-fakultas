<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Schema;

class ProduksiPeriksaCommand extends Command
{
    /**
     * Nama dan signature perintah konsol.
     */
    protected $signature = 'produksi:periksa';

    /**
     * Deskripsi perintah konsol.
     */
    protected $description = 'Periksa kesiapan konfigurasi, integritas, dan keamanan sistem untuk lingkungan produksi FRS UTS.';

    /**
     * Eksekusi perintah konsol.
     */
    public function handle(): int
    {
        $this->info('========================================================================');
        $this->info('  PEMERIKSAAN KESIAPAN PRODUKSI & KEAMANAN SISTEM FRS UTS (READ-ONLY)  ');
        $this->info('========================================================================');

        $rows = [];
        $semuaLulus = true;

        // 1. APP_ENV == production
        $env = config('app.env');
        $isEnvProd = ($env === 'production');
        $rows[] = [
            'Pemeriksaan Lingkungan (APP_ENV)',
            $isEnvProd ? '<info>LULUS</info>' : '<error>GAGAL</error>',
            "Nilai saat ini: [{$env}] (Wajib 'production')",
        ];
        if (! $isEnvProd) {
            $semuaLulus = false;
        }

        // 2. APP_DEBUG == false
        $debug = config('app.debug');
        $isDebugOff = ($debug === false);
        $rows[] = [
            'Mode Debugging (APP_DEBUG)',
            $isDebugOff ? '<info>LULUS</info>' : '<error>GAGAL</error>',
            $isDebugOff ? 'Debug dinonaktifkan (false)' : 'Debug masih aktif (true) - Berisiko membocorkan stack trace',
        ];
        if (! $isDebugOff) {
            $semuaLulus = false;
        }

        // 3. APP_KEY Terisi
        $appKey = (string) config('app.key');
        $isKeySet = (! empty($appKey) && str_starts_with($appKey, 'base64:'));
        $rows[] = [
            'Kunci Enkripsi Aplikasi (APP_KEY)',
            $isKeySet ? '<info>LULUS</info>' : '<error>GAGAL</error>',
            $isKeySet ? 'Kunci enkripsi 256-bit terpasang' : 'Kunci aplikasi kosong atau tidak valid',
        ];
        if (! $isKeySet) {
            $semuaLulus = false;
        }

        // 4. Zona Waktu Asia/Makassar (WITA)
        $timezone = config('app.timezone');
        $isWita = ($timezone === 'Asia/Makassar');
        $rows[] = [
            'Konfigurasi Zona Waktu (WITA)',
            $isWita ? '<info>LULUS</info>' : '<error>GAGAL</error>',
            "Nilai saat ini: [{$timezone}] (Wajib 'Asia/Makassar')",
        ];
        if (! $isWita) {
            $semuaLulus = false;
        }

        // 5. Disk Penyimpanan Privat (Local) Tidak Bocor ke Publik
        $localRoot = config('filesystems.disks.local.root', storage_path('app/private'));
        $publicPath = public_path();
        $isPrivateSafe = ! str_starts_with(realpath($localRoot) ?: $localRoot, realpath($publicPath) ?: $publicPath);
        $rows[] = [
            'Isolasi Penyimpanan Privat',
            $isPrivateSafe ? '<info>LULUS</info>' : '<error>GAGAL</error>',
            $isPrivateSafe ? 'Disk privat terisolasi dari akses publik web' : 'Penyimpanan privat berada dalam direktori web publik!',
        ];
        if (! $isPrivateSafe) {
            $semuaLulus = false;
        }

        // 6. Izin Tulis Direktori Storage & Bootstrap/Cache
        $storageWritable = is_writable(storage_path());
        $cacheWritable = is_writable(base_path('bootstrap/cache'));
        $isWritableSafe = ($storageWritable && $cacheWritable);
        $rows[] = [
            'Izin Akses Penulisan (Storage & Cache)',
            $isWritableSafe ? '<info>LULUS</info>' : '<error>GAGAL</error>',
            $isWritableSafe ? 'Direktori storage dan bootstrap/cache dapat ditulis' : 'Izin penulisan storage/cache bermasalah',
        ];
        if (! $isWritableSafe) {
            $semuaLulus = false;
        }

        // 7. Jadwal Tugas Otomasi Terdaftar
        $schedule = app(Schedule::class);
        $scheduledEvents = collect($schedule->events())->map(fn ($e) => (string) $e->command)->implode(' ');
        $hasTutup = str_contains($scheduledEvents, 'peminjaman:tutup-status');
        $hasTerlambat = str_contains($scheduledEvents, 'peminjaman:cek-terlambat');
        $hasRekonsiliasi = str_contains($scheduledEvents, 'peminjaman:rekonsiliasi-stok');
        $isScheduleComplete = ($hasTutup && $hasTerlambat && $hasRekonsiliasi);
        $rows[] = [
            'Jadwal Tugas Otomasi (Scheduler)',
            $isScheduleComplete ? '<info>LULUS</info>' : '<error>GAGAL</error>',
            $isScheduleComplete ? 'Tiga tugas otomasi sarpras & stok terdaftar lengkap' : 'Beberapa tugas otomasi belum terdaftar di console.php',
        ];
        if (! $isScheduleComplete) {
            $semuaLulus = false;
        }

        // 8. Keberadaan Akun Demo
        $demoEmails = [
            'mahasiswa@uts.ac.id',
            'dosen@uts.ac.id',
            'admin@uts.ac.id',
            'dekan@uts.ac.id',
            'wadek@uts.ac.id',
            'superadmin@uts.ac.id',
        ];
        $demoCount = Schema::hasTable('users') ? User::whereIn('email', $demoEmails)->count() : 0;
        $noDemo = ($demoCount === 0);
        $rows[] = [
            'Keberadaan Akun Demo',
            $noDemo ? '<info>LULUS</info>' : '<error>GAGAL</error>',
            $noDemo ? 'Tidak ada akun demo yang terdaftar' : "Ditemukan {$demoCount} akun demo! Jalankan 'produksi:bersihkan-demo --terapkan'",
        ];
        if (! $noDemo) {
            $semuaLulus = false;
        }

        // 8b. Keberadaan Super Admin aktif
        $jumlahSuperAdmin = Schema::hasTable('users')
            ? User::query()
                ->whereHas('perans', fn ($q) => $q->where('kode', 'super_admin'))
                ->count()
            : 0;
        $punyaSuperAdmin = $jumlahSuperAdmin >= 1;
        $rows[] = [
            'Keberadaan Akun Super Admin',
            $punyaSuperAdmin ? '<info>LULUS</info>' : '<error>GAGAL</error>',
            $punyaSuperAdmin
                ? "Ditemukan {$jumlahSuperAdmin} akun super_admin"
                : 'Belum ada Super Admin. Isi SUPERADMIN_* di .env lalu jalankan db:seed --force',
        ];
        if (! $punyaSuperAdmin) {
            $semuaLulus = false;
        }

        // 9. Nilai Pengaturan Sistem Terpusat
        $requiredKeys = [
            'instansi_nama_fakultas',
            'instansi_nama_universitas',
            'kontak_whatsapp_tu',
            'kontak_email_tu',
            'kontak_alamat',
            'kontak_peta_lat',
            'kontak_peta_lng',
            'kontak_peta_tautan',
            'footer_teks',
            'bantuan_jam_layanan',
        ];
        $emptyKeys = [];
        if (Schema::hasTable('pengaturan_sistem')) {
            foreach ($requiredKeys as $k) {
                $val = setting($k);
                if ($val === null || trim((string) $val) === '') {
                    $emptyKeys[] = $k;
                }
            }
        }
        $isSettingsComplete = empty($emptyKeys);
        $rows[] = [
            'Kelengkapan Pengaturan Sistem',
            $isSettingsComplete ? '<info>LULUS</info>' : '<error>GAGAL</error>',
            $isSettingsComplete ? 'Seluruh parameter identitas, kontak, dan footer terisi' : 'Kunci kosong: '.implode(', ', $emptyKeys),
        ];
        if (! $isSettingsComplete) {
            $semuaLulus = false;
        }

        // 10. Status Migrasi Basis Data
        $pendingMigrations = [];
        try {
            $migrator = app('migrator');
            $files = $migrator->getMigrationFiles(database_path('migrations'));
            $ran = $migrator->getRepository()->getRan();
            $pendingMigrations = array_diff(array_keys($files), $ran);
        } catch (\Throwable) {
            $pendingMigrations = ['Gagal membaca status migrasi'];
        }
        $isMigrationClean = empty($pendingMigrations);
        $rows[] = [
            'Status Migrasi Basis Data',
            $isMigrationClean ? '<info>LULUS</info>' : '<error>GAGAL</error>',
            $isMigrationClean ? 'Seluruh berkas migrasi telah dijalankan' : count($pendingMigrations).' berkas migrasi belum dieksekusi',
        ];
        if (! $isMigrationClean) {
            $semuaLulus = false;
        }

        // 11. Kebersihan Berkas Vite Hot (public/hot)
        $hasHotFile = is_file(public_path('hot'));
        $rows[] = [
            'Kebersihan Berkas Vite Hot (public/hot)',
            ! $hasHotFile ? '<info>LULUS</info>' : '<error>GAGAL</error>',
            ! $hasHotFile
                ? 'Tidak ada berkas public/hot sisa dev server'
                : 'Berkas public/hot ditemukan! Hapus berkas ini atau jalankan npm run build agar aset produksi termuat.',
        ];
        if ($hasHotFile) {
            $semuaLulus = false;
        }

        // 12. Protokol HTTPS untuk Kamera, GPS & Web Push (APP_URL)
        $appUrl = (string) config('app.url');
        $isHttps = str_starts_with(strtolower($appUrl), 'https://');
        $rows[] = [
            'Protokol HTTPS Aplikasi (APP_URL)',
            $isHttps ? '<info>LULUS</info>' : '<error>GAGAL</error>',
            $isHttps
                ? "HTTPS aktif ({$appUrl}) untuk kamera swafoto, GPS, dan Web Push"
                : "Nilai saat ini: [{$appUrl}] (Wajib diawali 'https://' agar kamera, GPS, dan Web Push berjalan di peramban)",
        ];
        if (! $isHttps) {
            $semuaLulus = false;
        }

        // 13. Cookie Sesi Aman (SESSION_SECURE_COOKIE)
        $sessionSecure = config('session.secure') === true;
        $rows[] = [
            'Cookie Sesi Aman (SESSION_SECURE_COOKIE)',
            $sessionSecure ? '<info>LULUS</info>' : '<error>GAGAL</error>',
            $sessionSecure
                ? 'Cookie sesi terkunci hanya melalui HTTPS (true)'
                : 'Setel SESSION_SECURE_COOKIE=true di .env produksi',
        ];
        if (! $sessionSecure) {
            $semuaLulus = false;
        }

        // 14. Tautan Penyimpanan Publik (public/storage)
        $storageLinkPath = public_path('storage');
        $hasStorageLink = is_link($storageLinkPath) || is_dir($storageLinkPath);
        $rows[] = [
            'Tautan Penyimpanan Publik (public/storage)',
            $hasStorageLink ? '<info>LULUS</info>' : '<error>GAGAL</error>',
            $hasStorageLink
                ? 'Direktori/symlink public/storage tersedia'
                : 'Tautan public/storage tidak ditemukan! Jalankan php artisan storage:link',
        ];
        if (! $hasStorageLink) {
            $semuaLulus = false;
        }

        // Tampilkan Tabel
        $this->table(['Indikator Pemeriksaan', 'Status', 'Catatan / Tindak Lanjut'], $rows);

        if ($semuaLulus) {
            $this->info("\n[SUKSES] Seluruh parameter kesiapan produksi dan keamanan dinyatakan LULUS (Siap Rilis).");

            return Command::SUCCESS;
        }

        $this->warn("\n[PERINGATAN] Ditemukan parameter yang belum memenuhi standar rilis produksi. Tinjau catatan di atas.");

        return Command::FAILURE;
    }
}
