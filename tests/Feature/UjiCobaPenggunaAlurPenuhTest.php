<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use Database\Seeders\AkunSuperAdminSeeder;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UjiCobaPenggunaAlurPenuhTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $adminFakultas;

    protected User $dekan;

    protected User $wadek;

    protected User $dosen;

    protected User $superAdmin;

    protected Layanan $layananAktifKuliah;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');

        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
            LayananKatalogSeeder::class,
            AkunSuperAdminSeeder::class,
        ]);

        $prodiIf = Prodi::where('kode', 'IF')->firstOrFail();

        $this->mahasiswa = User::factory()->create([
            'nama' => 'Ahmad Dahlan Saputra',
            'email' => 'mahasiswa@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010001',
            'prodi_id' => $prodiIf->id,
            'angkatan' => '2022',
            'tempat_lahir' => 'Sumbawa Besar',
            'tanggal_lahir' => '2004-05-15',
            'alamat' => 'Jl. Raya Olat Maras Batu Alang, Kab. Sumbawa',
            'no_wa' => '081234567890',
        ]);

        $this->adminFakultas = User::factory()->create([
            'nama' => 'Staf Administrasi Fakultas Rekayasa Sistem',
            'email' => 'admin@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->dekan = User::factory()->create([
            'nama' => 'Muhamad Hidayat, Ph.D',
            'email' => 'dekan@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $this->dekan->id,
            'nip_nidn' => '0803097102',
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
            'no_wa' => '081234567893',
        ]);

        $this->wadek = User::factory()->create([
            'nama' => 'Nora Dery Sofya, S.Kom., M.M.Inov.',
            'email' => 'wadek@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->wadek->tetapkanPeran(PeranKode::WakilDekan);

        $this->dosen = User::factory()->create([
            'nama' => 'Ahmad Dahlan, S.T., M.T.',
            'email' => 'dosen@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->dosen->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->dosen->id,
            'nidn' => '0812058501',
            'prodi_id' => $prodiIf->id,
            'gelar' => 'S.T., M.T.',
            'no_wa' => '081234567891',
        ]);

        $this->superAdmin = User::where('email', 'superadmin@frs.test')->firstOrFail();

        $this->layananAktifKuliah = Layanan::where('kode', '09')->firstOrFail();
    }

    /**
     * Uji 1: Memastikan Mahasiswa dapat login dan membuka dasbor tanpa galat array offset on null.
     */
    public function test_mahasiswa_dapat_login_dan_membuka_dasbor_tanpa_galat(): void
    {
        $response = $this->actingAs($this->mahasiswa)->get('/dasbor');

        $response->assertStatus(200);
        $response->assertSee('Ahmad Dahlan Saputra');
        $response->assertSee('Ajukan Layanan Baru');
        $response->assertSee('Dokumen Saya');
        $response->assertDontSee('Trying to access array offset on null');
    }

    /**
     * Uji 2: Memastikan seluruh akun demo dari seeder dapat login dan mengakses dasbor masing-masing.
     */
    public function test_seluruh_akun_demo_dapat_mengakses_dasbor_dengan_sukses(): void
    {
        // Admin Fakultas
        $this->actingAs($this->adminFakultas)->get('/dasbor')
            ->assertStatus(200)
            ->assertSee('Dasbor Admin Fakultas');

        // Dekan
        $this->actingAs($this->dekan)->get('/dasbor')
            ->assertStatus(200)
            ->assertSee('Dasbor Dekan');

        // Wakil Dekan
        $this->actingAs($this->wadek)->get('/dasbor')
            ->assertStatus(200);

        // Dosen
        $this->actingAs($this->dosen)->get('/dasbor')
            ->assertStatus(200)
            ->assertSee('Dasbor Dosen');

        // Super Admin
        $this->actingAs($this->superAdmin)->get('/dasbor')
            ->assertStatus(200);
    }

    /**
     * Uji 3: Simulasi Alur Lengkap Uji Coba Pengguna (Layanan 09):
     * Mahasiswa Ajukan -> Admin Verifikasi & Setujui -> Pratinjau -> Terbitkan -> Verifikasi QR -> Pembatalan.
     */
    public function test_alur_lengkap_uji_coba_pengguna_layanan_09_aktif_kuliah(): void
    {
        // 1. Mahasiswa membuka form pengajuan
        $resForm = $this->actingAs($this->mahasiswa)->get(route('dasbor.mahasiswa.ajukan.buat', $this->layananAktifKuliah->slug));
        $resForm->assertStatus(200);
        $resForm->assertSee('Surat Keterangan Aktif Kuliah');

        // 2. Mahasiswa mengirim pengajuan lengkap beserta berkas KTM
        $fileKtm = UploadedFile::fake()->create('ktm_mahasiswa.pdf', 300, 'application/pdf');

        $resKirim = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', $this->layananAktifKuliah->slug), [
            'keperluan' => 'Pengurusan Beasiswa KIP-K Semester Genap',
            'semester' => 4,
            'tahun_akademik' => '2025/2026',
            'persyaratan' => [
                'ktm' => $fileKtm,
            ],
        ]);

        $resKirim->assertRedirect();

        $pengajuan = Pengajuan::where('user_id', $this->mahasiswa->id)->latest()->firstOrFail();
        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuan->status);
        $this->assertNotNull($pengajuan->nomor_tiket);

        // 3. Admin Fakultas membuka antrean verifikasi dan melihat tiket masuk
        $resAntrean = $this->actingAs($this->adminFakultas)->get(route('dasbor.admin-fakultas.antrean'));
        $resAntrean->assertStatus(200);
        $resAntrean->assertSee($pengajuan->nomor_tiket);

        // 4. Admin Fakultas membuka detail antrean
        $resDetail = $this->actingAs($this->adminFakultas)->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan));
        $resDetail->assertStatus(200);

        // 5. Admin Fakultas menyetujui pengajuan
        $resSetujui = $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan));
        $resSetujui->assertRedirect();
        $pengajuan->refresh();
        $this->assertEquals(StatusPengajuan::Disetujui, $pengajuan->status);

        // 6. Admin / Dekan memeriksa Pratinjau Surat Keluar PDF
        $resPratinjau = $this->actingAs($this->adminFakultas)->get(route('dasbor.admin-fakultas.antrean.pratinjau', $pengajuan));
        $resPratinjau->assertStatus(200);
        $this->assertEquals('application/pdf', $resPratinjau->headers->get('content-type'));

        // 7. Penerbitan Dokumen Resmi (Menghasilkan Nomor Surat No-Gap & QR)
        $resTerbitkan = $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan));
        $resTerbitkan->assertRedirect();

        $pengajuan->refresh();
        $this->assertEquals(StatusPengajuan::Diterbitkan, $pengajuan->status);

        $dokumen = Dokumen::where('pengajuan_id', $pengajuan->id)->firstOrFail();
        $this->assertEquals(StatusDokumen::Sah, $dokumen->status);
        $this->assertNotEmpty($dokumen->nomor_surat);
        $this->assertNotEmpty($dokumen->token_qr);
        $this->assertNotEmpty($dokumen->hash_sha256);

        // 8. Pengunjung Publik memverifikasi keabsahan melalui URL QR Code
        $resVerif = $this->get('/verifikasi/'.$dokumen->token_qr);
        $resVerif->assertStatus(200);
        $resVerif->assertSee('DOKUMEN RESMI &amp; SAH', false);
        $resVerif->assertSee($dokumen->nomor_surat);
        $resVerif->assertSee('220***001'); // NIM disamarkan (UU PDP)
        $resVerif->assertSee('Ah*** Da***'); // Nama disamarkan (UU PDP)

        // 9. Dekan melakukan pembatalan dokumen resmi
        $resBatal = $this->actingAs($this->dekan)->post(route('dokumen.batalkan', $dokumen), [
            'alasan_pembatalan' => 'Dibatalkan karena pemohon mengajukan pembatalan mandiri atas beasiswa.',
        ]);
        $resBatal->assertRedirect();

        $dokumen->refresh();
        $this->assertEquals(StatusDokumen::Dibatalkan, $dokumen->status);

        // 10. Pengunjung publik memeriksa ulang tautan verifikasi
        $resVerifBatal = $this->get('/verifikasi/'.$dokumen->token_qr);
        $resVerifBatal->assertStatus(200);
        $resVerifBatal->assertSee('DOKUMEN TELAH DICABUT / DIBATALKAN');
        $resVerifBatal->assertSee('Dibatalkan karena pemohon mengajukan pembatalan mandiri atas beasiswa.');
    }
}
