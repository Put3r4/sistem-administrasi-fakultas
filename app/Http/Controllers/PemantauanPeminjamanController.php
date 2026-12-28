<?php

namespace App\Http\Controllers;

use App\Enums\PeranKode;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\Ruangan;
use App\Services\PeminjamanInventarisService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PemantauanPeminjamanController extends Controller
{
    /**
     * Tampilkan tabel pemantauan peminjaman ruangan dan inventaris.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $isStafFakultas = $user->punyaPeran([
            PeranKode::SuperAdmin,
            PeranKode::AdminFakultas,
            PeranKode::Dekan,
            PeranKode::WakilDekan,
        ]);

        $isKalab = $user->punyaPeran(PeranKode::Dosen) && $user->apakahKepalaLabAktif();

        if (! $isStafFakultas && ! $isKalab) {
            abort(403, 'Akses ditolak. Anda tidak berwenang memantau sirkulasi peminjaman.');
        }

        app(PeminjamanInventarisService::class)->sinkronkanKeterlambatan();

        $kalabProdiIds = $isKalab ? $user->cakupanProdiKepalaLabIds() : [];
        $kalabRuanganIds = $isKalab
            ? Ruangan::whereHas('prodis', fn ($q) => $q->whereIn('prodi.id', $kalabProdiIds))->pluck('id')->toArray()
            : [];

        $filterJenis = $request->input('jenis', 'semua');
        $filterStatus = $request->input('status');
        $filterRuanganId = $request->input('ruangan_id');
        $filterTanggalMulai = $request->input('tanggal_mulai');
        $filterTanggalSelesai = $request->input('tanggal_selesai');
        $cari = trim($request->input('q', ''));

        // Query Ruangan
        $queryRuangan = PeminjamanRuangan::with(['user', 'ruangan', 'details.ruangan']);
        if (! $isStafFakultas && $isKalab) {
            $queryRuangan->where(function ($q) use ($kalabRuanganIds): void {
                $q->whereIn('ruangan_id', $kalabRuanganIds)
                    ->orWhereHas('details', fn ($dq) => $dq->whereIn('ruangan_id', $kalabRuanganIds));
            });
        }

        if ($filterStatus) {
            if ($filterStatus === 'dipinjam') {
                $queryRuangan->whereIn('status', [
                    StatusPeminjamanRuangan::Disetujui->value,
                    StatusPeminjamanRuangan::Digunakan->value,
                ]);
            } else {
                $queryRuangan->where('status', $filterStatus);
            }
        }

        if ($filterRuanganId) {
            $queryRuangan->where('ruangan_id', $filterRuanganId);
        }

        if ($filterTanggalMulai) {
            $tglMulai = $this->parseTanggal($filterTanggalMulai);
            if ($tglMulai) {
                // Irisan: akhir peminjaman >= filter mulai
                $queryRuangan->whereRaw('COALESCE(tanggal_selesai, tanggal_pinjam) >= ?', [$tglMulai]);
            }
        }

        if ($filterTanggalSelesai) {
            $tglSelesai = $this->parseTanggal($filterTanggalSelesai);
            if ($tglSelesai) {
                // Irisan: awal peminjaman <= filter selesai
                $queryRuangan->whereDate('tanggal_pinjam', '<=', $tglSelesai);
            }
        }

        if ($cari !== '') {
            $queryRuangan->where(function ($q) use ($cari) {
                $q->where('nomor_peminjaman', 'like', "%{$cari}%")
                    ->orWhereHas('user', fn ($u) => $u->where('nama', 'like', "%{$cari}%")->orWhere('email', 'like', "%{$cari}%"));
            });
        }

        // Query Inventaris
        $queryInventaris = PeminjamanInventaris::with(['user', 'details.inventaris.ruangan']);
        if (! $isStafFakultas && $isKalab) {
            $queryInventaris->whereHas('details.inventaris', fn ($q) => $q->whereIn('ruangan_id', $kalabRuanganIds));
        }

        if ($filterStatus) {
            $queryInventaris->where('status', $filterStatus);
        }

        if ($filterRuanganId) {
            $queryInventaris->whereHas('details.inventaris', fn ($q) => $q->where('ruangan_id', $filterRuanganId));
        }

        if ($filterTanggalMulai) {
            $tglMulai = $this->parseTanggal($filterTanggalMulai);
            if ($tglMulai) {
                $queryInventaris->whereDate('tanggal_pinjam', '>=', $tglMulai);
            }
        }

        if ($filterTanggalSelesai) {
            $tglSelesai = $this->parseTanggal($filterTanggalSelesai);
            if ($tglSelesai) {
                $queryInventaris->whereDate('tanggal_pinjam', '<=', $tglSelesai);
            }
        }

        if ($cari !== '') {
            $queryInventaris->where(function ($q) use ($cari) {
                $q->where('nomor_peminjaman', 'like', "%{$cari}%")
                    ->orWhereHas('user', fn ($u) => $u->where('nama', 'like', "%{$cari}%")->orWhere('email', 'like', "%{$cari}%"));
            });
        }

        // Gabungkan / Filter Berdasarkan Jenis
        $daftarPeminjaman = new Collection;

        if ($filterJenis === 'semua' || $filterJenis === 'ruangan') {
            $ruangans = $queryRuangan->latest('created_at')->get()->map(function ($item) {
                $item->jenis_kategori = 'ruangan';

                return $item;
            });
            $daftarPeminjaman = $daftarPeminjaman->merge($ruangans);
        }

        if ($filterJenis === 'semua' || $filterJenis === 'inventaris') {
            $inven = $queryInventaris->latest('created_at')->get()->map(function ($item) {
                $item->jenis_kategori = 'inventaris';

                return $item;
            });
            $daftarPeminjaman = $daftarPeminjaman->merge($inven);
        }

        // Urutkan berdasarkan waktu pengajuan terbaru
        $sorted = $daftarPeminjaman->sortByDesc('created_at')->values();

        // Paginate secara manual
        $perPage = 15;
        $currentPage = LengthAwarePaginator::resolveCurrentPage('page');
        $currentItems = $sorted->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $paginator = new LengthAwarePaginator(
            $currentItems,
            $sorted->count(),
            $perPage,
            $currentPage,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => $request->query()]
        );

        $daftarRuangan = Ruangan::where('aktif', true)
            ->when(! $isStafFakultas && $isKalab, fn ($q) => $q->whereIn('id', $kalabRuanganIds))
            ->orderBy('nama')
            ->get();

        return view('dasbor.sarpras.pemantauan.index', [
            'daftarPeminjaman' => $paginator,
            'daftarRuangan' => $daftarRuangan,
            'isStafFakultas' => $isStafFakultas,
            'isKalab' => $isKalab,
        ]);
    }

    /**
     * Tampilkan detail peminjaman ruangan beserta riwayat status dan bahan audit.
     */
    public function showRuangan(Request $request, PeminjamanRuangan $peminjaman): View
    {
        $this->pastikanAksesPemantauan($request->user());
        Gate::authorize('view', $peminjaman);

        $peminjaman->load(['user', 'ruangan.prodis', 'details.ruangan', 'suratPengantar', 'disetujuiOleh', 'dokumen', 'selfieSelesai']);
        $riwayat = $peminjaman->riwayat()->with('pelaku')->get();

        return view('dasbor.sarpras.pemantauan.show-ruangan', [
            'peminjaman' => $peminjaman,
            'riwayat' => $riwayat,
        ]);
    }

    /**
     * Tampilkan detail peminjaman inventaris beserta riwayat status, sirkulasi, dan kondisi barang.
     */
    public function showInventaris(Request $request, PeminjamanInventaris $peminjaman): View
    {
        $this->pastikanAksesPemantauan($request->user());
        Gate::authorize('view', $peminjaman);

        app(PeminjamanInventarisService::class)->sinkronkanKeterlambatan();
        $peminjaman->refresh();

        $peminjaman->load(['user', 'details.inventaris.ruangan', 'details.kelengkapan', 'suratPengantar', 'disetujuiOleh', 'petugasSerahTerima', 'petugasPengembalian', 'dokumen', 'selfieMulai', 'selfieSelesai']);
        $riwayat = $peminjaman->riwayat()->with('pelaku')->get();

        return view('dasbor.sarpras.pemantauan.show-inventaris', [
            'peminjaman' => $peminjaman,
            'riwayat' => $riwayat,
        ]);
    }

    /**
     * Pastikan hanya staf fakultas, pimpinan, atau Kepala Lab aktif yang mengakses halaman pemantauan internal.
     */
    protected function pastikanAksesPemantauan(mixed $user): void
    {
        $isStafFakultas = $user && $user->punyaPeran([
            PeranKode::SuperAdmin,
            PeranKode::AdminFakultas,
            PeranKode::Dekan,
            PeranKode::WakilDekan,
        ]);
        $isKalab = $user && $user->punyaPeran(PeranKode::Dosen) && $user->apakahKepalaLabAktif();

        if (! $isStafFakultas && ! $isKalab) {
            abort(403, 'Akses ditolak. Anda tidak berwenang memantau sirkulasi peminjaman.');
        }
    }

    /**
     * Parse tanggal dari format dd/mm/yyyy atau yyyy-mm-dd ke format Y-m-d.
     */
    protected function parseTanggal(string $input): ?string
    {
        $input = trim($input);
        if ($input === '') {
            return null;
        }

        try {
            if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $input)) {
                return Carbon::createFromFormat('d/m/Y', $input)->toDateString();
            }

            return Carbon::parse($input)->toDateString();
        } catch (\Exception) {
            return null;
        }
    }
}
