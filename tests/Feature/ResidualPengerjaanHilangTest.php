<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\Peran;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ResidualPengerjaanHilangTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
    }

    public function test_view_penampung_pengerjaan_sudah_dihapus(): void
    {
        $this->assertFalse(File::exists(resource_path('views/dasbor/pengerjaan.blade.php')));
        $this->assertFalse(File::exists(resource_path('views/templat/pengerjaan.blade.php')));
    }

    public function test_tidak_ada_rute_yang_merender_view_pengerjaan(): void
    {
        foreach (Route::getRoutes() as $route) {
            $aksi = $route->getAction();
            $view = $aksi['view'] ?? null;
            $uses = $aksi['uses'] ?? null;

            $this->assertNotSame('dasbor.pengerjaan', $view);
            $this->assertNotSame('templat.pengerjaan', $view);

            if (is_string($uses)) {
                $this->assertStringNotContainsString('dasbor.pengerjaan', $uses);
                $this->assertStringNotContainsString('templat.pengerjaan', $uses);
            }
        }
    }

    public function test_ajukan_relasi_mengalihkan_ke_profil_dosen_pa(): void
    {
        $mahasiswa = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $peran = Peran::where('kode', PeranKode::Mahasiswa->value)->firstOrFail();
        $mahasiswa->perans()->syncWithoutDetaching([$peran->id]);

        $respons = $this->actingAs($mahasiswa)->get(route('dasbor.mahasiswa.ajukan-relasi'));

        $respons->assertRedirect(route('profil').'#dosen-pa');
        $respons->assertDontSee('Rencana Target');
        $respons->assertDontSee('M2 (Pengajuan Relasi Akademik)');
        $respons->assertDontSee('Modul Sedang Dalam Pengerjaan');
    }
}
