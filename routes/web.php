<?php

use App\Http\Controllers\AntreanVerifikasiController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LupaKataSandiController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\StatusAkunController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\BerkasController;
use App\Http\Controllers\DokumenController;
use App\Http\Controllers\HalamanStatisController;
use App\Http\Controllers\InventarisPublikController;
use App\Http\Controllers\JabatanDosenController;
use App\Http\Controllers\KetersediaanRuanganController;
use App\Http\Controllers\KontakPublikController;
use App\Http\Controllers\KontenBerandaController;
use App\Http\Controllers\LaboratoriumKalabController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MasterData\InventarisController;
use App\Http\Controllers\MasterData\KategoriInventarisController;
use App\Http\Controllers\MasterData\KelengkapanInventarisController;
use App\Http\Controllers\MasterData\MasterDataOverviewController;
use App\Http\Controllers\MasterData\OrmawaController;
use App\Http\Controllers\MasterData\ProdiController;
use App\Http\Controllers\MasterData\RuanganController;
use App\Http\Controllers\MasterData\TagihanMasterController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PemantauanPeminjamanController;
use App\Http\Controllers\PembayaranAdminController;
use App\Http\Controllers\PeminjamanInventarisPemohonController;
use App\Http\Controllers\PeminjamanRuanganPemohonController;
use App\Http\Controllers\PengajuanMahasiswaController;
use App\Http\Controllers\PeriodeAkademikController;
use App\Http\Controllers\PerubahanDataAdminController;
use App\Http\Controllers\PerubahanDataController;
use App\Http\Controllers\PrestasiMahasiswaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RelasiAkademikController;
use App\Http\Controllers\SarprasAdminController;
use App\Http\Controllers\SuperAdmin\CutiAkademikController;
use App\Http\Controllers\SuperAdmin\KelolaAkunController;
use App\Http\Controllers\SuperAdmin\PengaturanSistemController;
use App\Http\Controllers\SuperAdmin\VerifikasiAkunController;
use App\Http\Controllers\TagihanAdminController;
use App\Http\Controllers\TagihanMahasiswaController;
use App\Http\Controllers\TugasJabatanDosenController;
use App\Http\Controllers\VerifikasiPublikController;
use App\Http\Controllers\VerifikasiTagihanController;
use App\Http\Controllers\WebPushController;
use App\Http\Controllers\YudisiumController;
use App\Http\Controllers\YudisiumMahasiswaController;
use App\Http\Controllers\YudisiumVerifikasiController;
use App\Models\HalamanStatis;
use App\Models\KontenBeranda;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Support\MenuHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Rute Publik Fakultas Rekayasa Sistem (Tahap 2)
|--------------------------------------------------------------------------
*/

// Beranda Utama Fakultas
Route::get('/', function () {
    return view('beranda.index');
})->name('beranda');

// Detail Berita & Pengumuman Publik (M7-2)
Route::get('/berita/{slug}', function (string $slug) {
    $konten = KontenBeranda::with('penulis')
        ->where('slug', $slug)
        ->firstOrFail();

    $user = auth()->user();
    $adalahStaf = $user && ($user->memilikiPeran('super-admin') || $user->memilikiPeran('admin-fakultas'));

    if (! $konten->isTayang() && ! $adalahStaf) {
        abort(404);
    }

    $beritaTerkait = KontenBeranda::tayang()
        ->where('id', '!=', $konten->id)
        ->orderByDesc('diterbitkan_pada')
        ->take(4)
        ->get();

    return view('beranda.berita-detail', compact('konten', 'beritaTerkait'));
})->name('beranda.berita.detail');

// Tentang Fakultas (Visi, Misi, Tujuan & Bagan Struktur Organisasi)
Route::get('/tentang', function () {
    $halamanStatis = Schema::hasTable('halaman_statis')
        ? HalamanStatis::whereIn('slug', ['visi-misi', 'struktur-organisasi'])->get()->keyBy('slug')
        : collect();

    return view('beranda.tentang', [
        'halamanVisiMisi' => $halamanStatis->get('visi-misi'),
        'halamanStruktur' => $halamanStatis->get('struktur-organisasi'),
    ]);
})->name('tentang');

// Katalog 13 Layanan Terpadu FRS
Route::get('/layanan', [PengajuanMahasiswaController::class, 'katalog'])->name('layanan');
Route::get('/layanan/{layanan:slug}/pratinjau-template', [PengajuanMahasiswaController::class, 'pratinjauTemplate'])->name('layanan.pratinjau-template');
Route::get('/layanan/persyaratan/{persyaratan}/template', [PengajuanMahasiswaController::class, 'unduhTemplate'])->name('layanan.template-unduh')->middleware('auth');
Route::post('/layanan/persyaratan/{persyaratan}/template', [PengajuanMahasiswaController::class, 'unduhTemplateDinamis'])->name('layanan.template-unduh.dinamis')->middleware(['auth', 'throttle:60,1']);
Route::get('/layanan/persyaratan/{persyaratan}/template/lihat', [PengajuanMahasiswaController::class, 'lihatTemplate'])->name('layanan.template-lihat')->middleware('auth');
Route::post('/layanan/persyaratan/{persyaratan}/template/lihat', [PengajuanMahasiswaController::class, 'lihatTemplateDinamis'])->name('layanan.template-lihat.dinamis')->middleware(['auth', 'throttle:60,1']);
Route::get('/layanan/persyaratan/{persyaratan}/template/lihat/{token}', [PengajuanMahasiswaController::class, 'tampilTemplateDinamis'])
    ->where('token', '[A-Za-z0-9]{20,80}')
    ->name('layanan.template-lihat.tampil')
    ->middleware('auth');

// Kalender Akademik Resmi FRS UTS
Route::get('/kalender-akademik', function () {
    $periodeAktif = null;
    $agendaList = collect();

    if (Schema::hasTable('periode_akademik')) {
        $periodeAktif = PeriodeAkademik::aktif();
        if ($periodeAktif && Schema::hasTable('agenda_kalender')) {
            $agendaList = $periodeAktif->agenda()->orderBy('tanggal_mulai')->get();
        }
    }

    return view('beranda.kalender', [
        'periodeAktif' => $periodeAktif,
        'agendaList' => $agendaList,
    ]);
})->name('kalender-akademik');

Route::get('/kalender-akademik/unduh-sk', function () {
    $path = base_path('2026-026-SK Kalender Akademik Ganjil 2026-2027.pdf');
    if (! file_exists($path)) {
        abort(404, 'Dokumen SK Kalender Akademik tidak ditemukan.');
    }

    return response()->download($path, 'SK_Kalender_Akademik_Ganjil_2026_2027_FRS_UTS.pdf', [
        'Content-Type' => 'application/pdf',
    ]);
})->name('kalender-akademik.unduh-sk');

// Peminjaman Ruangan Seminar & Laboratorium Komputer
Route::get('/peminjaman-ruangan', function () {
    return view('beranda.ruangan');
})->name('peminjaman-ruangan');

// Endpoint API JSON Ketersediaan Ruangan (Jadwal Terisi & Kalender)
Route::get('/peminjaman-ruangan/ketersediaan', [KetersediaanRuanganController::class, 'index'])
    ->name('peminjaman-ruangan.ketersediaan')
    ->middleware('throttle:60,1');

// Pusat Kontak, Alamat & Saluran Bantuan Tata Usaha FRS
Route::get('/kontak', [KontakPublikController::class, 'index'])->name('kontak');
Route::post('/kontak', [KontakPublikController::class, 'kirim'])
    ->name('kontak.kirim')
    ->middleware('throttle:10,1');

// Verifikasi Keabsahan Dokumen Resmi Ber-QR Code Publik (Milestone 3 Live Engine)
Route::get('/verifikasi/{token?}', [VerifikasiPublikController::class, 'index'])
    ->name('verifikasi')
    ->middleware('throttle:60,1');

Route::post('/verifikasi/cek-berkas', [VerifikasiPublikController::class, 'cekBerkas'])
    ->name('verifikasi.cek-berkas')
    ->middleware('throttle:30,1');

// Detail inventaris dari scan QR (terbatas hanya Admin Fakultas, Super Admin, Dekan, Wakil Dekan)
Route::get('/inventaris/{token}', [InventarisPublikController::class, 'tunjukkan'])
    ->name('inventaris.publik')
    ->where('token', '[A-Za-z0-9]{32}')
    ->middleware(['auth', 'akun.aktif', 'throttle:60,1']);

/*
|--------------------------------------------------------------------------
| Rute Autentikasi Masuk, Keluar, dan Registrasi (Tahap 3)
|--------------------------------------------------------------------------
*/

// Masuk (Login)
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);

