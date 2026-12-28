<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Models\JadwalLayanan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\Peran;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Services\PenerbitanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TahapM74LayananObservasiTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $mahasiswa;

    protected User $dosen;

    protected Layanan $layanan07;

    protected PeriodeAkademik $periode;

    protected Prodi $prodi;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Buat peran dasar
        $peranSuper = Peran::firstOrCreate(['kode' => PeranKode::SuperAdmin->value], ['nama' => 'Super Admin']);
        $peranAdmin = Peran::firstOrCreate(['kode' => PeranKode::AdminFakultas->value], ['nama' => 'Admin Fakultas']);
        $peranMhs = Peran::firstOrCreate(['kode' => PeranKode::Mahasiswa->value], ['nama' => 'Mahasiswa']);
        $peranDosen = Peran::firstOrCreate(['kode' => PeranKode::Dosen->value], ['nama' => 'Dosen']);

        // 2. Buat Prodi
        $this->prodi = Prodi::firstOrCreate(
            ['kode' => 'IF'],
            ['nama' => 'Teknik Informatika', 'jenjang' => 'S1']
        );

        // 3. Buat User
        $this->superAdmin = User::factory()->create(['name' => 'Super Admin Utama']);
        $this->superAdmin->perans()->sync([$peranSuper->id]);

        $this->adminFakultas = User::factory()->create(['name' => 'Admin Tata Usaha FRS']);
        $this->adminFakultas->perans()->sync([$peranAdmin->id]);

        $this->dosen = User::factory()->create(['name' => 'Ir. Muhammad Jamil, M.T.']);
        $this->dosen->perans()->sync([$peranDosen->id]);
        $this->dosen->profilDosen()->create([
            'nidn' => '0812345601',
            'prodi_id' => $this->prodi->id,
            'gelar' => 'M.T.',
        ]);

        $this->mahasiswa = User::factory()->create(['name' => 'Ahmad Syahrul Ramadhan']);
        $this->mahasiswa->perans()->sync([$peranMhs->id]);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010045',
            'prodi_id' => $this->prodi->id,
            'angkatan' => '2024',
            'tempat_lahir' => 'Sumbawa',
            'tanggal_lahir' => '2004-05-10',
            'alamat' => 'Jl. Olat Maras Sumbawa',
            'no_wa' => '081234567890',
        ]);

        // 4. Buat Pejabat Dekan Definitif (Muhamad Hidayat, Ph.D)
        $userDekan = User::factory()->create(['name' => 'Muhamad Hidayat, S.T., M.T., Ph.D.']);
        ProfilPejabat::firstOrCreate(
            ['jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem'],
            [
                'user_id' => $userDekan->id,
                'nip_nidn' => '0803097102',
                'no_wa' => '081234567890',
            ]
        );

        // 5. Periode Akademik Aktif
        $this->periode = PeriodeAkademik::factory()->aktif()->create([
            'nama' => 'Semester Ganjil 2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2027-01-31',
        ]);

        // 6. Pastikan Layanan 07 aktif dan terjadwal
        $this->layanan07 = Layanan::where('kode', '07')->firstOrFail();
        $this->layanan07->update(['is_active' => true]);

        JadwalLayanan::updateOrCreate(
            [
                'periode_id' => $this->periode->id,
                'layanan_id' => $this->layanan07->id,
            ],
            [
                'tanggal_buka' => '2026-09-01 00:00:00',
                'tanggal_tutup' => '2027-01-31 23:59:59',
                'is_active' => true,
            ]
        );
    }

    /**
     * 1. Uji Pengajuan Observasi Mandiri Berhasil Diserahkan (Alokasi Tiket & Snapshot).
     */
    public function test_pengajuan_observasi_mandiri_berhasil_diserahkan(): void
    {
        $payload = [
            'jenis_pengajuan' => 'Mandiri',
            'mata_kuliah' => 'Rekayasa Perangkat Lunak',
            'dosen_pengampu_id' => $this->dosen->id,
            'judul_tugas' => 'Analisis Tata Kelola Layanan IT',
            'nama_instansi' => 'Dinas Komunikasi Informatika Statistik dan Persandian',
            'alamat_instansi' => 'Jl. Garuda No. 1 Sumbawa Besar',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-15',
            'data_yang_dihimpun' => 'Arsitektur sistem informasi dan SOP penanganan tiket helpdesk',
        ];

        $response = $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan07->slug]), $payload);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $pengajuan = Pengajuan::where('user_id', $this->mahasiswa->id)
            ->where('layanan_id', $this->layanan07->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($pengajuan);
        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuan->status);
        $this->assertStringStartsWith('FRS-', $pengajuan->nomor_tiket);
        $this->assertEquals('Mandiri', $pengajuan->snapshot_data['data_form']['jenis_pengajuan']);
        $this->assertEquals('Rekayasa Perangkat Lunak', $pengajuan->snapshot_data['data_form']['mata_kuliah']);
        $this->assertNotEmpty($pengajuan->linimasa);
    }

    /**
     * 2. Uji Pengajuan Observasi Kelompok dengan Daftar Anggota Berhasil Disimpan.
     */
    public function test_pengajuan_observasi_kelompok_dengan_daftar_anggota_berhasil(): void
    {
        $payload = [
            'jenis_pengajuan' => 'Kelompok',
            'jumlah_anggota' => 3,
            'mata_kuliah' => 'Sistem Informasi Enterprise',
            'dosen_pengampu_id' => $this->dosen->id,
            'judul_tugas' => 'Audit Keamanan Sistem Perbankan Daerah',
            'nama_instansi' => 'Bank NTB Syariah Cabang Sumbawa',
            'alamat_instansi' => 'Jl. Kartini No. 10 Sumbawa',
            'tanggal_mulai' => '2026-12-05',
            'tanggal_selesai' => '2026-12-20',
            'data_yang_dihimpun' => 'Alur transaksi dan otentikasi teller',
            'anggota_kelompok' => [
                ['nama' => $this->mahasiswa->name, 'nim' => '2201010045', 'is_ketua' => true],
                ['nama' => 'Budi Santoso', 'nim' => '2201010046', 'is_ketua' => false],
                ['nama' => 'Citra Lestari', 'nim' => '2201010047', 'is_ketua' => false],
            ],
        ];

        $response = $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan07->slug]), $payload);

        $response->assertSessionHasNoErrors();

        $pengajuan = Pengajuan::where('user_id', $this->mahasiswa->id)
            ->where('layanan_id', $this->layanan07->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($pengajuan);
        $this->assertEquals(3, $pengajuan->anggotaKelompok()->count());
        $this->assertTrue($pengajuan->anggotaKelompok()->where('is_ketua', true)->exists());
    }

    /**
     * 3. Uji Pengajuan Kelompok Menolak NIM Ganda dan Melebihi Batas Maksimal (6 Orang).
     */
    public function test_pengajuan_observasi_kelompok_menolak_nim_ganda_dan_melebihi_batas(): void
    {
        // 3a. NIM Ganda
        $payloadNimGanda = [
            'jenis_pengajuan' => 'Kelompok',
            'mata_kuliah' => 'Jaringan Komputer',
            'dosen_pengampu_id' => $this->dosen->id,
            'judul_tugas' => 'Topik Observasi',
            'nama_instansi' => 'Instansi',
            'alamat_instansi' => 'Alamat',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-10',
            'data_yang_dihimpun' => 'Data',
            'anggota_kelompok' => [
                ['nama' => 'Ahmad', 'nim' => '2201010045', 'is_ketua' => true],
                ['nama' => 'Ahmad Kembar', 'nim' => '2201010045', 'is_ketua' => false],
            ],
        ];

        $respGanda = $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan07->slug]), $payloadNimGanda);

        $respGanda->assertSessionHasErrors('anggota_kelompok');

        // 3b. Melebihi Batas 6 Orang (7 Anggota)
        $payloadBanyak = [
            'jenis_pengajuan' => 'Kelompok',
            'mata_kuliah' => 'Jaringan Komputer',
            'dosen_pengampu_id' => $this->dosen->id,
            'judul_tugas' => 'Topik Observasi',
            'nama_instansi' => 'Instansi',
            'alamat_instansi' => 'Alamat',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-10',
            'data_yang_dihimpun' => 'Data',
            'anggota_kelompok' => [
                ['nama' => 'Mhs 1', 'nim' => '2201010001', 'is_ketua' => true],
                ['nama' => 'Mhs 2', 'nim' => '2201010002', 'is_ketua' => false],
                ['nama' => 'Mhs 3', 'nim' => '2201010003', 'is_ketua' => false],
                ['nama' => 'Mhs 4', 'nim' => '2201010004', 'is_ketua' => false],
                ['nama' => 'Mhs 5', 'nim' => '2201010005', 'is_ketua' => false],
                ['nama' => 'Mhs 6', 'nim' => '2201010006', 'is_ketua' => false],
                ['nama' => 'Mhs 7', 'nim' => '2201010007', 'is_ketua' => false],
            ],
        ];

        $respBanyak = $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan07->slug]), $payloadBanyak);

        $respBanyak->assertSessionHasErrors('anggota_kelompok');
    }

    /**
     * 4. Uji Validasi Periode: Tanggal Selesai Tidak Boleh Lebih Awal Dari Mulai.
     */
    public function test_validasi_periode_observasi_selesai_tidak_boleh_sebelum_mulai(): void
    {
        $payload = [
            'jenis_pengajuan' => 'Mandiri',
            'mata_kuliah' => 'Rekayasa Perangkat Lunak',
            'dosen_pengampu_id' => $this->dosen->id,
            'judul_tugas' => 'Analisis Tata Kelola Layanan IT',
            'nama_instansi' => 'Diskominfo Sumbawa',
            'alamat_instansi' => 'Jl. Garuda No. 1 Sumbawa',
            'tanggal_mulai' => '2026-12-20',
            'tanggal_selesai' => '2026-12-10', // Selesai lebih awal dari mulai
            'data_yang_dihimpun' => 'Data wawancara',
        ];

        $response = $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan07->slug]), $payload);

        $response->assertSessionHasErrors('tanggal_selesai');
    }

    /**
     * 5. Uji Verifikasi Admin Fakultas dan Penerbitan PDF Ber-QR Code (Nomor Pola OB).
     */
    public function test_verifikasi_admin_dan_penerbitan_pdf_observasi_ber_qr_code(): void
    {
        Storage::fake('local');

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan07->id,
            'nomor_tiket' => 'FRS-202611-0071',
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '2201010045',
                    'prodi' => 'Teknik Informatika',
                    'semester' => 'V (Lima)',
                    'kontak_cetak' => '081234567890',
                ],
                'data_form' => [
                    'jenis_pengajuan' => 'Mandiri',
                    'mata_kuliah' => 'Rekayasa Perangkat Lunak',
                    'dosen_pengampu' => 'Ir. Muhammad Jamil, M.T.',
                    'judul_tugas' => 'Perancangan Tata Kelola TI',
                    'nama_instansi' => 'Dinas Pendidikan Sumbawa',
                    'alamat_instansi' => 'Jl. Sudirman No. 5 Sumbawa',
                    'tanggal_mulai' => '2026-12-01',
                    'tanggal_selesai' => '2026-12-15',
                    'data_yang_dihimpun' => 'Data inventaris komputer sekolah',
                ],
            ],
        ]);

        // Verifikasi dan setujui oleh admin (langsung menerbitkan dokumen resmi 1 langkah)
        $respSetujui = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id), [
                'catatan' => 'Berkas dan rincian observasi lengkap dan valid.',
            ]);

        $respSetujui->assertRedirect();

        $pengajuan->refresh();
        $this->assertEquals(StatusPengajuan::Diterbitkan, $pengajuan->status);

        $dokumen = $pengajuan->dokumenSah;
        $this->assertNotNull($dokumen);
        $this->assertEquals(StatusDokumen::Sah, $dokumen->status);
        $this->assertStringContainsString('/UTS/FRS/OB/', $dokumen->nomor_surat);
        $this->assertEquals(32, strlen($dokumen->token_verifikasi));
        $this->assertTrue(Storage::disk('local')->exists($dokumen->path_berkas));
    }

    /**
     * 6. Uji Penerbitan Dokumen Observasi Kelompok Menghasilkan Lembar Lampiran Anggota.
     */
    public function test_penerbitan_dokumen_observasi_kelompok_menghasilkan_lampiran_tabel_anggota(): void
    {
        Storage::fake('local');

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan07->id,
            'nomor_tiket' => 'FRS-202611-0072',
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '2201010045',
                    'prodi' => 'Teknik Informatika',
                    'semester' => 'V (Lima)',
                    'kontak_cetak' => '081234567890',
                ],
                'data_form' => [
                    'jenis_pengajuan' => 'Kelompok',
                    'mata_kuliah' => 'Sistem Terdistribusi',
                    'dosen_pengampu' => 'Dosen Pengampu',
                    'judul_tugas' => 'Observasi Server Cloud',
                    'nama_instansi' => 'PT Telkom Sumbawa',
                    'alamat_instansi' => 'Jl. Diponegoro No. 8',
                    'tanggal_mulai' => '2026-12-05',
                    'tanggal_selesai' => '2026-12-20',
                    'data_yang_dihimpun' => 'Topologi dan bandwidth',
                ],
                'anggota_kelompok' => [
                    ['nama' => $this->mahasiswa->name, 'nim' => '2201010045', 'prodi' => 'Teknik Informatika', 'is_ketua' => true],
                    ['nama' => 'Bambang Sudarsono', 'nim' => '2201010048', 'prodi' => 'Teknik Informatika', 'is_ketua' => false],
                ],
            ],
        ]);

        $dokumen = app(PenerbitanService::class)->terbitkan($pengajuan, $this->adminFakultas);

        $this->assertNotNull($dokumen);
        $this->assertEquals(StatusDokumen::Sah, $dokumen->status);

        $pdfKonten = Storage::disk('local')->get($dokumen->path_berkas);
        $this->assertNotEmpty($pdfKonten);
    }

    /**
     * 7. Uji Halaman Verifikasi Publik Dokumen Observasi Sah dan Setelah Dibatalkan.
     */
    public function test_halaman_verifikasi_publik_dokumen_observasi_sah_dan_dibatalkan(): void
    {
        Storage::fake('local');

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan07->id,
            'nomor_tiket' => 'FRS-202611-0073',
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Ahmad Syahrul Ramadhan',
                    'nim' => '2201010045',
                    'prodi' => 'Teknik Informatika',
                    'semester' => 'V (Lima)',
                ],
                'data_form' => [
                    'jenis_pengajuan' => 'Mandiri',
                    'mata_kuliah' => 'Kecerdasan Buatan',
                    'dosen_pengampu' => 'Ir. Muhammad Jamil, M.T.',
                    'judul_tugas' => 'Penerapan Computer Vision',
                    'nama_instansi' => 'Polres Sumbawa',
                    'alamat_instansi' => 'Jl. Hasanuddin No. 1 Sumbawa',
                    'tanggal_mulai' => '2026-12-01',
                    'tanggal_selesai' => '2026-12-10',
                    'data_yang_dihimpun' => 'Rekaman kamera lalu lintas',
                ],
            ],
        ]);

        $dokumen = app(PenerbitanService::class)->terbitkan($pengajuan, $this->adminFakultas);

        // 7a. Periksa status Sah di URL publik
        $respVerifikasiSah = $this->get('/verifikasi/'.$dokumen->token_verifikasi);
        $respVerifikasiSah->assertStatus(200);
        $respVerifikasiSah->assertSee($dokumen->nomor_surat);
        $respVerifikasiSah->assertSee('DOKUMEN RESMI &amp; SAH', false);

        // 7b. Batalkan dokumen oleh Admin
        app(PenerbitanService::class)->batalkanDokumen($dokumen, 'Perubahan data instansi tujuan observasi', $this->adminFakultas);
        $dokumen->refresh();
        $this->assertEquals(StatusDokumen::Dibatalkan, $dokumen->status);

        // 7c. Periksa kembali di URL publik: status harus DIBATALKAN
        $respVerifikasiBatal = $this->get('/verifikasi/'.$dokumen->token_verifikasi);
        $respVerifikasiBatal->assertStatus(200);
        $respVerifikasiBatal->assertSee($dokumen->nomor_surat);
        $respVerifikasiBatal->assertSee('DIBATALKAN');
    }

    /**
     * 8. Uji Pengajuan Observasi Ditolak Saat Layanan Ditutup atau di Luar Jadwal.
     */
    public function test_pengajuan_observasi_ditolak_saat_layanan_ditutup(): void
    {
        // 8a. Saat Layanan Dinonaktifkan (is_active = false) -> HTTP 403 Forbidden
        $this->layanan07->update(['is_active' => false]);

        $payload = [
            'jenis_pengajuan' => 'Mandiri',
            'mata_kuliah' => 'Rekayasa Perangkat Lunak',
            'dosen_pengampu_id' => $this->dosen->id,
            'judul_tugas' => 'Analisis Tata Kelola Layanan IT',
            'nama_instansi' => 'Diskominfo Sumbawa',
            'alamat_instansi' => 'Jl. Garuda No. 1 Sumbawa',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-15',
            'data_yang_dihimpun' => 'Data arsitektur sistem',
        ];

        $response = $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan07->slug]), $payload);

        $response->assertForbidden();

        // 8b. Saat Jadwal Layanan Ditutup di Luar Periode Operasional -> HTTP 403 Forbidden
        $this->layanan07->update(['is_active' => true]);
        JadwalLayanan::where('layanan_id', $this->layanan07->id)->update(['is_active' => false]);

        $respJadwalTutup = $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan07->slug]), $payload);

        $respJadwalTutup->assertForbidden();
    }

    /**
     * 9. Uji Form Observasi Hanya Menampilkan Pemilih Dosen Wajib Tanpa Isian Manual.
     */
    public function test_form_observasi_hanya_menampilkan_pemilih_dosen_wajib_tanpa_isian_manual(): void
    {
        $responseForm = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', ['layanan' => $this->layanan07->slug]));

        $responseForm->assertOk();
        $responseForm->assertDontSee('Nama Dosen Pengampu (Manual / Luar Sistem)');
        $responseForm->assertDontSee('name="dosen_pengampu"', false);
        $responseForm->assertSee('Dosen Pengampu');
        $responseForm->assertSee('name="dosen_pengampu_id"', false);

        $payloadTanpaPemilihDosen = [
            'jenis_pengajuan' => 'Mandiri',
            'mata_kuliah' => 'Rekayasa Perangkat Lunak',
            'dosen_pengampu' => 'Dosen Manual Luar Sistem',
            'judul_tugas' => 'Analisis Tata Kelola Layanan IT',
            'nama_instansi' => 'Diskominfo Sumbawa',
            'alamat_instansi' => 'Jl. Garuda No. 1 Sumbawa',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-15',
            'data_yang_dihimpun' => 'Data arsitektur sistem',
        ];

        $responseSubmit = $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan07->slug]), $payloadTanpaPemilihDosen);

        $responseSubmit->assertSessionHasErrors('dosen_pengampu_id');
    }

    /**
     * 10. Uji Kolom Topik / Judul Tugas Observasi Memakai Lebar Penuh (md:col-span-2) Secara Konsisten.
     */
    public function test_kolom_judul_tugas_observasi_menggunakan_lebar_penuh_konsisten(): void
    {
        $responseForm = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', ['layanan' => $this->layanan07->slug]));

        $responseForm->assertOk();

        $htmlForm = $responseForm->getContent();
        $this->assertMatchesRegularExpression(
            '/<div\s+class="space-y-1\.5\s+md:col-span-2"[^>]*:data-field-error="galat\(\'judul_tugas\'\)[^"]*"[^>]*>/s',
            $htmlForm
        );

        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'FRS-2026-OBS-WIDTH-001',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan07->id,
            'periode_id' => $this->periode->id,
            'status' => StatusPengajuan::Diajukan,
            'langkah_saat_ini' => 1,
            'diajukan_pada' => now(),
            'snapshot_data' => [
                'data_form' => [
                    'jenis_pengajuan' => 'Mandiri',
                    'mata_kuliah' => 'Rekayasa Perangkat Lunak',
                    'dosen_pengampu_id' => $this->dosen->id,
                    'judul_tugas' => 'Analisis Tata Kelola Layanan IT',
                    'nama_instansi' => 'Diskominfo Sumbawa',
                    'alamat_instansi' => 'Jl. Garuda No. 1 Sumbawa',
                    'tanggal_mulai' => '2026-12-01',
                    'tanggal_selesai' => '2026-12-15',
                    'data_yang_dihimpun' => 'Data arsitektur sistem',
                ],
            ],
        ]);

        $rincian = collect($pengajuan->rincianFormUntukTampilan())->keyBy('kunci');
        $this->assertTrue($rincian->get('judul_tugas')['lebar_penuh']);

        $responseAntrean = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));

        $responseAntrean->assertOk();
        $this->assertMatchesRegularExpression(
            '/<div\s+class="md:col-span-2"\s*>.*?for="isian_judul_tugas"/s',
            $responseAntrean->getContent()
        );
    }

    /**
     * 11. Uji Dokumen Observasi Kelompok Menampilkan Tanggal Periode Asli di Surat Utama dan Lampiran serta Kolom Prodi Rata Tengah.
     */
    public function test_dokumen_observasi_kelompok_menampilkan_periode_asli_di_surat_utama_dan_prodi_rata_tengah(): void
    {
        $dataForm = [
            'jenis_pengajuan' => 'Kelompok',
            'mata_kuliah' => 'Sistem Terdistribusi',
            'dosen_pengampu_id' => $this->dosen->id,
            'judul_tugas' => 'Observasi Server Cloud',
            'nama_instansi' => 'PT Telkom Sumbawa',
            'alamat_instansi' => 'Jl. Diponegoro No. 8',
            'tanggal_mulai' => '2026-12-05',
            'tanggal_selesai' => '2026-12-20',
            'data_yang_dihimpun' => 'Topologi dan bandwidth',
            'anggota_kelompok' => [
                ['nama' => $this->mahasiswa->name, 'nim' => '2201010045', 'prodi' => 'Teknik Informatika', 'is_ketua' => true],
                ['nama' => 'Bambang Sudarsono', 'nim' => '2201010048', 'prodi' => 'Teknik Informatika', 'is_ketua' => false],
                ['nama' => 'Citra Lestari', 'nim' => '2201010049', 'prodi' => 'Teknik Elektro', 'is_ketua' => false],
            ],
        ];

        $susunan = app(PenerbitanService::class)->susunPratinjauPemohon($this->mahasiswa, $this->layanan07, $dataForm);
        $html = view($susunan[0]['view'], $susunan[0]['data'])->render();

        $bagian = explode('<div class="page-break"></div>', $html, 2);
        $this->assertCount(2, $bagian);
        [$halamanUtama, $halamanLampiran] = $bagian;

        $this->assertMatchesRegularExpression(
            '/<td class="label">Periode Observasi<\/td>\s*<td class="titik-dua">:<\/td>\s*<td class="nilai">05 s\.d\. 20 Desember 2026<\/td>/s',
            $halamanUtama
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<td class="label">Periode Observasi<\/td>\s*<td class="titik-dua">:<\/td>\s*<td class="nilai"><em>Terlampir<\/em><\/td>/s',
            $halamanUtama
        );
        $this->assertMatchesRegularExpression(
            '/<td class="label"[^>]*>Nama<\/td>\s*<td class="titik-dua">:<\/td>\s*<td class="nilai"><em>Terlampir<\/em><\/td>/s',
            $halamanUtama
        );

        $this->assertMatchesRegularExpression(
            '/<td rowspan="3"[^>]*>05 s\.d\. 20 Desember 2026<\/td>/s',
            $halamanLampiran
        );
        $this->assertSame(2, substr_count($halamanLampiran, '<td style="text-align: center;">Teknik Informatika</td>'));
        $this->assertSame(1, substr_count($halamanLampiran, '<td style="text-align: center;">Teknik Elektro</td>'));
        $this->assertStringNotContainsString('<td>Teknik Informatika</td>', $halamanLampiran);
        $this->assertStringNotContainsString('<td>Teknik Elektro</td>', $halamanLampiran);
    }

    /**
     * 12. Uji Pratinjau HTTP Pemohon dan Admin Fakultas untuk Observasi Kelompok Menghasilkan PDF Valid.
     */
    public function test_http_pratinjau_pemohon_dan_admin_observasi_kelompok_menghasilkan_pdf_valid(): void
    {
        Storage::fake('local');

        $payload = [
            'jenis_pengajuan' => 'Kelompok',
            'mata_kuliah' => 'Sistem Terdistribusi',
            'dosen_pengampu_id' => $this->dosen->id,
            'judul_tugas' => 'Observasi Server Cloud',
            'nama_instansi' => 'PT Telkom Sumbawa',
            'alamat_instansi' => 'Jl. Diponegoro No. 8',
            'tanggal_mulai' => '2026-12-05',
            'tanggal_selesai' => '2026-12-20',
            'data_yang_dihimpun' => 'Topologi dan bandwidth',
            'anggota_kelompok' => [
                ['nama' => $this->mahasiswa->name, 'nim' => '2201010045', 'is_ketua' => true],
                ['nama' => 'Bambang Sudarsono', 'nim' => '2201010048', 'is_ketua' => false],
            ],
        ];

        $respPost = $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.pratinjau', ['layanan' => $this->layanan07->slug]), $payload);

        $respPost->assertStatus(303);
        $urlTampil = $respPost->headers->get('Location');
        $this->assertNotNull($urlTampil);

        $respPdfPemohon = $this->actingAs($this->mahasiswa)->get($urlTampil);
        $respPdfPemohon->assertOk();
        $this->assertSame('application/pdf', $respPdfPemohon->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $respPdfPemohon->getContent());

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan07->id,
            'nomor_tiket' => 'FRS-202612-0079',
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '2201010045',
                    'prodi' => 'Teknik Informatika',
                    'semester' => 'V (Lima)',
                    'kontak_cetak' => '081234567890',
                ],
                'data_form' => $payload,
                'anggota_kelompok' => [
                    ['nama' => $this->mahasiswa->name, 'nim' => '2201010045', 'prodi' => 'Teknik Informatika', 'is_ketua' => true],
                    ['nama' => 'Bambang Sudarsono', 'nim' => '2201010048', 'prodi' => 'Teknik Informatika', 'is_ketua' => false],
                ],
            ],
        ]);

        $respPdfAdmin = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.pratinjau', $pengajuan->id));

        $respPdfAdmin->assertOk();
        $this->assertSame('application/pdf', $respPdfAdmin->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $respPdfAdmin->getContent());
    }
}
