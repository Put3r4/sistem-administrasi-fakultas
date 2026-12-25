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

        $this->peminjamanInventarisService->sinkronkanKeterlambatan();

        $today = now('Asia/Makassar')->toDateString();

        // Metrik Widget
        $totalReservasiAktif = PeminjamanRuangan::query()
            ->menempatiKalender()
            ->whereRaw('COALESCE(tanggal_selesai, tanggal_pinjam) >= ?', [$today])
            ->count();

        $barangSedangDipinjam = (int) DetailPeminjamanInventaris::whereHas('peminjaman', function ($q) {
            $q->whereIn('status', StatusPeminjamanInventaris::statusMenahanStok());
        })->sum('jumlah_pinjam');

        $menungguPersetujuan = PeminjamanRuangan::where('status', StatusPeminjamanRuangan::Diajukan->value)->count()
            + PeminjamanInventaris::where('status', StatusPeminjamanInventaris::Diajukan->value)->count();

        $peminjamanTerlambat = PeminjamanInventaris::where('status', StatusPeminjamanInventaris::Terlambat->value)->count();

        // Antrean Ruangan (kecualikan yang sudah dibatalkan; riwayat lengkap tersedia di Pemantauan & Audit Trail)
        $antreanRuangan = PeminjamanRuangan::with(['user', 'ruangan', 'details.ruangan', 'selfieSelesai'])
            ->where('status', '!=', StatusPeminjamanRuangan::Dibatalkan->value)
            ->orderByRaw("CASE WHEN status = 'diajukan' THEN 1 WHEN status = 'menunggu_verifikasi_selesai' THEN 2 WHEN status = 'disetujui' THEN 3 ELSE 4 END")
            ->orderBy('tanggal_pinjam')
            ->orderBy('jam_mulai')
            ->paginate(10, ['*'], 'page_ruangan')
            ->withQueryString()
            ->appends(['tab' => 'ruangan']);

        // Antrean Inventaris (kecualikan yang sudah dibatalkan; riwayat lengkap tersedia di Pemantauan & Audit Trail)
        $antreanInventaris = PeminjamanInventaris::with(['user', 'details.inventaris.ruangan', 'details.kelengkapan', 'selfieMulai', 'selfieSelesai'])
            ->where('status', '!=', StatusPeminjamanInventaris::Dibatalkan->value)
            ->orderByRaw("CASE WHEN status = 'diajukan' THEN 1 WHEN status = 'dikembalikan' THEN 2 WHEN status = 'menunggu_konfirmasi' THEN 2 WHEN status = 'dipinjam' THEN 3 WHEN status = 'terlambat' THEN 4 ELSE 5 END")
            ->orderBy('tanggal_pinjam')
            ->paginate(10, ['*'], 'page_inventaris')
            ->withQueryString()
            ->appends(['tab' => 'inventaris']);

        $daftarRuangan = Ruangan::query()->untukKalenderUtama()->get();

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

        $validated = $request->validate([
            'catatan_admin' => ['nullable', 'string', 'max:500'],
            'jam_selesai_override' => ['nullable', 'date_format:H:i'],
            'lewati_batas_jam' => ['nullable', 'boolean'],
        ], [
            'jam_selesai_override.date_format' => 'Format jam selesai penyesuaian harus HH:MM (24 jam).',
        ]);

        $peminjamanDisetujui = $this->peminjamanRuanganService->setujui(
            $peminjaman,
            $request->user(),
            $validated['catatan_admin'] ?? null,
            $validated['jam_selesai_override'] ?? null,
            $request->boolean('lewati_batas_jam')
        );

        $pesan = "Peminjaman ruangan nomor {$peminjamanDisetujui->nomor_peminjaman} berhasil disetujui.";
        if ($peminjamanDisetujui->lewati_batas_jam) {
            $pesan .= ' Peringatan: jadwal disetujui di luar batas waktu yang disarankan (melewati pukul 18.00 WITA).';
        }

        return back()->with('status', $pesan);
    }

    /**
     * Tolak permohonan peminjaman ruangan.
     */
    public function tolakRuangan(Request $request, PeminjamanRuangan $peminjaman): RedirectResponse
    {
        Gate::authorize('tolak', $peminjaman);

        $request->validate([
            'alasan_penolakan' => ['nullable', 'string', 'min:5', 'max:500'],
        ], [
            'alasan_penolakan.min' => 'Catatan perbaikan minimal 5 karakter.',
        ]);

        $this->peminjamanRuanganService->tolak(
            $peminjaman,
            $request->user(),
            $request->input('alasan_penolakan')
        );

        return back()->with('status', "Peminjaman ruangan nomor {$peminjaman->nomor_peminjaman} dikembalikan ke pemohon untuk perbaikan.");
    }

    /**
     * Batalkan permohonan peminjaman ruangan oleh petugas (permanen).
     */
    public function batalkanRuangan(Request $request, PeminjamanRuangan $peminjaman): RedirectResponse
    {
        Gate::authorize('batalkanOlehPetugas', $peminjaman);

        $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'alasan_pembatalan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan_pembatalan.min' => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        $this->peminjamanRuanganService->batalkanOlehPetugas(
            $peminjaman,
            $request->user(),
            $request->input('alasan_pembatalan')
        );

        return back()->with('status', "Peminjaman ruangan nomor {$peminjaman->nomor_peminjaman} telah dibatalkan.");
    }

    /**
     * Setujui permohonan peminjaman inventaris.
     */
    public function setujuiInventaris(Request $request, PeminjamanInventaris $peminjaman): RedirectResponse
    {
        Gate::authorize('setujui', $peminjaman);

        $validated = $request->validate([
            'catatan_serah_terima' => ['nullable', 'string', 'max:500'],
            'kondisi_awal' => ['nullable', 'array'],
            'kondisi_awal.*' => ['nullable', 'string', 'max:255'],
            'kelengkapan_keluar' => ['nullable', 'array'],
            'kelengkapan_keluar.*' => ['nullable', 'string', 'in:baik,kurang_lengkap,rusak_ringan'],
            'catatan_kelengkapan_keluar' => ['nullable', 'array'],
            'catatan_kelengkapan_keluar.*' => ['nullable', 'string', 'max:255'],
        ]);

        $kondisiAwal = collect($validated['kondisi_awal'] ?? [])
            ->mapWithKeys(fn ($val, $id) => [(int) $id => (string) $val])
            ->all();
        $kelengkapanKeluar = collect($validated['kelengkapan_keluar'] ?? [])
            ->filter()
            ->mapWithKeys(fn ($val, $id) => [(int) $id => (string) $val])
            ->all();
        $catatanKelengkapan = collect($validated['catatan_kelengkapan_keluar'] ?? [])
            ->mapWithKeys(fn ($val, $id) => [(int) $id => (string) $val])
            ->all();

        $this->peminjamanInventarisService->setujui(
            $peminjaman,
            $request->user(),
            $validated['catatan_serah_terima'] ?? null,
            $kondisiAwal,
            $kelengkapanKeluar,
            $catatanKelengkapan
        );

        return back()->with('status', "Peminjaman inventaris nomor {$peminjaman->nomor_peminjaman} disetujui dan berstatus Dipinjam.");
    }

    /**
     * Tolak permohonan peminjaman inventaris.
     */
    public function tolakInventaris(Request $request, PeminjamanInventaris $peminjaman): RedirectResponse
    {
        Gate::authorize('tolak', $peminjaman);

        $request->validate([
            'alasan_penolakan' => ['nullable', 'string', 'min:5', 'max:500'],
        ], [
            'alasan_penolakan.min' => 'Catatan perbaikan minimal 5 karakter.',
        ]);

        $this->peminjamanInventarisService->tolak(
            $peminjaman,
            $request->user(),
            $request->input('alasan_penolakan')
        );

        return back()->with('status', "Peminjaman inventaris nomor {$peminjaman->nomor_peminjaman} dikembalikan ke pemohon untuk perbaikan.");
    }

    /**
     * Batalkan permohonan peminjaman inventaris oleh petugas (permanen).
     */
    public function batalkanInventaris(Request $request, PeminjamanInventaris $peminjaman): RedirectResponse
    {
        Gate::authorize('batalkanOlehPetugas', $peminjaman);

        $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'alasan_pembatalan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan_pembatalan.min' => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        $this->peminjamanInventarisService->batalkanOlehPetugas(
            $peminjaman,
            $request->user(),
            $request->input('alasan_pembatalan')
        );

        return back()->with('status', "Peminjaman inventaris nomor {$peminjaman->nomor_peminjaman} telah dibatalkan.");
    }

    /**
     * Nilai satu slot berkas peminjaman inventaris (Sesuai / Minta Revisi).
     */
    public function nilaiBerkasInventaris(Request $request, PeminjamanInventaris $peminjaman): RedirectResponse
    {
        Gate::authorize('setujui', $peminjaman);

        $validated = $request->validate([
            'kunci' => ['required', 'string', 'max:50'],
            'status' => ['required', 'string', 'in:revisi,batal'],
            'catatan_revisi' => ['nullable', 'string', 'max:500'],
        ]);

        $this->peminjamanInventarisService->nilaiBerkas(
            $peminjaman,
            $request->user(),
            $validated['kunci'],
            $validated['status'],
            $validated['catatan_revisi'] ?? null
        );

        return back()->with('status_berkas', 'Penilaian berkas berhasil disimpan.')->withFragment('seksi-penilaian-berkas');
    }

    /**
     * Kembalikan peminjaman inventaris ke pemohon untuk revisi berkas.
     */
    public function mintaRevisiInventaris(Request $request, PeminjamanInventaris $peminjaman): RedirectResponse
    {
        Gate::authorize('tolak', $peminjaman);

        $request->validate([
            'alasan_penolakan' => ['nullable', 'string', 'min:5', 'max:500'],
        ]);

        $this->peminjamanInventarisService->mintaRevisi(
            $peminjaman,
            $request->user(),
            $request->input('alasan_penolakan')
        );

        return back()->with('status', "Peminjaman inventaris {$peminjaman->nomor_peminjaman} dikembalikan ke pemohon untuk revisi berkas.");
    }

    /**
     * Nilai satu slot berkas peminjaman ruangan (Sesuai / Minta Revisi).
     */
    public function nilaiBerkasRuangan(Request $request, PeminjamanRuangan $peminjaman): RedirectResponse
    {
        Gate::authorize('setujui', $peminjaman);

        $validated = $request->validate([
            'kunci' => ['required', 'string', 'max:50'],
            'status' => ['required', 'string', 'in:revisi,batal'],
            'catatan_revisi' => ['nullable', 'string', 'max:500'],
        ]);

        $this->peminjamanRuanganService->nilaiBerkas(
            $peminjaman,
            $request->user(),
            $validated['kunci'],
            $validated['status'],
            $validated['catatan_revisi'] ?? null
        );

        return back()->with('status_berkas', 'Penilaian berkas berhasil disimpan.')->withFragment('seksi-penilaian-berkas');
    }

    /**
     * Kembalikan peminjaman ruangan ke pemohon untuk revisi berkas.
     */
    public function mintaRevisiRuangan(Request $request, PeminjamanRuangan $peminjaman): RedirectResponse
    {
        Gate::authorize('tolak', $peminjaman);

        $request->validate([
            'alasan_penolakan' => ['nullable', 'string', 'min:5', 'max:500'],
        ]);

        $this->peminjamanRuanganService->mintaRevisi(
            $peminjaman,
            $request->user(),
            $request->input('alasan_penolakan')
        );

        return back()->with('status', "Peminjaman ruangan {$peminjaman->nomor_peminjaman} dikembalikan ke pemohon untuk revisi berkas.");
    }

    /**
     * Verifikasi fisik penyelesaian peminjaman ruangan oleh Admin Fakultas.
     */
    public function verifikasiSelesaiRuangan(Request $request, PeminjamanRuangan $peminjaman): RedirectResponse
    {
        Gate::authorize('verifikasiSelesai', $peminjaman);

        $request->validate([
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ]);

        $this->peminjamanRuanganService->verifikasiSelesai(
            $peminjaman,
            $request->user(),
            $request->input('catatan_admin')
        );

        return back()->with('status', "Peminjaman ruangan nomor {$peminjaman->nomor_peminjaman} telah diverifikasi selesai.");
    }

    /**
     * Tolak swafoto selesai penggunaan ruangan agar pemohon mengunggah ulang foto.
     */
    public function tolakSwafotoRuangan(Request $request, PeminjamanRuangan $peminjaman): RedirectResponse
    {
        Gate::authorize('verifikasiSelesai', $peminjaman);

        $validated = $request->validate([
            'tahap' => ['nullable', 'string', 'in:selesai'],
            'catatan_penolakan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'tahap.in' => 'Tahap swafoto tidak valid.',
            'catatan_penolakan.required' => 'Catatan perbaikan foto wajib diisi.',
            'catatan_penolakan.min' => 'Catatan perbaikan foto minimal 5 karakter.',
        ]);

        $this->peminjamanRuanganService->tolakSwafoto(
            $peminjaman,
            $request->user(),
            $validated['tahap'] ?? 'selesai',
            $validated['catatan_penolakan']
        );

        return back()->with('status', "Swafoto selesai penggunaan peminjaman {$peminjaman->nomor_peminjaman} ditolak. Pemohon diminta mengunggah ulang foto.");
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
            $request->input('catatan_pengembalian'),
            $this->kondisiKelengkapan($request)
        );

        return back()->with('status', "Pengembalian barang peminjaman nomor {$peminjaman->nomor_peminjaman} berhasil dikonfirmasi.");
    }

    /**
     * Ambil peta id kelengkapan snapshot => kondisi (kembali|rusak|hilang) dari form pengembalian.
     *
     * @return array<int, string>
     */
    protected function kondisiKelengkapan(Request $request): array
    {
        $request->validate([
            'kelengkapan' => ['nullable', 'array'],
            'kelengkapan.*' => ['nullable', 'string', 'in:kembali,rusak,hilang'],
        ]);

        return collect($request->input('kelengkapan', []))
            ->filter()
            ->mapWithKeys(fn ($kondisi, $id) => [(int) $id => (string) $kondisi])
            ->all();
    }
}
