<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\Inventaris;
use App\Models\KategoriInventaris;
use App\Models\PeminjamanInventaris;
use App\Models\PeriodeAkademik;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\PeminjamanInventarisService;
use App\Services\PeminjamanRuanganService;
use Database\Seeders\PeranSeeder;
use Database\Seeders\RuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\MenyiapkanSwafotoInventaris;
use Tests\TestCase;

class TahapM41SkemaModelPeminjamanTest extends TestCase
{
    use MenyiapkanSwafotoInventaris;
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $adminFakultas;

    protected Ruangan $ruanganSeminar;

    protected Inventaris $proyektor;

    protected PeminjamanRuanganService $ruanganService;

    protected PeminjamanInventarisService $inventarisService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(RuanganSeeder::class);

        PeriodeAkademik::factory()->aktif()->create([
            'nama' => 'Ganjil 2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'ganjil',
        ]);

        $this->ruanganService = app(PeminjamanRuanganService::class);
        $this->inventarisService = app(PeminjamanInventarisService::class);

        $this->mahasiswa = User::factory()->create([
            'nama' => 'Ahmad Dahlan',
            'email' => 'mahasiswa@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        $this->adminFakultas = User::factory()->create([
            'nama' => 'Admin Tata Usaha',
            'email' => 'admin@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->ruanganSeminar = Ruangan::where('nama', 'like', '%Seminar%')->first() ?? Ruangan::first();

        $kategori = KategoriInventaris::create(['nama' => 'Perangkat Multimedia']);
        $this->proyektor = Inventaris::create([
            'kode' => 'INV-PRJ-01',
            'nama' => 'Proyektor Epson EB-X400',
            'kategori_id' => $kategori->id,
            'ruangan_id' => $this->ruanganSeminar->id,
            'total' => 5,
            'tersedia' => 5,
            'aktif' => true,
        ]);
    }

    public function test_alokasi_nomor_peminjaman_ruangan_dan_inventaris_no_gap(): void
    {
        $noR1 = $this->ruanganService->alokasiNomorPeminjaman();
        $noR2 = $this->ruanganService->alokasiNomorPeminjaman();

        $this->assertStringStartsWith('PINJAM-R-', $noR1);
        $this->assertStringStartsWith('PINJAM-R-', $noR2);
        $this->assertNotEquals($noR1, $noR2);

        $noB1 = $this->inventarisService->alokasiNomorPeminjaman();
        $noB2 = $this->inventarisService->alokasiNomorPeminjaman();

        $this->assertStringStartsWith('PINJAM-B-', $noB1);
        $this->assertStringStartsWith('PINJAM-B-', $noB2);
        $this->assertNotEquals($noB1, $noB2);
    }

    public function test_ajukan_peminjaman_ruangan_berhasil_dan_tercatat_di_database(): void
    {
        $besok = now('Asia/Makassar')->addDays(1)->toDateString();

        $peminjaman = $this->ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruanganSeminar->id,
            'tanggal_pinjam' => $besok,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'durasi_menit' => 120,
            'keperluan' => 'Seminar Proposal Tugas Akhir Mahasiswa',
            'jumlah_peserta' => 20,
        ]);

        $this->assertDatabaseHas('peminjaman_ruangan', [
            'id' => $peminjaman->id,
            'user_id' => $this->mahasiswa->id,
            'ruangan_id' => $this->ruanganSeminar->id,
            'status' => StatusPeminjamanRuangan::Diajukan->value,
            'durasi_menit' => 120,
        ]);

