<?php

namespace App\Http\Controllers;

use App\Models\Berkas;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Services\BerkasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BerkasController extends Controller
{
    public function __construct(
        protected BerkasService $berkasService
    ) {}

    /**
     * Tampilkan atau pratinjau berkas privat secara inline dengan pemeriksaan BerkasPolicy.
     */
    public function lihat(Berkas $berkas): Response|BinaryFileResponse
    {
        Gate::authorize('view', $berkas);

        $disk = Storage::disk('local');

        if (! $disk->exists($berkas->path_privat)) {
            abort(404, 'Berkas fisik tidak ditemukan di penyimpanan server.');
        }

        $path = $disk->path($berkas->path_privat);

        $response = response()->file($path, [
            'Content-Type' => $berkas->mime,
            'Content-Disposition' => 'inline; filename="'.$berkas->nama_asli.'"',
        ]);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    /**
     * Unduh berkas fisik privat sebagai lampiran (attachment).
     */
    public function unduh(Berkas $berkas): BinaryFileResponse
    {
        Gate::authorize('download', $berkas);

        $disk = Storage::disk('local');

        if (! $disk->exists($berkas->path_privat)) {
            abort(404, 'Berkas fisik tidak ditemukan di penyimpanan server.');
        }

        $path = $disk->path($berkas->path_privat);

        $response = response()->download($path, $berkas->nama_asli, [
            'Content-Type' => $berkas->mime,
        ]);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    /**
     * Unggah berkas pada slot persyaratan (AJAX atau Form POST).
     */
    public function unggah(Request $request, PersyaratanLayanan $persyaratan, ?Pengajuan $pengajuan = null): JsonResponse|RedirectResponse
    {
        $request->validate([
            'berkas' => ['required', 'file'],
        ]);

        $berkas = $this->berkasService->simpanBerkasPengajuan(
            file: $request->file('berkas'),
            persyaratan: $persyaratan,
            pengajuan: $pengajuan,
            pengunggah: $request->user()
        );

        if ($request->wantsJson()) {
            return response()->json([
                'sukses' => true,
                'pesan' => 'Berkas berhasil diunggah.',
                'berkas' => [
                    'id' => $berkas->id,
                    'nama_asli' => $berkas->nama_asli,
                    'ukuran' => round($berkas->ukuran / 1024 / 1024, 2).' MB',
                    'versi' => $berkas->versi,
                    'lihat_url' => route('berkas.lihat', $berkas),
                    'unduh_url' => route('berkas.unduh', $berkas),
                ],
            ]);
        }

        return back()->with('sukses', "Berkas {$berkas->nama_asli} berhasil diunggah.");
    }

    /**
     * Hapus berkas draf unggahan.
     */
    public function hapus(Berkas $berkas): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $berkas);

        $this->berkasService->hapusBerkas($berkas);

        if (request()->wantsJson()) {
            return response()->json([
                'sukses' => true,
                'pesan' => 'Berkas berhasil dihapus.',
            ]);
        }

        return back()->with('sukses', 'Berkas berhasil dihapus.');
    }

    /**
     * Dapatkan daftar riwayat versi berkas pada slot tertentu.
     */
    public function riwayatVersi(Pengajuan $pengajuan, PersyaratanLayanan $persyaratan): JsonResponse
    {
        // Pastikan pengguna berhak melihat pengajuan ini
        if ((int) $pengajuan->user_id !== (int) auth()->id()) {
            Gate::authorize('viewAny', Berkas::class);
        }

        $riwayat = $this->berkasService->riwayatVersi($pengajuan, $persyaratan);

        return response()->json([
            'sukses' => true,
            'riwayat' => $riwayat->map(fn (Berkas $b) => [
                'id' => $b->id,
                'versi' => $b->versi,
                'aktif' => $b->aktif,
                'nama_asli' => $b->nama_asli,
                'ukuran' => round($b->ukuran / 1024 / 1024, 2).' MB',
                'created_at' => $b->created_at?->format('d/m/Y H:i').' WITA',
                'lihat_url' => route('berkas.lihat', $b),
                'unduh_url' => route('berkas.unduh', $b),
            ]),
        ]);
    }
}
