<?php

namespace Tests\Feature;

use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Models\Layanan;
use App\Models\PendaftaranYudisium;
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

class ValidasiDosenSalingEksklusifTest extends TestCase
{
    use RefreshDatabase;

    public function test_pembimbing_1_tidak_boleh_sama_dengan_pembimbing_2(): void
    {
        $this->seed(LayananKatalogSeeder::class);

        $mahasiswa = User::factory()->create();
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        $dosen = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $dosen->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::factory()->create(['user_id' => $dosen->id]);

        $layanan = Layanan::query()->where('kode', '06')->firstOrFail();
        $pengajuan = Pengajuan::create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Draf,
            'snapshot_data' => ['data_form' => []],
        ]);

        try {
            app(PengajuanService::class)->ajukan($pengajuan, [
                'judul_penelitian' => 'Judul Penelitian Uji Validasi Dosen',
                'rincian_data' => 'Data observasi lapangan dan wawancara.',
                'pembimbing_1_id' => $dosen->id,
                'pembimbing_2_id' => $dosen->id,
                'nama_instansi' => 'Instansi Uji',
                'alamat_instansi' => 'Sumbawa',
                'tanggal_mulai' => now()->toDateString(),
                'tanggal_selesai' => now()->addMonth()->toDateString(),
            ]);
            $this->fail('Seharusnya ValidationException dilempar.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('pembimbing_2_id', $e->errors());
        }
    }

    public function test_pembimbing_tidak_boleh_sama_dengan_penguji_pada_yudisium(): void
    {
        $this->seed(LayananKatalogSeeder::class);

        $mahasiswa = User::factory()->create();
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create(['user_id' => $mahasiswa->id]);

        $dosenPa = $this->buatDosenAktif();
        $dosenGanda = $this->buatDosenAktif();
        $dosenPenguji2 = $this->buatDosenAktif();

        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $layanan = Layanan::query()->where('kode', '15_16')->firstOrFail();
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
            'judul_skripsi' => 'Judul Skripsi Uji Saling Eksklusif Dosen',
        ]);

        try {
            app(PengajuanService::class)->ajukan($pengajuan->fresh(['yudisium', 'layanan']), [
                'dosen_pa_id' => $dosenPa->id,
                'judul_skripsi' => 'Judul Skripsi Uji Saling Eksklusif Dosen',
                'judul_skripsi_en' => 'Thesis Title for Mutual Exclusion Validation',
                'pembimbing_nama' => $dosenGanda->id,
                'penguji_1_nama' => $dosenGanda->id,
                'penguji_2_nama' => $dosenPenguji2->id,
                'nilai_ta' => '3.50',
                'ukuran_toga' => 'L',
                'no_hp' => '081234567890',
            ]);
            $this->fail('Seharusnya ValidationException dilempar.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('penguji_1_nama', $e->errors());
            $this->assertStringContainsString('tidak boleh sama', $e->errors()['penguji_1_nama'][0]);
        }
    }

    public function test_dosen_pa_boleh_sama_dengan_pembimbing_pada_yudisium(): void
    {
        $this->seed(LayananKatalogSeeder::class);

        $mahasiswa = User::factory()->create();
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create(['user_id' => $mahasiswa->id]);

        $dosenPaSekaligusPembimbing = $this->buatDosenAktif();
        $penguji1 = $this->buatDosenAktif();
        $penguji2 = $this->buatDosenAktif();

        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosenPaSekaligusPembimbing->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $layanan = Layanan::query()->where('kode', '15_16')->firstOrFail();
        $pengajuan = Pengajuan::create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Draf,
            'snapshot_data' => ['data_form' => []],
        ]);
        PendaftaranYudisium::query()->create([
            'pengajuan_id' => $pengajuan->id,
            'dosen_pa_id' => $dosenPaSekaligusPembimbing->id,
            'tahap' => TahapYudisium::SiapDiajukan,
            'judul_skripsi' => 'Judul Skripsi Uji PA Bebas dari Eksklusif',
        ]);

        try {
            app(PengajuanService::class)->ajukan($pengajuan->fresh(['yudisium', 'layanan']), [
                'dosen_pa_id' => $dosenPaSekaligusPembimbing->id,
                'judul_skripsi' => 'Judul Skripsi Uji PA Bebas dari Eksklusif',
                'judul_skripsi_en' => 'Thesis Title for Academic Advisor Exemption',
                'pembimbing_nama' => $dosenPaSekaligusPembimbing->id,
                'penguji_1_nama' => $penguji1->id,
                'penguji_2_nama' => $penguji2->id,
                'nilai_ta' => '3.25',
                'ukuran_toga' => 'M',
                'no_hp' => '081298765432',
            ]);
            $this->fail('Seharusnya ValidationException dilempar karena berkas belum lengkap.');
        } catch (ValidationException $e) {
            foreach ($e->errors() as $pesanList) {
                foreach ($pesanList as $pesan) {
                    $this->assertStringNotContainsString(
                        'tidak boleh sama',
                        $pesan,
                        'Dosen PA tidak boleh ikut aturan saling eksklusif pembimbing/penguji.'
                    );
                }
            }
        }
    }

    public function test_kaprodi_dan_sekprodi_tidak_boleh_orang_sama(): void
    {
        $this->seed(LayananKatalogSeeder::class);

        $mahasiswa = User::factory()->create();
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        $dosenPembimbing = $this->buatDosenAktif();
        $dosenGanda = $this->buatDosenAktif();

        $layanan = Layanan::query()->where('kode', '06')->firstOrFail();
        $pengajuan = Pengajuan::create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Draf,
            'snapshot_data' => ['data_form' => []],
        ]);

        try {
            app(PengajuanService::class)->ajukan($pengajuan, [
                'judul_penelitian' => 'Judul Penelitian Uji Kaprodi Sekprodi',
                'rincian_data' => 'Data observasi lapangan dan wawancara.',
                'pembimbing_1_id' => $dosenPembimbing->id,
                'nama_instansi' => 'Instansi Uji',
                'alamat_instansi' => 'Sumbawa',
                'tanggal_mulai' => now()->toDateString(),
                'tanggal_selesai' => now()->addMonth()->toDateString(),
                'kaprodi_id' => $dosenGanda->id,
                'sekprodi_id' => $dosenGanda->id,
            ]);
            $this->fail('Seharusnya ValidationException dilempar.');
        } catch (ValidationException $e) {
            $this->assertTrue(
                isset($e->errors()['sekprodi_id']) || isset($e->errors()['kaprodi_id']),
                'Kaprodi dan Sekprodi orang yang sama harus ditolak.'
            );
        }
    }

    protected function buatDosenAktif(): User
    {
        $dosen = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $dosen->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::factory()->create(['user_id' => $dosen->id]);

        return $dosen;
    }
}
