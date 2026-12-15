<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\User;
use App\Services\AkunService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AkunRiwayatPemrosesanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(LayananKatalogSeeder::class);
    }

    public function test_akun_tanpa_riwayat_diperiksa_tanpa_galat_kueri(): void
    {
        $staf = User::factory()->create();
        $staf->tetapkanPeran(PeranKode::AdminFakultas);

        $this->assertFalse(app(AkunService::class)->punyaRiwayat($staf));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function kolomPelakuPengajuanProvider(): array
    {
        return [
            'diproses oleh' => ['diproses_oleh'],
            'disetujui oleh' => ['disetujui_oleh'],
            'ditolak oleh' => ['ditolak_oleh'],
        ];
    }

    #[DataProvider('kolomPelakuPengajuanProvider')]
    public function test_akun_yang_pernah_memproses_pengajuan_dianggap_berriwayat(string $kolomPelaku): void
    {
        $staf = User::factory()->create();
        $staf->tetapkanPeran(PeranKode::AdminFakultas);

        $mahasiswa = User::factory()->create();
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        Pengajuan::factory()->create([
            'layanan_id' => Layanan::where('kode', '09')->firstOrFail()->id,
            'user_id' => $mahasiswa->id,
            $kolomPelaku => $staf->id,
        ]);

        $this->assertTrue(app(AkunService::class)->punyaRiwayat($staf));
    }

    public function test_halaman_detail_akun_super_admin_dapat_dibuka_untuk_akun_tanpa_riwayat(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        $staf = User::factory()->create();
        $staf->tetapkanPeran(PeranKode::AdminFakultas);

        $this->actingAs($superAdmin)
            ->get(route('dasbor.super-admin.kelola-akun.detail', $staf->id))
            ->assertOk();
    }
}
