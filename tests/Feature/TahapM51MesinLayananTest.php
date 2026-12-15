<?php

namespace Tests\Feature;

use App\Enums\KodeSurat;
use App\Enums\ModePenandatanganan;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\TipeKolom;
use App\Models\AnggotaKelompok;
use App\Models\KolomLayanan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Notifications\DokumenDiterbitkan;
use App\Services\PdfRegistry;
use App\Services\PenerbitanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TahapM51MesinLayananTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $dekan;

    protected User $adminFakultas;

    protected User $mahasiswa;

    protected Layanan $layanan09;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();

        $this->seed(PeranSeeder::class);
        $this->seed(LayananKatalogSeeder::class);

        // Pejabat Dekan
        $this->dekan = User::factory()->create(['name' => 'Dr. H. Firmansyah, S.T., M.T.']);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $this->dekan->id,
            'jabatan_struktural' => 'Dekan',
            'nip_nidn' => '0801017501',
            'no_wa' => '081234567890',
        ]);

        // Admin Fakultas
        $this->adminFakultas = User::factory()->create(['name' => 'Staf Tata Usaha FRS']);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        // Super Admin
        $this->superAdmin = User::factory()->create(['name' => 'Super Administrator']);
        $this->superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        // Mahasiswa Pemohon
        $this->mahasiswa = User::factory()->create([
            'name' => 'Ahmad Dahlan',
            'email' => 'ahmad@mhs.uts.ac.id',
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010001',
            'angkatan' => '2022',
        ]);

        $this->layanan09 = Layanan::where('kode', '09')->firstOrFail();
    }

    /**
     * 1. Uji migrasi bersih dari nol: seluruh kolom perluasan M5 tersedia di skema basis data.
     */
    public function test_migrasi_bersih_dari_nol(): void
    {
        // Tabel layanan
        $this->assertTrue(Schema::hasColumns('layanan', [
            'mode_penandatanganan',
            'butuh_periode',
            'bisa_kelompok',
            'min_anggota',
            'max_anggota',
            'template_pdf',
        ]));

        // Tabel pengajuan
        $this->assertTrue(Schema::hasColumn('pengajuan', 'pengajuan_sebelumnya_id'));

        // Tabel kolom_layanan
        $this->assertTrue(Schema::hasColumns('kolom_layanan', [
            'kondisi_kolom',
            'kondisi_nilai',
            'kondisi_operator',
        ]));

        // Tabel persyaratan_layanan
        $this->assertTrue(Schema::hasColumns('persyaratan_layanan', [
            'kondisi_kolom',
            'kondisi_nilai',
            'kondisi_operator',
        ]));

        // Tabel anggota_kelompok
        $this->assertTrue(Schema::hasColumns('anggota_kelompok', [
            'pengajuan_id',
            'user_id',
            'nama',
            'nim',
            'prodi_id',
            'kontak',
            'urutan',
            'is_ketua',
            'peran',
        ]));

        // Tipe kolom baru pada enum
        $this->assertEquals('pilih_dosen', TipeKolom::PilihDosen->value);
        $this->assertEquals('persen', TipeKolom::Persen->value);
    }

    /**
     * 2. Uji kolom kondisional: evaluasi apakahAktif sesuai operator dan nilai masukan.
     */
    public function test_kolom_kondisional_tampil_dan_divalidasi_benar(): void
    {
        // Kolom tanpa kondisi -> selalu aktif
        $kolomUmum = KolomLayanan::create([
            'layanan_id' => $this->layanan09->id,
            'nama_kolom' => 'judul_skripsi',
            'label' => 'Judul Skripsi',
            'tipe_kolom' => TipeKolom::Teks,
            'wajib' => true,
            'urutan' => 1,
        ]);
        $this->assertTrue($kolomUmum->apakahAktif([]));
        $this->assertTrue($kolomUmum->apakahAktif(['apapun' => 'nilai']));

        // Kolom kondisional: tampil jika jenis_pengajuan == 'Kelompok'
        $kolomKelompok = KolomLayanan::create([
            'layanan_id' => $this->layanan09->id,
            'nama_kolom' => 'jumlah_anggota',
            'label' => 'Jumlah Anggota Tim',
            'tipe_kolom' => TipeKolom::Angka,
            'wajib' => true,
            'urutan' => 2,
            'kondisi_kolom' => 'jenis_pengajuan',
            'kondisi_nilai' => 'Kelompok',
            'kondisi_operator' => '=',
        ]);

        $this->assertTrue($kolomKelompok->apakahAktif(['jenis_pengajuan' => 'Kelompok']));
        $this->assertFalse($kolomKelompok->apakahAktif(['jenis_pengajuan' => 'Personal']));
        $this->assertFalse($kolomKelompok->apakahAktif([]));

        // Operator in
        $kolomPilihan = KolomLayanan::create([
            'layanan_id' => $this->layanan09->id,
            'nama_kolom' => 'alasan_khusus',
            'label' => 'Alasan Khusus',
            'tipe_kolom' => TipeKolom::Teks,
            'wajib' => false,
            'urutan' => 3,
            'kondisi_kolom' => 'kategori',
            'kondisi_nilai' => 'sakit,finansial',
            'kondisi_operator' => 'in',
        ]);

        $this->assertTrue($kolomPilihan->apakahAktif(['kategori' => 'sakit']));
        $this->assertTrue($kolomPilihan->apakahAktif(['kategori' => 'finansial']));
        $this->assertFalse($kolomPilihan->apakahAktif(['kategori' => 'lainnya']));
    }

    /**
     * 3. Uji persyaratan kondisional: evaluasi apakahWajib dipatuhi dengan benar.
     */
    public function test_persyaratan_kondisional_divalidasi_benar(): void
    {
        // Persyaratan wajib tanpa kondisi -> selalu wajib
        $syaratWajib = PersyaratanLayanan::create([
            'layanan_id' => $this->layanan09->id,
            'kode_slot' => 'ktm_wajib',
            'nama_persyaratan' => 'KTM Mahasiswa',
            'wajib' => true,
            'format_diizinkan' => 'PDF, JPG',
            'kelas_berkas' => 'bukti',
            'ukuran_maks_mb' => 2,
            'urutan' => 1,
        ]);
        $this->assertTrue($syaratWajib->apakahWajib([]));
        $this->assertTrue($syaratWajib->apakahWajib(['jenis' => 'apapun']));

        // Persyaratan kondisional: wajib HANYA JIKA jenis_pengajuan == 'Kelompok'
        $syaratIzinProdi = PersyaratanLayanan::create([
            'layanan_id' => $this->layanan09->id,
            'kode_slot' => 'izin_prodi_kelompok',
            'nama_persyaratan' => 'Surat Rekomendasi Prodi',
            'wajib' => true,
            'format_diizinkan' => 'PDF',
            'kelas_berkas' => 'bukti',
            'ukuran_maks_mb' => 2,
            'urutan' => 2,
            'kondisi_kolom' => 'jenis_pengajuan',
            'kondisi_nilai' => 'Kelompok',
            'kondisi_operator' => '=',
        ]);

        $this->assertTrue($syaratIzinProdi->apakahWajib(['jenis_pengajuan' => 'Kelompok']));
        $this->assertFalse($syaratIzinProdi->apakahWajib(['jenis_pengajuan' => 'Personal']));
        $this->assertFalse($syaratIzinProdi->apakahWajib([]));

        // Persyaratan opsional (wajib = false) -> selalu false
        $syaratOpsional = PersyaratanLayanan::create([
            'layanan_id' => $this->layanan09->id,
            'kode_slot' => 'portofolio_opsional',
            'nama_persyaratan' => 'Portofolio Tambahan',
            'wajib' => false,
            'format_diizinkan' => 'PDF',
            'kelas_berkas' => 'bukti',
            'ukuran_maks_mb' => 5,
            'urutan' => 3,
        ]);
        $this->assertFalse($syaratOpsional->apakahWajib([]));
    }

    /**
     * 4. Uji anggota kelompok: batas jumlah, NIM angka maks 20 digit, dan larangan ganda.
     */
    public function test_anggota_kelompok_validasi_batas_nim_angka_dan_tanpa_ganda(): void
    {
        $layananKelompok = Layanan::where('kode', '08')->firstOrFail();
        $this->assertTrue($layananKelompok->bisa_kelompok);
        $this->assertEquals(2, $layananKelompok->min_anggota);
        $this->assertEquals(6, $layananKelompok->max_anggota);

        // Skenario 1: Validasi daftar lolos untuk kelompok valid (3 orang)
        $daftarValid = [
            ['nama' => 'Ahmad Dahlan', 'nim' => '2201010001', 'is_ketua' => true, 'peran' => 'ketua'],
            ['nama' => 'Budi Santoso', 'nim' => '2201010002', 'is_ketua' => false, 'peran' => 'anggota'],
            ['nama' => 'Citra Lestari', 'nim' => '2201010003', 'is_ketua' => false, 'peran' => 'anggota'],
        ];
        // Tidak melempar exception
        AnggotaKelompok::validasiBatasDanKeunikan($layananKelompok, $daftarValid);
        $this->assertTrue(true);

        // Skenario 2: Jumlah kurang dari minimum (hanya 1 orang)
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Jumlah anggota kelompok harus antara 2 sampai 6 orang.');
        AnggotaKelompok::validasiBatasDanKeunikan($layananKelompok, [
            ['nama' => 'Ahmad Dahlan', 'nim' => '2201010001'],
        ]);
    }

    /**
     * 4b. Uji anggota kelompok: NIM harus deretan angka dan tanpa duplikasi.
     */
    public function test_anggota_kelompok_tolak_nim_bukan_angka_dan_duplikat(): void
    {
        $layananKelompok = Layanan::where('kode', '08')->firstOrFail();

        // Kasus NIM mengandung huruf
        try {
            AnggotaKelompok::validasiBatasDanKeunikan($layananKelompok, [
                ['nama' => 'Ahmad', 'nim' => '220101ABC1'],
                ['nama' => 'Budi', 'nim' => '2201010002'],
            ]);
            $this->fail('Seharusnya gagal karena NIM mengandung huruf.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('harus berupa deretan angka', $e->getMessage());
        }

        // Kasus NIM duplikat
        try {
            AnggotaKelompok::validasiBatasDanKeunikan($layananKelompok, [
                ['nama' => 'Ahmad', 'nim' => '2201010001'],
                ['nama' => 'Budi', 'nim' => '2201010001'], // Duplikat
            ]);
            $this->fail('Seharusnya gagal karena terdapat NIM duplikat.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Terdapat NIM ganda', $e->getMessage());
        }

        // Uji integritas model saat simpan ke database
        $pengajuan = Pengajuan::factory()->create([
            'layanan_id' => $this->layanan09->id,
            'user_id' => $this->mahasiswa->id,
        ]);

        AnggotaKelompok::create([
            'pengajuan_id' => $pengajuan->id,
            'nama' => 'Ahmad',
            'nim' => '2201010001',
            'peran' => 'ketua',
            'is_ketua' => true,
        ]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('sudah terdaftar dalam anggota kelompok');
        AnggotaKelompok::create([
            'pengajuan_id' => $pengajuan->id,
            'nama' => 'Ahmad Klon',
            'nim' => '2201010001', // Duplikat pada pengajuan yang sama
            'peran' => 'anggota',
            'is_ketua' => false,
        ]);
    }

    /**
     * 5. Uji tautan pengajuan sebelumnya tersimpan dan terhubung timbal balik.
     */
    public function test_tautan_pengajuan_sebelumnya_tersimpan_dan_terhubung(): void
    {
        $induk = Pengajuan::factory()->create([
            'layanan_id' => $this->layanan09->id,
            'user_id' => $this->mahasiswa->id,
            'nomor_tiket' => 'FRS-2026-INDUK-01',
        ]);

        $anak = Pengajuan::factory()->create([
            'layanan_id' => $this->layanan09->id,
            'user_id' => $this->mahasiswa->id,
            'nomor_tiket' => 'FRS-2026-ANAK-01',
            'pengajuan_sebelumnya_id' => $induk->id,
        ]);

        $this->assertEquals($induk->id, $anak->pengajuanSebelumnya->id);
        $this->assertTrue($induk->pengajuanBerikutnya->contains($anak));
        $this->assertTrue($induk->pengajuanTurunan->contains($anak));
    }

    /**
     * 6. Uji mode penandatanganan per layanan dipatuhi saat menerbitkan.
     */
    public function test_mode_penandatanganan_per_layanan_dipatuhi_saat_menerbitkan(): void
    {
        /** @var PenerbitanService $service */
        $service = app(PenerbitanService::class);

        // Buat layanan tiruan ber-mode PejabatLangsung
        $layananPejabat = Layanan::factory()->create([
            'kode' => '99',
            'nama' => 'Layanan Khusus Dekan',
            'mode_penandatanganan' => ModePenandatanganan::PejabatLangsung,
            'template_pdf' => 'pdf.layanan-09-aktif-kuliah',
            'kode_surat_bawaan' => KodeSurat::SPP,
        ]);

        $pengajuanPejabat = Pengajuan::factory()->create([
            'layanan_id' => $layananPejabat->id,
            'user_id' => $this->mahasiswa->id,
            'nomor_tiket' => 'FRS-2026-PEJABAT-01',
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Ahmad Dahlan',
                    'nim' => '2201010001',
                    'prodi' => 'Teknik Informatika',
                ],
            ],
        ]);

        // Kasus 1: Admin Fakultas BERHASIL menerbitkan layanan PejabatLangsung
        // (perilaku kini: admin diizinkan langsung menerbitkan semua layanan termasuk PejabatLangsung)
        $dokumenAdmin = $service->terbitkan($pengajuanPejabat, $this->adminFakultas);
        $this->assertNotNull($dokumenAdmin);
        $this->assertEquals('Sah', $dokumenAdmin->status->value);
        $this->assertEmpty($dokumenAdmin->penandatangan_snapshot['keterangan_an'] ?? '');

        // Kasus 2: Dekan BERHASIL menerbitkan layanan PejabatLangsung
        $pengajuanPejabatDekan = Pengajuan::factory()->create([
            'layanan_id' => $layananPejabat->id,
            'user_id' => $this->mahasiswa->id,
            'nomor_tiket' => 'FRS-2026-PEJABAT-02',
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Ahmad Dahlan',
                    'nim' => '2201010001',
                    'prodi' => 'Teknik Informatika',
                ],
            ],
        ]);

        $dokumenPejabat = $service->terbitkan($pengajuanPejabatDekan, $this->dekan);
        $this->assertNotNull($dokumenPejabat);
        $this->assertEquals('Sah', $dokumenPejabat->status->value);
        $this->assertEmpty($dokumenPejabat->penandatangan_snapshot['keterangan_an'] ?? '');

        // Kasus 3: Admin Fakultas BERHASIL menerbitkan layanan AtasNama (Layanan 09)
        $pengajuanAtasNama = Pengajuan::factory()->create([
            'layanan_id' => $this->layanan09->id,
            'user_id' => $this->mahasiswa->id,
            'nomor_tiket' => 'FRS-2026-AN-01',
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Ahmad Dahlan',
                    'nim' => '2201010001',
                    'prodi' => 'Teknik Informatika',
                ],
            ],
        ]);

        $dokumenAtasNama = $service->terbitkan($pengajuanAtasNama, $this->adminFakultas);
        $this->assertNotNull($dokumenAtasNama);
        // AtasNama: jabatan di atas QR tanpa a.n., keterangan pelaku diletakkan di bawah (keterangan_an)
        $this->assertSame('Dekan Fakultas Rekayasa Sistem', $dokumenAtasNama->penandatangan_snapshot['jabatan']);
        $this->assertSame('a.n. Dekan Fakultas Rekayasa Sistem oleh Admin Fakultas', $dokumenAtasNama->penandatangan_snapshot['keterangan_an']);
    }

    /**
     * 7. Uji registri PDF menolak layanan tanpa tampilan terdaftar.
     */
    public function test_registri_pdf_menolak_layanan_tanpa_tampilan(): void
    {
        /** @var PdfRegistry $registry */
        $registry = app(PdfRegistry::class);

        // Layanan 09 memiliki view valid
        $this->assertTrue($registry->punyaView($this->layanan09));
        $this->assertEquals('pdf.layanan-09-aktif-kuliah', $registry->viewUntuk($this->layanan09));

        // Layanan tanpa view terdaftar
        $layananKosong = Layanan::factory()->create([
            'kode' => '98',
            'nama' => 'Layanan Fiktif Tanpa PDF',
            'template_pdf' => null,
        ]);

        $this->assertFalse($registry->punyaView($layananKosong));

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage("Tampilan PDF untuk layanan 'Layanan Fiktif Tanpa PDF'");
        $registry->viewUntuk($layananKosong);
    }

    /**
     * 8. Uji regresi layanan 09 tetap berfungsi persis seperti sebelumnya.
     */
    public function test_layanan_09_tetap_berfungsi_persis_seperti_sebelumnya_regresi(): void
    {
        /** @var PenerbitanService $service */
        $service = app(PenerbitanService::class);

        $pengajuan = Pengajuan::factory()->create([
            'layanan_id' => $this->layanan09->id,
            'user_id' => $this->mahasiswa->id,
            'nomor_tiket' => 'FRS-2026-REGRESI-09',
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Ahmad Dahlan',
                    'nim' => '2201010001',
                    'prodi' => 'Teknologi Informasi',
                    'semester' => 'V (Lima)',
                    'angkatan' => '2022',
                    'tahun_akademik' => '2026/2027 Ganjil',
                ],
            ],
        ]);

        // Pratinjau dokumen tidak gagal dan menghasilkan objek PDF
        $pdfPratinjau = $service->pratinjau($pengajuan, $this->adminFakultas);
        $this->assertNotNull($pdfPratinjau);

        // Penerbitan resmi oleh Admin Fakultas berjalan atomik
        $dokumen = $service->terbitkan($pengajuan, $this->adminFakultas);

        $this->assertNotNull($dokumen);
        $this->assertEquals('Sah', $dokumen->status->value);
        $this->assertEquals(32, strlen($dokumen->token_qr));
        $this->assertNotNull($dokumen->hash_sha256);
        $this->assertStringContainsString('/UTS/FRS/SPP/', $dokumen->nomor_surat);

        // Berkas tersimpan di disk lokal privat
        Storage::disk('local')->assertExists($dokumen->path_berkas);

        // Status pengajuan terbit
        $this->assertEquals(StatusPengajuan::Diterbitkan, $pengajuan->fresh()->status);

        // Linimasa tercatat
        $this->assertDatabaseHas('linimasa_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'status_ke' => StatusPengajuan::Diterbitkan->value,
            'aksi' => 'Dokumen Diterbitkan',
        ]);

        // Notifikasi terkirim
        Notification::assertSentTo($this->mahasiswa, DokumenDiterbitkan::class);
    }

    /**
     * 9. Uji kode surat baru terdaftar pada enum KodeSurat.
     */
    public function test_kode_surat_terdaftar_pada_enum_dan_matriks(): void
    {
        $this->assertEquals('SPP', KodeSurat::SPP->value);
        $this->assertEquals('SKT', KodeSurat::SKT->value);
        $this->assertEquals('DISP', KodeSurat::DISP->value);
        $this->assertEquals('PIK', KodeSurat::PIK->value);

        $this->assertNotEmpty(KodeSurat::SKT->label());
        $this->assertStringContainsString('Turnitin', KodeSurat::SKT->label());
    }
}
