<?php

use App\Http\Middleware\CegahCacheHalamanTamu;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\PastikanDuaLangkahAktif;
use App\Http\Middleware\PeriksaBatasWaktuSesi;
use App\Http\Middleware\SecurityHeaders;
use App\Models\AuditLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'akun.aktif' => EnsureAccountIsActive::class,
            'dua_faktor.wajib' => PastikanDuaLangkahAktif::class,
            'sesi.idle' => PeriksaBatasWaktuSesi::class,
        ]);

        $middleware->web(append: [
            CegahCacheHalamanTamu::class,
            PeriksaBatasWaktuSesi::class,
            PastikanDuaLangkahAktif::class,
            SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $catatDanRender403 = function (Throwable $e, Request $request) {
            $user = $request->user();
            $userKey = $user ? "user:{$user->id}" : 'ip:'.($request->ip() ?? 'unknown');
            $cacheKey = "audit_403:{$userKey}:{$request->path()}";

            if (Schema::hasTable('audit_log')) {
                if (Cache::add($cacheKey, true, now()->addMinutes(2))) {
                    try {
                        AuditLog::catat(
                            aksi: 'akses_ditolak',
                            objekTipe: 'Rute',
                            objekId: $request->path(),
                            data: [
                                'rute' => $request->path(),
                                'peran' => $user ? $user->perans->pluck('kode')->all() : [],
                                'metode' => $request->method(),
                                'pesan' => $e->getMessage() ?: 'Akses tidak diizinkan.',
                            ],
                            pelaku: $user,
                            ip: $request->ip()
                        );
                    } catch (Throwable) {
                        // Tidak menghentikan proses response jika pencatatan audit log terkendala
                    }
                }
            }

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage() ?: 'Akses tidak diizinkan.',
                ], 403);
            }

            return response()->view('errors.403', [
                'exception' => $e,
            ], 403);
        };

        $tanganiSesiKedaluwarsa419 = function (Request $request) {
            $pesan419 = 'Sesi keamanan Anda telah berakhir karena tidak ada aktivitas. Silakan masuk kembali untuk melanjutkan.';

            if ($request->is('api/*') || $request->expectsJson()) {
                if ($request->hasSession()) {
                    $request->session()->flash('peringatan_sesi', $pesan419);
                }

                return response()->json([
                    'message' => $pesan419,
                    'redirect' => route('login', ['alasan' => 'sesi-berakhir']),
                ], 419);
            }

            if ($request->hasSession()) {
                $request->session()->regenerateToken();

                $pengalihan = redirect()->route('login')->with('peringatan_sesi', $pesan419);

                if ($request->is('login') && $request->isMethod('POST')) {
                    $pengalihan->withInput($request->only('email', 'remember'));
                }

                return $pengalihan;
            }

            return redirect()->route('login', ['alasan' => 'sesi-berakhir']);
        };

        $exceptions->render(function (TokenMismatchException $e, Request $request) use ($tanganiSesiKedaluwarsa419) {
            return $tanganiSesiKedaluwarsa419($request);
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) use ($catatDanRender403) {
            return $catatDanRender403($e, $request);
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) use ($catatDanRender403) {
            return $catatDanRender403($e, $request);
        });

        $exceptions->render(function (HttpException $e, Request $request) use ($catatDanRender403, $tanganiSesiKedaluwarsa419) {
            if ($e->getStatusCode() === 403) {
                return $catatDanRender403($e, $request);
            }

            if ($e->getStatusCode() === 419) {
                return $tanganiSesiKedaluwarsa419($request);
            }

            return null;
        });
    })->create();
