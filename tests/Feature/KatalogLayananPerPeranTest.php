<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\Layanan;
use App\Models\Peran;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KatalogLayananPerPeranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (PeranKode::cases() as $peran) {
            Peran::firstOrCreate(
                ['kode' => $peran->value],
                ['nama' => $peran->label()]
            );
        }

        Layanan::factory()->create([
            'kode' => 'MHS-01',
            'slug' => 'layanan-mahasiswa-uji',
            'nama' => 'Layanan Akademik Mahasiswa Uji',
            'kelompok' => 'akademik',
            'is_active' => true,
        ]);

        Layanan::factory()->create([
            'kode' => 'DSN-01',
            'slug' => 'layanan-dosen-uji',
            'nama' => 'Layanan Khusus Dosen Uji',
            'kelompok' => 'dosen',
            'is_active' => true,
        ]);
    }

    protected function buatUserDenganPeran(PeranKode $peranKode): User
    {
        $user = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $user->tetapkanPeran($peranKode);

        return $user;
    }

    public function test_mahasiswa_hanya_melihat_layanan_mahasiswa_dan_pintasan_sarana_prasarana(): void
    {
        $mahasiswa = $this->buatUserDenganPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create(['user_id' => $mahasiswa->id]);

        $response = $this->actingAs($mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.ajukan'));

        $response->assertOk();
        $response->assertSee('Layanan Akademik Mahasiswa Uji');
        $response->assertDontSee('Layanan Khusus Dosen Uji');
        $response->assertDontSee('Khusus Dosen');
        $response->assertSee('Sarana &amp; Prasarana', false);
        $response->assertSee(route('dasbor.mahasiswa.peminjaman-ruangan'));
        $response->assertSee(route('dasbor.mahasiswa.peminjaman-inventaris'));
    }

    public function test_dosen_hanya_melihat_layanan_dosen_dan_pintasan_peminjaman_dosen(): void
    {
        $dosen = $this->buatUserDenganPeran(PeranKode::Dosen);

        $response = $this->actingAs($dosen)
            ->withSession(['peran_aktif' => 'dosen'])
            ->get(route('layanan'));

        $response->assertOk();
        $response->assertSee('Layanan Khusus Dosen Uji');
        $response->assertDontSee('Layanan Akademik Mahasiswa Uji');
        $response->assertSee(route('dasbor.dosen.peminjaman-ruangan'));
        $response->assertSee(route('dasbor.dosen.peminjaman-inventaris'));
    }

    public function test_tamu_melihat_seluruh_layanan_publik(): void
    {
        $response = $this->get(route('layanan'));

        $response->assertOk();
        $response->assertSee('Layanan Akademik Mahasiswa Uji');
        $response->assertSee('Layanan Khusus Dosen Uji');
    }
}
