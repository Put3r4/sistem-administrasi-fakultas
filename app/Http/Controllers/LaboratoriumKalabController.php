<?php

namespace App\Http\Controllers;

use App\Enums\PeranKode;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\Ruangan;
use App\Services\PeminjamanInventarisService;
use App\Services\PeminjamanRuanganService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LaboratoriumKalabController extends Controller
{
    public function __construct(
        protected PeminjamanRuanganService $peminjamanRuanganService,
        protected PeminjamanInventarisService $peminjamanInventarisService
    ) {}

    /**
     * Tampilkan antrean dan ruang kerja Kepala Laboratorium.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        if (! $user->punyaPeran(PeranKode::Dosen) || ! $user->apakahKepalaLabAktif()) {
            abort(403, 'Akses ditolak. Anda tidak memiliki jabatan Kepala Laboratorium aktif.');
        }

        $kalabProdiIds = $user->cakupanProdiKepalaLabIds();
        $ruanganLabIds = Ruangan::whereHas('prodis', fn ($q) => $q->whereIn('prodi.id', $kalabProdiIds))->pluck('id')->toArray();

        // Antrean peminjaman ruangan laboratorium dalam cakupan
        $antreanRuangan = PeminjamanRuangan::with(['user', 'ruangan'])
            ->whereIn('ruangan_id', $ruanganLabIds)
            ->orderByRaw("CASE WHEN status = 'diajukan' THEN 1 ELSE 2 END")
            ->orderBy('tanggal_pinjam')
            ->orderBy('jam_mulai')
            ->paginate(10, ['*'], 'page_ruangan');

        // Antrean peminjaman inventaris yang terkait laboratorium dalam cakupan
        $antreanInventaris = PeminjamanInventaris::with(['user', 'details.inventaris.ruangan.prodis'])
            ->whereHas('details.inventaris', fn ($q) => $q->whereIn('ruangan_id', $ruanganLabIds))
            ->orderByRaw("CASE WHEN status = 'diajukan' THEN 1 WHEN status = 'disetujui' THEN 2 WHEN status = 'dipinjam' THEN 3 WHEN status = 'terlambat' THEN 4 ELSE 5 END")
            ->orderBy('tanggal_pinjam')
            ->paginate(10, ['*'], 'page_inventaris');

        $daftarRuangan = Ruangan::whereIn('id', $ruanganLabIds)->where('aktif', true)->orderBy('nama')->get();

        return view('dasbor.dosen.laboratorium.index', [
            'antreanRuangan' => $antreanRuangan,
            'antreanInventaris' => $antreanInventaris,
            'daftarRuangan' => $daftarRuangan,
        ]);
    }

    /**
     * Setujui peminjaman ruangan laboratorium.
     */
    public function setujuiRuangan(Request $request, PeminjamanRuangan $peminjaman): RedirectResponse
    {
        Gate::authorize('setujui', $peminjaman);

        $this->peminjamanRuanganService->setujui(
            $peminjaman,
            $request->user(),
            $request->input('catatan_admin')
        );

        return back()->with('status', "Peminjaman ruangan laboratorium nomor {$peminjaman->nomor_peminjaman} berhasil disetujui.");
    }

    /**
     * Tolak peminjaman ruangan laboratorium.
     */
    public function tolakRuangan(Request $request, PeminjamanRuangan $peminjaman): RedirectResponse
    {
        Gate::authorize('tolak', $peminjaman);

        $request->validate([
            'alasan_penolakan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan peminjaman ruangan wajib diisi.',
            'alasan_penolakan.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $this->peminjamanRuanganService->tolak(
            $peminjaman,
            $request->user(),
            $request->input('alasan_penolakan')
        );

        return back()->with('status', "Peminjaman ruangan laboratorium nomor {$peminjaman->nomor_peminjaman} telah ditolak.");
    }

    /**
     * Setujui peminjaman inventaris laboratorium.
     */
    public function setujuiInventaris(Request $request, PeminjamanInventaris $peminjaman): RedirectResponse
    {
        Gate::authorize('setujui', $peminjaman);

        $this->peminjamanInventarisService->setujui(
            $peminjaman,
            $request->user()
        );

        return back()->with('status', "Peminjaman inventaris laboratorium nomor {$peminjaman->nomor_peminjaman} berhasil disetujui.");
    }

    /**
     * Tolak peminjaman inventaris laboratorium.
     */
    public function tolakInventaris(Request $request, PeminjamanInventaris $peminjaman): RedirectResponse
    {
        Gate::authorize('tolak', $peminjaman);

        $request->validate([
            'alasan_penolakan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan peminjaman inventaris wajib diisi.',
            'alasan_penolakan.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $this->peminjamanInventarisService->tolak(
            $peminjaman,
            $request->user(),
            $request->input('alasan_penolakan')
        );

        return back()->with('status', "Peminjaman inventaris laboratorium nomor {$peminjaman->nomor_peminjaman} telah ditolak.");
    }

    /**
     * Catat serah terima fisik barang laboratorium.
     */
    public function serahTerimaInventaris(Request $request, PeminjamanInventaris $peminjaman): RedirectResponse
    {
        Gate::authorize('serahTerima', $peminjaman);

        $kondisiAwalItems = $request->input('kondisi_awal', []);
        $catatan = $request->input('catatan_serah_terima');

        $this->peminjamanInventarisService->serahTerima(
            $peminjaman,
            $request->user(),
            $catatan,
            is_array($kondisiAwalItems) ? $kondisiAwalItems : []
        );

        return back()->with('status', "Serah terima barang peminjaman nomor {$peminjaman->nomor_peminjaman} berhasil dicatat.");
    }

    /**
     * Konfirmasi pengembalian barang laboratorium.
     */
    public function pengembalianInventaris(Request $request, PeminjamanInventaris $peminjaman): RedirectResponse
    {
        Gate::authorize('konfirmasiPengembalian', $peminjaman);

        $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.detail_id' => ['required', 'integer'],
            'items.*.layak' => ['required', 'integer', 'min:0'],
            'items.*.rusak' => ['nullable', 'integer', 'min:0'],
            'items.*.hilang' => ['nullable', 'integer', 'min:0'],
            'items.*.catatan' => ['nullable', 'string', 'max:255'],
            'catatan_pengembalian' => ['nullable', 'string', 'max:500'],
        ], [
            'items.required' => 'Data inspeksi barang pengembalian wajib diisi.',
        ]);

        $this->peminjamanInventarisService->prosesPengembalian(
            $peminjaman,
            $request->user(),
            $request->input('items', []),
            $request->input('catatan_pengembalian')
        );

        return back()->with('status', "Pengembalian barang laboratorium nomor {$peminjaman->nomor_peminjaman} berhasil dikonfirmasi.");
    }
}
