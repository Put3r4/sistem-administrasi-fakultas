<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Policies\PengajuanPolicy;
use App\Services\PenerbitanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TahapM67PerluasanPembatalanDanRegresiTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $dosenBiasa;

    protected User $adminFakultas;

    protected User $dekan;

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

        $this->mahasiswa = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@uts.ac.id',
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010099',
            'prodi_id' => $this->prodi->id,
            'angkatan' => '2022',
            'no_wa' => '081234567899',
        ]);

        $this->dosenBiasa = User::factory()->create([
            'name' => 'Dosen Pengajar',
            'email' => 'dosen.pengajar@uts.ac.id',
        ]);
        $this->dosenBiasa->tetapkanPeran(PeranKode::Dosen);

        $this->adminFakultas = User::factory()->create([
            'name' => 'Staf Tata Usaha Fakultas',
            'email' => 'admin.fakultas@uts.ac.id',
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->dekan = User::factory()->create([
            'name' => 'Muhamad Hidayat, Ph.D',
            'email' => 'dekan@uts.ac.id',
        ]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $this->dekan->id,
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
            'nama_gelar' => 'Muhamad Hidayat, Ph.D',
            'nidn' => '0803097102',
            'nip_nidn' => '0803097102',
        ]);
    }

    /**
     * Uji 1: Admin Fakultas berwenang membatalkan berbagai klasifikasi dokumen resmi dinas.
     */
    public function test_admin_fakultas_dapat_membatalkan_seluruh_jenis_dokumen_resmi(): void
    {
        $penerbitanService = app(PenerbitanService::class);

        $layanan09 = Layanan::where('kode', '09')->firstOrFail();

        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-M67-BATAL-001',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan09->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Budi Santoso',
                    'nim' => '2201010099',
                    'prodi' => 'Informatika',
                ],
                'data_form' => [
                    'keperluan' => 'Pendaftaran Beasiswa Unggulan',
                ],
            ],
        ]);

        $dokumen = $penerbitanService->terbitkan($pengajuan, $this->adminFakultas);
        $this->assertSame(StatusDokumen::Sah, $dokumen->status);

        // Batalkan oleh Admin Fakultas
        $alasan = 'Mahasiswa mengajukan pencabutan surat untuk revisi instansi beasiswa.';
        $batal = $penerbitanService->batalkanDokumen($dokumen, $alasan, $this->adminFakultas);

        $this->assertSame(StatusDokumen::Dibatalkan, $batal->status);
        $this->assertSame($this->adminFakultas->id, $batal->dibatalkan_oleh);
        $this->assertSame($alasan, $batal->alasan_pembatalan);

        // Verifikasi publik mencatat dibatalkan
        $responseVerifikasi = $this->get(route('verifikasi', ['token' => $dokumen->token_qr]));
        $responseVerifikasi->assertStatus(200);
        $responseVerifikasi->assertSee('DOKUMEN TELAH DICABUT / DIBATALKAN');

        // Pemohon mencoba mengunduh dokumen yang dibatalkan -> 403 Forbidden
        $responseUnduh = $this->actingAs($this->mahasiswa)->get(route('dokumen.unduh', ['dokumen' => $dokumen->id]));
        $responseUnduh->assertStatus(403);

        // Admin Fakultas tetap dapat mengunduh salinan arsip yang dibatalkan
        $responseUnduhAdmin = $this->actingAs($this->adminFakultas)->get(route('dokumen.unduh', ['dokumen' => $dokumen->id]));
        $responseUnduhAdmin->assertStatus(200);
    }

    /**
     * Uji 2: Pengguna tanpa hak akses (Mahasiswa / Dosen Biasa) dilarang membatalkan dokumen (403).
     */
    public function test_mahasiswa_dan_dosen_biasa_dilarang_membatalkan_dokumen(): void
    {
        $layanan09 = Layanan::where('kode', '09')->firstOrFail();

        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-M67-BATAL-002',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan09->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Budi Santoso',
                    'nim' => '2201010099',
                    'prodi' => 'Informatika',
                ],
            ],
        ]);

        $dokumen = app(PenerbitanService::class)->terbitkan($pengajuan, $this->adminFakultas);

        // Mahasiswa mencoba membatalkan via endpoint -> 403
        $responseMhs = $this->actingAs($this->mahasiswa)->post(route('dokumen.batalkan', ['dokumen' => $dokumen->id]), [
            'alasan_pembatalan' => 'Saya ingin membatalkan surat ini sendiri.',
        ]);
        $responseMhs->assertStatus(403);

        // Dosen biasa mencoba membatalkan via endpoint -> 403
        $responseDosen = $this->actingAs($this->dosenBiasa)->post(route('dokumen.batalkan', ['dokumen' => $dokumen->id]), [
            'alasan_pembatalan' => 'Dosen membatalkan surat tanpa wewenang dekanat.',
        ]);
        $responseDosen->assertStatus(403);
    }

    /**
     * Uji 3: Hak verifikasi fallback Admin Fakultas saat pimpinan/pejabat lain berhalangan.
     */
    public function test_admin_fakultas_sebagai_verifikator_fallback_pengajuan(): void
    {
        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-M67-VERIF-003',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => Layanan::first()->id,
            'status' => StatusPengajuan::Diajukan,
        ]);

        $policy = app(PengajuanPolicy::class);

        // Admin Fakultas selalu memiliki wewenang verifikasi fallback
        $this->assertTrue($policy->verifikasi($this->adminFakultas, $pengajuan));

        // Dekan juga memiliki wewenang verifikasi
        $this->assertTrue($policy->verifikasi($this->dekan, $pengajuan));

        // Mahasiswa pemohon TIDAK berwenang memverifikasi pengajuannya sendiri
        $this->assertFalse($policy->verifikasi($this->mahasiswa, $pengajuan));
    }

    /**
     * Uji 4: Aksesibilitas endpoint Master SKL Yudisium oleh Admin Fakultas dan Dekan.
     */
    public function test_navigasi_dan_akses_master_skl_yudisium(): void
    {
        // Admin Fakultas berhak mengakses (200)
        $responseAdmin = $this->actingAs($this->adminFakultas)->get(route('yudisium.ekspor-master'));
        $responseAdmin->assertStatus(200);

        // Dekan berhak mengakses (200)
        $responseDekan = $this->actingAs($this->dekan)->get(route('yudisium.ekspor-master'));
        $responseDekan->assertStatus(200);

        // Mahasiswa dilarang keras mengakses (403)
        $responseMhs = $this->actingAs($this->mahasiswa)->get(route('yudisium.ekspor-master'));
        $responseMhs->assertStatus(403);
    }
}
