<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class LupaKataSandiController extends Controller
{
    private const PESAN_GENERIK = 'Jika alamat email tersebut terdaftar dan dapat menerima surel, tautan reset kata sandi telah dikirim. Periksa kotak masuk dan folder spam.';

    /**
     * Tampilkan formulir permintaan tautan reset.
     */
    public function tampilkanFormPermintaan(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Kirim tautan reset ke email terdaftar (respon selalu generik).
     */
    public function kirimTautan(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
        ]);

        $email = Str::lower(trim((string) $request->input('email')));
        $throttleKey = Str::transliterate('lupa-kata-sandi|'.$email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
                ]);
        }

        RateLimiter::hit($throttleKey, 60);

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user instanceof User && filled($user->email)) {
            $status = Password::broker()->sendResetLink(['email' => $user->email]);

            if ($status === Password::RESET_LINK_SENT) {
                AuditLog::catat(
                    'minta_reset_kata_sandi',
                    'User',
                    (string) $user->id,
                    [],
                    $user
                );
            }
        }

        return back()->with('status', self::PESAN_GENERIK);
    }

    /**
     * Tampilkan formulir kata sandi baru dari tautan email.
     */
    public function tampilkanFormReset(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    /**
     * Simpan kata sandi baru setelah token divalidasi broker.
     */
    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)->letters()->mixedCase()->numbers()],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $email = Str::lower(trim((string) $request->input('email')));
        $throttleKey = Str::transliterate('reset-kata-sandi|'.$email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
                ]);
        }

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user instanceof User || blank($user->email)) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Tautan reset tidak valid atau telah kedaluwarsa. Ajukan permintaan baru.',
                ]);
        }

        $status = Password::broker()->reset(
            [
                'email' => $user->email,
                'password' => $request->input('password'),
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $request->input('token'),
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                $this->hapusSesiPengguna($user);

                event(new PasswordReset($user));

                AuditLog::catat(
                    'reset_kata_sandi',
                    'User',
                    (string) $user->id,
                    [],
                    $user
                );
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            RateLimiter::clear($throttleKey);

            return redirect()
                ->route('login')
                ->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.');
        }

        RateLimiter::hit($throttleKey, 60);

        return back()
            ->withInput($request->only('email'))
            ->withErrors([
                'email' => 'Tautan reset tidak valid atau telah kedaluwarsa. Ajukan permintaan baru.',
            ]);
    }

    /**
     * Hapus sesi database pengguna agar perangkat lain wajib masuk ulang.
     */
    private function hapusSesiPengguna(User $user): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $tabel = config('session.table', 'sessions');

        DB::table($tabel)->where('user_id', $user->id)->delete();
    }
}
