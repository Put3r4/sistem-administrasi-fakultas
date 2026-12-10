<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Models\Layanan;
use App\Models\User;
use Database\Seeders\LayananKatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrestasiKatalogLayananTest extends TestCase
{
    use RefreshDatabase;

    public function test_layanan_prestasi_aktif_dan_mengarah_ke_modul_prestasi(): void
    {
        $this->seed(LayananKatalogSeeder::class);

        $layanan = Layanan::query()->where('kode', '19')->first();
        $this->assertNotNull($layanan);
        $this->assertTrue((bool) $layanan->is_active);

        $mahasiswa = User::factory()->create();
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        $this->actingAs($mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $layanan->slug))
            ->assertRedirect(route('dasbor.mahasiswa.prestasi.create'));
    }
}
