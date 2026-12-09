<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Services\PdfRegistry;
use App\Services\PenerbitanService;
use App\Services\PengajuanService;
use App\Services\TransisiStatusService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TahapM64SuratTugasDosenTest extends TestCase
{
    use RefreshDatabase;

    protected User $dosen;

    protected User $mahasiswa;

    protected User $adminFakultas;

    protected Prodi $prodi;

    protected Layanan $layananStd;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');

        $this->seed([
            PeranSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->prodi = Prodi::create([
            'kode' => 'MSN',
            'nama' => 'Teknik Mesin',
            'jenjang' => 'S1',
            'is_active' => true,
        ]);

        // Dosen User
        $this->dosen = User::factory()->create([
            'name' => 'Mietra Anggara',
            'email' => 'mietra@uts.ac.id',
        ]);
        $this->dosen->tetapkanPeran(PeranKode::Dosen);

        ProfilDosen::create([
            'user_id' => $this->dosen->id,
            'nidn' => '0803098501',
            'prodi_id' => $this->prodi->id,
            'gelar' => 'S.T., M.T.',
            'no_wa' => '081234567888',
        ]);

        // Mahasiswa User
        $this->mahasiswa = User::factory()->create([
            'name' => 'Ahmad Mahasiswa',
            'email' => 'ahmad@mhs.uts.ac.id',
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010055',
            'angkatan' => '2022',
            'no_wa' => '081234567855',
        ]);

        // Admin User
        $this->adminFakultas = User::factory()->create([
            'name' => 'Staf Tata Usaha Dosen',
            'email' => 'tu-dosen@uts.ac.id',
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        // Dekan Pejabat
        $dekanUser = User::factory()->create([
            'name' => 'Muhamad Hidayat',
            'email' => 'dekan@uts.ac.id',
        ]);
        $dekanUser->tetapkanPeran(PeranKode::Dekan);

        ProfilPejabat::create([
            'user_id' => $dekanUser->id,
            'nip_nidn' => '0803097102',
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
        ]);

        $this->layananStd = Layanan::where('slug', 'surat-tugas-dosen')->firstOrFail();
    }

    /**
     * Uji konfigurasi seeder layanan Surat Tugas Dosen (STD) dan registri template PDF.
     */
    public function test_layanan_surat_tugas_dosen_terdaftar_dengan_klasifikasi_std_dan_template_pdf(): void
    {
        $this->assertTrue($this->layananStd->is_active);
        $this->assertSame('dosen', $this->layananStd->kelompok);
        $this->assertSame(KodeSurat::STD, $this->layananStd->kode_surat_bawaan);
        $this->assertSame('pdf.layanan-surat-tugas-dosen', $this->layananStd->template_pdf);

        $slots = $this->layananStd->persyaratan->keyBy('kode_slot');
        $this->assertCount(2, $slots);
        $this->assertEqualsCanonicalizing(['poster_kegiatan', 'undangan_kegiatan'], $slots->keys()->toArray());
        $this->assertTrue((bool) $slots['poster_kegiatan']->wajib);
        $this->assertFalse((bool) $slots['undangan_kegiatan']->wajib);

        foreach ($slots as $slot) {
            $this->assertSame(2, (int) $slot->ukuran_maks_mb);
        }

        $pdfRegistry = app(PdfRegistry::class);
        $this->assertTrue($pdfRegistry->punyaView($this->layananStd));
        $this->assertSame('pdf.layanan-surat-tugas-dosen', $pdfRegistry->viewUntuk($this->layananStd));
    }

    /**
     * Uji otorisasi ketat: Mahasiswa dilarang mengajukan (403), hanya Dosen yang berhasil mengajukan (200).
     */
    public function test_otorisasi_ketat_mahasiswa_dilarang_mengakses_dan_hanya_dosen_yang_diizinkan(): void
    {
        // 1. Mahasiswa mencoba membuka formulir surat tugas dosen -> 403
        $this->actingAs($this->mahasiswa);
        $responseMhs = $this->get(route('dasbor.mahasiswa.ajukan.buat', $this->layananStd->slug));
        $responseMhs->assertStatus(403);

        // 2. Dosen membuka formulir surat tugas dosen -> 200
        $this->actingAs($this->dosen);
        $responseDosen = $this->get(route('dasbor.mahasiswa.ajukan.buat', $this->layananStd->slug));
        $responseDosen->assertStatus(200);
    }

    /**
     * Uji validasi kelengkapan 2 berkas unggahan wajib (poster dan surat undangan resmi).
     */
    public function test_validasi_formulir_dan_2_berkas_wajib_surat_tugas_dosen(): void
    {
        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-M64-STD-001',
            'user_id' => $this->dosen->id,
            'layanan_id' => $this->layananStd->id,
            'status' => StatusPengajuan::Draf,
        ]);

        $pengajuanService = app(PengajuanService::class);

        $dataForm = [
            'penugasan_sebagai' => 'Pemakalah / Presenter',
            'penyelenggara' => 'Institut Teknologi Bandung',
            'tempat' => 'Gedung CRCS ITB, Bandung',
            'agenda' => 'Seminar Nasional Rekayasa Sistem dan Otomasi Industri 2026',
            'tanggal_mulai' => '2026-12-10',
            'waktu_mulai' => '08.00',
            'tanggal_selesai' => '2026-12-12',
            'waktu_selesai' => '16.00',
        ];

        // 1. Submit tanpa berkas -> Gagal validasi pada poster (wajib), undangan opsional
        try {
            $pengajuanService->ajukan($pengajuan, $dataForm);
            $this->fail('Pengajuan seharusnya gagal karena poster kegiatan wajib belum diunggah.');
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('berkas_poster_kegiatan', $errors);
            $this->assertArrayNotHasKey('berkas_undangan_kegiatan', $errors);
        }

        // 2. Unggah poster saja (undangan opsional) -> Berhasil dan WA sinkron otomatis
        $syaratPoster = $this->layananStd->persyaratan->firstWhere('kode_slot', 'poster_kegiatan');
        Berkas::create([
            'user_id' => $this->dosen->id,
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratPoster->id,
            'jenis' => JenisBerkas::Persyaratan->value,
            'path_privat' => 'berkas/dosen/poster_kegiatan.pdf',
            'nama_asli' => 'poster_kegiatan.pdf',
            'mime' => 'application/pdf',
            'ukuran' => 1024 * 80,
            'hash_sha256' => hash('sha256', 'konten-poster_kegiatan'),
            'diunggah_oleh' => $this->dosen->id,
            'aktif' => true,
        ]);

        $pengajuanSubmitted = $pengajuanService->ajukan($pengajuan, $dataForm);
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuanSubmitted->status);
        $this->assertNotEmpty($pengajuanSubmitted->snapshot_data['data_form']['no_hp']);
    }

    /**
     * Uji alur verifikasi dan penerbitan PDF STD ber-QR dan rendering tabel penugasan sempurna.
     */
    public function test_penerbitan_pdf_std_ber_qr_dan_isi_tabel_penugasan_ter_render_sempurna(): void
    {
        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-M64-STD-002',
            'user_id' => $this->dosen->id,
            'layanan_id' => $this->layananStd->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Mietra Anggara, S.T., M.T.',
                    'nidn' => '0803098501',
                    'prodi' => 'Teknik Mesin',
                ],
                'data_form' => [
                    'nama' => 'Mietra Anggara, S.T., M.T.',
                    'nidn' => '0803098501',
                    'prodi' => 'Teknik Mesin',
                    'penugasan_sebagai' => 'Pemakalah',
                    'penyelenggara' => 'Universitas Indonesia',
                    'tempat' => 'Kampus UI Depok',
                    'agenda' => 'Konferensi Nasional Teknologi Mesin Terapan',
                    'waktu' => '09.00 - 17.00 WITA',
                ],
            ],
        ]);

        $transisiService = app(TransisiStatusService::class);

        // Setujui pengajuan (langsung menandai persyaratan sesuai)
        $transisiService->setujui($pengajuan, $this->adminFakultas, 'Berkas penugasan dosen lengkap.');

        // Terbitkan dokumen resmi oleh Admin Fakultas
        $penerbitanService = app(PenerbitanService::class);
        $dokumen = $penerbitanService->terbitkan($pengajuan, $this->adminFakultas);

        $this->assertInstanceOf(Dokumen::class, $dokumen);
        $this->assertStringContainsString('/STD/', $dokumen->nomor_dokumen);
        $this->assertNotEmpty($dokumen->token_verifikasi);
        $this->assertSame(32, strlen($dokumen->token_verifikasi));

        // Verifikasi berkas PDF fisik dibuat
        Storage::disk('private')->assertExists($dokumen->path_privat);

        // Verifikasi konten PDF view
        $html = view('pdf.layanan-surat-tugas-dosen', [
            'nomor_surat' => $dokumen->nomor_dokumen,
            'nama_dosen' => 'Mietra Anggara, S.T., M.T.',
            'nidn_dosen' => '0803098501',
            'prodi_dosen' => 'Teknik Mesin',
            'penugasan_sebagai' => 'Pemakalah',
            'penyelenggara' => 'Universitas Indonesia',
            'tempat' => 'Kampus UI Depok',
            'agenda' => 'Konferensi Nasional Teknologi Mesin Terapan',
            'waktu' => '09.00 - 17.00 WITA',
            'nama_pejabat' => 'Muhamad Hidayat, Ph.D',
            'nidn_pejabat' => '0803097102',
            'tanggal_terbit' => '20 November 2026',
            'token_verifikasi' => $dokumen->token_verifikasi,
            'qr_base64' => '',
        ])->render();

        $this->assertStringContainsString('SURAT TUGAS', $html);
        $this->assertStringContainsString('Mietra Anggara, S.T., M.T.', $html);
        $this->assertStringContainsString('0803098501', $html);
        $this->assertStringContainsString('Dosen Teknik Mesin', $html);
        $this->assertStringContainsString('Program Studi Teknik Mesin Fakultas Rekayasa Sistem UTS', $html);
        $this->assertStringContainsString('Konferensi Nasional Teknologi Mesin Terapan', $html);
        $this->assertStringContainsString('Universitas Indonesia', $html);
        $this->assertStringContainsString('Pemakalah', $html);
        $this->assertStringContainsString('Kampus UI Depok', $html);
        $this->assertStringContainsString('09.00 - 17.00 WITA', $html);
    }
}
