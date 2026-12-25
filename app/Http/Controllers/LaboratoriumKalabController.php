<?php

namespace App\Http\Controllers;

use App\Enums\PeranKode;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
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

        $this->peminjamanInventarisService->sinkronkanKeterlambatan();

        $kalabProdiIds = $user->cakupanProdiKepalaLabIds();
        $ruanganLabIds = Ruangan::whereHas('prodis', fn ($q) => $q->whereIn('prodi.id', $kalabProdiIds))->pluck('id')->toArray();

        // Antrean peminjaman ruangan laboratorium dalam cakupan (kecualikan yang dibatalkan)
        $antreanRuangan = PeminjamanRuangan::with(['user', 'ruangan', 'details.ruangan', 'selfieSelesai'])
            ->whereIn('ruangan_id', $ruanganLabIds)
            ->where('status', '!=', StatusPeminjamanRuangan::Dibatalkan->value)
            ->orderByRaw("CASE WHEN status = 'diajukan' THEN 1 WHEN status = 'menunggu_verifikasi_selesai' THEN 2 WHEN status = 'disetujui' THEN 3 ELSE 4 END")
            ->orderBy('tanggal_pinjam')
            ->orderBy('jam_mulai')
            ->paginate(10, ['*'], 'page_ruangan')
            ->withQueryString()
            ->appends(['tab' => 'ruangan']);

        // Antrean peminjaman inventaris yang terkait laboratorium dalam cakupan (kecualikan yang dibatalkan)
        $antreanInventaris = PeminjamanInventaris::with(['user', 'details.inventaris.ruangan.prodis', 'details.kelengkapan', 'selfieMulai', 'selfieSelesai'])
            ->whereHas('details.inventaris', fn ($q) => $q->whereIn('ruangan_id', $ruanganLabIds))
            ->where('status', '!=', StatusPeminjamanInventaris::Dibatalkan->value)
            ->orderByRaw("CASE WHEN status = 'diajukan' THEN 1 WHEN status = 'dikembalikan' THEN 2 WHEN status = 'menunggu_konfirmasi' THEN 2 WHEN status = 'dipinjam' THEN 3 WHEN status = 'terlambat' THEN 4 ELSE 5 END")
            ->orderBy('tanggal_pinjam')
            ->paginate(10, ['*'], 'page_inventaris')
            ->withQueryString()
            ->appends(['tab' => 'inventaris']);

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

        $pesan = "Peminjaman ruangan laboratorium nomor {$peminjamanDisetujui->nomor_peminjaman} berhasil disetujui.";
        if ($peminjamanDisetujui->lewati_batas_jam) {
            $pesan .= ' Peringatan: jadwal disetujui di luar batas waktu yang disarankan (melewati pukul 18.00 WITA).';
        }

        return back()->with('status', $pesan);
    }

    /**
     * Tolak peminjaman ruangan laboratorium.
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

        return back()->with('status', "Peminjaman ruangan laboratorium nomor {$peminjaman->nomor_peminjaman} dikembalikan ke pemohon untuk perbaikan.");
    }

    /**
     * Batalkan permohonan peminjaman ruangan laboratorium oleh petugas.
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

        return back()->with('status', "Peminjaman ruangan laboratorium nomor {$peminjaman->nomor_peminjaman} telah dibatalkan.");
    }

    /**
     * Setujui peminjaman inventaris laboratorium.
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

        return back()->with('status', "Peminjaman inventaris laboratorium nomor {$peminjaman->nomor_peminjaman} disetujui dan berstatus Dipinjam.");
    }

    /**
     * Tolak peminjaman inventaris laboratorium.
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

        return back()->with('status', "Peminjaman inventaris laboratorium nomor {$peminjaman->nomor_peminjaman} dikembalikan ke pemohon untuk perbaikan.");
    }

    /**
     * Batalkan permohonan peminjaman inventaris laboratorium oleh petugas.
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

        return back()->with('status', "Peminjaman inventaris laboratorium nomor {$peminjaman->nomor_peminjaman} telah dibatalkan.");
    }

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

        return back()->with('status', "Peminjaman inventaris {$peminjaman->nomor_peminjaman} dikembalikan untuk revisi berkas.");
    }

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

        return back()->with('status', "Peminjaman ruangan {$peminjaman->nomor_peminjaman} dikembalikan untuk revisi berkas.");
    }

    /**
     * Verifikasi fisik penyelesaian peminjaman ruangan laboratorium oleh Kepala Lab.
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

        return back()->with('status', "Peminjaman ruangan laboratorium nomor {$peminjaman->nomor_peminjaman} telah diverifikasi selesai.");
    }

    /**
     * Tolak swafoto selesai penggunaan ruangan laboratorium agar pemohon mengunggah ulang foto.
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
            $request->input('catatan_pengembalian'),
            $this->kondisiKelengkapan($request)
        );

        return back()->with('status', "Pengembalian barang laboratorium nomor {$peminjaman->nomor_peminjaman} berhasil dikonfirmasi.");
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
