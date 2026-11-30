<?php

namespace App\Http\Controllers\Auth;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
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

        // Cari data pengguna berdasarkan NIM (khusus mahasiswa) atau alamat email
        if (preg_match('/^[0-9]+$/', $identitas)) {
            $user = User::whereHas('profilMahasiswa', fn ($q) => $q->where('nim', $identitas))->first()
                ?? User::where('email', $identitas)->first();
        } else {
            $user = User::where('email', $identitas)->first();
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
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->forget(['peran_aktif', 'tampilan_peran', 'mode_pratinjau']);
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
     * Proses keluar (logout).
     */
    public function logout(Request $request): RedirectResponse
    {
        if ($user = Auth::user()) {
            AuditLog::catat(
                'logout',
                'User',
                (string) $user->id,
                [],
                $user
            );
        }

        Auth::logout();

        $request->session()->forget(['peran_aktif', 'tampilan_peran', 'mode_pratinjau']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda')->with('status', 'Anda telah berhasil keluar dari sistem.');
    }
}
