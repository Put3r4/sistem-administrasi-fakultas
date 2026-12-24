<?php

namespace App\Http\Controllers;

use App\Services\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebPushController extends Controller
{
    public function __construct(
        protected WebPushService $webPushService
    ) {}

    /**
     * Kembalikan status konfigurasi Web Push dan VAPID public key untuk perangkat pengguna aktif.
     */
    public function konfigurasi(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'tersedia' => $this->webPushService->dikonfigurasi(),
            'public_key' => $this->webPushService->dikonfigurasi() ? $this->webPushService->kunciPublik() : null,
            'jumlah_perangkat' => $user ? $user->pushSubscriptions()->count() : 0,
        ]);
    }

    /**
     * Daftarkan atau perbarui langganan Web Push (opt-in) untuk perangkat pengguna aktif.
     */
    public function simpan(Request $request): JsonResponse
    {
        if (! $this->webPushService->dikonfigurasi()) {
            return response()->json([
                'pesan' => 'Notifikasi Web Push belum dikonfigurasi pada server.',
            ], 503);
        }

        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'max:2000', 'url:https,http'],
            'keys' => ['required', 'array'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'content_encoding' => ['nullable', 'string', 'in:aes128gcm,aesgcm'],
        ], [
            'endpoint.required' => 'Endpoint langganan Web Push wajib disertakan.',
            'endpoint.url' => 'Endpoint langganan Web Push tidak valid.',
            'keys.p256dh.required' => 'Kunci publik perangkat wajib disertakan.',
            'keys.auth.required' => 'Token autentikasi perangkat wajib disertakan.',
        ]);

        $user = $request->user();
        $subscription = $this->webPushService->simpanLangganan(
            user: $user,
            data: [
                'endpoint' => $validated['endpoint'],
                'public_key' => $validated['keys']['p256dh'],
                'auth_token' => $validated['keys']['auth'],
                'content_encoding' => $validated['content_encoding'] ?? 'aes128gcm',
            ],
            userAgent: $request->userAgent(),
        );

        return response()->json([
            'pesan' => 'Notifikasi browser berhasil diaktifkan untuk perangkat ini.',
            'id' => $subscription->id,
            'jumlah_perangkat' => $user->pushSubscriptions()->count(),
        ], 201);
    }

    /**
     * Nonaktifkan langganan Web Push untuk perangkat saat ini atau seluruh perangkat pengguna.
     */
    public function hapus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = $request->user();
        $dihapus = $this->webPushService->hapusLangganan($user, $validated['endpoint'] ?? null);

        return response()->json([
            'pesan' => $dihapus > 0
                ? 'Notifikasi browser telah dinonaktifkan.'
                : 'Tidak ada langganan aktif yang perlu dinonaktifkan.',
            'dihapus' => $dihapus,
            'jumlah_perangkat' => $user->pushSubscriptions()->count(),
        ]);
    }
}
