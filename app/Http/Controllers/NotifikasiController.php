<?php

namespace App\Http\Controllers;

use App\Services\WebPushService;
use App\Support\LencanaMenu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    /**
     * Tampilkan halaman daftar seluruh pemberitahuan pengguna.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $notifications = $user ? $user->notifications()->latest()->get() : collect();

        $daftarNotifikasi = $notifications->map(function ($n) {
            $created = $n->created_at->timezone('Asia/Makassar');

            return [
                'id' => $n->id,
                'judul' => $n->data['judul'] ?? 'Pemberitahuan Sistem',
                'pesan' => $n->data['pesan'] ?? '',
                'tautan' => $n->data['tautan'] ?? null,
                'tipe' => $n->data['tipe'] ?? 'info',
                'dibaca' => ! is_null($n->read_at),
                'waktu_relatif' => $n->created_at->diffForHumans(),
                'waktu_lengkap' => $created->format('d/m/Y · H.i').' WITA',
            ];
        })->values()->all();

        $webPush = app(WebPushService::class);
        $webPushTersedia = $webPush->dikonfigurasi();
        $webPushJumlahPerangkat = ($user && Schema::hasTable('push_subscriptions'))
            ? $user->pushSubscriptions()->count()
            : 0;

        return view('dasbor.notifikasi', [
            'daftarNotifikasi' => $daftarNotifikasi,
            'webPushTersedia' => $webPushTersedia,
            'webPushPublicKey' => $webPushTersedia ? $webPush->kunciPublik() : null,
            'webPushJumlahPerangkat' => $webPushJumlahPerangkat,
        ]);
    }

    /**
     * Tandai satu notifikasi telah dibaca.
     */
    public function tandaiDibaca(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $notifikasi = $request->user()->notifications()->where('id', $id)->firstOrFail();

        $notifikasi->markAsRead();
        LencanaMenu::bersihkanUntukUser($request->user());

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'sukses',
                'pesan' => 'Notifikasi berhasil ditandai telah dibaca.',
            ]);
        }

        return back()->with('status', 'Notifikasi berhasil ditandai telah dibaca.');
    }

    /**
     * Tandai seluruh notifikasi belum dibaca milik pengguna menjadi telah dibaca.
     */
    public function tandaiSemuaDibaca(Request $request): JsonResponse|RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();
        LencanaMenu::bersihkanUntukUser($request->user());

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'sukses',
                'pesan' => 'Seluruh notifikasi berhasil ditandai telah dibaca.',
            ]);
        }

        return back()->with('status', 'Seluruh notifikasi berhasil ditandai telah dibaca.');
    }
}
