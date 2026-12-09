<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusDokumen;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\Dokumen;
use App\Models\Inventaris;
use App\Models\KategoriInventaris;
use App\Models\PeriodeAkademik;
use App\Models\Ruangan;
use App\Models\User;
use App\Notifications\PeminjamanDibatalkan;
use App\Services\PeminjamanInventarisService;
use App\Services\PeminjamanRuanganService;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MenyiapkanSwafotoInventaris;
use Tests\TestCase;

class PembatalanPeminjamanPetugasTest extends TestCase
{
    use MenyiapkanSwafotoInventaris;
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $adminFakultas;

    protected Ruangan $ruangSeminar;

    protected Inventaris $proyektor;

    protected string $tanggalUji;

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

        $this->tanggalUji = now('Asia/Makassar')->addDays(3)->toDateString();

        $this->mahasiswa = User::factory()->create([
            'nama' => 'Pemohon Uji',
            'email' => 'pemohon.batal@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        $this->adminFakultas = User::factory()->create([
            'nama' => 'Admin Sarpras',
            'email' => 'admin.sarpras@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->ruangSeminar = Ruangan::where('nama', 'Seminar Fakultas')->firstOrFail();

        $kategori = KategoriInventaris::create(['nama' => 'Peralatan Presentasi']);
        $this->proyektor = Inventaris::create([
            'kode' => 'INV-PRJ-BATAL',
            'nama' => 'Proyektor Uji Batal',
            'kategori_id' => $kategori->id,
            'ruangan_id' => $this->ruangSeminar->id,
            'total' => 5,
            'tersedia' => 5,
            'aktif' => true,
        ]);
    }

    public function test_admin_tidak_melihat_batalkan_saat_baru_diajukan_tapi_bisa_setelah_disetujui(): void
    {
        $pDiajukan = app(PeminjamanRuanganService::class)->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Baru diajukan belum boleh dibatalkan petugas',
        ]);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.sarpras.pemantauan.ruangan', $pDiajukan))
            ->assertOk()
            ->assertDontSee('Batalkan Permohonan', false);

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.ruangan.batalkan', $pDiajukan), [
                'alasan_pembatalan' => 'Tidak boleh saat baru diajukan',
            ])
            ->assertForbidden();

        $pDisetujui = app(PeminjamanRuanganService::class)->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => now('Asia/Makassar')->addDays(5)->toDateString(),
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'keperluan' => 'Disetujui lalu dibatalkan',
        ]);
        app(PeminjamanRuanganService::class)->setujui($pDisetujui, $this->adminFakultas);
        $pDisetujui->refresh();
        $dokumenId = $pDisetujui->dokumen_id;
        $this->assertNotNull($dokumenId);

        $halamanDisetujui = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.sarpras.pemantauan.ruangan', $pDisetujui))
            ->assertOk();
        $halamanDisetujui->assertSee('Batalkan Permohonan', false);
        $this->assertGreaterThanOrEqual(1, substr_count($halamanDisetujui->getContent(), 'Ya, Batalkan'));

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.ruangan.batalkan', $pDisetujui), [
                'alasan_pembatalan' => 'Kesalahan penerbitan disposisi',
            ])
            ->assertRedirect();

        $pDisetujui->refresh();
        $this->assertSame(StatusPeminjamanRuangan::Dibatalkan, $pDisetujui->status);
        $this->assertNull($pDisetujui->dokumen_id);
        $this->assertSame(StatusDokumen::Dibatalkan, Dokumen::findOrFail($dokumenId)->status);
        Notification::assertSentTo($this->mahasiswa, PeminjamanDibatalkan::class);
    }

    public function test_admin_dapat_membatalkan_peminjaman_inventaris_dan_memulihkan_stok(): void
    {
        $peminjaman = $this->ajukanInventarisDenganSelfie($this->mahasiswa, [
            'tanggal_pinjam' => $this->tanggalUji,
            'rencana_kembali' => now('Asia/Makassar')->addDays(5)->toDateString(),
            'keperluan' => 'Inventaris dibatalkan petugas',
        ], [
            ['inventaris_id' => $this->proyektor->id, 'jumlah' => 2],
        ]);

        app(PeminjamanInventarisService::class)->setujui($peminjaman, $this->adminFakultas);
        $peminjaman->refresh();
        $this->assertSame(StatusPeminjamanInventaris::Dipinjam, $peminjaman->status);
        $this->assertSame(3, $this->proyektor->fresh()->tersedia);

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.batalkan', $peminjaman), [
                'alasan_pembatalan' => 'Barang dibutuhkan untuk acara resmi',
            ])
            ->assertRedirect();

        $peminjaman->refresh();
        $this->assertSame(StatusPeminjamanInventaris::Dibatalkan, $peminjaman->status);
        $this->assertSame(5, $this->proyektor->fresh()->tersedia);
        Notification::assertSentTo($this->mahasiswa, PeminjamanDibatalkan::class);
    }

    public function test_pemohon_tidak_dapat_memakai_endpoint_batalkan_petugas(): void
    {
        $peminjaman = app(PeminjamanRuanganService::class)->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'keperluan' => 'Pemohon tidak boleh batalkan lewat jalur petugas',
        ]);

        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.admin-fakultas.sarpras.ruangan.batalkan', $peminjaman), [
                'alasan_pembatalan' => 'Mencoba akses petugas',
            ])
            ->assertForbidden();
    }
}
