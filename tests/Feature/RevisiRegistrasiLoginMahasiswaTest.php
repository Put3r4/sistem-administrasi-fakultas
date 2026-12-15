<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\Berkas;
use App\Models\BerkasProfil;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use Database\Seeders\AkunSuperAdminSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RevisiRegistrasiLoginMahasiswaTest extends TestCase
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

    /**
     * @return array<string, mixed>
     */
    protected function payloadValidMahasiswa(array $overrides = []): array
    {
        return array_merge([
            'peran' => 'mahasiswa',
            'mhs_nama' => 'Budi Santoso',
            'mhs_nim' => '2410550123',
            'mhs_prodi' => $this->prodiInformatika->id,
            'mhs_angkatan' => '2024',
            'mhs_tempat_lahir' => 'Sumbawa Besar',
            'mhs_tanggal_lahir' => '15/05/2005',
            'mhs_alamat' => 'Jl. Raya Olat Maras, Dusun Batu Alang, RT 02/RW 01, Desa Pernek',
            'mhs_whatsapp' => '081234567890',
            'email' => 'budi.santoso@gmail.com',
            'password' => 'SandiKuat8',
            'password_confirmation' => 'SandiKuat8',
        ], $overrides);
    }

    public function test_mahasiswa_dapat_mendaftar_dengan_email_bebas_tanpa_ktm_lalu_login_dengan_nim_atau_email(): void
    {
        Notification::fake();

        $response = $this->post('/register', $this->payloadValidMahasiswa(['email' => 'Budi.Santoso@Gmail.com']));

        $response->assertRedirect('/status-akun');
        $this->assertAuthenticated();

        $user = User::whereHas('profilMahasiswa', fn ($q) => $q->where('nim', '2410550123'))->first();
        $this->assertNotNull($user);
        $this->assertSame('budi.santoso@gmail.com', $user->email);
        $this->assertSame(StatusAkun::Menunggu->value, $user->status_akun);
        $this->assertTrue($user->punyaPeran(PeranKode::Mahasiswa));
        $this->assertSame(0, BerkasProfil::where('user_id', $user->id)->count());

        // Logout lalu login kembali memakai NIM + kata sandi
        $this->post('/logout');
        $this->assertGuest();

        $loginResponse = $this->post('/login', [
            'email' => '2410550123',
            'password' => 'SandiKuat8',
        ]);

        $loginResponse->assertRedirect('/status-akun');
        $this->assertAuthenticatedAs($user);

        // Logout lalu login memakai alamat email (huruf besar/kecil tidak dibedakan)
        $this->post('/logout');
        $this->assertGuest();

        $loginEmail = $this->post('/login', [
            'email' => 'BUDI.santoso@gmail.com',
            'password' => 'SandiKuat8',
        ]);

        $loginEmail->assertRedirect('/status-akun');
        $this->assertAuthenticatedAs($user);
    }

    public function test_email_mahasiswa_wajib_diisi_berformat_valid_dan_unik(): void
    {
        $resKosong = $this->from('/register')->post('/register', $this->payloadValidMahasiswa(['email' => '']));
        $resKosong->assertRedirect('/register');
        $resKosong->assertSessionHasErrors(['email' => 'Alamat surel wajib diisi.']);

        $resTanpaAt = $this->from('/register')->post('/register', $this->payloadValidMahasiswa(['email' => 'budigmail.com']));
        $resTanpaAt->assertSessionHasErrors(['email' => 'Format alamat surel tidak valid.']);

        $this->post('/register', $this->payloadValidMahasiswa());
        $this->post('/logout');

        $resDuplikat = $this->from('/register')->post('/register', $this->payloadValidMahasiswa([
            'mhs_nim' => '2410550555',
        ]));
        $resDuplikat->assertSessionHasErrors(['email' => 'Alamat surel sudah terdaftar dalam sistem.']);
    }

    public function test_login_menolak_identitas_yang_bukan_nim_atau_email_valid(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'budi-tanpa-at',
            'password' => 'SandiKuat8',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_mahasiswa_aktif_dapat_login_dengan_nim_menuju_dasbor(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create([
            'email' => null,
            'password' => Hash::make('SandiKuat8'),
            'status_akun' => StatusAkun::Aktif->value,
        ]);

        ProfilMahasiswa::create([
            'user_id' => $mahasiswa->id,
            'nim' => '2410550777',
            'prodi_id' => $this->prodiInformatika->id,
            'angkatan' => '2024',
            'tempat_lahir' => 'Sumbawa',
            'tanggal_lahir' => '2005-03-10',
            'alamat' => 'Jl. Merdeka No. 1',
            'no_wa' => '0812345678901',
        ]);

        $response = $this->post('/login', [
            'email' => '2410550777',
            'password' => 'SandiKuat8',
        ]);

        $response->assertRedirect('/dasbor');
        $this->assertAuthenticatedAs($mahasiswa);
    }

    public function test_validasi_nama_minimal_3_karakter_dan_prodi_tidak_kosong(): void
    {
        $response = $this->from('/register')->post('/register', $this->payloadValidMahasiswa([
            'mhs_nama' => 'Al',
            'mhs_prodi' => '',
            'mhs_angkatan' => '',
        ]));

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['nama', 'prodi_id']);
        $response->assertSessionDoesntHaveErrors(['angkatan']);
    }

    public function test_validasi_tempat_lahir_tidak_boleh_mengandung_angka(): void
    {
        $response = $this->from('/register')->post('/register', $this->payloadValidMahasiswa([
            'mhs_tempat_lahir' => 'Sumbawa 123',
        ]));

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors([
            'tempat_lahir' => 'Tempat lahir tidak boleh mengandung angka.',
        ]);
    }

    public function test_validasi_tanggal_lahir_logis_tidak_terlalu_muda_atau_tua_dan_kalender_valid(): void
    {
        // Terlalu muda (< 15 tahun)
        $resMuda = $this->from('/register')->post('/register', $this->payloadValidMahasiswa([
            'mhs_tanggal_lahir' => now()->subYears(10)->format('d/m/Y'),
        ]));
        $resMuda->assertRedirect('/register');
        $resMuda->assertSessionHasErrors('tanggal_lahir');

        // Terlalu tua (> 70 tahun)
        $resTua = $this->from('/register')->post('/register', $this->payloadValidMahasiswa([
            'mhs_tanggal_lahir' => now()->subYears(80)->format('d/m/Y'),
        ]));
        $resTua->assertRedirect('/register');
        $resTua->assertSessionHasErrors('tanggal_lahir');

        // Tanggal kalender tidak valid (31 Februari)
        $resKalender = $this->from('/register')->post('/register', $this->payloadValidMahasiswa([
            'mhs_tanggal_lahir' => '31/02/2005',
        ]));
        $resKalender->assertRedirect('/register');
        $resKalender->assertSessionHasErrors('tanggal_lahir');
    }

    public function test_validasi_nomor_wa_harus_diawali_08_dan_panjang_12_sampai_13_digit(): void
    {
        // Tidak diawali 08
        $resPrefix = $this->from('/register')->post('/register', $this->payloadValidMahasiswa([
            'mhs_whatsapp' => '091234567890',
        ]));
        $resPrefix->assertSessionHasErrors('no_wa');

        // Terlalu pendek (11 digit)
        $resPendek = $this->from('/register')->post('/register', $this->payloadValidMahasiswa([
            'mhs_whatsapp' => '08123456789',
        ]));
        $resPendek->assertSessionHasErrors('no_wa');

        // Terlalu panjang (14 digit)
        $resPanjang = $this->from('/register')->post('/register', $this->payloadValidMahasiswa([
            'mhs_whatsapp' => '08123456789012',
        ]));
        $resPanjang->assertSessionHasErrors('no_wa');

        // Valid 13 digit (08 + 11 digit)
        $resValid13 = $this->post('/register', $this->payloadValidMahasiswa([
            'mhs_nim' => '2410550998',
            'email' => 'budi.dua@yahoo.com',
            'mhs_whatsapp' => '0812345678901',
        ]));
        $resValid13->assertRedirect('/status-akun');
    }

    public function test_validasi_kata_sandi_minimal_kuat_8_karakter_tanpa_wajib_simbol(): void
    {
        // Kurang dari 8 karakter
        $resPendek = $this->from('/register')->post('/register', $this->payloadValidMahasiswa([
            'password' => 'Sandi8',
            'password_confirmation' => 'Sandi8',
        ]));
        $resPendek->assertSessionHasErrors('password');

        // Tidak ada angka
        $resTanpaAngka = $this->from('/register')->post('/register', $this->payloadValidMahasiswa([
            'password' => 'SandiKuat',
            'password_confirmation' => 'SandiKuat',
        ]));
        $resTanpaAngka->assertSessionHasErrors('password');

        // Tidak ada huruf besar
        $resTanpaBesar = $this->from('/register')->post('/register', $this->payloadValidMahasiswa([
            'password' => 'sandikuat8',
            'password_confirmation' => 'sandikuat8',
        ]));
        $resTanpaBesar->assertSessionHasErrors('password');
    }

    public function test_mahasiswa_dapat_mengunggah_dan_memperbarui_foto_ktm_di_profil(): void
    {
        Storage::fake('local');

        $mahasiswa = User::factory()->mahasiswa()->create([
            'email' => null,
            'status_akun' => StatusAkun::Aktif->value,
        ]);

        ProfilMahasiswa::create([
            'user_id' => $mahasiswa->id,
            'nim' => '2410550333',
            'prodi_id' => $this->prodiInformatika->id,
            'angkatan' => '2024',
            'tempat_lahir' => 'Sumbawa',
            'tanggal_lahir' => '2005-05-15',
            'alamat' => 'Jl. Raya Olat Maras',
            'no_wa' => '081234567890',
        ]);

        $this->actingAs($mahasiswa);

        $this->get('/profil')
            ->assertStatus(200)
            ->assertSee('Kartu Tanda Mahasiswa (KTM)')
            ->assertSee('Belum Diunggah');

        // Unggah KTM pertama kali dari profil
        $file1 = UploadedFile::fake()->create('ktm_baru.jpg', 300, 'image/jpeg');
        $res1 = $this->post('/profil/ktm', ['foto_ktm' => $file1]);
        $res1->assertRedirect();
        $res1->assertSessionHas('status');

        $berkas1 = Berkas::where('diunggah_oleh', $mahasiswa->id)->where('jenis', JenisBerkas::Ktm->value)->first();
        $this->assertNotNull($berkas1);
        $this->assertSame(1, $berkas1->versi);
        $this->assertTrue((bool) $berkas1->aktif);
        Storage::disk('local')->assertExists($berkas1->path_privat);

        // Perbarui KTM kedua kali dari profil
        $file2 = UploadedFile::fake()->create('ktm_pengganti.pdf', 500, 'application/pdf');
        $res2 = $this->post('/profil/ktm', ['foto_ktm' => $file2]);
        $res2->assertRedirect();

        $berkas1->refresh();
        $this->assertFalse((bool) $berkas1->aktif);

        $berkas2 = Berkas::where('diunggah_oleh', $mahasiswa->id)->where('versi', 2)->first();
        $this->assertNotNull($berkas2);
        $this->assertTrue((bool) $berkas2->aktif);
        Storage::disk('local')->assertExists($berkas2->path_privat);

        $this->get('/profil')
            ->assertStatus(200)
            ->assertSee('Sudah Diunggah')
            ->assertSee('ktm_pengganti.pdf');
    }

    public function test_non_mahasiswa_ditolak_mengunggah_ktm_di_profil(): void
    {
        Storage::fake('local');

        $dosen = User::factory()->dosen()->create([
            'status_akun' => StatusAkun::Aktif->value,
        ]);

        $response = $this->actingAs($dosen)->post('/profil/ktm', [
            'foto_ktm' => UploadedFile::fake()->create('ktm.jpg', 200, 'image/jpeg'),
        ]);

        $response->assertStatus(403);
    }

    public function test_halaman_register_dan_login_menampilkan_penyesuaian_mahasiswa(): void
    {
        $resRegister = $this->get('/register');

        $resRegister->assertStatus(200)
            ->assertSee('x-data="formRegistrasi()"', false)
            ->assertSee('placeholder="Sesuai KTP"', false)
            ->assertSee('placeholder="Contoh: 2410550049"', false)
            ->assertSee('name="mhs_foto_ktm"', false)
            ->assertSee('name="dosen_identitas"', false)
            ->assertSee('name="admin_sk"', false)
            ->assertSee('name="pimpinan_sk"', false)
            ->assertSee('(Opsional)')
            ->assertSee('-- Pilih Program Studi --')
            ->assertSee('Angkatan Masuk')
            ->assertDontSee('Diambil otomatis dari dua digit awal NIM')
            ->assertDontSee('-- Pilih Angkatan Masuk --')
            ->assertSee('Dusun Batu Alang')
            ->assertDontSee('(hanya angka)')
            ->assertDontSee('Angka awal')
            ->assertDontSee('tanpa akun surel kampus')
            ->assertDontSee('Relasi bimbingan akademik akan dibuat otomatis saat akun diverifikasi oleh Super Admin.')
            ->assertDontSee('Nomor WhatsApp wajib diisi 10–11 digit setelah 08 (total 12–13 digit).');

        // Pastikan tidak ada fragmen JS x-data yang bocor sebagai teks HTML
        $htmlTanpaScript = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $resRegister->getContent());
        $this->assertStringNotContainsString('skor += 1', (string) $htmlTanpaScript);
        $this->assertStringNotContainsString('labelKekuatan()', (string) $htmlTanpaScript);

        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('Alamat Email / NIM')
            ->assertSee('Masukkan email terdaftar');

        $superAdmin = User::where('email', 'superadmin@frs.test')->firstOrFail();
        $this->actingAs($superAdmin)
            ->get('/dasbor/super-admin')
            ->assertStatus(200)
            ->assertDontSee('KTM &amp; SK menunggu persetujuan', false)
            ->assertDontSee('Log peristiwa &amp; keamanan sistem WITA', false)
            ->assertDontSee('Nonaktif/Ditolak');
    }

    public function test_dasbor_super_admin_menampilkan_antrean_verifikasi_pendaftaran_akun(): void
    {
        $mahasiswa = User::factory()->create([
            'nama' => 'Pendaftar Antrean Dasbor',
            'email' => 'pendaftar.dasbor@gmail.com',
            'status_akun' => StatusAkun::Menunggu->value,
        ]);
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        ProfilMahasiswa::create([
            'user_id' => $mahasiswa->id,
            'nim' => '2410550888',
            'prodi_id' => $this->prodiInformatika->id,
            'angkatan' => '2024',
            'tempat_lahir' => 'Sumbawa Besar',
            'tanggal_lahir' => '2005-05-15',
            'alamat' => 'Jl. Raya Olat Maras',
            'no_wa' => '081234567890',
        ]);

        $superAdmin = User::where('email', 'superadmin@frs.test')->firstOrFail();

        $respons = $this->actingAs($superAdmin)
            ->get('/dasbor/super-admin')
            ->assertStatus(200)
            ->assertSee('Pendaftar Antrean Dasbor')
            ->assertSee('pendaftar.dasbor@gmail.com')
            ->assertSee('2410550888')
            ->assertSee('Tanpa lampiran')
            ->assertDontSee('Tidak ada pendaftaran akun baru yang menunggu verifikasi saat ini.');

        // Pastikan modal aktivasi berada di dalam ruang lingkup x-data utama dasbor
        $html = $respons->getContent();
        $posisiXData = strpos($html, 'bukaModalSetujui(akun)');
        $posisiModalSetujui = strpos($html, 'Aktifkan Akun Sekarang');
        $this->assertNotFalse($posisiXData);
        $this->assertNotFalse($posisiModalSetujui);
        $this->assertGreaterThan($posisiXData, $posisiModalSetujui);
    }
}
