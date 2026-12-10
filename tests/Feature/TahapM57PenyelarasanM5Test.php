<?php

namespace Tests\Feature;

use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Models\Berkas;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Services\TransisiStatusService;
use Database\Seeders\AkunSuperAdminSeeder;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class TahapM57PenyelarasanM5Test extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $dekan;

    protected User $adminFakultas;

    protected User $mahasiswa;

    protected Layanan $layanan10;

    protected Layanan $layanan11;

    protected Layanan $layanan13;

    protected Layanan $layanan06;

    protected Prodi $prodi;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(LayananKatalogSeeder::class);

        $this->prodi = Prodi::where('kode', 'IF')->first() ?? Prodi::first();

        // 1. Super Admin
        $this->superAdmin = User::factory()->create([
            'name' => 'Super Administrator FRS',
            'email' => 'superadmin.m57@uts.ac.id',
        ]);
        $this->superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        // 2. Dekan FRS Definitif (Muhamad Hidayat, Ph.D)
        $this->dekan = User::factory()->create([
            'name' => 'Muhamad Hidayat, Ph.D',
            'email' => 'dekan.m57@uts.ac.id',
        ]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $this->dekan->id,
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
            'nip_nidn' => '0803097102',
            'no_wa' => '081234567890',
            'aktif' => true,
        ]);

        // 3. Admin Fakultas
        $this->adminFakultas = User::factory()->create([
            'name' => 'Staf Tata Usaha FRS',
            'email' => 'admin.m57@uts.ac.id',
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        // 4. Mahasiswa
        $this->mahasiswa = User::factory()->create([
            'name' => 'Rahmat Hidayatullah',
            'email' => 'rahmat.m57@uts.ac.id',
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodi->id,
            'nim' => '2201010077',
            'angkatan' => (string) now()->year,
            'no_wa' => '087811223344',
            'alamat' => 'Sumbawa Besar',
        ]);

        $this->layanan10 = Layanan::where('kode', '10')->firstOrFail();
        $this->layanan11 = Layanan::where('kode', '11')->firstOrFail();
        $this->layanan13 = Layanan::where('kode', '13')->firstOrFail();
        $this->layanan06 = Layanan::where('kode', '06')->firstOrFail();

        $this->layanan10->update(['is_active' => true]);
        $this->layanan11->update(['is_active' => true]);
        $this->layanan13->update(['is_active' => true]);
        $this->layanan06->update(['is_active' => true]);

        PeriodeAkademik::firstOrCreate([
            'nama' => 'Semester Ganjil 2026/2027',
        ], [
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'Ganjil',
            'tanggal_mulai' => now()->subMonth(),
            'tanggal_selesai' => now()->addMonths(5),
            'is_active' => true,
        ]);
    }

    /**
     * Uji Keputusan K1: Mahasiswa di semester 1 bebas mengajukan cuti,
     * tetapi akumulasi durasi cuti dibatasi maksimal 2 semester.
     */
    public function test_k1_cuti_bebas_di_semester_awal_tetapi_akumulasi_maksimal_dua_semester(): void
    {
        // 1. Pengajuan cuti pertama: 1 semester pada mahasiswa semester 1 -> Sukses
        $pengajuan1 = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan10->id,
            'status' => StatusPengajuan::Draf,
        ]);

        foreach ($this->layanan10->persyaratan()->where('wajib', true)->get() as $syarat) {
            $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
                'persyaratan' => $syarat->id,
                'pengajuan' => $pengajuan1->id,
            ]), ['berkas' => UploadedFile::fake()->create("{$syarat->kode_slot}.pdf", 100, 'application/pdf')]);
        }

        $res1 = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan10->slug,
            'pengajuan' => $pengajuan1->id,
        ]), [
            'sks_lulus' => 20,
            'ipk' => '3.50',
            'durasi_semester' => '1 Semester',
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
            'alasan_cuti' => 'Alasan finansial keluarga untuk satu semester.',
        ]);
        $res1->assertSessionHasNoErrors();
        $pengajuan1->refresh();
        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuan1->status);

        // Simulasikan pengajuan 1 disetujui / diterbitkan (1 semester terpakai)
        $pengajuan1->update(['status' => StatusPengajuan::Diterbitkan]);

        // 2. Pengajuan cuti kedua: Mahasiswa mencoba mengajukan lagi 2 semester -> Melebihi akumulasi (1 + 2 = 3 > 2)
        $pengajuan2 = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan10->id,
            'status' => StatusPengajuan::Draf,
        ]);

        foreach ($this->layanan10->persyaratan()->where('wajib', true)->get() as $syarat) {
            $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
                'persyaratan' => $syarat->id,
                'pengajuan' => $pengajuan2->id,
            ]), ['berkas' => UploadedFile::fake()->create("{$syarat->kode_slot}.pdf", 100, 'application/pdf')]);
        }

        $res2 = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan10->slug,
            'pengajuan' => $pengajuan2->id,
        ]), [
            'sks_lulus' => 20,
            'ipk' => '3.50',
            'durasi_semester' => '2 Semester',
            'semester_mulai' => 'Genap',
            'tahun_akademik_mulai' => '2026/2027',
            'alasan_cuti' => 'Ingin cuti lagi selama 2 semester.',
        ]);
        $res2->assertSessionHasErrors(['durasi_semester']);

        // 3. Pengajuan cuti dengan 1 semester -> Akumulasi pas 2 semester (1 + 1 = 2) -> Sukses
        $res3 = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan10->slug,
            'pengajuan' => $pengajuan2->id,
        ]), [
            'sks_lulus' => 20,
            'ipk' => '3.50',
            'durasi_semester' => '1 Semester',
            'semester_mulai' => 'Genap',
            'tahun_akademik_mulai' => '2026/2027',
            'alasan_cuti' => 'Melanjutkan cuti 1 semester lagi.',
        ]);
        $res3->assertSessionHasNoErrors();
        $pengajuan2->refresh();
        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuan2->status);

        // 4. Pengajuan cuti ketiga saat pengajuan 2 masih Diajukan -> ikut dihitung (1 + 1 + 1 = 3 > 2) -> Ditolak
        $pengajuan3 = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan10->id,
            'status' => StatusPengajuan::Draf,
        ]);

        foreach ($this->layanan10->persyaratan()->where('wajib', true)->get() as $syarat) {
            $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
                'persyaratan' => $syarat->id,
                'pengajuan' => $pengajuan3->id,
            ]), ['berkas' => UploadedFile::fake()->create("{$syarat->kode_slot}.pdf", 100, 'application/pdf')]);
        }

        $res4 = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan10->slug,
            'pengajuan' => $pengajuan3->id,
        ]), [
            'sks_lulus' => 20,
            'ipk' => '3.50',
            'durasi_semester' => '1 Semester',
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2027/2028',
            'alasan_cuti' => 'Mencoba melebihi kuota cuti 2 semester.',
        ]);
        $res4->assertSessionHasErrors(['durasi_semester']);

        // 5. Persetujuan langsung via TransisiStatusService juga menolak jika akumulasi > 2 semester
        $pengajuan2->update(['status' => StatusPengajuan::Diterbitkan]);
        $pengajuan3->update([
            'status' => StatusPengajuan::DalamVerifikasi,
            'snapshot_data' => [
                'pemohon' => ['nama' => $this->mahasiswa->name],
                'data_form' => ['durasi_semester' => '1 Semester'],
            ],
        ]);

        $this->expectException(ValidationException::class);
        app(TransisiStatusService::class)->setujui($pengajuan3->fresh(), $this->dekan);
    }

    /**
     * Uji Keputusan K2 & K3: Layanan 10 memiliki slot pembayaran registrasi cuti 25% (cuti_bukti_bayar_25)
     * dan Layanan 11 memiliki slot bukti bayar SPP (aktif_bukti_bayar_spp).
     */
    public function test_k2_k3_persyaratan_keuangan_layanan_cuti_dan_aktif_kembali(): void
    {
        // Periksa slot Layanan 10
        $slotCuti25 = $this->layanan10->persyaratan()->where('kode_slot', 'cuti_bukti_bayar_25')->first();
        $this->assertNotNull($slotCuti25);
        $this->assertTrue($slotCuti25->wajib);

        // Periksa slot Layanan 11
        $slotAktifSpp = $this->layanan11->persyaratan()->where('kode_slot', 'aktif_bukti_bayar_spp')->first();
        $this->assertNotNull($slotAktifSpp);
        $this->assertTrue($slotAktifSpp->wajib);

        // Total persyaratan wajib Layanan 10 (cuti_ket_fakultas opsional sejak penyelarasan M5)
        $this->assertEquals(6, $this->layanan10->persyaratan()->where('wajib', true)->count());
    }

    /**
     * Uji Keputusan K8: Penomoran Cuti Akademik (FCA) dan Aktif Kuliah Kembali (FAK)
     * menggunakan kode surat mandiri dan tidak memakai nomor urut SPP.
     */
    public function test_k8_penomoran_fca_dan_fak_terisolasi_dari_spp(): void
    {
        $this->assertEquals(KodeSurat::FCA, $this->layanan10->kode_surat_bawaan);
        $this->assertEquals(KodeSurat::FAK, $this->layanan11->kode_surat_bawaan);

        // Terbitkan Cuti Akademik
        $pengajuanCuti = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan10->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => ['nama' => $this->mahasiswa->name, 'nim' => '2201010077', 'prodi' => 'Informatika'],
                'data_form' => [
                    'sks_lulus' => 60,
                    'ipk' => '3.40',
                    'durasi_semester' => '1 Semester',
                    'semester_mulai' => 'Ganjil',
                    'tahun_akademik_mulai' => '2026/2027',
                    'alasan_cuti' => 'Urusan keluarga mendesak.',
                ],
            ],
        ]);

        $this->actingAs($this->dekan)->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuanCuti->id));
        $pengajuanCuti->refresh();

        $this->assertEquals(StatusPengajuan::Diterbitkan, $pengajuanCuti->status);
        $dokumenCuti = $pengajuanCuti->dokumenSah;
        $this->assertNotNull($dokumenCuti);
        $this->assertStringContainsString('/FCA/', $dokumenCuti->nomor_dokumen);
        $this->assertEquals(KodeSurat::FCA, $dokumenCuti->kode_surat);

        // Terbitkan Aktif Kuliah Kembali
        $pengajuanAktif = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan11->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => ['nama' => $this->mahasiswa->name, 'nim' => '2201010077', 'prodi' => 'Informatika'],
                'data_form' => [
                    'kategori_pemohon' => 'Cuti Resmi',
                    'nomor_surat_cuti' => $dokumenCuti->nomor_dokumen,
                    'semester_aktif' => 'Genap',
                    'tahun_akademik_aktif' => '2026/2027',
                    'alasan_pengaktifan' => 'Sudah siap aktif kembali.',
                ],
            ],
        ]);

        $this->actingAs($this->dekan)->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuanAktif->id));
        $pengajuanAktif->refresh();

        $this->assertEquals(StatusPengajuan::Diterbitkan, $pengajuanAktif->status);
        $dokumenAktif = $pengajuanAktif->dokumenSah;
        $this->assertNotNull($dokumenAktif);
        $this->assertStringContainsString('/FAK/', $dokumenAktif->nomor_dokumen);
        $this->assertEquals(KodeSurat::FAK, $dokumenAktif->kode_surat);

        // Terbitkan Layanan 06 (SPP) untuk membuktikan nomor urut SPP independen
        $pengajuan06 = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan06->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => ['nama' => $this->mahasiswa->name, 'nim' => '2201010077', 'prodi' => 'Informatika'],
                'data_form' => [
                    'judul_penelitian' => 'Analisis Pengenalan Pola Algoritma Deep Learning',
                    'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                    'jabatan_tujuan' => 'Kepala Dinas Kominfo',
                    'nama_instansi' => 'Dinas Kominfo Sumbawa',
                    'alamat_instansi' => 'Jl. Garuda No. 2, Sumbawa Besar',
                    'tanggal_mulai' => now()->toDateString(),
                    'tanggal_selesai' => now()->addMonth()->toDateString(),
                ],
            ],
        ]);

        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan06->id));
        $pengajuan06->refresh();

        $dokumen06 = $pengajuan06->dokumenSah;
        $this->assertNotNull($dokumen06);
        $this->assertStringContainsString('/SPP/', $dokumen06->nomor_dokumen);
        $this->assertEquals(KodeSurat::SPP, $dokumen06->kode_surat);
    }

    /**
     * Uji Keputusan K5: Slot naskah Turnitin menerima DOC, DOCX, dan PDF,
     * serta evaluasi interval similarity selaras D7.
     */
    public function test_k5_turnitin_ekstensi_naskah_dan_kategori_d7(): void
    {
        $slotNaskah = $this->layanan13->persyaratan()->where('kode_slot', 'turnitin_naskah')->first();
        $this->assertNotNull($slotNaskah);
        $this->assertStringContainsString('PDF', $slotNaskah->format_diizinkan);
        $this->assertStringContainsString('DOC', $slotNaskah->format_diizinkan);
        $this->assertStringContainsString('DOCX', $slotNaskah->format_diizinkan);

        // Uji interval D7 pada aksi catatHasilTurnitin (alur 3 tahap: Tahap 2 Disetujui -> Simpan & Terbitkan ke Tahap 3)
        $kasusInterval = [
            ['persen' => 25, 'kelolosan' => 'LOLOS', 'kategori' => 'Tidak Terindikasi Plagiat'],
            ['persen' => 35, 'kelolosan' => 'TIDAK LOLOS', 'kategori' => 'Revisi Minor'],
            ['persen' => 60, 'kelolosan' => 'TIDAK LOLOS', 'kategori' => 'Revisi Mayor'],
            ['persen' => 80, 'kelolosan' => 'TIDAK LOLOS', 'kategori' => 'Revisi Total'],
        ];

        foreach ($kasusInterval as $indeks => $kasus) {
            $pengajuanTurnitin = Pengajuan::create([
                'user_id' => $this->mahasiswa->id,
                'layanan_id' => $this->layanan13->id,
                'status' => StatusPengajuan::Disetujui,
                'langkah_saat_ini' => 'uji_turnitin',
                'snapshot_data' => [
                    'pemohon' => ['nama' => $this->mahasiswa->name],
                    'data_form' => ['judul_skripsi' => 'Pengembangan Sistem Administrasi FRS'],
                ],
            ]);

            $this->actingAs($this->adminFakultas)->post(
                route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuanTurnitin->id),
                [
                    'persentase_similaritas' => $kasus['persen'],
                    'tanggal_pemeriksaan' => now()->toDateString(),
                    'laporan_turnitin' => UploadedFile::fake()->create("laporan_turnitin_k5_{$indeks}.pdf", 512, 'application/pdf'),
                ]
            )->assertSessionHasNoErrors();

            $pengajuanTurnitin->refresh();
            $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuanTurnitin->status);
            $this->assertEquals($kasus['kelolosan'], $pengajuanTurnitin->snapshot_data['hasil_turnitin']['status_kelolosan']);
            $this->assertEquals($kasus['kategori'], $pengajuanTurnitin->snapshot_data['hasil_turnitin']['kategori']);
        }
    }

    /**
     * Uji Keputusan K9: Penandatangan snapshot pada dokumen terbit memuat nama
     * Muhamad Hidayat, Ph.D dan NIDN 0803097102.
     */
    public function test_k9_nama_dekan_definitif_pada_dokumen_terbit(): void
    {
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan06->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => ['nama' => $this->mahasiswa->name, 'nim' => '2201010077', 'prodi' => 'Informatika'],
                'data_form' => [
                    'judul_penelitian' => 'Studi Komparasi Pengenalan Suara',
                    'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                    'jabatan_tujuan' => 'Pimpinan Riset',
                    'nama_instansi' => 'PT. Inovasi Riset Sumbawa',
                    'alamat_instansi' => 'Sumbawa',
                    'tanggal_mulai' => now()->toDateString(),
                    'tanggal_selesai' => now()->addMonths(2)->toDateString(),
                ],
            ],
        ]);

        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan->id));
        $pengajuan->refresh();

        $dokumen = $pengajuan->dokumenSah;
        $this->assertNotNull($dokumen);
        $this->assertEquals('Muhamad Hidayat, Ph.D', $dokumen->penandatangan_snapshot['nama']);
        $this->assertEquals('0803097102', $dokumen->penandatangan_snapshot['nidn']);
    }

    /**
     * Uji Keputusan K10: AkunSuperAdminSeeder melarang kata sandi bawaan kosong pada lingkungan produksi.
     */
    public function test_k10_seeder_guard_pada_lingkungan_produksi(): void
    {
        $originalEnv = app()->environment();
        $originalPassword = config('frs.superadmin.password');

        try {
            App::detectEnvironment(fn () => 'production');
            config(['frs.superadmin.password' => null]);

            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('SUPERADMIN_PASSWORD wajib diisi pada lingkungan production');

            $seeder = new AkunSuperAdminSeeder;
            $seeder->run();
        } finally {
            config(['frs.superadmin.password' => $originalPassword]);
            App::detectEnvironment(fn () => $originalEnv);
        }
    }

    protected function tearDown(): void
    {
        App::detectEnvironment(fn () => 'testing');
        parent::tearDown();
    }

    /**
     * Uji Keputusan K11: Berkas sensitif (naskah skripsi, bukti bayar, dsb.) otomatis ditandai sensitif = true,
     * dan config retensi arsip terdefinisi 3 tahun.
     */
    public function test_k11_sensitivitas_berkas_dan_retensi_arsip(): void
    {
        $this->assertEquals(3, config('frs.arsip.masa_retensi_tahun'));

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan13->id,
            'status' => StatusPengajuan::Draf,
        ]);

        $slotNaskah = $this->layanan13->persyaratan()->where('kode_slot', 'turnitin_naskah')->firstOrFail();

        $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
            'persyaratan' => $slotNaskah->id,
            'pengajuan' => $pengajuan->id,
        ]), ['berkas' => UploadedFile::fake()->create('naskah_skripsi.pdf', 500, 'application/pdf')]);

        $berkas = Berkas::where('pengajuan_id', $pengajuan->id)
            ->where('persyaratan_id', $slotNaskah->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($berkas);
        $this->assertTrue($berkas->sensitif, 'Berkas naskah skripsi harus otomatis bertanda sensitif = true');
    }

    /**
     * Uji Keputusan K12: Penyerahan pengajuan membekukan snapshot persyaratan layanan
     * ke dalam snapshot_data['persyaratan'].
     */
    public function test_k12_snapshot_persyaratan_dibekukan_saat_pengajuan_dikirim(): void
    {
        $dosen = User::factory()->create(['name' => 'Ir. Muhammad Ikhsan, M.Kom.']);
        $dosen->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $dosen->id,
            'prodi_id' => $this->prodi->id,
            'nidn' => '0810108001',
            'no_wa' => '081298765431',
        ]);

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan06->id,
            'status' => StatusPengajuan::Draf,
        ]);

        $res = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan06->slug,
            'pengajuan' => $pengajuan->id,
        ]), [
            'judul_penelitian' => 'Penerapan Deep Learning pada Citra Satelit',
            'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
            'pembimbing_1_id' => $dosen->id,
            'jabatan_tujuan' => 'Kepala Balai Riset',
            'nama_instansi' => 'Balai Riset Sumbawa',
            'alamat_instansi' => 'Jl. Garuda No. 10',
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addMonth()->toDateString(),
        ]);

        $res->assertSessionHasNoErrors();
        $pengajuan->refresh();

        $this->assertIsArray($pengajuan->snapshot_data);
        $this->assertArrayHasKey('persyaratan', $pengajuan->snapshot_data);
        $this->assertNotEmpty($pengajuan->snapshot_data['persyaratan']);
        $this->assertEquals('surat_persetujuan_pembimbing', $pengajuan->snapshot_data['persyaratan'][0]['kode_slot']);
    }
}
