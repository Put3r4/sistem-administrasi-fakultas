<?php

namespace Tests\Feature;

use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegisterGalatPerKolomTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('register|127.0.0.1');
        $this->seed([PeranSeeder::class, ProdiSeeder::class]);
    }

    /**
     * @return array<string, string>
     */
    public static function peranNonMahasiswaProvider(): array
    {
        return [
            'dosen' => ['dosen'],
            'admin fakultas' => ['admin_fakultas'],
            'dekan' => ['dekan'],
            'wakil dekan' => ['wakil_dekan'],
        ];
    }

    #[DataProvider('peranNonMahasiswaProvider')]
    public function test_galat_registrasi_peran_lain_tidak_memakai_kotak_ringkasan(string $peran): void
    {
        $response = $this->from('/register')->post('/register', ['peran' => $peran]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['nama', 'email', 'password', 'no_wa']);

        $halaman = $this->get('/register');

        $halaman->assertOk();
        $halaman->assertDontSee('Mohon periksa kembali formulir Anda');
        $halaman->assertDontSee('Terdapat beberapa kesalahan pengisian');
        $halaman->assertSee('Alamat surel wajib diisi.');
        $halaman->assertSee('Kata sandi wajib diisi.');
        $halaman->assertSee('Nomor WhatsApp wajib diisi.');
    }

    public function test_galat_dosen_dikirim_ke_kolom_masing_masing(): void
    {
        $this->from('/register')->post('/register', ['peran' => 'dosen']);

        $halaman = $this->get('/register');

        $halaman->assertSee('Nama lengkap beserta gelar wajib diisi.');
        $halaman->assertSee('Nomor Induk Dosen Nasional (NIDN) wajib diisi.');
        $halaman->assertSee('Program studi wajib dipilih.');
    }
}
