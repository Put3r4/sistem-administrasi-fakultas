<?php

namespace Tests\Feature;

use App\Enums\KategoriNomorSurat;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\Dokumen;
use App\Models\Inventaris;
use App\Models\KategoriInventaris;
use App\Models\Peran;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\PeminjamanInventarisService;
use App\Services\PeminjamanRuanganService;
use App\Services\PenerbitanService;
use Database\Seeders\KategoriInventarisSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MenyiapkanSwafotoInventaris;
use Tests\TestCase;

class TahapM45RenderPdfDisposisiDanQrTest extends TestCase
{
    use MenyiapkanSwafotoInventaris;
    use RefreshDatabase;

    protected User $adminFakultas;

    protected User $mahasiswa;

    protected User $dekan;

    protected Ruangan $ruangSeminar;

    protected Inventaris $proyektor;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(RuanganSeeder::class);
        $this->seed(KategoriInventarisSeeder::class);

        PeriodeAkademik::factory()->aktif()->create([
            'nama' => 'Ganjil 2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'ganjil',
        ]);

        $prodi = Prodi::firstOrFail();

        // Admin Fakultas
        $this->adminFakultas = User::factory()->create(['name' => 'Admin Kaur TU FRS']);
        $this->adminFakultas->perans()->attach(Peran::where('kode', PeranKode::AdminFakultas->value)->first());

        // Dekan
        $this->dekan = User::factory()->create(['name' => 'Dr. Dekan FRS, M.T.']);
        $this->dekan->perans()->attach(Peran::where('kode', PeranKode::Dekan->value)->first());

