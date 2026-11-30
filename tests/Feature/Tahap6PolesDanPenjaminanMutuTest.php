<?php

namespace Tests\Feature;

use App\Models\Peran;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Tahap6PolesDanPenjaminanMutuTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);

        $peranSuperAdmin = Peran::where('kode', 'super_admin')->first();
        $this->superAdmin = User::create([
            'nama' => 'Super Admin FRS',
            'email' => 'superadmin@frs.test',
            'password' => bcrypt('FrsDemo#2026'),
            'status_akun' => 'aktif',
        ]);
        $this->superAdmin->perans()->attach($peranSuperAdmin);
    }

    /**
     * Uji keberadaan dan kelengkapan halaman galat kustom (403, 404, 419, 429, 500)
     */
    public function test_halaman_galat_kustom_berbahasa_indonesia_dan_bertema(): void
    {
        // 1. Uji Galat 404 pada rute yang tidak ada
        $resp404 = $this->get('/halaman-fiktif-tidak-tersedia');
        $resp404->assertStatus(404);
        $resp404->assertSee('404');
        $resp404->assertSee('Halaman Tidak Ditemukan');
        $resp404->assertSee('Kembali ke Beranda');
        $resp404->assertSee('Administrasi FRS UTS');

        // 2. Uji Tampilan Galat 403
        $view403 = $this->view('errors.403', ['exception' => new \Exception('Akses dibatasi.')]);
        $view403->assertSee('403');
        $view403->assertSee('Akses Tidak Diizinkan');
        $view403->assertSee('Kembali ke Dasbor');

        // 3. Uji Tampilan Galat 419
        $view419 = $this->view('errors.419');
        $view419->assertSee('419');
        $view419->assertSee('Sesi Keamanan Telah Kedaluwarsa');
        $view419->assertSee('Muat Ulang Halaman');

        // 4. Uji Tampilan Galat 429
        $view429 = $this->view('errors.429');
        $view429->assertSee('429');
        $view429->assertSee('Terlalu Banyak Permintaan');
        $view429->assertSee('Coba Lagi Nanti');

        // 5. Uji Tampilan Galat 500
        $view500 = $this->view('errors.500');
        $view500->assertSee('500');
        $view500->assertSee('Terjadi Kesalahan Sistem');
        $view500->assertSee('Hubungi Tata Usaha');
    }

    /**
     * Uji keberadaan favicon SVG dan format judul halaman konsisten ('Nama Halaman | Administrasi FRS UTS')
     */
    public function test_favicon_dan_format_judul_halaman_konsisten(): void
    {
        // File favicon SVG ada di public
        $this->assertFileExists(public_path('favicon.svg'));

        $halamans = [
            '/' => 'Satu Pintu Layanan Administrasi',
            '/tentang' => 'Tentang Fakultas Rekayasa Sistem',
            '/layanan' => 'Katalog 13 Layanan Terpadu',
            '/kalender-akademik' => 'Kalender Akademik Semester Genap',
            '/peminjaman-ruangan' => 'Peminjaman Ruangan',
            '/kontak' => 'Kontak',
            '/verifikasi' => 'Verifikasi Keaslian Dokumen Resmi',
            '/login' => 'Masuk ke Akun Anda',
            '/register' => 'Daftar Akun Baru',
            '/status-akun' => 'Status Verifikasi Akun',
        ];

        foreach ($halamans as $url => $partialTitle) {
            $resp = $this->get($url);
            $resp->assertStatus(200);
            $resp->assertSee($partialTitle, false);
            $resp->assertSee('| Administrasi FRS UTS', false);
            $resp->assertSee('favicon.svg');
            $resp->assertSee('meta property="og:title"', false);
            $resp->assertSee('meta property="og:description"', false);
        }
    }

    /**
     * Uji dasbor Super Admin dan pratinjau memuat format judul konsisten dan favicon
     */
    public function test_dasbor_memuat_format_judul_konsisten_dan_favicon(): void
    {
        $dasborList = [
            '/dasbor' => 'Dasbor Super Admin | Administrasi FRS UTS',
            '/pratinjau/mahasiswa' => 'Dasbor Mahasiswa | Administrasi FRS UTS',
            '/pratinjau/dosen' => 'Dasbor Dosen | Administrasi FRS UTS',
            '/pratinjau/admin-fakultas' => 'Dasbor Admin Fakultas | Administrasi FRS UTS',
            '/pratinjau/dekan' => 'Dasbor Dekan | Administrasi FRS UTS',
            '/pratinjau/wakil-dekan' => 'Dasbor Wakil Dekan | Administrasi FRS UTS',
        ];

        foreach ($dasborList as $url => $expectedTitle) {
            $resp = $this->actingAs($this->superAdmin)->get($url);
            $resp->assertStatus(200);
            $resp->assertSee($expectedTitle, false);
            $resp->assertSee('favicon.svg');
            $resp->assertSee('meta property="og:site_name"', false);
        }
    }

    /**
     * Uji keempat templat halaman standar memuat format judul konsisten
     */
    public function test_templat_halaman_memuat_format_judul_konsisten(): void
    {
        $templatList = [
            route('ui.templat.daftar') => 'Templat Daftar Pengajuan | Administrasi FRS UTS',
            route('ui.templat.detail-pengajuan') => 'Templat Detail Pengajuan | Administrasi FRS UTS',
            route('ui.templat.formulir-bertahap') => 'Templat Formulir Bertahap | Administrasi FRS UTS',
            route('ui.templat.detail-dokumen') => 'Templat Detail Dokumen Terbit | Administrasi FRS UTS',
        ];

        foreach ($templatList as $url => $expectedTitle) {
            $resp = $this->actingAs($this->superAdmin)->get($url);
            $resp->assertStatus(200);
            $resp->assertSee($expectedTitle, false);
            $resp->assertSee('favicon.svg');
        }
    }

    /**
     * Uji komponen keadaan kosong (x-kosong) dan skeleton (x-skeleton)
     */
    public function test_komponen_kosong_dan_skeleton_dapat_dirender(): void
    {
        $viewKosong = $this->blade('<x-kosong judul="Data Kosong" deskripsi="Tidak ada catatan." />');
        $viewKosong->assertSee('Data Kosong');
        $viewKosong->assertSee('Tidak ada catatan.');

        $viewSkeleton = $this->blade('<x-skeleton tipe="baris" />');
        $viewSkeleton->assertSee('animate-pulse');
    }

    /**
     * Uji tidak ada teks lorem ipsum dan tautan siakad di seluruh antarmuka
     */
    public function test_tidak_ada_lorem_ipsum_dan_tautan_siakad(): void
    {
        $guestUrls = [
            '/',
            '/tentang',
            '/layanan',
            '/kalender-akademik',
            '/peminjaman-ruangan',
            '/kontak',
            '/verifikasi',
            '/login',
            '/register',
        ];

        foreach ($guestUrls as $url) {
            $resp = $this->get($url);
            $resp->assertStatus(200);
            $resp->assertDontSee('Lorem ipsum');
            $resp->assertDontSee('lorem ipsum');
            $resp->assertDontSee('siakad.uts.ac.id');
        }

        $authUrls = [
            '/dasbor',
            '/pratinjau/mahasiswa',
            '/pratinjau/dosen',
            '/pratinjau/admin-fakultas',
            '/pratinjau/dekan',
            '/pratinjau/wakil-dekan',
        ];

        foreach ($authUrls as $url) {
            $resp = $this->actingAs($this->superAdmin)->get($url);
            $resp->assertStatus(200);
            $resp->assertDontSee('Lorem ipsum');
            $resp->assertDontSee('lorem ipsum');
            $resp->assertDontSee('siakad.uts.ac.id');
        }
    }
}
