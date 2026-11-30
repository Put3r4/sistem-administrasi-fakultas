<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\PastikanDuaLangkahAktif;
use App\Models\AuditLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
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
        ]);

        $middleware->web(append: [
            PastikanDuaLangkahAktif::class,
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

        $exceptions->render(function (AuthorizationException $e, Request $request) use ($catatDanRender403) {
            return $catatDanRender403($e, $request);
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) use ($catatDanRender403) {
            return $catatDanRender403($e, $request);
        });

        $exceptions->render(function (HttpException $e, Request $request) use ($catatDanRender403) {
            if ($e->getStatusCode() === 403) {
                return $catatDanRender403($e, $request);
            }

            return null;
        });
    })->create();
