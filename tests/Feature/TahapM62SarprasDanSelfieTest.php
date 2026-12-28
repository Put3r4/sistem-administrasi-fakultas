<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\Inventaris;
use App\Models\PeriodeAkademik;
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

        PeriodeAkademik::factory()->aktif()->create([
            'nama' => 'Ganjil 2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'ganjil',
        ]);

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
     * Peminjaman ruangan > 4 jam (dalam rentang 05:00-18:00 WITA) diperbolehkan (batas 4 jam dihapus),
     * sedangkan peminjaman melewati pukul 18:00 WITA ditolak dengan pesan resmi.
     */
    public function test_penolakan_durasi_ruangan_melebihi_4_jam(): void
    {
        $ruanganService = app(PeminjamanRuanganService::class);
        $besok = now('Asia/Makassar')->addDay()->toDateString();

        // 5 jam: 08:00 s.d. 13:00 (300 menit) -> kini diperbolehkan
        $peminjaman = $ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangan->id,
            'tanggal_pinjam' => $besok,
            'jam_mulai' => '08:00',
            'jam_selesai' => '13:00',
            'durasi_menit' => 300,
            'keperluan' => 'Workshop Pemrograman Web Lanjut',
        ]);
        $this->assertSame(300, $peminjaman->durasi_menit);

        // Melewati pukul 18:00 WITA -> wajib ditolak
        $this->expectException(ValidationException::class);

        $ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangan->id,
            'tanggal_pinjam' => now('Asia/Makassar')->addDays(2)->toDateString(),
            'jam_mulai' => '15:00',
            'jam_selesai' => '19:00',
            'keperluan' => 'Kegiatan melewati pukul 18.00',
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
     * Siklus transisi status 4 tahap dengan foto selfie selesai real-time kamera web:
     * Diajukan -> Disetujui -> unggah selfie selesai -> MenungguVerifikasiSelesai -> Admin verifikasi -> Selesai.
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

        // 3. Mahasiswa unggah selfie selesai -> status beralih ke MenungguVerifikasiSelesai
        $fotoSelesai = UploadedFile::fake()->image('selfie_selesai.jpg', 640, 480);
        $berkasSelesai = $berkasService->simpanSelfie($fotoSelesai, $this->mahasiswa);
        $this->assertSame(JenisBerkas::SelfiePeminjaman, $berkasSelesai->jenis);
        $this->assertTrue((bool) $berkasSelesai->sensitif);

        $this->travelTo($peminjaman->waktuMulai('Asia/Makassar')->addMinutes(15));
        $peminjaman = $ruanganService->selesaiGunakanRuangan($peminjaman, $this->mahasiswa, $berkasSelesai);
        $this->travelBack();
        $this->assertSame(StatusPeminjamanRuangan::MenungguVerifikasiSelesai, $peminjaman->status);
        $this->assertSame($berkasSelesai->id, $peminjaman->selfie_selesai_berkas_id);

        // 4. Admin verifikasi fisik fasilitas -> status beralih ke Selesai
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

        $fotoSelesai = UploadedFile::fake()->image('wajah_rahasia_selesai.jpg', 640, 480);
        $berkasSelesai = $berkasService->simpanSelfie($fotoSelesai, $this->mahasiswa);
        $this->travelTo($peminjaman->waktuMulai('Asia/Makassar')->addMinutes(15));
        $peminjaman = $ruanganService->selesaiGunakanRuangan($peminjaman, $this->mahasiswa, $berkasSelesai);
        $this->travelBack();

        // Ambil dokumen disposisi yang diterbitkan sistem untuk peminjaman ini
        $dokumen = $peminjaman->dokumen;
        $this->assertNotNull($dokumen);

        // Akses halaman verifikasi publik tanpa login
        $response = $this->get("/verifikasi/{$dokumen->token_qr}");
        $response->assertStatus(200);

        // Pastikan tidak ada path atau nama berkas foto selfie yang bocor ke publik
        $response->assertDontSee($berkasSelesai->path_privat);
        $response->assertDontSee('wajah_rahasia_selesai.jpg');
        $response->assertDontSee('selfie_selesai');
    }

    /**
     * Label status menunggu_verifikasi_selesai tampil rapi tanpa underscore di lencana dan riwayat status.
     */
    public function test_label_status_menunggu_verifikasi_selesai_tampil_tanpa_underscore_di_lencana_dan_riwayat(): void
    {
        $ruanganService = app(PeminjamanRuanganService::class);
        $berkasService = app(BerkasService::class);

        $besok = now('Asia/Makassar')->addDay()->toDateString();
        $peminjaman = $ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangan->id,
            'tanggal_pinjam' => $besok,
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'durasi_menit' => 120,
            'keperluan' => 'Uji Tampilan Label Status Tanpa Underscore',
        ]);

        $peminjaman = $ruanganService->setujui($peminjaman, $this->adminFakultas);

        $fotoSelesai = UploadedFile::fake()->image('selfie_label_uji.jpg', 640, 480);
        $berkasSelesai = $berkasService->simpanSelfie($fotoSelesai, $this->mahasiswa);
        $this->travelTo($peminjaman->waktuMulai('Asia/Makassar')->addMinutes(15));
        $peminjaman = $ruanganService->selesaiGunakanRuangan($peminjaman, $this->mahasiswa, $berkasSelesai);
        $this->travelBack();

        $this->assertSame(StatusPeminjamanRuangan::MenungguVerifikasiSelesai, $peminjaman->status);

        $respSarpras = $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('dasbor.admin-fakultas.sarpras'));
        $respSarpras->assertOk();
        $respSarpras->assertSee('Menunggu Verifikasi Selesai');
        $respSarpras->assertDontSee('menunggu_verifikasi_selesai');
        $respSarpras->assertDontSee('MENUNGGU_VERIFIKASI_SELESAI');

        $respPemantauan = $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('dasbor.sarpras.pemantauan.ruangan', $peminjaman));
        $respPemantauan->assertOk();
        $respPemantauan->assertSee('Menunggu Verifikasi Selesai');
        $respPemantauan->assertDontSee('menunggu_verifikasi_selesai');
        $respPemantauan->assertDontSee('MENUNGGU_VERIFIKASI_SELESAI');

        $respPemohon = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.peminjaman-ruangan.show', $peminjaman->id));
        $respPemohon->assertOk();
        $respPemohon->assertSee('Menunggu Verifikasi Selesai');
        $respPemohon->assertDontSee('menunggu_verifikasi_selesai');
        $respPemohon->assertDontSee('MENUNGGU_VERIFIKASI_SELESAI');
    }
}
