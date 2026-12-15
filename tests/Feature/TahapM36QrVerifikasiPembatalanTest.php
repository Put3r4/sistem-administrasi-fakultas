<?php

namespace Tests\Feature;

use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Notifications\DokumenDibatalkan;
use App\Notifications\PerluRevisi;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class TahapM36QrVerifikasiPembatalanTest extends TestCase
{
    use RefreshDatabase;

    protected User $dekan;

    protected User $adminFakultas;

    protected User $mahasiswaA;

    protected User $mahasiswaB;

    protected Layanan $layanan09;

    protected Dokumen $dokumenA;

    protected Berkas $berkasA;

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

        // Admin Fakultas
        $this->adminFakultas = User::factory()->create(['name' => 'Staf Tata Usaha FRS']);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        // Mahasiswa A
        $this->mahasiswaA = User::factory()->create([
            'name' => 'Ahmad Dahlan',
            'email' => 'ahmad@mhs.uts.ac.id',
        ]);
        $this->mahasiswaA->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswaA->id,
            'nim' => '2201010001',
            'angkatan' => '2022',
        ]);

        // Mahasiswa B
        $this->mahasiswaB = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@mhs.uts.ac.id',
        ]);
        $this->mahasiswaB->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswaB->id,
            'nim' => '2201010002',
            'angkatan' => '2022',
        ]);

        $this->layanan09 = Layanan::where('kode', '09')->firstOrFail();

        // Siapkan 1 Dokumen Sah untuk Mahasiswa A
        $pengajuanA = Pengajuan::factory()->create([
            'layanan_id' => $this->layanan09->id,
            'user_id' => $this->mahasiswaA->id,
            'nomor_tiket' => 'FRS-2026-000201',
            'status' => StatusPengajuan::Diterbitkan,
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

        $isiPdf = '%PDF-1.4 Fake PDF Content for Dokumen A';
        $hashPdf = hash('sha256', $isiPdf);
        $pathPdf = 'dokumen/2026/11/surat_a.pdf';
        Storage::disk('local')->put($pathPdf, $isiPdf);

        $this->berkasA = Berkas::create([
            'pengajuan_id' => $pengajuanA->id,
            'persyaratan_id' => null,
            'jenis' => 'dokumen_terbit',
            'nama_asli' => 'Surat_Keterangan_Aktif_2201010001.pdf',
            'path_privat' => $pathPdf,
            'mime' => 'application/pdf',
            'ukuran' => strlen($isiPdf),
            'hash_sha256' => $hashPdf,
            'versi' => 1,
            'aktif' => true,
            'sensitif' => false,
            'diunggah_oleh' => $this->adminFakultas->id,
        ]);

        $this->dokumenA = Dokumen::create([
            'uuid' => (string) Str::uuid(),
            'pengajuan_id' => $pengajuanA->id,
            'nomor_surat' => '001/UTS/FRS/SPP/XI/2026',
            'kode_surat' => KodeSurat::SPP,
            'nomor_urut' => 1,
            'tahun' => 2026,
            'token_qr' => 'abcde12345abcde12345abcde1234567', // 32 char
            'hash_sha256' => $hashPdf,
            'path_berkas' => $pathPdf,
            'ukuran_bita' => strlen($isiPdf),
            'mime_type' => 'application/pdf',
            'penandatangan_snapshot' => [
                'nama' => 'Prof. Dr. Ir. Dekan FRS',
                'nidn' => '197501012000031001',
                'jabatan' => 'Dekan Fakultas Rekayasa Sistem',
            ],
            'tembusan' => [],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $this->adminFakultas->id,
            'diterbitkan_pada' => now(),
        ]);
    }

    public function test_verifikasi_publik_token_valid_menampilkan_dokumen_sah_dan_nim_tersamar(): void
    {
        $response = $this->get(route('verifikasi', ['token' => $this->dokumenA->token_qr]));

        $response->assertStatus(200);
        $response->assertSee('DOKUMEN RESMI &amp; SAH', false);
        $response->assertSee('001/UTS/FRS/SPP/XI/2026');
        // Verifikasi penyamaran NIM: 22***1***1
        $response->assertSee('22***1***1');
        // Verifikasi nama tersamar: Ah*** Da***
        $response->assertSee('Ah*** Da***');

        // Verifikasi rekaman audit verifikasi publik
        $this->assertDatabaseHas('audit_verifikasi_qr', [
            'token_qr' => $this->dokumenA->token_qr,
            'status_hasil' => 'valid',
        ]);
    }

    public function test_verifikasi_publik_token_tidak_ditemukan_tampilkan_peringatan_dan_catat_audit(): void
    {
        $tokenPalsu = 'TOKEN-PALSU-ACAK-123456789012345';

        $response = $this->get(route('verifikasi', ['token' => $tokenPalsu]));

        $response->assertStatus(200);
        $response->assertSee('DOKUMEN TIDAK TERDAFTAR');
        $response->assertSee($tokenPalsu);

        $this->assertDatabaseHas('audit_verifikasi_qr', [
            'token_qr' => substr($tokenPalsu, 0, 32),
            'status_hasil' => 'tidak_ditemukan',
        ]);
    }

    public function test_verifikasi_publik_dokumen_dibatalkan_tampilkan_status_batal_dan_alasan(): void
    {
        // Ubah dokumen menjadi Dibatalkan
        $this->dokumenA->update([
            'status' => StatusDokumen::Dibatalkan,
            'dibatalkan_oleh' => $this->dekan->id,
            'dibatalkan_pada' => now(),
            'alasan_pembatalan' => 'Mahasiswa telah mengundurkan diri.',
        ]);

        $response = $this->get(route('verifikasi', ['token' => $this->dokumenA->token_qr]));

        $response->assertStatus(200);
        $response->assertSee('DOKUMEN TELAH DICABUT / DIBATALKAN');
        $response->assertSee('Mahasiswa telah mengundurkan diri.');

        $this->assertDatabaseHas('audit_verifikasi_qr', [
            'token_qr' => $this->dokumenA->token_qr,
            'status_hasil' => 'dibatalkan',
        ]);
    }

    public function test_endpoint_cek_berkas_mencocokkan_hash_sha256_secara_akurat(): void
    {
        // 1. Upload berkas PDF yang persis sama dengan dokumen A
        $fileCocok = UploadedFile::fake()->createWithContent('surat_asli.pdf', '%PDF-1.4 Fake PDF Content for Dokumen A');

        $responseCocok = $this->postJson(route('verifikasi.cek-berkas'), [
            'berkas' => $fileCocok,
            'token' => $this->dokumenA->token_qr,
        ]);

        $responseCocok->assertStatus(200)
            ->assertJson([
                'cocok' => true,
                'status' => 'cocok',
            ]);

        // 2. Upload berkas PDF yang telah diedit/berbeda isinya
        $fileBeda = UploadedFile::fake()->createWithContent('surat_palsu.pdf', '%PDF-1.4 MODIFIED CONTENT');

        $responseBeda = $this->postJson(route('verifikasi.cek-berkas'), [
            'berkas' => $fileBeda,
            'token' => $this->dokumenA->token_qr,
        ]);

        $responseBeda->assertStatus(200)
            ->assertJson([
                'cocok' => false,
                'status' => 'berbeda',
            ]);
    }

    public function test_pembatalan_dokumen_oleh_dekan_berhasil_dan_kunci_berkas_fisik(): void
    {
        $alasan = 'Ditemukan kekeliruan data semester mahasiswa.';

        $response = $this->actingAs($this->dekan)
            ->post(route('dokumen.batalkan', $this->dokumenA->id), [
                'alasan_pembatalan' => $alasan,
            ]);

        $response->assertSessionHas('status');

        $this->dokumenA->refresh();
        $this->assertEquals(StatusDokumen::Dibatalkan, $this->dokumenA->status);
        $this->assertEquals($this->dekan->id, $this->dokumenA->dibatalkan_oleh);
        $this->assertEquals($alasan, $this->dokumenA->alasan_pembatalan);

        // Berkas fisik terkunci (aktif = false)
        $this->berkasA->refresh();
        $this->assertFalse($this->berkasA->aktif);

        // Mahasiswa tidak lagi diizinkan mengunduh berkas yang telah dibatalkan
        $responseUnduh = $this->actingAs($this->mahasiswaA)
            ->get(route('berkas.unduh', $this->berkasA->id));

        $responseUnduh->assertStatus(403);

        // Dekan dan Admin tetap diizinkan membuka berkas untuk keperluan audit
        $responseDekan = $this->actingAs($this->dekan)
            ->get(route('berkas.unduh', $this->berkasA->id));

        $responseDekan->assertStatus(200);

        // Verifikasi notifikasi DokumenDibatalkan + PerluRevisi dikirim ke pemohon
        Notification::assertSentTo($this->mahasiswaA, DokumenDibatalkan::class);
        Notification::assertSentTo($this->mahasiswaA, PerluRevisi::class);

        // Pengajuan dikembalikan sebagai Perlu Revisi (bukan Dibatalkan permanen)
        $this->assertEquals(StatusPengajuan::PerluRevisi, $this->dokumenA->pengajuan->fresh()->status);

        // Verifikasi linimasa dan audit log tercatat
        $this->assertDatabaseHas('linimasa_pengajuan', [
            'pengajuan_id' => $this->dokumenA->pengajuan_id,
            'status_ke' => StatusPengajuan::PerluRevisi->value,
            'aksi' => 'Dokumen Dibatalkan (Perlu Revisi)',
        ]);

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'batalkan_dokumen',
            'objek_tipe' => 'dokumen',
            'objek_id' => (string) $this->dokumenA->id,
            'user_id' => $this->dekan->id,
        ]);
    }

    public function test_mahasiswa_tidak_bisa_membatalkan_dokumen(): void
    {
        $response = $this->actingAs($this->mahasiswaA)
            ->post(route('dokumen.batalkan', $this->dokumenA->id), [
                'alasan_pembatalan' => 'Saya ingin membatalkan',
            ]);

        $response->assertStatus(403);
        $this->assertEquals(StatusDokumen::Sah, $this->dokumenA->fresh()->status);
    }

    public function test_halaman_dokumen_saya_mahasiswa_hanya_tampilkan_dokumen_sah_milik_sendiri(): void
    {
        // Akses halaman dokumen oleh Mahasiswa A
        $responseA = $this->actingAs($this->mahasiswaA)
            ->get(route('dasbor.mahasiswa.dokumen'));

        $responseA->assertStatus(200);
        $responseA->assertSee($this->dokumenA->nomor_surat);

        // Akses halaman dokumen oleh Mahasiswa B
        $responseB = $this->actingAs($this->mahasiswaB)
            ->get(route('dasbor.mahasiswa.dokumen'));

        $responseB->assertStatus(200);
        $responseB->assertDontSee($this->dokumenA->nomor_surat);
        $responseB->assertSee('Belum ada dokumen resmi yang diterbitkan untuk akun Anda.');
    }

    public function test_arsip_dokumen_dekan_tampilkan_seluruh_dokumen(): void
    {
        $response = $this->actingAs($this->dekan)
            ->get(route('dasbor.dekan.dokumen-terbit'));

        $response->assertStatus(200);
        $response->assertSee($this->dokumenA->nomor_surat);
        $response->assertSee($this->mahasiswaA->name);
    }
}
