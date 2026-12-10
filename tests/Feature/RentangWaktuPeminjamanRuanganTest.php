<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\PeminjamanRuangan;
use App\Models\PeriodeAkademik;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\PeminjamanRuanganService;
use Carbon\Carbon;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RentangWaktuPeminjamanRuanganTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswaA;

    protected User $mahasiswaB;

    protected User $adminFakultas;

    protected Ruangan $ruangSeminar;

    protected string $tanggalMulai;

    protected string $tanggalSelesai;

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

        $this->tanggalMulai = now('Asia/Makassar')->addDays(3)->toDateString();
        $this->tanggalSelesai = now('Asia/Makassar')->addDays(4)->toDateString();

        $this->mahasiswaA = User::factory()->create([
            'nama' => 'Pemohon Rentang A',
            'email' => 'rentang.a@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswaA->tetapkanPeran(PeranKode::Mahasiswa);

        $this->mahasiswaB = User::factory()->create([
            'nama' => 'Pemohon Rentang B',
            'email' => 'rentang.b@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswaB->tetapkanPeran(PeranKode::Mahasiswa);

        $this->adminFakultas = User::factory()->create([
            'nama' => 'Admin Rentang Uji',
            'email' => 'admin.rentang@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->ruangSeminar = Ruangan::where('nama', 'Seminar Fakultas')->firstOrFail();
    }

    public function test_ajukan_sama_hari_dengan_tanggal_mulai_dan_selesai(): void
    {
        $response = $this->actingAs($this->mahasiswaA)->post(route('dasbor.mahasiswa.peminjaman-ruangan.store'), [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalMulai,
            'tanggal_selesai' => $this->tanggalMulai,
            'jam_mulai' => '09:00',
            'jam_selesai' => '12:00',
            'keperluan' => 'Seminar sama hari',
            'kategori' => 'pribadi',
        ]);

        $peminjaman = PeminjamanRuangan::where('keperluan', 'Seminar sama hari')->firstOrFail();
        $response->assertRedirect(route('dasbor.mahasiswa.peminjaman-ruangan.show', $peminjaman));
        $this->assertSame($this->tanggalMulai, $peminjaman->tanggal_pinjam->toDateString());
        $this->assertSame($this->tanggalMulai, $peminjaman->tanggal_selesai->toDateString());
        $this->assertSame(180, $peminjaman->durasi_menit);
        $this->assertSame('3 jam', $peminjaman->labelDurasi());
        $this->assertStringContainsString($peminjaman->tanggal_pinjam->format('d/m/Y'), $peminjaman->labelRentang());
    }

    public function test_ajukan_lintas_hari_menghitung_durasi_benar(): void
    {
        $peminjaman = PeminjamanRuangan::factory()->create([
            'user_id' => $this->mahasiswaA->id,
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalMulai,
            'tanggal_selesai' => $this->tanggalSelesai,
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '10:00:00',
            'durasi_menit' => (int) Carbon::parse($this->tanggalMulai.' 15:00:00', 'Asia/Makassar')
                ->diffInMinutes(Carbon::parse($this->tanggalSelesai.' 10:00:00', 'Asia/Makassar')),
            'status' => StatusPeminjamanRuangan::Disetujui,
            'keperluan' => 'Workshop lintas hari',
        ]);

        $mulai = Carbon::parse($this->tanggalMulai.' 15:00:00', 'Asia/Makassar');
        $selesai = Carbon::parse($this->tanggalSelesai.' 10:00:00', 'Asia/Makassar');
        $this->assertSame((int) $mulai->diffInMinutes($selesai), $peminjaman->durasi_menit);
        $this->assertStringContainsString('–', $peminjaman->labelRentang());
        $this->assertNotSame('-', $peminjaman->labelDurasi());
    }

    public function test_waktu_selesai_sebelum_mulai_ditolak(): void
    {
        $response = $this->actingAs($this->mahasiswaA)->post(route('dasbor.mahasiswa.peminjaman-ruangan.store'), [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalMulai,
            'tanggal_selesai' => $this->tanggalMulai,
            'jam_mulai' => '11:00',
            'jam_selesai' => '09:00',
            'keperluan' => 'Urutan waktu terbalik',
            'kategori' => 'pribadi',
        ]);

        $response->assertSessionHasErrors(['jam_selesai']);
        $this->assertDatabaseMissing('peminjaman_ruangan', [
            'keperluan' => 'Urutan waktu terbalik',
        ]);
    }

    public function test_tanggal_selesai_sebelum_mulai_ditolak_validasi_form(): void
    {
        $response = $this->actingAs($this->mahasiswaA)->post(route('dasbor.mahasiswa.peminjaman-ruangan.store'), [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalSelesai,
            'tanggal_selesai' => $this->tanggalMulai,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Tanggal terbalik',
            'kategori' => 'pribadi',
        ]);

        $response->assertSessionHasErrors(['tanggal_selesai']);
    }

    public function test_bentrok_lintas_hari_menolak_pengajuan_baru(): void
    {
        $bookingAwal = PeminjamanRuangan::factory()->create([
            'user_id' => $this->mahasiswaA->id,
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalMulai,
            'tanggal_selesai' => $this->tanggalSelesai,
            'jam_mulai' => '14:00:00',
            'jam_selesai' => '11:00:00',
            'durasi_menit' => (int) Carbon::parse($this->tanggalMulai.' 14:00:00', 'Asia/Makassar')
                ->diffInMinutes(Carbon::parse($this->tanggalSelesai.' 11:00:00', 'Asia/Makassar')),
            'status' => StatusPeminjamanRuangan::Disetujui,
            'keperluan' => 'Booking lintas awal',
        ]);

        $response = $this->actingAs($this->mahasiswaB)->post(route('dasbor.mahasiswa.peminjaman-ruangan.store'), [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalSelesai,
            'tanggal_selesai' => $this->tanggalSelesai,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:30',
            'keperluan' => 'Bentrok pagi hari kedua',
            'kategori' => 'pribadi',
        ]);

        $response->assertSessionHasErrors(['jam_mulai']);
        $this->assertDatabaseMissing('peminjaman_ruangan', [
            'keperluan' => 'Bentrok pagi hari kedua',
        ]);
    }

    public function test_backfill_tanggal_selesai_dari_data_lama(): void
    {
        $peminjaman = PeminjamanRuangan::factory()->create([
            'user_id' => $this->mahasiswaA->id,
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalMulai,
            'tanggal_selesai' => $this->tanggalMulai,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '10:00:00',
            'durasi_menit' => 60,
            'status' => StatusPeminjamanRuangan::Disetujui,
            'nama_organisasi' => null,
        ]);

        $this->assertSame($this->tanggalMulai, $peminjaman->tanggalSelesaiEfektif()->toDateString());

        $service = app(PeminjamanRuanganService::class);
        $this->assertTrue($service->cekBentrok(
            $this->ruangSeminar->id,
            $this->tanggalMulai,
            '09:30:00',
            '09:45:00',
            null,
            $this->tanggalMulai
        ));
    }

    public function test_kalender_menampilkan_peminjaman_yang_menyentuh_tanggal(): void
    {
        $peminjaman = PeminjamanRuangan::factory()->create([
            'user_id' => $this->mahasiswaA->id,
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalMulai,
            'tanggal_selesai' => $this->tanggalSelesai,
            'jam_mulai' => '16:00:00',
            'jam_selesai' => '09:00:00',
            'durasi_menit' => (int) Carbon::parse($this->tanggalMulai.' 16:00:00', 'Asia/Makassar')
                ->diffInMinutes(Carbon::parse($this->tanggalSelesai.' 09:00:00', 'Asia/Makassar')),
            'status' => StatusPeminjamanRuangan::Diajukan,
            'keperluan' => 'Untuk kalender lintas',
        ]);

        $service = app(PeminjamanRuanganService::class);
        $sebelumDisetujui = $service->ketersediaanTanggal($this->ruangSeminar->id, $this->tanggalSelesai, $this->mahasiswaA);
        $this->assertEmpty($sebelumDisetujui['blok_terisi']);

        $service->setujui($peminjaman, $this->adminFakultas);

        $hariPertama = $service->ketersediaanTanggal($this->ruangSeminar->id, $this->tanggalMulai, $this->mahasiswaA);
        $this->assertNotEmpty($hariPertama['blok_terisi']);
        $this->assertSame('16:00', $hariPertama['blok_terisi'][0]['jam_mulai_hari']);
        $this->assertSame('17:00', $hariPertama['blok_terisi'][0]['jam_selesai_hari']);

        $hariKedua = $service->ketersediaanTanggal($this->ruangSeminar->id, $this->tanggalSelesai, $this->mahasiswaA);

        $this->assertNotEmpty($hariKedua['blok_terisi']);
        $this->assertSame('Untuk kalender lintas', $hariKedua['blok_terisi'][0]['keperluan']);
        $this->assertSame('08:00', $hariKedua['blok_terisi'][0]['jam_mulai_hari']);
        $this->assertSame('09:00', $hariKedua['blok_terisi'][0]['jam_selesai_hari']);
    }

    public function test_service_menolak_tanggal_selesai_sebelum_mulai(): void
    {
        $this->expectException(ValidationException::class);

        app(PeminjamanRuanganService::class)->ajukan($this->mahasiswaA, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalSelesai,
            'tanggal_selesai' => $this->tanggalMulai,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Service tanggal terbalik',
        ]);
    }
}
