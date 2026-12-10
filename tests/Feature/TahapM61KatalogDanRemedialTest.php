<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Models\Berkas;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use App\Services\PengajuanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TahapM61KatalogDanRemedialTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(PeranSeeder::class);
        $this->seed(LayananKatalogSeeder::class);

        $this->mahasiswa = User::factory()->create([
            'name' => 'Fajar Pratama',
            'email' => 'fajar@mhs.uts.ac.id',
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010099',
            'angkatan' => '2022',
            'no_wa' => '081234567899',
        ]);
    }

    /**
     * Memastikan layanan Semester Pendek tidak lagi dapat diakses (404/403).
     */
    public function test_layanan_semester_pendek_tidak_dapat_diakses(): void
    {
        $this->actingAs($this->mahasiswa);

        // Jika rute memakai slug semester-pendek yang tidak ada di DB, harus 404
        $response = $this->get('/dasbor/mahasiswa/ajukan/semester-pendek');
        $this->assertTrue(in_array($response->status(), [403, 404], true));

        // Jika ada record nonaktif di DB dengan slug semester-pendek, tetap harus 403 atau 404
        $layananNonaktif = Layanan::firstOrCreate(
            ['slug' => 'semester-pendek-nonaktif'],
            [
                'kode' => '18',
                'nama' => 'Semester Pendek Nonaktif',
                'kelompok' => 'akademik',
                'is_active' => false,
            ]
        );

        $response2 = $this->get("/dasbor/mahasiswa/ajukan/{$layananNonaktif->slug}");
        $this->assertSame(403, $response2->status());
    }

    /**
     * Memastikan 3 kartu mandiri surat mahasiswa aktif dan dapat diajukan secara independen.
     */
    public function test_3_kartu_mandiri_surat_mahasiswa_aktif_dan_dapat_diajukan(): void
    {
        $this->actingAs($this->mahasiswa);

        $slugs = [
            'surat-permohonan-data-penelitian',
            'surat-izin-kunjungan-industri',
            'surat-rekomendasi-prodi',
        ];

        foreach ($slugs as $slug) {
            $layanan = Layanan::where('slug', $slug)->first();
            $this->assertNotNull($layanan, "Layanan dengan slug '{$slug}' harus terdaftar.");
            $this->assertTrue($layanan->is_active, "Layanan '{$slug}' harus aktif.");

            // Halaman form pengajuan dapat diakses
            $response = $this->get("/dasbor/mahasiswa/ajukan/{$slug}");
            $response->assertStatus(200);
            $response->assertSee($layanan->nama);

            if ($slug === 'surat-rekomendasi-prodi') {
                $response->assertSee('Berkas Pendukung Rekomendasi (Opsional)');
                $response->assertSee('Pamflet, brosur, undangan, atau bukti sejenis yang menjelaskan keperluan surat');
            }
        }

        // Ajukan surat permohonan data penelitian secara independen
        $layananPenelitian = Layanan::where('slug', 'surat-permohonan-data-penelitian')->first();
        $responsePenelitian = $this->post("/dasbor/mahasiswa/ajukan/{$layananPenelitian->slug}/kirim", [
            'judul_penelitian' => 'Analisis Kinerja Algoritma Deep Learning',
            'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
            'instansi_tujuan' => 'PT Teknologi Masa Depan',
            'alamat_instansi' => 'Jl. Pendidikan No. 1 Sumbawa',
            'rincian_data' => 'Data log server 2025-2026',
        ]);

        $responsePenelitian->assertRedirect();
        $pengajuan = Pengajuan::where('user_id', $this->mahasiswa->id)
            ->where('layanan_id', $layananPenelitian->id)
            ->first();

        $this->assertNotNull($pengajuan);
        $this->assertNotNull($pengajuan->nomor_tiket);
        $this->assertSame('PT Teknologi Masa Depan', $pengajuan->snapshot_data['data_form']['instansi_tujuan']);
    }

    /**
     * Memastikan validasi pendaftaran remedial: penolakan jika SKS > 9 atau nilai lama bukan B- s.d. E.
     */
    public function test_validasi_pendaftaran_remedial_batas_sks_dan_nilai_lama(): void
    {
        $this->actingAs($this->mahasiswa);
        $layananRemedial = Layanan::where('slug', 'remedial')->firstOrFail();
        $this->assertTrue($layananRemedial->is_active);

        $syaratFormulir = $layananRemedial->persyaratan()->where('kode_slot', 'remedial_formulir')->firstOrFail();
        $syaratBayar = $layananRemedial->persyaratan()->where('kode_slot', 'remedial_bukti_bayar')->firstOrFail();

        // Buat pengajuan draf
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layananRemedial->id,
            'status' => StatusPengajuan::Draf,
        ]);

        // Lampirkan berkas wajib
        Berkas::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratFormulir->id,
            'jenis' => JenisBerkas::Persyaratan->value,
            'path_privat' => 'berkas/formulir.pdf',
            'nama_asli' => 'formulir.pdf',
            'mime' => 'application/pdf',
            'ukuran' => 1024,
            'hash_sha256' => hash('sha256', 'formulir'),
            'diunggah_oleh' => $this->mahasiswa->id,
            'aktif' => true,
        ]);

        Berkas::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratBayar->id,
            'jenis' => JenisBerkas::Persyaratan->value,
            'path_privat' => 'berkas/struk.png',
            'nama_asli' => 'struk.png',
            'mime' => 'image/png',
            'ukuran' => 2048,
            'hash_sha256' => hash('sha256', 'struk'),
            'diunggah_oleh' => $this->mahasiswa->id,
            'aktif' => true,
        ]);

        $pengajuanService = app(PengajuanService::class);

        // Kasus 1: SKS kumulatif melebihi batas 9 SKS (misal 10 SKS)
        try {
            $pengajuanService->ajukan($pengajuan, [
                'semester_aktif' => '5',
                'total_sks' => 10,
                'mata_kuliah' => [
                    ['kode_mk' => 'IF101', 'nama_mk' => 'Algoritma', 'sks' => 4, 'nilai_lama' => 'D', 'dosen_pengampu' => 'Dosen A'],
                    ['kode_mk' => 'IF102', 'nama_mk' => 'Basis Data', 'sks' => 3, 'nilai_lama' => 'C', 'dosen_pengampu' => 'Dosen B'],
                    ['kode_mk' => 'IF103', 'nama_mk' => 'Pemrograman Web', 'sks' => 3, 'nilai_lama' => 'C+', 'dosen_pengampu' => 'Dosen C'],
                ],
            ]);
            $this->fail('Harus gagal validasi karena SKS > 9.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('total_sks', $e->errors());
        }

        // Kasus 2: Nilai lama bukan B- s.d. E (misal dapat nilai A tapi mau remedial)
        try {
            $pengajuanService->ajukan($pengajuan, [
                'semester_aktif' => '5',
                'mata_kuliah' => [
                    ['kode_mk' => 'IF101', 'nama_mk' => 'Algoritma', 'sks' => 3, 'nilai_lama' => 'A', 'dosen_pengampu' => 'Dosen A'],
                ],
            ]);
            $this->fail('Harus gagal validasi karena nilai lama A tidak boleh diremedial.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('mata_kuliah_0_nilai', $e->errors());
        }
    }

    /**
     * Memastikan kalkulasi nominal bayar remedial tepat (misal 6 SKS = Rp 450.000).
     */
    public function test_kalkulasi_otomatis_nominal_bayar_remedial(): void
    {
        $this->assertSame(450000, PengajuanService::hitungBiayaRemedial(6));
        $this->assertSame(225000, PengajuanService::hitungBiayaRemedial(3));
        $this->assertSame(675000, PengajuanService::hitungBiayaRemedial(9));

        $this->actingAs($this->mahasiswa);
        $layananRemedial = Layanan::where('slug', 'remedial')->firstOrFail();

        $syaratFormulir = $layananRemedial->persyaratan()->where('kode_slot', 'remedial_formulir')->firstOrFail();
        $syaratBayar = $layananRemedial->persyaratan()->where('kode_slot', 'remedial_bukti_bayar')->firstOrFail();

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layananRemedial->id,
            'status' => StatusPengajuan::Draf,
        ]);

        Berkas::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratFormulir->id,
            'jenis' => JenisBerkas::Persyaratan->value,
            'path_privat' => 'berkas/formulir.pdf',
            'nama_asli' => 'formulir.pdf',
            'mime' => 'application/pdf',
            'ukuran' => 1024,
            'hash_sha256' => hash('sha256', 'formulir'),
            'diunggah_oleh' => $this->mahasiswa->id,
            'aktif' => true,
        ]);

        Berkas::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratBayar->id,
            'jenis' => JenisBerkas::Persyaratan->value,
            'path_privat' => 'berkas/struk.png',
            'nama_asli' => 'struk.png',
            'mime' => 'image/png',
            'ukuran' => 2048,
            'hash_sha256' => hash('sha256', 'struk'),
            'diunggah_oleh' => $this->mahasiswa->id,
            'aktif' => true,
        ]);

        $pengajuanService = app(PengajuanService::class);
        $pengajuanDiajukan = $pengajuanService->ajukan($pengajuan, [
            'semester_aktif' => '5',
            'mata_kuliah' => [
                ['kode_mk' => 'IF201', 'nama_mk' => 'Struktur Data', 'sks' => 3, 'nilai_lama' => 'C', 'dosen_pengampu' => 'Dr. Budi'],
                ['kode_mk' => 'IF202', 'nama_mk' => 'Sistem Operasi', 'sks' => 3, 'nilai_lama' => 'D', 'dosen_pengampu' => 'Ir. Candra'],
            ],
        ]);

        $this->assertSame(6, $pengajuanDiajukan->snapshot_data['data_form']['total_sks']);
        $this->assertSame(450000, $pengajuanDiajukan->snapshot_data['data_form']['nominal_bayar']);
        $this->assertSame(75000, $pengajuanDiajukan->snapshot_data['data_form']['biaya_per_sks']);
        $this->assertSame('Bank Mandiri 610007663755 a.n. FRS UTS', $pengajuanDiajukan->snapshot_data['data_form']['rekening_tujuan']);
    }

    /**
     * Memastikan katalog publik dan dasbor mahasiswa memuat kartu mandiri dan remedial.
     */
    public function test_katalog_layanan_menampilkan_kartu_mandiri_dan_remedial(): void
    {
        $this->actingAs($this->mahasiswa);

        $response = $this->get('/layanan');
        $response->assertStatus(200);
        $response->assertSee('Surat Permohonan Data Penelitian');
        $response->assertSee('Surat Izin Kunjungan Industri / Lapangan');
        $response->assertSee('Surat Rekomendasi Program Studi');
        $response->assertSee('Pendaftaran Ujian Remedial');

        $responseDasbor = $this->get('/dasbor/mahasiswa/ajukan');
        $responseDasbor->assertStatus(200);
        $responseDasbor->assertSee('Pendaftaran Ujian Remedial');
    }
}
