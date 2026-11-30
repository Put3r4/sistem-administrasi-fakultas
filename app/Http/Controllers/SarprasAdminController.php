<?php

namespace App\Http\Controllers;

use App\Enums\PeranKode;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\DetailPeminjamanInventaris;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\Ruangan;
use App\Services\PeminjamanInventarisService;
use App\Services\PeminjamanRuanganService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SarprasAdminController extends Controller
{
    public function __construct(
        protected PeminjamanRuanganService $peminjamanRuanganService,
        protected PeminjamanInventarisService $peminjamanInventarisService
    ) {}

    /**
     * Tampilkan dasbor antrean sarana & prasarana untuk Admin Fakultas.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            abort(403, 'Akses ditolak. Anda tidak berwenang mengelola operasional sarpras.');
        }

        $today = now('Asia/Makassar')->toDateString();

        // Metrik Widget
        $totalReservasiAktif = PeminjamanRuangan::whereIn('status', [
            StatusPeminjamanRuangan::Diajukan->value,
            StatusPeminjamanRuangan::Disetujui->value,
        ])->whereDate('tanggal_pinjam', '>=', $today)->count();

        $barangSedangDipinjam = (int) DetailPeminjamanInventaris::whereHas('peminjaman', function ($q) {
            $q->whereIn('status', [
                StatusPeminjamanInventaris::Dipinjam->value,
                StatusPeminjamanInventaris::Terlambat->value,
            ]);
        })->sum('jumlah_pinjam');

        $menungguPersetujuan = PeminjamanRuangan::where('status', StatusPeminjamanRuangan::Diajukan->value)->count()
            + PeminjamanInventaris::where('status', StatusPeminjamanInventaris::Diajukan->value)->count();

        $peminjamanTerlambat = PeminjamanInventaris::where('status', StatusPeminjamanInventaris::Terlambat->value)->count();

        // Antrean Ruangan
        $antreanRuangan = PeminjamanRuangan::with(['user', 'ruangan'])
            ->orderByRaw("CASE WHEN status = 'diajukan' THEN 1 ELSE 2 END")
            ->orderBy('tanggal_pinjam')
            ->orderBy('jam_mulai')
            ->paginate(10, ['*'], 'page_ruangan');

        // Antrean Inventaris
        $antreanInventaris = PeminjamanInventaris::with(['user', 'details.inventaris.ruangan'])
            ->orderByRaw("CASE WHEN status = 'diajukan' THEN 1 WHEN status = 'disetujui' THEN 2 WHEN status = 'dipinjam' THEN 3 WHEN status = 'terlambat' THEN 4 ELSE 5 END")
            ->orderBy('tanggal_pinjam')
            ->paginate(10, ['*'], 'page_inventaris');

        $daftarRuangan = Ruangan::where('aktif', true)->orderBy('nama')->get();

        return view('dasbor.admin-fakultas.sarpras.index', [
            'totalReservasiAktif' => $totalReservasiAktif,
            'barangSedangDipinjam' => $barangSedangDipinjam,
            'menungguPersetujuan' => $menungguPersetujuan,
            'peminjamanTerlambat' => $peminjamanTerlambat,
            'antreanRuangan' => $antreanRuangan,
            'antreanInventaris' => $antreanInventaris,
            'daftarRuangan' => $daftarRuangan,
        ]);
    }

    /**
     * Setujui permohonan peminjaman ruangan.
     */
    public function setujuiRuangan(Request $request, PeminjamanRuangan $peminjaman): RedirectResponse
    {
        Gate::authorize('setujui', $peminjaman);

        $this->peminjamanRuanganService->setujui(
            $peminjaman,
            $request->user(),
            $request->input('catatan_admin')
        );

        return back()->with('status', "Peminjaman ruangan nomor {$peminjaman->nomor_peminjaman} berhasil disetujui.");
    }

    /**
     * Tolak permohonan peminjaman ruangan.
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

        return back()->with('status', "Peminjaman ruangan nomor {$peminjaman->nomor_peminjaman} telah ditolak.");
    }

    /**
     * Setujui permohonan peminjaman inventaris.
     */
    public function setujuiInventaris(Request $request, PeminjamanInventaris $peminjaman): RedirectResponse
    {
        Gate::authorize('setujui', $peminjaman);

        $this->peminjamanInventarisService->setujui(
            $peminjaman,
            $request->user()
        );

        return back()->with('status', "Peminjaman inventaris nomor {$peminjaman->nomor_peminjaman} berhasil disetujui.");
    }

    /**
     * Tolak permohonan peminjaman inventaris.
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

        return back()->with('status', "Peminjaman inventaris nomor {$peminjaman->nomor_peminjaman} telah ditolak.");
    }

    /**
     * Catat serah terima fisik barang.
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
     * Konfirmasi pengembalian barang dan periksa kondisi akhir.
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

        return back()->with('status', "Pengembalian barang peminjaman nomor {$peminjaman->nomor_peminjaman} berhasil dikonfirmasi.");
    }
}
