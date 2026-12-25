<?php

namespace Tests\Feature;

use App\Enums\JenisRelasi;
use App\Enums\KategoriNomorSurat;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Services\PenerbitanService;
use App\Services\YudisiumService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use ZipArchive;

class TahapM66YudisiumTerpaduTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $dosenPa;

    protected User $dosenLain;

    protected User $adminFakultas;

    protected User $dekan;

    protected Layanan $layananYudisium;

    protected Prodi $prodi;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('private');

        $this->seed([
            PeranSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->prodi = Prodi::create([
            'kode' => 'IF',
            'nama' => 'Informatika',
            'jenjang' => 'S1',
            'is_active' => true,
        ]);

        // 1. Mahasiswa
        $this->mahasiswa = User::factory()->create([
            'name' => 'Fulan Mahasiswa Yudisium',
            'email' => 'fulan.yudisium@uts.ac.id',
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010088',
            'prodi_id' => $this->prodi->id,
            'angkatan' => '2022',
            'no_wa' => '081298765432',
        ]);

        // 2. Dosen PA
        $this->dosenPa = User::factory()->create([
            'name' => 'Dr. Pembimbing Akademik, M.T.',
            'email' => 'dosen.pa@uts.ac.id',
        ]);
        $this->dosenPa->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->dosenPa->id,
            'nidn' => '0811223344',
            'nip_nidn' => '0811223344',
            'prodi_id' => $this->prodi->id,
            'gelar' => 'M.T.',
        ]);

        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $this->mahasiswa->id,
        ]);

        // 3. Dosen Lain (Bukan PA)
        $this->dosenLain = User::factory()->create([
            'name' => 'Dr. Dosen Lain, M.Kom.',
            'email' => 'dosen.lain@uts.ac.id',
        ]);
        $this->dosenLain->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->dosenLain->id,
            'nidn' => '0899887766',
            'nip_nidn' => '0899887766',
            'prodi_id' => $this->prodi->id,
            'gelar' => 'M.Kom.',
        ]);

        // 4. Admin Fakultas
        $this->adminFakultas = User::factory()->create([
            'name' => 'Staf Tata Usaha FRS',
            'email' => 'admin.frs@uts.ac.id',
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        // 5. Dekan
        $this->dekan = User::factory()->create([
            'name' => 'Muhamad Hidayat, Ph.D',
            'email' => 'dekan.frs@uts.ac.id',
        ]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $this->dekan->id,
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
            'nama_gelar' => 'Muhamad Hidayat, Ph.D',
            'nidn' => '0803097102',
            'nip_nidn' => '0803097102',
        ]);

        $this->layananYudisium = Layanan::where('kode', '15_16')->orWhere('slug', 'yudisium')->firstOrFail();
    }

    /**
     * Uji 1: Verifikasi 16 slot persyaratan (15 aktif + repositori dinonaktifkan).
     */
    public function test_validasi_kelengkapan_11_berkas_persyaratan_yudisium(): void
    {
        $this->assertTrue($this->layananYudisium->is_active);
        $this->assertSame(KodeSurat::SKL, $this->layananYudisium->kode_surat_bawaan);

        $slots = $this->layananYudisium->persyaratan()->pluck('kode_slot')->toArray();

        $expectedSlots = [
            'form_01_bebas_perpus_prodi',
            'form_02_tanda_terima_buku_prodi',
            'form_03_bebas_lab_prodi',
            'form_05_serah_terima_skripsi',
            'bebas_perpus_universitas',
            'bukti_sumbangan_buku_universitas',
            'bukti_upload_repositori',
            'bukti_turnitin',
            'ijazah_terakhir_legalisir',
            'transkrip_nilai_sementara',
            'pas_foto_wisuda',
            'bukti_bayar_yudisium',
            'bukti_loa_publikasi',
            'surat_lunas_spp_bebas_beasiswa',
            'bukti_input_siakad',
            'sertifikat_toefl_kompetensi',
        ];

        $this->assertCount(16, $expectedSlots);
        foreach ($expectedSlots as $slot) {
            $this->assertContains($slot, $slots, "Slot persyaratan {$slot} tidak ditemukan pada katalog yudisium.");
        }

        $repositori = $this->layananYudisium->persyaratan()->where('kode_slot', 'bukti_upload_repositori')->firstOrFail();
        $this->assertFalse((bool) $repositori->is_active);
    }

    /**
     * Uji 2: Portal privat Dosen PA checklist yudisium.
     * Hanya Dosen PA yang berwenang, dan 5 checklist wajib terpenuhi.
     */
    public function test_alur_privat_dosen_pa_verifikasi_form_06(): void
    {
        $yudisiumService = app(YudisiumService::class);

        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-M66-YUD-001',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananYudisium->id,
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '2201010088',
                    'prodi' => 'Informatika',
                ],
                'data_form' => [
                    'dosen_pa_id' => $this->dosenPa->id,
                    'judul_skripsi' => 'Rancang Bangun Sistem Monitoring IoT Berbasis LoRaWAN',
                    'judul_skripsi_en' => 'Design and Implementation of IoT Monitoring System Based on LoRaWAN',
                    'pembimbing_nama' => 'Dr. Pembimbing Akademik, M.T.',
                    'penguji_1_nama' => 'Penguji Satu, M.Kom.',
                    'penguji_2_nama' => 'Penguji Dua, M.Sc.',
                    'nilai_ta' => '3.50',
                    'ukuran_toga' => 'L',
                ],
            ],
        ]);

        $yudisiumService->daftarkanYudisium($pengajuan, [
            'dosen_pa_id' => $this->dosenPa->id,
            'judul_skripsi' => 'Rancang Bangun Sistem Monitoring IoT Berbasis LoRaWAN',
            'judul_skripsi_en' => 'Design and Implementation of IoT Monitoring System Based on LoRaWAN',
            'pembimbing_nama' => $this->dosenPa->id,
            'penguji_1_nama' => $this->dosenLain->id,
            'penguji_2_nama' => $this->dosenLain->id,
            'nilai_ta' => '3.50',
            'ukuran_toga' => 'L',
        ], $this->mahasiswa);

        // Legacy M66: pendaftaran ke pengajuan Diajukan tetap dalam tahap Persiapan
        $pengajuan->yudisium->update(['tahap' => 'Persiapan']);

        $this->assertDatabaseHas('pendaftaran_yudisium', [
            'pengajuan_id' => $pengajuan->id,
            'pembimbing_nama' => 'Dr. Pembimbing Akademik, M.T.',
            'penguji_1_nama' => 'Dr. Dosen Lain, M.Kom.',
            'penguji_2_nama' => 'Dr. Dosen Lain, M.Kom.',
        ]);

        // A. Coba verifikasi oleh Dosen Lain yang BUKAN Dosen PA -> Harap ditolak AuthorizationException
        $this->expectException(AuthorizationException::class);
        $yudisiumService->verifikasiForm06(
            $pengajuan,
            $this->dosenLain,
            [
                'syarat_sks_lengkap' => true,
                'syarat_bebas_tunggakan' => true,
                'syarat_nilai_lengkap' => true,
                'syarat_naskah_skripsi' => true,
                'syarat_rekomendasi_kelulusan' => true,
            ],
            true
        );
    }

    /**
     * Uji 2b: Dosen PA menyetujui dengan kelengkapan 5 butir checklist Surat Persetujuan Yudisium.
     */
    public function test_dosen_pa_berhasil_menyetujui_form_06_dengan_5_checklist(): void
    {
        $yudisiumService = app(YudisiumService::class);

        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-M66-YUD-002',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananYudisium->id,
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '2201010088',
                    'prodi' => 'Informatika',
                ],
            ],
        ]);

        $yudisiumService->daftarkanYudisium($pengajuan, [
            'dosen_pa_id' => $this->dosenPa->id,
            'judul_skripsi' => 'Sistem Rekomendasi Akademik',
            'nilai_ta' => '3.50',
            'ukuran_toga' => 'XL',
        ], $this->mahasiswa);

        // B. Coba setujui tapi ada checklist yang false -> ValidationException
        try {
            $yudisiumService->verifikasiForm06(
                $pengajuan,
                $this->dosenPa,
                [
                    'syarat_sks_lengkap' => true,
                    'syarat_bebas_tunggakan' => false, // BELUM LENGKAP
                    'syarat_nilai_lengkap' => true,
                    'syarat_naskah_skripsi' => true,
                    'syarat_rekomendasi_kelulusan' => true,
                ],
                true
            );
            $this->fail('Harusnya melempar ValidationException bila checklist belum lengkap.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('checklist', $e->errors());
        }

        // C. Setujui dengan 5 butir lengkap
        $persetujuan = $yudisiumService->verifikasiForm06(
            $pengajuan,
            $this->dosenPa,
            [
                'syarat_sks_lengkap' => true,
                'syarat_bebas_tunggakan' => true,
                'syarat_nilai_lengkap' => true,
                'syarat_naskah_skripsi' => true,
                'syarat_rekomendasi_kelulusan' => true,
            ],
            true,
            'Mahasiswa bimbingan telah memenuhi seluruh syarat kelulusan FRS.'
        );

        $this->assertSame('Disetujui', $persetujuan->status);
        $this->assertTrue($persetujuan->syarat_sks_lengkap);
        $this->assertTrue($persetujuan->syarat_bebas_tunggakan);
        $this->assertTrue($persetujuan->syarat_nilai_lengkap);
        $this->assertTrue($persetujuan->syarat_naskah_skripsi);
        $this->assertTrue($persetujuan->syarat_rekomendasi_kelulusan);

        $this->assertSame('Disetujui', $pengajuan->fresh()->yudisium->status_pa);
    }

    /**
     * Uji 3: Validasi input manual IPK & SKS oleh Admin Fakultas.
     * Penolakan jika SKS < 144 atau IPK di luar 2.00 s.d. 4.00.
     */
    public function test_validasi_input_manual_ipk_dan_sks_oleh_admin(): void
    {
        $yudisiumService = app(YudisiumService::class);

        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-M66-YUD-003',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananYudisium->id,
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '2201010088',
                    'prodi' => 'Informatika',
                ],
            ],
        ]);

        $yudisiumService->daftarkanYudisium($pengajuan, [
            'dosen_pa_id' => $this->dosenPa->id,
            'judul_skripsi' => 'Analisis Performa Sistem Jaringan',
            'nilai_ta' => '3.50',
            'ukuran_toga' => 'M',
        ], $this->mahasiswa);

        // A. Coba input kelulusan saat Surat Persetujuan belum disetujui Dosen PA -> Tolak
        try {
            $yudisiumService->inputManualKelulusanAdmin($pengajuan, $this->adminFakultas, 3.50, 146, '2026-11-20');
            $this->fail('Harusnya ditolak sebelum Dosen PA menyetujui.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('dosen_pa', $e->errors());
        }

        // Setujui checklist yudisium oleh Dosen PA
        $yudisiumService->verifikasiForm06(
            $pengajuan,
            $this->dosenPa,
            [
                'syarat_sks_lengkap' => true,
                'syarat_bebas_tunggakan' => true,
                'syarat_nilai_lengkap' => true,
                'syarat_naskah_skripsi' => true,
                'syarat_rekomendasi_kelulusan' => true,
            ],
            true
        );

        // B. Coba IPK < 2.00 -> Tolak
        try {
            $yudisiumService->inputManualKelulusanAdmin($pengajuan, $this->adminFakultas, 1.85, 146, '2026-11-20');
            $this->fail('Harusnya ditolak bila IPK < 2.00.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('ipk', $e->errors());
        }

        // C. Coba IPK > 4.00 -> Tolak
        try {
            $yudisiumService->inputManualKelulusanAdmin($pengajuan, $this->adminFakultas, 4.25, 146, '2026-11-20');
            $this->fail('Harusnya ditolak bila IPK > 4.00.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('ipk', $e->errors());
        }

        // D. Coba SKS < 144 -> Tolak
        try {
            $yudisiumService->inputManualKelulusanAdmin($pengajuan, $this->adminFakultas, 3.65, 140, '2026-11-20');
            $this->fail('Harusnya ditolak bila total SKS < 144.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('total_sks', $e->errors());
        }

        // E. Mahasiswa mencoba input manual -> Tolak 403
        try {
            $yudisiumService->inputManualKelulusanAdmin($pengajuan, $this->mahasiswa, 3.75, 148, '2026-11-20');
            $this->fail('Mahasiswa dilarang memasukkan kelulusan.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        // F. Input valid oleh Admin Fakultas
        $pendaftaran = $yudisiumService->inputManualKelulusanAdmin($pengajuan, $this->adminFakultas, 3.82, 146, '2026-11-20');
        $this->assertEquals(3.82, (float) $pendaftaran->ipk_kumulatif);
        $this->assertSame(146, $pendaftaran->total_sks_lulus);
        $this->assertSame('2026-11-20', $pendaftaran->tanggal_lulus->format('Y-m-d'));
        $this->assertSame(StatusPengajuan::Disetujui, $pengajuan->fresh()->status);
    }

    /**
     * Uji 4: Penerbitan SKL ber-QR Code dengan nomor surat berklasifikasi SKL.
     */
    public function test_penerbitan_skl_pdf_ber_qr_kode_skl(): void
    {
        $yudisiumService = app(YudisiumService::class);
        $penerbitanService = app(PenerbitanService::class);

        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-M66-YUD-004',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananYudisium->id,
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'ADRI KURNIAWAN',
                    'nim' => '20.01.014.023',
                    'prodi' => 'Teknik Elektro',
                ],
                'data_form' => [
                    'dosen_pa_id' => $this->dosenPa->id,
                    'judul_skripsi' => 'Pengembangan Sistem Tenaga Surya Mandiri',
                    'nilai_ta' => '3.50',
                    'ukuran_toga' => 'L',
                ],
            ],
        ]);

        $yudisiumService->daftarkanYudisium($pengajuan, [
            'dosen_pa_id' => $this->dosenPa->id,
            'judul_skripsi' => 'Pengembangan Sistem Tenaga Surya Mandiri',
            'nilai_ta' => '3.50',
            'ukuran_toga' => 'L',
        ], $this->mahasiswa);

        // Verifikasi checklist yudisium
        $yudisiumService->verifikasiForm06(
            $pengajuan,
            $this->dosenPa,
            [
                'syarat_sks_lengkap' => true,
                'syarat_bebas_tunggakan' => true,
                'syarat_nilai_lengkap' => true,
                'syarat_naskah_skripsi' => true,
                'syarat_rekomendasi_kelulusan' => true,
            ],
            true
        );

        // Input Admin & pengesahan Kaprodi sebelum penerbitan SKL
        $pengajuan->fresh('yudisium')->yudisium->update(['status_kaprodi' => 'Disetujui']);
        $yudisiumService->inputManualKelulusanAdmin($pengajuan, $this->adminFakultas, 3.75, 145, '2026-11-20');

        // Terbitkan SKL
        $dokumen = $penerbitanService->terbitkan($pengajuan->fresh(), $this->adminFakultas);

        $this->assertSame(KodeSurat::SKL, $dokumen->kode_surat);
        $this->assertSame(KategoriNomorSurat::Skl, $dokumen->kategori_nomor);
        $this->assertStringContainsString('/SKL', $dokumen->nomor_surat);
        $this->assertSame(StatusDokumen::Sah, $dokumen->status);
        $this->assertSame(32, strlen($dokumen->token_qr));
        Storage::disk('local')->assertExists($dokumen->path_berkas);

        // Verifikasi endpoint verifikasi publik SKL
        $response = $this->get(route('verifikasi', ['token' => $dokumen->token_qr]));
        $response->assertStatus(200);
        $response->assertSee('DOKUMEN RESMI & SAH');
        $response->assertSee($dokumen->nomor_surat);
    }

    /**
     * Uji 5: Ekspor spreadsheet Master Yudisium 8 kolom dan pengujian otorisasi (403 vs 200).
     */
    public function test_ekspor_master_excel_8_kolom_dan_otorisasi_akses(): void
    {
        $yudisiumService = app(YudisiumService::class);
        $penerbitanService = app(PenerbitanService::class);

        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-M66-YUD-005',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananYudisium->id,
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'ARIYO BANJARDANA',
                    'nim' => '20.01.014.027',
                    'prodi' => 'Teknik Elektro',
                ],
                'data_form' => [
                    'dosen_pa_id' => $this->dosenPa->id,
                    'judul_skripsi' => 'Perancangan Motor Induksi Efisiensi Tinggi',
                    'nilai_ta' => '3.50',
                    'ukuran_toga' => 'XL',
                ],
            ],
        ]);

        $yudisiumService->daftarkanYudisium($pengajuan, [
            'dosen_pa_id' => $this->dosenPa->id,
            'judul_skripsi' => 'Perancangan Motor Induksi Efisiensi Tinggi',
            'nilai_ta' => '3.50',
            'ukuran_toga' => 'XL',
        ], $this->mahasiswa);

        $yudisiumService->verifikasiForm06(
            $pengajuan,
            $this->dosenPa,
            [
                'syarat_sks_lengkap' => true,
                'syarat_bebas_tunggakan' => true,
                'syarat_nilai_lengkap' => true,
                'syarat_naskah_skripsi' => true,
                'syarat_rekomendasi_kelulusan' => true,
            ],
            true
        );

        $pengajuan->fresh('yudisium')->yudisium->update(['status_kaprodi' => 'Disetujui']);
        $yudisiumService->inputManualKelulusanAdmin($pengajuan, $this->adminFakultas, 3.85, 146, '2026-11-20');
        $penerbitanService->terbitkan($pengajuan->fresh(), $this->adminFakultas);

        // A. Mahasiswa mengakses ekspor master yudisium -> 403 Forbidden
        $responseMhs = $this->actingAs($this->mahasiswa)->get(route('yudisium.ekspor-master'));
        $responseMhs->assertStatus(403);

        // B. Admin Fakultas mengakses -> 200 OK
        $responseAdmin = $this->actingAs($this->adminFakultas)->get(route('yudisium.ekspor-master'));
        $responseAdmin->assertStatus(200);
        $responseAdmin->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $binary = $responseAdmin->getContent();
        $this->assertNotEmpty($binary);

        // Verifikasi struktur arsip XLSX dan sheet 'page 1' dengan 8 kolom
        $tempFile = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        file_put_contents($tempFile, $binary);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tempFile));

        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $this->assertStringContainsString('name="page 1"', $workbookXml);

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tempFile);

        // Verifikasi tepat 8 kolom pada baris pertama: NO, NAMA, NIM, PRODI, IPK, TANGGAL LULUS, TANGGAL SURAT, NO SURAT
        $expectedHeaders = ['NO', 'NAMA', 'NIM', 'PRODI', 'IPK', 'TANGGAL LULUS', 'TANGGAL SURAT', 'NO SURAT'];
        foreach ($expectedHeaders as $header) {
            $this->assertStringContainsString("<t>{$header}</t>", $sheetXml);
        }

        // Verifikasi data mahasiswa masuk dalam baris
        $this->assertStringContainsString('<t>ARIYO BANJARDANA</t>', $sheetXml);
        $this->assertStringContainsString('<t>3.85</t>', $sheetXml);

        // C. Dekan juga berhak mengakses (200 OK)
        $responseDekan = $this->actingAs($this->dekan)->get(route('yudisium.ekspor-master'));
        $responseDekan->assertStatus(200);
    }
}
