<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Models\AgendaKalender;
use App\Models\JadwalLayanan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use App\Services\PengajuanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TahapM52PeriodeJadwalTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $dekan;

    protected User $wakilDekan;

    protected User $adminFakultas;

    protected User $mahasiswa;

    protected Layanan $layanan09;

    protected Layanan $layanan10;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(LayananKatalogSeeder::class);

        // Dekan
        $this->dekan = User::factory()->create(['name' => 'Dekan FRS']);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);

        // Wakil Dekan
        $this->wakilDekan = User::factory()->create(['name' => 'Wakil Dekan FRS']);
        $this->wakilDekan->tetapkanPeran(PeranKode::WakilDekan);

        // Super Admin
        $this->superAdmin = User::factory()->create(['name' => 'Super Administrator']);
        $this->superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        // Admin Fakultas
        $this->adminFakultas = User::factory()->create(['name' => 'Staf Tata Usaha']);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        // Mahasiswa
        $this->mahasiswa = User::factory()->create([
            'name' => 'Mahasiswa Pemohon',
            'email' => 'mhs@uts.ac.id',
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010001',
        ]);

        $this->layanan09 = Layanan::where('kode', '09')->firstOrFail(); // butuh_periode = false
        $this->layanan10 = Layanan::where('kode', '10')->firstOrFail(); // butuh_periode = true
    }

    /**
     * 1. Uji hanya satu periode akademik aktif dalam satu transaksi.
     */
    public function test_hanya_satu_periode_aktif_dalam_satu_transaksi(): void
    {
        $periodeA = PeriodeAkademik::create([
            'nama' => '2025/2026 Genap',
            'tahun_mulai' => 2025,
            'tahun_selesai' => 2026,
            'semester' => 'genap',
            'tanggal_mulai' => '2026-02-01',
            'tanggal_selesai' => '2026-06-30',
            'is_active' => true,
        ]);

        $this->assertTrue($periodeA->fresh()->is_active);

        // Buat Periode B dan aktifkan
        $periodeB = PeriodeAkademik::create([
            'nama' => '2026/2027 Ganjil',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2027-01-31',
            'is_active' => false,
        ]);

        // Aktifkan Periode B via method model
        $periodeB->aktifkan($this->dekan);

        $this->assertTrue($periodeB->fresh()->is_active);
        $this->assertFalse($periodeA->fresh()->is_active);

        // Hanya ada tepat 1 periode aktif di basis data
        $this->assertEquals(1, PeriodeAkademik::where('is_active', true)->count());
    }

    /**
     * 2. Uji hak akses: Dekan, Super Admin, dan Admin Fakultas dapat mengubah. Wakil Dekan hanya melihat.
     */
    public function test_dekan_super_admin_dan_admin_fakultas_dapat_mengubah_sedangkan_wakil_dekan_hanya_melihat(): void
    {
        $periode = PeriodeAkademik::firstOrCreate(
            ['nama' => '2026/2027 Ganjil Test'],
            [
                'tahun_mulai' => 2026,
                'tahun_selesai' => 2027,
                'semester' => 'ganjil',
                'tanggal_mulai' => '2026-09-01',
                'tanggal_selesai' => '2027-01-31',
                'is_active' => true,
            ]
        );

        $payload = [
            'nama' => '2026/2027 Genap Baru',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'genap',
            'tanggal_mulai' => '2027-02-01',
            'tanggal_selesai' => '2027-06-30',
            'is_active' => 0,
        ];

        // A. Dekan BERHASIL menambah periode baru
        $responseDekan = $this->actingAs($this->dekan)->post(route('dasbor.periode-akademik.store'), $payload);
        $responseDekan->assertStatus(302);
        $this->assertDatabaseHas('periode_akademik', ['nama' => '2026/2027 Genap Baru']);

        // B. Super Admin BERHASIL mengaktifkan periode
        $periodeGenap = PeriodeAkademik::where('nama', '2026/2027 Genap Baru')->firstOrFail();
        $responseSuper = $this->actingAs($this->superAdmin)->post(route('dasbor.periode-akademik.aktifkan', $periodeGenap->id), [
            'konfirmasi' => 'KONFIRMASI',
        ]);
        $responseSuper->assertStatus(302);
        $this->assertTrue($periodeGenap->fresh()->is_active);

        // C. Wakil Dekan DITOLAK (403) saat menambah periode
        $responseWadek = $this->actingAs($this->wakilDekan)->post(route('dasbor.periode-akademik.store'), [
            'nama' => 'Periode Ilegal Wadek',
            'tahun_mulai' => 2027,
            'tahun_selesai' => 2028,
            'semester' => 'ganjil',
            'tanggal_mulai' => '2027-09-01',
            'tanggal_selesai' => '2028-01-31',
        ]);
        $responseWadek->assertStatus(403);

        // D. Admin Fakultas BERHASIL mengubah jadwal dan membuka halaman periode
        $responseAdmin = $this->actingAs($this->adminFakultas)->post(route('dasbor.periode-akademik.jadwal', $periode->id), [
            'layanan_id' => $this->layanan10->id,
            'tanggal_buka' => '2026-09-01 08:00',
            'tanggal_tutup' => '2026-09-30 23:59',
        ]);
        $responseAdmin->assertStatus(302);
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.periode-akademik', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Ganjil')
            ->assertSee('Genap')
            ->assertDontSee('Mode Pemantauan (Hanya Lihat)');

        // E. Mahasiswa DITOLAK (403) melihat antarmuka manajemen
        $responseMhs = $this->actingAs($this->mahasiswa)->get(route('dasbor.dekan.periode-akademik'));
        $responseMhs->assertStatus(403);

        // F. Wakil Dekan BERHASIL melihat antarmuka (mode baca) tanpa banner peringatan lama
        $responseLihatWadek = $this->actingAs($this->wakilDekan)->get(route('dasbor.wakil-dekan.periode-akademik'));
        $responseLihatWadek->assertStatus(200);
        $responseLihatWadek->assertDontSee('Mode Pemantauan (Hanya Lihat)');
    }

    public function test_aktivasi_periode_wajib_konfirmasi_dan_menjelaskan_aturan_penomoran_tahun_kalender(): void
    {
        $genap = PeriodeAkademik::create([
            'nama' => 'Genap 2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'genap',
            'tanggal_mulai' => '2027-02-01',
            'tanggal_selesai' => '2027-06-30',
            'is_active' => false,
        ]);

        $this->actingAs($this->dekan)
            ->post(route('dasbor.periode-akademik.aktifkan', $genap))
            ->assertSessionHasErrors('konfirmasi');
        $this->assertFalse($genap->fresh()->is_active);

        $tahunKalender = (int) now('Asia/Makassar')->year;

        $this->actingAs($this->dekan)
            ->get(route('dasbor.dekan.periode-akademik', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee("Penomoran surat dan tiket tetap mengikuti tahun kalender {$tahunKalender}")
            ->assertSee('reset otomatis ke 0001 setiap 1 Januari')
            ->assertSee('(SKL)');

        $this->actingAs($this->dekan)
            ->get(route('dasbor.dekan.periode-akademik', ['tahun' => 2027]))
            ->assertOk()
            ->assertSee('Surat yang sudah terbit tidak diubah.');

        $this->actingAs($this->dekan)
            ->post(route('dasbor.periode-akademik.aktifkan', $genap), ['konfirmasi' => 'KONFIRMASI'])
            ->assertRedirect();
        $this->assertTrue($genap->fresh()->is_active);
    }

    /**
     * 3. Uji jadwal layanan membuka dan menutup pengajuan di sisi server.
     */
    public function test_jadwal_layanan_membuka_dan_menutup_pengajuan_di_sisi_server(): void
    {
        $periode = PeriodeAkademik::updateOrCreate(
            ['nama' => '2026/2027 Ganjil Aktif'],
            [
                'tahun_mulai' => 2026,
                'tahun_selesai' => 2027,
                'semester' => 'ganjil',
                'tanggal_mulai' => now()->subMonth()->format('Y-m-d'),
                'tanggal_selesai' => now()->addMonths(4)->format('Y-m-d'),
                'is_active' => true,
            ]
        );
        $periode->aktifkan();

        // Aktifkan layanan 10 (Cuti Akademik) untuk keperluan pengujian
        $this->layanan10->update(['is_active' => true]);

        /** @var PengajuanService $service */
        $service = app(PengajuanService::class);

        // Skenario 1: Jadwal DITUTUP (rentang waktu sudah lewat kemarin)
        JadwalLayanan::updateOrCreate(
            ['periode_id' => $periode->id, 'layanan_id' => $this->layanan10->id],
            [
                'tanggal_buka' => now()->subDays(10),
                'tanggal_tutup' => now()->subDays(1), // Ditutup kemarin
                'is_active' => true,
            ]
        );

        $this->assertFalse($this->layanan10->fresh()->apakahTerbuka($periode));
        $this->assertFalse(Gate::forUser($this->mahasiswa)->allows('create', [Pengajuan::class, $this->layanan10]));

        // Simpan draf gagal karena jadwal ditutup
        try {
            $service->simpanDraf($this->mahasiswa, $this->layanan10, ['sks_lulus' => 80]);
            $this->fail('Seharusnya melempar ValidationException saat layanan di luar jadwal operasional.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('layanan', $e->errors());
            $this->assertStringContainsString('di luar rentang jadwal operasional', $e->getMessage());
        }

        // Skenario 2: Jadwal DIBUKA (mencakup waktu saat ini)
        JadwalLayanan::updateOrCreate(
            ['periode_id' => $periode->id, 'layanan_id' => $this->layanan10->id],
            [
                'tanggal_buka' => now()->subDay(),
                'tanggal_tutup' => now()->addDays(14),
                'is_active' => true,
            ]
        );

        $this->assertTrue($this->layanan10->fresh()->apakahTerbuka($periode));
        $this->assertTrue(Gate::forUser($this->mahasiswa)->allows('create', [Pengajuan::class, $this->layanan10]));

        // Simpan draf berhasil
        $draf = $service->simpanDraf($this->mahasiswa, $this->layanan10, ['sks_lulus' => 80]);
        $this->assertNotNull($draf);
        $this->assertEquals($this->layanan10->id, $draf->layanan_id);
    }

    /**
     * 4. Uji layanan tanpa kebutuhan periode selalu terbuka jika statusnya aktif.
     */
    public function test_layanan_tanpa_kebutuhan_periode_selalu_terbuka(): void
    {
        // Layanan 09 (Aktif Kuliah) memiliki butuh_periode = false
        $this->assertFalse($this->layanan09->butuh_periode);
        $this->assertTrue($this->layanan09->is_active);

        // Tanpa jadwal layanan sama sekali di basis data
        JadwalLayanan::where('layanan_id', $this->layanan09->id)->delete();

        // Layanan tetap terbuka
        $this->assertTrue($this->layanan09->apakahTerbuka());
        $this->assertEquals('Selalu Terbuka', $this->layanan09->keteranganJadwal());
        $this->assertTrue(Gate::forUser($this->mahasiswa)->allows('create', [Pengajuan::class, $this->layanan09]));
    }

    /**
     * 5. Uji agenda kalender tampil di halaman publik dengan penanda status kegiatan.
     */
    public function test_agenda_kalender_tampil_di_halaman_publik(): void
    {
        $periode = PeriodeAkademik::updateOrCreate(
            ['nama' => '2026/2027 Ganjil Publik'],
            [
                'tahun_mulai' => 2026,
                'tahun_selesai' => 2027,
                'semester' => 'ganjil',
                'tanggal_mulai' => now()->subMonth()->format('Y-m-d'),
                'tanggal_selesai' => now()->addMonths(4)->format('Y-m-d'),
                'is_active' => true,
            ]
        );
        $periode->aktifkan();

        // Buat 1 agenda sedang berlangsung dan 1 agenda akan datang
        AgendaKalender::create([
            'periode_id' => $periode->id,
            'judul' => 'Ujian Tengah Semester Gasal Terjadwal',
            'kategori' => 'evaluasi',
            'tanggal_mulai' => now()->subDay()->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(5)->format('Y-m-d'),
            'deskripsi' => 'Ujian tertulis serentak ruang seminar dan laboratorium.',
        ]);

        AgendaKalender::create([
            'periode_id' => $periode->id,
            'judul' => 'Sosialisasi MBKM Semester Mendatang',
            'kategori' => 'perkuliahan',
            'tanggal_mulai' => now()->addDays(20)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(22)->format('Y-m-d'),
            'deskripsi' => 'Pemaparan program magang industri dan studi independen.',
        ]);

        $response = $this->get(route('kalender-akademik'));

        $response->assertStatus(200);
        $response->assertSee('Ujian Tengah Semester Gasal Terjadwal');
        $response->assertSee('Sosialisasi MBKM Semester Mendatang');
        $response->assertSee('Sedang Berlangsung');
        $response->assertSee('Akan Datang');
    }

    /**
     * 6. Uji setiap perubahan tercatat di audit_log dengan data lengkap.
     */
    public function test_setiap_perubahan_tercatat_di_audit_log(): void
    {
        $periode = PeriodeAkademik::firstOrCreate(
            ['nama' => '2026/2027 Ganjil Audit'],
            [
                'tahun_mulai' => 2026,
                'tahun_selesai' => 2027,
                'semester' => 'ganjil',
                'tanggal_mulai' => '2026-09-01',
                'tanggal_selesai' => '2027-01-31',
                'is_active' => true,
            ]
        );

        // A. Audit tambah periode
        $this->actingAs($this->dekan)->post(route('dasbor.periode-akademik.store'), [
            'nama' => '2027/2028 Ganjil Audit Log',
            'tahun_mulai' => 2027,
            'tahun_selesai' => 2028,
            'semester' => 'ganjil',
            'tanggal_mulai' => '2027-09-01',
            'tanggal_selesai' => '2028-01-31',
        ]);

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'tambah_periode_akademik',
            'objek_tipe' => PeriodeAkademik::class,
            'user_id' => $this->dekan->id,
        ]);

        // B. Audit simpan jadwal layanan
        $this->actingAs($this->dekan)->post(route('dasbor.periode-akademik.jadwal', $periode->id), [
            'layanan_id' => $this->layanan10->id,
            'tanggal_buka' => '2026-09-01 08:00',
            'tanggal_tutup' => '2026-09-30 23:59',
            'is_active' => 1,
        ]);

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'simpan_jadwal_layanan',
            'objek_tipe' => JadwalLayanan::class,
            'user_id' => $this->dekan->id,
        ]);

        // C. Audit tambah agenda kalender
        $this->actingAs($this->dekan)->post(route('dasbor.periode-akademik.agenda', $periode->id), [
            'judul' => 'Agenda Audit Trail Dekanat',
            'kategori' => 'administrasi',
            'tanggal_mulai' => '2026-09-10',
            'tanggal_selesai' => '2026-09-15',
        ]);

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'tambah_agenda_kalender',
            'objek_tipe' => AgendaKalender::class,
            'user_id' => $this->dekan->id,
        ]);
    }
}
