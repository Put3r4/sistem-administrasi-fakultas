<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\FasilitasRuangan;
use App\Models\Inventaris;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\Ruangan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TahapM76KesiapanProduksiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * UJI 1:
     * Seeder awal (DatabaseSeeder) berjalan dua kali tanpa duplikasi data dan tanpa kesalahan kunci asing
     * (termasuk master prodi, 6 ruangan, inventaris lengkap, 1 periode aktif, layanan, dan 1 akun Super Admin).
     */
    public function test_seeder_produksi_idempoten_berjalan_dua_kali_tanpa_duplikasi(): void
    {
        // Eksekusi seeder pertama kali
        $this->seed(DatabaseSeeder::class);

        // Catat jumlah data setelah eksekusi ke-1
        $jumlahProdi1 = Prodi::count();
        $jumlahRuangan1 = Ruangan::count();
        $jumlahInventaris1 = Inventaris::count();
        $jumlahPeriode1 = PeriodeAkademik::count();
        $jumlahLayanan1 = Layanan::count();
        $jumlahSuperAdmin1 = User::whereHas('perans', fn ($q) => $q->where('kode', 'super_admin'))->count();

        $this->assertSame(4, $jumlahProdi1, 'Wajib ada 4 program studi resmi FRS UTS.');
        $this->assertSame(6, $jumlahRuangan1, 'Wajib ada 6 ruangan resmi FRS UTS (3 inti + Integrated Lab & sub-ruang).');
        $this->assertSame(0, $jumlahInventaris1, 'Inventaris awal fakultas wajib kosong sebelum ditambahkan mandiri.');
        $this->assertSame(40, FasilitasRuangan::count(), 'Fasilitas di dalam ruangan wajib terisi 40 item (18 Lab Dasar, 18 Lab Lanjut, 4 Seminar).');
        $this->assertSame(1, PeriodeAkademik::where('is_active', true)->count(), 'Wajib tepat 1 periode akademik aktif.');
        $this->assertSame(1, $jumlahSuperAdmin1, 'Wajib ada tepat 1 akun super admin.');
        $this->assertSame(1, User::count(), 'Seeder awal tidak boleh menyisipkan akun demo lain.');

        // Verifikasi fasilitas tetap Seminar Fakultas (14 Kursi, 1 Meja, 1 LCD, 1 Cokrol)
        $seminar = Ruangan::where('nama', 'Seminar Fakultas')->firstOrFail();
        $this->assertSame(14, (int) FasilitasRuangan::where('ruangan_id', $seminar->id)->where('nama', 'Kursi')->value('jumlah'));
        $this->assertSame(1, (int) FasilitasRuangan::where('ruangan_id', $seminar->id)->where('nama', 'Meja')->value('jumlah'));
        $this->assertSame(1, (int) FasilitasRuangan::where('ruangan_id', $seminar->id)->where('nama', 'LCD')->value('jumlah'));
        $this->assertSame(1, (int) FasilitasRuangan::where('ruangan_id', $seminar->id)->where('nama', 'Cokrol')->value('jumlah'));

        // Verifikasi fasilitas Laboratorium Dasar & Lanjut sesuai Inventaris Lab Informatika 2026
        $labDasar = Ruangan::where('nama', 'Laboratorium Dasar')->firstOrFail();
        $this->assertSame(18, FasilitasRuangan::where('ruangan_id', $labDasar->id)->count());
        $this->assertSame(20, (int) FasilitasRuangan::where('ruangan_id', $labDasar->id)->where('nama', 'Komputer')->value('jumlah'));
        $this->assertSame('Tidak Ada', FasilitasRuangan::where('ruangan_id', $labDasar->id)->where('nama', 'Spidol')->value('kondisi'));

        $labLanjut = Ruangan::where('nama', 'Laboratorium Lanjut')->firstOrFail();
        $this->assertSame(18, FasilitasRuangan::where('ruangan_id', $labLanjut->id)->count());
        $this->assertSame(25, (int) FasilitasRuangan::where('ruangan_id', $labLanjut->id)->where('nama', 'Komputer')->value('jumlah'));
        $this->assertSame('Bagus: 20, Rusak: 5', FasilitasRuangan::where('ruangan_id', $labLanjut->id)->where('nama', 'Komputer')->value('keterangan'));

        // Eksekusi seeder KEDUA KALI (Uji Idempotensi)
        $this->seed(DatabaseSeeder::class);

        // Verifikasi tidak ada penambahan data atau duplikasi baris
        $this->assertSame($jumlahProdi1, Prodi::count(), 'Prodi tidak boleh bertambah saat seeder diulang.');
        $this->assertSame($jumlahRuangan1, Ruangan::count(), 'Ruangan tidak boleh bertambah saat seeder diulang.');
        $this->assertSame($jumlahInventaris1, Inventaris::count(), 'Inventaris tidak boleh bertambah saat seeder diulang.');
        $this->assertSame($jumlahPeriode1, PeriodeAkademik::count(), 'Periode akademik tidak boleh bertambah saat seeder diulang.');
        $this->assertSame($jumlahLayanan1, Layanan::count(), 'Layanan tidak boleh bertambah saat seeder diulang.');
        $this->assertSame($jumlahSuperAdmin1, User::whereHas('perans', fn ($q) => $q->where('kode', 'super_admin'))->count());
        $this->assertSame(1, User::count());
    }

    /**
     * UJI 2:
     * Perintah produksi:bersihkan-demo:
     * Mode bawaan (dry-run) tidak mengubah data sama sekali;
     * Mode terapkan menghapus data demo secara atomik dan mencatat riwayat ke AuditLog.
     */
    public function test_perintah_bersihkan_demo_mode_dry_run_dan_mode_terapkan(): void
    {
        // 1. Suntikkan master peran, prodi, layanan, lalu simulasi data demo sisa
        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(LayananKatalogSeeder::class);

        $mahasiswaDemo = User::factory()->create([
            'email' => 'mahasiswa@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $mahasiswaDemo->tetapkanPeran(PeranKode::Mahasiswa);

        $dosenDemo = User::factory()->create([
            'email' => 'dosen@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $dosenDemo->tetapkanPeran(PeranKode::Dosen);

        $adminDemo = User::factory()->create([
            'email' => 'admin@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $adminDemo->tetapkanPeran(PeranKode::AdminFakultas);

        $layanan09 = Layanan::where('kode', '09')->firstOrFail();
        Pengajuan::create([
            'user_id' => $mahasiswaDemo->id,
            'layanan_id' => $layanan09->id,
            'nomor_tiket' => 'TIK-09-202611-004',
            'status' => StatusPengajuan::Diajukan,
        ]);

        $demoEmails = ['mahasiswa@uts.ac.id', 'dosen@uts.ac.id', 'admin@uts.ac.id'];
        $this->assertGreaterThan(0, User::whereIn('email', $demoEmails)->count());
        $this->assertGreaterThan(0, Pengajuan::where('nomor_tiket', 'like', 'TIK-%')->count());

        $totalUserSebelum = User::count();
        $totalPengajuanSebelum = Pengajuan::count();

        // 2. Jalankan Mode DRY-RUN (Bawaan)
        $exitDryRun = Artisan::call('produksi:bersihkan-demo');
        $outputDryRun = Artisan::output();

        $this->assertSame(Command::SUCCESS, $exitDryRun);
        $this->assertStringContainsString('MODE LAPORAN / DRY-RUN', $outputDryRun);
        $this->assertStringContainsString('Tidak ada data yang dihapus', $outputDryRun);

        // Pastikan tidak ada data yang berkurang
        $this->assertSame($totalUserSebelum, User::count());
        $this->assertSame($totalPengajuanSebelum, Pengajuan::count());

        // 3. Jalankan Mode TERAPKAN dengan konfirmasi teks 'KONFIRMASI'
        $this->artisan('produksi:bersihkan-demo', [
            '--terapkan' => true,
            '--paksa' => true,
        ])
            ->expectsQuestion("Ketik 'KONFIRMASI' untuk menghapus data demo di atas secara permanen", 'KONFIRMASI')
            ->assertExitCode(Command::SUCCESS)
            ->run();

        // Verifikasi akun demo terhapus bersih
        $this->assertSame(0, User::whereIn('email', $demoEmails)->count(), 'Akun demo wajib terhapus seluruhnya.');
        $this->assertSame(0, Pengajuan::where('nomor_tiket', 'like', 'TIK-%')->count(), 'Pengajuan demo wajib terhapus seluruhnya.');

        // Verifikasi AuditLog mencatat pembersihan
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'pembersihan_data_demo',
            'objek_tipe' => 'sistem',
            'objek_id' => 'produksi',
        ]);
    }

    /**
     * UJI 3:
     * Matriks Akses Rute:
     * Memeriksa seluruh rute bernama sistem. Tamu yang mengakses rute terlindungi wajib dialihkan ke login (302) atau ditolak (401/403).
     */
    public function test_matriks_akses_rute_tamu_terlindungi_secara_ketat(): void
    {
        $rutePublikWhitelist = [
            'beranda',
            'beranda.berita.detail',
            'layanan',
            'layanan.pratinjau-template',
            'katalog-layanan',
            'katalog-layanan.detail',
            'kalender-akademik',
            'kalender-akademik.unduh-sk',
            'peminjaman-ruangan',
            'peminjaman-ruangan.ketersediaan',
            'kontak',
            'tentang',
            'struktur-organisasi',
            'panduan-layanan',
            'profil.visi-misi',
            'profil.struktur-organisasi',
            'galeri-ui',
            'ui.galeri',
            'verifikasi',
            'verifikasi.cek-berkas',
            'login',
            'logout',
            'password.request',
            'password.email',
            'password.reset',
            'password.update',
            'register',
            'register.submit',
            'status-akun',
            'two-factor.login',
            'two-factor.login.store',
            'sesi.token-csrf',
        ];

        $routes = Route::getRoutes();

        foreach ($routes as $route) {
            $name = $route->getName();

            // Abaikan rute vendor / debug / internal tanpa nama / dev ui galeri
            if (! $name || str_starts_with($name, 'ignition.') || str_starts_with($name, 'sanctum.') || str_starts_with($name, 'ui.') || str_starts_with($route->uri(), '_ui')) {
                continue;
            }

            // Rute publik diizinkan diakses tamu
            if (in_array($name, $rutePublikWhitelist, true)) {
                continue;
            }

            // Untuk rute terlindungi: hanya uji metode GET tanpa parameter URL kompleks
            if (in_array('GET', $route->methods(), true) && ! str_contains($route->uri(), '{')) {
                $response = $this->get($route->uri());
                // Wajib dialihkan ke login (302), tidak diizinkan (401/403)
                $statusCode = $response->getStatusCode();
                $this->assertTrue(
                    in_array($statusCode, [302, 401, 403], true),
                    "Rute terlindungi [{$name}] ({$route->uri()}) dapat diakses publik tanpa login! (Status: {$statusCode})"
                );
            }
        }
    }

    /**
     * UJI 4:
     * Akses berkas privat terblokir bagi tamu/pengguna lain,
     * dan header unduhan memuat Content-Disposition, X-Content-Type-Options nosniff, dan Cache-Control private, no-store.
     */
    public function test_akses_berkas_privat_terblokir_dan_header_keamanan_terpenuhi(): void
    {
        Storage::fake('local');

        $pemilik = User::factory()->create();
        $userAsing = User::factory()->create();

        // Buat berkas fisik privat
        $pathPrivat = 'pengajuan/dokumen-rahasia-mhs.pdf';
        Storage::disk('local')->put($pathPrivat, '%PDF-1.4 dummy content');

        $berkas = Berkas::factory()->create([
            'diunggah_oleh' => $pemilik->id,
            'nama_asli' => 'Laporan_Tugas_Akhir.pdf',
            'path_privat' => $pathPrivat,
            'mime' => 'application/pdf',
            'ukuran' => 1024,
            'aktif' => true,
        ]);

        // A. Akses oleh Tamu (Unauthenticated) -> Ditolak / Dialihkan ke login (302)
        $this->get(route('berkas.unduh', $berkas))->assertRedirect(route('login'));
        $this->get(route('berkas.lihat', $berkas))->assertRedirect(route('login'));

        // B. Akses oleh Pengguna Lain yang Tidak Berhak -> 403 Forbidden
        $this->actingAs($userAsing)->get(route('berkas.unduh', $berkas))->assertForbidden();
        $this->actingAs($userAsing)->get(route('berkas.lihat', $berkas))->assertForbidden();

        // C. Akses oleh Pemilik Sah -> 200 OK & Header Keamanan Terpasang
        $respUnduh = $this->actingAs($pemilik)->get(route('berkas.unduh', $berkas));
        $respUnduh->assertOk();
        $respUnduh->assertHeader('Content-Disposition');
        $respUnduh->assertHeader('X-Content-Type-Options', 'nosniff');
        $cacheControlUnduh = (string) $respUnduh->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControlUnduh);
        $this->assertStringContainsString('private', $cacheControlUnduh);

        $respLihat = $this->actingAs($pemilik)->get(route('berkas.lihat', $berkas));
        $respLihat->assertOk();
        $respLihat->assertHeader('Content-Disposition', 'inline; filename="Laporan_Tugas_Akhir.pdf"');
        $respLihat->assertHeader('X-Content-Type-Options', 'nosniff');
        $cacheControlLihat = (string) $respLihat->headers->get('Cache-Control');
        $this->assertStringNotContainsString('no-store', $cacheControlLihat);
        $this->assertStringContainsString('private', $cacheControlLihat);
    }

    /**
     * UJI 5:
     * Perintah produksi:periksa mendeteksi kegagalan pada konfigurasi yang sengaja dirusak (non-production / debug on).
     */
    public function test_perintah_produksi_periksa_melaporkan_gagal_pada_konfigurasi_tidak_layak(): void
    {
        // Sengaja set lingkungan ke local dan debug ke true
        config([
            'app.env' => 'local',
            'app.debug' => true,
            'app.timezone' => 'UTC', // bukan Asia/Makassar
        ]);

        $exitCode = Artisan::call('produksi:periksa');
        $output = Artisan::output();

        $this->assertSame(Command::FAILURE, $exitCode, 'Perintah produksi:periksa wajib gagal pada konfigurasi non-production.');
        $this->assertStringContainsString('GAGAL', $output);
        $this->assertStringContainsString('Pemeriksaan Lingkungan (APP_ENV)', $output);
        $this->assertStringContainsString('Mode Debugging (APP_DEBUG)', $output);
    }
}
