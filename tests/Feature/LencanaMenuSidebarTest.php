<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPeminjamanRuangan;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Models\JabatanDosen;
use App\Models\Layanan;
use App\Models\PeminjamanRuangan;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\Ruangan;
use App\Models\User;
use App\Support\LencanaMenu;
use App\Support\MenuHelper;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class LencanaMenuSidebarTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $adminFakultas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(RuanganSeeder::class);

        Cache::flush();

        $this->mahasiswa = User::factory()->create([
            'nama' => 'Mahasiswa Lencana',
            'email' => 'mhs.lencana@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        $this->adminFakultas = User::factory()->create([
            'nama' => 'Admin Lencana',
            'email' => 'admin.lencana@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);
    }

    public function test_config_menu_tidak_memiliki_lencana_statis(): void
    {
        foreach (['mahasiswa', 'dosen', 'admin_fakultas', 'super_admin', 'dekan', 'wakil_dekan'] as $kunci) {
            $menu = config('menu.'.$kunci) ?? [];
            foreach ($menu as $grup) {
                foreach ($grup['item'] ?? [] as $item) {
                    $this->assertArrayNotHasKey('lencana', $item, "Config menu {$kunci} tidak boleh punya lencana statis");
                    foreach ($item['sub_items'] ?? [] as $sub) {
                        $this->assertArrayNotHasKey('lencana', $sub);
                    }
                }
            }
        }
    }

    public function test_menu_mahasiswa_menyisipkan_lencana_layanan_perlu_revisi(): void
    {
        $layanan = Layanan::factory()->create(['is_active' => true]);

        Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::PerluRevisi,
        ]);

        $this->actingAs($this->mahasiswa);
        session(['peran_aktif' => 'mahasiswa']);

        $menu = MenuHelper::menuUntukPeran('mahasiswa');
        $itemLayanan = collect($menu)->flatMap(fn ($g) => $g['item'])->firstWhere('kunci', 'layanan-saya');

        $this->assertNotNull($itemLayanan);
        $this->assertSame(1, $itemLayanan['lencana']);
    }

    public function test_menu_admin_menyisipkan_lencana_antrean_verifikasi(): void
    {
        $layanan = Layanan::factory()->create(['is_active' => true]);
        $pemohon = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $pemohon->tetapkanPeran(PeranKode::Mahasiswa);

        Pengajuan::factory()->create([
            'user_id' => $pemohon->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Diajukan,
        ]);

        $this->actingAs($this->adminFakultas);
        session(['peran_aktif' => 'admin_fakultas']);

        $hitung = LencanaMenu::hitungSemua($this->adminFakultas, 'admin_fakultas');
        $this->assertGreaterThanOrEqual(1, $hitung['antrean-verifikasi']);

        $menu = MenuHelper::menuUntukPeran('admin_fakultas');
        $itemAntrean = collect($menu)->flatMap(fn ($g) => $g['item'])->firstWhere('kunci', 'antrean-verifikasi');

        $this->assertNotNull($itemAntrean);
        $this->assertArrayHasKey('lencana', $itemAntrean);
        $this->assertGreaterThanOrEqual(1, $itemAntrean['lencana']);
    }

    public function test_dasbor_mahasiswa_menampilkan_peminjaman_sedang_dipakai_bukan_shortcut(): void
    {
        $ruangan = Ruangan::query()->where('aktif', true)->first()
            ?? Ruangan::factory()->create();

        $peminjaman = PeminjamanRuangan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'ruangan_id' => $ruangan->id,
            'status' => StatusPeminjamanRuangan::Digunakan,
            'nomor_peminjaman' => 'PINJAM-R-TEST-9001',
        ]);

        $this->actingAs($this->mahasiswa);
        session(['peran_aktif' => 'mahasiswa']);

        $response = $this->get(route('dasbor'));
        $response->assertOk();
        $response->assertDontSee('Buka Formulir');
        $response->assertDontSee('Buka Katalog');
        $response->assertDontSee('Belum ada ruangan atau inventaris yang sedang dipinjam.');
        $response->assertSee('PINJAM-R-TEST-9001');
        $response->assertSee($peminjaman->nomor_peminjaman);
    }

    public function test_dasbor_mahasiswa_kosong_menampilkan_state_kosong(): void
    {
        $this->actingAs($this->mahasiswa);
        session(['peran_aktif' => 'mahasiswa']);

        $response = $this->get(route('dasbor'));
        $response->assertOk();
        $response->assertSee('Belum ada ruangan atau inventaris yang sedang dipinjam.');
        $response->assertDontSee('Buka Formulir');
        $response->assertDontSee('Buka Katalog');
    }

    public function test_dasbor_dosen_menampilkan_panel_sedang_dipinjam(): void
    {
        $dosen = User::factory()->create([
            'nama' => 'Dosen Lencana',
            'email' => 'dosen.lencana@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $dosen->tetapkanPeran(PeranKode::Dosen);

        $ruangan = Ruangan::query()->where('aktif', true)->first()
            ?? Ruangan::factory()->create();

        PeminjamanRuangan::factory()->create([
            'user_id' => $dosen->id,
            'ruangan_id' => $ruangan->id,
            'status' => StatusPeminjamanRuangan::Digunakan,
            'nomor_peminjaman' => 'PINJAM-R-DSN-7001',
        ]);

        $this->actingAs($dosen);
        session(['peran_aktif' => 'dosen']);

        $response = $this->get(route('dasbor'));
        $response->assertOk();
        $response->assertSee('PINJAM-R-DSN-7001', false);
        $response->assertSee('Ajukan / Lihat semua', false);
        $response->assertDontSee('Belum ada ruangan atau inventaris yang sedang dipinjam.', false);
    }

    public function test_lencana_kaprodi_tidak_naik_dari_yudisium_pantauan(): void
    {
        $prodi = Prodi::query()->where('kode', 'IF')->firstOrFail();

        $kaprodi = User::factory()->create([
            'nama' => 'Kaprodi IF Lencana',
            'email' => 'kaprodi.lencana@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $kaprodi->tetapkanPeran(PeranKode::Dosen);

        JabatanDosen::create([
            'dosen_id' => $kaprodi->id,
            'prodi_id' => $prodi->id,
            'jenis' => JenisJabatan::Kaprodi,
            'mulai' => now()->subMonth()->toDateString(),
        ]);

        $mahasiswa = User::factory()->create([
            'nama' => 'Mahasiswa IF Yudisium',
            'email' => 'mhs.yudisium.lencana@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $mahasiswa->id,
            'nim' => '211001999',
            'prodi_id' => $prodi->id,
        ]);

        $dosenPa = User::factory()->create([
            'nama' => 'Dosen PA Lencana',
            'email' => 'pa.lencana@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $dosenPa->tetapkanPeran(PeranKode::Dosen);

        $layanan = Layanan::factory()->create(['is_active' => true, 'kode' => '15_16']);
        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Diajukan,
        ]);

        PendaftaranYudisium::query()->create([
            'pengajuan_id' => $pengajuan->id,
            'dosen_pa_id' => $dosenPa->id,
            'tahap' => TahapYudisium::VerifikasiPa,
            'status_pa' => 'Menunggu',
            'judul_skripsi' => 'Judul Pantauan Kaprodi',
        ]);

        Cache::flush();

        $hitung = LencanaMenu::hitungSemua($kaprodi, 'dosen', 'Semua Jabatan');
        $this->assertSame(0, $hitung['kaprodi']);

        $this->actingAs($kaprodi);
        session(['peran_aktif' => 'dosen', 'tampilan_peran' => 'Semua Jabatan']);

        $menu = MenuHelper::menuUntukPeran('dosen');
        $tugasItem = collect($menu)->flatMap(fn ($g) => $g['item'])->firstWhere('kunci', 'tugas-jabatan');
        $kaprodiSub = collect($tugasItem['sub_items'] ?? [])->firstWhere('kunci', 'kaprodi');

        $this->assertNotNull($kaprodiSub);
        $this->assertArrayNotHasKey('lencana', $kaprodiSub);
    }
}
