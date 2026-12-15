<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Services\AkunService;
use App\Services\BerkasService;
use App\Services\PenerbitanService;
use App\Services\PengajuanService;
use App\Services\TransisiStatusService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TahapM37IntegrasiAuditDanMutuTest extends TestCase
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

        // Dekan
        $this->dekan = User::factory()->create(['name' => 'Prof. Dr. Ir. Dekan FRS']);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $this->dekan->id,
            'jabatan_struktural' => 'Dekan',
            'nip_nidn' => '197501012000031001',
            'no_wa' => '081234567890',
        ]);

        // Super Admin
        $this->superAdmin = User::factory()->create(['name' => 'Super Administrator']);
        $this->superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        // Admin Fakultas
        $this->adminFakultas = User::factory()->create(['name' => 'Staf Tata Usaha FRS']);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        // Mahasiswa
        $this->mahasiswa = User::factory()->create([
            'name' => 'Bagus Pratama',
            'email' => 'bagus@mhs.uts.ac.id',
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010099',
            'angkatan' => '2022',
        ]);

        $this->layanan09 = Layanan::where('kode', '09')->firstOrFail();
    }

    public function test_akun_service_mendeteksi_riwayat_pengajuan_dan_menganonimkan_saat_dihapus(): void
    {
        /** @var AkunService $akunService */
        $akunService = app(AkunService::class);

        // Awalnya mahasiswa belum punya riwayat
        $this->assertFalse($akunService->punyaRiwayat($this->mahasiswa));

        // Buat pengajuan untuk mahasiswa
        $pengajuan = Pengajuan::factory()->create([
            'layanan_id' => $this->layanan09->id,
            'user_id' => $this->mahasiswa->id,
            'nomor_tiket' => 'FRS-2026-000301',
            'status' => StatusPengajuan::Diajukan,
        ]);

        // Sekarang akunService wajib mendeteksi riwayat bisnis
        $this->assertTrue($akunService->punyaRiwayat($this->mahasiswa));

        // Super Admin menghapus akun mahasiswa berriwayat -> jalur anonimkan
        $hasil = $akunService->hapusPermanen($this->mahasiswa, 'Permintaan pembersihan akun', $this->superAdmin);

        $this->assertEquals('anonimkan', $hasil['jalur']);
        $this->mahasiswa->refresh();
        $this->assertNotNull($this->mahasiswa->dianonimkan_pada);

        // Integritas pengajuan tetap aman dan tidak hilang
        $this->assertDatabaseHas('pengajuan', ['id' => $pengajuan->id]);
    }

    public function test_alur_penuh_end_to_end_pengajuan_penerbitan_verifikasi_dan_pembatalan(): void
    {
        /** @var PengajuanService $pengajuanService */
        $pengajuanService = app(PengajuanService::class);
        /** @var TransisiStatusService $transisiService */
        $transisiService = app(TransisiStatusService::class);
        /** @var PenerbitanService $penerbitanService */
        $penerbitanService = app(PenerbitanService::class);

        // Siapkan persyaratan KTM untuk Layanan 09
        $syaratKtm = PersyaratanLayanan::firstOrCreate(
            ['layanan_id' => $this->layanan09->id, 'kode_slot' => 'ktm_wajib'],
            [
                'nama_persyaratan' => 'Fotokopi Kartu Tanda Mahasiswa (KTM)',
                'wajib' => true,
                'ukuran_maks_mb' => 2,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => 'bukti',
            ]
        );

        $draf = $pengajuanService->simpanDraf(
            $this->mahasiswa,
            $this->layanan09,
            ['keperluan' => 'Pengurusan Beasiswa Bantuan UKT Semester Ganjil']
        );

        $fileKtm = UploadedFile::fake()->create('ktm_mhs.pdf', 300, 'application/pdf');
        $berkasKtm = app(BerkasService::class)->simpanBerkasPengajuan(
            $fileKtm,
            $syaratKtm,
            $draf,
            $this->mahasiswa
        );

        $pengajuan = $pengajuanService->ajukan($draf);

        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuan->status);
        $this->assertNotNull($pengajuan->nomor_tiket);

        // 2. ADMIN FAKULTAS MEMERIKSA BERKAS DAN MENYETUJUI PERMOHONAN
        $transisiService->mulaiVerifikasi($pengajuan, $this->adminFakultas);
        $transisiService->nilaiPersyaratan(
            $pengajuan,
            $syaratKtm,
            StatusPersyaratan::Sesuai,
            null,
            $this->adminFakultas
        );
        $transisiService->setujui($pengajuan, $this->adminFakultas);

        $this->assertEquals(StatusPengajuan::Disetujui, $pengajuan->fresh()->status);

        // 3. ADMIN FAKULTAS MEMERIKSA PRATINJAU PDF
        $responsePratinjau = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.pratinjau', $pengajuan->id));
        $responsePratinjau->assertStatus(200);

        // 4. ADMIN FAKULTAS MENERBITKAN DOKUMEN RESMI
        $dokumen = $penerbitanService->terbitkan($pengajuan, $this->adminFakultas);
        $this->assertNotNull($dokumen);
        $this->assertEquals(StatusDokumen::Sah, $dokumen->status);
        $this->assertEquals(StatusPengajuan::Diterbitkan, $pengajuan->fresh()->status);

        // 5. MASYARAKAT / PUBLIK MEMINDAI QR CODE MENUJU LAMAN VERIFIKASI
        $responsePublik = $this->get(route('verifikasi', ['token' => $dokumen->token_qr]));
        $responsePublik->assertStatus(200);
        $responsePublik->assertSee('DOKUMEN RESMI &amp; SAH', false);
        $responsePublik->assertSee($dokumen->nomor_surat);
        $responsePublik->assertSee('22***1***9'); // NIM tersamar

        // 6. UJI INTEGRITAS FILE PDF PADA ENDPOINT CEK-BERKAS
        $fileFisik = Storage::disk('local')->get($dokumen->path_berkas);
        $uploadCek = UploadedFile::fake()->createWithContent('surat_cek.pdf', $fileFisik);

        $responseCek = $this->postJson(route('verifikasi.cek-berkas'), [
            'berkas' => $uploadCek,
            'token' => $dokumen->token_qr,
        ]);
        $responseCek->assertStatus(200)->assertJson(['cocok' => true]);

        // 7. DEKAN MEMBATALKAN DOKUMEN KARENA KESALAHAN SUBSTANTIF
        $alasanBatal = 'Dibatalkan karena pemohon dinyatakan non-aktif oleh BAAK.';
        $penerbitanService->batalkanDokumen($dokumen, $alasanBatal, $this->dekan);

        $this->assertEquals(StatusDokumen::Dibatalkan, $dokumen->fresh()->status);
        $this->assertEquals(StatusPengajuan::PerluRevisi, $pengajuan->fresh()->status);

        // 8. VERIFIKASI PUBLIK KINI MENUNJUKKAN STATUS BATAL
        $responsePublikBatal = $this->get(route('verifikasi', ['token' => $dokumen->token_qr]));
        $responsePublikBatal->assertStatus(200);
        $responsePublikBatal->assertSee('DOKUMEN TELAH DICABUT / DIBATALKAN');
        $responsePublikBatal->assertSee($alasanBatal);

        // 9. PEMOHON DILARANG MENGUNDUH BERKAS YANG DIBATALKAN (403)
        $berkasFisikModel = Berkas::where('pengajuan_id', $pengajuan->id)
            ->where('jenis', 'dokumen_terbit')
            ->firstOrFail();

        $responseUnduhMhs = $this->actingAs($this->mahasiswa)
            ->get(route('berkas.unduh', $berkasFisikModel->id));
        $responseUnduhMhs->assertStatus(403);

        // 10. DEKAN / ADMIN TETAP BERHAK MENGAKSES BERKAS UNTUK AUDIT
        $responseUnduhDekan = $this->actingAs($this->dekan)
            ->get(route('berkas.unduh', $berkasFisikModel->id));
        $responseUnduhDekan->assertStatus(200);
    }
}
