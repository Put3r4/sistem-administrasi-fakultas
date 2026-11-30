<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\FasilitasRuangan;
use App\Models\Inventaris;
use App\Models\JadwalLayanan;
use App\Models\KategoriInventaris;
use App\Models\Layanan;
use App\Models\Peran;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\Ruangan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeederAkunTestingPeranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    /**
     * Memastikan seeder awal Super Admin berjalan idempoten tanpa duplikasi data.
     */
    public function test_seeder_awal_berhasil_dijalankan_secara_idempoten(): void
    {
        // Jalankan ulang untuk membuktikan idempotensi penuh
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(6, Peran::count());
        $this->assertSame(4, Prodi::count());
        $this->assertSame(3, Ruangan::count());
        $this->assertSame(7, KategoriInventaris::count());
        $this->assertSame(0, Inventaris::count());
        $this->assertSame(40, FasilitasRuangan::count());
        $this->assertSame(1, User::count());
        $this->assertSame(1, PeriodeAkademik::where('is_active', true)->count());
    }

    /**
     * Memastikan hanya akun Super Admin yang tersedia untuk memulai pengujian manual dan dapat login.
     */
    public function test_hanya_akun_super_admin_yang_terdaftar_dan_dapat_masuk(): void
    {
        $emailSuperAdmin = (string) config('frs.superadmin.email', 'superadmin@frs.test');
        $superAdmin = User::where('email', $emailSuperAdmin)->first();

        $this->assertNotNull($superAdmin, 'Akun Super Admin awal wajib terdaftar.');
        $this->assertSame(StatusAkun::Aktif->value, $superAdmin->status_akun);
        $this->assertTrue($superAdmin->punyaPeran(PeranKode::SuperAdmin));
        $this->assertNull($superAdmin->berlaku_hingga);
        $this->assertNotNull($superAdmin->email_verified_at);
        $this->assertNotNull($superAdmin->diverifikasi_pada);
        $this->assertTrue(Hash::check('FrsDemo#2026', $superAdmin->password));

        // Pastikan akun demo lama tidak ikut tertanam
        foreach ([
            'mahasiswa@uts.ac.id',
            'dosen@uts.ac.id',
            'admin@uts.ac.id',
            'dekan@uts.ac.id',
            'wadek@uts.ac.id',
            'kalab.informatika@frs.test',
        ] as $emailLama) {
            $this->assertDatabaseMissing('users', ['email' => $emailLama]);
        }

        // Uji login ke rute login
        $response = $this->post(route('login'), [
            'email' => $emailSuperAdmin,
            'password' => 'FrsDemo#2026',
        ]);

        $response->assertRedirect(route('dasbor'));
        $this->assertAuthenticatedAs($superAdmin);
    }

    /**
     * Memastikan cakupan laboratorium dan jadwal layanan observasi siap digunakan setelah seeding.
     */
    public function test_cakupan_laboratorium_dan_jadwal_layanan_aktif_terbentuk(): void
    {
        $labDasar = Ruangan::where('nama', 'Laboratorium Dasar')->firstOrFail();
        $labLanjut = Ruangan::where('nama', 'Laboratorium Lanjut')->firstOrFail();
        $seminar = Ruangan::where('nama', 'Seminar Fakultas')->firstOrFail();

        $this->assertSame(4, $labDasar->prodis()->count());
        $this->assertSame(4, $labLanjut->prodis()->count());
        $this->assertSame(0, $seminar->prodis()->count());

        $periodeAktif = PeriodeAkademik::aktif();
        $this->assertNotNull($periodeAktif);
        $this->assertSame('Ganjil 2026/2027', $periodeAktif->nama);

        $layananObservasi = Layanan::where('kode', '07')->firstOrFail();
        $this->assertTrue((bool) $layananObservasi->is_active);
        $this->assertDatabaseHas('jadwal_layanan', [
            'periode_id' => $periodeAktif->id,
            'layanan_id' => $layananObservasi->id,
            'is_active' => true,
        ]);

        $this->assertGreaterThan(0, JadwalLayanan::where('periode_id', $periodeAktif->id)->where('is_active', true)->count());
    }
}
