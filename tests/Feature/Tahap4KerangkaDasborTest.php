<?php

namespace Tests\Feature;

use App\Models\Peran;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\User;
use App\Support\DataDummyUi;
use App\Support\MenuHelper;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class Tahap4KerangkaDasborTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $dosen;

    protected User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);

        $peranSuperAdmin = Peran::where('kode', 'super_admin')->first();
        $this->superAdmin = User::create([
            'nama' => 'Super Admin FRS',
            'email' => 'superadmin@frs.test',
            'password' => bcrypt('FrsDemo#2026'),
            'status_akun' => 'aktif',
        ]);
        $this->superAdmin->perans()->attach($peranSuperAdmin);

        $peranDosen = Peran::where('kode', 'dosen')->first();
        $this->dosen = User::create([
            'nama' => 'Rodianto, S.Kom., M.Kom',
            'email' => 'rodianto@uts.ac.id',
            'password' => bcrypt('FrsDemo#2026'),
            'status_akun' => 'aktif',
        ]);
        $this->dosen->perans()->attach($peranDosen);

        $peranMahasiswa = Peran::where('kode', 'mahasiswa')->first();
        $this->mahasiswa = User::create([
            'nama' => 'Ahmad Syahrul Ramadhan',
            'email' => 'ahmad.syahrul@uts.ac.id',
            'password' => bcrypt('FrsDemo#2026'),
            'status_akun' => 'aktif',
        ]);
        $this->mahasiswa->perans()->attach($peranMahasiswa);
    }

    /**
     * Uji konfigurasi config/menu.php memuat seluruh 6 peran dan memiliki atribut wajib
     */
    public function test_konfigurasi_menu_lengkap_untuk_enam_peran(): void
    {
        $perans = ['mahasiswa', 'dosen', 'admin_fakultas', 'dekan', 'wakil_dekan', 'super_admin'];

        foreach ($perans as $peran) {
            $menu = MenuHelper::menuUntukPeran($peran);
            $this->assertIsArray($menu);
            $this->assertNotEmpty($menu, "Menu untuk peran {$peran} tidak boleh kosong.");

            foreach ($menu as $grup) {
                $this->assertArrayHasKey('grup', $grup);
                $this->assertArrayHasKey('item', $grup);
                $this->assertIsArray($grup['item']);

                foreach ($grup['item'] as $item) {
                    $this->assertArrayHasKey('kunci', $item);
                    $this->assertArrayHasKey('label', $item);
                    $this->assertArrayHasKey('ikon', $item);
                    $this->assertArrayHasKey('rute', $item);
                }
            }
        }
    }

    /**
     * Uji seluruh rute di dalam config/menu.php terdaftar pada router Laravel tanpa 404
     */
    public function test_seluruh_rute_menu_terdaftar_dan_dapat_diakses(): void
    {
        $perans = ['mahasiswa', 'dosen', 'admin_fakultas', 'dekan', 'wakil_dekan', 'super_admin'];

        foreach ($perans as $peran) {
            $menu = MenuHelper::menuUntukPeran($peran);

            foreach ($menu as $grup) {
                foreach ($grup['item'] as $item) {
                    $rute = $item['rute'];

                    // Abaikan trigger anchor modal
                    if ($rute === '#' || str_starts_with($rute, '#')) {
                        continue;
                    }
                    // Rute yudisium PA/Kaprodi hanya untuk aktor dengan peran/jabatan yang sesuai
                    if ($rute === 'dasbor.mahasiswa.yudisium' && $peran !== 'mahasiswa') {
                        continue;
                    }
                    if ($rute === 'dasbor.dosen.tugas.yudisium' && $peran !== 'dosen') {
                        continue;
                    }

                    $this->assertTrue(
                        Route::has($rute),
                        "Rute [{$rute}] pada menu [{$item['label']}] belum terdaftar di routes/web.php"
                    );

                    // Pastikan respons 200 OK menggunakan akun sesuai konteks perannya
                    $aktor = match ($peran) {
                        'mahasiswa' => $this->mahasiswa,
                        'dosen' => $this->dosen,
                        default => $this->superAdmin,
                    };
                    $url = route($rute);
                    $response = $this->actingAs($aktor)->get($url);
                    $response->assertStatus(200);
                }
            }
        }
    }

    /**
     * Uji kerangka dasbor menampilkan sidebar Carbon Black, logo FRS, topbar WITA, dan lonceng notifikasi
     */
    public function test_kerangka_dasbor_menampilkan_sidebar_dan_topbar_lengkap(): void
    {
        $response = $this->actingAs($this->superAdmin)->get('/dasbor');

        $response->assertStatus(200);
        $response->assertSee('FRS');
        $response->assertSee('Fakultas Rekayasa Sistem');
        $response->assertSee('Univ. Teknologi Sumbawa');
        $response->assertSee('WITA');
        $response->assertSee('Pemberitahuan');
        $response->assertSee('Profil Saya');
        $response->assertSee('Keluar');
        $response->assertSee('Fakultas Rekayasa Sistem');
        $response->assertDontSee('Versi 1.0 (Demo Lokal)');
        $response->assertDontSee('siakad.uts.ac.id');
    }

    /**
     * Uji pengalih peran menyimpan pilihan ke sesi tanpa menampilkan badge header Tampilan.
     */
    public function test_pengalih_peran_mengubah_tampilan_tanpa_badge_header(): void
    {
        // Tetapkan dosen ini sebagai Pembimbing Akademik (PA) + Dekan + Dosen agar punya 3 entri pengalih
        $peranDekan = Peran::where('kode', 'dekan')->first();
        $this->dosen->perans()->attach($peranDekan);
        $prodi = Prodi::firstOrCreate(['kode' => 'IF'], ['nama' => 'Teknik Informatika']);
        ProfilDosen::create([
            'user_id' => $this->dosen->id,
            'prodi_id' => $prodi->id,
            'nidn' => '0801010101',
            'is_pembimbing_akademik' => true,
        ]);

        // 1. Dosen mengakses dasbor
        $response = $this->actingAs($this->dosen)->get('/dasbor/dosen');
        $response->assertStatus(200);
        $response->assertDontSee('Pengalih Peran & Jabatan');
        $response->assertDontSee('Aktif Riil');
        $response->assertDontSee('Pilih peran atau jabatan untuk mengalihkan hak akses dan tampilan menu secara langsung.');
        $response->assertSee('Tugas Jabatan');

        // 2. Alihkan tampilan ke "Dosen PA"
        $postResponse = $this->actingAs($this->dosen)->post('/pengalih-peran', [
            'peran' => 'dosen',
            'tampilan' => 'Dosen PA',
        ]);
        $postResponse->assertSessionHas('tampilan_peran', 'Dosen PA');

        // 3. Akses kembali dasbor: session aktif, badge header "Tampilan: …" tidak muncul
        $responseChip = $this->actingAs($this->dosen)->get('/dasbor');
        $responseChip->assertStatus(200);
        $responseChip->assertDontSee('Tampilan: Dosen PA');
    }

    /**
     * Uji halaman notifikasi (/notifikasi) tidak memunculkan data dummy awal saat kosong dan menampilkan notifikasi nyata bila ada
     */
    public function test_halaman_notifikasi_menampilkan_daftar_dan_fitur_lengkap(): void
    {
        $response = $this->actingAs($this->superAdmin)->get('/notifikasi');

        $response->assertStatus(200);
        $response->assertSee('Pemberitahuan Sistem');
        $response->assertSee('Belum Dibaca');
        $response->assertSee('Semua Notifikasi');
        $response->assertSee('Tandai Semua Dibaca');
        $response->assertSee('Tidak Ada Pemberitahuan');

        // Verifikasi item dummy TIDAK tampil untuk akun terautentikasi saat database kosong
        $dummyNotif = DataDummyUi::daftarNotifikasi();
        $this->assertNotEmpty($dummyNotif);
        $response->assertDontSee($dummyNotif[0]['judul']);
    }

    /**
     * Uji halaman profil (/profil) menampilkan rincian data diri sesuai peran dan form kata sandi
     */
    public function test_halaman_profil_menampilkan_data_diri_dan_keamanan_akun(): void
    {
        $prodi = Prodi::firstOrCreate(['kode' => 'IF'], ['nama' => 'Teknik Informatika']);
        ProfilDosen::create([
            'user_id' => $this->dosen->id,
            'prodi_id' => $prodi->id,
            'nidn' => '0807039002',
            'no_wa' => '081234567890',
        ]);

        // Akses sebagai Dosen
        session(['peran_aktif' => 'dosen']);
        $response = $this->actingAs($this->dosen)->get('/profil');

        $response->assertStatus(200);
        $response->assertSee('Profil Pengguna');
        $response->assertSee('Rodianto, S.Kom., M.Kom');
        $response->assertSee('Nomor Induk Dosen Nasional (NIDN)');
        $response->assertSee('0807039002');
        $response->assertSee('Teknik Informatika');
        $response->assertSee('Keamanan Akun');
        $response->assertSee('Kata Sandi Saat Ini');
        $response->assertSee('Kata Sandi Baru');
        $response->assertSee('Konfirmasi Kata Sandi Baru');
        $response->assertSee('Perbarui Kata Sandi');
    }

    /**
     * Uji halaman penampung modul pengerjaan memuat informasi milestone (M2 - M7)
     */
    public function test_halaman_penampung_modul_pengerjaan_memuat_milestone_terkait(): void
    {
        // 1. Modul M3 Admin Fakultas Antrean (Kini Live pada Milestone 3)
        $respM3 = $this->actingAs($this->superAdmin)->get(route('dasbor.admin-fakultas.antrean'));
        $respM3->assertStatus(200);
        $respM3->assertSee('Antrean Verifikasi Permohonan');

        // 2. Modul M4 Inventaris Sarpras
        $respM4 = $this->actingAs($this->superAdmin)->get(route('dasbor.admin-fakultas.inventaris'));
        $respM4->assertStatus(200);
        $respM4->assertSee('Master Data Inventaris Fakultas');

        // 3. Modul M5 Laporan
        $respM5 = $this->actingAs($this->superAdmin)->get(route('dasbor.admin-fakultas.laporan'));
        $respM5->assertStatus(200);
        $respM5->assertSee('Laporan dan Ekspor Data');
        $respM5->assertSee('M5');
    }
}