        $this->assertEquals(StatusPeminjamanRuangan::Diajukan, $peminjaman->status);
    }

    public function test_sistem_menolak_durasi_peminjaman_ruangan_melebihi_4_jam(): void
    {
        $besok = now('Asia/Makassar')->addDays(1)->toDateString();
        $this->expectException(ValidationException::class);

        $this->ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruanganSeminar->id,
            'tanggal_pinjam' => $besok,
            'jam_mulai' => '08:00',
            'jam_selesai' => '13:00', // 5 jam (300 menit)
            'durasi_menit' => 300,
            'keperluan' => 'Acara Melebihi Batas Waktu',
        ]);
    }

    public function test_sistem_mendeteksi_dan_menolak_bentrok_jadwal_ruangan(): void
    {
        $besok = now('Asia/Makassar')->addDays(1)->toDateString();

        // Peminjaman 1: 09:00 - 11:00 (hanya bentrok setelah disetujui)
        $p1 = $this->ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruanganSeminar->id,
            'tanggal_pinjam' => $besok,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Peminjaman Sesi 1',
        ]);
        $this->ruanganService->setujui($p1, $this->adminFakultas);

        // Peminjaman 2: 10:00 - 12:00 (Irisan waktu jam 10:00 - 11:00) -> Wajib Ditolak
        $this->expectException(ValidationException::class);

        $this->ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruanganSeminar->id,
            'tanggal_pinjam' => $besok,
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'keperluan' => 'Peminjaman Sesi Bentrok',
        ]);
    }

    public function test_peminjaman_ruangan_pada_jam_berbeda_tidak_bentrok(): void
    {
        $besok = now('Asia/Makassar')->addDays(1)->toDateString();

        // Peminjaman 1: 08:00 - 10:00
        $p1 = $this->ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruanganSeminar->id,
            'tanggal_pinjam' => $besok,
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'keperluan' => 'Sesi Pagi',
        ]);

        // Peminjaman 2: 10:00 - 12:00 (Pas berdampingan tanpa irisan) -> Lolos
        $p2 = $this->ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruanganSeminar->id,
            'tanggal_pinjam' => $besok,
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'keperluan' => 'Sesi Siang',
        ]);

        $this->assertNotNull($p1);
        $this->assertNotNull($p2);
        $this->assertNotEquals($p1->id, $p2->id);
    }

    public function test_admin_fakultas_dan_kepala_lab_dapat_menyetujui_dan_menolak_ruangan(): void
    {
        $besok = now('Asia/Makassar')->addDays(1)->toDateString();
        $lusa = now('Asia/Makassar')->addDays(2)->toDateString();

        $p = $this->ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruanganSeminar->id,
            'tanggal_pinjam' => $besok,
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'keperluan' => 'Uji Otorisasi',
        ]);

        $disetujui = $this->ruanganService->setujui($p, $this->adminFakultas, 'Disetujui untuk kegiatan akademik');
        $this->assertEquals(StatusPeminjamanRuangan::Disetujui, $disetujui->status);
        $this->assertEquals($this->adminFakultas->id, $disetujui->disetujui_oleh);

        // Tolak peminjaman lain
        $p2 = $this->ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruanganSeminar->id,
            'tanggal_pinjam' => $lusa,
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'keperluan' => 'Uji Penolakan',
        ]);

        $ditolak = $this->ruanganService->tolak($p2, $this->adminFakultas, 'Ruangan digunakan untuk rapat dekanat');
        $this->assertEquals(StatusPeminjamanRuangan::PerluRevisi, $ditolak->status);
        $this->assertEquals('Ruangan digunakan untuk rapat dekanat', $ditolak->alasan_penolakan);
    }

    public function test_sirkulasi_peminjaman_inventaris_dan_manajemen_stok(): void
    {
        $besok = now('Asia/Makassar')->addDays(1)->toDateString();
        $lusa = now('Asia/Makassar')->addDays(2)->toDateString();
        $this->assertEquals(5, $this->proyektor->tersedia);

        // 1. Pengajuan peminjaman 2 unit proyektor (+ selfie wajib)
        $peminjaman = $this->ajukanInventarisDenganSelfie($this->mahasiswa, [
            'tanggal_pinjam' => $besok,
            'rencana_kembali' => $lusa,
            'keperluan' => 'Praktikum Lapangan',
        ], [
            ['inventaris_id' => $this->proyektor->id, 'jumlah' => 2],
        ]);

        $this->assertEquals(StatusPeminjamanInventaris::Diajukan, $peminjaman->status);

        // 2. Verifikasi 1: Setujui → langsung Dipinjam, stok berkurang menjadi 3
        $this->tandaiBerkasInventarisSiapDisetujui($peminjaman, $this->adminFakultas);
        $this->inventarisService->setujui($peminjaman->fresh(), $this->adminFakultas);
        $this->proyektor->refresh();
        $peminjaman->refresh();
        $this->assertEquals(3, $this->proyektor->tersedia);
        $this->assertEquals(StatusPeminjamanInventaris::Dipinjam, $peminjaman->status);

        // 3. Pengembalian: peminjam swafoto dulu → Dikembalikan, lalu petugas mengesahkan
        $detail = $peminjaman->details()->first();
        $this->unggahSwafotoPengembalian($peminjaman);
        $this->assertEquals(StatusPeminjamanInventaris::Dikembalikan, $peminjaman->fresh()->status);
        $this->inventarisService->prosesPengembalian($peminjaman, $this->adminFakultas, [
            [
                'detail_id' => $detail->id,
                'layak' => 1,
                'rusak' => 1,
                'hilang' => 0,
                'catatan' => '1 unit kabel HDMI putus',
            ],
        ]);

        $peminjaman->refresh();
        $this->proyektor->refresh();

        // Status selesai dengan catatan (karena ada 1 rusak)
        $this->assertEquals(StatusPeminjamanInventaris::SelesaiCatatan, $peminjaman->status);
        // Stok bertambah hanya untuk 1 unit yang layak (3 + 1 = 4)
        $this->assertEquals(4, $this->proyektor->tersedia);
    }

    public function test_deteksi_otomatis_keterlambatan_pengembalian_inventaris(): void
    {
        $peminjaman = PeminjamanInventaris::factory()->create([
            'status' => StatusPeminjamanInventaris::Dipinjam,
            'rencana_kembali' => now()->subDay()->toDateString(), // Kemarin (lewat tenggat)
        ]);

        $jumlahTerlambat = $this->inventarisService->periksaKeterlambatan();
        $this->assertGreaterThanOrEqual(1, $jumlahTerlambat);

        $peminjaman->refresh();
        $this->assertEquals(StatusPeminjamanInventaris::Terlambat, $peminjaman->status);
    }
}
