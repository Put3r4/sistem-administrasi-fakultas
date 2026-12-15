<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusRelasi;
use App\Models\Berkas;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Notifications\AkunPerluVerifikasi;
use App\Notifications\RelasiDiminta;
use Database\Seeders\AkunSuperAdminSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TahapM22RegistrasiLoginVerifikasiTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected Prodi $prodiInformatika;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(AkunSuperAdminSeeder::class);

        $this->superAdmin = User::where('email', 'superadmin@frs.test')->first();
        $this->prodiInformatika = Prodi::where('kode', 'IF')->first();

        RateLimiter::clear('percobaan@uts.ac.id|127.0.0.1');
    }

    /**
     * 1. Registrasi Mahasiswa dengan Data Valid, Unggah KTM, dan Pilihan Dosen PA Sementara.
     */
    public function test_registrasi_mahasiswa_berhasil_menyimpan_data_dan_berkas(): void
    {
        Storage::fake('local');
        Notification::fake();

        // Siapkan Dosen aktif sebagai pilihan PA
        $dosenPa = User::factory()->dosen()->create(['nama' => 'Dr. Ir. Dosen PA']);
        ProfilDosen::create([
            'user_id' => $dosenPa->id,
            'nidn' => '0812345678',
            'prodi_id' => $this->prodiInformatika->id,
            'no_wa' => '081234567890',
        ]);

        $fileKtm = UploadedFile::fake()->create('ktm_mhs.png', 800, 'image/png');

        $payload = [
            'peran' => 'mahasiswa',
            'nama' => 'Fulan Mahasiswa',
            'email' => 'fulan.mhs@uts.ac.id',
            'password' => 'PasswordKuat123#',
            'password_confirmation' => 'PasswordKuat123#',
            'nim' => '2410550099',
            'prodi_id' => $this->prodiInformatika->id,
            'angkatan' => '2024',
            'tempat_lahir' => 'Sumbawa',
            'tanggal_lahir' => '2005-05-15',
            'alamat' => 'Jl. Kebangsaan No. 45 Sumbawa',
            'no_wa' => '081987654321',
            'dosen_pa_id' => $dosenPa->id,
            'foto_ktm' => $fileKtm,
        ];

        $response = $this->post('/register', $payload);

        $response->assertRedirect('/status-akun');
        $this->assertAuthenticated();

        $user = User::where('email', 'fulan.mhs@uts.ac.id')->first();
        $this->assertNotNull($user);
        $this->assertSame(StatusAkun::Menunggu->value, $user->status_akun);
        $this->assertTrue($user->punyaPeran(PeranKode::Mahasiswa));
        $this->assertNotNull($user->berlaku_hingga);

        // Profil Mahasiswa
        $profil = ProfilMahasiswa::where('user_id', $user->id)->first();
        $this->assertNotNull($profil);
        $this->assertSame('2410550099', $profil->nim);
        $this->assertSame($dosenPa->id, $profil->dosen_pa_sementara_id);

        // Berkas KTM tersimpan di disk privat
        $berkas = Berkas::where('diunggah_oleh', $user->id)->first();
        $this->assertNotNull($berkas);
        $this->assertSame(JenisBerkas::Ktm->value, $berkas->jenis->value);
        $this->assertTrue($berkas->sensitif);
        Storage::disk('local')->assertExists($berkas->path_privat);

        // Notifikasi ke Super Admin
        Notification::assertSentTo($this->superAdmin, AkunPerluVerifikasi::class);

        // Audit Log
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'registrasi_akun',
            'user_id' => $user->id,
        ]);
    }

    /**
     * 2. Registrasi Dosen dan Pejabat Berhasil Menyimpan Profil Terkait.
     */
    public function test_registrasi_dosen_dan_pejabat_berhasil(): void
    {
        Storage::fake('local');

        // A. Registrasi Dosen
        $responseDosen = $this->post('/register', [
            'peran' => 'dosen',
            'nama' => 'Dosen Pengajar Baru',
            'email' => 'dosen.baru@uts.ac.id',
            'password' => 'PasswordKuat123#',
            'password_confirmation' => 'PasswordKuat123#',
            'nidn' => '0899887766',
            'prodi_id' => $this->prodiInformatika->id,
            'gelar' => 'M.Kom.',
            'no_wa' => '082111222333',
        ]);

        $responseDosen->assertRedirect('/status-akun');
        $dosenUser = User::where('email', 'dosen.baru@uts.ac.id')->first();
        $this->assertNotNull($dosenUser);
        $this->assertTrue($dosenUser->punyaPeran(PeranKode::Dosen));
        $this->assertDatabaseHas('profil_dosen', [
            'user_id' => $dosenUser->id,
            'nidn' => '0899887766',
            'gelar' => 'M.Kom.',
        ]);

        // Logout untuk registrasi pejabat
        $this->post('/logout');

        // B. Registrasi Pejabat (Dekan)
        $responsePejabat = $this->post('/register', [
            'peran' => 'dekan',
            'nama' => 'Calon Dekan Baru',
            'email' => 'calon.dekan@uts.ac.id',
            'password' => 'PasswordKuat123#',
            'password_confirmation' => 'PasswordKuat123#',
            'nip_nidn' => '198501012010011001',
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
            'no_wa' => '081333444555',
        ]);

        $responsePejabat->assertRedirect('/status-akun');
        $pejabatUser = User::where('email', 'calon.dekan@uts.ac.id')->first();
        $this->assertNotNull($pejabatUser);
        $this->assertTrue($pejabatUser->punyaPeran(PeranKode::Dekan));
        $this->assertDatabaseHas('profil_pejabat', [
            'user_id' => $pejabatUser->id,
            'nip_nidn' => '198501012010011001',
        ]);
    }

    /**
     * 3. Validasi NIM, NIDN, NIP: Harus Angka, Maksimal 20 Karakter, dan Unik.
     */
    public function test_validasi_nim_hanya_angka_dan_maksimal_20_karakter(): void
    {
        // NIM berisi huruf
        $resHuruf = $this->from('/register')->post('/register', [
            'peran' => 'mahasiswa',
            'nama' => 'Uji NIM Huruf',
            'email' => 'uji.huruf@uts.ac.id',
            'password' => 'PasswordKuat123#',
            'password_confirmation' => 'PasswordKuat123#',
            'nim' => '241055ABC',
            'prodi_id' => $this->prodiInformatika->id,
            'angkatan' => '2024',
            'tempat_lahir' => 'Sumbawa',
            'tanggal_lahir' => '2005-01-01',
            'alamat' => 'Sumbawa',
            'no_wa' => '081234567890',
            'foto_ktm' => UploadedFile::fake()->create('ktm.jpg', 100),
        ]);

        $resHuruf->assertRedirect('/register');
        $resHuruf->assertSessionHasErrors(['nim' => 'Hanya boleh angka, maksimal 20 karakter']);

        // NIM lebih dari 20 karakter (21 digit)
        $resPanjang = $this->from('/register')->post('/register', [
            'peran' => 'mahasiswa',
            'nama' => 'Uji NIM Panjang',
            'email' => 'uji.panjang@uts.ac.id',
            'password' => 'PasswordKuat123#',
            'password_confirmation' => 'PasswordKuat123#',
            'nim' => '123456789012345678901',
            'prodi_id' => $this->prodiInformatika->id,
            'angkatan' => '2024',
            'tempat_lahir' => 'Sumbawa',
            'tanggal_lahir' => '2005-01-01',
            'alamat' => 'Sumbawa',
            'no_wa' => '081234567890',
            'foto_ktm' => UploadedFile::fake()->create('ktm.jpg', 100),
        ]);

        $resPanjang->assertRedirect('/register');
        $resPanjang->assertSessionHasErrors(['nim' => 'Hanya boleh angka, maksimal 20 karakter']);
    }

    /**
     * 4. Alur Login Berdasarkan Status Akun: Menunggu & Ditolak Boleh Masuk ke /status-akun, Nonaktif Ditolak.
     */
    public function test_login_alur_status_akun(): void
    {
        // A. Akun Aktif -> Masuk ke Dasbor
        $userAktif = User::factory()->mahasiswa()->create([
            'email' => 'aktif@uts.ac.id',
            'password' => Hash::make('PasswordKuat123#'),
            'status_akun' => StatusAkun::Aktif->value,
        ]);

        $resAktif = $this->post('/login', [
            'email' => 'aktif@uts.ac.id',
            'password' => 'PasswordKuat123#',
        ]);
        $resAktif->assertRedirect('/dasbor');
        $this->assertAuthenticatedAs($userAktif);
        $this->post('/logout');

        // B. Akun Menunggu -> Masuk ke /status-akun
        $userMenunggu = User::factory()->mahasiswa()->create([
            'email' => 'menunggu@uts.ac.id',
            'password' => Hash::make('PasswordKuat123#'),
            'status_akun' => StatusAkun::Menunggu->value,
            'berlaku_hingga' => now()->addYears(4)->toDateString(),
        ]);

        $resMenunggu = $this->post('/login', [
            'email' => 'menunggu@uts.ac.id',
            'password' => 'PasswordKuat123#',
        ]);
        $resMenunggu->assertRedirect('/status-akun');
        $this->assertAuthenticatedAs($userMenunggu);

        // Jika mencoba buka dasbor, diarahkan kembali ke /status-akun oleh middleware
        $resAksesDasbor = $this->get('/dasbor');
        $resAksesDasbor->assertRedirect('/status-akun');
        $this->post('/logout');

        // C. Akun Ditolak -> Masuk ke /status-akun dan melihat alasan
        $userDitolak = User::factory()->mahasiswa()->create([
            'email' => 'ditolak@uts.ac.id',
            'password' => Hash::make('PasswordKuat123#'),
            'status_akun' => StatusAkun::Ditolak->value,
            'alasan_penolakan' => 'Foto KTM buram.',
            'berlaku_hingga' => now()->addYears(4)->toDateString(),
        ]);

        $resDitolak = $this->post('/login', [
            'email' => 'ditolak@uts.ac.id',
            'password' => 'PasswordKuat123#',
        ]);
        $resDitolak->assertRedirect('/status-akun');
        $this->assertAuthenticatedAs($userDitolak);

        $resStatus = $this->get('/status-akun');
        $resStatus->assertSee('Foto KTM buram.');
        $this->post('/logout');

        // D. Akun Nonaktif -> Ditolak masuk
        User::factory()->mahasiswa()->create([
            'email' => 'nonaktif@uts.ac.id',
            'password' => Hash::make('PasswordKuat123#'),
            'status_akun' => StatusAkun::Nonaktif->value,
        ]);

        $resNonaktif = $this->from('/login')->post('/login', [
            'email' => 'nonaktif@uts.ac.id',
            'password' => 'PasswordKuat123#',
        ]);
        $resNonaktif->assertRedirect('/login');
        $resNonaktif->assertSessionHasErrors(['email' => 'Akun dinonaktifkan. Hubungi Super Admin untuk informasi lebih lanjut.']);
        $this->assertGuest();
    }

    /**
     * 5. Masa Berlaku Habis (Kedaluwarsa): Otomatis Diubah Nonaktif Saat Login dan Dicatat di Audit Log.
     */
    public function test_login_akun_kedaluwarsa_otomatis_nonaktif_dan_catat_audit_log(): void
    {
        $userExpired = User::factory()->mahasiswa()->create([
            'email' => 'habis@uts.ac.id',
            'password' => Hash::make('PasswordKuat123#'),
            'status_akun' => StatusAkun::Aktif->value,
            'berlaku_hingga' => now()->subDay()->toDateString(),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'habis@uts.ac.id',
            'password' => 'PasswordKuat123#',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email' => 'Masa berlaku akun telah habis, hubungi Super Admin.']);
        $this->assertGuest();

        // Status berubah menjadi nonaktif di database
        $userExpired->refresh();
        $this->assertSame(StatusAkun::Nonaktif->value, $userExpired->status_akun);

        // Audit log dicatat
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'akun_kedaluwarsa',
            'user_id' => $userExpired->id,
        ]);
    }

    /**
     * 6. Perbaikan Data Registrasi untuk Akun yang Ditolak (/status-akun/perbaiki).
     */
    public function test_perbaikan_data_registrasi_mengembalikan_status_ke_menunggu(): void
    {
        Storage::fake('local');
        Notification::fake();

        $userDitolak = User::factory()->mahasiswa()->create([
            'nama' => 'Nama Salah',
            'status_akun' => StatusAkun::Ditolak->value,
            'alasan_penolakan' => 'Nama tidak sesuai KTP dan KTM buram.',
        ]);
        ProfilMahasiswa::create([
            'user_id' => $userDitolak->id,
            'nim' => '2410550011',
            'prodi_id' => $this->prodiInformatika->id,
            'angkatan' => '2024',
            'tempat_lahir' => 'Sumbawa',
            'tanggal_lahir' => '2005-01-01',
            'alamat' => 'Alamat lama',
            'no_wa' => '081234567890',
        ]);

        $fileBaru = UploadedFile::fake()->create('ktm_perbaikan.jpg', 600, 'image/jpeg');

        $this->actingAs($userDitolak);

        $response = $this->post('/status-akun/perbaiki', [
            'nama' => 'Nama Benar Sesuai KTP',
            'no_wa' => '081999888777',
            'alamat' => 'Alamat Baru',
            'berkas' => $fileBaru,
        ]);

        $response->assertRedirect('/status-akun');

        $userDitolak->refresh();
        $this->assertSame('Nama Benar Sesuai KTP', $userDitolak->nama);
        $this->assertSame(StatusAkun::Menunggu->value, $userDitolak->status_akun);
        $this->assertNull($userDitolak->alasan_penolakan);

        $profil = $userDitolak->profilMahasiswa;
        $this->assertSame('081999888777', $profil->no_wa);
        $this->assertSame('Alamat Baru', $profil->alamat);

        // Notifikasi ulang ke Super Admin
        Notification::assertSentTo($this->superAdmin, AkunPerluVerifikasi::class);

        // Audit log dicatat
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'perbaikan_data_registrasi',
            'user_id' => $userDitolak->id,
        ]);
    }

    /**
     * 7. Verifikasi Akun oleh Super Admin: Setujui (Aktifkan) & Pembuatan Relasi PA Otomatis.
     */
    public function test_super_admin_menyetujui_akun_dan_membuat_relasi_pa(): void
    {
        Notification::fake();

        $dosenPa = User::factory()->dosen()->create(['nama' => 'Dosen PA Terpilih']);
        ProfilDosen::create([
            'user_id' => $dosenPa->id,
            'nidn' => '0877665544',
            'prodi_id' => $this->prodiInformatika->id,
            'no_wa' => '081234567890',
        ]);

        $mahasiswa = User::factory()->mahasiswa()->create([
            'status_akun' => StatusAkun::Menunggu->value,
        ]);
        ProfilMahasiswa::create([
            'user_id' => $mahasiswa->id,
            'nim' => '2410550077',
            'prodi_id' => $this->prodiInformatika->id,
            'angkatan' => '2024',
            'tempat_lahir' => 'Sumbawa',
            'tanggal_lahir' => '2005-01-01',
            'alamat' => 'Sumbawa',
            'no_wa' => '081234567890',
            'dosen_pa_sementara_id' => $dosenPa->id,
        ]);

        $this->actingAs($this->superAdmin);

        // Akses daftar verifikasi
        $resIndex = $this->get('/dasbor/super-admin/verifikasi-akun');
        $resIndex->assertStatus(200);
        $resIndex->assertSee($mahasiswa->nama);

        // Akses detail verifikasi
        $resDetail = $this->get("/dasbor/super-admin/verifikasi-akun/{$mahasiswa->id}");
        $resDetail->assertStatus(200);
        $resDetail->assertSee($mahasiswa->nama);
        $resDetail->assertSee('2410550077');

        // Setujui pendaftaran
        $resSetujui = $this->post("/dasbor/super-admin/verifikasi-akun/{$mahasiswa->id}/setujui");
        $resSetujui->assertRedirect('/dasbor/super-admin/verifikasi-akun');

        $mahasiswa->refresh();
        $this->assertSame(StatusAkun::Aktif->value, $mahasiswa->status_akun);
        $this->assertSame($this->superAdmin->id, $mahasiswa->diverifikasi_oleh);
        $this->assertNotNull($mahasiswa->diverifikasi_pada);

        // Relasi PA otomatis dibuat dengan status menunggu_konfirmasi
        $relasi = RelasiAkademik::where('mahasiswa_id', $mahasiswa->id)->first();
        $this->assertNotNull($relasi);
        $this->assertSame($dosenPa->id, $relasi->dosen_id);
        $this->assertSame(JenisRelasi::Pa->value, $relasi->jenis->value);
        $this->assertSame(StatusRelasi::MenungguKonfirmasi->value, $relasi->status->value);

        // Notifikasi RelasiDiminta terkirim ke dosen PA
        Notification::assertSentTo($dosenPa, RelasiDiminta::class);

        // Audit Log dicatat
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'verifikasi_akun_disetujui',
            'user_id' => $this->superAdmin->id,
            'objek_id' => (string) $mahasiswa->id,
        ]);
    }

    /**
     * 8. Aturan Khusus: Hanya Boleh Ada Satu Dekan Aktif.
     */
    public function test_aturan_hanya_satu_dekan_aktif_di_fakultas(): void
    {
        // Dekan 1 sudah aktif
        $dekan1 = User::factory()->dekan()->create(['status_akun' => StatusAkun::Aktif->value]);
        ProfilPejabat::create([
            'user_id' => $dekan1->id,
            'nip_nidn' => '197001011995011001',
            'jabatan_struktural' => 'Dekan',
            'no_wa' => '081234567890',
        ]);

        // Dekan 2 mendaftar dan menunggu verifikasi
        $dekan2 = User::factory()->dekan()->create(['status_akun' => StatusAkun::Menunggu->value]);
        ProfilPejabat::create([
            'user_id' => $dekan2->id,
            'nip_nidn' => '197501012000011002',
            'jabatan_struktural' => 'Dekan',
            'no_wa' => '081234567891',
        ]);

        $this->actingAs($this->superAdmin);

        // Super Admin mencoba menyetujui Dekan 2 saat Dekan 1 masih aktif
        $response = $this->from("/dasbor/super-admin/verifikasi-akun/{$dekan2->id}")
            ->post("/dasbor/super-admin/verifikasi-akun/{$dekan2->id}/setujui");

        $response->assertRedirect("/dasbor/super-admin/verifikasi-akun/{$dekan2->id}");
        $response->assertSessionHasErrors('error');

        $dekan2->refresh();
        $this->assertSame(StatusAkun::Menunggu->value, $dekan2->status_akun);
    }

    /**
     * 9. Penolakan Akun oleh Super Admin Wajib Mencatat Alasan Penolakan.
     */
    public function test_super_admin_menolak_akun_wajib_mencatat_alasan(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create([
            'status_akun' => StatusAkun::Menunggu->value,
        ]);

        $this->actingAs($this->superAdmin);

        // Penolakan tanpa alasan -> Gagal validasi
        $resKosong = $this->from("/dasbor/super-admin/verifikasi-akun/{$mahasiswa->id}")
            ->post("/dasbor/super-admin/verifikasi-akun/{$mahasiswa->id}/tolak", [
                'alasan_penolakan' => '',
            ]);
        $resKosong->assertSessionHasErrors('alasan_penolakan');

        // Penolakan dengan alasan valid
        $resSukses = $this->post("/dasbor/super-admin/verifikasi-akun/{$mahasiswa->id}/tolak", [
            'alasan_penolakan' => 'KTM tidak terbaca dan NIM salah input.',
        ]);

        $resSukses->assertRedirect('/dasbor/super-admin/verifikasi-akun');

        $mahasiswa->refresh();
        $this->assertSame(StatusAkun::Ditolak->value, $mahasiswa->status_akun);
        $this->assertSame('KTM tidak terbaca dan NIM salah input.', $mahasiswa->alasan_penolakan);
        $this->assertSame($this->superAdmin->id, $mahasiswa->diverifikasi_oleh);

        // Audit log dicatat
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'verifikasi_akun_ditolak',
            'user_id' => $this->superAdmin->id,
            'objek_id' => (string) $mahasiswa->id,
        ]);
    }

    /**
     * 10. Akses Berkas Privat Dilindungi BerkasPolicy: Pemilik & Super Admin Boleh, Pengguna Lain 403.
     */
    public function test_akses_berkas_privat_dilindungi_berkas_policy(): void
    {
        Storage::fake('local');

        $pemilik = User::factory()->mahasiswa()->create(['status_akun' => StatusAkun::Aktif->value]);
        $orangLain = User::factory()->mahasiswa()->create(['status_akun' => StatusAkun::Aktif->value]);

        $path = 'berkas/identitas/test.pdf';
        Storage::disk('local')->put($path, 'Isi Dokumen Uji Rahasia');

        $berkas = Berkas::create([
            'jenis' => JenisBerkas::Ktm,
            'versi' => 1,
            'aktif' => true,
            'path_privat' => $path,
            'nama_asli' => 'ktm_asli.pdf',
            'mime' => 'application/pdf',
            'ukuran' => 1024,
            'hash_sha256' => hash('sha256', 'Isi Dokumen Uji Rahasia'),
            'sensitif' => true,
            'diunggah_oleh' => $pemilik->id,
        ]);

        // Pemilik boleh melihat
        $resPemilik = $this->actingAs($pemilik)->get("/berkas/{$berkas->id}/lihat");
        $resPemilik->assertStatus(200);

        // Super Admin boleh melihat
        $resSuperAdmin = $this->actingAs($this->superAdmin)->get("/berkas/{$berkas->id}/lihat");
        $resSuperAdmin->assertStatus(200);

        // Mahasiswa lain DITOLAK (403 Forbidden)
        $resOrangLain = $this->actingAs($orangLain)->get("/berkas/{$berkas->id}/lihat");
        $resOrangLain->assertStatus(403);
    }

    /**
     * 11. Halaman Profil: Tampilkan Data, Perbarui Data Diri, dan Perbarui Kata Sandi.
     */
    public function test_profil_pengguna_dan_perbarui_kata_sandi(): void
    {
        $user = User::factory()->mahasiswa()->create([
            'nama' => 'Nama Awal',
            'password' => Hash::make('SandiLama#123'),
            'status_akun' => StatusAkun::Aktif->value,
        ]);
        ProfilMahasiswa::create([
            'user_id' => $user->id,
            'nim' => '2410550088',
            'prodi_id' => $this->prodiInformatika->id,
            'angkatan' => '2024',
            'tempat_lahir' => 'Sumbawa',
            'tanggal_lahir' => '2005-01-01',
            'alamat' => 'Alamat Awal',
            'no_wa' => '081234567890',
        ]);

        $this->actingAs($user);

        // Lihat profil
        $resProfil = $this->get('/profil');
        $resProfil->assertStatus(200);
        $resProfil->assertSee('Nama Awal');
        $resProfil->assertSee('2410550088');

        // Perbarui kontak langsung (nama dan NIM tidak dapat diubah lewat jalur ini; wajib permohonan)
        $resUpdate = $this->put('/profil', [
            'nama' => 'Nama Baru',
            'nim' => '9999999999',
            'no_wa' => '081987654321',
            'alamat' => 'Alamat Baru Lengkap',
        ]);
        $resUpdate->assertRedirect();

        $user->refresh();
        $this->assertSame('Nama Awal', $user->nama); // Nama tetap
        $this->assertSame('Alamat Baru Lengkap', $user->profilMahasiswa->alamat);
        $this->assertSame('081987654321', $user->profilMahasiswa->no_wa);
        $this->assertSame('2410550088', $user->profilMahasiswa->nim); // NIM tetap

        // Perbarui kata sandi dengan verifikasi sandi lama
        $resSandiSalah = $this->from('/profil')->put('/profil/password', [
            'sandi_lama' => 'SandiSalah#123',
            'sandi_baru' => 'SandiBaru#2026',
            'sandi_baru_confirmation' => 'SandiBaru#2026',
        ]);
        $resSandiSalah->assertSessionHasErrors('sandi_lama');

        $resSandiSukses = $this->put('/profil/password', [
            'sandi_lama' => 'SandiLama#123',
            'sandi_baru' => 'SandiBaru#2026',
            'sandi_baru_confirmation' => 'SandiBaru#2026',
        ]);
        $resSandiSukses->assertRedirect();

        $user->refresh();
        $this->assertTrue(Hash::check('SandiBaru#2026', $user->password));
    }
}
