<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\Inventaris;
use App\Models\ProfilMahasiswa;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\BerkasService;
use App\Services\PeminjamanInventarisService;
use App\Services\PeminjamanRuanganService;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TahapM62SarprasDanSelfieTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $adminFakultas;

    protected Ruangan $ruangan;

    protected Inventaris $inventaris;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(PeranSeeder::class);

        $this->adminFakultas = User::factory()->create(['name' => 'Admin Sarpras FRS']);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->mahasiswa = User::factory()->create([
            'name' => 'Rian Hidayat',
            'email' => 'rian@mhs.uts.ac.id',
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010088',
            'angkatan' => '2022',
            'no_wa' => '081234567888',
        ]);

        $this->ruangan = Ruangan::factory()->create([
            'nama' => 'Laboratorium Komputer Dasar',
            'aktif' => true,
        ]);

        $this->inventaris = Inventaris::factory()->create([
            'ruangan_id' => $this->ruangan->id,
            'total' => 10,
            'tersedia' => 10,
            'aktif' => true,
        ]);
    }

    /**
     * Pengujian pintu seleksi terpadu sarpras.
     */
    public function test_pintu_masuk_seleksi_terpadu_sarpras(): void
    {
        $this->actingAs($this->mahasiswa);

        $response = $this->get('/dasbor/mahasiswa/peminjaman');
        $response->assertStatus(200);
        $response->assertSee('Peminjaman Ruangan &amp; Fasilitas/Inventaris', false);
        $response->assertSee('Pinjam Ruangan');
        $response->assertSee('Pinjam Inventaris / Fasilitas');
    }

    /**
     * Penolakan reservasi jika durasi ruangan > 4 jam (240 menit).
     */
    public function test_penolakan_durasi_ruangan_melebihi_4_jam(): void
    {
        $ruanganService = app(PeminjamanRuanganService::class);
        $besok = now('Asia/Makassar')->addDay()->toDateString();

        // Ajukan 5 jam: 08:00 s.d. 13:00 (300 menit) -> harus gagal
        $this->expectException(ValidationException::class);

        $ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangan->id,
            'tanggal_pinjam' => $besok,
            'jam_mulai' => '08:00',
            'jam_selesai' => '13:00',
            'durasi_menit' => 300,
            'keperluan' => 'Workshop Pemrograman Web Lanjut',
        ]);
    }

    /**
     * Penolakan reservasi jika rentang peminjaman inventaris > 7 hari (1 minggu).
     */
    public function test_penolakan_durasi_inventaris_melebihi_7_hari(): void
    {
        $inventarisService = app(PeminjamanInventarisService::class);
        $tglPinjam = now('Asia/Makassar')->addDay()->toDateString();
        $tglKembali = now('Asia/Makassar')->addDays(10)->toDateString(); // 9 hari > 7 hari

        $this->expectException(ValidationException::class);

        $inventarisService->ajukan($this->mahasiswa, [
            'tanggal_pinjam' => $tglPinjam,
            'rencana_kembali' => $tglKembali,
            'keperluan' => 'Peminjaman untuk kegiatan expo',
        ], [
            [
                'inventaris_id' => $this->inventaris->id,
                'jumlah' => 1,
            ],
        ]);
    }

    /**
     * Siklus transisi status dengan foto selfie real-time kamera web:
     * Disetujui -> unggah selfie mulai -> Digunakan -> unggah selfie selesai -> MenungguVerifikasiSelesai -> Admin verifikasi -> Selesai.
     */
    public function test_siklus_transisi_status_ruangan_dengan_selfie(): void
    {
        $ruanganService = app(PeminjamanRuanganService::class);
        $berkasService = app(BerkasService::class);

        $besok = now('Asia/Makassar')->addDay()->toDateString();

        // 1. Ajukan peminjaman 2 jam (09:00 - 11:00)
        $peminjaman = $ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangan->id,
            'tanggal_pinjam' => $besok,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'durasi_menit' => 120,
            'keperluan' => 'Praktikum Komputasi Awan Mandiri',
        ]);

        $this->assertSame(StatusPeminjamanRuangan::Diajukan, $peminjaman->status);

        // 2. Disetujui oleh Admin
        $peminjaman = $ruanganService->setujui($peminjaman, $this->adminFakultas, 'Disetujui untuk kegiatan praktikum.');
        $this->assertSame(StatusPeminjamanRuangan::Disetujui, $peminjaman->status);

        // 3. Mahasiswa unggah selfie mulai -> status beralih ke Digunakan
        $fotoMulai = UploadedFile::fake()->image('selfie_mulai.jpg', 640, 480);
        $berkasMulai = $berkasService->simpanSelfie($fotoMulai, $this->mahasiswa);
        $this->assertSame(JenisBerkas::SelfiePeminjaman, $berkasMulai->jenis);
        $this->assertTrue((bool) $berkasMulai->sensitif);

        $peminjaman = $ruanganService->mulaiGunakanRuangan($peminjaman, $this->mahasiswa, $berkasMulai);
        $this->assertSame(StatusPeminjamanRuangan::Digunakan, $peminjaman->status);
        $this->assertSame($berkasMulai->id, $peminjaman->selfie_mulai_berkas_id);

        // 4. Mahasiswa unggah selfie selesai -> status beralih ke MenungguVerifikasiSelesai
        $fotoSelesai = UploadedFile::fake()->image('selfie_selesai.jpg', 640, 480);
        $berkasSelesai = $berkasService->simpanSelfie($fotoSelesai, $this->mahasiswa);

        $peminjaman = $ruanganService->selesaiGunakanRuangan($peminjaman, $this->mahasiswa, $berkasSelesai);
        $this->assertSame(StatusPeminjamanRuangan::MenungguVerifikasiSelesai, $peminjaman->status);
        $this->assertSame($berkasSelesai->id, $peminjaman->selfie_selesai_berkas_id);

        // 5. Admin verifikasi fisik fasilitas -> status beralih ke Selesai
        $peminjaman = $ruanganService->verifikasiSelesai($peminjaman, $this->adminFakultas, 'Ruangan dan perangkat telah dicek lengkap & bersih.');
        $this->assertSame(StatusPeminjamanRuangan::Selesai, $peminjaman->status);
    }

    /**
     * Verifikasi keamanan data pribadi: URL verifikasi publik aman dari kebocoran foto selfie (UU PDP).
     */
    public function test_url_verifikasi_publik_aman_dari_kebocoran_foto_selfie(): void
    {
        $ruanganService = app(PeminjamanRuanganService::class);
        $berkasService = app(BerkasService::class);

        $besok = now('Asia/Makassar')->addDay()->toDateString();
        $peminjaman = $ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangan->id,
            'tanggal_pinjam' => $besok,
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'durasi_menit' => 120,
            'keperluan' => 'Uji Verifikasi Keamanan Privasi',
        ]);

        $peminjaman = $ruanganService->setujui($peminjaman, $this->adminFakultas);

        $fotoMulai = UploadedFile::fake()->image('wajah_rahasia_mulai.jpg', 640, 480);
        $berkasMulai = $berkasService->simpanSelfie($fotoMulai, $this->mahasiswa);
        $peminjaman = $ruanganService->mulaiGunakanRuangan($peminjaman, $this->mahasiswa, $berkasMulai);

        // Ambil dokumen disposisi yang diterbitkan sistem untuk peminjaman ini
        $dokumen = $peminjaman->dokumen;
        $this->assertNotNull($dokumen);

        // Akses halaman verifikasi publik tanpa login
        $response = $this->get("/verifikasi/{$dokumen->token_qr}");
        $response->assertStatus(200);

        // Pastikan tidak ada path atau nama berkas foto selfie yang bocor ke publik
        $response->assertDontSee($berkasMulai->path_privat);
        $response->assertDontSee('wajah_rahasia_mulai.jpg');
        $response->assertDontSee('selfie_mulai');
    }
}
