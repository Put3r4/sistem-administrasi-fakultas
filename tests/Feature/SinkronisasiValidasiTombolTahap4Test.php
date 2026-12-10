<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\JenisPrestasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPrestasi;
use App\Enums\TingkatPrestasi;
use App\Models\JabatanDosen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PrestasiMahasiswa;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Services\BerkasService;
use Database\Seeders\AkunSuperAdminSeeder;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SinkronisasiValidasiTombolTahap4Test extends TestCase
{
    use RefreshDatabase;

    protected Prodi $prodi;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $dekan;

    protected User $dosenKalab;

    protected User $mahasiswa;

    protected Layanan $layanan09;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Notification::fake();

        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
            RuanganSeeder::class,
            AkunSuperAdminSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->prodi = Prodi::where('kode', 'IF')->firstOrFail();
        $this->superAdmin = User::where('email', 'superadmin@frs.test')->firstOrFail();

        $this->adminFakultas = User::factory()->create([
            'nama' => 'Admin Fakultas Tahap 4',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->dekan = User::factory()->create([
            'nama' => 'Dekan Tahap 4',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $this->dekan->id,
            'nip_nidn' => '197001011999011001',
            'jabatan_struktural' => 'Dekan',
            'no_wa' => '081234567890',
        ]);

        $this->dosenKalab = User::factory()->create([
            'nama' => 'Dosen Kalab Tahap 4',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->dosenKalab->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->dosenKalab->id,
            'nidn' => '0899887766',
            'prodi_id' => $this->prodi->id,
            'no_wa' => '081234567891',
        ]);
        JabatanDosen::create([
            'dosen_id' => $this->dosenKalab->id,
            'jenis' => JenisJabatan::KepalaLab,
            'prodi_id' => $this->prodi->id,
            'nama_lab' => 'Lab Rekayasa Perangkat Lunak',
            'mulai' => now()->subMonth()->toDateString(),
            'ditetapkan_oleh' => $this->superAdmin->id,
        ]);

        $this->mahasiswa = User::factory()->create([
            'nama' => 'Mahasiswa Tahap 4',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodi->id,
            'nim' => '2410550444',
            'angkatan' => '2024',
            'no_wa' => '081234567892',
        ]);

        $this->layanan09 = Layanan::where('kode', '09')->firstOrFail();
    }

    public function test_master_data_dan_kelola_akun_merender_tombol_submit_tunggal_dan_validasi_alasan(): void
    {
        $this->actingAs($this->superAdmin);

        $rutesMasterData = [
            route('dasbor.super-admin.master-data.prodi'),
            route('dasbor.super-admin.master-data.ruangan'),
            route('dasbor.super-admin.master-data.kategori'),
            route('dasbor.super-admin.master-data.inventaris'),
        ];

        foreach ($rutesMasterData as $url) {
            $res = $this->get($url);
            $res->assertStatus(200);
            $html = $res->getContent();
            $this->assertStringContainsString('type="submit"', $html);
            $this->assertDoesNotMatchRegularExpression('/<button\b[^>]*\btype="[^"]+"[^>]*\btype="[^"]+"[^>]*>/', $html);
        }

        $resDetailAkun = $this->get(route('dasbor.super-admin.kelola-akun.detail', $this->mahasiswa->id));
        $resDetailAkun->assertStatus(200);
        $htmlAkun = $resDetailAkun->getContent();

        $this->assertDoesNotMatchRegularExpression('/<button\b[^>]*\btype="[^"]+"[^>]*\btype="[^"]+"[^>]*>/', $htmlAkun);
        $this->assertStringContainsString('bg-[#1E6B37]', $htmlAkun);
        $this->assertGreaterThanOrEqual(5, substr_count($htmlAkun, 'minlength="5"'));
        $this->assertGreaterThanOrEqual(5, substr_count($htmlAkun, 'maxlength="500"'));
    }

    public function test_halaman_relasi_jabatan_dokumen_prestasi_sarpras_lab_sinkron_validasi_min_lima(): void
    {
        // 1. Konfirmasi Relasi & Mahasiswa Bimbingan (Dosen)
        $resKonfirmasi = $this->actingAs($this->dosenKalab)->get(route('dasbor.dosen.konfirmasi-relasi'));
        $resKonfirmasi->assertStatus(200);
        $resKonfirmasi->assertSee('minlength="5"', false);
        $resKonfirmasi->assertSee('(tolakModal.alasan_penolakan || \'\').trim().length < 5', false);

        $resBimbingan = $this->actingAs($this->dosenKalab)->get(route('dasbor.dosen.mahasiswa-bimbingan'));
        $resBimbingan->assertStatus(200);
        $resBimbingan->assertSee('minlength="5"', false);
        $resBimbingan->assertSee('(akhiriModal.alasan || \'\').trim().length < 5', false);

        // 2. Jabatan Dosen (Super Admin)
        $resJabatan = $this->actingAs($this->superAdmin)->get(route('dasbor.super-admin.jabatan-dosen'));
        $resJabatan->assertStatus(200);
        $resJabatan->assertSee('minlength="5"', false);
        $resJabatan->assertSee('(gantiModal.alasan || \'\').trim().length < 5', false);
        $resJabatan->assertSee('(akhiriModal.alasan || \'\').trim().length < 5', false);

        // 3. Arsip Dokumen Dekan
        $resDokDekan = $this->actingAs($this->dekan)->get(route('dasbor.dekan.dokumen-terbit'));
        $resDokDekan->assertStatus(200);
        $resDokDekan->assertSee('minlength="5"', false);
        $resDokDekan->assertSee('maxlength="1000"', false);

        // 4. Prestasi Admin
        $fileSertifikat = UploadedFile::fake()->create('sertifikat.pdf', 300, 'application/pdf');
        $berkas = app(BerkasService::class)->simpanBerkasPrestasi($fileSertifikat, 'sertifikat', $this->mahasiswa);
        $prestasi = PrestasiMahasiswa::create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodi->id,
            'nama_kompetisi' => 'Kompetisi Sains Nasional',
            'jenis_prestasi' => JenisPrestasi::Akademik,
            'tingkat_prestasi' => TingkatPrestasi::Nasional,
            'capaian' => 'Juara 2',
            'nama_kegiatan' => 'Kompetisi Sains Nasional 2026',
            'tanggal_kompetisi' => '2026-07-01',
            'status' => StatusPrestasi::Disetujui,
            'berkas_sertifikat_id' => $berkas->id,
        ]);

        $resPrestasiAdmin = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.prestasi.show', $prestasi->id));
        $resPrestasiAdmin->assertStatus(200);
        $this->assertGreaterThanOrEqual(2, substr_count($resPrestasiAdmin->getContent(), 'minlength="5"'));
        $this->assertGreaterThanOrEqual(2, substr_count($resPrestasiAdmin->getContent(), 'maxlength="1000"'));

        // 5. Sarpras Admin & Laboratorium Kalab
        $resSarpras = $this->actingAs($this->adminFakultas)->get(route('dasbor.admin-fakultas.sarpras'));
        $resSarpras->assertStatus(200);
        $resSarpras->assertSee('minlength="5"', false);
        $resSarpras->assertSee('maxlength="500"', false);
        $resSarpras->assertSee(':disabled="alasanTolak.trim().length < 5"', false);

        $resLab = $this->actingAs($this->dosenKalab)->get(route('dasbor.dosen.laboratorium'));
        $resLab->assertStatus(200);
        $resLab->assertSee('minlength="5"', false);
        $resLab->assertSee('maxlength="500"', false);
        $resLab->assertSee(':disabled="alasanTolak.trim().length < 5"', false);
    }

    public function test_detail_antrean_admin_fakultas_merender_minlength_tiga_pada_tolak(): void
    {
        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'FRS-2026-000444',
            'diproses_oleh' => $this->adminFakultas->id,
        ]);

        $resAntrean = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));

        $resAntrean->assertStatus(200);
        $html = $resAntrean->getContent();
        $resAntrean->assertSee('Kembalikan untuk Revisi', false);
        $resAntrean->assertSee('name="alasan_penolakan"', false);
        $resAntrean->assertSee('maxlength="1000"', false);
        $resAntrean->assertSee('Opsional — catatan per berkas digabung otomatis', false);
        $this->assertStringNotContainsString('minlength="3"', $html);
        $resAntrean->assertDontSee('Minta Revisi ke Pemohon');
        $resAntrean->assertDontSee('minlength="3"', false);
    }
}
