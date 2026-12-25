<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\Inventaris;
use App\Models\KelengkapanInventaris;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventarisQrPublikTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);

        $this->admin = User::factory()->create([
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->admin->tetapkanPeran(PeranKode::AdminFakultas);
    }

    public function test_inventaris_baru_otomatis_punya_token_qr(): void
    {
        $inventaris = Inventaris::factory()->create();

        $this->assertNotEmpty($inventaris->token_qr);
        $this->assertSame(32, strlen($inventaris->token_qr));
    }

    public function test_halaman_qr_inventaris_terbatas_untuk_admin_dekan_wadek_superadmin(): void
    {
        $inventaris = Inventaris::factory()->create([
            'nama' => 'Kamera Mirrorless FRS',
            'aktif' => true,
        ]);

        KelengkapanInventaris::factory()->create([
            'inventaris_id' => $inventaris->id,
            'nama' => 'Kabel USB-C',
            'jumlah' => 2,
        ]);

        // Tamu dialihkan ke login
        $this->get(route('inventaris.publik', $inventaris->token_qr))
            ->assertRedirect(route('login'));

        // Mahasiswa ditolak (403)
        $mahasiswa = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        $this->actingAs($mahasiswa)
            ->get(route('inventaris.publik', $inventaris->token_qr))
            ->assertForbidden();

        // Admin Fakultas diizinkan melihat detail inventaris
        $response = $this->actingAs($this->admin)
            ->get(route('inventaris.publik', $inventaris->token_qr));

        $response->assertOk();
        $response->assertSee('Kamera Mirrorless FRS', false);
        $response->assertSee($inventaris->kode, false);
        $response->assertSee('Kabel USB-C', false);
        $response->assertSee('Aktif', false);
        $response->assertDontSee('Nomor HP', false);
        $response->assertDontSee('Riwayat Peminjaman', false);
        $response->assertDontSee('Lembar Disposisi', false);
    }

    public function test_halaman_qr_token_salah_mengembalikan_404(): void
    {
        $this->actingAs($this->admin)
            ->get(route('inventaris.publik', str_repeat('a', 32)))
            ->assertNotFound();
    }

    public function test_inventaris_nonaktif_tetap_bisa_dibuka_oleh_pengelola_dengan_badge(): void
    {
        $inventaris = Inventaris::factory()->create([
            'nama' => 'Mikrofon Lama',
            'aktif' => false,
        ]);

        $this->actingAs($this->admin)
            ->get(route('inventaris.publik', $inventaris->token_qr))
            ->assertOk()
            ->assertSee('Tidak aktif', false)
            ->assertSee('Mikrofon Lama', false);
    }

    public function test_staf_dapat_mengunduh_png_qr_inventaris(): void
    {
        $inventaris = Inventaris::factory()->create();

        $response = $this->actingAs($this->admin)
            ->get(route('dasbor.admin-fakultas.inventaris.qr', [
                'inventaris' => $inventaris,
                'unduh' => 1,
            ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'image/png');
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
        $this->assertNotEmpty($response->getContent());
        $this->assertSame("\x89PNG", substr($response->getContent(), 0, 4));
    }

    public function test_tamu_tidak_dapat_mengakses_endpoint_qr_staf(): void
    {
        $inventaris = Inventaris::factory()->create();

        $this->get(route('dasbor.admin-fakultas.inventaris.qr', $inventaris))
            ->assertRedirect(route('login'));
    }
}
