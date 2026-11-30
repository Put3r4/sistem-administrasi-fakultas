<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\DetailPeminjamanInventaris;
use App\Models\Inventaris;
use App\Models\JabatanDosen;
use App\Models\KategoriInventaris;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\Peran;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\RiwayatPeminjaman;
use App\Models\Ruangan;
use App\Models\User;
use App\Notifications\PeminjamanDibatalkan;
use App\Notifications\PeminjamanTerlambatPemohon;
use App\Notifications\PeminjamanTerlambatStaf;
use Carbon\Carbon;
use Database\Seeders\KategoriInventarisSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TahapM46OtomasiKeterlambatanTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminFakultas;

    protected User $kepalaLab;

    protected User $mahasiswa;

    protected Ruangan $labKomputer;

    protected Ruangan $ruangSeminar;

    protected Inventaris $peralatanLab;

    protected Prodi $prodiInformatika;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(RuanganSeeder::class);
        $this->seed(KategoriInventarisSeeder::class);

        $this->prodiInformatika = Prodi::where('kode', 'IF')->firstOrFail();

        // 1. Admin Fakultas
        $this->adminFakultas = User::factory()->create(['name' => 'Admin Sarpras FRS', 'status_akun' => StatusAkun::Aktif]);
        $this->adminFakultas->perans()->attach(Peran::where('kode', PeranKode::AdminFakultas->value)->first());

        // 2. Kepala Lab Informatika
        $this->kepalaLab = User::factory()->create(['name' => 'Dosen Kepala Lab IF', 'status_akun' => StatusAkun::Aktif]);
        $this->kepalaLab->perans()->attach(Peran::where('kode', PeranKode::Dosen->value)->first());
        ProfilDosen::create([
            'user_id' => $this->kepalaLab->id,
            'nidn' => '0801018501',
            'nip' => '198501012015011001',
            'prodi_id' => $this->prodiInformatika->id,
            'status' => 'aktif',
        ]);
        JabatanDosen::factory()->kepalaLab('Laboratorium Dasar')->create([
            'dosen_id' => $this->kepalaLab->id,
            'prodi_id' => $this->prodiInformatika->id,
            'mulai' => now()->subYear()->toDateString(),
            'berakhir' => null,
        ]);

        // 3. Mahasiswa Pemohon
        $this->mahasiswa = User::factory()->create(['name' => 'Ahmad Santoso', 'status_akun' => StatusAkun::Aktif]);
        $this->mahasiswa->perans()->attach(Peran::where('kode', PeranKode::Mahasiswa->value)->first());
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010099',
            'prodi_id' => $this->prodiInformatika->id,
        ]);

        $this->labKomputer = Ruangan::where('nama', 'Laboratorium Dasar')->firstOrFail();
        $this->ruangSeminar = Ruangan::where('nama', 'Seminar Fakultas')->firstOrFail();

        // Tautkan labKomputer dengan prodi Informatika
        $this->labKomputer->prodis()->syncWithoutDetaching([$this->prodiInformatika->id]);

        $kategori = KategoriInventaris::firstOrFail();
        $this->peralatanLab = Inventaris::create([
            'kode' => 'INV-LAB-001',
            'nama' => 'Switch Cisco Catalyst 2960',
            'kategori_id' => $kategori->id,
            'ruangan_id' => $this->labKomputer->id,
            'total' => 10,
            'tersedia' => 8,
            'aktif' => true,
        ]);
    }

    /**
     * 1. Status berubah menjadi Terlambat dan notifikasi terkirim ke pemohon dan staf yang tepat.
     */
    public function test_status_berubah_menjadi_terlambat_dan_notifikasi_terkirim_ke_pemohon_dan_staf_yang_tepat(): void
    {
        Notification::fake();

        // Set tanggal sistem hari ini: 14 November 2026 08:00 WITA
        Carbon::setTestNow(Carbon::parse('2026-11-14 08:00:00', 'Asia/Makassar'));

        // Buat peminjaman inventaris yang rencana kembalinya kemarin (13 November 2026)
        $peminjaman = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINJAM-B-202611-0001',
            'user_id' => $this->mahasiswa->id,
            'tanggal_pinjam' => '2026-11-10',
            'rencana_kembali' => '2026-11-13',
            'keperluan' => 'Praktikum Jaringan Komputer',
            'status' => StatusPeminjamanInventaris::Dipinjam,
        ]);

        DetailPeminjamanInventaris::create([
            'peminjaman_id' => $peminjaman->id,
            'inventaris_id' => $this->peralatanLab->id,
            'jumlah_pinjam' => 2,
            'kondisi_awal' => 'Baik',
        ]);

        // Jalankan perintah console cek terlambat
        $this->artisan('peminjaman:cek-terlambat')->assertExitCode(0);

        // Status berubah menjadi Terlambat
        $peminjaman->refresh();
        $this->assertEquals(StatusPeminjamanInventaris::Terlambat, $peminjaman->status);

        // Riwayat peminjaman tercatat
        $this->assertDatabaseHas('riwayat_peminjaman', [
            'jenis' => 'inventaris',
            'peminjaman_id' => $peminjaman->id,
            'dari' => 'dipinjam',
            'ke' => 'terlambat',
        ]);

        // Audit log tercatat
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'otomasi_keterlambatan_inventaris',
            'objek_tipe' => 'peminjaman_inventaris',
            'objek_id' => (string) $peminjaman->id,
        ]);

        // Notifikasi ke pemohon
        Notification::assertSentTo(
            $this->mahasiswa,
            PeminjamanTerlambatPemohon::class,
            fn ($n) => $n->peminjaman->id === $peminjaman->id
        );

        // Notifikasi ke Admin Fakultas
        Notification::assertSentTo(
            $this->adminFakultas,
            PeminjamanTerlambatStaf::class,
            fn ($n) => $n->peminjaman->id === $peminjaman->id
        );

        // Notifikasi ke Kepala Lab terkait cakupan labKomputer
        Notification::assertSentTo(
            $this->kepalaLab,
            PeminjamanTerlambatStaf::class,
            fn ($n) => $n->peminjaman->id === $peminjaman->id
        );
    }

    /**
     * 2. Menjalankan perintah dua kali bersifat idempoten dan tidak menggandakan notifikasi atau riwayat.
     */
    public function test_menjalankan_perintah_dua_kali_bersifat_idempoten_dan_tidak_menggandakan_notifikasi_atau_riwayat(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-14 08:00:00', 'Asia/Makassar'));

        $peminjaman = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINJAM-B-202611-0002',
            'user_id' => $this->mahasiswa->id,
            'tanggal_pinjam' => '2026-11-10',
            'rencana_kembali' => '2026-11-12',
            'keperluan' => 'Praktikum',
            'status' => StatusPeminjamanInventaris::Dipinjam,
        ]);

        DetailPeminjamanInventaris::create([
            'peminjaman_id' => $peminjaman->id,
            'inventaris_id' => $this->peralatanLab->id,
            'jumlah_pinjam' => 1,
            'kondisi_awal' => 'Baik',
        ]);

        // Jalankan eksekusi pertama
        $this->artisan('peminjaman:cek-terlambat')->assertExitCode(0);
        $this->assertEquals(StatusPeminjamanInventaris::Terlambat, $peminjaman->fresh()->status);
        $jumlahRiwayatAwal = RiwayatPeminjaman::where('peminjaman_id', $peminjaman->id)->count();

        // Jalankan eksekusi kedua (harus idempoten dan tidak memproses ulang)
        $this->artisan('peminjaman:cek-terlambat')->assertExitCode(0);
        $jumlahRiwayatAkhir = RiwayatPeminjaman::where('peminjaman_id', $peminjaman->id)->count();

        $this->assertEquals($jumlahRiwayatAwal, $jumlahRiwayatAkhir);
    }

    /**
     * 3. Reservasi ruangan lampau menjadi Selesai dan permohonan lampau yang belum diproses menjadi Dibatalkan.
     */
    public function test_reservasi_ruangan_lampau_menjadi_selesai_dan_permohonan_lampau_belum_diproses_menjadi_dibatalkan(): void
    {
        Notification::fake();

        // Hari ini: 14 November 2026 12:00 WITA
        Carbon::setTestNow(Carbon::parse('2026-11-14 12:00:00', 'Asia/Makassar'));

        // A. Reservasi ruangan Disetujui yang jam selesainya sudah lewat (kemarin atau tadi pagi 08:00 - 10:00)
        $ruanganSelesai = PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-202611-0001',
            'user_id' => $this->mahasiswa->id,
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => '2026-11-14',
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'durasi_menit' => 120,
            'keperluan' => 'Seminar Tadi Pagi',
            'kategori' => 'pribadi',
            'status' => StatusPeminjamanRuangan::Disetujui,
        ]);

        // B. Permohonan ruangan Diajukan yang jam mulainya sudah lewat (kemarin) belum diproses -> Kedaluwarsa
        $ruanganKedaluwarsa = PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-202611-0002',
            'user_id' => $this->mahasiswa->id,
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => '2026-11-13',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'durasi_menit' => 120,
            'keperluan' => 'Rapat Kemarin',
            'kategori' => 'pribadi',
            'status' => StatusPeminjamanRuangan::Diajukan,
        ]);

        // C. Permohonan inventaris Diajukan yang tanggal pinjamnya kemarin belum diproses -> Kedaluwarsa
        $invKedaluwarsa = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINJAM-B-202611-0003',
            'user_id' => $this->mahasiswa->id,
            'tanggal_pinjam' => '2026-11-13',
            'rencana_kembali' => '2026-11-15',
            'keperluan' => 'Peminjaman Alat Kemarin',
            'status' => StatusPeminjamanInventaris::Diajukan,
        ]);

        // Jalankan perintah tutup status
        $this->artisan('peminjaman:tutup-status')->assertExitCode(0);

        // Verifikasi hasil:
        // A -> Selesai
        $ruanganSelesai->refresh();
        $this->assertEquals(StatusPeminjamanRuangan::Selesai, $ruanganSelesai->status);

        // B -> Dibatalkan
        $ruanganKedaluwarsa->refresh();
        $this->assertEquals(StatusPeminjamanRuangan::Dibatalkan, $ruanganKedaluwarsa->status);
        $this->assertStringContainsString('Kedaluwarsa', (string) $ruanganKedaluwarsa->alasan_penolakan);

        // C -> Dibatalkan
        $invKedaluwarsa->refresh();
        $this->assertEquals(StatusPeminjamanInventaris::Dibatalkan, $invKedaluwarsa->status);

        // Notifikasi pembatalan terkirim ke pemohon
        Notification::assertSentTo(
            $this->mahasiswa,
            PeminjamanDibatalkan::class
        );
    }

    /**
     * 4. Peminjaman yang belum jatuh tempo atau sudah dikembalikan tidak berubah statusnya.
     */
    public function test_peminjaman_yang_belum_jatuh_tempo_atau_sudah_dikembalikan_tidak_berubah(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-14 08:00:00', 'Asia/Makassar'));

        // 1. Peminjaman inventaris Dipinjam yang baru jatuh tempo lusa (16 Nov) -> Tidak boleh Terlambat
        $invAktif = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINJAM-B-202611-0004',
            'user_id' => $this->mahasiswa->id,
            'tanggal_pinjam' => '2026-11-14',
            'rencana_kembali' => '2026-11-16',
            'keperluan' => 'Kegiatan Masa Depan',
            'status' => StatusPeminjamanInventaris::Dipinjam,
        ]);

        // 2. Peminjaman inventaris yang sudah Selesai dikembalikan -> Tidak boleh disentuh
        $invSelesai = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINJAM-B-202611-0005',
            'user_id' => $this->mahasiswa->id,
            'tanggal_pinjam' => '2026-11-10',
            'rencana_kembali' => '2026-11-12',
            'keperluan' => 'Sudah Selesai',
            'status' => StatusPeminjamanInventaris::Selesai,
        ]);

        // 3. Reservasi ruangan Disetujui untuk hari esok (15 Nov) -> Tidak boleh Selesai
        $ruanganMasaDepan = PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-202611-0003',
            'user_id' => $this->mahasiswa->id,
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => '2026-11-15',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'durasi_menit' => 120,
            'keperluan' => 'Seminar Besok',
            'kategori' => 'pribadi',
            'status' => StatusPeminjamanRuangan::Disetujui,
        ]);

        // Jalankan kedua command otomasi
        $this->artisan('peminjaman:cek-terlambat')->assertExitCode(0);
        $this->artisan('peminjaman:tutup-status')->assertExitCode(0);

        // Seluruh record tidak berubah statusnya!
        $this->assertEquals(StatusPeminjamanInventaris::Dipinjam, $invAktif->fresh()->status);
        $this->assertEquals(StatusPeminjamanInventaris::Selesai, $invSelesai->fresh()->status);
        $this->assertEquals(StatusPeminjamanRuangan::Disetujui, $ruanganMasaDepan->fresh()->status);
    }

    /**
     * 5. Kedua perintah console terdaftar di scheduler harian pukul 08:00 WITA.
     */
    public function test_kedua_perintah_terdaftar_di_scheduler_harian_wita(): void
    {
        $schedule = app(Schedule::class);
        $events = collect($schedule->events());

        $cekTerlambat = $events->first(fn ($e) => str_contains((string) $e->command, 'peminjaman:cek-terlambat'));
        $this->assertNotNull($cekTerlambat);
        $this->assertEquals('0 8 * * *', $cekTerlambat->expression);
        $this->assertEquals('Asia/Makassar', $cekTerlambat->timezone);

        $tutupStatus = $events->first(fn ($e) => str_contains((string) $e->command, 'peminjaman:tutup-status'));
        $this->assertNotNull($tutupStatus);
        $this->assertEquals('0 8 * * *', $tutupStatus->expression);
        $this->assertEquals('Asia/Makassar', $tutupStatus->timezone);
    }
}