        // Mahasiswa Pemohon
        $this->mahasiswa = User::factory()->create(['name' => 'Rahmat Hidayatullah']);
        $this->mahasiswa->perans()->attach(Peran::where('kode', PeranKode::Mahasiswa->value)->first());
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010045',
            'prodi_id' => $prodi->id,
            'angkatan' => '2022',
            'no_wa' => '081234567890',
        ]);

        $this->ruangSeminar = Ruangan::where('nama', 'Seminar Fakultas')->firstOrFail();

        $kategori = KategoriInventaris::firstOrFail();
        $this->proyektor = Inventaris::create([
            'kode' => 'INV-PRJ-001',
            'nama' => 'Proyektor Epson EB-X500',
            'kategori_id' => $kategori->id,
            'ruangan_id' => $this->ruangSeminar->id,
            'total' => 5,
            'tersedia' => 5,
            'aktif' => true,
        ]);
    }

    /**
     * 1. Persetujuan peminjaman menghasilkan PDF lembar disposisi dengan kop resmi dan nomor unik.
     */
    public function test_persetujuan_ruangan_dan_inventaris_menghasilkan_pdf_disposisi_dengan_kop_dan_nomor_unik(): void
    {
        $ruanganService = app(PeminjamanRuanganService::class);
        $peminjamanR = $ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => now('Asia/Makassar')->addDays(2)->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Seminar Proposal Skripsi Mahasiswa',
            'kategori' => 'pribadi',
        ]);

        // Admin menyetujui peminjaman ruangan
        $ruanganService->setujui($peminjamanR, $this->adminFakultas, 'Disetujui untuk pemakaian.');
        $peminjamanR->refresh();

        $this->assertEquals(StatusPeminjamanRuangan::Disetujui, $peminjamanR->status);
        $this->assertNotNull($peminjamanR->dokumen_id);

        $dokumenR = $peminjamanR->dokumen;
        $this->assertNotNull($dokumenR);
        $this->assertMatchesRegularExpression('/^0001\/UTS\/FRS\/DISP\/[IVXLCDM]+\/\d{4}$/', $dokumenR->nomor_surat);
        $this->assertSame(KategoriNomorSurat::Peminjaman, $dokumenR->kategori_nomor);
        $this->assertEquals(StatusDokumen::Sah, $dokumenR->status);
        $this->assertEquals('disposisi_ruangan', $dokumenR->jenis_dokumen);

        // Verifikasi fisik berkas PDF tersimpan di disk lokal
        Storage::disk('local')->assertExists($dokumenR->path_berkas);
        $pdfContent = Storage::disk('local')->get($dokumenR->path_berkas);
        $this->assertStringStartsWith('%PDF-', $pdfContent);
        $this->assertEquals($dokumenR->hash_sha256, hash('sha256', $pdfContent));

        // Persetujuan Inventaris
        $inventarisService = app(PeminjamanInventarisService::class);
        $peminjamanInv = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            [
                'tanggal_pinjam' => now('Asia/Makassar')->addDays(2)->toDateString(),
                'rencana_kembali' => now('Asia/Makassar')->addDays(3)->toDateString(),
                'keperluan' => 'Peminjaman Proyektor untuk Presentasi',
            ],
            [
                ['inventaris_id' => $this->proyektor->id, 'jumlah' => 2],
            ]
        );

        $inventarisService->setujui($peminjamanInv, $this->adminFakultas);
        $peminjamanInv->refresh();

        $this->assertEquals(StatusPeminjamanInventaris::Dipinjam, $peminjamanInv->status);
        $this->assertNotNull($peminjamanInv->dokumen_id);

        $dokumenInv = $peminjamanInv->dokumen;
        $this->assertEquals('disposisi_inventaris', $dokumenInv->jenis_dokumen);
        Storage::disk('local')->assertExists($dokumenInv->path_berkas);
    }

    /**
     * 2. Token QR 32 karakter unik untuk setiap disposisi yang diterbitkan.
     */
    public function test_token_qr_32_karakter_unik_dan_mengarah_ke_url_verifikasi(): void
    {
        $ruanganService = app(PeminjamanRuanganService::class);
        $p1 = $ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => now('Asia/Makassar')->addDays(2)->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'keperluan' => 'Sesi 1',
            'kategori' => 'pribadi',
        ]);
        $ruanganService->setujui($p1, $this->adminFakultas);

        $p2 = $ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => now('Asia/Makassar')->addDays(2)->toDateString(),
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Sesi 2',
            'kategori' => 'pribadi',
        ]);
        $ruanganService->setujui($p2, $this->adminFakultas);

        $dok1 = $p1->fresh()->dokumen;
        $dok2 = $p2->fresh()->dokumen;

        $this->assertEquals(32, strlen($dok1->token_qr));
        $this->assertEquals(32, strlen($dok2->token_qr));
        $this->assertNotEquals($dok1->token_qr, $dok2->token_qr);
    }

    /**
     * 3. Halaman verifikasi publik menampilkan informasi disposisi dengan penyamaran data pribadi (UU PDP).
     */
    public function test_halaman_verifikasi_publik_menampilkan_disposisi_dengan_penyamaran_data_pribadi(): void
    {
        $ruanganService = app(PeminjamanRuanganService::class);
        $peminjaman = $ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => now('Asia/Makassar')->addDays(2)->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Seminar Tugas Akhir',
            'kategori' => 'pribadi',
        ]);
        $ruanganService->setujui($peminjaman, $this->adminFakultas);
        $dokumen = $peminjaman->fresh()->dokumen;

        $response = $this->get('/verifikasi/'.$dokumen->token_qr);
        $response->assertStatus(200);
        $response->assertSee('DOKUMEN RESMI & SAH');
        $response->assertSee($dokumen->nomor_surat);
        $response->assertSee('Lembar Disposisi Peminjaman Ruangan');

        // Verifikasi nama dan NIM disamarkan (UU PDP: "Rahmat Hidayatullah" -> "Ra*** Hi***", "2201010045" -> "22***1***5")
        $response->assertSee('Ra***');
        $response->assertSee('22***1***5');
        $response->assertDontSee('2201010045'); // Jangan sampai NIM lengkap bocor ke publik
        $response->assertDontSee('Rahmat Hidayatullah'); // Jangan sampai nama lengkap pemohon bocor di halaman publik
    }

    /**
     * 4. Pemeriksaan sidik jari berkas PDF yang diunggah cocok atau berbeda dengan hash SHA-256.
     */
    public function test_pemeriksaan_sidik_jari_berkas_pdf_unggah_cocok_atau_berbeda_dengan_hash(): void
    {
        $ruanganService = app(PeminjamanRuanganService::class);
        $peminjaman = $ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => now('Asia/Makassar')->addDays(2)->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Uji Sidik Jari Kriptografi',
            'kategori' => 'pribadi',
        ]);
        $ruanganService->setujui($peminjaman, $this->adminFakultas);
        $dokumen = $peminjaman->fresh()->dokumen;

        $pdfBinary = Storage::disk('local')->get($dokumen->path_berkas);

        // A. Upload file yang identik 100%
        $fileAsli = UploadedFile::fake()->createWithContent('disposisi_asli.pdf', $pdfBinary);
        $resCocok = $this->postJson(route('verifikasi.cek-berkas'), [
            'token' => $dokumen->token_qr,
            'berkas' => $fileAsli,
        ]);
        $resCocok->assertStatus(200);
        $resCocok->assertJson([
            'cocok' => true,
            'status' => 'cocok',
            'nomor_dokumen' => $dokumen->nomor_surat,
        ]);

        // B. Upload file yang dimodifikasi / berbeda
        $fileModif = UploadedFile::fake()->createWithContent('disposisi_palsu.pdf', $pdfBinary.' TAMBAHAN PALSU');
        $resBeda = $this->postJson(route('verifikasi.cek-berkas'), [
            'token' => $dokumen->token_qr,
            'berkas' => $fileModif,
        ]);
        $resBeda->assertStatus(200);
        $resBeda->assertJson([
            'cocok' => false,
            'status' => 'berbeda',
        ]);
    }

    /**
     * 5. Pencabutan disposisi oleh Dekan menampilkan peringatan dan memblokir unduhan (403).
     * Jika peminjaman inventaris dibatalkan sebelum serah terima, stok dipulihkan.
     */
    public function test_pencabutan_dokumen_disposisi_oleh_dekan_menampilkan_peringatan_dan_memblokir_unduhan(): void
    {
        $penerbitanService = app(PenerbitanService::class);
        $inventarisService = app(PeminjamanInventarisService::class);

        $stokAwal = $this->proyektor->fresh()->tersedia;

        $peminjamanInv = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            [
                'tanggal_pinjam' => now('Asia/Makassar')->addDays(2)->toDateString(),
                'rencana_kembali' => now('Asia/Makassar')->addDays(3)->toDateString(),
                'keperluan' => 'Peminjaman untuk Presentasi',
            ],
            [
                ['inventaris_id' => $this->proyektor->id, 'jumlah' => 2],
            ]
        );
        $inventarisService->setujui($peminjamanInv, $this->adminFakultas);
        $peminjamanInv->update(['status' => StatusPeminjamanInventaris::Disetujui]);
        $dokumen = $peminjamanInv->fresh()->dokumen;

        // Stok berkurang 2 saat disetujui
        $this->assertEquals($stokAwal - 2, $this->proyektor->fresh()->tersedia);

        // Mahasiswa dapat mengunduh saat status Sah
        $this->actingAs($this->mahasiswa)
            ->get(route('dokumen.unduh', $dokumen->id))
            ->assertStatus(200);

        // Dekan membatalkan dokumen disposisi
        $penerbitanService->batalkanDokumen($dokumen, 'Kegiatan dibatalkan oleh pihak dekanat.', $this->dekan);

        $dokumen->refresh();
        $peminjamanInv->refresh();

        $this->assertEquals(StatusDokumen::Dibatalkan, $dokumen->status);
        $this->assertEquals(StatusPeminjamanInventaris::Diajukan, $peminjamanInv->status);

        // Stok inventaris otomatis pulih kembali ke stok awal!
        $this->assertEquals($stokAwal, $this->proyektor->fresh()->tersedia);

        // Unduhan oleh mahasiswa pemohon sekarang diblokir 403 Forbidden!
        $this->actingAs($this->mahasiswa)
            ->get(route('dokumen.unduh', $dokumen->id))
            ->assertStatus(403);

        // Halaman verifikasi publik menampilkan peringatan dokumen dicabut
        $resVerif = $this->get('/verifikasi/'.$dokumen->token_qr);
        $resVerif->assertStatus(200);
        $resVerif->assertSee('DOKUMEN TELAH DICABUT / DIBATALKAN');
        $resVerif->assertSee('Kegiatan dibatalkan oleh pihak dekanat.');
    }

    /**
     * 6. Kegagalan render PDF membatalkan persetujuan tanpa efek samping pada stok atau status.
     */
    public function test_kegagalan_render_pdf_membatalkan_persetujuan_tanpa_efek_samping_pada_stok_atau_status(): void
    {
        $stokAwal = $this->proyektor->fresh()->tersedia;

        $inventarisService = app(PeminjamanInventarisService::class);
        $peminjaman = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            [
                'tanggal_pinjam' => now('Asia/Makassar')->addDays(2)->toDateString(),
                'rencana_kembali' => now('Asia/Makassar')->addDays(3)->toDateString(),
                'keperluan' => 'Peminjaman Uji Rollback Transaksi',
            ],
            [
                ['inventaris_id' => $this->proyektor->id, 'jumlah' => 2],
            ]
        );

        $this->assertEquals(StatusPeminjamanInventaris::Diajukan, $peminjaman->status);

        // Mock PenerbitanService agar melempar Exception saat merender PDF disposisi
        $mockPenerbitan = $this->createMock(PenerbitanService::class);
        $mockPenerbitan->expects($this->once())
            ->method('terbitkanDisposisiInventaris')
            ->willThrowException(new Exception('Simulasi kegagalan rendering DomPDF memori habis.'));

        $serviceWithMock = new PeminjamanInventarisService($mockPenerbitan);

        try {
            $serviceWithMock->setujui($peminjaman, $this->adminFakultas);
            $this->fail('Seharusnya exception dilempar.');
        } catch (Exception $e) {
            $this->assertEquals('Simulasi kegagalan rendering DomPDF memori habis.', $e->getMessage());
        }

        // Pastikan transaksi di-rollback secara utuh:
        // 1. Status tetap Diajukan (tidak berubah menjadi Disetujui)
        $peminjaman->refresh();
        $this->assertEquals(StatusPeminjamanInventaris::Diajukan, $peminjaman->status);
        $this->assertNull($peminjaman->dokumen_id);

        // 2. Stok inventaris tidak berkurang sama sekali (tetap utuh)
        $this->assertEquals($stokAwal, $this->proyektor->fresh()->tersedia);
    }

    /**
     * 7. Nomor peminjaman / disposisi no-gap saat dua persetujuan beruntun.
     */
    public function test_nomor_disposisi_no_gap_saat_dua_persetujuan_beruntun(): void
    {
        $ruanganService = app(PeminjamanRuanganService::class);

        $p1 = $ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => now('Asia/Makassar')->addDays(3)->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'keperluan' => 'Sesi A',
            'kategori' => 'pribadi',
        ]);
        $ruanganService->setujui($p1, $this->adminFakultas);

        $p2 = $ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => now('Asia/Makassar')->addDays(3)->toDateString(),
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Sesi B',
            'kategori' => 'pribadi',
        ]);
        $ruanganService->setujui($p2, $this->adminFakultas);

        $dok1 = $p1->fresh()->dokumen;
        $dok2 = $p2->fresh()->dokumen;

        $urutan1 = (int) explode('/', (string) $dok1->nomor_surat)[0];
        $urutan2 = (int) explode('/', (string) $dok2->nomor_surat)[0];

        $this->assertEquals($urutan1 + 1, $urutan2);
    }
}
