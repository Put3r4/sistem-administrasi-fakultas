<?php

namespace Tests\Feature;

use App\Enums\JenisRelasi;
use App\Enums\TahapYudisium;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Services\YudisiumService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class YudisiumMenuInteraktifTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PeranSeeder::class, LayananKatalogSeeder::class]);
    }

    public function test_fase_isi_data_menampilkan_form_aktif_bukan_disabled(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $pa = User::factory()->dosen()->create();
        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $pa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $halaman = $this->actingAs($mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.yudisium'));

        $halaman->assertOk();
        $halaman->assertDontSee('Isi data yudisium di sini', false);
        $halaman->assertSee('Kirim ke Dosen PA');
        $this->assertMatchesRegularExpression(
            '/<textarea[^>]*id="judul_skripsi"[^>]*>/',
            $halaman->getContent()
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<textarea[^>]*id="judul_skripsi"[^>]*\bdisabled\b/',
            $halaman->getContent()
        );
        $halaman->assertSee(route('dasbor.mahasiswa.yudisium.kirim'), false);
    }

    public function test_fase_verifikasi_pa_mengunci_form_dan_menjelaskan_status(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $pa = User::factory()->dosen()->create();
        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $pa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $layanan = Layanan::query()->where('kode', YudisiumService::KODE_LAYANAN_YUDISIUM)->firstOrFail();
        $pengajuan = Pengajuan::factory()->draf()->create([
            'layanan_id' => $layanan->id,
            'user_id' => $mahasiswa->id,
        ]);
        app(YudisiumService::class)->daftarkanYudisium($pengajuan, [
            'judul_skripsi' => 'Judul Skripsi Menunggu Verifikasi PA',
            'judul_skripsi_en' => 'Waiting Thesis Title For Advisor',
            'nilai_ta' => '3.50',
            'ukuran_toga' => 'L',
            'pembimbing_nama' => $pa->id,
            'penguji_1_nama' => User::factory()->dosen()->create()->id,
            'penguji_2_nama' => User::factory()->dosen()->create()->id,
        ], $mahasiswa);
        $pengajuan->fresh('yudisium')->yudisium->update([
            'tahap' => TahapYudisium::VerifikasiPa,
            'status_pa' => 'Menunggu',
        ]);

        $halaman = $this->actingAs($mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.yudisium'));

        $halaman->assertOk();
        $halaman->assertDontSee('Menunggu checklist Surat Persetujuan Yudisium', false);
        $halaman->assertSee('Ringkasan data terkirim');
        $halaman->assertSee('Judul Skripsi Menunggu Verifikasi PA');
        $halaman->assertDontSee('Kirim ke Dosen PA');
        $halaman->assertDontSee('name="judul_skripsi"', false);
        $halaman->assertSee('Isian dan unggah berkas dikunci', false);
    }
}
