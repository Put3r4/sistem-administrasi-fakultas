<?php

namespace Tests\Feature;

use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use Database\Seeders\AkunSuperAdminSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AngkatanDinamisRegisterTest extends TestCase
{
    use RefreshDatabase;

    protected Prodi $prodiInformatika;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(AkunSuperAdminSeeder::class);

        $this->prodiInformatika = Prodi::where('kode', 'IF')->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    protected function payloadMahasiswa(array $overrides = []): array
    {
        return array_merge([
            'peran' => 'mahasiswa',
            'mhs_nama' => 'Mahasiswa Uji Dinamis',
            'mhs_nim' => '2610550999',
            'mhs_prodi' => $this->prodiInformatika->id,
            'mhs_tempat_lahir' => 'Sumbawa Besar',
            'mhs_tanggal_lahir' => '15/05/2005',
            'mhs_alamat' => 'Jl. Raya Olat Maras, Sumbawa Besar',
            'mhs_whatsapp' => '081234567890',
            'email' => 'uji.dinamis@gmail.com',
            'password' => 'SandiKuat8',
            'password_confirmation' => 'SandiKuat8',
        ], $overrides);
    }

    public function test_pilihan_angkatan_bergeser_otomatis_mengikuti_waktu_real_time(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 10, 0, 0));

        $halaman2026 = $this->get('/register')->assertOk();
        $halaman2026->assertSee('data-tahun-angkatan="2026,2025,2024,2023,2022,2021,2020,2019"', false);
        $halaman2026->assertDontSee('Diambil otomatis dari dua digit awal NIM');
        $halaman2026->assertDontSee('-- Pilih Angkatan Masuk --');

        Carbon::setTestNow(Carbon::create(2029, 9, 1, 10, 0, 0));

        $halaman2029 = $this->get('/register')->assertOk();
        $halaman2029->assertSee('data-tahun-angkatan="2029,2028,2027,2026,2025,2024,2023,2022"', false);
        $halaman2029->assertDontSee('data-tahun-angkatan="2026,2025,2024,2023,2022,2021,2020,2019"', false);
    }

    public function test_pilihan_angkatan_mengikuti_periode_akademik_aktif_yang_lebih_maju(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 10, 0, 0));

        PeriodeAkademik::factory()->aktif()->create([
            'nama' => 'Ganjil 2027/2028',
            'tahun_mulai' => 2027,
            'tahun_selesai' => 2028,
            'semester' => 'ganjil',
            'tanggal_mulai' => '2027-09-01',
            'tanggal_selesai' => '2028-01-31',
        ]);

        $halaman = $this->get('/register')->assertOk();
        $halaman->assertSee('data-tahun-angkatan="2027,2026,2025,2024,2023,2022,2021,2020"', false);
        $halaman->assertDontSee('-- Pilih Angkatan Masuk --');
    }

    public function test_validasi_backend_menolak_angkatan_di_luar_rentang_dinamis(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 10, 0, 0));

        $resTerlaluLama = $this->post('/register', $this->payloadMahasiswa([
            'mhs_angkatan' => '2026',
            'mhs_nim' => '1810550991',
            'email' => 'lama@gmail.com',
        ]));
        $resTerlaluLama->assertSessionHasErrors([
            'angkatan' => 'Angkatan 2018 sudah tidak dapat diterima karena sudah melewati masa studi.',
        ]);

        $resTerlaluBaru = $this->post('/register', $this->payloadMahasiswa([
            'mhs_angkatan' => '2019',
            'mhs_nim' => '2710550992',
            'email' => 'baru@gmail.com',
        ]));
        $resTerlaluBaru->assertSessionHasErrors([
            'angkatan' => 'Angkatan 2027 belum termasuk angkatan yang dapat didaftarkan.',
        ]);
    }

    public function test_validasi_backend_menerima_angkatan_dalam_rentang_dinamis(): void
    {
        Notification::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 10, 0, 0));

        $resBatasBawah = $this->post('/register', $this->payloadMahasiswa([
            'mhs_angkatan' => '2026',
            'mhs_nim' => '1910550993',
            'email' => 'valid.bawah@gmail.com',
        ]));
        $resBatasBawah->assertSessionDoesntHaveErrors(['angkatan']);
        $resBatasBawah->assertRedirect('/status-akun');
        $this->assertDatabaseHas('profil_mahasiswa', [
            'nim' => '1910550993',
            'angkatan' => '2019',
        ]);

        $this->post('/logout');

        $resBatasAtas = $this->post('/register', $this->payloadMahasiswa([
            'mhs_angkatan' => '2019',
            'mhs_nim' => '2610550994',
            'email' => 'valid.atas@gmail.com',
            'mhs_whatsapp' => '0812345678901',
        ]));
        $resBatasAtas->assertSessionDoesntHaveErrors(['angkatan']);
        $resBatasAtas->assertRedirect('/status-akun');
        $this->assertDatabaseHas('profil_mahasiswa', [
            'nim' => '2610550994',
            'angkatan' => '2026',
        ]);
    }

    public function test_angkatan_disimpan_dari_dua_digit_awal_nim(): void
    {
        Notification::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 4, 10, 0, 0));

        $payload2024 = $this->payloadMahasiswa([
            'mhs_nim' => '241001049',
            'mhs_angkatan' => '2019',
            'email' => 'nim.2024@gmail.com',
        ]);

        $res2024 = $this->post('/register', $payload2024);

        $res2024->assertRedirect('/status-akun');
        $this->assertDatabaseHas('profil_mahasiswa', [
            'nim' => '241001049',
            'angkatan' => '2024',
        ]);

        $this->post('/logout');

        $payload2023 = $this->payloadMahasiswa([
            'mhs_nim' => '231001049',
            'email' => 'nim.2023@gmail.com',
            'mhs_whatsapp' => '081345678901',
        ]);
        unset($payload2023['mhs_angkatan']);

        $res2023 = $this->post('/register', $payload2023);

        $res2023->assertRedirect('/status-akun');
        $this->assertDatabaseHas('profil_mahasiswa', [
            'nim' => '231001049',
            'angkatan' => '2023',
        ]);
    }
}
