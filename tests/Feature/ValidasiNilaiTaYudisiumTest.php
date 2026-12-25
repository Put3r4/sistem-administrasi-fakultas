<?php

namespace Tests\Feature;

use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Enums\TipeKolom;
use App\Models\KolomLayanan;
use App\Models\Layanan;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Services\PengajuanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ValidasiNilaiTaYudisiumTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            PeranSeeder::class,
            LayananKatalogSeeder::class,
        ]);
    }

    public function test_kolom_nilai_ta_angka_2_sampai_4_dua_desimal(): void
    {
        $kolom = KolomLayanan::query()
            ->whereHas('layanan', fn ($q) => $q->where('kode', '15_16'))
            ->where('nama_kolom', 'nilai_ta')
            ->firstOrFail();

        $this->assertSame(TipeKolom::Teks, $kolom->tipe_kolom);
        $this->assertSame('Nilai Tugas Akhir', $kolom->label);
        $this->assertSame([], $kolom->opsiPilihan());

        $this->assertNull(KolomLayanan::pesanGalatIpk('2.00', 'Nilai Tugas Akhir', 2.0, 4.0));
        $this->assertNull(KolomLayanan::pesanGalatIpk('3.75', 'Nilai Tugas Akhir', 2.0, 4.0));
        $this->assertNull(KolomLayanan::pesanGalatIpk('4.00', 'Nilai Tugas Akhir', 2.0, 4.0));
        $this->assertNotNull(KolomLayanan::pesanGalatIpk('1.99', 'Nilai Tugas Akhir', 2.0, 4.0));
        $this->assertNotNull(KolomLayanan::pesanGalatIpk('4.01', 'Nilai Tugas Akhir', 2.0, 4.0));
        $this->assertNotNull(KolomLayanan::pesanGalatIpk('3,75', 'Nilai Tugas Akhir', 2.0, 4.0));
        $this->assertNotNull(KolomLayanan::pesanGalatIpk('3.123', 'Nilai Tugas Akhir', 2.0, 4.0));

        $halaman = $this->actingAs($this->buatMahasiswa())
            ->get(route('dasbor.mahasiswa.yudisium'));

        $halaman->assertOk();
        $halaman->assertSee('Nilai Tugas Akhir');
        $halaman->assertDontSee('value="B"', false);
    }

    public function test_nilai_ta_di_luar_rentang_ditolak_dan_angka_sah_lolos_validasi_kolom(): void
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
            'judul_skripsi' => 'Judul Skripsi Uji Batas Nilai Tugas Akhir',
            'judul_skripsi_en' => 'Thesis Title for Final Grade Boundary',
            'pembimbing_nama' => $pembimbing->id,
            'penguji_1_nama' => $penguji1->id,
            'penguji_2_nama' => $penguji2->id,
            'ukuran_toga' => 'L',
            'no_hp' => '081234567890',
        ];

        foreach (['1.99', '4.01', 'A', 'B+', '3,50', '3.123'] as $nilaiDitolak) {
            $pengajuan = Pengajuan::create([
                'user_id' => $mahasiswa->id,
                'layanan_id' => $layanan->id,
                'status' => StatusPengajuan::Draf,
                'snapshot_data' => ['data_form' => []],
            ]);
            PendaftaranYudisium::query()->create([
                'pengajuan_id' => $pengajuan->id,
                'dosen_pa_id' => $dosenPa->id,
                'tahap' => TahapYudisium::SiapDiajukan,
                'judul_skripsi' => $isianDasar['judul_skripsi'],
            ]);

            try {
                app(PengajuanService::class)->ajukan($pengajuan->fresh(['yudisium', 'layanan']), $isianDasar + ['nilai_ta' => $nilaiDitolak]);
                $this->fail("Nilai Tugas Akhir {$nilaiDitolak} seharusnya ditolak.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('nilai_ta', $e->errors());
            }
        }

        $pengajuanSah = Pengajuan::create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Draf,
            'snapshot_data' => ['data_form' => []],
        ]);
        PendaftaranYudisium::query()->create([
            'pengajuan_id' => $pengajuanSah->id,
            'dosen_pa_id' => $dosenPa->id,
            'tahap' => TahapYudisium::SiapDiajukan,
            'judul_skripsi' => $isianDasar['judul_skripsi'],
        ]);

        try {
            app(PengajuanService::class)->ajukan($pengajuanSah->fresh(['yudisium', 'layanan']), $isianDasar + ['nilai_ta' => '3.50']);
            $this->fail('Seharusnya gagal karena berkas belum lengkap, bukan karena nilai tugas akhir.');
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
