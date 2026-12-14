<?php

namespace Tests\Feature;

use App\Models\Peran;
use App\Models\Prodi;
use App\Models\User;
use Database\Seeders\AkunSuperAdminSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Tahap3AutentikasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Siapkan peran, prodi, dan superadmin bawaan
        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(AkunSuperAdminSeeder::class);

        RateLimiter::clear('superadmin@frs.test|127.0.0.1');
    }

    /**
     * Uji Tampilan Halaman Login
     */
    public function test_halaman_login_dapat_diakses_dengan_tata_letak_dua_kolom(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Masuk ke Akun Anda');
        $response->assertSee('Alamat Email');
        $response->assertSee('Kata Sandi');
        $response->assertSee('Ingat saya');
        $response->assertSee('Masuk ke Sistem');
        $response->assertSee('Daftar Akun Baru (Register)');

        // Tautan lupa kata sandi + fallback Super Admin
        $response->assertSee('Lupa kata sandi?');
        $response->assertSee(route('password.request'), false);
        $response->assertSee('Hubungi Super Admin');

        // Nilai jual kolom kiri
        $response->assertSee('Satu pintu layanan administrasi fakultas');
        $response->assertSee('Persuratan, tugas akhir, dan layanan akademik FRS UTS berbasis dokumen ber-QR Code.');
        $response->assertSee('Fakultas Rekayasa Sistem');
        $response->assertSee('Kembali ke Beranda');
    }

    /**
     * Uji Login Minimal yang BERFUNGSI dengan akun Super Admin dari Seeder
     */
    public function test_login_berhasil_dengan_akun_superadmin_dan_mengarahkan_ke_dasbor(): void
    {
        $response = $this->post('/login', [
            'email' => 'superadmin@frs.test',
            'password' => 'FrsDemo#2026',
        ]);

        $response->assertRedirect('/dasbor');
        $this->assertAuthenticated();

        $user = auth()->user();
        $this->assertSame('superadmin@frs.test', $user->email);
        $this->assertSame('aktif', $user->status_akun);
    }

    /**
     * Uji Kredensial Salah Menampilkan Pesan Galat Bahasa Indonesia
     */
    public function test_login_gagal_kredensial_salah_menampilkan_pesan_bahasa_indonesia(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'superadmin@frs.test',
            'password' => 'KataSandiSalah123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'email' => 'Kredensial yang Anda masukkan tidak cocok dengan data kami.',
        ]);

        $this->assertGuest();
    }

    /**
     * Uji Akun Berstatus Menunggu Verifikasi Boleh Masuk dan Mengarah ke /status-akun
     */
    public function test_login_pada_akun_berstatus_menunggu_verifikasi_mengarahkan_ke_status_akun(): void
    {
        $user = User::create([
            'nama' => 'Mahasiswa Baru',
            'email' => 'mhs.menunggu@uts.ac.id',
            'password' => Hash::make('Rahasia123#'),
            'status_akun' => 'menunggu',
            'berlaku_hingga' => now()->addYears(4)->toDateString(),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'mhs.menunggu@uts.ac.id',
            'password' => 'Rahasia123#',
        ]);

        $response->assertRedirect('/status-akun');
        $this->assertAuthenticatedAs($user);

        // Mengakses dasbor dialihkan ke /status-akun oleh middleware akun.aktif
        $respDasbor = $this->get('/dasbor');
        $respDasbor->assertRedirect('/status-akun');
    }

    /**
     * Uji Akun Berstatus Ditolak Boleh Masuk dan Melihat Alasan Penolakan di /status-akun
     */
    public function test_login_pada_akun_ditolak_mengarahkan_ke_status_akun(): void
    {
        $user = User::create([
            'nama' => 'Mahasiswa Ditolak',
            'email' => 'mhs.ditolak@uts.ac.id',
            'password' => Hash::make('Rahasia123#'),
            'status_akun' => 'ditolak',
            'alasan_penolakan' => 'Foto KTM buram dan tidak terbaca jelas.',
            'berlaku_hingga' => now()->addYears(4)->toDateString(),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'mhs.ditolak@uts.ac.id',
            'password' => 'Rahasia123#',
        ]);

        $response->assertRedirect('/status-akun');
        $this->assertAuthenticatedAs($user);

        // Halaman status-akun menampilkan alasan penolakan
        $respStatus = $this->get('/status-akun');
        $respStatus->assertSee('Foto KTM buram dan tidak terbaca jelas.');
    }

    /**
     * Uji Akun Berstatus Nonaktif Ditolak Masuk
     */
    public function test_login_gagal_pada_akun_nonaktif_atau_masa_berlaku_habis(): void
    {
        // 1. Akun berstatus nonaktif
        User::create([
            'nama' => 'Alumni Nonaktif',
            'email' => 'alumni.nonaktif@uts.ac.id',
            'password' => Hash::make('Rahasia123#'),
            'status_akun' => 'nonaktif',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'alumni.nonaktif@uts.ac.id',
            'password' => 'Rahasia123#',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');

        $error = session('errors')->first('email');
        $this->assertStringContainsString('dinonaktifkan', $error);
        $this->assertGuest();

        // 2. Akun aktif tetapi masa berlaku telah habis (kedaluwarsa)
        User::create([
            'nama' => 'Pengguna Kedaluwarsa',
            'email' => 'habis.berlaku@uts.ac.id',
            'password' => Hash::make('Rahasia123#'),
            'status_akun' => 'aktif',
            'berlaku_hingga' => now()->subDay()->toDateString(),
        ]);

        $respExpired = $this->from('/login')->post('/login', [
            'email' => 'habis.berlaku@uts.ac.id',
            'password' => 'Rahasia123#',
        ]);

        $respExpired->assertRedirect('/login');
        $respExpired->assertSessionHasErrors('email');

        $errorExp = session('errors')->first('email');
        $this->assertStringContainsString('habis', $errorExp);
        $this->assertGuest();
    }

    /**
     * Uji Pembatasan Laju (Rate Limiting) Terlalu Banyak Percobaan
     */
    public function test_pembatasan_laju_terlalu_banyak_percobaan(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'percobaan.limiter@uts.ac.id',
                'password' => 'SalahTerus#123',
            ]);
        }

        $response = $this->post('/login', [
            'email' => 'percobaan.limiter@uts.ac.id',
            'password' => 'SalahTerus#123',
        ]);

        $response->assertSessionHasErrors('email');
        $error = session('errors')->first('email');
        $this->assertStringContainsString('Terlalu banyak percobaan. Coba lagi dalam', $error);
    }

    /**
     * Uji Keluar (Logout)
     */
    public function test_pengguna_dapat_keluar_melalui_rute_post_logout(): void
    {
        $user = User::where('email', 'superadmin@frs.test')->first();
        $this->actingAs($user);

        $response = $this->post('/logout');

        $response->assertRedirect('/');
        $this->assertGuest();
    }

    /**
     * Uji Halaman Register Dua Langkah dengan x-stepper
     */
    public function test_halaman_register_menampilkan_pilihan_peran_tanpa_superadmin(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Daftar Akun Baru');
        $response->assertSee('Pilih Peran Anda di Fakultas');

        // Memastikan 5 peran tersedia
        $response->assertSee('Mahasiswa');
        $response->assertSee('Dosen');
        $response->assertSee('Admin Fakultas');
        $response->assertSee('Dekan');
        $response->assertSee('Wakil Dekan');

        // Memastikan Super Admin TIDAK ADA pada kartu pilihan
        $response->assertDontSee('value="super_admin"', false);

        // Memastikan 4 Prodi tersedia
        $response->assertSee('Informatika');
        $response->assertSee('Teknik Elektro');
        $response->assertSee('Teknik Mesin');
        $response->assertSee('Teknik Industri');

        // Memastikan Indikator Kekuatan Kata Sandi terpasang
        $response->assertSee('Kekuatan Kata Sandi:');
    }

    /**
     * Uji Pengiriman Registrasi Mahasiswa Sungguhan Menyimpan Data dan Mengarahkan ke Status Akun
     */
    public function test_kirim_register_mahasiswa_sungguhan_mengarahkan_ke_status_akun(): void
    {
        Storage::fake('local');
        $prodi = Prodi::where('kode', 'IF')->first();
        $fileKtm = UploadedFile::fake()->create('ktm_mhs.jpg', 500, 'image/jpeg');

        $response = $this->post('/register', [
            'peran' => 'mahasiswa',
            'nama' => 'Ahmad Syahrul',
            'nim' => '2410550049',
            'prodi_id' => $prodi->id,
            'angkatan' => '2024',
            'tempat_lahir' => 'Sumbawa',
            'tanggal_lahir' => '2005-08-17',
            'alamat' => 'Jl. Raya Olat Maras, Sumbawa',
            'no_wa' => '081234567890',
            'foto_ktm' => $fileKtm,
            'email' => 'ahmad.syahrul@uts.ac.id',
            'password' => 'RahasiaKuat#2026',
            'password_confirmation' => 'RahasiaKuat#2026',
        ]);

        $response->assertRedirect('/status-akun');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'ahmad.syahrul@uts.ac.id',
            'status_akun' => 'menunggu',
        ]);
        $this->assertDatabaseHas('profil_mahasiswa', [
            'nim' => '2410550049',
            'angkatan' => '2024',
        ]);
    }

    /**
     * Uji Halaman Status Akun (/status-akun) Menampilkan 3 Contoh Keadaan
     */
    public function test_halaman_status_akun_menampilkan_tiga_contoh_keadaan(): void
    {
        // 1. Contoh Menunggu Verifikasi
        $resMenunggu = $this->get('/status-akun?contoh=menunggu');
        $resMenunggu->assertStatus(200);
        $resMenunggu->assertSee('Menunggu Konfirmasi');
        $resMenunggu->assertSee('Silakan tunggu konfirmasi pengaktifan akun Anda.');
        $resMenunggu->assertDontSee('Super Admin');

        // 2. Contoh Ditolak
        $resDitolak = $this->get('/status-akun?contoh=ditolak');
        $resDitolak->assertStatus(200);
        $resDitolak->assertSee('Pendaftaran Akun Ditolak');
        $resDitolak->assertSee('Alasan Penolakan Terbaru');
        $resDitolak->assertSee('Perbaiki Data Pendaftaran');

        // 3. Contoh Nonaktif
        $resNonaktif = $this->get('/status-akun?contoh=nonaktif');
        $resNonaktif->assertStatus(200);
        $resNonaktif->assertSee('Akun Nonaktif atau Masa Berlaku Habis');
        $resNonaktif->assertSee('Hubungi Super Admin untuk Aktivasi Kembali');
    }
}
