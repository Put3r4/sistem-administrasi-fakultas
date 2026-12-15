<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Models\AuditLog;
use App\Models\Peran;
use App\Models\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class KeamananTimeoutSesiTest extends TestCase
{
    use RefreshDatabase;

    public function test_konfigurasi_sesi_dan_env_example_sinkron_tanpa_drift(): void
    {
        $this->assertSame(10, config('session.lifetime'));
        $this->assertTrue((bool) config('session.expire_on_close'));
        $this->assertSame(5, config('frs.sesi_keamanan.idle_mahasiswa_menit'));
        $this->assertSame(10, config('frs.sesi_keamanan.idle_staf_menit'));
        $this->assertSame(60, config('frs.sesi_keamanan.peringatan_detik'));
        $this->assertSame(7, config('frs.sesi_keamanan.ingat_saya_hari'));

        $isiEnvExample = (string) file_get_contents(base_path('.env.example'));
        $this->assertStringContainsString('SESSION_LIFETIME=10', $isiEnvExample);
        $this->assertStringContainsString('SESSION_EXPIRE_ON_CLOSE=true', $isiEnvExample);
    }

    public function test_pengguna_terautentikasi_dapat_mengakses_heartbeat_sesuai_peran_dan_tamu_ditolak(): void
    {
        // Tamu via JSON ditolak 401; via browser dialihkan ke /login
        $this->getJson(route('sesi.tetap-aktif'))->assertStatus(401);
        $this->get(route('sesi.tetap-aktif'))->assertRedirect(route('login'));

        // Mahasiswa mendapat batas 5 menit
        $mahasiswa = User::factory()->mahasiswa()->create();
        $this->actingAs($mahasiswa)
            ->getJson(route('sesi.tetap-aktif'))
            ->assertOk()
            ->assertJson([
                'status' => 'alive',
                'batas_idle_menit' => 5,
                'ingat_saya' => false,
            ]);

        // Dosen mendapat batas 10 menit
        $dosen = User::factory()->dosen()->create();
        $this->actingAs($dosen)
            ->getJson(route('sesi.tetap-aktif'))
            ->assertOk()
            ->assertJson([
                'status' => 'alive',
                'batas_idle_menit' => 10,
                'ingat_saya' => false,
            ]);

        // Akun menunggu verifikasi & pimpinan dengan 2FA wajib tetap bisa mengakses heartbeat tanpa redirect paksa
        Config::set('frs.dua_faktor_wajib', true);
        $dekanBelum2fa = User::factory()->dekan()->create();
        $this->actingAs($dekanBelum2fa)
            ->getJson(route('sesi.tetap-aktif'))
            ->assertOk()
            ->assertJson([
                'status' => 'alive',
                'batas_idle_menit' => 10,
            ]);

        $pendaftarMenunggu = User::factory()->mahasiswa()->menunggu()->create();
        $this->actingAs($pendaftarMenunggu)
            ->getJson(route('sesi.tetap-aktif'))
            ->assertOk()
            ->assertJson([
                'status' => 'alive',
                'batas_idle_menit' => 5,
            ]);
    }

    public function test_server_menegakkan_idle_timeout_5_menit_untuk_mahasiswa_walau_tanpa_javascript(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create([
            'email' => 'mhs.idle@uts.ac.id',
            'password' => Hash::make('Rahasia#2026'),
        ]);

        $this->post('/login', [
            'email' => 'mhs.idle@uts.ac.id',
            'password' => 'Rahasia#2026',
        ])->assertRedirect(route('dasbor'));

        // Setelah 4 menit hening, sesi masih hidup dan aktivitas menggeser jendela 5 menit dari awal
        $this->travel(4)->minutes();
        $this->get('/dasbor')->assertOk();

        // Setelah 5 menit + 1 detik tanpa request apa pun, server wajib memutus sesi Mahasiswa
        $this->travel(301)->seconds();
        $responsHabis = $this->get('/dasbor');

        $responsHabis->assertRedirect(route('login'));
        $responsHabis->assertSessionHas('peringatan_sesi');
        $this->assertStringContainsString('5 menit', (string) session('peringatan_sesi'));
        $this->assertGuest();

        // Halaman login menampilkan peringatan sesi berakhir
        $halamanLogin = $this->get('/login');
        $halamanLogin->assertOk();
        $halamanLogin->assertSee('Sesi Telah Berakhir');
        $halamanLogin->assertSee('5 menit');

        // Tercatat di AuditLog tanpa membocorkan token/ID sesi
        $log = AuditLog::where('aksi', 'logout_timeout')
            ->where('user_id', $mahasiswa->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame('server_idle', $log->data['sumber'] ?? null);
        $this->assertSame(5, $log->data['batas_menit'] ?? null);
    }

    public function test_server_menegakkan_idle_timeout_10_menit_untuk_dosen_staf_dan_pimpinan(): void
    {
        $dosen = User::factory()->dosen()->create([
            'email' => 'dosen.idle@uts.ac.id',
            'password' => Hash::make('Rahasia#2026'),
        ]);

        $this->post('/login', [
            'email' => 'dosen.idle@uts.ac.id',
            'password' => 'Rahasia#2026',
        ])->assertRedirect(route('dasbor'));

        // Pada menit ke-6 (melewati batas 5 menit mahasiswa), sesi Dosen MASIH aktif
        $this->travel(6)->minutes();
        $this->get('/dasbor')->assertOk();
        $this->assertAuthenticatedAs($dosen);

        // Setelah 10 menit + 1 detik sejak request terakhir, sesi Dosen diputus server
        $this->travel(601)->seconds();
        $responsHabis = $this->get('/dasbor');

        $responsHabis->assertRedirect(route('login'));
        $this->assertStringContainsString('10 menit', (string) session('peringatan_sesi'));
        $this->assertGuest();
    }

    public function test_logout_otomatis_reason_timeout_via_json_mengarahkan_ke_login_dan_logout_manual_tetap_ke_beranda(): void
    {
        $admin = User::factory()->adminFakultas()->create();

        // 1. Auto-logout via fetch JSON (reason=timeout)
        $responsTimeout = $this->actingAs($admin)
            ->postJson(route('logout', ['reason' => 'timeout']), [
                'reason' => 'timeout',
                'batas_menit' => 10,
            ]);

        $responsTimeout->assertOk()
            ->assertJson([
                'status' => 'logged_out',
                'redirect' => route('login'),
            ]);
        $this->assertGuest();

        $this->get('/login')
            ->assertOk()
            ->assertSee('Sesi Telah Berakhir')
            ->assertSee('10 menit');

        $this->assertDatabaseHas('audit_log', [
            'user_id' => $admin->id,
            'aksi' => 'logout_timeout',
        ]);

        // 2. Logout manual biasa tetap mengarah ke Beranda (/) sesuai kontrak eksisting
        $responsManual = $this->actingAs($admin)->post(route('logout'));
        $responsManual->assertRedirect(route('beranda'));
        $this->assertGuest();
    }

    public function test_login_dengan_ingat_saya_mengatur_durasi_7_hari_dan_dikecualikan_dari_idle_timeout(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create([
            'email' => 'mhs.remember@uts.ac.id',
            'password' => Hash::make('Rahasia#2026'),
        ]);

        $responsLogin = $this->post('/login', [
            'email' => 'mhs.remember@uts.ac.id',
            'password' => 'Rahasia#2026',
            'remember' => '1',
        ]);

        $responsLogin->assertRedirect(route('dasbor'));
        $this->assertAuthenticatedAs($mahasiswa);
        $this->assertTrue((bool) session('remember_me_active'));

        $guard = Auth::guard('web');
        $this->assertInstanceOf(SessionGuard::class, $guard);
        $responsLogin->assertCookie($guard->getRecallerName());

        // Dasbor merender penanda data-ingat-saya="true" dan TIDAK merender dialog modal peringatan idle
        $halamanDasbor = $this->get('/dasbor');
        $halamanDasbor->assertOk();
        $halamanDasbor->assertSee('data-ingat-saya="true"', false);
        $halamanDasbor->assertDontSee('Peringatan Batas Waktu Sesi');

        // Walau hening 30 menit, middleware idle server tidak memutus sesi Ingat Saya
        $this->travel(30)->minutes();
        $this->get('/dasbor')->assertOk();
        $this->assertAuthenticatedAs($mahasiswa);
    }

    public function test_komponen_pemantau_sesi_aktif_di_dasbor_publik_dan_status_akun_saat_login(): void
    {
        // Tamu di halaman publik & login tidak memuat modal batas sesi, tetapi login menampilkan peringatan komputer umum
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Peringatan Batas Waktu Sesi');

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Peringatan Batas Waktu Sesi')
            ->assertSee('Ingat saya (7 hari)')
            ->assertSee('Jangan aktifkan')
            ->assertSee('komputer umum atau laboratorium kampus');

        // Mahasiswa login reguler memuat modal 5 menit di Dasbor & Beranda Publik
        $mahasiswa = User::factory()->mahasiswa()->create();
        $this->actingAs($mahasiswa)
            ->get('/dasbor')
            ->assertOk()
            ->assertSee('data-batas-sesi-menit="5"', false)
            ->assertSee('data-ingat-saya="false"', false)
            ->assertSee('Peringatan Batas Waktu Sesi');

        $this->actingAs($mahasiswa)
            ->get('/')
            ->assertOk()
            ->assertSee('data-batas-sesi-menit="5"', false)
            ->assertSee('Peringatan Batas Waktu Sesi');

        // Pendaftar menunggu di halaman /status-akun juga dilindungi pemantau 5 menit
        $pendaftar = User::factory()->mahasiswa()->menunggu()->create();
        $this->actingAs($pendaftar)
            ->get('/status-akun')
            ->assertOk()
            ->assertSee('data-batas-sesi-menit="5"', false)
            ->assertSee('Peringatan Batas Waktu Sesi');

        // Super Admin memuat modal 10 menit dan dapat beralih tampilan ke Mahasiswa (5 menit)
        $superAdmin = User::factory()->superAdmin()->create();
        $this->actingAs($superAdmin)
            ->get('/dasbor')
            ->assertOk()
            ->assertSee('data-batas-sesi-menit="10"', false);
    }

    public function test_halaman_autentikasi_tamu_memiliki_header_anti_cache_no_store(): void
    {
        foreach (['/login', '/register'] as $jalur) {
            $respons = $this->get($jalur);
            $respons->assertOk();

            $cacheControl = (string) $respons->headers->get('Cache-Control');
            $this->assertStringContainsString('no-store', $cacheControl);
            $this->assertStringContainsString('no-cache', $cacheControl);
            $this->assertStringContainsString('must-revalidate', $cacheControl);
            $this->assertSame('no-cache', $respons->headers->get('Pragma'));
        }
    }

    public function test_galat_419_token_mismatch_dialihkan_anggun_ke_halaman_login(): void
    {
        Route::middleware('web')->post('/_uji-simulasi-419', function (): never {
            throw new TokenMismatchException('Simulasi token CSRF kedaluwarsa.');
        });

        // Request browser biasa dialihkan ke /login dengan peringatan sesi
        $responsBrowser = $this->post('/_uji-simulasi-419', [
            '_token' => csrf_token(),
        ]);
        // Saat sesi belum punya token yang cocok, baik oleh VerifyCsrfToken maupun handler kita, wajib mengarah ke /login
        $responsBrowser->assertRedirect(route('login'));
        $responsBrowser->assertSessionHas('peringatan_sesi');

        // Request JSON mendapatkan status 419 terstruktur beserta URL redirect
        $responsJson = $this->postJson('/_uji-simulasi-419');
        $responsJson->assertStatus(419)
            ->assertJsonStructure(['message', 'redirect']);
    }

    public function test_dua_faktor_ingat_saya_dan_pengalih_multi_peran_menyesuaikan_durasi_idle(): void
    {
        // 1. Tantangan 2FA dengan Ingat Saya mengeset remember_me_active & header no-store
        $dosen2fa = User::factory()->dosen()->create([
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_recovery_codes' => encrypt(json_encode(['KODE-PEMULIHAN-1', 'KODE-PEMULIHAN-2'])),
            'two_factor_confirmed_at' => now(),
        ]);

        $halamanTantangan = $this->withSession([
            'login.id' => $dosen2fa->id,
            'login.remember' => true,
        ])->get(route('two-factor.login'));

        $halamanTantangan->assertOk();
        $this->assertStringContainsString('no-store', (string) $halamanTantangan->headers->get('Cache-Control'));

        $respons2fa = $this->withSession([
            'login.id' => $dosen2fa->id,
            'login.remember' => true,
        ])->post(route('two-factor.login.store'), [
            'recovery_code' => 'KODE-PEMULIHAN-1',
        ]);

        $respons2fa->assertRedirect(route('dasbor'));
        $this->assertAuthenticatedAs($dosen2fa);
        $this->assertTrue((bool) session('remember_me_active'));

        $this->post(route('logout'));

        // 2. Pengguna multi-peran (Dosen + Mahasiswa) mengikuti peran aktif yang dipilih
        $peranMhs = Peran::firstOrCreate(
            ['kode' => PeranKode::Mahasiswa->value],
            ['nama' => PeranKode::Mahasiswa->label()]
        );
        $multiPeran = User::factory()->dosen()->create();
        $multiPeran->perans()->syncWithoutDetaching([$peranMhs->id]);

        $this->actingAs($multiPeran)
            ->withSession(['peran_aktif' => 'dosen'])
            ->getJson(route('sesi.tetap-aktif'))
            ->assertOk()
            ->assertJson(['batas_idle_menit' => 10]);

        $this->actingAs($multiPeran)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->getJson(route('sesi.tetap-aktif'))
            ->assertOk()
            ->assertJson(['batas_idle_menit' => 5]);
    }

    public function test_endpoint_penyegar_token_csrf_membuat_login_berhasil_pada_percobaan_pertama_dan_halaman_auth_memasangnya(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create([
            'email' => 'mhs.segar@uts.ac.id',
            'password' => Hash::make('Rahasia#2026'),
        ]);

        // Halaman login & register memasang atribut penyegar CSRF otomatis
        foreach (['/login', '/register'] as $jalur) {
            $this->get($jalur)
                ->assertOk()
                ->assertSee('data-segar-csrf="true"', false)
                ->assertSee('data-csrf-url="'.route('sesi.token-csrf').'"', false);
        }

        // Endpoint penyegar CSRF mengembalikan token segar dengan header anti-cache
        $responsToken = $this->getJson(route('sesi.token-csrf'));
        $responsToken->assertOk()
            ->assertJsonStructure(['token']);

        $cacheControl = (string) $responsToken->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertSame('no-cache', $responsToken->headers->get('Pragma'));

        $tokenSegar = (string) $responsToken->json('token');
        $this->assertNotSame('', $tokenSegar);

        // Login langsung berhasil pada percobaan pertama menggunakan token segar tersebut
        $this->post('/login', [
            '_token' => $tokenSegar,
            'email' => 'mhs.segar@uts.ac.id',
            'password' => 'Rahasia#2026',
        ])->assertRedirect(route('dasbor'));

        $this->assertAuthenticatedAs($mahasiswa);
    }

    public function test_fallback_419_pada_post_login_mempertahankan_email_tanpa_membocorkan_kata_sandi(): void
    {
        $this->get('/login')->assertOk();

        // Simulasikan TokenMismatchException yang terjadi langsung pada POST /login
        Route::middleware('web')->post('/login', function (): never {
            throw new TokenMismatchException('Simulasi token CSRF basi saat submit login.');
        });

        $respons419 = $this->post('/login', [
            '_token' => 'token-lama-yang-sudah-kedaluwarsa',
            'email' => 'pengguna@uts.ac.id',
            'password' => 'Rahasia#2026',
            'remember' => '1',
        ]);

        $respons419->assertRedirect(route('login'))
            ->assertSessionHas('peringatan_sesi');

        $this->assertSame('pengguna@uts.ac.id', session('_old_input.email'));
        $this->assertSame('1', session('_old_input.remember'));
        $this->assertNull(session('_old_input.password'));
    }
}
