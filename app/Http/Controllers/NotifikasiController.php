<?php

namespace App\Http\Controllers;

use App\Support\DataDummyUi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        if (! $user && session('mode_pratinjau', false)) {
            $daftarNotifikasi = DataDummyUi::daftarNotifikasi();
        } else {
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
        }

        return view('dasbor.notifikasi', [
            'daftarNotifikasi' => $daftarNotifikasi,
        ]);
    }

    /**
     * Tandai satu notifikasi telah dibaca.
     */
    public function tandaiDibaca(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $notifikasi = $request->user()->notifications()->where('id', $id)->firstOrFail();

        $notifikasi->markAsRead();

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

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'sukses',
                'pesan' => 'Seluruh notifikasi berhasil ditandai telah dibaca.',
            ]);
        }

        return back()->with('status', 'Seluruh notifikasi berhasil ditandai telah dibaca.');
    }
}
