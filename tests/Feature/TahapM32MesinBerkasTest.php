<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\StatusRelasi;
use App\Models\Berkas;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\Peran;
use App\Models\PersyaratanLayanan;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Services\BerkasService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TahapM32MesinBerkasTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $mahasiswaLain;

    protected User $adminFakultas;

    protected User $superAdmin;

    protected User $dosenPa;

    protected PersyaratanLayanan $slotBukti;

    protected PersyaratanLayanan $slotNaskah;

    protected Pengajuan $pengajuan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');

        $peranMahasiswa = Peran::where('kode', PeranKode::Mahasiswa->value)->firstOrFail();
        $peranAdmin = Peran::where('kode', PeranKode::AdminFakultas->value)->firstOrFail();
        $peranSuper = Peran::where('kode', PeranKode::SuperAdmin->value)->firstOrFail();
        $peranDosen = Peran::where('kode', PeranKode::Dosen->value)->firstOrFail();

        $this->mahasiswa = User::factory()->create();
        $this->mahasiswa->perans()->attach($peranMahasiswa);

        $this->mahasiswaLain = User::factory()->create();
        $this->mahasiswaLain->perans()->attach($peranMahasiswa);

        $this->adminFakultas = User::factory()->create();
        $this->adminFakultas->perans()->attach($peranAdmin);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->perans()->attach($peranSuper);

        $this->dosenPa = User::factory()->create();
        $this->dosenPa->perans()->attach($peranDosen);

        $layanan09 = Layanan::where('kode', '09')->firstOrFail();
        $layanan10 = Layanan::where('kode', '10')->firstOrFail();
        $layanan13 = Layanan::where('kode', '13')->firstOrFail();

        $this->slotBukti = PersyaratanLayanan::where('layanan_id', $layanan10->id)
            ->where('kode_slot', 'cuti_ktm')
            ->firstOrFail(); // 2 MB

        $this->slotNaskah = PersyaratanLayanan::where('layanan_id', $layanan13->id)
            ->where('kode_slot', 'turnitin_naskah')
            ->firstOrFail(); // 10 MB

        $this->pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan10->id,
            'nomor_tiket' => 'FRS-2026-000010',
            'status' => StatusPengajuan::Draf,
        ]);
    }

    public function test_unggah_berkas_berhasil_dan_tersimpan_di_disk_privat_dengan_hash_sha256(): void
    {
        $service = app(BerkasService::class);
        $file = UploadedFile::fake()->create('ktm_asli.pdf', 500, 'application/pdf');

        $berkas = $service->simpanBerkasPengajuan(
            file: $file,
            persyaratan: $this->slotBukti,
            pengajuan: $this->pengajuan,
            pengunggah: $this->mahasiswa
        );

        $this->assertDatabaseHas('berkas', [
            'id' => $berkas->id,
            'pengajuan_id' => $this->pengajuan->id,
            'persyaratan_id' => $this->slotBukti->id,
            'versi' => 1,
            'aktif' => true,
            'mime' => 'application/pdf',
        ]);

        Storage::disk('local')->assertExists($berkas->path_privat);
        $this->assertSame(64, strlen($berkas->hash_sha256));
    }

    public function test_berkas_melebihi_batas_ukuran_slot_ditolak_dengan_pesan_bahasa_indonesia(): void
    {
        $service = app(BerkasService::class);
        // Slot bukti batasnya 2 MB (2048 KB). Buat file 3000 KB.
        $fileBesar = UploadedFile::fake()->create('ktm_besar.pdf', 3000, 'application/pdf');

        $this->expectException(ValidationException::class);
        try {
            $service->simpanBerkasPengajuan($fileBesar, $this->slotBukti, $this->pengajuan, $this->mahasiswa);
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Berkas melebihi 2 MB', $e->getMessage());
            throw $e;
        }
    }

    public function test_ekstensi_dipalsukan_ditolak_berdasarkan_mime_biner_sebenarnya(): void
    {
        $service = app(BerkasService::class);
        // File teks biasa atau executable tapi sengaja dinamai .pdf
        $filePalsu = UploadedFile::fake()->create('virus_menyamar.pdf', 100, 'text/plain');

        $this->expectException(ValidationException::class);
        try {
            $service->simpanBerkasPengajuan($filePalsu, $this->slotBukti, $this->pengajuan, $this->mahasiswa);
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Isi berkas tidak cocok dengan ekstensi', $e->getMessage());
            throw $e;
        }
    }

    public function test_berkas_kosong_atau_0_byte_ditolak(): void
    {
        $service = app(BerkasService::class);
        $fileKosong = UploadedFile::fake()->create('kosong.pdf', 0, 'application/pdf');

        $this->expectException(ValidationException::class);
        try {
            $service->simpanBerkasPengajuan($fileKosong, $this->slotBukti, $this->pengajuan, $this->mahasiswa);
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Berkas kosong (0 bita) tidak diizinkan', $e->getMessage());
            throw $e;
        }
    }

    public function test_versi_berkas_bertambah_dan_hanya_satu_versi_yang_aktif_per_slot(): void
    {
        $service = app(BerkasService::class);

        // Unggah versi 1
        $fileV1 = UploadedFile::fake()->create('ktm_v1.pdf', 200, 'application/pdf');
        $berkasV1 = $service->simpanBerkasPengajuan($fileV1, $this->slotBukti, $this->pengajuan, $this->mahasiswa);
        $this->assertSame(1, $berkasV1->versi);
        $this->assertTrue($berkasV1->aktif);

        // Unggah revisi versi 2 pada slot yang sama
        $fileV2 = UploadedFile::fake()->create('ktm_v2.pdf', 250, 'application/pdf');
        $berkasV2 = $service->simpanBerkasPengajuan($fileV2, $this->slotBukti, $this->pengajuan, $this->mahasiswa);

        $berkasV1->refresh();
        $berkasV2->refresh();

        $this->assertSame(1, $berkasV1->versi);
        $this->assertFalse($berkasV1->aktif); // Versi lama otomatis dinonaktifkan

        $this->assertSame(2, $berkasV2->versi);
        $this->assertTrue($berkasV2->aktif); // Versi baru aktif

        // Pastikan riwayat versi dapat diambil berurutan
        $riwayat = $service->riwayatVersi($this->pengajuan, $this->slotBukti);
        $this->assertCount(2, $riwayat);
        $this->assertSame(2, $riwayat->first()->versi);
    }

    public function test_perubahan_ukuran_maks_di_database_langsung_berlaku(): void
    {
        $service = app(BerkasService::class);

        // Awalnya slot bukti 2 MB. File 4 MB ditolak.
        $file4Mb = UploadedFile::fake()->create('ktm_4mb.pdf', 4000, 'application/pdf');
        $ditolak = false;
        try {
            $service->simpanBerkasPengajuan($file4Mb, $this->slotBukti, $this->pengajuan, $this->mahasiswa);
        } catch (ValidationException $e) {
            $ditolak = true;
        }
        $this->assertTrue($ditolak);

        // Ubah batas slot di basis data menjadi 5 MB tanpa redeploy
        $this->slotBukti->update(['ukuran_maks_mb' => 5]);
        $this->slotBukti->refresh();

        // Sekarang file 4 MB harus berhasil diterima
        $berkas = $service->simpanBerkasPengajuan($file4Mb, $this->slotBukti, $this->pengajuan, $this->mahasiswa);
        $this->assertNotNull($berkas->id);
        $this->assertTrue($berkas->aktif);
    }

    public function test_berkas_privat_milik_orang_lain_tidak_dapat_diunduh_oleh_mahasiswa_lain_403(): void
    {
        $service = app(BerkasService::class);
        $file = UploadedFile::fake()->create('rahasia.pdf', 300, 'application/pdf');
        $berkas = $service->simpanBerkasPengajuan($file, $this->slotBukti, $this->pengajuan, $this->mahasiswa);

        // Mahasiswa pemilik dapat melihat (200)
        $this->actingAs($this->mahasiswa)
            ->get(route('berkas.lihat', $berkas))
            ->assertOk();

        // Mahasiswa lain dilarang melihat (403)
        $this->actingAs($this->mahasiswaLain)
            ->get(route('berkas.lihat', $berkas))
            ->assertForbidden();

        // Mahasiswa lain dilarang mengunduh (403)
        $this->actingAs($this->mahasiswaLain)
            ->get(route('berkas.unduh', $berkas))
            ->assertForbidden();
    }

    public function test_admin_fakultas_dan_super_admin_dapat_melihat_dan_mengunduh_berkas_pengajuan(): void
    {
        $service = app(BerkasService::class);
        $file = UploadedFile::fake()->create('ktm_mhs.pdf', 300, 'application/pdf');
        $berkas = $service->simpanBerkasPengajuan($file, $this->slotBukti, $this->pengajuan, $this->mahasiswa);

        // Selama masih Draf, berkas bersifat privat milik pemohon saja
        $this->actingAs($this->adminFakultas)
            ->get(route('berkas.lihat', $berkas))
            ->assertForbidden();

        $this->actingAs($this->superAdmin)
            ->get(route('berkas.lihat', $berkas))
            ->assertForbidden();

        // Setelah resmi diajukan, Admin Fakultas dan Super Admin dapat melihat dan mengunduh
        $this->pengajuan->update(['status' => StatusPengajuan::Diajukan]);

        $this->actingAs($this->adminFakultas)
            ->get(route('berkas.lihat', $berkas))
            ->assertOk();

        $this->actingAs($this->adminFakultas)
            ->get(route('berkas.unduh', $berkas))
            ->assertOk();

        $this->actingAs($this->superAdmin)
            ->get(route('berkas.lihat', $berkas))
            ->assertOk();
    }

    public function test_dosen_pa_terkonfirmasi_dapat_melihat_berkas_sedangkan_belum_dikonfirmasi_403(): void
    {
        $prodi = Prodi::firstOrFail();
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '221055001',
            'prodi_id' => $prodi->id,
            'angkatan' => 2022,
        ]);

        $service = app(BerkasService::class);
        $file = UploadedFile::fake()->create('berkas_pa.pdf', 300, 'application/pdf');
        $berkas = $service->simpanBerkasPengajuan($file, $this->slotBukti, $this->pengajuan, $this->mahasiswa);

        $this->pengajuan->update(['status' => StatusPengajuan::Diajukan]);

        // Relasi PA belum dikonfirmasi (status: menunggu_konfirmasi)
        $relasi = RelasiAkademik::create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->dosenPa->id,
            'jenis' => 'pa',
            'status' => StatusRelasi::MenungguKonfirmasi,
            'dikonfirmasi_oleh' => null,
            'dikonfirmasi_pada' => null,
        ]);

        // Dosen PA belum terkonfirmasi ditolak (403)
        $this->actingAs($this->dosenPa)
            ->get(route('berkas.lihat', $berkas))
            ->assertForbidden();

        // Konfirmasi relasi PA
        $relasi->update([
            'status' => StatusRelasi::Dikonfirmasi,
            'dikonfirmasi_oleh' => $this->dosenPa->id,
            'dikonfirmasi_pada' => now(),
        ]);

        // Setelah dikonfirmasi, Dosen PA diizinkan melihat (200)
        $this->actingAs($this->dosenPa)
            ->get(route('berkas.lihat', $berkas))
            ->assertOk();
    }

    public function test_berkas_draf_dapat_dihapus_oleh_pemilik_tetapi_berkas_terkunci_tidak_dapat_dihapus(): void
    {
        $service = app(BerkasService::class);
        $file = UploadedFile::fake()->create('draf.pdf', 200, 'application/pdf');
        $berkas = $service->simpanBerkasPengajuan($file, $this->slotBukti, $this->pengajuan, $this->mahasiswa);

        // Status Draf: pemilik diizinkan menghapus
        $this->actingAs($this->mahasiswa)
            ->delete(route('berkas.hapus', $berkas))
            ->assertRedirect();

        $this->assertDatabaseMissing('berkas', ['id' => $berkas->id]);

        // Buat berkas baru pada pengajuan yang sudah berstatus 'Disetujui'
        $fileKunci = UploadedFile::fake()->create('kunci.pdf', 200, 'application/pdf');
        $this->pengajuan->update(['status' => StatusPengajuan::Disetujui]);
        $berkasKunci = $service->simpanBerkasPengajuan($fileKunci, $this->slotBukti, $this->pengajuan, $this->mahasiswa);

        // Pemilik mencoba menghapus saat sudah Disetujui -> 403 Ditolak
        $this->actingAs($this->mahasiswa)
            ->delete(route('berkas.hapus', $berkasKunci))
            ->assertForbidden();
    }

    public function test_artisan_bersihkan_berkas_yatim_menghapus_berkas_draf_tua_tanpa_pengajuan(): void
    {
        $service = app(BerkasService::class);

        // 1. Berkas draf yatim usia 10 hari yang lalu (harus dihapus)
        $fileTua = UploadedFile::fake()->create('yatim_tua.pdf', 100, 'application/pdf');
        $berkasTua = $service->simpanBerkasPengajuan($fileTua, $this->slotBukti, null, $this->mahasiswa);
        $berkasTua->created_at = now()->subDays(10);
        $berkasTua->save();

        // 2. Berkas draf baru usia 1 hari yang lalu (harus tetap aman)
        $fileBaru = UploadedFile::fake()->create('yatim_baru.pdf', 100, 'application/pdf');
        $berkasBaru = $service->simpanBerkasPengajuan($fileBaru, $this->slotBukti, null, $this->mahasiswa);
        $berkasBaru->created_at = now()->subDay();
        $berkasBaru->save();

        // Jalankan perintah artisan
        $this->artisan('frs:bersihkan-berkas-yatim --hari=7')
            ->expectsOutputToContain('Pembersihan selesai')
            ->assertSuccessful();

        $this->assertDatabaseMissing('berkas', ['id' => $berkasTua->id]);
        $this->assertDatabaseHas('berkas', ['id' => $berkasBaru->id]);
    }

    public function test_tamu_tidak_dapat_mengakses_berkas_privat_redirect_login(): void
    {
        $service = app(BerkasService::class);
        $file = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $berkas = $service->simpanBerkasPengajuan($file, $this->slotBukti, $this->pengajuan, $this->mahasiswa);

        $this->get(route('berkas.lihat', $berkas))
            ->assertRedirect(route('login'));

        $this->get(route('berkas.unduh', $berkas))
            ->assertRedirect(route('login'));
    }
}
