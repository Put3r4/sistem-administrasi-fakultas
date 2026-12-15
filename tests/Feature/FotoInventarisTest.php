<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\Inventaris;
use App\Models\KategoriInventaris;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FotoInventarisTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminFakultas;

    protected KategoriInventaris $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(PeranSeeder::class);

        $this->adminFakultas = User::factory()->create([
            'nama' => 'Admin Inventaris',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->kategori = KategoriInventaris::first()
            ?? KategoriInventaris::create(['nama' => 'Audio & Multimedia']);
    }

    public function test_admin_dapat_menambah_inventaris_dengan_foto_jpg_png(): void
    {
        $foto = UploadedFile::fake()->image('lcd-proyektor.jpg', 640, 480)->size(1500);

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.super-admin.master-data.inventaris.store'), [
                'nama' => 'LCD Proyektor Portable',
                'kategori_id' => $this->kategori->id,
                'total' => 3,
                'foto' => $foto,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $inventaris = Inventaris::where('nama', 'LCD Proyektor Portable')->firstOrFail();
        $this->assertNotNull($inventaris->foto_path);
        $this->assertNotNull($inventaris->foto_url);
        $this->assertStringStartsWith('/storage/', $inventaris->foto_url);
        Storage::disk('public')->assertExists($inventaris->foto_path);
    }

    public function test_foto_inventaris_ditolak_jika_bukan_gambar_atau_lebih_dari_2mb(): void
    {
        $pdf = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.super-admin.master-data.inventaris.store'), [
                'nama' => 'Kamera DSLR',
                'kategori_id' => $this->kategori->id,
                'total' => 1,
                'foto' => $pdf,
            ])
            ->assertSessionHasErrors('foto');

        $besar = UploadedFile::fake()->image('besar.png')->size(2049);

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.super-admin.master-data.inventaris.store'), [
                'nama' => 'Kamera DSLR',
                'kategori_id' => $this->kategori->id,
                'total' => 1,
                'foto' => $besar,
            ])
            ->assertSessionHasErrors('foto');

        $this->assertSame(0, Inventaris::count());
    }

    public function test_admin_dapat_mengganti_dan_menghapus_foto_inventaris(): void
    {
        $lama = UploadedFile::fake()->image('lama.jpg');

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.super-admin.master-data.inventaris.store'), [
                'nama' => 'Mikrofon Wireless',
                'kategori_id' => $this->kategori->id,
                'total' => 2,
                'foto' => $lama,
            ])
            ->assertSessionHasNoErrors();

        $inventaris = Inventaris::where('nama', 'Mikrofon Wireless')->firstOrFail();
        $pathLama = $inventaris->foto_path;
        Storage::disk('public')->assertExists($pathLama);

        $baru = UploadedFile::fake()->image('baru.png');

        $this->actingAs($this->adminFakultas)
            ->put(route('dasbor.super-admin.master-data.inventaris.update', $inventaris), [
                'nama' => 'Mikrofon Wireless',
                'kategori_id' => $this->kategori->id,
                'total' => 2,
                'foto' => $baru,
            ])
            ->assertSessionHasNoErrors();

        $inventaris->refresh();
        $this->assertNotSame($pathLama, $inventaris->foto_path);
        Storage::disk('public')->assertMissing($pathLama);
        Storage::disk('public')->assertExists($inventaris->foto_path);

        $pathSekarang = $inventaris->foto_path;

        $this->actingAs($this->adminFakultas)
            ->put(route('dasbor.super-admin.master-data.inventaris.update', $inventaris), [
                'nama' => 'Mikrofon Wireless',
                'kategori_id' => $this->kategori->id,
                'total' => 2,
                'hapus_foto' => 1,
            ])
            ->assertSessionHasNoErrors();

        $inventaris->refresh();
        $this->assertNull($inventaris->foto_path);
        Storage::disk('public')->assertMissing($pathSekarang);
    }

    public function test_halaman_inventaris_dan_katalog_pemohon_menampilkan_tombol_lihat_foto(): void
    {
        $foto = UploadedFile::fake()->image('tas-kamera.jpg');
        $path = $foto->storeAs('inventaris', 'tas-kamera.jpg', 'public');

        $inventaris = Inventaris::create([
            'kode' => 'INV-TAS-01',
            'nama' => 'Tas Kamera',
            'kategori_id' => $this->kategori->id,
            'total' => 1,
            'tersedia' => 1,
            'aktif' => true,
            'foto_path' => $path,
        ]);

        $mahasiswa = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.super-admin.master-data.inventaris'))
            ->assertOk()
            ->assertSee('Lihat', false)
            ->assertSee($inventaris->foto_url, false);

        $this->actingAs($mahasiswa)
            ->get(route('dasbor.mahasiswa.peminjaman-inventaris'))
            ->assertOk()
            ->assertSee('Lihat foto', false)
            ->assertSee($inventaris->foto_url, false)
            ->assertSee('Tas Kamera')
            ->assertDontSee('aspect-[4/3]', false);
    }

    public function test_foto_url_null_jika_file_hilang_dan_katalog_tampilkan_belum_ada_foto(): void
    {
        $inventaris = Inventaris::create([
            'kode' => 'INV-TAS-02',
            'nama' => 'Tripod Ringan',
            'kategori_id' => $this->kategori->id,
            'total' => 1,
            'tersedia' => 1,
            'aktif' => true,
            'foto_path' => 'inventaris/tidak-ada.jpg',
        ]);

        $this->assertNull($inventaris->foto_url);

        $mahasiswa = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        $this->actingAs($mahasiswa)
            ->get(route('dasbor.mahasiswa.peminjaman-inventaris'))
            ->assertOk()
            ->assertSee('Tripod Ringan')
            ->assertSee('Belum ada foto');
    }
}
