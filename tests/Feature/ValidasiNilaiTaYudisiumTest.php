<?php

namespace Tests\Feature;

use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Models\KolomLayanan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Services\PengajuanService;
use Database\Seeders\LayananKatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ValidasiNilaiTaYudisiumTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LayananKatalogSeeder::class);
    }

    public function test_pilihan_nilai_ta_hanya_sampai_b(): void
    {
        $kolom = KolomLayanan::query()
            ->whereHas('layanan', fn ($q) => $q->where('kode', '15_16'))
            ->where('nama_kolom', 'nilai_ta')
            ->firstOrFail();

        $this->assertSame(['A', 'A-', 'B+', 'B'], $kolom->opsiPilihan());

        $halaman = $this->actingAs($this->buatMahasiswa())
            ->get(route('dasbor.mahasiswa.ajukan.buat', $kolom->layanan->slug));

        $halaman->assertOk();
        $halaman->assertSee('Nilai Tugas Akhir / Skripsi');
        $halaman->assertSee('value="B"', false);
        $halaman->assertDontSee('value="B-"', false);
        $halaman->assertDontSee('value="C+"', false);
        $halaman->assertDontSee('value="C"', false);
    }

    public function test_nilai_ta_di_bawah_b_ditolak_dan_b_diterima_pada_validasi_kolom(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $dosenPa = $this->buatDosenAktif();
        $pembimbing = $this->buatDosenAktif();
        $penguji1 = $this->buatDosenAktif();
        $penguji2 = $this->buatDosenAktif();

        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $layanan = Layanan::query()->where('kode', '15_16')->firstOrFail();
        $isianDasar = [
            'dosen_pa_id' => $dosenPa->id,
            'judul_skripsi' => 'Judul Skripsi Uji Batas Nilai TA',
            'judul_skripsi_en' => 'Thesis Title for TA Grade Boundary',
            'pembimbing_nama' => $pembimbing->id,
            'penguji_1_nama' => $penguji1->id,
            'penguji_2_nama' => $penguji2->id,
            'ukuran_toga' => 'L',
            'no_hp' => '081234567890',
        ];

        foreach (['B-', 'C+', 'C', 'D', 'E'] as $nilaiDitolak) {
            $pengajuan = Pengajuan::create([
                'user_id' => $mahasiswa->id,
                'layanan_id' => $layanan->id,
                'status' => StatusPengajuan::Draf,
                'snapshot_data' => ['data_form' => []],
            ]);

            try {
                app(PengajuanService::class)->ajukan($pengajuan, $isianDasar + ['nilai_ta' => $nilaiDitolak]);
                $this->fail("Nilai TA {$nilaiDitolak} seharusnya ditolak.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('nilai_ta', $e->errors());
            }
        }

        $pengajuanB = Pengajuan::create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Draf,
            'snapshot_data' => ['data_form' => []],
        ]);

        try {
            app(PengajuanService::class)->ajukan($pengajuanB, $isianDasar + ['nilai_ta' => 'B']);
            $this->fail('Seharusnya gagal karena berkas belum lengkap, bukan karena nilai TA.');
        } catch (ValidationException $e) {
            $this->assertArrayNotHasKey('nilai_ta', $e->errors());
        }
    }

    private function buatMahasiswa(): User
    {
        $mahasiswa = User::factory()->create();
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create(['user_id' => $mahasiswa->id]);

        return $mahasiswa;
    }

    private function buatDosenAktif(): User
    {
        $dosen = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $dosen->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::factory()->create(['user_id' => $dosen->id]);

        return $dosen;
    }
}
