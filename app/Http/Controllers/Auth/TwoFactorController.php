<?php

namespace App\Http\Controllers\Auth;

use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\MenuHelper;
use App\Support\SesiKeamananHelper;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

class TwoFactorController extends Controller
{
    /**
     * Tampilkan antarmuka tantangan 2FA saat proses masuk (login).
     */
    public function showChallenge(Request $request): View|RedirectResponse
    {
        $userId = $request->session()->get('login.id');

        if (! $userId || ! User::find($userId)) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    /**
     * Verifikasi kode TOTP atau kode pemulihan saat masuk.
     */
    public function verifyChallenge(Request $request, TwoFactorAuthenticationProvider $provider): RedirectResponse
    {
        $userId = $request->session()->get('login.id');
        $remember = $request->session()->get('login.remember', false);

        if (! $userId || ! ($user = User::find($userId))) {
            return redirect()->route('login');
        }

        $throttleKey = Str::transliterate('2fa_login|'.$request->ip().'|'.$userId);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'code' => "Terlalu banyak percobaan autentikasi. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $code = $request->input('code');
        $recoveryCode = $request->input('recovery_code');

        if (empty($code) && empty($recoveryCode)) {
            return back()->withErrors([
                'code' => 'Masukkan kode autentikasi 6-digit atau kode pemulihan.',
            ]);
        }

        $berhasil = false;
        $metode = 'totp';

        // 1. Verifikasi kode TOTP 6-digit
        if (! empty($code)) {
            try {
                $secret = decrypt($user->two_factor_secret);
                if ($provider->verify($secret, $code)) {
                    $berhasil = true;
                    $metode = 'totp';
                }
            } catch (\Throwable) {
                $berhasil = false;
            }
        }

        // 2. Verifikasi kode pemulihan (sekali pakai)
        if (! $berhasil && ! empty($recoveryCode)) {
            $recoveryCodes = $user->recoveryCodes();
            $bersihInput = str_replace('-', '', trim($recoveryCode));

            $matchedCode = collect($recoveryCodes)->first(function ($rc) use ($bersihInput, $recoveryCode) {
                return hash_equals($rc, trim($recoveryCode)) || hash_equals(str_replace('-', '', $rc), $bersihInput);
            });

            if ($matchedCode) {
                $berhasil = true;
                $metode = 'recovery_code';
                $user->replaceRecoveryCode($matchedCode);
            }
        }

        if (! $berhasil) {
            RateLimiter::hit($throttleKey);

            return back()->withErrors([
                'code' => 'Kode autentikasi atau kode pemulihan yang Anda masukkan tidak valid.',
            ]);
        }

        // Berhasil autentikasi: bersihkan pembatasan laju dan sesi tantangan
        RateLimiter::clear($throttleKey);
        $request->session()->forget(['login.id', 'login.remember']);

        $guard = Auth::guard('web');
        if ($guard instanceof SessionGuard) {
            $guard->setRememberDuration(SesiKeamananHelper::durasiIngatSayaMenit());
        }

        Auth::login($user, (bool) $remember);
        $request->session()->regenerate();
        SesiKeamananHelper::tandaiSesiBaruLogin($request, (bool) $remember);
        $request->session()->forget(['peran_aktif', 'tampilan_peran', 'mode_pratinjau', 'frs_nav_session_token']);
        MenuHelper::buatTokenSesiNavigasiBaru();
        if ($peranBawaan = $user->peranBawaan()) {
            $request->session()->put('peran_aktif', $peranBawaan);
        }

        AuditLog::catat(
            aksi: 'login_sukses_2fa',
            objekTipe: 'User',
            objekId: (string) $user->id,
            data: ['metode' => $metode],
            pelaku: $user
        );

        $statusStr = is_string($user->status_akun) ? $user->status_akun : $user->status_akun?->value;
        if ($statusStr === StatusAkun::Menunggu->value || $statusStr === StatusAkun::Ditolak->value) {
            return redirect()->route('status-akun');
        }

        return redirect()->intended(route('dasbor'));
    }

    /**
     * Aktifkan autentikasi dua langkah pada profil pengguna.
     */
    public function enable(Request $request, EnableTwoFactorAuthentication $enable): RedirectResponse
    {
        $user = $request->user();

        $enable($user);

        return back()
            ->with('status', 'two-factor-setup')
            ->with('sukses', 'Kunci rahasia dua langkah berhasil dibuat. Pindai kode QR atau masukkan kunci rahasia manual, lalu konfirmasi dengan kode 6-digit.');
    }

    /**
     * Konfirmasi kode 6 digit untuk mengaktifkan 2FA secara permanen.
     */
    public function confirm(Request $request, ConfirmTwoFactorAuthentication $confirm): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string'],
        ], [
            'code.required' => 'Kode verifikasi 6 digit wajib diisi.',
        ]);

        $user = $request->user();

        try {
            $confirm($user, $request->input('code'));
        } catch (ValidationException) {
            return back()
                ->withErrors(['code' => 'Kode autentikasi tidak valid atau sudah kedaluwarsa.'])
                ->with('status', 'two-factor-setup');
        }

        AuditLog::catat(
            aksi: 'aktifkan_dua_langkah',
            objekTipe: 'User',
            objekId: (string) $user->id,
            data: [],
            pelaku: $user
        );

        return back()
            ->with('status', 'two-factor-confirmed')
            ->with('sukses', 'Autentikasi dua langkah (TOTP) berhasil diaktifkan! Simpan kode pemulihan berikut di tempat yang aman.');
    }

    /**
     * Buat ulang kode pemulihan darurat (recovery codes).
     */
    public function regenerateRecoveryCodes(Request $request, GenerateNewRecoveryCodes $generate): RedirectResponse
    {
        $user = $request->user();

        $generate($user);

        AuditLog::catat(
            aksi: 'regenerasi_recovery_codes',
            objekTipe: 'User',
            objekId: (string) $user->id,
            data: [],
            pelaku: $user
        );

        return back()
            ->with('status', 'recovery-codes-generated')
            ->with('sukses', 'Kode pemulihan baru berhasil dibuat. Harap salin dan simpan di tempat yang aman.');
    }

    /**
     * Nonaktifkan autentikasi dua langkah (wajib kata sandi pengguna).
     */
    public function disable(Request $request, DisableTwoFactorAuthentication $disable): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ], [
            'password.required' => 'Kata sandi saat ini wajib diisi untuk menonaktifkan autentikasi dua langkah.',
            'password.current_password' => 'Kata sandi saat ini yang Anda masukkan tidak cocok.',
        ]);

        $user = $request->user();

        $disable($user);

        AuditLog::catat(
            aksi: 'nonaktifkan_dua_langkah',
            objekTipe: 'User',
            objekId: (string) $user->id,
            data: [],
            pelaku: $user
        );

        return back()->with('sukses', 'Autentikasi dua langkah telah berhasil dinonaktifkan.');
    }
}
