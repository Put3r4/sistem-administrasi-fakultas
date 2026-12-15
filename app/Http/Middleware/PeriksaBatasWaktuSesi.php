<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\SesiKeamananHelper;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PeriksaBatasWaktuSesi
{
    /**
     * Tegakkan batas tidak aktif (idle timeout) di sisi server sesuai kelompok peran pengguna.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $request->hasSession()) {
            return $next($request);
        }

        if ($request->routeIs('logout')) {
            return $next($request);
        }

        $sekarang = now()->getTimestamp();

        if (SesiKeamananHelper::apakahIngatSayaAktif($request)) {
            $request->session()->put(SesiKeamananHelper::SESSION_KEY_INGAT_SAYA, true);
            $request->session()->put(SesiKeamananHelper::SESSION_KEY_AKTIVITAS_SERVER, $sekarang);

            return $next($request);
        }

        $batasMenit = SesiKeamananHelper::durasiIdleMenit($user);
        $batasDetik = $batasMenit * 60;
        $terakhirAktif = $request->session()->get(SesiKeamananHelper::SESSION_KEY_AKTIVITAS_SERVER);

        if ($terakhirAktif !== null && ($sekarang - (int) $terakhirAktif) >= $batasDetik) {
            AuditLog::catat(
                aksi: 'logout_timeout',
                objekTipe: 'User',
                objekId: (string) $user->id,
                data: [
                    'sumber' => 'server_idle',
                    'batas_menit' => $batasMenit,
                ],
                pelaku: $user,
                ip: $request->ip()
            );

            Auth::guard('web')->logout();

            $request->session()->forget([
                'peran_aktif',
                'tampilan_peran',
                'mode_pratinjau',
                'frs_nav_session_token',
                SesiKeamananHelper::SESSION_KEY_INGAT_SAYA,
                SesiKeamananHelper::SESSION_KEY_AKTIVITAS_SERVER,
            ]);

            $pesan = SesiKeamananHelper::pesanTimeout($batasMenit);

            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->flash('peringatan_sesi', $pesan);

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'status' => 'timeout',
                    'message' => $pesan,
                    'redirect' => route('login'),
                ], 401);
            }

            return redirect()->route('login');
        }

        $request->session()->put(SesiKeamananHelper::SESSION_KEY_AKTIVITAS_SERVER, $sekarang);

        return $next($request);
    }
}
