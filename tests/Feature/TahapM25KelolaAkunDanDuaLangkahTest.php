<?php

namespace Tests\Feature;

use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusRelasi;
use App\Models\Peran;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\RelasiAkademik;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TahapM25KelolaAkunDanDuaLangkahTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
    }

    /**
     * Helper untuk membuat akun pengguna terautentikasi dengan peran dan profil.
     */
    protected function buatAkunPengguna(string $peranKode, string $status = 'aktif', array $dataUser = []): User
    {
        $userData = array_merge([
            'nama' => 'Pengguna '.ucfirst($peranKode),
            'email' => $peranKode.'_'.uniqid().'@uts.ac.id',
            'password' => Hash::make('PasswordRahasia123!'),
            'status_akun' => $status,
            'berlaku_hingga' => $peranKode === 'super_admin' ? null : now()->addYears(4),
        ], $dataUser);

        $user = User::create($userData);

        $peran = Peran::where('kode', $peranKode)->first();
        if ($peran) {
            $user->perans()->attach($peran->id);
        }

        $prodi = Prodi::first();

        if ($peranKode === PeranKode::Mahasiswa->value) {
            ProfilMahasiswa::create([
                'user_id' => $user->id,
                'nim' => (string) fake()->unique()->numerify('##########'),
                'prodi_id' => $prodi->id,
                'angkatan' => 2024,
                'no_wa' => '081234567890',
                'tempat_lahir' => 'Sumbawa',
                'tanggal_lahir' => '2003-05-10',
                'alamat' => 'Sumbawa Besar',
            ]);
        } elseif ($peranKode === PeranKode::Dosen->value) {
            ProfilDosen::create([
                'user_id' => $user->id,
                'nidn' => (string) fake()->unique()->numerify('##########'),
                'prodi_id' => $prodi->id,
                'gelar' => 'M.Kom.',
                'no_wa' => '081298765432',
            ]);
        }

        return $user;
    }

    /**
     * Helper untuk mengaktifkan 2FA pada user.
     */
    protected function aktifkanDuaLangkah(User $user, ?string $plainSecret = 'KUNCI_TEST_2FA'): array
    {
        $recoveryCodes = [
            'code-1111-2222',
            'code-3333-4444',
            'code-5555-6666',
        ];

        $user->forceFill([
            'two_factor_secret' => encrypt($plainSecret),
            'two_factor_recovery_codes' => encrypt(json_encode($recoveryCodes)),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $recoveryCodes;
    }

    /**
     * Uji 1: Nonaktifkan akun memutuskan sesi pengguna.
     */
    public function test_nonaktifkan_akun_memutuskan_sesi_pengguna(): void
    {
        $superAdmin = $this->buatAkunPengguna('super_admin');
        $mahasiswa = $this->buatAkunPengguna('mahasiswa', 'aktif');

        // Simulasikan sesi pengguna di tabel sessions jika ada
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->insert([
                'id' => 'sesi_mahasiswa_123',
                'user_id' => $mahasiswa->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'PHPUnit Test',
                'payload' => 'payload_dummy',
                'last_activity' => time(),
            ]);
        }

        $rememberTokenAwal = $mahasiswa->remember_token;

        $response = $this->actingAs($superAdmin)->post(route('dasbor.super-admin.kelola-akun.nonaktifkan', $mahasiswa->id), [
            'alasan' => 'Akun dinonaktifkan sementara karena cuti studi mahasiswa.',
        ]);

        $response->assertRedirect();
        $mahasiswa->refresh();

        $this->assertEquals(StatusAkun::Nonaktif->value, $mahasiswa->status_akun);
        $this->assertNotEquals($rememberTokenAwal, $mahasiswa->remember_token);

        if (Schema::hasTable('sessions')) {
            $this->assertDatabaseMissing('sessions', [
                'user_id' => $mahasiswa->id,
            ]);
        }

        // Akun nonaktif tidak boleh lolos middleware akun.aktif (dialihkan ke login)
        $aksesDasbor = $this->actingAs($mahasiswa)->get(route('dasbor'));
        $aksesDasbor->assertRedirect(route('login'));
    }

    /**
     * Uji 2: Super Admin tidak dapat menonaktifkan atau menghapus akun sendiri atau Super Admin terakhir.
     */
    public function test_super_admin_tidak_dapat_menonaktifkan_atau_menghapus_akun_sendiri_atau_super_admin_terakhir(): void
    {
        $superAdmin = $this->buatAkunPengguna('super_admin');

        // 1. Coba nonaktifkan akun sendiri
        $responseNonaktif = $this->actingAs($superAdmin)->post(route('dasbor.super-admin.kelola-akun.nonaktifkan', $superAdmin->id), [
            'alasan' => 'Mencoba menonaktifkan diri sendiri.',
        ]);
        $responseNonaktif->assertSessionHasErrors('alasan');
        $this->assertEquals(StatusAkun::Aktif->value, $superAdmin->fresh()->status_akun);

        // 2. Coba hapus akun sendiri
        $responseHapus = $this->actingAs($superAdmin)->delete(route('dasbor.super-admin.kelola-akun.hapus', $superAdmin->id), [
            'password_super_admin' => 'PasswordRahasia123!',
            'alasan' => 'Mencoba menghapus diri sendiri.',
            'konfirmasi' => 'KONFIRMASI',
        ]);
        $responseHapus->assertSessionHasErrors('konfirmasi');
        $this->assertDatabaseHas('users', ['id' => $superAdmin->id]);

        // 3. Coba hapus Super Admin terakhir lewat Super Admin kedua (buat super admin kedua lalu hapus super admin pertama saat tersisa 1)
        $superAdmin2 = $this->buatAkunPengguna('super_admin');
        // Saat ini ada 2 Super Admin aktif. Jika superAdmin2 dihapus/dinonaktifkan:
        $superAdmin2->update(['status_akun' => StatusAkun::Nonaktif->value]);

        // Sekarang hanya tersisa 1 Super Admin aktif (superAdmin)
        // Jika akun lain atau permohonan mencoba menonaktifkan superAdmin:
        $responseNonaktifTerakhir = $this->actingAs($superAdmin)->post(route('dasbor.super-admin.kelola-akun.nonaktifkan', $superAdmin->id), [
            'alasan' => 'Mencoba menonaktifkan super admin terakhir.',
        ]);
        $responseNonaktifTerakhir->assertSessionHasErrors('alasan');
    }

    /**
     * Uji 3: Hapus permanen tanpa kata sandi atau tanpa teks "KONFIRMASI" gagal.
     */
    public function test_hapus_permanen_tanpa_kata_sandi_atau_tanpa_teks_konfirmasi_gagal(): void
    {
        $superAdmin = $this->buatAkunPengguna('super_admin');
        $targetUser = $this->buatAkunPengguna('mahasiswa');

        // 1. Tanpa kata sandi Super Admin
        $resp1 = $this->actingAs($superAdmin)->delete(route('dasbor.super-admin.kelola-akun.hapus', $targetUser->id), [
            'password_super_admin' => '',
            'alasan' => 'Alasan penghapusan akun mahasiswa.',
            'konfirmasi' => 'KONFIRMASI',
        ]);
        $resp1->assertSessionHasErrors('password_super_admin');
        $this->assertDatabaseHas('users', ['id' => $targetUser->id]);

        // 2. Kata sandi Super Admin salah
        $resp2 = $this->actingAs($superAdmin)->delete(route('dasbor.super-admin.kelola-akun.hapus', $targetUser->id), [
            'password_super_admin' => 'KataSandiSalah!',
            'alasan' => 'Alasan penghapusan akun mahasiswa.',
            'konfirmasi' => 'KONFIRMASI',
        ]);
        $resp2->assertSessionHasErrors('password_super_admin');
        $this->assertDatabaseHas('users', ['id' => $targetUser->id]);

        // 3. Teks konfirmasi salah (huruf kecil atau tidak cocok)
        $resp3 = $this->actingAs($superAdmin)->delete(route('dasbor.super-admin.kelola-akun.hapus', $targetUser->id), [
            'password_super_admin' => 'PasswordRahasia123!',
            'alasan' => 'Alasan penghapusan akun mahasiswa.',
            'konfirmasi' => 'konfirmasi',
        ]);
        $resp3->assertSessionHasErrors('konfirmasi');
        $this->assertDatabaseHas('users', ['id' => $targetUser->id]);

        // 4. Alasan kurang dari 5 karakter
        $resp4 = $this->actingAs($superAdmin)->delete(route('dasbor.super-admin.kelola-akun.hapus', $targetUser->id), [
            'password_super_admin' => 'PasswordRahasia123!',
            'alasan' => 'Tes',
            'konfirmasi' => 'KONFIRMASI',
        ]);
        $resp4->assertSessionHasErrors('alasan');
        $this->assertDatabaseHas('users', ['id' => $targetUser->id]);
    }

    /**
     * Uji 4: Hapus akun TANPA riwayat benar-benar menghapus data.
     */
    public function test_hapus_akun_tanpa_riwayat_benar_benar_menghapus_data(): void
    {
        $superAdmin = $this->buatAkunPengguna('super_admin');
        $targetUser = $this->buatAkunPengguna('mahasiswa');
        $targetId = $targetUser->id;
        $targetNim = $targetUser->profilMahasiswa->nim;

        $response = $this->actingAs($superAdmin)->delete(route('dasbor.super-admin.kelola-akun.hapus', $targetId), [
            'password_super_admin' => 'PasswordRahasia123!',
            'alasan' => 'Pendaftaran akun ganda yang salah input oleh mahasiswa.',
            'konfirmasi' => 'KONFIRMASI',
        ]);

        $response->assertRedirect(route('dasbor.super-admin.kelola-akun'));
        $response->assertSessionHas('status', 'Akun berhasil dihapus total secara permanen dari sistem.');

        // Pastikan baris pengguna dan profil mahasiswa benar-benar lenyap dari database
        $this->assertDatabaseMissing('users', ['id' => $targetId]);
        $this->assertDatabaseMissing('profil_mahasiswa', ['nim' => $targetNim]);

        // Pastikan audit log tercatat sebelum penghapusan dengan jalur hapus_total
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'hapus_akun',
            'objek_tipe' => 'User',
            'objek_id' => (string) $targetId,
        ]);
    }

    /**
     * Uji 5: Hapus akun DENGAN riwayat mengubahnya menjadi anonim dan mempertahankan relasi.
     */
    public function test_hapus_akun_dengan_riwayat_mengubahnya_menjadi_anonim_dan_mempertahankan_relasi(): void
    {
        $superAdmin = $this->buatAkunPengguna('super_admin');
        $dosen = $this->buatAkunPengguna('dosen');
        $mahasiswa = $this->buatAkunPengguna('mahasiswa');

        // Buat relasi akademik terkonfirmasi
        $relasi = RelasiAkademik::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosen->id,
            'jenis' => JenisRelasi::Pa->value,
            'status' => StatusRelasi::Dikonfirmasi->value,
            'mulai' => now()->toDateString(),
        ]);

        $targetId = $mahasiswa->id;
        $emailAwal = $mahasiswa->email;

        $response = $this->actingAs($superAdmin)->delete(route('dasbor.super-admin.kelola-akun.hapus', $targetId), [
            'password_super_admin' => 'PasswordRahasia123!',
            'alasan' => 'Mahasiswa mengundurkan diri dan meminta penutupan akun resmi.',
            'konfirmasi' => 'KONFIRMASI',
        ]);

        $response->assertRedirect(route('dasbor.super-admin.kelola-akun'));
        $mahasiswa->refresh();

        // Data akun dianonimkan (tidak dihapus total)
        $this->assertEquals('Pengguna Dihapus', $mahasiswa->nama);
        $this->assertStringEndsWith('@anonymized.invalid', $mahasiswa->email);
        $this->assertNotEquals($emailAwal, $mahasiswa->email);
        $this->assertEquals(StatusAkun::Nonaktif->value, $mahasiswa->status_akun);
        $this->assertNotNull($mahasiswa->dianonimkan_pada);

        // Profil identitas terhapus
        $this->assertNull($mahasiswa->profilMahasiswa);

        // Baris relasi akademik dipertahankan untuk integritas audit kampus
        $this->assertDatabaseHas('relasi_akademik', [
            'id' => $relasi->id,
            'mahasiswa_id' => $targetId,
            'status' => StatusRelasi::Dikonfirmasi->value,
        ]);

        // Audit log tercatat dengan jalur anonimkan
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'hapus_akun',
            'objek_tipe' => 'User',
            'objek_id' => (string) $targetId,
        ]);
    }

    /**
     * Uji 6: Perintah Artisan menonaktifkan akun yang kedaluwarsa.
     */
    public function test_perintah_artisan_menonaktifkan_akun_yang_kedaluwarsa(): void
    {
        $superAdmin = $this->buatAkunPengguna('super_admin');

        // Akun aktif yang telah lewat masa berlaku
        $userKedaluwarsa = $this->buatAkunPengguna('mahasiswa', 'aktif', [
            'berlaku_hingga' => now()->subDay(),
        ]);

        // Akun aktif yang masih berlaku
        $userMasihBerlaku = $this->buatAkunPengguna('dosen', 'aktif', [
            'berlaku_hingga' => now()->addYear(),
        ]);

        // Jalankan perintah artisan
        $this->artisan('frs:nonaktifkan-akun-kedaluwarsa')
            ->expectsOutputToContain('Total 1 akun kedaluwarsa berhasil dinonaktifkan.')
            ->assertExitCode(0);

        // Periksa status akun
        $this->assertEquals(StatusAkun::Nonaktif->value, $userKedaluwarsa->fresh()->status_akun);
        $this->assertEquals(StatusAkun::Aktif->value, $userMasihBerlaku->fresh()->status_akun);

        // Pastikan Super Admin tidak terpengaruh
        $this->assertEquals(StatusAkun::Aktif->value, $superAdmin->fresh()->status_akun);

        // Audit log tercatat
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'akun_kedaluwarsa',
            'objek_id' => (string) $userKedaluwarsa->id,
        ]);
    }

    /**
     * Uji 7: Login meminta tantangan dua langkah untuk akun dengan dua langkah aktif.
     */
    public function test_login_meminta_tantangan_dua_langkah_untuk_akun_dengan_dua_langkah_aktif(): void
    {
        $user = $this->buatAkunPengguna('dosen');
        $this->aktifkanDuaLangkah($user);

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'PasswordRahasia123!',
        ]);

        // Belum membuat sesi penuh (guest), dialihkan ke tantangan 2FA
        $this->assertGuest();
        $response->assertRedirect(route('two-factor.login'));
        $this->assertEquals($user->id, session('login.id'));

        // Akses halaman tantangan
        $responseTantangan = $this->get(route('two-factor.login'));
        $responseTantangan->assertOk();
        $responseTantangan->assertSee('Verifikasi Dua Langkah');
    }

    /**
     * Uji 8: Kode pemulihan dapat dipakai sekali untuk login.
     */
    public function test_kode_pemulihan_dapat_dipakai_sekali_untuk_login(): void
    {
        $user = $this->buatAkunPengguna('dosen');
        $recoveryCodes = $this->aktifkanDuaLangkah($user);
        $kodePakai = $recoveryCodes[0];

        // 1. Simulasikan tahap pertama login yang lolos kredensial
        $this->withSession([
            'login.id' => $user->id,
            'login.remember' => false,
        ]);

        // 2. Kirim recovery code ke rute tantangan
        $response = $this->post(route('two-factor.login.store'), [
            'recovery_code' => $kodePakai,
        ]);

        $response->assertRedirect(route('dasbor'));
        $this->assertAuthenticatedAs($user);

        // 3. Pastikan kode pemulihan tersebut sudah digantikan / tidak ada lagi di daftar
        $sisaCodes = $user->fresh()->recoveryCodes();
        $this->assertNotContains($kodePakai, $sisaCodes);

        // 4. Coba gunakan kembali kode yang sama -> harus gagal
        auth()->logout();
        $this->withSession([
            'login.id' => $user->id,
            'login.remember' => false,
        ]);

        $responseUlang = $this->post(route('two-factor.login.store'), [
            'recovery_code' => $kodePakai,
        ]);

        $responseUlang->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    /**
     * Uji 9: Super Admin dapat mereset dua langkah akun lain dengan kata sandi Super Admin.
     */
    public function test_super_admin_dapat_mereset_dua_langkah_akun_lain_dengan_kata_sandi_super_admin(): void
    {
        $superAdmin = $this->buatAkunPengguna('super_admin');
        $targetUser = $this->buatAkunPengguna('dosen');
        $this->aktifkanDuaLangkah($targetUser);

        $this->assertTrue($targetUser->fresh()->hasEnabledTwoFactorAuthentication());

        // 1. Gagal jika kata sandi Super Admin salah
        $respGagal = $this->actingAs($superAdmin)->post(route('dasbor.super-admin.kelola-akun.reset-2fa', $targetUser->id), [
            'password_super_admin' => 'SalahPassword!',
            'alasan' => 'Dosen kehilangan ponsel Android tempat autentikator tersimpan.',
        ]);
        $respGagal->assertSessionHasErrors('password_super_admin');
        $this->assertTrue($targetUser->fresh()->hasEnabledTwoFactorAuthentication());

        // 2. Berhasil jika kata sandi Super Admin benar
        $respSukses = $this->actingAs($superAdmin)->post(route('dasbor.super-admin.kelola-akun.reset-2fa', $targetUser->id), [
            'password_super_admin' => 'PasswordRahasia123!',
            'alasan' => 'Dosen kehilangan ponsel Android tempat autentikator tersimpan.',
        ]);

        $respSukses->assertRedirect();
        $targetUser->refresh();

        $this->assertFalse($targetUser->hasEnabledTwoFactorAuthentication());
        $this->assertNull($targetUser->two_factor_secret);
        $this->assertNull($targetUser->two_factor_confirmed_at);
        $this->assertNull($targetUser->two_factor_recovery_codes);

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'reset_dua_langkah',
            'objek_id' => (string) $targetUser->id,
        ]);
    }

    /**
     * Uji 10: Pengaktifan kembali dan perpanjangan masa berlaku (+4 tahun).
     */
    public function test_perpanjang_masa_berlaku_dan_aktifkan_kembali(): void
    {
        $superAdmin = $this->buatAkunPengguna('super_admin');
        $user = $this->buatAkunPengguna('mahasiswa', 'nonaktif', [
            'berlaku_hingga' => now()->subDay(),
        ]);

        // Aktifkan kembali
        $respAktifkan = $this->actingAs($superAdmin)->post(route('dasbor.super-admin.kelola-akun.aktifkan', $user->id), [
            'alasan' => 'Mahasiswa telah menyelesaikan masa cuti akademik.',
        ]);
        $respAktifkan->assertRedirect();

        $user->refresh();
        $this->assertEquals(StatusAkun::Aktif->value, $user->status_akun);
        $this->assertNotNull($user->berlaku_hingga);
        $this->assertTrue($user->berlaku_hingga->isFuture());

        // Perpanjang masa berlaku
        $respPerpanjang = $this->actingAs($superAdmin)->post(route('dasbor.super-admin.kelola-akun.perpanjang', $user->id), [
            'alasan' => 'Perpanjangan masa studi tugas akhir.',
        ]);
        $respPerpanjang->assertRedirect();

        $user->refresh();
        $this->assertEquals(now()->addYears(4)->toDateString(), $user->berlaku_hingga->toDateString());
    }

    /**
     * Uji 11: Opsi FRS_2FA_WAJIB membatasi akses peran pimpinan yang belum 2FA.
     */
    public function test_opsi_2fa_wajib_membatasi_peran_pimpinan_yang_belum_mengaktifkan_2fa(): void
    {
        config(['frs.dua_faktor_wajib' => true]);

        $dekan = $this->buatAkunPengguna('dekan');
        // Dekan belum mengaktifkan 2FA

        // Akses dasbor dekan harus dialihkan ke profil
        $responseDasbor = $this->actingAs($dekan)->get(route('dasbor.dekan'));
        $responseDasbor->assertRedirect(route('profil'));
        $responseDasbor->assertSessionHas('warning');

        // Akses profil diperbolehkan
        $responseProfil = $this->actingAs($dekan)->get(route('profil'));
        $responseProfil->assertOk();

        // Aktifkan 2FA untuk Dekan
        $this->aktifkanDuaLangkah($dekan);

        // Setelah 2FA aktif, Dekan dapat mengakses dasbor
        $responseDasborLolos = $this->actingAs($dekan)->get(route('dasbor.dekan'));
        $responseDasborLolos->assertOk();
    }

    /**
     * Uji 12: Halaman kelola akun dan detail hanya dapat diakses oleh Super Admin (403 untuk peran lain).
     */
    public function test_halaman_kelola_akun_dapat_diakses_oleh_super_admin_dan_403_untuk_peran_lain(): void
    {
        $superAdmin = $this->buatAkunPengguna('super_admin');
        $dosen = $this->buatAkunPengguna('dosen');
        $mahasiswa = $this->buatAkunPengguna('mahasiswa');

        // Super Admin dapat mengakses index dan detail
        $resIndex = $this->actingAs($superAdmin)->get(route('dasbor.super-admin.kelola-akun'));
        $resIndex->assertOk();
        $resIndex->assertSee('Kelola Akun Civitas Akademika');

        $resDetail = $this->actingAs($superAdmin)->get(route('dasbor.super-admin.kelola-akun.detail', $mahasiswa->id));
        $resDetail->assertOk();
        $resDetail->assertSee($mahasiswa->nama);

        // Dosen mendapat 403 saat mencoba mengakses kelola akun
        $resDosenIndex = $this->actingAs($dosen)->get(route('dasbor.super-admin.kelola-akun'));
        $resDosenIndex->assertForbidden();

        $resDosenDetail = $this->actingAs($dosen)->get(route('dasbor.super-admin.kelola-akun.detail', $mahasiswa->id));
        $resDosenDetail->assertForbidden();
    }

    /**
     * Uji 13: Alur pengaktifan dan penonaktifan dua langkah pada profil pengguna.
     */
    public function test_alur_pengaktifan_dan_penonaktifan_dua_langkah_pada_profil_pengguna(): void
    {
        $dosen = $this->buatAkunPengguna('dosen');

        // 1. Aktifkan (generate secret)
        $respAktifkan = $this->actingAs($dosen)->post(route('profil.two-factor.enable'));
        $respAktifkan->assertRedirect();
        $dosen->refresh();
        $this->assertNotNull($dosen->two_factor_secret);
        $this->assertNull($dosen->two_factor_confirmed_at);

        // 2. Buat ulang recovery codes
        $respRegen = $this->actingAs($dosen)->post(route('profil.two-factor.recovery-codes'));
        $respRegen->assertRedirect();

        // 3. Matikan tanpa kata sandi / kata sandi salah -> gagal
        $respMatikanSalah = $this->actingAs($dosen)->post(route('profil.two-factor.disable'), [
            'password' => 'PasswordSalah123!',
        ]);
        $respMatikanSalah->assertSessionHasErrors('password');

        // 4. Matikan dengan kata sandi benar
        $respMatikan = $this->actingAs($dosen)->post(route('profil.two-factor.disable'), [
            'password' => 'PasswordRahasia123!',
        ]);
        $respMatikan->assertRedirect();
        $dosen->refresh();
        $this->assertNull($dosen->two_factor_secret);
        $this->assertNull($dosen->two_factor_confirmed_at);
        $this->assertNull($dosen->two_factor_recovery_codes);
    }

    /**
     * Uji 14: Widget kedaluwarsa 60 hari tampil di dasbor Super Admin.
     */
    public function test_widget_kedaluwarsa_60_hari_tampil_di_dasbor_super_admin(): void
    {
        $superAdmin = $this->buatAkunPengguna('super_admin');

        // Buat akun yang akan kedaluwarsa dalam 30 hari
        $userMendekati = $this->buatAkunPengguna('dosen', 'aktif', [
            'berlaku_hingga' => now()->addDays(30),
        ]);

        $resp = $this->actingAs($superAdmin)->get(route('dasbor.super-admin'));
        $resp->assertOk();
        $resp->assertSee('Peringatan Masa Berlaku: Akun Akan Kedaluwarsa (≤ 60 Hari)');
        $resp->assertSee($userMendekati->nama);
    }
}