// Lupa / Reset Kata Sandi (email terdaftar)
Route::middleware('guest')->group(function () {
    Route::get('/lupa-kata-sandi', [LupaKataSandiController::class, 'tampilkanFormPermintaan'])
        ->name('password.request');
    Route::post('/lupa-kata-sandi', [LupaKataSandiController::class, 'kirimTautan'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reset-kata-sandi/{token}', [LupaKataSandiController::class, 'tampilkanFormReset'])
        ->name('password.reset');
    Route::post('/reset-kata-sandi', [LupaKataSandiController::class, 'reset'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

// Keluar (Logout) & Heartbeat Keamanan Sesi
Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('throttle:60,1')
    ->name('logout');

Route::get('/sesi/tetap-aktif', [LoginController::class, 'tetapAktif'])
    ->middleware(['auth', 'throttle:60,1'])
    ->name('sesi.tetap-aktif');

Route::get('/sesi/token-csrf', [LoginController::class, 'tokenCsrf'])
    ->middleware('throttle:60,1')
    ->name('sesi.token-csrf');

// Tantangan Autentikasi Dua Langkah (2FA / TOTP)
Route::get('/two-factor-challenge', [TwoFactorController::class, 'showChallenge'])->name('two-factor.login');
Route::post('/two-factor-challenge', [TwoFactorController::class, 'verifyChallenge'])->name('two-factor.login.store');

// Pendaftaran Akun Baru (Register) - Dua Langkah dengan x-stepper
Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [RegisterController::class, 'register'])->name('register.submit');

// Halaman Status Akun (?contoh=menunggu|ditolak|nonaktif)
Route::get('/status-akun', [StatusAkunController::class, 'show'])->name('status-akun');
Route::post('/status-akun/perbaiki', [StatusAkunController::class, 'perbaiki'])->middleware('auth')->name('status-akun.perbaiki');
Route::post('/status-akun/ganti-berkas', [StatusAkunController::class, 'gantiBerkas'])->middleware('auth')->name('status-akun.ganti-berkas');

// Unduh / Pratinjau Berkas Aman (Privat) dengan BerkasPolicy
Route::get('/berkas/{berkas}/lihat', [BerkasController::class, 'lihat'])->middleware('auth')->name('berkas.lihat');
Route::get('/berkas/{berkas}/unduh', [BerkasController::class, 'unduh'])->middleware(['auth', 'akun.aktif'])->name('berkas.unduh');
Route::post('/berkas/unggah/{persyaratan}/{pengajuan?}', [BerkasController::class, 'unggah'])->middleware(['auth', 'akun.aktif'])->name('berkas.unggah');
Route::delete('/berkas/{berkas}', [BerkasController::class, 'hapus'])->middleware(['auth', 'akun.aktif'])->name('berkas.hapus');
Route::get('/pengajuan/{pengajuan}/berkas/{persyaratan}/riwayat', [BerkasController::class, 'riwayatVersi'])->middleware(['auth', 'akun.aktif'])->name('berkas.riwayat');

/*
|--------------------------------------------------------------------------
| Mode Pratinjau Peran (Tahap 5)
|
| Memungkinkan Super Admin memeriksa tampilan antarmuka keenam peran
| pada lingkungan lokal/pengujian saja.
|--------------------------------------------------------------------------
*/
Route::get('/pratinjau/{peran}', function (string $peran) {
    if (! app()->environment(['local', 'testing'])) {
        abort(403, 'Mode pratinjau peran dinonaktifkan di lingkungan production.');
    }

    $user = auth()->user();
    if (! $user || ! $user->aksesAktif() || (! $user->perans()->where('kode', 'super_admin')->exists() && $user->email !== config('frs.superadmin.email', 'superadmin@frs.test'))) {
        abort(403, 'Akses ditolak. Mode pratinjau peran hanya diizinkan untuk akun Super Admin aktif.');
    }

    $peta = [
        'super-admin' => ['folder' => 'super-admin', 'kode' => 'super_admin', 'nama' => 'Super Admin'],
        'super_admin' => ['folder' => 'super-admin', 'kode' => 'super_admin', 'nama' => 'Super Admin'],
        'admin-fakultas' => ['folder' => 'admin-fakultas', 'kode' => 'admin_fakultas', 'nama' => 'Admin Fakultas'],
        'admin_fakultas' => ['folder' => 'admin-fakultas', 'kode' => 'admin_fakultas', 'nama' => 'Admin Fakultas'],
        'mahasiswa' => ['folder' => 'mahasiswa', 'kode' => 'mahasiswa', 'nama' => 'Mahasiswa'],
        'dosen' => ['folder' => 'dosen', 'kode' => 'dosen', 'nama' => 'Dosen'],
        'dekan' => ['folder' => 'dekan', 'kode' => 'dekan', 'nama' => 'Dekan'],
        'wakil-dekan' => ['folder' => 'wakil-dekan', 'kode' => 'wakil_dekan', 'nama' => 'Wakil Dekan'],
        'wakil_dekan' => ['folder' => 'wakil-dekan', 'kode' => 'wakil_dekan', 'nama' => 'Wakil Dekan'],
    ];

    $slug = strtolower($peran);
    if (! isset($peta[$slug])) {
        abort(404, "Peran pratinjau [{$peran}] tidak ditemukan.");
    }

    $info = $peta[$slug];
    session([
        'peran_aktif' => $info['kode'],
        'tampilan_peran' => $info['nama'],
        'mode_pratinjau' => true,
    ]);

    return view("dasbor.{$info['folder']}.index", [
        'isPratinjau' => true,
        'peranPratinjau' => $info['kode'],
    ]);
})->name('pratinjau.peran');

/*
|--------------------------------------------------------------------------
| Dasbor Administrasi Utama & Halaman Bersama (Tahap 4)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'akun.aktif'])->group(function () {
    // Dasbor Utama Berdasarkan Peran Aktif
    Route::get('/dasbor', function () {
        $peranKode = MenuHelper::peranAktif();
        $peranFolder = match ($peranKode) {
            'super_admin', 'super-admin' => 'super-admin',
            'admin_fakultas', 'admin-fakultas' => 'admin-fakultas',
            'mahasiswa' => 'mahasiswa',
            'dosen' => 'dosen',
            'dekan' => 'dekan',
            'wakil_dekan', 'wakil-dekan' => 'wakil-dekan',
            default => 'super-admin',
        };

        return view("dasbor.{$peranFolder}.index");
    })->name('dasbor');

    // Halaman Pemberitahuan Sistem (/notifikasi) & Langganan Web Push (Opt-in)
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi');
    Route::post('/notifikasi/{id}/baca', [NotifikasiController::class, 'tandaiDibaca'])->name('notifikasi.baca');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'tandaiSemuaDibaca'])->name('notifikasi.baca-semua');
    Route::get('/notifikasi/push/konfigurasi', [WebPushController::class, 'konfigurasi'])->name('notifikasi.push.konfigurasi');
    Route::post('/notifikasi/push/langganan', [WebPushController::class, 'simpan'])
        ->middleware('throttle:20,1')
        ->name('notifikasi.push.simpan');
    Route::delete('/notifikasi/push/langganan', [WebPushController::class, 'hapus'])
        ->middleware('throttle:20,1')
        ->name('notifikasi.push.hapus');

    // Menu Pengumuman Terpadu (Semua Peran: Lihat; Super Admin, Admin Fak, Dekan, Wadek: Lihat + Buat/Kelola)
    Route::get('/dasbor/pengumuman', [KontenBerandaController::class, 'index'])->name('dasbor.pengumuman.index');
    Route::get('/dasbor/pengumuman/buat', [KontenBerandaController::class, 'create'])->name('dasbor.pengumuman.create');
    Route::post('/dasbor/pengumuman', [KontenBerandaController::class, 'store'])->name('dasbor.pengumuman.store');
    Route::get('/dasbor/pengumuman/{konten}/sunting', [KontenBerandaController::class, 'edit'])->name('dasbor.pengumuman.edit');
    Route::put('/dasbor/pengumuman/{konten}', [KontenBerandaController::class, 'update'])->name('dasbor.pengumuman.update');
    Route::post('/dasbor/pengumuman/{konten}/terbitkan', [KontenBerandaController::class, 'terbitkan'])->name('dasbor.pengumuman.terbitkan');
    Route::delete('/dasbor/pengumuman/{konten}', [KontenBerandaController::class, 'destroy'])->name('dasbor.pengumuman.destroy');
    Route::post('/dasbor/pengumuman/{konten}/sematkan', [KontenBerandaController::class, 'toggleSematkan'])->name('dasbor.pengumuman.sematkan');
    Route::get('/dasbor/pengumuman/{konten}/lampiran', [KontenBerandaController::class, 'lampiran'])->name('dasbor.pengumuman.lampiran');
    Route::get('/dasbor/pengumuman/{konten}', [KontenBerandaController::class, 'show'])->name('dasbor.pengumuman.show');

    // Halaman Profil Pengguna & Keamanan Akun (/profil)
    Route::middleware('auth')->group(function () {
        Route::get('/profil', [ProfileController::class, 'show'])->name('profil');
        Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');
        Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profil.password');
        Route::post('/profil/ktm', [ProfileController::class, 'unggahKtm'])->name('profil.ktm.unggah');

        // Permohonan perubahan data identitas (wajib disetujui Admin Fakultas atau Super Admin)
        Route::post('/profil/perubahan-data', [PerubahanDataController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('profil.perubahan-data.store');
        Route::post('/profil/perubahan-data/{permohonan}/batal', [PerubahanDataController::class, 'batal'])
            ->name('profil.perubahan-data.batal');
    });

    // Antrean Permohonan Perubahan Data Identitas (Admin Fakultas & Super Admin)
    Route::middleware(['auth', 'can:lihat-antrean-perubahan-data'])->group(function () {
        Route::get('/dasbor/perubahan-data', [PerubahanDataAdminController::class, 'index'])->name('dasbor.perubahan-data');
        Route::get('/dasbor/perubahan-data/{permohonan}', [PerubahanDataAdminController::class, 'show'])->name('dasbor.perubahan-data.show');
        Route::post('/dasbor/perubahan-data/{permohonan}/setujui', [PerubahanDataAdminController::class, 'setujui'])->name('dasbor.perubahan-data.setujui');
        Route::post('/dasbor/perubahan-data/{permohonan}/tolak', [PerubahanDataAdminController::class, 'tolak'])->name('dasbor.perubahan-data.tolak');
    });

    // Pengalih Peran & Jabatan (Mengubah peran & hak akses aktif secara riil)
    Route::post('/pengalih-peran', function (Request $request) {
        $user = Auth::user();
        if (! $user) {
            abort(403, 'Akses tidak diizinkan. Silakan masuk terlebih dahulu.');
        }

        $tampilan = $request->input('tampilan', 'Semua Jabatan');
        $peran = $request->input('peran');

        if (! MenuHelper::validasiTampilan($user, $tampilan)) {
            abort(403, 'Anda tidak memiliki hak untuk beralih ke tampilan atau peran ini.');
        }

        $peranLama = MenuHelper::peranAktif();
        $daftarEntri = MenuHelper::daftarEntriPengalih($user);
        $entriDipilih = collect($daftarEntri)->firstWhere('tampilan', $tampilan);
        $peranFinal = $entriDipilih['peran'] ?? $peran ?? $peranLama;

        session()->forget('mode_pratinjau');
        session([
            'peran_aktif' => $peranFinal,
            'tampilan_peran' => $tampilan,
        ]);

        if ($peranLama !== $peranFinal) {
            return redirect()->route('dasbor')->with('status', "Peran aktif berhasil dialihkan ke: {$tampilan}");
        }

        return back()->with('status', "Peran aktif berhasil dialihkan ke: {$tampilan}");
    })->name('pengalih-peran');

    Route::get('/pengalih-peran', function (Request $request) {
        $user = Auth::user();
        if (! $user) {
            abort(403, 'Akses tidak diizinkan. Silakan masuk terlebih dahulu.');
        }

        $tampilan = $request->query('tampilan', 'Semua Jabatan');
        $peran = $request->query('peran');

        if (! MenuHelper::validasiTampilan($user, $tampilan)) {
            abort(403, 'Anda tidak memiliki hak untuk beralih ke tampilan atau peran ini.');
        }

        $daftarEntri = MenuHelper::daftarEntriPengalih($user);
        $entriDipilih = collect($daftarEntri)->firstWhere('tampilan', $tampilan);
        $peranFinal = $entriDipilih['peran'] ?? $peran ?? MenuHelper::peranAktif();

        session()->forget('mode_pratinjau');
        session([
            'peran_aktif' => $peranFinal,
            'tampilan_peran' => $tampilan,
        ]);

        return redirect()->route('dasbor')->with('status', "Peran aktif berhasil dialihkan ke: {$tampilan}");
    });

    // Shortcut Rute Dasbor Per Peran Spesifik (Wajib sesuai peran yang dimiliki akun di DB)
    Route::get('/dasbor/mahasiswa', function () {
        abort_unless(Auth::user()?->punyaPeranDiDb('mahasiswa'), 403, 'Anda tidak memiliki peran Mahasiswa.');
        session()->forget('mode_pratinjau');
        session(['peran_aktif' => 'mahasiswa', 'tampilan_peran' => 'Mahasiswa']);

        return view('dasbor.index');
    })->name('dasbor.mahasiswa');

    Route::get('/dasbor/dosen', function () {
        abort_unless(Auth::user()?->punyaPeranDiDb('dosen'), 403, 'Anda tidak memiliki peran Dosen.');
        session()->forget('mode_pratinjau');
        session(['peran_aktif' => 'dosen', 'tampilan_peran' => 'Semua Jabatan']);

        return view('dasbor.index');
    })->name('dasbor.dosen');

    Route::get('/dasbor/admin-fakultas', function () {
        abort_unless(Auth::user()?->punyaPeranDiDb('admin_fakultas'), 403, 'Anda tidak memiliki peran Admin Fakultas.');
        session()->forget('mode_pratinjau');
        session(['peran_aktif' => 'admin_fakultas', 'tampilan_peran' => 'Admin Fakultas']);

        return view('dasbor.index');
    })->name('dasbor.admin-fakultas');

    Route::get('/dasbor/dekan', function () {
        abort_unless(Auth::user()?->punyaPeranDiDb('dekan'), 403, 'Anda tidak memiliki peran Dekan.');
        session()->forget('mode_pratinjau');
        session(['peran_aktif' => 'dekan', 'tampilan_peran' => 'Dekan']);

        return view('dasbor.index');
    })->name('dasbor.dekan');

    Route::get('/dasbor/wakil-dekan', function () {
        abort_unless(Auth::user()?->punyaPeranDiDb('wakil_dekan'), 403, 'Anda tidak memiliki peran Wakil Dekan.');
        session()->forget('mode_pratinjau');
        session(['peran_aktif' => 'wakil_dekan', 'tampilan_peran' => 'Wakil Dekan']);

        return view('dasbor.index');
    })->name('dasbor.wakil-dekan');

    Route::get('/dasbor/super-admin', function () {
        abort_unless(Auth::user()?->punyaPeranDiDb('super_admin'), 403, 'Anda tidak memiliki peran Super Admin.');
        session()->forget('mode_pratinjau');
        session(['peran_aktif' => 'super_admin', 'tampilan_peran' => 'Super Admin']);

        return view('dasbor.index');
    })->name('dasbor.super-admin');

    /*
    |--------------------------------------------------------------------------
    | Rute Menu Dasbor Terintegrasi
    |--------------------------------------------------------------------------
    */

    // Menu Mahasiswa (Milestone 3 Live Engine)
    Route::get('/dasbor/mahasiswa/layanan-saya', [PengajuanMahasiswaController::class, 'index'])->name('dasbor.mahasiswa.layanan-saya');
    Route::get('/dasbor/mahasiswa/ajukan', [PengajuanMahasiswaController::class, 'katalog'])->name('dasbor.mahasiswa.ajukan');
    Route::get('/dasbor/mahasiswa/ajukan/{layanan:slug}', [PengajuanMahasiswaController::class, 'buat'])->name('dasbor.mahasiswa.ajukan.buat');
    // GET eksplisit agar /pratinjau tidak tertangkap rute edit {pengajuan} sebagai HTML 404 di tab PDF.
    Route::get('/dasbor/mahasiswa/ajukan/{layanan:slug}/pratinjau', [PengajuanMahasiswaController::class, 'pratinjauIsianHanyaPost']);
    Route::post('/dasbor/mahasiswa/ajukan/{layanan:slug}/pratinjau', [PengajuanMahasiswaController::class, 'pratinjauIsian'])->name('dasbor.mahasiswa.ajukan.pratinjau');
    Route::get('/dasbor/mahasiswa/ajukan/{layanan:slug}/pratinjau/{token}', [PengajuanMahasiswaController::class, 'tampilPratinjauIsian'])
        ->where('token', '[A-Za-z0-9]{20,80}')
        ->name('dasbor.mahasiswa.ajukan.pratinjau.tampil');
    Route::get('/dasbor/mahasiswa/ajukan/{layanan:slug}/{pengajuan}', [PengajuanMahasiswaController::class, 'buat'])->name('dasbor.mahasiswa.ajukan.edit');
    Route::post('/dasbor/mahasiswa/ajukan/{layanan:slug}/draf/{pengajuan?}', [PengajuanMahasiswaController::class, 'simpanDraf'])->name('dasbor.mahasiswa.ajukan.draf');
    Route::post('/dasbor/mahasiswa/ajukan/{layanan:slug}/kirim/{pengajuan?}', [PengajuanMahasiswaController::class, 'ajukan'])->name('dasbor.mahasiswa.ajukan.kirim');
    Route::get('/dasbor/mahasiswa/yudisium', [YudisiumMahasiswaController::class, 'index'])->name('dasbor.mahasiswa.yudisium');
    Route::post('/dasbor/mahasiswa/yudisium/kirim-ke-pa', [YudisiumMahasiswaController::class, 'kirimKePa'])->name('dasbor.mahasiswa.yudisium.kirim');
    Route::get('/dasbor/mahasiswa/yudisium/{pengajuan}/unduh-surat-persetujuan', [YudisiumMahasiswaController::class, 'unduhSuratPersetujuan'])->name('dasbor.mahasiswa.yudisium.unduh-surat');
    Route::get('/dasbor/mahasiswa/yudisium/{pengajuan}/unduh-form-persetujuan', fn (Pengajuan $pengajuan) => redirect()->route('dasbor.mahasiswa.yudisium.unduh-surat', $pengajuan))->name('dasbor.mahasiswa.yudisium.unduh-form');
    Route::post('/dasbor/mahasiswa/yudisium/{pengajuan}/pilih-turnitin', [YudisiumMahasiswaController::class, 'pilihTurnitin'])->name('dasbor.mahasiswa.yudisium.pilih-turnitin');
    Route::get('/dasbor/mahasiswa/pengajuan/{pengajuan}', [PengajuanMahasiswaController::class, 'show'])->name('dasbor.mahasiswa.pengajuan.show');
    Route::post('/dasbor/mahasiswa/pengajuan/{pengajuan}/batalkan', [PengajuanMahasiswaController::class, 'batalkan'])->name('dasbor.mahasiswa.pengajuan.batalkan');
    Route::post('/dasbor/mahasiswa/pengajuan/{pengajuan}/kirim-revisi', [PengajuanMahasiswaController::class, 'kirimRevisi'])->name('dasbor.mahasiswa.pengajuan.kirim-revisi');
    Route::post('/dasbor/mahasiswa/pengajuan/{pengajuan}/kirim-persetujuan', [PengajuanMahasiswaController::class, 'kirimPersetujuan'])->name('dasbor.mahasiswa.pengajuan.kirim-persetujuan');
    Route::post('/dasbor/mahasiswa/pengajuan/{pengajuan}/ajukan-ulang', [PengajuanMahasiswaController::class, 'ajukanUlang'])->name('dasbor.mahasiswa.pengajuan.ajukan-ulang');

    Route::get('/dasbor/mahasiswa/dokumen', [DokumenController::class, 'indexMahasiswa'])->name('dasbor.mahasiswa.dokumen');

    // Peminjaman Ruangan & Inventaris Mahasiswa (Milestone 4 & 6: Pintu Terpadu)
    Route::get('/dasbor/mahasiswa/peminjaman', function () {
        return view('dasbor.pemohon.peminjaman-terpadu');
    })->name('dasbor.mahasiswa.peminjaman');

    Route::get('/dasbor/mahasiswa/peminjaman-ruangan', [PeminjamanRuanganPemohonController::class, 'index'])->name('dasbor.mahasiswa.peminjaman-ruangan');
    Route::post('/dasbor/mahasiswa/peminjaman-ruangan', [PeminjamanRuanganPemohonController::class, 'store'])->name('dasbor.mahasiswa.peminjaman-ruangan.store');
    Route::get('/dasbor/mahasiswa/peminjaman-ruangan/{peminjaman}', [PeminjamanRuanganPemohonController::class, 'show'])->name('dasbor.mahasiswa.peminjaman-ruangan.show');
    Route::post('/dasbor/mahasiswa/peminjaman-ruangan/{peminjaman}/batalkan', [PeminjamanRuanganPemohonController::class, 'batalkan'])->name('dasbor.mahasiswa.peminjaman-ruangan.batalkan');
    Route::post('/dasbor/mahasiswa/peminjaman-ruangan/{peminjaman}/kirim-ulang', [PeminjamanRuanganPemohonController::class, 'kirimUlang'])->name('dasbor.mahasiswa.peminjaman-ruangan.kirim-ulang');
    Route::post('/dasbor/mahasiswa/peminjaman-ruangan/{peminjaman}/selfie-selesai', [PeminjamanRuanganPemohonController::class, 'selfieSelesai'])->name('dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai');
    Route::post('/dasbor/mahasiswa/peminjaman-ruangan/{peminjaman}/selfie-selesai/batal', [PeminjamanRuanganPemohonController::class, 'batalSelfieSelesai'])->name('dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai.batal');

    Route::get('/dasbor/mahasiswa/peminjaman-inventaris', [PeminjamanInventarisPemohonController::class, 'index'])->name('dasbor.mahasiswa.peminjaman-inventaris');
    Route::post('/dasbor/mahasiswa/peminjaman-inventaris', [PeminjamanInventarisPemohonController::class, 'store'])->name('dasbor.mahasiswa.peminjaman-inventaris.store');
    Route::get('/dasbor/mahasiswa/peminjaman-inventaris/{peminjaman}', [PeminjamanInventarisPemohonController::class, 'show'])->name('dasbor.mahasiswa.peminjaman-inventaris.show');
    Route::post('/dasbor/mahasiswa/peminjaman-inventaris/{peminjaman}/batalkan', [PeminjamanInventarisPemohonController::class, 'batalkan'])->name('dasbor.mahasiswa.peminjaman-inventaris.batalkan');
    Route::post('/dasbor/mahasiswa/peminjaman-inventaris/{peminjaman}/kirim-ulang', [PeminjamanInventarisPemohonController::class, 'kirimUlang'])->name('dasbor.mahasiswa.peminjaman-inventaris.kirim-ulang');
    Route::post('/dasbor/mahasiswa/peminjaman-inventaris/{peminjaman}/selfie-mulai', [PeminjamanInventarisPemohonController::class, 'selfieMulai'])->name('dasbor.mahasiswa.peminjaman-inventaris.selfie-mulai');
    Route::post('/dasbor/mahasiswa/peminjaman-inventaris/{peminjaman}/selfie-selesai', [PeminjamanInventarisPemohonController::class, 'selfieKembali'])->name('dasbor.mahasiswa.peminjaman-inventaris.selfie-selesai');

    // Modul Prestasi Mahasiswa (Milestone 7: Layanan 19 Input-Only)
    Route::get('/dasbor/mahasiswa/prestasi', [PrestasiMahasiswaController::class, 'indexMahasiswa'])->name('dasbor.mahasiswa.prestasi');
    Route::get('/dasbor/mahasiswa/prestasi/ajukan', [PrestasiMahasiswaController::class, 'createMahasiswa'])->name('dasbor.mahasiswa.prestasi.create');
    Route::post('/dasbor/mahasiswa/prestasi', [PrestasiMahasiswaController::class, 'storeMahasiswa'])->name('dasbor.mahasiswa.prestasi.store');
    Route::get('/dasbor/mahasiswa/prestasi/{prestasi}', [PrestasiMahasiswaController::class, 'showMahasiswa'])->name('dasbor.mahasiswa.prestasi.show');
    Route::get('/dasbor/mahasiswa/prestasi/{prestasi}/edit', [PrestasiMahasiswaController::class, 'editMahasiswa'])->name('dasbor.mahasiswa.prestasi.edit');
    Route::put('/dasbor/mahasiswa/prestasi/{prestasi}', [PrestasiMahasiswaController::class, 'updateMahasiswa'])->name('dasbor.mahasiswa.prestasi.update');

    // Modul Tagihan Mahasiswa (Praktikum & Skripsi)
    Route::get('/dasbor/mahasiswa/tagihan', [TagihanMahasiswaController::class, 'index'])->name('dasbor.mahasiswa.tagihan.index');
    Route::get('/dasbor/mahasiswa/tagihan/{tagihanMahasiswa}', [TagihanMahasiswaController::class, 'show'])->name('dasbor.mahasiswa.tagihan.show');
    Route::post('/dasbor/mahasiswa/tagihan/{tagihanMahasiswa}/bayar', [TagihanMahasiswaController::class, 'bayar'])->name('dasbor.mahasiswa.tagihan.bayar');

    // Fitur pengajuan Dosen PA sudah live di Profil; route nama lama diarahkan agar tautan lama tidak ke halaman "pengerjaan".
    Route::get('/dasbor/mahasiswa/ajukan-relasi', function () {
        return redirect()->to(route('profil').'#dosen-pa');
    })->name('dasbor.mahasiswa.ajukan-relasi')->middleware(['auth', 'can:ajukan-relasi']);

    // Menu Dosen: Konfirmasi Relasi & Daftar Mahasiswa Bimbingan
    Route::get('/dasbor/dosen/konfirmasi-relasi', [RelasiAkademikController::class, 'konfirmasiIndex'])
        ->name('dasbor.dosen.konfirmasi-relasi')
        ->middleware(['auth', 'can:konfirmasi-relasi']);

    Route::get('/dasbor/dosen/mahasiswa-bimbingan', [RelasiAkademikController::class, 'bimbinganIndex'])
        ->name('dasbor.dosen.mahasiswa-bimbingan')
        ->middleware(['auth', 'can:akhiri-relasi']);

    Route::get('/dasbor/dosen/pengajuan', [PengajuanMahasiswaController::class, 'index'])->name('dasbor.dosen.pengajuan');

    Route::get('/dasbor/dosen/ajukan', [PengajuanMahasiswaController::class, 'katalog'])->name('dasbor.dosen.ajukan');
    Route::get('/dasbor/dosen/ajukan/{layanan:slug}', [PengajuanMahasiswaController::class, 'buat'])->name('dasbor.dosen.ajukan.buat');
    Route::get('/dasbor/dosen/ajukan/{layanan:slug}/pratinjau', [PengajuanMahasiswaController::class, 'pratinjauIsianHanyaPost']);
    Route::post('/dasbor/dosen/ajukan/{layanan:slug}/pratinjau', [PengajuanMahasiswaController::class, 'pratinjauIsian'])->name('dasbor.dosen.ajukan.pratinjau');
    Route::get('/dasbor/dosen/ajukan/{layanan:slug}/pratinjau/{token}', [PengajuanMahasiswaController::class, 'tampilPratinjauIsian'])
        ->where('token', '[A-Za-z0-9]{20,80}')
        ->name('dasbor.dosen.ajukan.pratinjau.tampil');
    Route::get('/dasbor/dosen/ajukan/{layanan:slug}/{pengajuan}', [PengajuanMahasiswaController::class, 'buat'])->name('dasbor.dosen.ajukan.edit');
    Route::post('/dasbor/dosen/ajukan/{layanan:slug}/draf/{pengajuan?}', [PengajuanMahasiswaController::class, 'simpanDraf'])->name('dasbor.dosen.ajukan.draf');
    Route::post('/dasbor/dosen/ajukan/{layanan:slug}/kirim/{pengajuan?}', [PengajuanMahasiswaController::class, 'ajukan'])->name('dasbor.dosen.ajukan.kirim');
    Route::get('/dasbor/dosen/pengajuan/{pengajuan}', [PengajuanMahasiswaController::class, 'show'])->name('dasbor.dosen.pengajuan.show');
    Route::post('/dasbor/dosen/pengajuan/{pengajuan}/batalkan', [PengajuanMahasiswaController::class, 'batalkan'])->name('dasbor.dosen.pengajuan.batalkan');
    Route::post('/dasbor/dosen/pengajuan/{pengajuan}/kirim-revisi', [PengajuanMahasiswaController::class, 'kirimRevisi'])->name('dasbor.dosen.pengajuan.kirim-revisi');
    Route::post('/dasbor/dosen/pengajuan/{pengajuan}/kirim-persetujuan', [PengajuanMahasiswaController::class, 'kirimPersetujuan'])->name('dasbor.dosen.pengajuan.kirim-persetujuan');
    Route::post('/dasbor/dosen/pengajuan/{pengajuan}/ajukan-ulang', [PengajuanMahasiswaController::class, 'ajukanUlang'])->name('dasbor.dosen.pengajuan.ajukan-ulang');

    Route::get('/dasbor/dosen/tugas-jabatan', [TugasJabatanDosenController::class, 'index'])->name('dasbor.dosen.tugas-jabatan');
    Route::get('/dasbor/dosen/tugas/kaprodi', [TugasJabatanDosenController::class, 'kaprodi'])->name('dasbor.dosen.tugas.kaprodi');
    Route::get('/dasbor/dosen/tugas/sekprodi', [TugasJabatanDosenController::class, 'sekprodi'])->name('dasbor.dosen.tugas.sekprodi');
    Route::get('/dasbor/dosen/tugas/pa', [TugasJabatanDosenController::class, 'dosenPa'])->name('dasbor.dosen.tugas.pa');
    Route::post('/dasbor/dosen/tugas/pa/yudisium/{pengajuan}/form-06', [TugasJabatanDosenController::class, 'verifikasiForm06'])->name('dasbor.dosen.tugas.pa.form06');
    Route::post('/dasbor/dosen/tugas/pengajuan/{pengajuan}/remedial/sahkan', [TugasJabatanDosenController::class, 'sahkanRemedial'])->name('dasbor.dosen.tugas.remedial.sahkan');
    Route::post('/dasbor/dosen/tugas/pengajuan/{pengajuan}/remedial/cabut', [TugasJabatanDosenController::class, 'cabutRemedial'])->name('dasbor.dosen.tugas.remedial.cabut');
    Route::post('/dasbor/dosen/tugas/pengajuan/{pengajuan}/ttd-luar/sahkan-pa', [TugasJabatanDosenController::class, 'sahkanPaTtdLuar'])->name('dasbor.dosen.tugas.ttd-luar.sahkan-pa');
    Route::post('/dasbor/dosen/tugas/pengajuan/{pengajuan}/ttd-luar/sahkan-kaprodi', [TugasJabatanDosenController::class, 'sahkanKaprodiTtdLuar'])->name('dasbor.dosen.tugas.ttd-luar.sahkan-kaprodi');
    Route::get('/dasbor/dosen/tugas/yudisium', [YudisiumVerifikasiController::class, 'daftar'])->name('dasbor.dosen.tugas.yudisium');
    Route::get('/dasbor/dosen/tugas/yudisium/{pengajuan}', [YudisiumVerifikasiController::class, 'tunjukkan'])->name('dasbor.dosen.tugas.yudisium.verifikasi');
    Route::post('/dasbor/dosen/tugas/yudisium/{pengajuan}/berkas/nilai', [YudisiumVerifikasiController::class, 'nilai'])->name('dasbor.dosen.tugas.yudisium.nilai');
    Route::post('/dasbor/dosen/tugas/yudisium/{pengajuan}/berkas/nilai-massal', [YudisiumVerifikasiController::class, 'nilaiMassal'])->name('dasbor.dosen.tugas.yudisium.nilai-massal');
    Route::post('/dasbor/dosen/tugas/yudisium/{pengajuan}/keputusan-pa', [YudisiumVerifikasiController::class, 'putusPa'])->name('dasbor.dosen.tugas.yudisium.putus-pa');
    Route::post('/dasbor/dosen/tugas/yudisium/{pengajuan}/keputusan-kaprodi', [YudisiumVerifikasiController::class, 'putusKaprodi'])->name('dasbor.dosen.tugas.yudisium.putus-kaprodi');
    Route::get('/dasbor/dosen/tugas/pembimbing', [TugasJabatanDosenController::class, 'pembimbing'])->name('dasbor.dosen.tugas.pembimbing');
    Route::get('/dasbor/dosen/tugas/pengajuan/{pengajuan}', [TugasJabatanDosenController::class, 'showPengajuan'])->name('dasbor.dosen.tugas.pengajuan.show');
    Route::post('/dasbor/dosen/tugas/pengajuan/{pengajuan}/catatan', [TugasJabatanDosenController::class, 'simpanCatatanInternal'])->name('dasbor.dosen.tugas.pengajuan.catatan');

    // Ruang Kerja Kepala Laboratorium (Milestone 4)
    Route::get('/dasbor/dosen/laboratorium', [LaboratoriumKalabController::class, 'index'])->name('dasbor.dosen.laboratorium');
    Route::get('/dasbor/dosen/tugas/lab', fn () => redirect()->route('dasbor.dosen.laboratorium'))->name('dasbor.dosen.tugas.lab');
    Route::post('/dasbor/dosen/laboratorium/ruangan/{peminjaman}/setujui', [LaboratoriumKalabController::class, 'setujuiRuangan'])->name('dasbor.dosen.laboratorium.ruangan.setujui');
    Route::post('/dasbor/dosen/laboratorium/ruangan/{peminjaman}/tolak', [LaboratoriumKalabController::class, 'tolakRuangan'])->name('dasbor.dosen.laboratorium.ruangan.tolak');
    Route::post('/dasbor/dosen/laboratorium/ruangan/{peminjaman}/batalkan', [LaboratoriumKalabController::class, 'batalkanRuangan'])->name('dasbor.dosen.laboratorium.ruangan.batalkan');
    Route::post('/dasbor/dosen/laboratorium/ruangan/{peminjaman}/nilai-berkas', [LaboratoriumKalabController::class, 'nilaiBerkasRuangan'])->name('dasbor.dosen.laboratorium.ruangan.nilai-berkas');
    Route::post('/dasbor/dosen/laboratorium/ruangan/{peminjaman}/minta-revisi', [LaboratoriumKalabController::class, 'mintaRevisiRuangan'])->name('dasbor.dosen.laboratorium.ruangan.minta-revisi');
    Route::post('/dasbor/dosen/laboratorium/ruangan/{peminjaman}/verifikasi-selesai', [LaboratoriumKalabController::class, 'verifikasiSelesaiRuangan'])->name('dasbor.dosen.laboratorium.ruangan.verifikasi-selesai');
    Route::post('/dasbor/dosen/laboratorium/ruangan/{peminjaman}/tolak-swafoto', [LaboratoriumKalabController::class, 'tolakSwafotoRuangan'])->name('dasbor.dosen.laboratorium.ruangan.tolak-swafoto');
    Route::post('/dasbor/dosen/laboratorium/inventaris/{peminjaman}/setujui', [LaboratoriumKalabController::class, 'setujuiInventaris'])->name('dasbor.dosen.laboratorium.inventaris.setujui');
    Route::post('/dasbor/dosen/laboratorium/inventaris/{peminjaman}/tolak', [LaboratoriumKalabController::class, 'tolakInventaris'])->name('dasbor.dosen.laboratorium.inventaris.tolak');
    Route::post('/dasbor/dosen/laboratorium/inventaris/{peminjaman}/batalkan', [LaboratoriumKalabController::class, 'batalkanInventaris'])->name('dasbor.dosen.laboratorium.inventaris.batalkan');
    Route::post('/dasbor/dosen/laboratorium/inventaris/{peminjaman}/nilai-berkas', [LaboratoriumKalabController::class, 'nilaiBerkasInventaris'])->name('dasbor.dosen.laboratorium.inventaris.nilai-berkas');
    Route::post('/dasbor/dosen/laboratorium/inventaris/{peminjaman}/minta-revisi', [LaboratoriumKalabController::class, 'mintaRevisiInventaris'])->name('dasbor.dosen.laboratorium.inventaris.minta-revisi');
    Route::post('/dasbor/dosen/laboratorium/inventaris/{peminjaman}/serah-terima', [LaboratoriumKalabController::class, 'serahTerimaInventaris'])->name('dasbor.dosen.laboratorium.inventaris.serah-terima');
    Route::post('/dasbor/dosen/laboratorium/inventaris/{peminjaman}/pengembalian', [LaboratoriumKalabController::class, 'pengembalianInventaris'])->name('dasbor.dosen.laboratorium.inventaris.pengembalian');

    // Peminjaman Ruangan & Inventaris Dosen (Milestone 4)
    Route::get('/dasbor/dosen/peminjaman', function () {
        return redirect()->route('dasbor.dosen.peminjaman-ruangan');
    })->name('dasbor.dosen.peminjaman');

    Route::get('/dasbor/dosen/peminjaman-ruangan', [PeminjamanRuanganPemohonController::class, 'index'])->name('dasbor.dosen.peminjaman-ruangan');
    Route::post('/dasbor/dosen/peminjaman-ruangan', [PeminjamanRuanganPemohonController::class, 'store'])->name('dasbor.dosen.peminjaman-ruangan.store');
    Route::get('/dasbor/dosen/peminjaman-ruangan/{peminjaman}', [PeminjamanRuanganPemohonController::class, 'show'])->name('dasbor.dosen.peminjaman-ruangan.show');
    Route::post('/dasbor/dosen/peminjaman-ruangan/{peminjaman}/batalkan', [PeminjamanRuanganPemohonController::class, 'batalkan'])->name('dasbor.dosen.peminjaman-ruangan.batalkan');
    Route::post('/dasbor/dosen/peminjaman-ruangan/{peminjaman}/kirim-ulang', [PeminjamanRuanganPemohonController::class, 'kirimUlang'])->name('dasbor.dosen.peminjaman-ruangan.kirim-ulang');
    Route::post('/dasbor/dosen/peminjaman-ruangan/{peminjaman}/selfie-selesai', [PeminjamanRuanganPemohonController::class, 'selfieSelesai'])->name('dasbor.dosen.peminjaman-ruangan.selfie-selesai');
    Route::post('/dasbor/dosen/peminjaman-ruangan/{peminjaman}/selfie-selesai/batal', [PeminjamanRuanganPemohonController::class, 'batalSelfieSelesai'])->name('dasbor.dosen.peminjaman-ruangan.selfie-selesai.batal');

    Route::get('/dasbor/dosen/peminjaman-inventaris', [PeminjamanInventarisPemohonController::class, 'index'])->name('dasbor.dosen.peminjaman-inventaris');
    Route::post('/dasbor/dosen/peminjaman-inventaris', [PeminjamanInventarisPemohonController::class, 'store'])->name('dasbor.dosen.peminjaman-inventaris.store');
    Route::get('/dasbor/dosen/peminjaman-inventaris/{peminjaman}', [PeminjamanInventarisPemohonController::class, 'show'])->name('dasbor.dosen.peminjaman-inventaris.show');
    Route::post('/dasbor/dosen/peminjaman-inventaris/{peminjaman}/batalkan', [PeminjamanInventarisPemohonController::class, 'batalkan'])->name('dasbor.dosen.peminjaman-inventaris.batalkan');
    Route::post('/dasbor/dosen/peminjaman-inventaris/{peminjaman}/kirim-ulang', [PeminjamanInventarisPemohonController::class, 'kirimUlang'])->name('dasbor.dosen.peminjaman-inventaris.kirim-ulang');
    Route::post('/dasbor/dosen/peminjaman-inventaris/{peminjaman}/selfie-mulai', [PeminjamanInventarisPemohonController::class, 'selfieMulai'])->name('dasbor.dosen.peminjaman-inventaris.selfie-mulai');
    Route::post('/dasbor/dosen/peminjaman-inventaris/{peminjaman}/selfie-selesai', [PeminjamanInventarisPemohonController::class, 'selfieKembali'])->name('dasbor.dosen.peminjaman-inventaris.selfie-selesai');

    Route::get('/dasbor/dosen/dokumen', [DokumenController::class, 'indexDosen'])->name('dasbor.dosen.dokumen');

    // Menu Admin Fakultas
    // Antrean Verifikasi Admin Fakultas (Milestone 3 Live Engine)
    Route::get('/dasbor/admin-fakultas/antrean', [AntreanVerifikasiController::class, 'index'])->name('dasbor.admin-fakultas.antrean');
    Route::get('/dasbor/admin-fakultas/antrean-list', [AntreanVerifikasiController::class, 'index'])->name('dasbor.admin-fakultas.antrean.index');
    Route::get('/dasbor/admin-fakultas/antrean/{pengajuan}', [AntreanVerifikasiController::class, 'show'])->name('dasbor.admin-fakultas.antrean.show');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/nilai/{persyaratan}', [AntreanVerifikasiController::class, 'nilaiPersyaratan'])->name('dasbor.admin-fakultas.antrean.nilai');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/berkas/{persyaratan}/ganti', [AntreanVerifikasiController::class, 'gantiBerkas'])->name('dasbor.admin-fakultas.antrean.ganti-berkas');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/revisi', [AntreanVerifikasiController::class, 'mintaRevisi'])->name('dasbor.admin-fakultas.antrean.revisi');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/setujui', [AntreanVerifikasiController::class, 'setujui'])->name('dasbor.admin-fakultas.antrean.setujui');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/tolak', [AntreanVerifikasiController::class, 'tolak'])->name('dasbor.admin-fakultas.antrean.tolak');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/catatan', [AntreanVerifikasiController::class, 'simpanCatatanInternal'])->name('dasbor.admin-fakultas.antrean.catatan');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/lepas-kunci', [AntreanVerifikasiController::class, 'lepaskanKunci'])->name('dasbor.admin-fakultas.antrean.lepas-kunci');
    Route::get('/dasbor/admin-fakultas/antrean/{pengajuan}/pratinjau', [AntreanVerifikasiController::class, 'pratinjau'])->name('dasbor.admin-fakultas.antrean.pratinjau');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/terbitkan', [AntreanVerifikasiController::class, 'terbitkan'])->name('dasbor.admin-fakultas.antrean.terbitkan');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/koreksi-semester', [AntreanVerifikasiController::class, 'koreksiSemester'])->name('dasbor.admin-fakultas.antrean.koreksi-semester');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/simpan-penerima', [AntreanVerifikasiController::class, 'simpanPenerima'])->name('dasbor.admin-fakultas.antrean.simpan-penerima');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/edit-isian', [AntreanVerifikasiController::class, 'editIsianFormulir'])->name('dasbor.admin-fakultas.antrean.edit-isian');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/catat-hasil-turnitin', [AntreanVerifikasiController::class, 'catatHasilTurnitin'])->name('dasbor.admin-fakultas.antrean.catat-turnitin');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/yudisium-kelulusan', [AntreanVerifikasiController::class, 'simpanKelulusanYudisium'])->name('dasbor.admin-fakultas.antrean.yudisium-kelulusan');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/yudisium/kembalikan-kaprodi', [AntreanVerifikasiController::class, 'kembalikanYudisiumKeKaprodi'])->name('dasbor.admin-fakultas.antrean.yudisium-kembalikan-kaprodi');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/remedial/sahkan', [AntreanVerifikasiController::class, 'sahkanRemedial'])->name('dasbor.admin-fakultas.antrean.remedial-sahkan');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/remedial/cabut', [AntreanVerifikasiController::class, 'cabutRemedial'])->name('dasbor.admin-fakultas.antrean.remedial-cabut');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/ttd-luar/sahkan-pa', [AntreanVerifikasiController::class, 'sahkanPaTtdLuar'])->name('dasbor.admin-fakultas.antrean.ttd-luar.sahkan-pa');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/ttd-luar/sahkan-kaprodi', [AntreanVerifikasiController::class, 'sahkanKaprodiTtdLuar'])->name('dasbor.admin-fakultas.antrean.ttd-luar.sahkan-kaprodi');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/ttd-luar/unggah-ulang-scan', [AntreanVerifikasiController::class, 'mintaUnggahUlangScan'])->name('dasbor.admin-fakultas.antrean.ttd-luar.unggah-ulang-scan');
    Route::post('/dasbor/admin-fakultas/antrean/{pengajuan}/ttd-luar/konfirmasi-selesai', [AntreanVerifikasiController::class, 'konfirmasiSelesaiTtdLuar'])->name('dasbor.admin-fakultas.antrean.ttd-luar.konfirmasi-selesai');

    Route::get('/dasbor/admin-fakultas/dokumen-terbit', [DokumenController::class, 'indexAdmin'])->name('dasbor.admin-fakultas.dokumen-terbit');

    Route::get('/dasbor/admin-fakultas/pembayaran', [PembayaranAdminController::class, 'index'])->name('dasbor.admin-fakultas.pembayaran');
    Route::put('/dasbor/admin-fakultas/pembayaran/pengaturan', [PembayaranAdminController::class, 'simpanPengaturan'])->name('dasbor.admin-fakultas.pembayaran.pengaturan.simpan');
    Route::post('/dasbor/admin-fakultas/pembayaran/pengaturan/praktikum-item', [PembayaranAdminController::class, 'simpanItemPraktikum'])->name('dasbor.admin-fakultas.pembayaran.pengaturan.praktikum-item.simpan');
    Route::delete('/dasbor/admin-fakultas/pembayaran/pengaturan/praktikum-item/{item}', [PembayaranAdminController::class, 'hapusItemPraktikum'])->name('dasbor.admin-fakultas.pembayaran.pengaturan.praktikum-item.hapus');
    Route::get('/dasbor/admin-fakultas/pembayaran/ekspor', [PembayaranAdminController::class, 'ekspor'])->name('dasbor.admin-fakultas.pembayaran.ekspor');
    Route::post('/dasbor/admin-fakultas/pembayaran/{pengajuan}/verifikasi', [PembayaranAdminController::class, 'verifikasi'])->name('dasbor.admin-fakultas.pembayaran.verifikasi');
    Route::post('/dasbor/admin-fakultas/pembayaran/{pengajuan}/nominal', [PembayaranAdminController::class, 'perbaruiNominal'])->name('dasbor.admin-fakultas.pembayaran.nominal');
    Route::post('/dasbor/admin-fakultas/pembayaran/{pengajuan}/tolak', [PembayaranAdminController::class, 'tolak'])->name('dasbor.admin-fakultas.pembayaran.tolak');

    // Modul Tagihan (Admin Fakultas, Super Admin, Dekan & Wakil Dekan)
    Route::get('/dasbor/tagihan', [TagihanAdminController::class, 'index'])
        ->name('dasbor.tagihan.index')
        ->middleware('can:lihat-rekap-tagihan');
    Route::get('/dasbor/tagihan/ekspor', [TagihanAdminController::class, 'ekspor'])
        ->name('dasbor.tagihan.ekspor')
        ->middleware('can:lihat-rekap-tagihan');
    Route::get('/dasbor/tagihan/ekspor-pembayaran', [TagihanAdminController::class, 'eksporPembayaranTerpadu'])
        ->name('dasbor.tagihan.ekspor-pembayaran')
        ->middleware('can:lihat-rekap-tagihan');
    Route::get('/dasbor/tagihan/buat', [TagihanAdminController::class, 'create'])
        ->name('dasbor.tagihan.create')
        ->middleware('can:kelola-tagihan');
    Route::get('/dasbor/tagihan/pratinjau-penerima', [TagihanAdminController::class, 'pratinjauPenerima'])
        ->name('dasbor.tagihan.pratinjau-penerima')
        ->middleware('can:kelola-tagihan');
    Route::get('/dasbor/tagihan/cari-mahasiswa', [TagihanAdminController::class, 'cariMahasiswa'])
        ->name('dasbor.tagihan.cari-mahasiswa')
        ->middleware('can:kelola-tagihan');
    Route::get('/dasbor/tagihan/verifikasi', [VerifikasiTagihanController::class, 'index'])
        ->name('dasbor.tagihan.verifikasi.index')
        ->middleware('can:verifikasi-tagihan');
    Route::get('/dasbor/tagihan/verifikasi/{tagihanMahasiswa}', [VerifikasiTagihanController::class, 'show'])
        ->name('dasbor.tagihan.verifikasi.show')
        ->middleware('can:verifikasi-tagihan');
    Route::post('/dasbor/tagihan/verifikasi/{tagihanMahasiswa}/setujui', [VerifikasiTagihanController::class, 'setujui'])
        ->name('dasbor.tagihan.verifikasi.setujui')
        ->middleware('can:verifikasi-tagihan');
    Route::post('/dasbor/tagihan/verifikasi/{tagihanMahasiswa}/revisi', [VerifikasiTagihanController::class, 'revisi'])
        ->name('dasbor.tagihan.verifikasi.revisi')
        ->middleware('can:verifikasi-tagihan');
    Route::post('/dasbor/tagihan/verifikasi/{tagihanMahasiswa}/batalkan-kwitansi', [VerifikasiTagihanController::class, 'batalkanKwitansi'])
        ->name('dasbor.tagihan.verifikasi.batalkan-kwitansi')
        ->middleware('can:verifikasi-tagihan');
    Route::post('/dasbor/tagihan', [TagihanAdminController::class, 'store'])
        ->name('dasbor.tagihan.store')
        ->middleware('can:kelola-tagihan');
    Route::get('/dasbor/tagihan/{tagihan}', [TagihanAdminController::class, 'show'])
        ->name('dasbor.tagihan.show')
        ->middleware('can:lihat-rekap-tagihan');
    Route::put('/dasbor/tagihan/{tagihan}', [TagihanAdminController::class, 'update'])
        ->name('dasbor.tagihan.update')
        ->middleware('can:kelola-tagihan');
    Route::post('/dasbor/tagihan/{tagihan}/tutup', [TagihanAdminController::class, 'tutup'])
        ->name('dasbor.tagihan.tutup')
        ->middleware('can:kelola-tagihan');
    Route::post('/dasbor/tagihan/{tagihan}/penerima', [TagihanAdminController::class, 'tambahPenerima'])
        ->name('dasbor.tagihan.penerima.store')
        ->middleware('can:kelola-tagihan');
    Route::post('/dasbor/tagihan/{tagihan}/buka-akses', [TagihanAdminController::class, 'bukaAkses'])
        ->name('dasbor.tagihan.buka-akses')
        ->middleware('can:kelola-tagihan');
    Route::put('/dasbor/tagihan/{tagihan}/penerima/{tagihanMahasiswa}/item', [TagihanAdminController::class, 'updateItemMahasiswa'])
        ->name('dasbor.tagihan.penerima.item.update')
        ->middleware('can:kelola-tagihan');
    Route::post('/dasbor/tagihan/{tagihan}/penerima/{tagihanMahasiswa}/batalkan', [TagihanAdminController::class, 'batalkanMahasiswa'])
        ->name('dasbor.tagihan.penerima.batalkan')
        ->middleware('can:kelola-tagihan');

    // Master Inventaris & Ruangan untuk Admin Fakultas (CRUD via gate kelola-inventaris / kelola-ruangan)
    Route::get('/dasbor/admin-fakultas/inventaris', [InventarisController::class, 'index'])
        ->name('dasbor.admin-fakultas.inventaris')
        ->middleware(['auth', 'can:lihat-master-data']);
    Route::post('/dasbor/admin-fakultas/inventaris', [InventarisController::class, 'store'])
        ->name('dasbor.admin-fakultas.inventaris.store')
        ->middleware(['auth', 'can:kelola-inventaris']);
    Route::put('/dasbor/admin-fakultas/inventaris/{inventaris}', [InventarisController::class, 'update'])
        ->name('dasbor.admin-fakultas.inventaris.update')
        ->middleware(['auth', 'can:kelola-inventaris']);
    Route::patch('/dasbor/admin-fakultas/inventaris/{inventaris}/jumlah', [InventarisController::class, 'updateJumlahInline'])
        ->name('dasbor.admin-fakultas.inventaris.update-jumlah')
        ->middleware(['auth', 'can:kelola-inventaris']);
    Route::delete('/dasbor/admin-fakultas/inventaris/{inventaris}', [InventarisController::class, 'destroy'])
        ->name('dasbor.admin-fakultas.inventaris.destroy')
        ->middleware(['auth', 'can:kelola-inventaris']);
    Route::get('/dasbor/admin-fakultas/inventaris/{inventaris}/qr', [InventarisController::class, 'qr'])
        ->name('dasbor.admin-fakultas.inventaris.qr')
        ->middleware(['auth', 'can:lihat-master-data']);
    Route::post('/dasbor/admin-fakultas/inventaris/{inventaris}/kelengkapan', [KelengkapanInventarisController::class, 'store'])
        ->name('dasbor.admin-fakultas.inventaris.kelengkapan.store')
        ->middleware(['auth', 'can:kelola-kelengkapan-inventaris']);
    Route::put('/dasbor/admin-fakultas/inventaris/{inventaris}/kelengkapan/{kelengkapan}', [KelengkapanInventarisController::class, 'update'])
        ->name('dasbor.admin-fakultas.inventaris.kelengkapan.update')
        ->middleware(['auth', 'can:kelola-kelengkapan-inventaris']);
    Route::delete('/dasbor/admin-fakultas/inventaris/{inventaris}/kelengkapan/{kelengkapan}', [KelengkapanInventarisController::class, 'destroy'])
        ->name('dasbor.admin-fakultas.inventaris.kelengkapan.destroy')
        ->middleware(['auth', 'can:kelola-kelengkapan-inventaris']);

    Route::get('/dasbor/admin-fakultas/ruangan', [RuanganController::class, 'index'])
        ->name('dasbor.admin-fakultas.ruangan')
        ->middleware(['auth', 'can:lihat-master-data']);
    Route::post('/dasbor/admin-fakultas/ruangan', [RuanganController::class, 'store'])
        ->name('dasbor.admin-fakultas.ruangan.store')
        ->middleware(['auth', 'can:kelola-ruangan']);
    Route::put('/dasbor/admin-fakultas/ruangan/{ruangan}', [RuanganController::class, 'update'])
        ->name('dasbor.admin-fakultas.ruangan.update')
        ->middleware(['auth', 'can:kelola-ruangan']);
    Route::delete('/dasbor/admin-fakultas/ruangan/{ruangan}', [RuanganController::class, 'destroy'])
        ->name('dasbor.admin-fakultas.ruangan.destroy')
        ->middleware(['auth', 'can:kelola-ruangan']);

    // Operasional & Persetujuan Sarpras Admin Fakultas (Milestone 4)
    Route::get('/dasbor/admin-fakultas/sarpras', [SarprasAdminController::class, 'index'])->name('dasbor.admin-fakultas.sarpras');
    Route::get('/dasbor/admin-fakultas/peminjaman', [SarprasAdminController::class, 'index'])->name('dasbor.admin-fakultas.peminjaman');
    Route::post('/dasbor/admin-fakultas/sarpras/ruangan/{peminjaman}/setujui', [SarprasAdminController::class, 'setujuiRuangan'])->name('dasbor.admin-fakultas.sarpras.ruangan.setujui');
    Route::post('/dasbor/admin-fakultas/sarpras/ruangan/{peminjaman}/tolak', [SarprasAdminController::class, 'tolakRuangan'])->name('dasbor.admin-fakultas.sarpras.ruangan.tolak');
    Route::post('/dasbor/admin-fakultas/sarpras/ruangan/{peminjaman}/batalkan', [SarprasAdminController::class, 'batalkanRuangan'])->name('dasbor.admin-fakultas.sarpras.ruangan.batalkan');
    Route::post('/dasbor/admin-fakultas/sarpras/ruangan/{peminjaman}/nilai-berkas', [SarprasAdminController::class, 'nilaiBerkasRuangan'])->name('dasbor.admin-fakultas.sarpras.ruangan.nilai-berkas');
    Route::post('/dasbor/admin-fakultas/sarpras/ruangan/{peminjaman}/minta-revisi', [SarprasAdminController::class, 'mintaRevisiRuangan'])->name('dasbor.admin-fakultas.sarpras.ruangan.minta-revisi');
    Route::post('/dasbor/admin-fakultas/sarpras/ruangan/{peminjaman}/verifikasi-selesai', [SarprasAdminController::class, 'verifikasiSelesaiRuangan'])->name('dasbor.admin-fakultas.sarpras.ruangan.verifikasi-selesai');
    Route::post('/dasbor/admin-fakultas/sarpras/ruangan/{peminjaman}/tolak-swafoto', [SarprasAdminController::class, 'tolakSwafotoRuangan'])->name('dasbor.admin-fakultas.sarpras.ruangan.tolak-swafoto');
    Route::post('/dasbor/admin-fakultas/sarpras/inventaris/{peminjaman}/setujui', [SarprasAdminController::class, 'setujuiInventaris'])->name('dasbor.admin-fakultas.sarpras.inventaris.setujui');
    Route::post('/dasbor/admin-fakultas/sarpras/inventaris/{peminjaman}/tolak', [SarprasAdminController::class, 'tolakInventaris'])->name('dasbor.admin-fakultas.sarpras.inventaris.tolak');
    Route::post('/dasbor/admin-fakultas/sarpras/inventaris/{peminjaman}/batalkan', [SarprasAdminController::class, 'batalkanInventaris'])->name('dasbor.admin-fakultas.sarpras.inventaris.batalkan');
    Route::post('/dasbor/admin-fakultas/sarpras/inventaris/{peminjaman}/nilai-berkas', [SarprasAdminController::class, 'nilaiBerkasInventaris'])->name('dasbor.admin-fakultas.sarpras.inventaris.nilai-berkas');
    Route::post('/dasbor/admin-fakultas/sarpras/inventaris/{peminjaman}/minta-revisi', [SarprasAdminController::class, 'mintaRevisiInventaris'])->name('dasbor.admin-fakultas.sarpras.inventaris.minta-revisi');
    Route::post('/dasbor/admin-fakultas/sarpras/inventaris/{peminjaman}/serah-terima', [SarprasAdminController::class, 'serahTerimaInventaris'])->name('dasbor.admin-fakultas.sarpras.inventaris.serah-terima');
    Route::post('/dasbor/admin-fakultas/sarpras/inventaris/{peminjaman}/pengembalian', [SarprasAdminController::class, 'pengembalianInventaris'])->name('dasbor.admin-fakultas.sarpras.inventaris.pengembalian');

    // Pemantauan Sirkulasi & Audit Trail Sarpras (Milestone 4)
    Route::get('/dasbor/sarpras/pemantauan', [PemantauanPeminjamanController::class, 'index'])->name('dasbor.sarpras.pemantauan');
    Route::get('/dasbor/sarpras/pemantauan/ruangan/{peminjaman}', [PemantauanPeminjamanController::class, 'showRuangan'])->name('dasbor.sarpras.pemantauan.ruangan');
    Route::get('/dasbor/sarpras/pemantauan/inventaris/{peminjaman}', [PemantauanPeminjamanController::class, 'showInventaris'])->name('dasbor.sarpras.pemantauan.inventaris');

    // Antrean Verifikasi & Ekspor Prestasi Mahasiswa (Admin Fakultas, Super Admin, Dekan, Wakil Dekan)
    Route::get('/dasbor/admin-fakultas/prestasi', [PrestasiMahasiswaController::class, 'indexAdmin'])->name('dasbor.admin-fakultas.prestasi');
    Route::get('/dasbor/admin-fakultas/prestasi/ekspor', [PrestasiMahasiswaController::class, 'ekspor'])->name('dasbor.admin-fakultas.prestasi.ekspor');
    Route::get('/dasbor/admin-fakultas/prestasi/{prestasi}', [PrestasiMahasiswaController::class, 'showAdmin'])->name('dasbor.admin-fakultas.prestasi.show');
    Route::post('/dasbor/admin-fakultas/prestasi/{prestasi}/setujui', [PrestasiMahasiswaController::class, 'setujui'])->name('dasbor.admin-fakultas.prestasi.setujui');
    Route::post('/dasbor/admin-fakultas/prestasi/{prestasi}/tolak', [PrestasiMahasiswaController::class, 'tolak'])->name('dasbor.admin-fakultas.prestasi.tolak');
    Route::post('/dasbor/admin-fakultas/prestasi/{prestasi}/batalkan', [PrestasiMahasiswaController::class, 'batalkanPersetujuan'])->name('dasbor.admin-fakultas.prestasi.batalkan');

    // Manajemen Berita & Pengumuman Beranda (Admin Fakultas & Super Admin)
    Route::get('/dasbor/admin-fakultas/konten-beranda', [KontenBerandaController::class, 'index'])->name('dasbor.admin-fakultas.konten-beranda');
    Route::get('/dasbor/admin-fakultas/konten-beranda/daftar', [KontenBerandaController::class, 'index'])->name('dasbor.admin-fakultas.konten-beranda.index');
    Route::get('/dasbor/admin-fakultas/konten-beranda/tambah', [KontenBerandaController::class, 'create'])->name('dasbor.admin-fakultas.konten-beranda.create');
    Route::post('/dasbor/admin-fakultas/konten-beranda', [KontenBerandaController::class, 'store'])->name('dasbor.admin-fakultas.konten-beranda.store');
    Route::get('/dasbor/admin-fakultas/konten-beranda/{konten}/sunting', [KontenBerandaController::class, 'edit'])->name('dasbor.admin-fakultas.konten-beranda.edit');
    Route::put('/dasbor/admin-fakultas/konten-beranda/{konten}', [KontenBerandaController::class, 'update'])->name('dasbor.admin-fakultas.konten-beranda.update');
    Route::delete('/dasbor/admin-fakultas/konten-beranda/{konten}', [KontenBerandaController::class, 'destroy'])->name('dasbor.admin-fakultas.konten-beranda.destroy');
    Route::post('/dasbor/admin-fakultas/konten-beranda/{konten}/sematkan', [KontenBerandaController::class, 'toggleSematkan'])->name('dasbor.admin-fakultas.konten-beranda.sematkan');

    // Manajemen Halaman Statis Profil & Kontak (Admin Fakultas & Super Admin)
    Route::get('/dasbor/admin-fakultas/halaman-statis', [HalamanStatisController::class, 'index'])->name('dasbor.admin-fakultas.halaman-statis');
    Route::get('/dasbor/admin-fakultas/halaman-statis/daftar', [HalamanStatisController::class, 'index'])->name('dasbor.admin-fakultas.halaman-statis.index');
    Route::get('/dasbor/admin-fakultas/halaman-statis/{halaman}/sunting', [HalamanStatisController::class, 'edit'])->name('dasbor.admin-fakultas.halaman-statis.edit');
    Route::put('/dasbor/admin-fakultas/halaman-statis/{halaman}', [HalamanStatisController::class, 'update'])->name('dasbor.admin-fakultas.halaman-statis.update');

    Route::get('/dasbor/admin-fakultas/laporan', [LaporanController::class, 'index'])->name('dasbor.admin-fakultas.laporan');

    Route::get('/dasbor/admin-fakultas/periode-akademik', [PeriodeAkademikController::class, 'index'])
        ->name('dasbor.admin-fakultas.periode-akademik')
        ->middleware(['auth', 'can:lihat-periode-akademik']);
    Route::get('/dasbor/laporan/ekspor', [LaporanController::class, 'ekspor'])->name('dasbor.laporan.ekspor');

    // Menu Dekan
    Route::get('/dasbor/dekan/persetujuan', [AntreanVerifikasiController::class, 'index'])->name('dasbor.dekan.persetujuan');
    Route::get('/dasbor/dekan/persetujuan/{pengajuan}', [AntreanVerifikasiController::class, 'show'])->name('dasbor.dekan.persetujuan.show');

    Route::get('/dasbor/dekan/dokumen-terbit', [DokumenController::class, 'indexDekan'])->name('dasbor.dekan.dokumen-terbit');

    Route::get('/dasbor/dekan/jabatan-dosen', [JabatanDosenController::class, 'index'])
        ->name('dasbor.dekan.jabatan-dosen')
        ->middleware(['auth', 'can:kelola-jabatan-dosen']);

    Route::get('/dasbor/dekan/periode-akademik', [PeriodeAkademikController::class, 'index'])
        ->name('dasbor.dekan.periode-akademik')
        ->middleware(['auth', 'can:lihat-periode-akademik']);

    Route::get('/dasbor/dekan/laporan', [LaporanController::class, 'index'])->name('dasbor.dekan.laporan');

    Route::get('/dasbor/dekan/audit-log', [AuditLogController::class, 'index'])
        ->name('dasbor.dekan.audit-log')
        ->middleware(['auth', 'can:lihat-audit-log']);

    // Menu Wakil Dekan
    Route::get('/dasbor/wakil-dekan/persetujuan', [AntreanVerifikasiController::class, 'index'])->name('dasbor.wakil-dekan.persetujuan');
    Route::get('/dasbor/wakil-dekan/persetujuan/{pengajuan}', [AntreanVerifikasiController::class, 'show'])->name('dasbor.wakil-dekan.persetujuan.show');

    Route::get('/dasbor/wakil-dekan/dokumen-terbit', [DokumenController::class, 'indexDekan'])->name('dasbor.wakil-dekan.dokumen-terbit');

    Route::get('/dasbor/wakil-dekan/jabatan-dosen', [JabatanDosenController::class, 'index'])
        ->name('dasbor.wakil-dekan.jabatan-dosen')
        ->middleware(['auth', 'can:lihat-jabatan-dosen']);

    Route::get('/dasbor/wakil-dekan/periode-akademik', [PeriodeAkademikController::class, 'index'])
        ->name('dasbor.wakil-dekan.periode-akademik')
        ->middleware(['auth', 'can:lihat-periode-akademik']);

    Route::get('/dasbor/wakil-dekan/laporan', [LaporanController::class, 'index'])->name('dasbor.wakil-dekan.laporan');

    // Menu Super Admin
    Route::middleware(['auth', 'can:verifikasi-akun'])->group(function () {
        Route::get('/dasbor/super-admin/verifikasi-akun', [VerifikasiAkunController::class, 'index'])->name('dasbor.super-admin.verifikasi-akun');
        Route::post('/dasbor/super-admin/verifikasi-akun/setujui-massal', [VerifikasiAkunController::class, 'setujuiMassal'])->name('dasbor.super-admin.verifikasi-setujui-massal');
        Route::get('/dasbor/super-admin/verifikasi-akun/{user}', [VerifikasiAkunController::class, 'show'])->name('dasbor.super-admin.verifikasi-detail');
        Route::post('/dasbor/super-admin/verifikasi-akun/{user}/berkas-profil', [VerifikasiAkunController::class, 'gantiBerkasProfil'])->name('dasbor.super-admin.verifikasi-ganti-berkas');
        Route::post('/dasbor/super-admin/verifikasi-akun/{user}/setujui', [VerifikasiAkunController::class, 'setujui'])->name('dasbor.super-admin.verifikasi-setujui');
        Route::post('/dasbor/super-admin/verifikasi-akun/{user}/tolak', [VerifikasiAkunController::class, 'tolak'])->name('dasbor.super-admin.verifikasi-tolak');
    });

    // Kelola Akun Pengguna (Khusus Super Admin)
    Route::get('/dasbor/super-admin/kelola-akun', [KelolaAkunController::class, 'index'])
        ->name('dasbor.super-admin.kelola-akun')
        ->middleware(['auth', 'can:kelola-akun']);

    Route::get('/dasbor/super-admin/kelola-akun/{user}', [KelolaAkunController::class, 'show'])
        ->name('dasbor.super-admin.kelola-akun.detail')
        ->middleware(['auth', 'can:kelola-akun']);

    Route::get('/dasbor/super-admin/jabatan-dosen', [JabatanDosenController::class, 'index'])
        ->name('dasbor.super-admin.jabatan-dosen')
        ->middleware(['auth', 'can:kelola-jabatan-dosen']);

    Route::get('/dasbor/admin-fakultas/jabatan-dosen', [JabatanDosenController::class, 'index'])
        ->name('dasbor.admin-fakultas.jabatan-dosen')
        ->middleware(['auth', 'can:lihat-jabatan-dosen']);

    // Ikhtisar & Sub-Menu Master Data Fakultas
    Route::get('/dasbor/super-admin/master-data', [MasterDataOverviewController::class, 'index'])
        ->name('dasbor.super-admin.master-data')
        ->middleware(['auth', 'can:lihat-master-data']);

    // Master Data Program Studi
    Route::get('/dasbor/super-admin/master-data/prodi', [ProdiController::class, 'index'])
        ->name('dasbor.super-admin.master-data.prodi')
        ->middleware(['auth', 'can:lihat-master-data']);
    Route::post('/dasbor/super-admin/master-data/prodi', [ProdiController::class, 'store'])
        ->name('dasbor.super-admin.master-data.prodi.store')
        ->middleware(['auth', 'can:kelola-master-data']);
    Route::put('/dasbor/super-admin/master-data/prodi/{prodi}', [ProdiController::class, 'update'])
        ->name('dasbor.super-admin.master-data.prodi.update')
        ->middleware(['auth', 'can:kelola-master-data']);
    Route::put('/dasbor/super-admin/master-data/prodi/{prodi}/fitur', [ProdiController::class, 'simpanFitur'])
        ->name('dasbor.super-admin.master-data.prodi.fitur')
        ->middleware(['auth', 'can:kelola-master-data']);
    Route::delete('/dasbor/super-admin/master-data/prodi/{prodi}', [ProdiController::class, 'destroy'])
        ->name('dasbor.super-admin.master-data.prodi.destroy')
        ->middleware(['auth', 'can:kelola-master-data']);

    // Master Data Ruangan & Laboratorium
    Route::get('/dasbor/super-admin/master-data/ruangan', [RuanganController::class, 'index'])
        ->name('dasbor.super-admin.master-data.ruangan')
        ->middleware(['auth', 'can:lihat-master-data']);
    Route::post('/dasbor/super-admin/master-data/ruangan', [RuanganController::class, 'store'])
        ->name('dasbor.super-admin.master-data.ruangan.store')
        ->middleware(['auth', 'can:kelola-ruangan']);
    Route::put('/dasbor/super-admin/master-data/ruangan/{ruangan}', [RuanganController::class, 'update'])
        ->name('dasbor.super-admin.master-data.ruangan.update')
        ->middleware(['auth', 'can:kelola-ruangan']);
    Route::delete('/dasbor/super-admin/master-data/ruangan/{ruangan}', [RuanganController::class, 'destroy'])
        ->name('dasbor.super-admin.master-data.ruangan.destroy')
        ->middleware(['auth', 'can:kelola-ruangan']);

    // Master Data Kategori Inventaris
    Route::get('/dasbor/super-admin/master-data/kategori', [KategoriInventarisController::class, 'index'])
        ->name('dasbor.super-admin.master-data.kategori')
        ->middleware(['auth', 'can:lihat-master-data']);
    Route::post('/dasbor/super-admin/master-data/kategori', [KategoriInventarisController::class, 'store'])
        ->name('dasbor.super-admin.master-data.kategori.store')
        ->middleware(['auth', 'can:kelola-master-data']);
    Route::put('/dasbor/super-admin/master-data/kategori/{kategori}', [KategoriInventarisController::class, 'update'])
        ->name('dasbor.super-admin.master-data.kategori.update')
        ->middleware(['auth', 'can:kelola-master-data']);
    Route::delete('/dasbor/super-admin/master-data/kategori/{kategori}', [KategoriInventarisController::class, 'destroy'])
        ->name('dasbor.super-admin.master-data.kategori.destroy')
        ->middleware(['auth', 'can:kelola-master-data']);

    // Master Data Inventaris Barang
    Route::get('/dasbor/super-admin/master-data/inventaris', [InventarisController::class, 'index'])
        ->name('dasbor.super-admin.master-data.inventaris')
        ->middleware(['auth', 'can:lihat-master-data']);
    Route::post('/dasbor/super-admin/master-data/inventaris', [InventarisController::class, 'store'])
        ->name('dasbor.super-admin.master-data.inventaris.store')
        ->middleware(['auth', 'can:kelola-inventaris']);
    Route::put('/dasbor/super-admin/master-data/inventaris/{inventaris}', [InventarisController::class, 'update'])
        ->name('dasbor.super-admin.master-data.inventaris.update')
        ->middleware(['auth', 'can:kelola-inventaris']);
    Route::patch('/dasbor/super-admin/master-data/inventaris/{inventaris}/jumlah', [InventarisController::class, 'updateJumlahInline'])
        ->name('dasbor.super-admin.master-data.inventaris.jumlah')
        ->middleware(['auth', 'can:kelola-inventaris']);
    Route::delete('/dasbor/super-admin/master-data/inventaris/{inventaris}', [InventarisController::class, 'destroy'])
        ->name('dasbor.super-admin.master-data.inventaris.destroy')
        ->middleware(['auth', 'can:kelola-inventaris']);
    Route::get('/dasbor/super-admin/master-data/inventaris/{inventaris}/qr', [InventarisController::class, 'qr'])
        ->name('dasbor.super-admin.master-data.inventaris.qr')
        ->middleware(['auth', 'can:lihat-master-data']);

    // Kelengkapan barang inventaris (Super Admin & Admin Fakultas)
    Route::post('/dasbor/super-admin/master-data/inventaris/{inventaris}/kelengkapan', [KelengkapanInventarisController::class, 'store'])
        ->name('dasbor.super-admin.master-data.inventaris.kelengkapan.store')
        ->middleware(['auth', 'can:kelola-kelengkapan-inventaris']);
    Route::put('/dasbor/super-admin/master-data/inventaris/{inventaris}/kelengkapan/{kelengkapan}', [KelengkapanInventarisController::class, 'update'])
        ->name('dasbor.super-admin.master-data.inventaris.kelengkapan.update')
        ->middleware(['auth', 'can:kelola-kelengkapan-inventaris']);
    Route::delete('/dasbor/super-admin/master-data/inventaris/{inventaris}/kelengkapan/{kelengkapan}', [KelengkapanInventarisController::class, 'destroy'])
        ->name('dasbor.super-admin.master-data.inventaris.kelengkapan.destroy')
        ->middleware(['auth', 'can:kelola-kelengkapan-inventaris']);

    // Master Data Organisasi Mahasiswa (Ormawa) & Arsip Dokumen / Perubahan
    Route::get('/dasbor/super-admin/master-data/ormawa', [OrmawaController::class, 'index'])
        ->name('dasbor.super-admin.master-data.ormawa')
        ->middleware(['auth', 'can:lihat-master-data']);
    Route::post('/dasbor/super-admin/master-data/ormawa', [OrmawaController::class, 'store'])
        ->name('dasbor.super-admin.master-data.ormawa.store')
        ->middleware(['auth', 'can:kelola-ormawa']);
    Route::get('/dasbor/super-admin/master-data/ormawa/{ormawa}', [OrmawaController::class, 'show'])
        ->name('dasbor.super-admin.master-data.ormawa.show')
        ->middleware(['auth', 'can:lihat-master-data']);
    Route::put('/dasbor/super-admin/master-data/ormawa/{ormawa}', [OrmawaController::class, 'update'])
        ->name('dasbor.super-admin.master-data.ormawa.update')
        ->middleware(['auth', 'can:kelola-ormawa']);
    Route::delete('/dasbor/super-admin/master-data/ormawa/{ormawa}', [OrmawaController::class, 'destroy'])
        ->name('dasbor.super-admin.master-data.ormawa.destroy')
        ->middleware(['auth', 'can:kelola-ormawa']);
    Route::post('/dasbor/super-admin/master-data/ormawa/{ormawa}/dokumen', [OrmawaController::class, 'simpanDokumen'])
        ->name('dasbor.super-admin.master-data.ormawa.dokumen.store')
        ->middleware(['auth', 'can:kelola-ormawa']);
    Route::delete('/dasbor/super-admin/master-data/ormawa/{ormawa}/dokumen/{dokumen}', [OrmawaController::class, 'hapusDokumen'])
        ->name('dasbor.super-admin.master-data.ormawa.dokumen.destroy')
        ->middleware(['auth', 'can:kelola-ormawa']);

    // Master Data Tagihan (Rekening Default Fakultas, Rekening Prodi, Katalog Item Tarif & Panel Ekspor)
    Route::get('/dasbor/super-admin/master-data/tagihan', [TagihanMasterController::class, 'index'])
        ->name('dasbor.super-admin.master-data.tagihan')
        ->middleware(['auth', 'can:lihat-master-data']);
    Route::put('/dasbor/super-admin/master-data/tagihan/rekening-fakultas', [TagihanMasterController::class, 'updateRekeningFakultas'])
        ->name('dasbor.super-admin.master-data.tagihan.rekening-fakultas')
        ->middleware(['auth', 'can:akses-super-admin']);
    Route::post('/dasbor/super-admin/master-data/tagihan/rekening-prodi', [TagihanMasterController::class, 'storeRekeningProdi'])
        ->name('dasbor.super-admin.master-data.tagihan.rekening-prodi.store')
        ->middleware(['auth', 'can:kelola-master-tagihan']);
    Route::delete('/dasbor/super-admin/master-data/tagihan/rekening-prodi/{rekening}', [TagihanMasterController::class, 'destroyRekeningProdi'])
        ->name('dasbor.super-admin.master-data.tagihan.rekening-prodi.destroy')
        ->middleware(['auth', 'can:kelola-master-tagihan']);
    Route::post('/dasbor/super-admin/master-data/tagihan/item', [TagihanMasterController::class, 'storeItem'])
        ->name('dasbor.super-admin.master-data.tagihan.item.store')
        ->middleware(['auth', 'can:kelola-master-tagihan']);
    Route::put('/dasbor/super-admin/master-data/tagihan/item/{item}', [TagihanMasterController::class, 'updateItem'])
        ->name('dasbor.super-admin.master-data.tagihan.item.update')
        ->middleware(['auth', 'can:kelola-master-tagihan']);
    Route::delete('/dasbor/super-admin/master-data/tagihan/item/{item}', [TagihanMasterController::class, 'destroyItem'])
        ->name('dasbor.super-admin.master-data.tagihan.item.destroy')
        ->middleware(['auth', 'can:kelola-master-tagihan']);

    // Manajemen Berita & Pengumuman Beranda Super Admin (M7-2)
    Route::get('/dasbor/super-admin/konten-beranda', [KontenBerandaController::class, 'index'])
        ->name('dasbor.super-admin.konten-beranda')
        ->middleware(['auth', 'can:akses-super-admin']);
    Route::get('/dasbor/super-admin/konten-beranda/daftar', [KontenBerandaController::class, 'index'])
        ->name('dasbor.super-admin.konten-beranda.index')
        ->middleware(['auth', 'can:akses-super-admin']);
    Route::get('/dasbor/super-admin/konten-beranda/tambah', [KontenBerandaController::class, 'create'])
        ->name('dasbor.super-admin.konten-beranda.create')
        ->middleware(['auth', 'can:akses-super-admin']);
    Route::post('/dasbor/super-admin/konten-beranda', [KontenBerandaController::class, 'store'])
        ->name('dasbor.super-admin.konten-beranda.store')
        ->middleware(['auth', 'can:akses-super-admin']);
    Route::get('/dasbor/super-admin/konten-beranda/{konten}/sunting', [KontenBerandaController::class, 'edit'])
        ->name('dasbor.super-admin.konten-beranda.edit')
        ->middleware(['auth', 'can:akses-super-admin']);
    Route::put('/dasbor/super-admin/konten-beranda/{konten}', [KontenBerandaController::class, 'update'])
        ->name('dasbor.super-admin.konten-beranda.update')
        ->middleware(['auth', 'can:akses-super-admin']);
    Route::delete('/dasbor/super-admin/konten-beranda/{konten}', [KontenBerandaController::class, 'destroy'])
        ->name('dasbor.super-admin.konten-beranda.destroy')
        ->middleware(['auth', 'can:akses-super-admin']);
    Route::post('/dasbor/super-admin/konten-beranda/{konten}/sematkan', [KontenBerandaController::class, 'toggleSematkan'])
        ->name('dasbor.super-admin.konten-beranda.sematkan')
        ->middleware(['auth', 'can:akses-super-admin']);

    // Manajemen Halaman Statis Profil & Kontak Super Admin (M7-2)
    Route::get('/dasbor/super-admin/halaman-statis', [HalamanStatisController::class, 'index'])
        ->name('dasbor.super-admin.halaman-statis')
        ->middleware(['auth', 'can:akses-super-admin']);
    Route::get('/dasbor/super-admin/halaman-statis/daftar', [HalamanStatisController::class, 'index'])
        ->name('dasbor.super-admin.halaman-statis.index')
        ->middleware(['auth', 'can:akses-super-admin']);
    Route::get('/dasbor/super-admin/halaman-statis/{halaman}/sunting', [HalamanStatisController::class, 'edit'])
        ->name('dasbor.super-admin.halaman-statis.edit')
        ->middleware(['auth', 'can:akses-super-admin']);
    Route::put('/dasbor/super-admin/halaman-statis/{halaman}', [HalamanStatisController::class, 'update'])
        ->name('dasbor.super-admin.halaman-statis.update')
        ->middleware(['auth', 'can:akses-super-admin']);

    // Registry Cuti Akademik (Super Admin, Admin Fakultas, Dekan, & Wakil Dekan)
    Route::get('/dasbor/cuti-akademik', [CutiAkademikController::class, 'index'])
        ->name('dasbor.cuti-akademik')
        ->middleware(['auth', 'can:lihat-cuti-akademik']);
    Route::get('/dasbor/cuti-akademik/mahasiswa', [CutiAkademikController::class, 'cariMahasiswa'])
        ->name('dasbor.cuti-akademik.mahasiswa')
        ->middleware(['auth', 'can:kelola-cuti-akademik']);
    Route::post('/dasbor/cuti-akademik', [CutiAkademikController::class, 'store'])
        ->name('dasbor.cuti-akademik.store')
        ->middleware(['auth', 'can:kelola-cuti-akademik']);

    // Alias kompatibilitas rute Cuti Akademik Super Admin
    Route::get('/dasbor/super-admin/cuti-akademik', [CutiAkademikController::class, 'index'])
        ->name('dasbor.super-admin.cuti-akademik')
        ->middleware(['auth', 'can:lihat-cuti-akademik']);
    Route::post('/dasbor/super-admin/cuti-akademik', [CutiAkademikController::class, 'store'])
        ->name('dasbor.super-admin.cuti-akademik.store')
        ->middleware(['auth', 'can:kelola-cuti-akademik']);

    // Pengaturan Sistem Terpusat Super Admin (M7-3)
    Route::get('/dasbor/super-admin/pengaturan-sistem', [PengaturanSistemController::class, 'index'])
        ->name('dasbor.super-admin.pengaturan-sistem')
        ->middleware(['auth', 'can:akses-super-admin']);
    Route::put('/dasbor/super-admin/pengaturan-sistem', [PengaturanSistemController::class, 'update'])
        ->name('dasbor.super-admin.pengaturan-sistem.update')
        ->middleware(['auth', 'can:akses-super-admin']);

    Route::get('/dasbor/super-admin/audit-log', [AuditLogController::class, 'index'])
        ->name('dasbor.super-admin.audit-log')
        ->middleware(['auth', 'can:lihat-audit-log']);

    // Manajemen Periode Akademik & Jadwal Layanan (Dekan & Super Admin)
    Route::get('/dasbor/super-admin/periode-akademik', [PeriodeAkademikController::class, 'index'])
        ->name('dasbor.super-admin.periode-akademik')
        ->middleware(['auth', 'can:lihat-periode-akademik']);

    Route::post('/dasbor/periode-akademik', [PeriodeAkademikController::class, 'storePeriode'])
        ->name('dasbor.periode-akademik.store')
        ->middleware(['auth', 'can:kelola-periode-akademik']);

    Route::put('/dasbor/periode-akademik/penomoran-surat', [PeriodeAkademikController::class, 'simpanPenomoranSurat'])
        ->name('dasbor.periode-akademik.penomoran.update')
        ->middleware(['auth', 'can:kelola-penomoran-surat']);

    Route::put('/dasbor/periode-akademik/{periode}', [PeriodeAkademikController::class, 'updatePeriode'])
        ->name('dasbor.periode-akademik.update')
        ->middleware(['auth', 'can:kelola-periode-akademik']);

    Route::post('/dasbor/periode-akademik/{periode}/aktifkan', [PeriodeAkademikController::class, 'aktifkanPeriode'])
        ->name('dasbor.periode-akademik.aktifkan')
        ->middleware(['auth', 'can:kelola-periode-akademik']);

    Route::post('/dasbor/periode-akademik/{periode}/jadwal', [PeriodeAkademikController::class, 'simpanJadwal'])
        ->name('dasbor.periode-akademik.jadwal')
        ->middleware(['auth', 'can:kelola-periode-akademik']);

    Route::post('/dasbor/periode-akademik/{periode}/agenda', [PeriodeAkademikController::class, 'simpanAgenda'])
        ->name('dasbor.periode-akademik.agenda')
        ->middleware(['auth', 'can:kelola-periode-akademik']);

    Route::delete('/dasbor/agenda-kalender/{agenda}', [PeriodeAkademikController::class, 'hapusAgenda'])
        ->name('dasbor.agenda-kalender.destroy')
        ->middleware(['auth', 'can:kelola-periode-akademik']);

    // Aksi Pengajuan & Pembatalan Relasi PA Mahasiswa
    Route::post('/profil/dosen-pa', [RelasiAkademikController::class, 'ajukanPa'])
        ->name('profil.dosen-pa.ajukan')
        ->middleware(['auth', 'akun.aktif', 'can:ajukan-relasi']);

    Route::post('/profil/dosen-pa/{relasi}/batal', [RelasiAkademikController::class, 'batalPa'])
        ->name('profil.dosen-pa.batal')
        ->middleware(['auth', 'akun.aktif']);

    // Aksi Pengelolaan Relasi Akademik (Dosen & Super Admin)
    Route::post('/relasi/{relasi}/konfirmasi', [RelasiAkademikController::class, 'konfirmasi'])
        ->name('relasi.konfirmasi')
        ->middleware(['auth', 'akun.aktif']);

    Route::post('/relasi/{relasi}/tolak', [RelasiAkademikController::class, 'tolak'])
        ->name('relasi.tolak')
        ->middleware(['auth', 'akun.aktif']);

    Route::post('/relasi/{relasi}/akhiri', [RelasiAkademikController::class, 'akhiri'])
        ->name('relasi.akhiri')
        ->middleware(['auth', 'akun.aktif']);

    Route::post('/relasi/override', [RelasiAkademikController::class, 'override'])
        ->name('relasi.override')
        ->middleware(['auth', 'akun.aktif']);

    // Aksi Penetapan, Pergantian, dan Pengakhiran Jabatan Dosen (Super Admin & Dekan)
    Route::post('/jabatan-dosen', [JabatanDosenController::class, 'store'])
        ->name('jabatan-dosen.simpan')
        ->middleware(['auth', 'akun.aktif']);

    Route::post('/jabatan-dosen/ganti', [JabatanDosenController::class, 'ganti'])
        ->name('jabatan-dosen.ganti')
        ->middleware(['auth', 'akun.aktif']);

    Route::post('/jabatan-dosen/{jabatan}/akhiri', [JabatanDosenController::class, 'akhiri'])
        ->name('jabatan-dosen.akhiri')
        ->middleware(['auth', 'akun.aktif']);

    // Aksi Detail, Pratinjau PDF, Unduh & Pembatalan Dokumen Resmi (Milestone 3 & Milestone 4)
    Route::get('/dokumen/{dokumen}', [DokumenController::class, 'show'])
        ->name('dokumen.show')
        ->middleware(['auth', 'akun.aktif']);

    Route::get('/dokumen/{dokumen}/lihat', [DokumenController::class, 'lihat'])
        ->name('dokumen.lihat')
        ->middleware(['auth', 'akun.aktif']);

    Route::get('/dokumen/{dokumen}/unduh', [DokumenController::class, 'unduh'])
        ->name('dokumen.unduh')
        ->middleware(['auth', 'akun.aktif']);

    Route::post('/dokumen/{dokumen}/batalkan', [DokumenController::class, 'batalkan'])
        ->name('dokumen.batalkan')
        ->middleware(['auth', 'akun.aktif']);

    // Ekspor Master Spreadsheet Yudisium 8 Kolom (M6-6)
    Route::get('/dasbor/yudisium/ekspor-master', [YudisiumController::class, 'eksporMaster'])
        ->name('yudisium.ekspor-master')
        ->middleware(['auth', 'akun.aktif']);

    // Aksi Pengelolaan Akun (Khusus Super Admin)
    Route::post('/dasbor/super-admin/kelola-akun/{user}/nonaktifkan', [KelolaAkunController::class, 'nonaktifkan'])
        ->name('dasbor.super-admin.kelola-akun.nonaktifkan')
        ->middleware(['auth', 'can:kelola-akun']);

    Route::post('/dasbor/super-admin/kelola-akun/{user}/aktifkan', [KelolaAkunController::class, 'aktifkan'])
        ->name('dasbor.super-admin.kelola-akun.aktifkan')
        ->middleware(['auth', 'can:kelola-akun']);

    Route::post('/dasbor/super-admin/kelola-akun/{user}/perpanjang', [KelolaAkunController::class, 'perpanjang'])
        ->name('dasbor.super-admin.kelola-akun.perpanjang')
        ->middleware(['auth', 'can:kelola-akun']);

    Route::post('/dasbor/super-admin/kelola-akun/{user}/reset-2fa', [KelolaAkunController::class, 'resetDuaLangkah'])
        ->name('dasbor.super-admin.kelola-akun.reset-2fa')
        ->middleware(['auth', 'can:kelola-akun']);

    Route::delete('/dasbor/super-admin/kelola-akun/{user}', [KelolaAkunController::class, 'hapusPermanen'])
        ->name('dasbor.super-admin.kelola-akun.hapus')
        ->middleware(['auth', 'can:kelola-akun']);

    Route::post('/dasbor/super-admin/kelola-akun/{user}/ubah-identitas', [KelolaAkunController::class, 'ubahIdentitas'])
        ->name('dasbor.super-admin.kelola-akun.ubah-identitas')
        ->middleware(['auth', 'can:kelola-akun']);

    Route::post('/dasbor/super-admin/kelola-akun/{user}/peran', [KelolaAkunController::class, 'perbaruiPeran'])
        ->name('dasbor.super-admin.kelola-akun.peran')
        ->middleware(['auth', 'can:kelola-akun']);

    Route::post('/dasbor/super-admin/kelola-akun/{user}/berkas-profil', [KelolaAkunController::class, 'gantiBerkasProfil'])
        ->name('dasbor.super-admin.kelola-akun.ganti-berkas-profil')
        ->middleware(['auth', 'can:kelola-akun']);

    // Aksi Autentikasi Dua Langkah pada Profil
    Route::post('/profil/dua-faktor/aktifkan', [TwoFactorController::class, 'enable'])
        ->name('profil.two-factor.enable')
        ->middleware(['auth', 'akun.aktif']);

    Route::post('/profil/dua-faktor/konfirmasi', [TwoFactorController::class, 'confirm'])
        ->name('profil.two-factor.confirm')
        ->middleware(['auth', 'akun.aktif']);

    Route::post('/profil/dua-faktor/buat-ulang-kode', [TwoFactorController::class, 'regenerateRecoveryCodes'])
        ->name('profil.two-factor.recovery-codes')
        ->middleware(['auth', 'akun.aktif']);

    Route::post('/profil/dua-faktor/nonaktifkan', [TwoFactorController::class, 'disable'])
        ->name('profil.two-factor.disable')
        ->middleware(['auth', 'akun.aktif']);
});

