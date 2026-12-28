<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusDokumen;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\PeriodeAkademik;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\PeminjamanRuanganService;
use App\Services\PenerbitanService;
use Carbon\Carbon;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KalenderReservasiRuanganRealTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $mahasiswaLain;

    protected User $adminFakultas;

    protected Ruangan $ruangSeminar;

    protected Ruangan $gedungIl;

    protected Ruangan $kelasA;

    protected PeminjamanRuanganService $ruanganService;

    protected string $tanggalUji;

    protected string $bulanUji;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Notification::fake();

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(RuanganSeeder::class);

        PeriodeAkademik::factory()->aktif()->create([
            'nama' => 'Ganjil 2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'ganjil',
        ]);

        $this->ruanganService = app(PeminjamanRuanganService::class);

        $targetTanggal = Carbon::now('Asia/Makassar')->addDays(4);
        $this->tanggalUji = $targetTanggal->toDateString();
        $this->bulanUji = $targetTanggal->format('Y-m');

        $this->mahasiswa = User::factory()->create([
            'nama' => 'Mahasiswa Pemohon',
            'email' => 'pemohon.kalender@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        $this->mahasiswaLain = User::factory()->create([
            'nama' => 'Mahasiswa Pengamat',
            'email' => 'pengamat.kalender@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswaLain->tetapkanPeran(PeranKode::Mahasiswa);

        $this->adminFakultas = User::factory()->create([
            'nama' => 'Admin Sarpras Uji',
            'email' => 'admin.kalender@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->ruangSeminar = Ruangan::where('nama', 'Seminar Fakultas')->firstOrFail();
        $this->gedungIl = Ruangan::where('nama', 'Integrated Lab')->firstOrFail();
        $this->kelasA = Ruangan::where('nama', 'Integrated Lab — Kelas A')->firstOrFail();
    }

    public function test_siklus_hidup_reservasi_pada_kalender_dan_metrik_hanya_tampil_saat_disetujui_berdokumen_sah(): void
    {
        // 1. Ajukan (Diajukan) -> tidak tampil di endpoint harian & bulanan, tidak masuk totalReservasiAktif
        $peminjaman = $this->ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Kuliah Tamu Real Kalender',
        ]);

        $this->assertSame(StatusPeminjamanRuangan::Diajukan, $peminjaman->status);

        $this->actingAs($this->mahasiswaLain)
            ->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->ruangSeminar->id}&tanggal={$this->tanggalUji}")
            ->assertOk()
            ->assertHeader('Cache-Control')
            ->assertJsonCount(0, 'data.blok_terisi');

        $this->actingAs($this->mahasiswaLain)
            ->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->ruangSeminar->id}&bulan={$this->bulanUji}")
            ->assertOk()
            ->assertJsonPath("data.hari.{$this->tanggalUji}.status", 'kosong')
            ->assertJsonPath("data.hari.{$this->tanggalUji}.total_agenda", 0);

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('dasbor.admin-fakultas.sarpras'))
            ->assertOk()
            ->assertViewHas('totalReservasiAktif', 0);

        // 2. Kembalikan untuk revisi (PerluRevisi) & kirim ulang (Diajukan) -> tetap tidak tampil
        $peminjaman = $this->ruanganService->mintaRevisi($peminjaman, $this->adminFakultas, 'Perlu melampirkan jadwal acara lengkap.');
        $this->assertSame(StatusPeminjamanRuangan::PerluRevisi, $peminjaman->status);

        $this->actingAs($this->mahasiswaLain)
            ->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->ruangSeminar->id}&tanggal={$this->tanggalUji}")
            ->assertOk()
            ->assertJsonCount(0, 'data.blok_terisi');

        $peminjaman = $this->ruanganService->kirimUlangSetelahRevisi($peminjaman, $this->mahasiswa);
        $this->assertSame(StatusPeminjamanRuangan::Diajukan, $peminjaman->status);

        $this->actingAs($this->mahasiswaLain)
            ->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->ruangSeminar->id}&bulan={$this->bulanUji}")
            ->assertOk()
            ->assertJsonPath("data.hari.{$this->tanggalUji}.status", 'kosong');

        // 3. Setujui (Disetujui + Dokumen Sah) -> langsung tampil di kalender harian & bulanan + masuk totalReservasiAktif
        $peminjaman = $this->ruanganService->setujui($peminjaman, $this->adminFakultas, 'Disetujui sesuai jadwal.');
        $this->assertSame(StatusPeminjamanRuangan::Disetujui, $peminjaman->status);
        $this->assertNotNull($peminjaman->dokumen_id);
        $this->assertSame(StatusDokumen::Sah, Dokumen::findOrFail($peminjaman->dokumen_id)->status);

        $this->actingAs($this->mahasiswaLain)
            ->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->ruangSeminar->id}&tanggal={$this->tanggalUji}")
            ->assertOk()
            ->assertJsonCount(1, 'data.blok_terisi')
            ->assertJsonPath('data.blok_terisi.0.jam_mulai', '09:00')
            ->assertJsonPath('data.blok_terisi.0.jam_selesai', '11:00');

        $this->actingAs($this->mahasiswaLain)
            ->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->ruangSeminar->id}&bulan={$this->bulanUji}")
            ->assertOk()
            ->assertJsonPath("data.hari.{$this->tanggalUji}.status", 'sebagian')
            ->assertJsonPath("data.hari.{$this->tanggalUji}.total_agenda", 1);

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('dasbor.admin-fakultas.sarpras'))
            ->assertOk()
            ->assertViewHas('totalReservasiAktif', 1);

        // 4. Batalkan oleh petugas -> otomatis hilang dari kalender & slot bisa dipesan kembali
        $dokumenId = $peminjaman->dokumen_id;
        $this->ruanganService->batalkanOlehPetugas($peminjaman, $this->adminFakultas, 'Kegiatan dibatalkan oleh pemohon.');

        $this->assertSame(StatusDokumen::Dibatalkan, Dokumen::findOrFail($dokumenId)->status);

        $this->actingAs($this->mahasiswaLain)
            ->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->ruangSeminar->id}&tanggal={$this->tanggalUji}")
            ->assertOk()
            ->assertJsonCount(0, 'data.blok_terisi');

        $this->actingAs($this->mahasiswaLain)
            ->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->ruangSeminar->id}&bulan={$this->bulanUji}")
            ->assertOk()
            ->assertJsonPath("data.hari.{$this->tanggalUji}.status", 'kosong')
            ->assertJsonPath("data.hari.{$this->tanggalUji}.total_agenda", 0);

        $this->assertFalse($this->ruanganService->cekBentrok(
            $this->ruangSeminar->id,
            $this->tanggalUji,
            '09:00:00',
            '11:00:00'
        ));

        $pengganti = $this->ruanganService->ajukan($this->mahasiswaLain, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Slot Tersedia Kembali Setelah Pembatalan',
        ]);
        $this->assertSame(StatusPeminjamanRuangan::Diajukan, $pengganti->status);
    }

    public function test_pencabutan_dokumen_disposisi_saat_disetujui_dan_digunakan_otomatis_menghapus_dari_kalender(): void
    {
        $peminjamanA = $this->ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'keperluan' => 'Sesi Pagi Dicabut Saat Disetujui',
        ]);
        $peminjamanA = $this->ruanganService->setujui($peminjamanA, $this->adminFakultas);
        $dokumenA = Dokumen::findOrFail($peminjamanA->dokumen_id);

        app(PenerbitanService::class)->batalkanDokumen($dokumenA, 'Pencabutan disposisi sesi pagi.', $this->adminFakultas);

        $this->actingAs($this->mahasiswaLain)
            ->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->ruangSeminar->id}&tanggal={$this->tanggalUji}")
            ->assertOk()
            ->assertJsonCount(0, 'data.blok_terisi');

        $this->assertFalse($this->ruanganService->cekBentrok(
            $this->ruangSeminar->id,
            $this->tanggalUji,
            '08:00:00',
            '10:00:00'
        ));

        // Kasus status MenungguVerifikasiSelesai tetapi dokumen disposisinya dibatalkan
        $peminjamanB = $this->ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'keperluan' => 'Sesi Siang Dicabut Saat Verifikasi',
        ]);
        $peminjamanB = $this->ruanganService->setujui($peminjamanB, $this->adminFakultas);

        $selfie = Berkas::factory()->create([
            'pengajuan_id' => null,
            'persyaratan_id' => null,
            'diunggah_oleh' => $this->mahasiswa->id,
            'jenis' => JenisBerkas::SelfiePeminjaman->value,
            'mime' => 'image/jpeg',
        ]);
        $this->travelTo($peminjamanB->waktuMulai('Asia/Makassar')->addMinutes(15));
        $peminjamanB = $this->ruanganService->selesaiGunakanRuangan($peminjamanB, $this->mahasiswa, $selfie);
        $this->travelBack();
        $this->assertSame(StatusPeminjamanRuangan::MenungguVerifikasiSelesai, $peminjamanB->status);

        $dokumenB = Dokumen::findOrFail($peminjamanB->dokumen_id);
        app(PenerbitanService::class)->batalkanDokumen($dokumenB, 'Disposisi dicabut saat berjalan.', $this->adminFakultas);

        $this->actingAs($this->mahasiswaLain)
            ->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->ruangSeminar->id}&tanggal={$this->tanggalUji}")
            ->assertOk()
            ->assertJsonCount(0, 'data.blok_terisi');

        $this->assertFalse($this->ruanganService->cekBentrok(
            $this->ruangSeminar->id,
            $this->tanggalUji,
            '13:00:00',
            '15:00:00'
        ));
    }

    public function test_endpoint_ketersediaan_mengirim_header_anti_cache_dan_sarpras_merender_kalender_mode_internal(): void
    {
        $response = $this->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->ruangSeminar->id}&tanggal={$this->tanggalUji}");
        $response->assertOk();

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);

        $halamanSarpras = $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('dasbor.admin-fakultas.sarpras'))
            ->assertOk();

        $html = $halamanSarpras->getContent();
        $this->assertStringContainsString("mode: 'internal'", $html);
        $this->assertStringContainsString("peran: 'admin_fakultas'", $html);
        $this->assertStringNotContainsString("mode: 'publik'", $html);
    }

    public function test_kapasitas_bulanan_gedung_membedakan_sebagian_dan_penuh_berdasarkan_jumlah_sub_ruang(): void
    {
        // 1 dari 2 ruang anak dipakai satu sesi (maks. 4 jam) -> status hari harus 'sebagian'
        $peminjamanSebagian = $this->ruanganService->ajukan($this->mahasiswa, [
            'mode_lingkup' => 'sebagian',
            'gedung_id' => $this->gedungIl->id,
            'ruangan_ids' => [$this->kelasA->id],
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
            'keperluan' => 'Satu Sub-Ruang Satu Sesi',
        ]);
        $this->ruanganService->setujui($peminjamanSebagian, $this->adminFakultas);

        $this->actingAs($this->mahasiswaLain)
            ->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->gedungIl->id}&bulan={$this->bulanUji}")
            ->assertOk()
            ->assertJsonPath("data.hari.{$this->tanggalUji}.status", 'sebagian');

        // Tanggal berbeda: seluruh ruang anak (mode 'penuh') terisi penuh jam operasional lewat beberapa sesi ≤4 jam
        $tanggalPenuh = Carbon::parse($this->tanggalUji, 'Asia/Makassar')->addDay();
        $tanggalPenuhStr = $tanggalPenuh->toDateString();
        $bulanPenuhStr = $tanggalPenuh->format('Y-m');

        foreach ([
            ['05:00', '09:00', 'Seluruh Gedung Sesi Pagi Awal'],
            ['09:00', '13:00', 'Seluruh Gedung Sesi Pagi Siang'],
            ['13:00', '17:00', 'Seluruh Gedung Sesi Siang Sore'],
            ['17:00', '18:00', 'Seluruh Gedung Sesi Sore'],
        ] as [$mulai, $selesai, $keperluan]) {
            $peminjamanPenuh = $this->ruanganService->ajukan($this->mahasiswa, [
                'mode_lingkup' => 'penuh',
                'gedung_id' => $this->gedungIl->id,
                'tanggal_pinjam' => $tanggalPenuhStr,
                'jam_mulai' => $mulai,
                'jam_selesai' => $selesai,
                'keperluan' => $keperluan,
            ]);
            $this->ruanganService->setujui($peminjamanPenuh, $this->adminFakultas);
        }

        $this->actingAs($this->mahasiswaLain)
            ->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->gedungIl->id}&bulan={$bulanPenuhStr}")
            ->assertOk()
            ->assertJsonPath("data.hari.{$tanggalPenuhStr}.status", 'penuh');
    }
}
