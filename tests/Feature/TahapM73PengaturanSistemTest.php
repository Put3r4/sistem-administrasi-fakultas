<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\Peran;
use App\Models\User;
use App\Services\PengaturanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TahapM73PengaturanSistemTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $mahasiswa;

    protected User $dosen;

    protected User $dekan;

    protected PengaturanService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(PengaturanService::class);
        $this->service->clearCache();

        $peranSA = Peran::firstOrCreate(['kode' => PeranKode::SuperAdmin->value], ['nama' => 'Super Admin']);
        $peranAF = Peran::firstOrCreate(['kode' => PeranKode::AdminFakultas->value], ['nama' => 'Admin Fakultas']);
        $peranMhs = Peran::firstOrCreate(['kode' => PeranKode::Mahasiswa->value], ['nama' => 'Mahasiswa']);
        $peranDsn = Peran::firstOrCreate(['kode' => PeranKode::Dosen->value], ['nama' => 'Dosen']);
        $peranDekan = Peran::firstOrCreate(['kode' => PeranKode::Dekan->value], ['nama' => 'Dekan']);

        $this->superAdmin = User::factory()->create(['status_akun' => 'aktif']);
        $this->superAdmin->perans()->attach($peranSA);

        $this->adminFakultas = User::factory()->create(['status_akun' => 'aktif']);
        $this->adminFakultas->perans()->attach($peranAF);

        $this->mahasiswa = User::factory()->create(['status_akun' => 'aktif']);
        $this->mahasiswa->perans()->attach($peranMhs);

        $this->dosen = User::factory()->create(['status_akun' => 'aktif']);
        $this->dosen->perans()->attach($peranDsn);

        $this->dekan = User::factory()->create(['status_akun' => 'aktif']);
        $this->dekan->perans()->attach($peranDekan);
    }

    /**
     * 1. Uji Otorisasi: Hanya Super Admin yang berhak mengakses & memperbarui pengaturan (peran lain 403).
     */
    public function test_hanya_super_admin_yang_dapat_mengakses_dan_mengubah_pengaturan(): void
    {
        // A. Super Admin dapat membuka halaman pengaturan (200)
        $respSA = $this->actingAs($this->superAdmin)->get(route('dasbor.super-admin.pengaturan-sistem'));
        $respSA->assertOk();
        $respSA->assertSee('Pengaturan Terpusat Institusi');
        $respSA->assertSee('Dekanat');
        $respSA->assertSee('Ambil Lokasi Saat Ini');

        // B. Peran lain dilarang keras (403 Forbidden)
        $penggunaDilarang = [$this->adminFakultas, $this->mahasiswa, $this->dosen, $this->dekan];

        foreach ($penggunaDilarang as $user) {
            $this->actingAs($user)->get(route('dasbor.super-admin.pengaturan-sistem'))
                ->assertForbidden();

            $this->actingAs($user)->put(route('dasbor.super-admin.pengaturan-sistem.update'), [
                'instansi_nama_fakultas' => 'Fakultas Rekayasa Sistem Baru',
                'instansi_nama_universitas' => 'UTS',
            ])->assertForbidden();
        }
    }

    /**
     * 2. Uji Layanan Service & Cache: set dan get serta pembersihan cache otomatis.
     */
    public function test_pengaturan_service_set_dan_get_serta_pembersihan_cache(): void
    {
        $this->service->set('kontak_email_tu', 'tu.frs@uts.ac.id', $this->superAdmin->id);

        // Ambil via helper global setting()
        $this->assertEquals('tu.frs@uts.ac.id', setting('kontak_email_tu'));

        // Ubah langsung dan pastikan cache diperbarui secara instan
        $this->service->set('kontak_email_tu', 'layanan.frs@uts.ac.id', $this->superAdmin->id);
        $this->assertEquals('layanan.frs@uts.ac.id', setting('kontak_email_tu'));

        // Cek fallback default jika kunci tidak ditemukan
        $this->assertEquals('Nilai Bawaan', setting('kunci_tidak_ada_xyz', 'Nilai Bawaan'));
    }

    /**
     * 3. Uji Validasi Input: WhatsApp, Email, Titik Koordinat Peta, dan Tautan Domain Maps.
     */
    public function test_validasi_formulir_pengaturan_sistem(): void
    {
        // A. WhatsApp tidak sah (memuat huruf)
        $respWaSalah = $this->actingAs($this->superAdmin)->put(route('dasbor.super-admin.pengaturan-sistem.update'), [
            'instansi_nama_fakultas' => 'Fakultas Rekayasa Sistem',
            'instansi_nama_universitas' => 'Universitas Teknologi Sumbawa',
            'kontak_whatsapp_tu' => 'nomor-wa-palsu-123',
        ]);
        $respWaSalah->assertSessionHasErrors('kontak_whatsapp_tu');

        // B. Email salah format
        $respEmailSalah = $this->actingAs($this->superAdmin)->put(route('dasbor.super-admin.pengaturan-sistem.update'), [
            'instansi_nama_fakultas' => 'Fakultas Rekayasa Sistem',
            'instansi_nama_universitas' => 'Universitas Teknologi Sumbawa',
            'kontak_email_tu' => 'bukan-email-valid',
        ]);
        $respEmailSalah->assertSessionHasErrors('kontak_email_tu');

        // C. Koordinat lintang di luar batas (-90 s.d 90)
        $respLatSalah = $this->actingAs($this->superAdmin)->put(route('dasbor.super-admin.pengaturan-sistem.update'), [
            'instansi_nama_fakultas' => 'Fakultas Rekayasa Sistem',
            'instansi_nama_universitas' => 'Universitas Teknologi Sumbawa',
            'kontak_peta_lat' => '125.50', // Di luar -90 s.d 90
        ]);
        $respLatSalah->assertSessionHasErrors('kontak_peta_lat');

        // D. Tautan Peta bukan ke maps.app.goo.gl atau google.com/maps
        $respTautanSalah = $this->actingAs($this->superAdmin)->put(route('dasbor.super-admin.pengaturan-sistem.update'), [
            'instansi_nama_fakultas' => 'Fakultas Rekayasa Sistem',
            'instansi_nama_universitas' => 'Universitas Teknologi Sumbawa',
            'kontak_peta_tautan' => 'https://bing.com/maps',
        ]);
        $respTautanSalah->assertSessionHasErrors('kontak_peta_tautan');

        // E. Data Sah Diterima Penuh
        $respSah = $this->actingAs($this->superAdmin)->put(route('dasbor.super-admin.pengaturan-sistem.update'), [
            'instansi_nama_fakultas' => 'Fakultas Rekayasa Sistem',
            'instansi_nama_universitas' => 'Universitas Teknologi Sumbawa',
            'kontak_whatsapp_tu' => '6281353840363',
            'kontak_email_tu' => 'frs@uts.ac.id',
            'kontak_peta_lat' => '-8.570304',
            'kontak_peta_lng' => '117.431663',
            'kontak_peta_tautan' => 'https://maps.app.goo.gl/WHgEa5Gvd6cE2tDf7',
            'footer_teks' => 'Sistem Administrasi Terpadu FRS UTS 2026',
        ]);
        $respSah->assertRedirect(route('dasbor.super-admin.pengaturan-sistem'));
        $respSah->assertSessionHas('sukses');
    }

    /**
     * 4. Uji Elemen Kosong Tersembunyi pada Halaman Publik & Pencatatan Audit Log.
     */
    public function test_elemen_kontak_kosong_tersembunyi_dan_audit_log_tercatat(): void
    {
        // Kosongkan koordinat peta dan nomor whatsapp
        $this->service->set('kontak_peta_lat', null, $this->superAdmin->id);
        $this->service->set('kontak_peta_lng', null, $this->superAdmin->id);
        $this->service->set('kontak_whatsapp_tu', null, $this->superAdmin->id);

        $respKontak = $this->get(route('kontak'));
        $respKontak->assertOk();

        // Iframe peta & WhatsApp harus tidak muncul saat nilainya kosong
        $respKontak->assertDontSee('<iframe', false);
        $respKontak->assertDontSee('WhatsApp Tata Usaha FRS');

        // Perbarui via antarmuka controller untuk menguji pencatatan audit log
        $this->actingAs($this->superAdmin)->put(route('dasbor.super-admin.pengaturan-sistem.update'), [
            'instansi_nama_fakultas' => 'Fakultas Rekayasa Sistem UTS',
            'instansi_nama_universitas' => 'Universitas Teknologi Sumbawa',
            'kontak_email_tu' => 'sekretariat.frs@uts.ac.id',
        ]);

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'ubah_pengaturan_sistem',
            'objek_tipe' => 'pengaturan_sistem',
        ]);
    }

    /**
     * 5. Uji Integritas Dokumen: Dokumen terbit lama tidak berubah setelah pengaturan diubah.
     */
    public function test_dokumen_terbit_lama_tidak_berubah_saat_pengaturan_diubah(): void
    {
        $layanan = Layanan::firstOrCreate(
            ['kode' => '01'],
            ['nama' => 'Surat Keterangan Aktif Kuliah', 'slug' => 'surat-aktif-kuliah', 'kelompok' => 'surat', 'aktif' => true]
        );

        $pengajuan = Pengajuan::factory()->create([
            'layanan_id' => $layanan->id,
            'user_id' => $this->mahasiswa->id,
            'status' => StatusPengajuan::Selesai,
        ]);

        $dokumenLama = Dokumen::factory()->create([
            'pengajuan_id' => $pengajuan->id,
            'nomor_surat' => '001/UTS.FRS/SK.K/II/2026',
            'penandatangan_snapshot' => [
                'nama' => 'Muhamad Hidayat, Ph.D',
                'nidn' => '0803097102',
                'jabatan' => 'Dekan Fakultas Rekayasa Sistem',
            ],
            'diterbitkan_pada' => now()->subDays(5),
        ]);

        // Ubah pengaturan global institusi
        $this->service->set('instansi_nama_fakultas', 'Fakultas Teknik & Rekayasa Baru', $this->superAdmin->id);
        $this->service->set('footer_teks', 'Footer Sistem Versi Terbaru 2027', $this->superAdmin->id);

        // Dokumen lama yang telah terbit harus tetap memuat snapshot aslinya tanpa perubahan
        $dokumenSegar = Dokumen::find($dokumenLama->id);
        $this->assertEquals('001/UTS.FRS/SK.K/II/2026', $dokumenSegar->nomor_surat);
        $this->assertEquals('Muhamad Hidayat, Ph.D', $dokumenSegar->penandatangan_snapshot['nama']);
        $this->assertEquals('0803097102', $dokumenSegar->penandatangan_snapshot['nidn']);
        $this->assertEquals('Dekan Fakultas Rekayasa Sistem', $dokumenSegar->penandatangan_snapshot['jabatan']);
    }

    /**
     * 6. Uji Perhitungan & Format Jarak Haversine ke Koordinat Kampus.
     */
    public function test_perhitungan_dan_format_jarak_dari_kampus(): void
    {
        $this->service->set('kontak_peta_lat', '-8.570304', $this->superAdmin->id);
        $this->service->set('kontak_peta_lng', '117.431663', $this->superAdmin->id);

        $this->assertSame(0, $this->service->jarakDariKampusMeter(-8.570304, 117.431663));
        $this->assertSame('0 m', PengaturanService::formatJarakMeter(0));
        $this->assertSame('350 m', PengaturanService::formatJarakMeter(350));

        $jarakJauh = $this->service->jarakDariKampusMeter(-8.584, 116.117);
        $this->assertNotNull($jarakJauh);
        $this->assertGreaterThan(100000, $jarakJauh);
        $this->assertStringEndsWith(' km', (string) PengaturanService::formatJarakMeter($jarakJauh));

        $this->service->set('kontak_peta_lat', null, $this->superAdmin->id);
        $this->service->set('kontak_peta_lng', null, $this->superAdmin->id);
        $this->assertNull($this->service->jarakDariKampusMeter(-8.570304, 117.431663));
        $this->assertNull(PengaturanService::formatJarakMeter(null));
    }
}
