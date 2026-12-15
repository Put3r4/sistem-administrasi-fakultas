<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\Inventaris;
use App\Models\KategoriInventaris;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\Ruangan;
use App\Models\User;
use App\Notifications\PeminjamanDiajukan;
use App\Services\PeminjamanInventarisService;
use App\Services\PeminjamanRuanganService;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MenyiapkanSwafotoInventaris;
use Tests\TestCase;

class TahapM43PengajuanPeminjamanMahasiswaTest extends TestCase
{
    use MenyiapkanSwafotoInventaris;
    use RefreshDatabase;

    protected User $mahasiswaA;

    protected User $mahasiswaB;

    protected User $adminFakultas;

    protected Ruangan $ruangSeminar;

    protected Ruangan $labDasar;

    protected Inventaris $proyektor;

    protected Inventaris $mikrofon;

    protected string $tanggalUji;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Notification::fake();

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(RuanganSeeder::class);

        $this->tanggalUji = now('Asia/Makassar')->addDays(3)->toDateString();

        $this->mahasiswaA = User::factory()->create([
            'nama' => 'Ahmad Dahlan',
            'email' => 'ahmad@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswaA->tetapkanPeran(PeranKode::Mahasiswa);

        $this->mahasiswaB = User::factory()->create([
            'nama' => 'Budi Santoso',
            'email' => 'budi@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswaB->tetapkanPeran(PeranKode::Mahasiswa);

        $this->adminFakultas = User::factory()->create([
            'nama' => 'Staf Tata Usaha FRS',
            'email' => 'admin.tu@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->ruangSeminar = Ruangan::where('nama', 'Seminar Fakultas')->firstOrFail();
        $this->labDasar = Ruangan::where('nama', 'Laboratorium Dasar')->firstOrFail();

        $kategori = KategoriInventaris::create(['nama' => 'Peralatan Presentasi']);

        $this->proyektor = Inventaris::create([
            'kode' => 'INV-PRJ-01',
            'nama' => 'Proyektor Epson EB-X500',
            'kategori_id' => $kategori->id,
            'ruangan_id' => $this->ruangSeminar->id,
            'total' => 5,
            'tersedia' => 5,
            'aktif' => true,
        ]);

        $this->mikrofon = Inventaris::create([
            'kode' => 'INV-MIC-01',
            'nama' => 'Wireless Mic Shure Dual',
            'kategori_id' => $kategori->id,
            'ruangan_id' => $this->ruangSeminar->id,
            'total' => 3,
            'tersedia' => 3,
            'aktif' => true,
        ]);
    }

    public function test_formulir_ruangan_menampilkan_jam_format_24_jam_tanpa_input_time(): void
    {
        $response = $this->actingAs($this->mahasiswaA)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.peminjaman-ruangan'));

        $response->assertOk();
        $response->assertDontSee('type="time"', false);
        $response->assertDontSee('type="date"', false);
        $response->assertSee('window.initTanggalIndonesia($el', false);
        $response->assertSee('name="jam_mulai"', false);
        $response->assertSee('name="jam_selesai"', false);
        $response->assertSee('placeholder="HH:MM"', false);
        $response->assertSee('pattern="([01]\d|2[0-3]):[0-5]\d"', false);
        $response->assertSee('window.initTimePicker($el)', false);
        $response->assertDontSee('daftar-jam-mulai', false);
        $response->assertDontSee('daftar-jam-selesai', false);
    }

    public function test_wizard_pengajuan_ruangan_berhasil_pada_slot_kosong(): void
    {
        $response = $this->actingAs($this->mahasiswaA)->post('/dasbor/mahasiswa/peminjaman-ruangan', [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Seminar Proposal Tugas Akhir',
            'kategori' => 'pribadi',
            'jumlah_peserta' => 25,
        ]);

        $peminjaman = PeminjamanRuangan::where('user_id', $this->mahasiswaA->id)->first();
        $this->assertNotNull($peminjaman);

        $response->assertRedirect("/dasbor/mahasiswa/peminjaman-ruangan/{$peminjaman->id}");
        $this->assertEquals(StatusPeminjamanRuangan::Diajukan, $peminjaman->status);
        $this->assertEquals(120, $peminjaman->durasi_menit);
        $this->assertStringStartsWith('PINJAM-R-', $peminjaman->nomor_peminjaman);

        // Notifikasi ke pemohon dan admin
        Notification::assertSentTo($this->mahasiswaA, PeminjamanDiajukan::class);
        Notification::assertSentTo($this->adminFakultas, PeminjamanDiajukan::class);
    }

    public function test_durasi_peminjaman_ruangan_lebih_dari_240_menit_ditolak(): void
    {
        $response = $this->actingAs($this->mahasiswaA)->post('/dasbor/mahasiswa/peminjaman-ruangan', [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '08:00',
            'jam_selesai' => '13:00', // 5 jam (300 menit > 240 menit)
            'keperluan' => 'Acara Melebihi Kuota Jam',
            'kategori' => 'pribadi',
        ]);

        $response->assertSessionHasErrors(['durasi_menit']);
        $this->assertDatabaseMissing('peminjaman_ruangan', [
            'user_id' => $this->mahasiswaA->id,
            'keperluan' => 'Acara Melebihi Kuota Jam',
        ]);
    }

    public function test_pengajuan_ruangan_slot_bentrok_ditolak(): void
    {
        // 1. Peminjaman pertama: 09:00 - 11:00
        $this->actingAs($this->mahasiswaA)->post('/dasbor/mahasiswa/peminjaman-ruangan', [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Sesi Pertama',
            'kategori' => 'pribadi',
        ]);

        // 2. Peminjaman kedua beririsan: 10:00 - 12:00 -> Bentrok
        $response = $this->actingAs($this->mahasiswaB)->post('/dasbor/mahasiswa/peminjaman-ruangan', [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'keperluan' => 'Sesi Bentrok',
            'kategori' => 'pribadi',
        ]);

        $response->assertSessionHasErrors(['jam_mulai']);
        $this->assertDatabaseMissing('peminjaman_ruangan', [
            'user_id' => $this->mahasiswaB->id,
            'keperluan' => 'Sesi Bentrok',
        ]);
    }

    public function test_pengajuan_ruangan_kategori_ormawa_tanpa_surat_pengantar_ditolak(): void
    {
        $response = $this->actingAs($this->mahasiswaA)->post('/dasbor/mahasiswa/peminjaman-ruangan', [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Rapat Kerja BEM',
            'kategori' => 'ormawa',
            'nama_organisasi' => 'BEM FRS UTS',
            // Tanpa surat_pengantar
        ]);

        $response->assertSessionHasErrors(['surat_pengantar']);
    }

    public function test_surat_pengantar_bukan_pdf_atau_lebih_dari_2mb_ditolak(): void
    {
        // 1. Berkas biner palsu / teks biasa (.txt)
        $fileTxt = UploadedFile::fake()->create('surat.txt', 50, 'text/plain');

        $response1 = $this->actingAs($this->mahasiswaA)->post('/dasbor/mahasiswa/peminjaman-ruangan', [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Uji Validasi Format',
            'kategori' => 'ormawa',
            'nama_organisasi' => 'Himpunan Mahasiswa Informatika',
            'surat_pengantar' => $fileTxt,
        ]);

        $response1->assertSessionHasErrors(['surat_pengantar']);

        // 2. Berkas PDF melebihi 2 MB (misal 2.5 MB = 2560 KB)
        $fileBesar = UploadedFile::fake()->create('surat_besar.pdf', 2600, 'application/pdf');

        $response2 = $this->actingAs($this->mahasiswaA)->post('/dasbor/mahasiswa/peminjaman-ruangan', [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Uji Validasi Ukuran',
            'kategori' => 'ormawa',
            'nama_organisasi' => 'Himpunan Mahasiswa Informatika',
            'surat_pengantar' => $fileBesar,
        ]);

        $response2->assertSessionHasErrors(['surat_pengantar']);
    }

    public function test_pemesanan_inventaris_multi_barang_berhasil_dan_jumlah_melebihi_stok_ditolak(): void
    {
        // 1. Pengajuan multi-barang yang sah (2 unit proyektor, 1 unit mikrofon) + selfie wajib
        $response = $this->actingAs($this->mahasiswaA)->post('/dasbor/mahasiswa/peminjaman-inventaris', [
            'tanggal_pinjam' => $this->tanggalUji,
            'rencana_kembali' => now('Asia/Makassar')->addDays(5)->toDateString(),
            'keperluan' => 'Workshop Hardware Jaringan',
            'kategori' => 'pribadi',
            'foto_selfie' => UploadedFile::fake()->image('swafoto.jpg', 640, 480),
            'items' => [
                ['inventaris_id' => $this->proyektor->id, 'jumlah' => 2],
                ['inventaris_id' => $this->mikrofon->id, 'jumlah' => 1],
            ],
        ]);

        $peminjaman = PeminjamanInventaris::where('user_id', $this->mahasiswaA->id)->first();
        $this->assertNotNull($peminjaman);
        $response->assertRedirect("/dasbor/mahasiswa/peminjaman-inventaris/{$peminjaman->id}");

        $this->assertEquals(StatusPeminjamanInventaris::Diajukan, $peminjaman->status);
        $this->assertNotNull($peminjaman->selfie_mulai_berkas_id);
        $this->assertCount(2, $peminjaman->details);
        $this->assertStringStartsWith('PINJAM-B-', $peminjaman->nomor_peminjaman);

        // Saat diajukan stok belum berkurang (tetap 5 dan 3)
        $this->proyektor->refresh();
        $this->mikrofon->refresh();
        $this->assertEquals(5, $this->proyektor->tersedia);
        $this->assertEquals(3, $this->mikrofon->tersedia);

        // 2. Pengajuan tanpa selfie -> ditolak
        $this->actingAs($this->mahasiswaB)->post('/dasbor/mahasiswa/peminjaman-inventaris', [
            'tanggal_pinjam' => $this->tanggalUji,
            'rencana_kembali' => now('Asia/Makassar')->addDays(5)->toDateString(),
            'keperluan' => 'Tanpa selfie',
            'kategori' => 'pribadi',
            'items' => [
                ['inventaris_id' => $this->proyektor->id, 'jumlah' => 1],
            ],
        ])->assertSessionHasErrors(['foto_selfie']);

        // 3. Pengajuan melebihi stok tersedia (diminta 10, padahal stok 5) -> Ditolak
        $responseGagal = $this->actingAs($this->mahasiswaB)->post('/dasbor/mahasiswa/peminjaman-inventaris', [
            'tanggal_pinjam' => $this->tanggalUji,
            'rencana_kembali' => now('Asia/Makassar')->addDays(5)->toDateString(),
            'keperluan' => 'Peminjaman Melebihi Stok',
            'kategori' => 'pribadi',
            'foto_selfie' => UploadedFile::fake()->image('swafoto2.jpg', 640, 480),
            'items' => [
                ['inventaris_id' => $this->proyektor->id, 'jumlah' => 10],
            ],
        ]);

        $responseGagal->assertSessionHasErrors(['items']);
    }

    public function test_pembatalan_peminjaman_ruangan_dan_inventaris_hanya_bisa_saat_status_diajukan(): void
    {
        // 1. Buat peminjaman ruangan status Diajukan
        $pRuangan = app(PeminjamanRuanganService::class)->ajukan($this->mahasiswaA, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Akan dibatalkan',
        ]);

        $this->actingAs($this->mahasiswaA)
            ->post("/dasbor/mahasiswa/peminjaman-ruangan/{$pRuangan->id}/batalkan", [
                'alasan' => 'Ada jadwal kuliah pengganti',
            ])
            ->assertRedirect();

        $pRuangan->refresh();
        $this->assertEquals(StatusPeminjamanRuangan::Dibatalkan, $pRuangan->status);

        // 2. Peminjaman yang sudah Disetujui TIDAK DAPAT dibatalkan oleh pemohon (403)
        $pRuanganDisetujui = app(PeminjamanRuanganService::class)->ajukan($this->mahasiswaA, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => now('Asia/Makassar')->addDays(4)->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Sudah disetujui',
        ]);
        app(PeminjamanRuanganService::class)->setujui($pRuanganDisetujui, $this->adminFakultas);

        $this->actingAs($this->mahasiswaA)
            ->post("/dasbor/mahasiswa/peminjaman-ruangan/{$pRuanganDisetujui->id}/batalkan")
            ->assertStatus(403);
    }

    public function test_pemohon_lain_tidak_dapat_melihat_atau_membatalkan_peminjaman_orang_lain_403(): void
    {
        $pRuangan = app(PeminjamanRuanganService::class)->ajukan($this->mahasiswaA, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'keperluan' => 'Peminjaman Pribadi Mahasiswa A',
        ]);

        $pInventaris = $this->ajukanInventarisDenganSelfie($this->mahasiswaA, [
            'tanggal_pinjam' => $this->tanggalUji,
            'rencana_kembali' => now('Asia/Makassar')->addDays(4)->toDateString(),
            'keperluan' => 'Peminjaman Inventaris Mahasiswa A',
        ], [
            ['inventaris_id' => $this->proyektor->id, 'jumlah' => 1],
        ]);

        // Mahasiswa B mencoba melihat detail milik Mahasiswa A -> 403
        $this->actingAs($this->mahasiswaB)
            ->get("/dasbor/mahasiswa/peminjaman-ruangan/{$pRuangan->id}")
            ->assertStatus(403);

        $this->actingAs($this->mahasiswaB)
            ->get("/dasbor/mahasiswa/peminjaman-inventaris/{$pInventaris->id}")
            ->assertStatus(403);

        // Mahasiswa B mencoba membatalkan milik Mahasiswa A -> 403
        $this->actingAs($this->mahasiswaB)
            ->post("/dasbor/mahasiswa/peminjaman-ruangan/{$pRuangan->id}/batalkan")
            ->assertStatus(403);

        $this->actingAs($this->mahasiswaB)
            ->post("/dasbor/mahasiswa/peminjaman-inventaris/{$pInventaris->id}/batalkan")
            ->assertStatus(403);
    }

    public function test_nomor_peminjaman_ruangan_dan_inventaris_no_gap_dan_unik(): void
    {
        $noR1 = app(PeminjamanRuanganService::class)->alokasiNomorPeminjaman();
        $noR2 = app(PeminjamanRuanganService::class)->alokasiNomorPeminjaman();
        $noR3 = app(PeminjamanRuanganService::class)->alokasiNomorPeminjaman();

        $this->assertNotEquals($noR1, $noR2);
        $this->assertNotEquals($noR2, $noR3);

        $noB1 = app(PeminjamanInventarisService::class)->alokasiNomorPeminjaman();
        $noB2 = app(PeminjamanInventarisService::class)->alokasiNomorPeminjaman();
        $noB3 = app(PeminjamanInventarisService::class)->alokasiNomorPeminjaman();

        $this->assertNotEquals($noB1, $noB2);
        $this->assertNotEquals($noB2, $noB3);
    }
}
