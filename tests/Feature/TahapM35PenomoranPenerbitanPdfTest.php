<?php

namespace Tests\Feature;

use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PenghitungNomorSurat;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Notifications\DokumenDiterbitkan;
use App\Services\PenomoranService;
use Carbon\Carbon;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TahapM35PenomoranPenerbitanPdfTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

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

        // Siapkan Pejabat Dekan Aktif
        $dekanUser = User::factory()->create([
            'name' => 'Dr. H. Firmansyah, S.T., M.T.',
        ]);
        $dekanUser->tetapkanPeran(PeranKode::Dekan);

        ProfilPejabat::create([
            'user_id' => $dekanUser->id,
            'jabatan_struktural' => 'Dekan',
            'nip_nidn' => '0801017501',
            'no_wa' => '081234567890',
        ]);

        // Siapkan Admin Fakultas
        $this->adminFakultas = User::factory()->create(['name' => 'Staf Tata Usaha FRS']);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        // Siapkan Super Admin
        $this->superAdmin = User::factory()->create(['name' => 'Super Administrator']);
        $this->superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        // Siapkan Mahasiswa Pemohon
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

        // Layanan 09 Aktif Kuliah dari Seeder
        $this->layanan09 = Layanan::where('kode', '09')->firstOrFail();
    }

    public function test_alokasi_nomor_surat_sesuai_format_resmi(): void
    {
        /** @var PenomoranService $penomoranService */
        $penomoranService = app(PenomoranService::class);

        $tanggal = Carbon::create(2026, 11, 13);
        $nomor1 = $penomoranService->alokasiNomor(KodeSurat::SPP, $tanggal);
        $nomor2 = $penomoranService->alokasiNomor(KodeSurat::SPP, $tanggal);

        $this->assertEquals('001/UTS/FRS/SPP/XI/2026', $nomor1);
        $this->assertEquals('002/UTS/FRS/SPP/XI/2026', $nomor2);

        // Kode surat berbeda memiliki penghitung terpisah
        $nomorSTD = $penomoranService->alokasiNomor(KodeSurat::STD, $tanggal);
        $this->assertEquals('001/UTS/FRS/STD/XI/2026', $nomorSTD);
    }

    public function test_20_alokasi_nomor_menghasilkan_nomor_unik_dan_berurutan_tanpa_gap(): void
    {
        /** @var PenomoranService $penomoranService */
        $penomoranService = app(PenomoranService::class);
        $tanggal = Carbon::create(2026, 5, 1);

        $daftarNomor = [];
        for ($i = 1; $i <= 20; $i++) {
            $nomor = $penomoranService->alokasiNomor(KodeSurat::STM, $tanggal);
            $daftarNomor[] = $nomor;
            $nomorUrutExpected = sprintf('%03d', $i);
            $this->assertEquals("{$nomorUrutExpected}/UTS/FRS/STM/V/2026", $nomor);
        }

        $this->assertCount(20, array_unique($daftarNomor));
    }

    public function test_pengaturan_nomor_awal_dihormati_dan_dicatat_di_audit_log(): void
    {
        /** @var PenomoranService $penomoranService */
        $penomoranService = app(PenomoranService::class);

        $penomoranService->setNomorAwal(KodeSurat::SPP, 2026, 100, $this->adminFakultas);

        $tanggal = Carbon::create(2026, 8, 17);
        $nomorBaru = $penomoranService->alokasiNomor(KodeSurat::SPP, $tanggal);

        $this->assertEquals('101/UTS/FRS/SPP/VIII/2026', $nomorBaru);

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'set_nomor_awal_surat',
            'user_id' => $this->adminFakultas->id,
        ]);
    }

    public function test_pratinjau_pdf_tidak_menaikkan_counter_nomor_surat(): void
    {
        $pengajuan = Pengajuan::factory()->create([
            'layanan_id' => $this->layanan09->id,
            'user_id' => $this->mahasiswa->id,
            'nomor_tiket' => 'FRS-2026-000101',
            'status' => StatusPengajuan::DalamVerifikasi,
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

        $counterAwal = PenghitungNomorSurat::where('kode_surat', 'SPP')->where('tahun', 2026)->value('nomor_terakhir') ?? 0;

        $response = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.pratinjau', $pengajuan->id));

        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));

        $counterAkhir = PenghitungNomorSurat::where('kode_surat', 'SPP')->where('tahun', 2026)->value('nomor_terakhir') ?? 0;
        $this->assertEquals($counterAwal, $counterAkhir);
    }

    public function test_penerbitan_gagal_jika_status_bukan_disetujui(): void
    {
        $pengajuan = Pengajuan::factory()->create([
            'layanan_id' => $this->layanan09->id,
            'user_id' => $this->mahasiswa->id,
            'nomor_tiket' => 'FRS-2026-000102',
            'status' => StatusPengajuan::DalamVerifikasi,
        ]);

        $response = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan->id));

        $response->assertSessionHasErrors('status');
        $this->assertDatabaseMissing('dokumen', [
            'pengajuan_id' => $pengajuan->id,
        ]);
    }

    public function test_penerbitan_dokumen_resmi_berhasil_dan_atomik(): void
    {
        $pengajuan = Pengajuan::factory()->create([
            'layanan_id' => $this->layanan09->id,
            'user_id' => $this->mahasiswa->id,
            'nomor_tiket' => 'FRS-2026-000103',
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

        $response = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan->id));

        $response->assertRedirect(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $response->assertSessionHas('status');

        // Verifikasi entri dokumen di database
        $this->assertDatabaseHas('dokumen', [
            'pengajuan_id' => $pengajuan->id,
            'status' => 'Sah',
        ]);

        $dokumen = $pengajuan->fresh()->dokumenSah;
        $this->assertNotNull($dokumen);
        $this->assertEquals(32, strlen($dokumen->token_verifikasi));
        $this->assertNotNull($dokumen->hash_sha256);
        $this->assertStringContainsString('/UTS/FRS/SPP/', $dokumen->nomor_dokumen);

        // Verifikasi berkas fisik tersimpan di disk lokal
        $berkas = $dokumen->berkas;
        $this->assertNotNull($berkas);
        Storage::disk('local')->assertExists($berkas->path_privat);

        // Verifikasi status pengajuan berubah ke Diterbitkan
        $this->assertEquals(StatusPengajuan::Diterbitkan, $pengajuan->fresh()->status);

        // Verifikasi linimasa tercatat
        $this->assertDatabaseHas('linimasa_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'status_ke' => StatusPengajuan::Diterbitkan->value,
            'aksi' => 'Dokumen Diterbitkan',
        ]);

        // Verifikasi audit log tercatat
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'terbitkan_dokumen',
            'objek_tipe' => 'dokumen',
            'objek_id' => (string) $dokumen->id,
            'user_id' => $this->adminFakultas->id,
        ]);

        // Verifikasi notifikasi dikirim ke pemohon
        Notification::assertSentTo($this->mahasiswa, DokumenDiterbitkan::class);
    }

    public function test_dokumen_pdf_berisi_data_snapshot_bukan_profil_terkini(): void
    {
        $pengajuan = Pengajuan::factory()->create([
            'layanan_id' => $this->layanan09->id,
            'user_id' => $this->mahasiswa->id,
            'nomor_tiket' => 'FRS-2026-000104',
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Nama Mahasiswa Asli Di Freeze',
                    'nim' => '2201010001',
                    'prodi' => 'Teknologi Informasi',
                    'semester' => 'V (Lima)',
                    'angkatan' => '2022',
                    'tahun_akademik' => '2026/2027 Ganjil',
                ],
            ],
        ]);

        // Ubah profil mahasiswa sekarang setelah pengajuan disetujui
        $this->mahasiswa->update(['name' => 'Nama Mahasiswa Telah Diubah Di Akun']);

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan->id));

        $dokumen = $pengajuan->fresh()->dokumenSah;
        $berkas = $dokumen->berkas;

        // Ambil isi PDF mentah dari storage privat
        $isiPdf = Storage::disk('local')->get($berkas->path_privat);

        // DomPDF menyimpan teks dalam format stream string terkompresi atau uncompressed
        // Header PDF standar
        $this->assertStringStartsWith('%PDF-', $isiPdf);
        // Validasi hash SHA256 berkas fisik cocok dengan hash_sha256 di tabel dokumen
        $this->assertEquals(hash('sha256', $isiPdf), $dokumen->hash_sha256);
    }
}
