<?php

namespace App\Http\Middleware;

use App\Enums\StatusAkun;
use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        // 1. Akun Super Admin tidak pernah kedaluwarsa
        if ($user->punyaPeranDiDb('super_admin')) {
            return $next($request);
        }

        // 2. Pemeriksaan masa berlaku akun
        if ($user->apakahKedaluwarsa()) {
            if ($user->status_akun !== StatusAkun::Nonaktif->value) {
                $user->update(['status_akun' => StatusAkun::Nonaktif->value]);
                AuditLog::catat(
                    'akun_kedaluwarsa',
                    'User',
                    (string) $user->id,
                    ['alasan' => 'Masa berlaku akun telah habis saat mengakses sistem.'],
                    $user
                );
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Masa berlaku akun telah habis, hubungi Super Admin.',
            ]);
        }

        // 3. Pemeriksaan akun nonaktif
        $statusStr = is_string($user->status_akun) ? $user->status_akun : $user->status_akun?->value;
        if ($statusStr === StatusAkun::Nonaktif->value) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun dinonaktifkan. Hubungi Super Admin untuk informasi lebih lanjut.',
            ]);
        }

        // 4. Akun menunggu verifikasi atau ditolak hanya boleh mengakses halaman status-akun dan keluar
        if ($statusStr === StatusAkun::Menunggu->value || $statusStr === StatusAkun::Ditolak->value) {
            if (
                $request->routeIs('status-akun*')
                || $request->routeIs('logout')
                || $request->routeIs('sesi.tetap-aktif')
                || $request->routeIs('berkas.lihat')
            ) {
                return $next($request);
            }

            return redirect()->route('status-akun');
        }

        return $next($request);
    }
}
