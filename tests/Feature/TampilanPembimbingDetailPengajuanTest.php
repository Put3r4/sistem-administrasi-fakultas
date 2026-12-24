<?php

namespace Tests\Feature;

use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Enums\StatusRelasi;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\RelasiAkademik;
use App\Models\User;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TampilanPembimbingDetailPengajuanTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminFakultas;

    protected User $mahasiswa;

    protected User $dosen1;

    protected User $dosen2;

    protected Layanan $layanan06;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(LayananKatalogSeeder::class);

        $prodi = Prodi::firstOrFail();

        $this->adminFakultas = User::factory()->create([
            'name' => 'Admin Tata Usaha FRS',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->mahasiswa = User::factory()->create([
            'name' => 'Andi Pratama',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010099',
            'prodi_id' => $prodi->id,
            'angkatan' => '2022',
            'no_wa' => '081234567890',
        ]);

        // Dosen 1 dengan gelar terpisah pada ProfilDosen
        $this->dosen1 = User::factory()->create([
            'id' => 9101,
            'name' => 'Rina Kartika',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->dosen1->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->dosen1->id,
            'nidn' => '0815088801',
            'prodi_id' => $prodi->id,
            'gelar' => 'M.Kom.',
            'no_wa' => '081234560201',
        ]);

        // Dosen 2 dengan gelar sudah menyatu di nama akun dan juga terisi pada ProfilDosen (tidak boleh duplikat)
        $this->dosen2 = User::factory()->create([
            'id' => 9102,
            'name' => 'Dr. Budi Santoso, M.T.',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->dosen2->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->dosen2->id,
            'nidn' => '0821038902',
            'prodi_id' => $prodi->id,
            'gelar' => 'M.T.',
            'no_wa' => '081234560202',
        ]);

        $this->layanan06 = Layanan::where('kode', '06')->firstOrFail();
    }

    /**
     * Buat pengajuan layanan 06 dengan snapshot data formulir standar.
     *
     * @param  array<string, mixed>  $tambahanDataForm
     */
    protected function buatPengajuanPenelitian(array $tambahanDataForm = []): Pengajuan
    {
        $dataForm = array_merge([
            'judul_penelitian' => 'Analisis Sistem Informasi Akademik Terpadu',
            'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
            'pembimbing_1_id' => (string) $this->dosen1->id,
            'pembimbing_2_id' => (string) $this->dosen2->id,
            'jabatan_tujuan' => 'Kepala Dinas Kominfo',
            'nama_instansi' => 'Dinas Kominfo Kabupaten Sumbawa',
            'alamat_instansi' => 'Jl. Merdeka No. 1 Sumbawa',
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2027-01-10',
        ], $tambahanDataForm);

        return Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan06->id,
            'status' => StatusPengajuan::Diajukan,
            'nomor_tiket' => 'FRS-2026-009901',
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Andi Pratama',
                    'nim' => '2201010099',
                    'prodi' => 'Informatika',
                    'semester' => 'Semester 7',
                    'tahun_akademik' => 'Ganjil 2026/2027',
                    'kontak_cetak' => '0812-3456-7890',
                ],
                'data_form' => $dataForm,
            ],
        ]);
    }

    public function test_periksa_berkas_admin_menampilkan_nama_dosen_pembimbing_bukan_id(): void
    {
        $pengajuan = $this->buatPengajuanPenelitian();

        $response = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));

        $response->assertOk();

        // Label bersih tanpa "id" atau "(Opsional)"
        $response->assertSeeText('Dosen Pembimbing Tugas Akhir:');
        $response->assertSeeText('Dosen Pembimbing 2:');
        $response->assertDontSeeText('pembimbing 1 id');
        $response->assertDontSeeText('pembimbing 2 id');

        // Nama dosen tampil tanpa duplikasi gelar, tanpa NIDN, dan tanpa angka ID dosen
        $response->assertSeeText('Rina Kartika, M.Kom.');
        $response->assertSeeText('Dr. Budi Santoso, M.T.');
        $response->assertDontSeeText('Dr. Budi Santoso, M.T., M.T.');
        $response->assertDontSeeText('0815088801');
        $response->assertDontSeeText('0821038902');
        $response->assertDontSeeText((string) $this->dosen1->id);
        $response->assertDontSeeText((string) $this->dosen2->id);
    }

    public function test_periksa_berkas_admin_menampilkan_tanda_strip_jika_pembimbing_2_kosong(): void
    {
        $pengajuan = $this->buatPengajuanPenelitian([
            'pembimbing_2_id' => null,
        ]);

        $response = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));

        $response->assertOk();
        $response->assertSeeText('Dosen Pembimbing Tugas Akhir:');
        $response->assertSeeText('Rina Kartika, M.Kom.');
        $response->assertSeeText('Dosen Pembimbing 2:');
        $response->assertDontSeeText('pembimbing 2 id');

        $rincian = collect($pengajuan->rincianFormUntukTampilan())->keyBy('kunci');
        $this->assertSame('Dosen Pembimbing 2', $rincian->get('pembimbing_2_id')['label']);
        $this->assertSame('-', $rincian->get('pembimbing_2_id')['nilai']);
    }

    public function test_detail_pengajuan_mahasiswa_menampilkan_nama_dosen_pembimbing_bukan_id(): void
    {
        $pengajuan = $this->buatPengajuanPenelitian();

        $response = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id));

        $response->assertOk();
        $response->assertSeeText('Dosen Pembimbing Tugas Akhir:');
        $response->assertSeeText('Dosen Pembimbing 2:');
        $response->assertSeeText('Rina Kartika, M.Kom.');
        $response->assertSeeText('Dr. Budi Santoso, M.T.');
        $response->assertDontSeeText('pembimbing 1 id');
        $response->assertDontSeeText('pembimbing 2 id');
        $response->assertDontSeeText((string) $this->dosen1->id);
        $response->assertDontSeeText((string) $this->dosen2->id);
    }

    public function test_detail_peninjauan_dosen_menampilkan_nama_dosen_pembimbing_bukan_id(): void
    {
        RelasiAkademik::create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisRelasi::Pembimbing1,
            'status' => StatusRelasi::Dikonfirmasi,
            'diajukan_oleh' => $this->mahasiswa->id,
            'dikonfirmasi_pada' => now(),
            'mulai' => now()->toDateString(),
        ]);

        $pengajuan = $this->buatPengajuanPenelitian();

        $response = $this->actingAs($this->dosen1)
            ->get(route('dasbor.dosen.tugas.pengajuan.show', $pengajuan->id));

        $response->assertOk();
        $response->assertSeeText('Dosen Pembimbing Tugas Akhir');
        $response->assertSeeText('Dosen Pembimbing 2');
        $response->assertSeeText('Rina Kartika, M.Kom.');
        $response->assertSeeText('Dr. Budi Santoso, M.T.');
        $response->assertDontSeeText('pembimbing 1 id');
        $response->assertDontSeeText('pembimbing 2 id');
        $response->assertDontSeeText((string) $this->dosen1->id);
        $response->assertDontSeeText((string) $this->dosen2->id);
    }
}
