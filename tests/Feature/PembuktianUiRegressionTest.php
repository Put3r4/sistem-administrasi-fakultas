<?php

namespace Tests\Feature;

use App\Models\Peran;
use App\Models\User;
use Database\Seeders\AkunSuperAdminSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PembuktianUiRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $mahasiswa;

    protected User $dosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(AkunSuperAdminSeeder::class);

        RateLimiter::clear('superadmin@frs.test|127.0.0.1');

        $this->superAdmin = User::where('email', 'superadmin@frs.test')->first();

        $peranMahasiswa = Peran::where('kode', 'mahasiswa')->first();
        $this->mahasiswa = User::create([
            'nama' => 'Mahasiswa Test FRS',
            'email' => 'mahasiswa.test@uts.ac.id',
            'password' => bcrypt('FrsDemo#2026'),
            'status_akun' => 'aktif',
        ]);
        $this->mahasiswa->perans()->attach($peranMahasiswa);

        $peranDosen = Peran::where('kode', 'dosen')->first();
        $this->dosen = User::create([
            'nama' => 'Dosen Test FRS',
            'email' => 'dosen.test@uts.ac.id',
            'password' => bcrypt('FrsDemo#2026'),
            'status_akun' => 'aktif',
        ]);
        $this->dosen->perans()->attach($peranDosen);
    }

    /**
     * Uji seluruh rute publik utama berstatus HTTP 200
     */
    public function test_seluruh_rute_publik_dapat_diakses(): void
    {
        $rutes = [
            '/',
            '/tentang',
            '/layanan',
            '/kalender-akademik',
            '/peminjaman-ruangan',
            '/kontak',
            '/verifikasi',
            '/login',
            '/register',
            '/status-akun',
        ];

        foreach ($rutes as $rute) {
            $response = $this->get($rute);
            $response->assertStatus(200);
        }
    }

    /**
     * Uji keberadaan atribut id, name, dan selector penting sesuai ui-contract.md
     */
    public function test_selector_kunci_ui_contract_tetap_tersedia(): void
    {
        // 1. Beranda: id="katalog-layanan"
        $respBeranda = $this->get('/');
        $respBeranda->assertStatus(200);
        $respBeranda->assertSee('id="katalog-layanan"', false);

        // 2. Verifikasi: id="token-input", name="token"
        $respVerifikasi = $this->get('/verifikasi');
        $respVerifikasi->assertStatus(200);
        $respVerifikasi->assertSee('id="token-input"', false);
        $respVerifikasi->assertSee('name="token"', false);

        // 3. Login: id="email", id="password", name="email", name="password", name="remember"
        $respLogin = $this->get('/login');
        $respLogin->assertStatus(200);
        $respLogin->assertSee('id="email"', false);
        $respLogin->assertSee('id="password"', false);
        $respLogin->assertSee('name="email"', false);
        $respLogin->assertSee('name="password"', false);
        $respLogin->assertSee('name="remember"', false);

        // 4. Register: name="peran", name="email", name="password"
        $respRegister = $this->get('/register');
        $respRegister->assertStatus(200);
        $respRegister->assertSee('name="peran"', false);
        $respRegister->assertSee('name="email"', false);
        $respRegister->assertSee('name="password"', false);
    }

    /**
     * Uji alur form pengiriman autentikasi (validasi gagal dan login sukses)
     */
    public function test_alur_form_autentikasi_berfungsi_normal(): void
    {
        // 1. Login kredensial salah -> kembali dengan error
        $respGagal = $this->post('/login', [
            'email' => 'salah@uts.ac.id',
            'password' => 'SandiSalah123',
        ]);
        $respGagal->assertStatus(302);
        $respGagal->assertSessionHasErrors('email');

        // 2. Login kredensial benar -> redirect ke dasbor
        $respSukses = $this->post('/login', [
            'email' => 'superadmin@frs.test',
            'password' => 'FrsDemo#2026',
        ]);
        $respSukses->assertStatus(302);
        $respSukses->assertRedirect('/dasbor');

        // 3. Logout -> redirect
        $respLogout = $this->actingAs($this->superAdmin)->post('/logout');
        $respLogout->assertStatus(302);
    }

    /**
     * Uji alur proteksi profil dan akses dasbor berdasarkan peran pengguna
     */
    public function test_alur_dasbor_dan_peran_pengguna(): void
    {
        // 1. Pengunjung anonim diarahkan ke /login saat membuka /profil
        $respAnonim = $this->get('/profil');
        $respAnonim->assertStatus(302);
        $respAnonim->assertRedirect('/login');

        // 2. Mahasiswa masuk ke dasbor mahasiswa
        $respMhs = $this->actingAs($this->mahasiswa)->get('/dasbor');
        $respMhs->assertStatus(200);
        $respMhs->assertSee('Dasbor Mahasiswa');

        // 3. Dosen masuk ke dasbor dosen
        $respDosen = $this->actingAs($this->dosen)->get('/dasbor');
        $respDosen->assertStatus(200);
        $respDosen->assertSee('Dasbor Dosen');

        // 4. Super Admin masuk ke dasbor super admin
        $respSA = $this->actingAs($this->superAdmin)->get('/dasbor');
        $respSA->assertStatus(200);
        $respSA->assertSee('Dasbor Super Admin');

        // 5. Halaman Profil pengguna terautentikasi
        $respProfil = $this->actingAs($this->mahasiswa)->get('/profil');
        $respProfil->assertStatus(200);
    }
}
