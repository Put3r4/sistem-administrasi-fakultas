<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\User;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DasborMahasiswaDataNyataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(LayananKatalogSeeder::class);
    }

    protected function mahasiswa(): User
    {
        $mahasiswa = User::factory()->create();
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        return $mahasiswa;
    }

    public function test_layanan_saya_tanpa_pengajuan_tidak_menampilkan_data_contoh(): void
    {
        $response = $this->actingAs($this->mahasiswa())->get(route('dasbor'));

        $response->assertOk();
        $response->assertDontSee('FRS-TA-2026-11-0012');
        $response->assertDontSee('FRS-MBKM-2026-11-0008');
        $response->assertDontSee('frs-verif-mhs-045-2026');
        $response->assertDontSee('Dalam antrean verifikasi fakultas');
    }

    public function test_layanan_saya_menampilkan_pengajuan_nyata_milik_mahasiswa(): void
    {
        $mahasiswa = $this->mahasiswa();

        Pengajuan::factory()->create([
            'layanan_id' => Layanan::where('kode', '09')->firstOrFail()->id,
            'user_id' => $mahasiswa->id,
            'nomor_tiket' => 'FRS-2026-000901',
            'status' => StatusPengajuan::Diajukan,
        ]);

        $response = $this->actingAs($mahasiswa)->get(route('dasbor'));

        $response->assertOk();
        $response->assertSee('FRS-2026-000901');
        $response->assertDontSee('FRS-TA-2026-11-0012');
    }

    public function test_layanan_saya_di_dasbor_tidak_menampilkan_pengajuan_dibatalkan(): void
    {
        $mahasiswa = $this->mahasiswa();
        $layananId = Layanan::where('kode', '09')->firstOrFail()->id;

        Pengajuan::factory()->create([
            'layanan_id' => $layananId,
            'user_id' => $mahasiswa->id,
            'nomor_tiket' => 'FRS-2026-AKTIF-01',
            'status' => StatusPengajuan::Diajukan,
        ]);

        Pengajuan::factory()->create([
            'layanan_id' => $layananId,
            'user_id' => $mahasiswa->id,
            'nomor_tiket' => 'FRS-2026-BATAL-01',
            'status' => StatusPengajuan::Dibatalkan,
        ]);

        $response = $this->actingAs($mahasiswa)->get(route('dasbor'));

        $response->assertOk();
        $response->assertSee('FRS-2026-AKTIF-01');
        $response->assertDontSee('FRS-2026-BATAL-01');
    }

    public function test_pengajuan_perlu_revisi_nyata_memunculkan_peringatan_dan_nomor_tiketnya(): void
    {
        $mahasiswa = $this->mahasiswa();

        Pengajuan::factory()->create([
            'layanan_id' => Layanan::where('kode', '09')->firstOrFail()->id,
            'user_id' => $mahasiswa->id,
            'nomor_tiket' => 'FRS-2026-000902',
            'status' => StatusPengajuan::PerluRevisi,
        ]);

        $response = $this->actingAs($mahasiswa)->get(route('dasbor'));

        $response->assertOk();
        $response->assertSee('Memerlukan Revisi');
        $response->assertSee('FRS-2026-000902');
        $response->assertDontSee('FRS-TA-2026-11-0012');
    }
}
