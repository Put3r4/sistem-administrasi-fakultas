<?php

namespace Tests\Feature;

use App\Enums\JenisRuangan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\DetailPeminjamanRuangan;
use App\Models\FasilitasRuangan;
use App\Models\PeminjamanRuangan;
use App\Models\PeriodeAkademik;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\PeminjamanRuanganService;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HierarkiDanMultiRuanganTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $mahasiswaLain;

    protected User $adminFakultas;

    protected User $superAdmin;

    protected Ruangan $gedung;

    protected Ruangan $kelasA;

    protected Ruangan $kelasB;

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

        $this->tanggalUji = now('Asia/Makassar')->addDays(4)->toDateString();

        $this->mahasiswa = User::factory()->create([
            'nama' => 'Pemohon Multi Ruang',
            'email' => 'multi.ruang@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        $this->mahasiswaLain = User::factory()->create([
            'nama' => 'Mahasiswa Lain',
            'email' => 'lain.ruang@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswaLain->tetapkanPeran(PeranKode::Mahasiswa);

        $this->adminFakultas = User::factory()->create([
            'nama' => 'Admin Fakultas Uji',
            'email' => 'admin.multi@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->superAdmin = User::factory()->create([
            'nama' => 'Super Admin Uji',
            'email' => 'super.multi@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        $this->gedung = Ruangan::where('nama', 'Integrated Lab')->firstOrFail();
        $this->kelasA = Ruangan::where('nama', 'Integrated Lab — Kelas A')->firstOrFail();
        $this->kelasB = Ruangan::where('nama', 'Integrated Lab — Kelas B')->firstOrFail();

        FasilitasRuangan::create([
            'ruangan_id' => $this->kelasA->id,
            'nama' => 'Proyektor Kelas A',
            'jumlah' => 1,
            'kondisi' => 'Baik',
        ]);
        FasilitasRuangan::create([
            'ruangan_id' => $this->kelasB->id,
            'nama' => 'AC Kelas B',
            'jumlah' => 2,
            'kondisi' => 'Baik',
        ]);
    }

    public function test_admin_fakultas_dapat_crud_gedung_anak_dan_fasilitas(): void
    {
        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('dasbor.admin-fakultas.ruangan'))
            ->assertOk()
            ->assertSee('Integrated Lab')
            ->assertSee('Tambah Ruangan Baru')
            ->assertSee('Tambah Sub-Ruangan')
            ->assertSee('Tambah Inventaris')
            ->assertSee('+ Sub-Ruangan');

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.ruangan.store'), [
                'nama' => 'Gedung Uji Baru',
                'jenis' => JenisRuangan::Gedung->value,
                'aktif' => true,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $gedungBaru = Ruangan::where('nama', 'Gedung Uji Baru')->firstOrFail();
        $this->assertTrue($gedungBaru->apakahGedung());
        $this->assertNull($gedungBaru->parent_id);

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.ruangan.store'), [
                'nama' => 'Ruang Anak Uji',
                'jenis' => JenisRuangan::RuangKelas->value,
                'parent_id' => $gedungBaru->id,
                'aktif' => true,
                'fasilitas' => [
                    ['nama' => 'Whiteboard', 'jumlah' => 1, 'kondisi' => 'Baik'],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $anak = Ruangan::where('nama', 'Ruang Anak Uji')->firstOrFail();
        $this->assertSame($gedungBaru->id, $anak->parent_id);

        $this->assertDatabaseHas('fasilitas_ruangan', [
            'ruangan_id' => $anak->id,
            'nama' => 'Whiteboard',
            'jumlah' => 1,
        ]);

        $this->actingAs($this->adminFakultas)
            ->put(route('dasbor.admin-fakultas.ruangan.update', $anak), [
                'nama' => 'Ruang Anak Uji',
                'jenis' => JenisRuangan::RuangKelas->value,
                'parent_id' => $gedungBaru->id,
                'aktif' => true,
                'kelola_fasilitas' => 1,
                'fasilitas' => [
                    ['nama' => 'Whiteboard', 'jumlah' => 2, 'kondisi' => 'Baik'],
                    ['nama' => 'Proyektor', 'jumlah' => 1, 'kondisi' => 'Baik'],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('fasilitas_ruangan', [
            'ruangan_id' => $anak->id,
            'nama' => 'Proyektor',
            'jumlah' => 1,
        ]);
        $this->assertDatabaseHas('fasilitas_ruangan', [
            'ruangan_id' => $anak->id,
            'nama' => 'Whiteboard',
            'jumlah' => 2,
        ]);

        $this->actingAs($this->adminFakultas)
            ->delete(route('dasbor.admin-fakultas.ruangan.destroy', $gedungBaru))
            ->assertRedirect()
            ->assertSessionHasErrors('ruangan');

        $this->actingAs($this->adminFakultas)
            ->delete(route('dasbor.admin-fakultas.ruangan.destroy', $anak))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('ruangan', ['id' => $anak->id]);
    }

    public function test_super_admin_tetap_bisa_kelola_ruangan(): void
    {
        $this->actingAs($this->superAdmin)
            ->withSession(['peran_aktif' => 'super_admin'])
            ->post(route('dasbor.super-admin.master-data.ruangan.store'), [
                'nama' => 'Gedung Super Admin',
                'jenis' => JenisRuangan::Gedung->value,
                'aktif' => true,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('ruangan', [
            'nama' => 'Gedung Super Admin',
            'jenis' => JenisRuangan::Gedung->value,
        ]);
    }

    public function test_mahasiswa_tidak_bisa_kelola_master_ruangan(): void
    {
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.admin-fakultas.ruangan.store'), [
                'nama' => 'Gedung Terlarang',
                'jenis' => JenisRuangan::Gedung->value,
                'aktif' => true,
            ])
            ->assertForbidden();
    }

    public function test_ajukan_mode_penuh_gedung_mengambil_semua_anak_aktif(): void
    {
        $response = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.peminjaman-ruangan.store'), [
            'mode_lingkup' => 'penuh',
            'gedung_id' => $this->gedung->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Pemakaian seluruh Integrated Lab',
            'kategori' => 'pribadi',
        ]);

        $peminjaman = PeminjamanRuangan::where('user_id', $this->mahasiswa->id)->latest('id')->first();
        $this->assertNotNull($peminjaman);
        $response->assertRedirect(route('dasbor.mahasiswa.peminjaman-ruangan.show', $peminjaman));

        $this->assertSame('penuh', $peminjaman->mode_lingkup);
        $this->assertCount(2, $peminjaman->details);
        $this->assertEqualsCanonicalizing(
            [$this->kelasA->id, $this->kelasB->id],
            $peminjaman->details->pluck('ruangan_id')->all()
        );
        $this->assertStringContainsString('Kelas A', $peminjaman->labelRuangan());
        $this->assertStringContainsString('Kelas B', $peminjaman->labelRuangan());

        $namaAset = collect($peminjaman->aset_terlampir)->pluck('nama')->all();
        $this->assertContains('Proyektor Kelas A', $namaAset);
        $this->assertContains('AC Kelas B', $namaAset);
        $this->assertEqualsCanonicalizing(
            ['Integrated Lab — Kelas A', 'Integrated Lab — Kelas B'],
            collect($peminjaman->aset_terlampir)->pluck('ruangan')->unique()->values()->all()
        );
    }

    public function test_ajukan_keranjang_multi_ruang_dalam_satu_gedung(): void
    {
        $response = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.peminjaman-ruangan.store'), [
            'mode_lingkup' => 'sebagian',
            'gedung_id' => $this->gedung->id,
            'ruangan_ids' => [$this->kelasA->id, $this->kelasB->id],
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'keperluan' => 'Keranjang dua kelas',
            'kategori' => 'pribadi',
        ]);

        $peminjaman = PeminjamanRuangan::where('keperluan', 'Keranjang dua kelas')->firstOrFail();
        $response->assertRedirect(route('dasbor.mahasiswa.peminjaman-ruangan.show', $peminjaman));
        $this->assertSame('sebagian', $peminjaman->mode_lingkup);
        $this->assertCount(2, $peminjaman->details);
        $this->assertCount(2, $peminjaman->aset_terlampir);
    }

    public function test_bentrok_salah_satu_ruang_menolak_pengajuan(): void
    {
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.peminjaman-ruangan.store'), [
            'mode_lingkup' => 'sebagian',
            'ruangan_ids' => [$this->kelasA->id],
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Booking Kelas A saja',
            'kategori' => 'pribadi',
        ])->assertRedirect();

        $peminjamanPertama = PeminjamanRuangan::where('keperluan', 'Booking Kelas A saja')->firstOrFail();
        app(PeminjamanRuanganService::class)->setujui($peminjamanPertama, $this->adminFakultas);

        $response = $this->actingAs($this->mahasiswaLain)->post(route('dasbor.mahasiswa.peminjaman-ruangan.store'), [
            'mode_lingkup' => 'penuh',
            'gedung_id' => $this->gedung->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'keperluan' => 'Bentrok karena Kelas A ikut',
            'kategori' => 'pribadi',
        ]);

        $response->assertSessionHasErrors(['jam_mulai']);
        $this->assertDatabaseMissing('peminjaman_ruangan', [
            'user_id' => $this->mahasiswaLain->id,
            'keperluan' => 'Bentrok karena Kelas A ikut',
        ]);
    }

    public function test_mahasiswa_lain_tidak_bisa_lihat_detail_peminjaman_orang_lain(): void
    {
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.peminjaman-ruangan.store'), [
            'mode_lingkup' => 'sebagian',
            'ruangan_ids' => [$this->kelasB->id],
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'keperluan' => 'Privat Kelas B',
            'kategori' => 'pribadi',
        ])->assertRedirect();

        $peminjaman = PeminjamanRuangan::where('keperluan', 'Privat Kelas B')->firstOrFail();

        $this->actingAs($this->mahasiswaLain)
            ->get(route('dasbor.mahasiswa.peminjaman-ruangan.show', $peminjaman))
            ->assertForbidden();
    }

    public function test_backfill_detail_dari_peminjaman_lama_tanpa_detail(): void
    {
        $peminjamanLama = PeminjamanRuangan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'ruangan_id' => $this->kelasA->id,
            'mode_lingkup' => 'sebagian',
            'tanggal_pinjam' => $this->tanggalUji,
            'tanggal_selesai' => $this->tanggalUji,
            'jam_mulai' => '14:00:00',
            'jam_selesai' => '16:00:00',
            'durasi_menit' => 120,
            'status' => StatusPeminjamanRuangan::Disetujui,
            'nama_organisasi' => null,
        ]);

        $this->assertSame(0, DetailPeminjamanRuangan::where('peminjaman_ruangan_id', $peminjamanLama->id)->count());

        // Simulasikan backfill migrasi untuk data lama
        DB::table('detail_peminjaman_ruangan')->insert([
            'peminjaman_ruangan_id' => $peminjamanLama->id,
            'ruangan_id' => $peminjamanLama->ruangan_id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $peminjamanLama->refresh()->load('details.ruangan');
        $this->assertCount(1, $peminjamanLama->details);
        $this->assertSame($this->kelasA->id, $peminjamanLama->details->first()->ruangan_id);
        $this->assertSame($this->kelasA->nama, $peminjamanLama->labelRuangan());

        $service = app(PeminjamanRuanganService::class);
        $this->assertTrue($service->cekBentrok(
            [$this->kelasA->id],
            $this->tanggalUji,
            '14:30:00',
            '15:30:00'
        ));
    }

    public function test_antrean_admin_menampilkan_label_multi_ruang(): void
    {
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.peminjaman-ruangan.store'), [
            'mode_lingkup' => 'penuh',
            'gedung_id' => $this->gedung->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'keperluan' => 'Tampil di antrean multi',
            'kategori' => 'pribadi',
        ])->assertRedirect();

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('dasbor.admin-fakultas.sarpras'))
            ->assertOk()
            ->assertSee('Integrated Lab — Kelas A')
            ->assertSee('Integrated Lab — Kelas B');
    }

    public function test_kalender_pemohon_hanya_menampilkan_gedung_dan_ruang_mandiri(): void
    {
        $response = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.peminjaman-ruangan'))
            ->assertOk()
            ->assertDontSee('Hanya gedung/lingkup dan ruang mandiri')
            ->assertSee('Ruangan Utama')
            ->assertSee('Integrated Lab')
            ->assertSee('Laboratorium Dasar')
            ->assertSee('Laboratorium Lanjut')
            ->assertSee('Seminar Fakultas');

        $html = $response->getContent();
        $this->assertStringContainsString(
            '\u0022'.$this->gedung->id.'\u0022:{\u0022adalah_gedung\u0022:true}',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '/@click="gantiRuangan\('.$this->kelasA->id.'\)"/',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '/@click="gantiRuangan\('.$this->kelasB->id.'\)"/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/@click="gantiRuangan\('.$this->gedung->id.'\)"/',
            $html
        );
    }

    public function test_ketersediaan_gedung_mengagregasi_jadwal_anak(): void
    {
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.peminjaman-ruangan.store'), [
            'mode_lingkup' => 'sebagian',
            'ruangan_ids' => [$this->kelasA->id],
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Isi slot Kelas A untuk agregasi gedung',
            'kategori' => 'pribadi',
        ])->assertRedirect();

        $peminjamanAnak = PeminjamanRuangan::where('keperluan', 'Isi slot Kelas A untuk agregasi gedung')->firstOrFail();

        $this->actingAs($this->mahasiswa)
            ->getJson('/peminjaman-ruangan/ketersediaan?ruangan_id='.$this->gedung->id.'&tanggal='.$this->tanggalUji)
            ->assertOk()
            ->assertJsonPath('sukses', true)
            ->assertJsonCount(0, 'data.blok_terisi');

        app(PeminjamanRuanganService::class)->setujui($peminjamanAnak, $this->adminFakultas);

        $service = app(PeminjamanRuanganService::class);
        $ids = $service->idsCakupanKalender($this->gedung);
        $this->assertEqualsCanonicalizing(
            [$this->gedung->id, $this->kelasA->id, $this->kelasB->id],
            $ids
        );

        $this->actingAs($this->mahasiswa)
            ->getJson('/peminjaman-ruangan/ketersediaan?ruangan_id='.$this->gedung->id.'&tanggal='.$this->tanggalUji)
            ->assertOk()
            ->assertJsonPath('sukses', true)
            ->assertJsonFragment(['jam_mulai' => '09:00', 'jam_selesai' => '11:00']);
    }
}
