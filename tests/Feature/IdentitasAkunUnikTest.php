<?php

namespace Tests\Feature;

use App\Enums\JenisRelasi;
use App\Enums\KolomIdentitas;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusRelasi;
use App\Models\Peran;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Services\AkunService;
use App\Support\DaftarDosenPilihan;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Once;
use Tests\TestCase;

class IdentitasAkunUnikTest extends TestCase
{
    use RefreshDatabase;

    private Prodi $prodi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);

        $this->prodi = Prodi::where('kode', 'IF')->firstOrFail();
        RateLimiter::clear('register|127.0.0.1');
    }

    private function buatMahasiswa(array $profil = [], string $status = StatusAkun::Aktif->value): User
    {
        $user = User::factory()->mahasiswa()->create([
            'status_akun' => $status,
        ]);

        ProfilMahasiswa::create(array_merge([
            'user_id' => $user->id,
            'nim' => '2410550123',
            'prodi_id' => $this->prodi->id,
            'angkatan' => '2024',
            'tempat_lahir' => 'Sumbawa Besar',
            'tanggal_lahir' => '2005-05-15',
            'alamat' => 'Jl. Raya Olat Maras, Sumbawa Besar',
            'no_wa' => '081234567890',
        ], $profil));

        return $user->fresh();
    }

    private function buatDosen(array $profil = [], string $status = StatusAkun::Aktif->value): User
    {
        $user = User::factory()->dosen()->create([
            'email' => 'dosen.'.uniqid().'@uts.ac.id',
            'status_akun' => $status,
        ]);

        ProfilDosen::create(array_merge([
            'user_id' => $user->id,
            'nidn' => '0815088801',
            'prodi_id' => $this->prodi->id,
            'gelar' => 'M.Kom.',
            'no_wa' => '081298765432',
        ], $profil));

        return $user->fresh();
    }

    private function buatPejabat(array $profil = [], string $status = StatusAkun::Aktif->value): User
    {
        $user = User::factory()->create([
            'status_akun' => $status,
        ]);
        $user->perans()->attach(Peran::where('kode', PeranKode::AdminFakultas->value)->firstOrFail()->id);

        ProfilPejabat::create(array_merge([
            'user_id' => $user->id,
            'nip_nidn' => '198501012010011001',
            'jabatan_struktural' => 'Admin Fakultas',
            'no_wa' => '081333444555',
        ], $profil));

        return $user->fresh();
    }

    private function buatSuperAdmin(): User
    {
        return User::factory()->superAdmin()->create([
            'password' => Hash::make('PasswordRahasia123!'),
        ])->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function muatanMahasiswa(array $ganti = []): array
    {
        RateLimiter::clear('register|127.0.0.1');

        return array_merge([
            'peran' => 'mahasiswa',
            'nama' => 'Calon Mahasiswa',
            'email' => 'mahasiswa.baru@gmail.com',
            'password' => 'SandiKuat8',
            'password_confirmation' => 'SandiKuat8',
            'nim' => '2510550456',
            'prodi_id' => $this->prodi->id,
            'tempat_lahir' => 'Sumbawa Besar',
            'tanggal_lahir' => '15/05/2005',
            'alamat' => 'Jl. Raya Olat Maras, Sumbawa Besar',
            'no_wa' => '081234567890',
        ], $ganti);
    }

    /**
     * @return array<string, mixed>
     */
    private function muatanDosen(array $ganti = []): array
    {
        RateLimiter::clear('register|127.0.0.1');

        return array_merge([
            'peran' => 'dosen',
            'nama' => 'Calon Dosen',
            'email' => 'dosen.baru@uts.ac.id',
            'password' => 'SandiKuat8',
            'password_confirmation' => 'SandiKuat8',
            'nidn' => '0899887766',
            'prodi_id' => $this->prodi->id,
            'gelar' => 'M.Kom.',
            'no_wa' => '082111222333',
        ], $ganti);
    }

    private function bersihkanSesi(): void
    {
        $this->post('/logout');
        $this->assertGuest();
    }

    public function test_registrasi_dosen_ditolak_jika_nidn_sama_dengan_nim_mahasiswa(): void
    {
        Notification::fake();
        $this->buatMahasiswa(['nim' => '2410550123']);

        $respon = $this->from('/register')->post('/register', $this->muatanDosen([
            'nidn' => '2410550123',
        ]));

        $respon->assertSessionHasErrors([
            'nidn' => 'Nomor induk ini sudah terdaftar pada akun lain.',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'dosen.baru@uts.ac.id']);
    }

    public function test_registrasi_mahasiswa_ditolak_jika_nim_sama_dengan_nip_pejabat(): void
    {
        Notification::fake();
        $this->buatPejabat(['nip_nidn' => '2410550999']);

        $respon = $this->from('/register')->post('/register', $this->muatanMahasiswa([
            'nim' => '2410550999',
            'no_wa' => '081234567891',
        ]));

        $respon->assertSessionHasErrors([
            'nim' => 'Nomor induk ini sudah terdaftar pada akun lain.',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'mahasiswa.baru@gmail.com']);
    }

    public function test_registrasi_menolak_nomor_wa_yang_sudah_dipakai_lintas_peran(): void
    {
        Notification::fake();
        $this->buatDosen(['no_wa' => '081298765432']);

        $respon = $this->from('/register')->post('/register', $this->muatanMahasiswa([
            'nim' => '2510550456',
            'no_wa' => '081298765432',
        ]));

        $respon->assertSessionHasErrors([
            'no_wa' => 'Nomor WhatsApp sudah digunakan akun lain.',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'mahasiswa.baru@gmail.com']);
    }

    public function test_ubah_identitas_menolak_nomor_wa_milik_akun_lain(): void
    {
        $pemilik = $this->buatDosen(['no_wa' => '081298765432']);
        $pengubah = $this->buatMahasiswa(['no_wa' => '081234567890']);

        $validator = Validator::make(
            ['perubahan' => $pemilik->profilDosen->no_wa],
            ['perubahan' => KolomIdentitas::NoWa->aturan($pengubah)]
        );

        $this->assertTrue($validator->fails());
        $this->assertSame('Nomor WhatsApp sudah digunakan akun lain.', $validator->errors()->first('perubahan'));
        $this->assertTrue($pengubah->fresh()->profilMahasiswa->no_wa !== null);
    }

    public function test_kredensial_akun_nonaktif_tetap_tidak_bisa_didaftarkan_ulang(): void
    {
        Notification::fake();
        $this->buatMahasiswa([
            'nim' => '2410550123',
            'no_wa' => '081234567890',
        ], StatusAkun::Nonaktif->value);

        $resNim = $this->from('/register')->post('/register', $this->muatanMahasiswa([
            'nim' => '2410550123',
            'no_wa' => '081234567891',
        ]));
        $resNim->assertSessionHasErrors(['nim']);

        $resWa = $this->from('/register')->post('/register', $this->muatanMahasiswa([
            'nim' => '2510550456',
            'no_wa' => '081234567890',
        ]));
        $resWa->assertSessionHasErrors([
            'no_wa' => 'Nomor WhatsApp sudah digunakan akun lain.',
        ]);
    }

    public function test_kredensial_dapat_dipakai_lagi_setelah_hapus_total(): void
    {
        Notification::fake();
        $target = $this->buatMahasiswa([
            'nim' => '2410550123',
            'no_wa' => '081234567890',
        ]);

        $hasil = app(AkunService::class)->hapusPermanen($target, 'Pendaftaran ganda yang harus dihapus total.');

        $this->assertSame('hapus_total', $hasil['jalur']);
        $this->assertDatabaseMissing('users', ['id' => $target->id]);

        $respon = $this->post('/register', $this->muatanMahasiswa([
            'email' => $target->email,
            'nim' => '2410550123',
            'no_wa' => '081234567890',
        ]));

        $respon->assertRedirect('/status-akun');
        $this->assertDatabaseHas('profil_mahasiswa', [
            'nim' => '2410550123',
            'no_wa' => '081234567890',
        ]);
    }

    public function test_kredensial_dapat_dipakai_lagi_setelah_anonimkan_akun_berriwayat(): void
    {
        Notification::fake();
        $dosen = $this->buatDosen([
            'nidn' => '0815088801',
            'no_wa' => '081298765432',
        ]);
        $mahasiswa = $this->buatMahasiswa();

        RelasiAkademik::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosen->id,
            'jenis' => JenisRelasi::Pa->value,
            'status' => StatusRelasi::Dikonfirmasi->value,
            'mulai' => now()->toDateString(),
        ]);

        $emailLama = $dosen->email;
        $hasil = app(AkunService::class)->hapusPermanen($dosen, 'Dosen pensiun dan meminta penutupan akun.');

        $this->assertSame('anonimkan', $hasil['jalur']);
        $this->assertDatabaseMissing('profil_dosen', ['nidn' => '0815088801']);

        $respon = $this->post('/register', $this->muatanDosen([
            'email' => $emailLama,
            'nidn' => '0815088801',
            'no_wa' => '081298765432',
        ]));

        $respon->assertRedirect('/status-akun');
        $this->assertDatabaseHas('profil_dosen', [
            'nidn' => '0815088801',
            'no_wa' => '081298765432',
        ]);
    }

    public function test_akun_yang_dianonimkan_tidak_muncul_di_pilihan_dosen_dan_tidak_bisa_daktifkan_kembali(): void
    {
        $dosen = $this->buatDosen();
        $mahasiswa = $this->buatMahasiswa();
        $superAdmin = $this->buatSuperAdmin();

        RelasiAkademik::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosen->id,
            'jenis' => JenisRelasi::Pa->value,
            'status' => StatusRelasi::Dikonfirmasi->value,
            'mulai' => now()->toDateString(),
        ]);

        $this->assertContains((string) $dosen->id, array_column(DaftarDosenPilihan::opsi(), 'id'));

        $this->get('/register')->assertOk()->assertSee($dosen->nama);

        app(AkunService::class)->hapusPermanen($dosen, 'Dosen pensiun dan meminta penutupan akun.');
        Once::flush();

        $dosen->refresh();
        $this->assertNotNull($dosen->dianonimkan_pada);
        $this->assertSame(StatusAkun::Nonaktif->value, $dosen->status_akun);
        $this->assertNotContains((string) $dosen->id, array_column(DaftarDosenPilihan::opsi(), 'id'));
        $this->assertFalse(DaftarDosenPilihan::adalahDosenAktif($dosen->id));

        $this->get('/register')->assertOk()->assertDontSee('Pengguna Dihapus');

        $resAktifkan = $this->actingAs($superAdmin)->post(route('dasbor.super-admin.kelola-akun.aktifkan', $dosen->id), [
            'alasan' => 'Mencoba mengaktifkan akun yang sudah dianonimkan.',
        ]);
        $resAktifkan->assertSessionHasErrors(['alasan']);

        $resPerpanjang = $this->actingAs($superAdmin)->post(route('dasbor.super-admin.kelola-akun.perpanjang', $dosen->id), [
            'alasan' => 'Mencoba memperpanjang akun yang sudah dianonimkan.',
        ]);
        $resPerpanjang->assertSessionHasErrors(['alasan']);

        $dosen->refresh();
        $this->assertSame(StatusAkun::Nonaktif->value, $dosen->status_akun);
        $this->assertSame('Pengguna Dihapus', $dosen->nama);

        $halaman = $this->actingAs($superAdmin)->get(route('dasbor.super-admin.kelola-akun.detail', $dosen->id));
        $halaman->assertOk();
        $halaman->assertDontSee('Aktifkan Kembali');
        $halaman->assertDontSee('Perpanjang (+4 Thn)');
    }
}
