<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\JenisRuangan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\JabatanDosen;
use App\Models\Peran;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SinkronisasiLaboratoriumKelolaAkunTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $dosen;

    protected Prodi $prodiIf;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(RuanganSeeder::class);

        $this->prodiIf = Prodi::where('kode', 'IF')->firstOrFail();

        $this->superAdmin = User::factory()->create([
            'status_akun' => StatusAkun::Aktif->value,
            'diverifikasi_pada' => now(),
        ]);
        $this->superAdmin->perans()->attach(
            Peran::where('kode', PeranKode::SuperAdmin->value)->firstOrFail()
        );

        $this->dosen = User::factory()->create([
            'nama' => 'Dr. Siti Dosen',
            'status_akun' => StatusAkun::Aktif->value,
            'diverifikasi_pada' => now(),
        ]);
        $this->dosen->perans()->attach(
            Peran::where('kode', PeranKode::Dosen->value)->firstOrFail()
        );
        ProfilDosen::create([
            'user_id' => $this->dosen->id,
            'prodi_id' => $this->prodiIf->id,
            'nidn' => '0802223301',
        ]);
    }

    public function test_halaman_kelola_akun_menampilkan_laboratorium_terdaftar_frs_secara_bawaan(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('dasbor.super-admin.kelola-akun.detail', $this->dosen));

        $response->assertOk();
        $response->assertSee('<select name="nama_lab"', false);
        $response->assertSee('value="Laboratorium Dasar"', false);
        $response->assertSee('value="Laboratorium Lanjut"', false);
        $response->assertDontSee('value="Seminar Fakultas"', false);
        $response->assertDontSee('Tersinkron otomatis dari Master Data Ruangan');
    }

    public function test_penambahan_ruangan_laboratorium_baru_otomatis_tersinkronisasi_ke_kelola_akun(): void
    {
        // 1. Jenis Lainnya tetapi nama mengandung kata kunci "Laboratorium" -> harus otomatis terdeteksi
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.master-data.ruangan.store'), [
                'nama' => 'Laboratorium Jaringan',
                'jenis' => JenisRuangan::Lainnya->value,
                'aktif' => 1,
            ])->assertRedirect();

        // 2. Jenis Laboratorium dengan huruf kecil -> harus otomatis terdeteksi
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.master-data.ruangan.store'), [
                'nama' => 'laboratorium robotika',
                'jenis' => JenisRuangan::Laboratorium->value,
                'aktif' => 1,
            ])->assertRedirect();

        // 3. Ruangan non-laboratorium -> tidak boleh muncul
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.master-data.ruangan.store'), [
                'nama' => 'Ruang Rapat Dekanat',
                'jenis' => JenisRuangan::Lainnya->value,
                'aktif' => 1,
            ])->assertRedirect();

        // 4. Laboratorium nonaktif -> tidak boleh muncul
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.master-data.ruangan.store'), [
                'nama' => 'Laboratorium Nonaktif',
                'jenis' => JenisRuangan::Laboratorium->value,
                'aktif' => 0,
            ])->assertRedirect();

        $detailResp = $this->actingAs($this->superAdmin)
            ->get(route('dasbor.super-admin.kelola-akun.detail', $this->dosen));

        $detailResp->assertOk();
        $detailResp->assertSee('value="Laboratorium Dasar"', false);
        $detailResp->assertSee('value="Laboratorium Lanjut"', false);
        $detailResp->assertSee('value="Laboratorium Jaringan"', false);
        $detailResp->assertSee('value="laboratorium robotika"', false);
        $detailResp->assertDontSee('value="Ruang Rapat Dekanat"', false);
        $detailResp->assertDontSee('value="Laboratorium Nonaktif"', false);
        $detailResp->assertDontSee('Tersinkron otomatis dari Master Data Ruangan');

        // Simpan penugasan Kepala Lab menggunakan laboratorium baru
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.kelola-akun.peran', $this->dosen), [
                'peran_kodes' => [PeranKode::Dosen->value],
                'dosen_prodi_id' => $this->prodiIf->id,
                'kepala_lab_prodi_id' => $this->prodiIf->id,
                'nama_lab' => 'Laboratorium Jaringan',
            ])->assertSessionHas('status');

        $this->assertDatabaseHas('jabatan_dosen', [
            'dosen_id' => $this->dosen->id,
            'jenis' => JenisJabatan::KepalaLab->value,
            'prodi_id' => $this->prodiIf->id,
            'nama_lab' => 'Laboratorium Jaringan',
        ]);
    }

    public function test_validasi_nama_lab_menolak_input_kosong_atau_tidak_terdaftar_dan_menerima_lab_terdaftar(): void
    {
        // Nama lab kosong saat kepala_lab_prodi_id diisi -> gagal
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.kelola-akun.peran', $this->dosen), [
                'peran_kodes' => [PeranKode::Dosen->value],
                'dosen_prodi_id' => $this->prodiIf->id,
                'kepala_lab_prodi_id' => $this->prodiIf->id,
                'nama_lab' => '',
            ])->assertSessionHasErrors('nama_lab');

        // Nama lab tidak terdaftar -> gagal
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.kelola-akun.peran', $this->dosen), [
                'peran_kodes' => [PeranKode::Dosen->value],
                'dosen_prodi_id' => $this->prodiIf->id,
                'kepala_lab_prodi_id' => $this->prodiIf->id,
                'nama_lab' => 'Laboratorium Fiktif',
            ])->assertSessionHasErrors('nama_lab');

        // Nama lab terdaftar -> berhasil
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.kelola-akun.peran', $this->dosen), [
                'peran_kodes' => [PeranKode::Dosen->value],
                'dosen_prodi_id' => $this->prodiIf->id,
                'kepala_lab_prodi_id' => $this->prodiIf->id,
                'nama_lab' => 'Laboratorium Lanjut',
            ])->assertSessionHas('status');

        $this->assertDatabaseHas('jabatan_dosen', [
            'dosen_id' => $this->dosen->id,
            'jenis' => JenisJabatan::KepalaLab->value,
            'prodi_id' => $this->prodiIf->id,
            'nama_lab' => 'Laboratorium Lanjut',
        ]);
    }

    public function test_nilai_nama_lab_lama_tetap_dipertahankan_saat_mengedit_penugasan_lain(): void
    {
        JabatanDosen::create([
            'dosen_id' => $this->dosen->id,
            'jenis' => JenisJabatan::KepalaLab->value,
            'prodi_id' => $this->prodiIf->id,
            'nama_lab' => 'Lab Warisan Lama',
            'mulai' => now()->toDateString(),
            'ditetapkan_oleh' => $this->superAdmin->id,
        ]);

        $detailResp = $this->actingAs($this->superAdmin)
            ->get(route('dasbor.super-admin.kelola-akun.detail', $this->dosen));

        $detailResp->assertOk();
        $detailResp->assertSee('value="Lab Warisan Lama"', false);
        $detailResp->assertSee('Lab Warisan Lama (Tersimpan sebelumnya)');

        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.kelola-akun.peran', $this->dosen), [
                'peran_kodes' => [PeranKode::Dosen->value],
                'dosen_prodi_id' => $this->prodiIf->id,
                'is_pembimbing_akademik' => 1,
                'kepala_lab_prodi_id' => $this->prodiIf->id,
                'nama_lab' => 'Lab Warisan Lama',
            ])->assertSessionHas('status');

        $this->assertTrue((bool) $this->dosen->fresh()->profilDosen->is_pembimbing_akademik);
        $this->assertDatabaseHas('jabatan_dosen', [
            'dosen_id' => $this->dosen->id,
            'jenis' => JenisJabatan::KepalaLab->value,
            'nama_lab' => 'Lab Warisan Lama',
        ]);
    }
}
