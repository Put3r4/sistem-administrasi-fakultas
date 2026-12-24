<?php

namespace App\Http\Middleware;

use App\Enums\PeranKode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PastikanDuaLangkahAktif
{
    /**
     * Tangani permintaan masuk.
     *
     * Apabila FRS_2FA_WAJIB aktif di environment, maka empat peran pimpinan:
     * Super Admin, Admin Fakultas, Dekan, dan Wakil Dekan
     * wajib mengaktifkan dan mengonfirmasi autentikasi dua langkah (TOTP).
     * Jika belum aktif, akses dibatasi hanya ke halaman profil / 2FA dan logout.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        // Periksa apakah kebijakan 2FA wajib diaktifkan secara global
        if (! config('frs.dua_faktor_wajib', false)) {
            return $next($request);
        }

        // Periksa apakah pengguna memiliki salah satu peran pimpinan
        $peranPimpinan = [
            PeranKode::SuperAdmin,
            PeranKode::AdminFakultas,
            PeranKode::Dekan,
            PeranKode::WakilDekan,
        ];

        $adalahPimpinan = collect($peranPimpinan)->contains(fn ($p) => $user->punyaPeranDiDb($p));

        if (! $adalahPimpinan) {
            return $next($request);
        }

        // Jika pimpinan dan 2FA sudah aktif & dikonfirmasi, lanjutkan
        if ($user->hasEnabledTwoFactorAuthentication()) {
            return $next($request);
        }

        // Rute yang dikecualikan (profil, autentikasi 2FA, logout, status akun, keep-alive sesi)
        if (
            $request->routeIs('profil*') ||
            $request->routeIs('logout') ||
            $request->routeIs('sesi.tetap-aktif') ||
            $request->routeIs('two-factor*') ||
            $request->routeIs('status-akun*') ||
            $request->is('user/two-factor*') ||
            $request->is('user/confirmed-two-factor-authentication*')
        ) {
            return $next($request);
        }

        // Alihkan pimpinan ke halaman profil untuk mengaktifkan 2FA
        return redirect()->route('profil')->with(
            'warning',
            'Akun peran pimpinan diwajibkan mengaktifkan dan mengonfirmasi Autentikasi Dua Langkah (TOTP) demi keamanan sistem sebelum dapat mengakses fitur lainnya.'
        );
    }
}
