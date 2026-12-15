<?php

namespace Tests\Feature;

use App\Models\Peran;
use App\Models\User;
use App\Support\MenuHelper;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarNavigasiPersistensiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
    }

    protected function buatPenggunaDenganPeran(string $kodePeran, string $email): User
    {
        $peran = Peran::where('kode', $kodePeran)->firstOrFail();

        $user = User::create([
            'nama' => 'Pengguna '.$peran->nama,
            'email' => $email,
            'password' => bcrypt('FrsDemo#2026'),
            'status_akun' => 'aktif',
        ]);
        $user->perans()->attach($peran);

        return $user;
    }

    protected function ekstrakTokenSesiNavigasi(string $html): ?string
    {
        if (preg_match('/const CURRENT_SESSION = "([a-f0-9]+)"/', $html, $matches)) {
            return $matches[1];
        }

        return null;
    }

    public function test_semua_peran_memuat_pengelola_persistensi_navigasi_desktop_dan_mobile(): void
    {
        $daftarPeran = [
            'mahasiswa' => 'mhs.nav@uts.ac.id',
            'dosen' => 'dosen.nav@uts.ac.id',
            'admin_fakultas' => 'admin.nav@uts.ac.id',
            'dekan' => 'dekan.nav@uts.ac.id',
            'wakil_dekan' => 'wadek.nav@uts.ac.id',
            'super_admin' => 'superadmin.nav@uts.ac.id',
        ];

        foreach ($daftarPeran as $kodePeran => $email) {
            $user = $this->buatPenggunaDenganPeran($kodePeran, $email);

            $response = $this->actingAs($user)
                ->withSession(['peran_aktif' => $kodePeran])
                ->get(route('dasbor'));

            $response->assertStatus(200);
            $response->assertSee('sidebar-nav-scroll-desktop', false);
            $response->assertSee('sidebar-nav-scroll-mobile', false);
            $response->assertSee('window.FrsSidebarNav', false);
            $response->assertSee('restoreMobile', false);
            $response->assertSee('markMobileClosed', false);
            $response->assertSee('data-reset-sidebar-nav="true"', false);

            $token = $this->ekstrakTokenSesiNavigasi($response->getContent());
            $this->assertNotNull($token, "Token sesi navigasi harus tersedia untuk peran {$kodePeran}.");
            $this->assertSame(24, strlen($token));
        }
    }

    public function test_token_sesi_navigasi_tetap_sama_antar_halaman_dan_direset_saat_logout_lalu_login_ulang(): void
    {
        $user = $this->buatPenggunaDenganPeran('super_admin', 'reset.nav@uts.ac.id');

        // 1. Login pertama
        $loginPertama = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'FrsDemo#2026',
        ]);
        $loginPertama->assertRedirect(route('dasbor'));

        $halamanDasbor = $this->get(route('dasbor'));
        $halamanDasbor->assertStatus(200);
        $tokenAwal = $this->ekstrakTokenSesiNavigasi($halamanDasbor->getContent());
        $this->assertNotNull($tokenAwal);

        // 2. Pindah ke halaman lain dalam sesi login yang sama -> token TIDAK berubah
        $halamanNotifikasi = $this->get(route('notifikasi'));
        $halamanNotifikasi->assertStatus(200);
        $tokenHalamanKedua = $this->ekstrakTokenSesiNavigasi($halamanNotifikasi->getContent());
        $this->assertSame($tokenAwal, $tokenHalamanKedua);

        $halamanProfil = $this->get(route('profil'));
        $halamanProfil->assertStatus(200);
        $tokenHalamanKetiga = $this->ekstrakTokenSesiNavigasi($halamanProfil->getContent());
        $this->assertSame($tokenAwal, $tokenHalamanKetiga);

        // 3. Logout -> sesi dihancurkan
        $logout = $this->post(route('logout'));
        $logout->assertRedirect(route('beranda'));

        // 4. Login ulang -> token sesi navigasi BERUBAH sehingga posisi scroll & submenu direset
        $loginKedua = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'FrsDemo#2026',
        ]);
        $loginKedua->assertRedirect(route('dasbor'));

        $halamanSetelahLoginUlang = $this->get(route('dasbor'));
        $halamanSetelahLoginUlang->assertStatus(200);
        $tokenSetelahLoginUlang = $this->ekstrakTokenSesiNavigasi($halamanSetelahLoginUlang->getContent());
        $this->assertNotNull($tokenSetelahLoginUlang);
        $this->assertNotSame($tokenAwal, $tokenSetelahLoginUlang);
    }

    public function test_token_sesi_navigasi_tetap_sama_saat_menggunakan_pengalih_peran(): void
    {
        $user = $this->buatPenggunaDenganPeran('wakil_dekan', 'multiperan.nav@uts.ac.id');
        $peranDosen = Peran::where('kode', 'dosen')->firstOrFail();
        $user->perans()->attach($peranDosen);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'FrsDemo#2026',
        ])->assertRedirect(route('dasbor'));

        $tokenSebelumAlih = $this->ekstrakTokenSesiNavigasi($this->get(route('dasbor'))->getContent());
        $this->assertNotNull($tokenSebelumAlih);

        $this->post(route('pengalih-peran'), [
            'peran' => 'dosen',
            'tampilan' => 'Dosen',
        ])->assertRedirect(route('dasbor'));

        $tokenSetelahAlih = $this->ekstrakTokenSesiNavigasi($this->get(route('dasbor'))->getContent());
        $this->assertSame($tokenSebelumAlih, $tokenSetelahAlih);
    }

    public function test_halaman_login_membersihkan_state_navigasi_sidebar(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertSee("removeItem('frs_sidebar_scroll')", false);
        $response->assertSee("removeItem('frs_sidebar_scroll_session')", false);
        $response->assertSee("removeItem('frs_sidebar_submenus')", false);
    }

    public function test_item_submenu_dengan_rute_anchor_tetap_terdeteksi_aktif_saat_subitem_dibuka(): void
    {
        $mahasiswa = $this->buatPenggunaDenganPeran('mahasiswa', 'mhs.submenu@uts.ac.id');

        $response = $this->actingAs($mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.peminjaman-ruangan'));

        $response->assertStatus(200);

        $menuMahasiswa = MenuHelper::menuUntukPeran('mahasiswa');
        $itemPeminjaman = collect($menuMahasiswa)
            ->flatMap(fn (array $grup): array => $grup['item'])
            ->firstWhere('kunci', 'peminjaman');

        $this->assertNotNull($itemPeminjaman);
        $this->assertTrue(MenuHelper::isItemAktif($itemPeminjaman));
    }

    public function test_menu_master_data_tidak_ikut_aktif_saat_membuka_inventaris_atau_ruangan(): void
    {
        $admin = $this->buatPenggunaDenganPeran('admin_fakultas', 'admin.sarpras.nav@uts.ac.id');
        $superAdmin = $this->buatPenggunaDenganPeran('super_admin', 'super.sarpras.nav@uts.ac.id');

        $skenario = [
            ['user' => $admin, 'peran' => 'admin_fakultas'],
            ['user' => $superAdmin, 'peran' => 'super_admin'],
        ];

        foreach ($skenario as $kasus) {
            $user = $kasus['user'];
            $peran = $kasus['peran'];
            $items = collect(MenuHelper::menuUntukPeran($peran))
                ->flatMap(fn (array $grup): array => $grup['item'])
                ->keyBy('kunci');

            // 1. Membuka menu Inventaris -> hanya Inventaris aktif, Master Data tidak aktif
            $this->actingAs($user)
                ->withSession(['peran_aktif' => $peran])
                ->get(route('dasbor.super-admin.master-data.inventaris'))
                ->assertStatus(200);

            $this->assertTrue(MenuHelper::isItemAktif($items->get('inventaris')));
            $this->assertFalse(MenuHelper::isItemAktif($items->get('ruangan')));
            $this->assertFalse(MenuHelper::isItemAktif($items->get('master-data')));

            // 2. Membuka menu Ruangan -> hanya Ruangan aktif, Master Data tidak aktif
            $this->actingAs($user)
                ->withSession(['peran_aktif' => $peran])
                ->get(route('dasbor.super-admin.master-data.ruangan'))
                ->assertStatus(200);

            $this->assertTrue(MenuHelper::isItemAktif($items->get('ruangan')));
            $this->assertFalse(MenuHelper::isItemAktif($items->get('inventaris')));
            $this->assertFalse(MenuHelper::isItemAktif($items->get('master-data')));

            // 3. Membuka Master Data / Program Studi -> Master Data tetap aktif
            $this->actingAs($user)
                ->withSession(['peran_aktif' => $peran])
                ->get(route('dasbor.super-admin.master-data.prodi'))
                ->assertStatus(200);

            $this->assertTrue(MenuHelper::isItemAktif($items->get('master-data')));
            $this->assertFalse(MenuHelper::isItemAktif($items->get('inventaris')));
            $this->assertFalse(MenuHelper::isItemAktif($items->get('ruangan')));
        }
    }
}