/*
|--------------------------------------------------------------------------
| Galeri Desain Komponen UI (Tahap 1) & Templat Halaman Standar (Tahap 5)
|--------------------------------------------------------------------------
*/
Route::get('/_ui', function () {
    if (! app()->environment(['local', 'testing'])) {
        abort(403, 'Akses galeri komponen hanya diizinkan untuk pengembang dan pengujian lokal.');
    }

    return view('galeri-ui');
})->name('ui.galeri');

Route::get('/_ui/templat/daftar', function () {
    if (! app()->environment(['local', 'testing'])) {
        abort(403, 'Akses templat UI hanya diizinkan pada lingkungan lokal dan pengujian.');
    }

    return view('templat.daftar');
})->name('ui.templat.daftar');

Route::get('/_ui/templat/detail-pengajuan', function () {
    if (! app()->environment(['local', 'testing'])) {
        abort(403, 'Akses templat UI hanya diizinkan pada lingkungan lokal dan pengujian.');
    }

    return view('templat.detail-pengajuan');
})->name('ui.templat.detail-pengajuan');

Route::get('/_ui/templat/formulir-bertahap', function () {
    if (! app()->environment(['local', 'testing'])) {
        abort(403, 'Akses templat UI hanya diizinkan pada lingkungan lokal dan pengujian.');
    }

    return view('templat.formulir-bertahap');
})->name('ui.templat.formulir-bertahap');

Route::get('/_ui/templat/detail-dokumen', function () {
    if (! app()->environment(['local', 'testing'])) {
        abort(403, 'Akses templat UI hanya diizinkan pada lingkungan lokal dan pengujian.');
    }

    return view('templat.detail-dokumen');
})->name('ui.templat.detail-dokumen');
