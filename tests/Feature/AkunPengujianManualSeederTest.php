<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\JabatanDosen;
use App\Models\Peran;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilPejabat;
use App\Models\User;
use Database\Seeders\AkunPengujianManualSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AkunPengujianManualSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    /**
     * Memastikan seeder akun manual testing berjalan idempoten dan menanamkan profil serta jabatan yang tepat.
     */
    public function test_seeder_akun_pengujian_manual_idempoten_dan_lengkap(): void
    {
        $this->seed(AkunPengujianManualSeeder::class);
        $this->seed(AkunPengujianManualSeeder::class);

        $this->assertSame(9, User::count());

        $dekan = User::where('email', 'dekan@frs.test')->firstOrFail();
        $this->assertSame(StatusAkun::Aktif->value, $dekan->status_akun);
        $this->assertTrue($dekan->punyaPeran(PeranKode::Dekan));
        $this->assertTrue(Hash::check('password', $dekan->password));
        $this->assertSame('Dekan Fakultas Rekayasa Sistem', $dekan->profilPejabat?->jabatan_struktural);

        $wadek = User::where('email', 'wadek@frs.test')->firstOrFail();
        $this->assertSame(StatusAkun::Aktif->value, $wadek->status_akun);
        $this->assertTrue($wadek->punyaPeran(PeranKode::WakilDekan));
        $this->assertSame('Wakil Dekan Bidang Akademik & Kemahasiswaan', $wadek->profilPejabat?->jabatan_struktural);

        $pejabatDekanPertama = ProfilPejabat::with('user')
            ->where('jabatan_struktural', 'like', '%Dekan%')
            ->first();
        $this->assertNotNull($pejabatDekanPertama);
        $this->assertSame($dekan->id, $pejabatDekanPertama->user_id);

        $dosenPa = User::where('email', 'dosen.pa@frs.test')->firstOrFail();
        $this->assertSame(StatusAkun::Aktif->value, $dosenPa->status_akun);
        $this->assertTrue($dosenPa->punyaPeran(PeranKode::Dosen));
        $this->assertTrue((bool) $dosenPa->profilDosen?->is_pembimbing_akademik);
        $this->assertTrue($dosenPa->apakahDosenPaAktif());
        $this->assertTrue($dosenPa->punyaJabatan(JenisJabatan::Sekprodi));

        $kalab = User::where('email', 'kalab.if@frs.test')->firstOrFail();
        $this->assertSame(StatusAkun::Aktif->value, $kalab->status_akun);
        $this->assertTrue($kalab->punyaPeran(PeranKode::Dosen));
        $this->assertFalse((bool) $kalab->profilDosen?->is_pembimbing_akademik);
        $this->assertTrue($kalab->punyaJabatan(JenisJabatan::KepalaLab));
        $this->assertTrue($kalab->apakahKepalaLabAktif());

        $kaprodiPerProdi = [
            'IF' => 'kaprodi.if@frs.test',
            'TE' => 'kaprodi.te@frs.test',
            'TM' => 'kaprodi.tm@frs.test',
            'TI' => 'kaprodi.ti@frs.test',
        ];

        foreach ($kaprodiPerProdi as $kodeProdi => $emailKaprodi) {
            $prodi = Prodi::where('kode', $kodeProdi)->firstOrFail();
            $kaprodi = User::where('email', $emailKaprodi)->firstOrFail();

            $this->assertSame(StatusAkun::Aktif->value, $kaprodi->status_akun);
            $this->assertTrue($kaprodi->punyaPeran(PeranKode::Dosen));
            $this->assertSame($prodi->id, $kaprodi->profilDosen?->prodi_id);
            $this->assertTrue($kaprodi->punyaJabatan(JenisJabatan::Kaprodi, $prodi));
        }
    }

    /**
     * Memastikan seluruh akun baru dapat masuk melalui rute login dengan kata sandi bawaan.
     */
    public function test_seluruh_akun_manual_testing_dapat_login(): void
    {
        $this->seed(AkunPengujianManualSeeder::class);

        $emails = [
            'dekan@frs.test',
            'wadek@frs.test',
            'dosen.pa@frs.test',
            'kalab.if@frs.test',
            'kaprodi.if@frs.test',
            'kaprodi.te@frs.test',
            'kaprodi.tm@frs.test',
            'kaprodi.ti@frs.test',
        ];

        foreach ($emails as $email) {
            $user = User::where('email', $email)->firstOrFail();

            $response = $this->post(route('login'), [
                'email' => $email,
                'password' => 'password',
            ]);

            $response->assertRedirect(route('dasbor'));
            $this->assertAuthenticatedAs($user);

            $this->post(route('logout'));
            $this->assertGuest();
        }
    }

    /**
     * Memastikan seeder tidak konflik apabila Prodi IF sudah memiliki Kaprodi aktif sebelumnya.
     */
    public function test_seeder_tidak_konflik_jika_prodi_if_sudah_memiliki_kaprodi_aktif(): void
    {
        $prodiIf = Prodi::where('kode', 'IF')->firstOrFail();
        $peranDosen = Peran::where('kode', PeranKode::Dosen->value)->firstOrFail();

        $kaprodiLama = User::create([
            'nama' => 'M. Julkarnasi, M.Sc',
            'email' => 'kaprodi.existing@uts.ac.id',
            'password' => Hash::make('password'),
            'status_akun' => StatusAkun::Aktif->value,
            'email_verified_at' => now(),
            'diverifikasi_pada' => now(),
        ]);
        $kaprodiLama->perans()->attach($peranDosen->id);

        ProfilDosen::create([
            'user_id' => $kaprodiLama->id,
            'nidn' => '0806079202',
            'prodi_id' => $prodiIf->id,
            'gelar' => null,
            'no_wa' => '083129726016',
            'is_pembimbing_akademik' => false,
        ]);

        JabatanDosen::create([
            'dosen_id' => $kaprodiLama->id,
            'jenis' => JenisJabatan::Kaprodi,
            'prodi_id' => $prodiIf->id,
            'nama_lab' => null,
            'mulai' => now()->toDateString(),
            'berakhir' => null,
        ]);

        $this->seed(AkunPengujianManualSeeder::class);

        $this->assertSame(9, User::count());
        $this->assertDatabaseMissing('users', ['email' => 'kaprodi.if@frs.test']);
        $this->assertTrue($kaprodiLama->fresh()->punyaJabatan(JenisJabatan::Kaprodi, $prodiIf));

        $dosenPa = User::where('email', 'dosen.pa@frs.test')->firstOrFail();
        $kalab = User::where('email', 'kalab.if@frs.test')->firstOrFail();

        $this->assertTrue($dosenPa->punyaJabatan(JenisJabatan::Sekprodi, $prodiIf));
        $this->assertTrue($kalab->punyaJabatan(JenisJabatan::KepalaLab, $prodiIf));

        foreach (['TE' => 'kaprodi.te@frs.test', 'TM' => 'kaprodi.tm@frs.test', 'TI' => 'kaprodi.ti@frs.test'] as $kodeProdi => $emailKaprodi) {
            $prodi = Prodi::where('kode', $kodeProdi)->firstOrFail();
            $kaprodi = User::where('email', $emailKaprodi)->firstOrFail();

            $this->assertTrue($kaprodi->punyaJabatan(JenisJabatan::Kaprodi, $prodi));
        }
    }
}
