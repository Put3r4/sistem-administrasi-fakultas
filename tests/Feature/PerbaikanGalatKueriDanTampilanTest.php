<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusPeminjamanInventaris;
use App\Models\DetailPeminjamanInventaris;
use App\Models\Dokumen;
use App\Models\PeminjamanInventaris;
use App\Models\Pengajuan;
use App\Models\PrestasiMahasiswa;
use App\Models\Prodi;
use App\Models\Ruangan;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerbaikanGalatKueriDanTampilanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
    }

    public function test_halaman_peminjaman_ruangan_pemohon_dapat_dirender(): void
    {
        Ruangan::factory()->create(['nama' => 'Ruang Seminar Utama', 'aktif' => true]);
        $mahasiswa = User::factory()->mahasiswa()->create();

        $this->actingAs($mahasiswa)
            ->get(route('dasbor.mahasiswa.peminjaman-ruangan'))
            ->assertOk()
            ->assertSee('Formulir Reservasi Ruangan')
            ->assertSee('Ruang Seminar Utama');
    }

    public function test_dasbor_pimpinan_menjumlahkan_unit_inventaris_yang_sedang_dipinjam(): void
    {
        $peminjamanAktif = PeminjamanInventaris::factory()->create(['status' => StatusPeminjamanInventaris::Dipinjam]);
        DetailPeminjamanInventaris::factory()->create(['peminjaman_id' => $peminjamanAktif->id, 'jumlah_pinjam' => 3]);
        DetailPeminjamanInventaris::factory()->create(['peminjaman_id' => $peminjamanAktif->id, 'jumlah_pinjam' => 4]);

        $peminjamanSelesai = PeminjamanInventaris::factory()->create(['status' => StatusPeminjamanInventaris::Selesai]);
        DetailPeminjamanInventaris::factory()->create(['peminjaman_id' => $peminjamanSelesai->id, 'jumlah_pinjam' => 5]);

        foreach ([PeranKode::Dekan, PeranKode::WakilDekan] as $peran) {
            $pimpinan = User::factory()->denganPeran($peran)->create();

            $this->actingAs($pimpinan)
                ->get(route('dasbor'))
                ->assertOk()
                ->assertSeeInOrder(['Alat Inventaris Dipinjam', '7', 'Unit Barang']);
        }
    }

    public function test_pencarian_antrean_verifikasi_berdasarkan_nama_pemohon(): void
    {
        $admin = User::factory()->denganPeran(PeranKode::AdminFakultas)->create();
        $pengajuanDicari = Pengajuan::factory()->create([
            'user_id' => User::factory()->mahasiswa()->create(['nama' => 'Rahmawati Sulistyo'])->id,
        ]);
        $pengajuanLain = Pengajuan::factory()->create([
            'user_id' => User::factory()->mahasiswa()->create(['nama' => 'Bambang Pamungkas'])->id,
        ]);

        $this->actingAs($admin)
            ->get(route('dasbor.admin-fakultas.antrean', ['q' => 'Rahmawati']))
            ->assertOk()
            ->assertSee($pengajuanDicari->nomor_tiket)
            ->assertDontSee($pengajuanLain->nomor_tiket);
    }

    public function test_pencarian_arsip_dokumen_terbit_berdasarkan_nama_pemohon(): void
    {
        $dokumenDicari = Dokumen::factory()->create([
            'pengajuan_id' => Pengajuan::factory()->create([
                'user_id' => User::factory()->mahasiswa()->create(['nama' => 'Rahmawati Sulistyo'])->id,
            ])->id,
        ]);
        $dokumenLain = Dokumen::factory()->create([
            'pengajuan_id' => Pengajuan::factory()->create([
                'user_id' => User::factory()->mahasiswa()->create(['nama' => 'Bambang Pamungkas'])->id,
            ])->id,
        ]);

        $akses = [
            'dasbor.admin-fakultas.dokumen-terbit' => User::factory()->denganPeran(PeranKode::AdminFakultas)->create(),
            'dasbor.dekan.dokumen-terbit' => User::factory()->denganPeran(PeranKode::Dekan)->create(),
        ];

        foreach ($akses as $rute => $pengguna) {
            $this->actingAs($pengguna)
                ->get(route($rute, ['cari' => 'Rahmawati']))
                ->assertOk()
                ->assertSee($dokumenDicari->nomor_surat)
                ->assertDontSee($dokumenLain->nomor_surat);
        }
    }

    public function test_pencarian_prestasi_berdasarkan_nama_mahasiswa(): void
    {
        $admin = User::factory()->denganPeran(PeranKode::AdminFakultas)->create();
        $prodi = Prodi::factory()->create();
        PrestasiMahasiswa::factory()->disetujui()->create([
            'user_id' => User::factory()->mahasiswa()->create(['nama' => 'Rahmawati Sulistyo'])->id,
            'prodi_id' => $prodi->id,
            'nama_kompetisi' => 'Gemastik Kategori Keamanan Siber',
        ]);
        PrestasiMahasiswa::factory()->disetujui()->create([
            'user_id' => User::factory()->mahasiswa()->create(['nama' => 'Bambang Pamungkas'])->id,
            'prodi_id' => $prodi->id,
            'nama_kompetisi' => 'Lomba Robotik Nasional',
        ]);

        $this->actingAs($admin)
            ->get(route('dasbor.admin-fakultas.prestasi', ['q' => 'Rahmawati']))
            ->assertOk()
            ->assertSee('Gemastik Kategori Keamanan Siber')
            ->assertDontSee('Lomba Robotik Nasional');
    }

    public function test_pemilih_dosen_mengurutkan_dosen_aktif_berdasarkan_nama(): void
    {
        User::factory()->dosen()->create(['nama' => 'Zainal Arifin']);
        User::factory()->dosen()->create(['nama' => 'Agus Salim']);

        $this->blade('<x-pemilih-dosen name="dosen_pembimbing" />')
            ->assertSeeInOrder(['Agus Salim', 'Zainal Arifin']);
    }
}
