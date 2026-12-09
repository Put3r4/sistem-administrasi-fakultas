<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\JabatanDosen;
use App\Models\PeminjamanRuangan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\PeminjamanRuanganService;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TahapM42KalenderDanSlotRuanganTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswaAhmad;

    protected User $mahasiswaLain;

    protected User $adminFakultas;

    protected User $kalabInformatika;

    protected Ruangan $labDasar;

    protected Ruangan $ruangSeminar;

    protected PeminjamanRuanganService $ruanganService;

    protected string $tanggalUji;

    protected function setUp(): void
    {
        parent::setUp();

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
        $this->tanggalUji = now('Asia/Makassar')->addDays(3)->toDateString();

        // Mahasiswa 1 (Pemilik peminjaman)
        $this->mahasiswaAhmad = User::factory()->create([
            'nama' => 'Ahmad Dahlan',
            'email' => 'ahmad.dahlan@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswaAhmad->tetapkanPeran(PeranKode::Mahasiswa);

        // Mahasiswa 2 (Pengguna lain)
        $this->mahasiswaLain = User::factory()->create([
            'nama' => 'Budi Santoso',
            'email' => 'budi.santoso@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswaLain->tetapkanPeran(PeranKode::Mahasiswa);

        // Admin Fakultas
        $this->adminFakultas = User::factory()->create([
            'nama' => 'Kaur Tata Usaha FRS',
            'email' => 'tu.frs@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        // Kepala Lab Informatika (fixture uji jabatan dosen)
        $prodiIf = Prodi::where('kode', 'IF')->firstOrFail();
        $this->kalabInformatika = User::factory()->create([
            'nama' => 'Yuliadi, M.Kom',
            'email' => 'kalab.informatika@frs.test',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->kalabInformatika->tetapkanPeran(PeranKode::Dosen);
        JabatanDosen::create([
            'dosen_id' => $this->kalabInformatika->id,
            'prodi_id' => $prodiIf->id,
            'jenis' => JenisJabatan::KepalaLab,
            'nama_lab' => 'Laboratorium Dasar',
            'mulai' => now()->subYear()->toDateString(),
            'berakhir' => null,
        ]);

        $this->labDasar = Ruangan::where('nama', 'Laboratorium Dasar')->firstOrFail();
        $this->ruangSeminar = Ruangan::where('nama', 'Seminar Fakultas')->firstOrFail();
    }

    public function test_endpoint_ketersediaan_ruangan_hanya_menampilkan_yang_disetujui(): void
    {
        // 1. Peminjaman Diajukan (08:00 - 10:00) dan Perlu Revisi (12:00 - 13:00) TIDAK boleh tampil di kalender
        PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-TEST-0001',
            'user_id' => $this->mahasiswaAhmad->id,
            'ruangan_id' => $this->labDasar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'durasi_menit' => 120,
            'keperluan' => 'Praktikum Pemrograman Web Dasar',
            'status' => StatusPeminjamanRuangan::Diajukan,
        ]);

        PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-TEST-0006',
            'user_id' => $this->mahasiswaAhmad->id,
            'ruangan_id' => $this->labDasar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '12:00:00',
            'jam_selesai' => '13:00:00',
            'durasi_menit' => 60,
            'keperluan' => 'Peminjaman Perlu Revisi',
            'status' => StatusPeminjamanRuangan::PerluRevisi,
        ]);

        // 2. Buat peminjaman Disetujui (13:00 - 15:00)
        PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-TEST-0002',
            'user_id' => $this->mahasiswaAhmad->id,
            'ruangan_id' => $this->labDasar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '15:00:00',
            'durasi_menit' => 120,
            'keperluan' => 'Riset Algoritma Struktur Data',
            'status' => StatusPeminjamanRuangan::Disetujui,
        ]);

        // 3. Status Ditolak, Dibatalkan, dan Selesai (Tidak boleh menutup slot)
        PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-TEST-0003',
            'user_id' => $this->mahasiswaAhmad->id,
            'ruangan_id' => $this->labDasar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:00:00',
            'durasi_menit' => 60,
            'keperluan' => 'Peminjaman Ditolak',
            'status' => StatusPeminjamanRuangan::Ditolak,
        ]);

        PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-TEST-0004',
            'user_id' => $this->mahasiswaAhmad->id,
            'ruangan_id' => $this->labDasar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '11:00:00',
            'jam_selesai' => '12:00:00',
            'durasi_menit' => 60,
            'keperluan' => 'Peminjaman Dibatalkan',
            'status' => StatusPeminjamanRuangan::Dibatalkan,
        ]);

        PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-TEST-0005',
            'user_id' => $this->mahasiswaAhmad->id,
            'ruangan_id' => $this->labDasar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:00:00',
            'durasi_menit' => 60,
            'keperluan' => 'Peminjaman Selesai',
            'status' => StatusPeminjamanRuangan::Selesai,
        ]);

        $response = $this->actingAs($this->mahasiswaLain)
            ->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->labDasar->id}&tanggal={$this->tanggalUji}");

        $response->assertOk()
            ->assertJson([
                'sukses' => true,
                'mode' => 'tanggal',
            ]);

        $blokTerisi = $response->json('data.blok_terisi');
        // Hanya 1 item (Disetujui) yang terambil
        $this->assertCount(1, $blokTerisi);

        $jamMulaiList = collect($blokTerisi)->pluck('jam_mulai')->all();
        $this->assertContains('13:00', $jamMulaiList);
        $this->assertNotContains('08:00', $jamMulaiList);
        $this->assertNotContains('12:00', $jamMulaiList);
        $this->assertNotContains('10:00', $jamMulaiList);
        $this->assertNotContains('11:00', $jamMulaiList);
        $this->assertNotContains('15:00', $jamMulaiList);
    }

    public function test_slot_waktu_tepat_bersambung_tidak_bentrok(): void
    {
        // Peminjaman Sesi Pagi: 08:00 - 10:00
        $p1 = $this->ruanganService->ajukan($this->mahasiswaAhmad, [
            'ruangan_id' => $this->labDasar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'keperluan' => 'Sesi Pagi Laboratorium',
        ]);

        // Peminjaman Sesi Siang: 10:00 - 12:00 (tepat bersambung di jam 10:00) -> TIDAK BENTROK
        $bentrok = $this->ruanganService->cekBentrok(
            $this->labDasar->id,
            $this->tanggalUji,
            '10:00:00',
            '12:00:00'
        );
        $this->assertFalse($bentrok);

        $p2 = $this->ruanganService->ajukan($this->mahasiswaLain, [
            'ruangan_id' => $this->labDasar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'keperluan' => 'Sesi Lanjutan Bersambung',
        ]);

        $this->assertNotNull($p1);
        $this->assertNotNull($p2);
        $this->assertNotEquals($p1->id, $p2->id);
    }

    public function test_parameter_ketersediaan_tidak_valid_ditolak(): void
    {
        // 1. Tanpa ruangan_id -> 422
        $this->getJson('/peminjaman-ruangan/ketersediaan')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['ruangan_id']);

        // 2. Format tanggal salah -> 422
        $this->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->labDasar->id}&tanggal=20-11-2026")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['tanggal']);

        // 3. Format bulan salah -> 422
        $this->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->labDasar->id}&bulan=2026-11-01")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['bulan']);

        // 4. Ruangan tidak ditemukan -> 404
        $this->getJson('/peminjaman-ruangan/ketersediaan?ruangan_id=999999')
            ->assertStatus(404);

        // 5. Ruangan dinonaktifkan -> 404
        $ruanganNonaktif = Ruangan::create([
            'nama' => 'Lab Rusak Pemeliharaan',
            'jenis' => 'laboratorium',
            'aktif' => false,
        ]);

        $this->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$ruanganNonaktif->id}")
            ->assertStatus(404);
    }

    public function test_pemohon_lain_hanya_menerima_inisial_dan_keperluan_ringkas_sedangkan_admin_menerima_nama_lengkap(): void
    {
        $keperluanPanjang = 'Seminar Nasional Perkembangan Riset Kecerdasan Buatan Terapan dan Sains Komputasi FRS UTS 2026';

        PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-PRIV-0001',
            'user_id' => $this->mahasiswaAhmad->id,
            'ruangan_id' => $this->labDasar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'durasi_menit' => 120,
            'keperluan' => $keperluanPanjang,
            'status' => StatusPeminjamanRuangan::Disetujui,
        ]);

        // Pemohon lain mengakses endpoint ketersediaan
        $resPemohonLain = $this->actingAs($this->mahasiswaLain)
            ->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->labDasar->id}&tanggal={$this->tanggalUji}");

        $resPemohonLain->assertOk();
        $agendaLain = $resPemohonLain->json('data.blok_terisi.0');

        // Harus berupa inisial "A. D." dan keperluan maksimal 40 karakter
        $this->assertEquals('A. D.', $agendaLain['peminjam']);
        $this->assertStringNotContainsString('Ahmad Dahlan', $agendaLain['peminjam']);
        $this->assertLessThanOrEqual(43, strlen($agendaLain['keperluan'])); // 40 char + '...'
        $this->assertEquals(Str::limit($keperluanPanjang, 40), $agendaLain['keperluan']);

        // Admin Fakultas mengakses endpoint yang sama -> Mendapatkan nama lengkap dan keperluan utuh
        $resAdmin = $this->actingAs($this->adminFakultas)
            ->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->labDasar->id}&tanggal={$this->tanggalUji}");

        $resAdmin->assertOk();
        $agendaAdmin = $resAdmin->json('data.blok_terisi.0');
        $this->assertEquals('Ahmad Dahlan', $agendaAdmin['peminjam']);
        $this->assertEquals($keperluanPanjang, $agendaAdmin['keperluan']);

        // Kepala Lab Informatika dalam cakupan labnya -> Mendapatkan nama lengkap
        $resKalab = $this->actingAs($this->kalabInformatika)
            ->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->labDasar->id}&tanggal={$this->tanggalUji}");

        $resKalab->assertOk();
        $agendaKalab = $resKalab->json('data.blok_terisi.0');
        $this->assertEquals('Ahmad Dahlan', $agendaKalab['peminjam']);
    }

    public function test_halaman_dan_endpoint_publik_tidak_membocorkan_data_pribadi(): void
    {
        PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-PUB-0001',
            'user_id' => $this->mahasiswaAhmad->id,
            'ruangan_id' => $this->labDasar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'durasi_menit' => 120,
            'keperluan' => 'Ujian Sidang Tertutup Skripsi Rahasia',
            'status' => StatusPeminjamanRuangan::Disetujui,
        ]);

        // 1. Endpoint ketersediaan mode publik (tanpa login / tamu)
        $resPublik = $this->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->labDasar->id}&tanggal={$this->tanggalUji}");

        $resPublik->assertOk();
        $blokPublik = $resPublik->json('data.blok_terisi.0');

        // Status hanya 'Terisi', tidak memiliki field peminjam atau keperluan sama sekali
        $this->assertEquals('Terisi', $blokPublik['status']);
        $this->assertArrayNotHasKey('peminjam', $blokPublik);
        $this->assertArrayNotHasKey('keperluan', $blokPublik);

        // 2. Halaman HTML Publik /peminjaman-ruangan
        $resHtml = $this->get('/peminjaman-ruangan');
        $resHtml->assertOk()
            ->assertSee('Peminjaman Ruangan')
            ->assertDontSee('Ahmad Dahlan')
            ->assertDontSee('Ujian Sidang Tertutup Skripsi Rahasia');
    }

    public function test_pengajuan_ruangan_menolak_tanggal_masa_lampau_dan_jam_di_luar_operasional(): void
    {
        // 1. Tanggal lampau (kemarin)
        $kemarin = now('Asia/Makassar')->subDay()->toDateString();

        $this->expectException(ValidationException::class);
        try {
            $this->ruanganService->ajukan($this->mahasiswaAhmad, [
                'ruangan_id' => $this->labDasar->id,
                'tanggal_pinjam' => $kemarin,
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
                'keperluan' => 'Peminjaman Tanggal Lampau',
            ]);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('tanggal_pinjam', $e->errors());
            throw $e;
        }

        // 2. Jam di luar operasional (07:00 sebelum jam buka 08:00)
        $this->expectException(ValidationException::class);
        try {
            $this->ruanganService->ajukan($this->mahasiswaAhmad, [
                'ruangan_id' => $this->labDasar->id,
                'tanggal_pinjam' => $this->tanggalUji,
                'jam_mulai' => '07:00',
                'jam_selesai' => '09:00',
                'keperluan' => 'Peminjaman Terlalu Pagi',
            ]);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('jam_mulai', $e->errors());
            throw $e;
        }

        // 3. Jam selesai lewat jam tutup (17:30 setelah jam tutup 17:00)
        $this->expectException(ValidationException::class);
        try {
            $this->ruanganService->ajukan($this->mahasiswaAhmad, [
                'ruangan_id' => $this->labDasar->id,
                'tanggal_pinjam' => $this->tanggalUji,
                'jam_mulai' => '16:00',
                'jam_selesai' => '17:30',
                'keperluan' => 'Peminjaman Melewati Jam Tutup',
            ]);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('jam_mulai', $e->errors());
            throw $e;
        }
    }

    public function test_tabel_riwayat_peminjaman_dan_pemetaan_cakupan_kepala_lab(): void
    {
        // 1. Verifikasi pemetaan cakupan lab (Laboratorium Dasar dinaungi oleh prodi Informatika & Elektro)
        $prodis = $this->labDasar->prodis()->pluck('kode')->all();
        $this->assertContains('IF', $prodis);
        $this->assertContains('TE', $prodis);

        // 2. Ruang Seminar Fakultas bukan lab, tidak dinaungi prodi lab
        $prodisSeminar = $this->ruangSeminar->prodis()->pluck('kode')->all();
        $this->assertEmpty($prodisSeminar);

        // 3. Otorisasi Kepala Lab: Kalab Informatika berwenang di Lab Dasar, tetapi bukan di Ruang Seminar
        $this->assertTrue($this->ruanganService->userBerwenangLihatDetail($this->labDasar, $this->kalabInformatika));
        $this->assertFalse($this->ruanganService->userBerwenangLihatDetail($this->ruangSeminar, $this->kalabInformatika));

        // 4. Pengajuan mencatat riwayat_peminjaman dan audit_log
        $p = $this->ruanganService->ajukan($this->mahasiswaAhmad, [
            'ruangan_id' => $this->labDasar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'keperluan' => 'Uji Pencatatan Riwayat & Audit',
        ]);

        $this->assertDatabaseHas('riwayat_peminjaman', [
            'jenis' => 'ruangan',
            'peminjaman_id' => $p->id,
            'dari' => null,
            'ke' => StatusPeminjamanRuangan::Diajukan->value,
            'pelaku_id' => $this->mahasiswaAhmad->id,
        ]);

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'ajukan_peminjaman_ruangan',
            'objek_tipe' => 'peminjaman_ruangan',
            'objek_id' => (string) $p->id,
        ]);

        // 5. Persetujuan mencatat riwayat_peminjaman transisi status
        $this->ruanganService->setujui($p, $this->adminFakultas, 'Disetujui penuh.');

        $this->assertDatabaseHas('riwayat_peminjaman', [
            'jenis' => 'ruangan',
            'peminjaman_id' => $p->id,
            'dari' => StatusPeminjamanRuangan::Diajukan->value,
            'ke' => StatusPeminjamanRuangan::Disetujui->value,
            'pelaku_id' => $this->adminFakultas->id,
            'catatan' => 'Disetujui penuh.',
        ]);
    }
}
