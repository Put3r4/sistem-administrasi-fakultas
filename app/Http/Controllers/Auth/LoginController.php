<?php

namespace App\Http\Controllers\Auth;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\MenuHelper;
use App\Support\SesiKeamananHelper;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Tampilkan formulir masuk (login).
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user->status_akun === StatusAkun::Menunggu->value || $user->status_akun === StatusAkun::Ditolak->value) {
                return redirect()->route('status-akun');
            }

            return redirect()->route('dasbor');
        }

        return view('auth.login');
    }

    /**
     * Proses autentikasi masuk dengan pemeriksaan status akun dan pembatasan laju.
     */
    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'NIM atau alamat email wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $identitas = trim((string) $request->input('email'));

        if (! preg_match('/^[0-9]+$/', $identitas) && ! filter_var($identitas, FILTER_VALIDATE_EMAIL)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Masukkan NIM (angka saja) atau alamat email yang valid, misalnya nama@email.com.',
                ]);
        }

        $throttleKey = Str::transliterate(Str::lower($identitas).'|'.$request->ip());

        // Pemeriksaan pembatasan laju bawaan Laravel (5 percobaan per menit)
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
                ]);
        }

        $password = $request->input('password');
        $remember = $request->boolean('remember');

        // Cari data pengguna berdasarkan NIM (khusus mahasiswa) atau alamat email (tanpa membedakan huruf besar/kecil)
        $emailKecil = Str::lower($identitas);

        if (preg_match('/^[0-9]+$/', $identitas)) {
            $user = User::whereHas('profilMahasiswa', fn ($q) => $q->where('nim', $identitas))->first()
                ?? User::whereRaw('LOWER(email) = ?', [$emailKecil])->first();
        } else {
            $user = User::whereRaw('LOWER(email) = ?', [$emailKecil])->first();
        }

        // Pemeriksaan kecocokan kredensial
        if (! $user || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Kredensial yang Anda masukkan tidak cocok dengan data kami.',
                ]);
        }

        // Akun Super Admin tidak pernah kedaluwarsa
        $isSuperAdmin = $user->punyaPeran(PeranKode::SuperAdmin);

        // Pemeriksaan masa berlaku akun
        if (! $isSuperAdmin && $user->apakahKedaluwarsa()) {
            if ($user->status_akun !== StatusAkun::Nonaktif->value) {
                $user->update(['status_akun' => StatusAkun::Nonaktif->value]);
                AuditLog::catat(
                    'akun_kedaluwarsa',
                    'User',
                    (string) $user->id,
                    ['alasan' => 'Masa berlaku akun telah habis saat mencoba login.'],
                    $user
                );
            }

            RateLimiter::clear($throttleKey);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Masa berlaku akun telah habis, hubungi Super Admin.',
                ]);
        }

        // Pemeriksaan status akun nonaktif
        $statusStr = is_string($user->status_akun) ? $user->status_akun : $user->status_akun?->value;
        if ($statusStr === StatusAkun::Nonaktif->value) {
            RateLimiter::clear($throttleKey);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Akun dinonaktifkan. Hubungi Super Admin untuk informasi lebih lanjut.',
                ]);
        }

        // Jalur Autentikasi Dua Langkah (2FA / TOTP)
        if ($user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put([
                'login.id' => $user->getKey(),
                'login.remember' => $remember,
            ]);

            RateLimiter::clear($throttleKey);

            return redirect()->route('two-factor.login');
        }

        // Autentikasi masuk langsung (tanpa 2FA) dan perbarui sesi
        $guard = Auth::guard('web');
        if ($guard instanceof SessionGuard) {
            $guard->setRememberDuration(SesiKeamananHelper::durasiIngatSayaMenit());
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();
        SesiKeamananHelper::tandaiSesiBaruLogin($request, $remember);
        $request->session()->forget(['peran_aktif', 'tampilan_peran', 'mode_pratinjau', 'frs_nav_session_token']);
        MenuHelper::buatTokenSesiNavigasiBaru();
        if ($peranBawaan = $user->peranBawaan()) {
            $request->session()->put('peran_aktif', $peranBawaan);
        }
        RateLimiter::clear($throttleKey);

        AuditLog::catat(
            'login_sukses',
            'User',
            (string) $user->id,
            ['status_akun' => $statusStr],
            $user
        );

        // Akun menunggu verifikasi atau ditolak hanya boleh melihat /status-akun
        if ($statusStr === StatusAkun::Menunggu->value || $statusStr === StatusAkun::Ditolak->value) {
            return redirect()->route('status-akun');
        }

        return redirect()->intended(route('dasbor'));
    }

    /**
     * Endpoint heartbeat untuk menjaga sesi server tetap segar selama pengguna aktif berinteraksi.
     */
    public function tetapAktif(Request $request): JsonResponse
    {
        $user = $request->user();
        $batasMenit = SesiKeamananHelper::durasiIdleMenit($user instanceof User ? $user : null);

        if ($request->hasSession()) {
            $request->session()->put(SesiKeamananHelper::SESSION_KEY_AKTIVITAS_SERVER, now()->getTimestamp());
        }

        return response()->json([
            'status' => 'alive',
            'batas_idle_menit' => $batasMenit,
            'ingat_saya' => SesiKeamananHelper::apakahIngatSayaAktif($request),
        ]);
    }

    /**
     * Berikan token CSRF segar bagi halaman autentikasi tamu agar formulir yang dibiarkan
     * terbuka melampaui batas waktu sesi tetap berhasil dikirim pada percobaan pertama.
     */
    public function tokenCsrf(Request $request): JsonResponse
    {
        return response()
            ->json([
                'token' => $request->session()->token(),
            ])
            ->withHeaders([
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => 'Sat, 01 Jan 2000 00:00:00 GMT',
            ]);
    }

    /**
     * Proses keluar (logout) manual maupun otomatis karena tidak aktif (reason=timeout).
     */
    public function logout(Request $request): RedirectResponse|JsonResponse
    {
        $adalahTimeout = $request->query('reason') === 'timeout' || $request->input('reason') === 'timeout';
        $user = Auth::user();

        if ($user instanceof User) {
            $batasMenit = SesiKeamananHelper::durasiIdleMenit($user);

            if ($adalahTimeout) {
                AuditLog::catat(
                    'logout_timeout',
                    'User',
                    (string) $user->id,
                    [
                        'sumber' => 'client_idle',
                        'batas_menit' => $batasMenit,
                    ],
                    $user
                );
            } else {
                AuditLog::catat(
                    'logout',
                    'User',
                    (string) $user->id,
                    [],
                    $user
                );
            }
        } else {
            $batasInput = $request->integer('batas_menit');
            $batasMenit = in_array($batasInput, [5, 10], true)
                ? $batasInput
                : SesiKeamananHelper::durasiIdleMenit(null);
        }

        Auth::logout();

        $request->session()->forget([
            'peran_aktif',
            'tampilan_peran',
            'mode_pratinjau',
            'frs_nav_session_token',
            SesiKeamananHelper::SESSION_KEY_INGAT_SAYA,
            SesiKeamananHelper::SESSION_KEY_AKTIVITAS_SERVER,
        ]);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($adalahTimeout) {
            $pesan = SesiKeamananHelper::pesanTimeout($batasMenit);
            $request->session()->flash('peringatan_sesi', $pesan);

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'logged_out',
                    'message' => $pesan,
                    'redirect' => route('login'),
                ]);
            }

            return redirect()->route('login');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'logged_out',
                'redirect' => route('beranda'),
            ]);
        }

        return redirect()->route('beranda')->with('status', 'Anda telah berhasil keluar dari sistem.');
    }
}
