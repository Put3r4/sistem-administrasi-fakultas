<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Inventaris;
use App\Models\KategoriInventaris;
use App\Models\Ruangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventarisController extends Controller
{
    /**
     * Tampilkan daftar inventaris barang dengan filter ruangan, kategori, dan pencarian.
     */
    public function index(Request $request): View
    {
        $query = Inventaris::with(['kategori', 'ruangan']);

        // Filter Kategori
        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->input('kategori_id'));
        }

        // Pencarian Nama atau Kode
        if ($request->filled('q')) {
            $cari = trim($request->input('q'));
            $query->where(function ($sub) use ($cari) {
                $sub->where('nama', 'like', "%{$cari}%")
                    ->orWhere('kode', 'like', "%{$cari}%");
            });
        }

        $inventarisList = $query->orderBy('nama')->paginate(15)->withQueryString();

        $daftarRuanganAktif = Ruangan::where('aktif', true)->orderBy('nama')->get();
        $semuaRuangan = Ruangan::orderBy('nama')->get();
        $daftarKategori = KategoriInventaris::orderBy('nama')->get();
        $jumlahRuanganAktif = $daftarRuanganAktif->count();

        return view('dasbor.master-data.inventaris.index', [
            'inventarisList' => $inventarisList,
            'daftarRuanganAktif' => $daftarRuanganAktif,
            'semuaRuangan' => $semuaRuangan,
            'daftarKategori' => $daftarKategori,
            'jumlahRuanganAktif' => $jumlahRuanganAktif,
        ]);
    }

    /**
     * Tambah barang inventaris fakultas baru (khusus Super Admin).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'kode' => ['nullable', 'string', 'max:50', 'unique:inventaris,kode'],
            'kategori_id' => ['required', 'exists:kategori_inventaris,id'],
            'ruangan_id' => [
                'nullable',
                Rule::exists('ruangan', 'id')->where(fn ($q) => $q->where('aktif', true)),
            ],
            'total' => ['required', 'integer', 'min:0'],
        ], [
            'nama.required' => 'Nama barang inventaris wajib diisi.',
            'kode.unique' => 'Kode barang inventaris sudah terdaftar.',
            'kategori_id.required' => 'Kategori inventaris wajib dipilih.',
            'total.required' => 'Jumlah total inventaris wajib diisi.',
            'total.min' => 'Jumlah total tidak boleh kurang dari 0.',
        ]);

        // Generate kode otomatis jika tidak diisi manual
        $kode = ! empty($validated['kode'])
            ? trim($validated['kode'])
            : 'INV-'.strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $validated['nama']) ?: 'BRG', 0, 3)).'-'.strtoupper(Str::random(5));

        $total = (int) $validated['total'];
        $tersedia = $total; // Pada saat awal penambahan, belum ada yang dipinjam

        $inventaris = Inventaris::create([
            'kode' => $kode,
            'nama' => $validated['nama'],
            'kategori_id' => $validated['kategori_id'],
            'ruangan_id' => $validated['ruangan_id'] ?? null,
            'total' => $total,
            'tersedia' => $tersedia,
            'aktif' => true,
        ]);

        AuditLog::catat(
            aksi: 'tambah_inventaris',
            objekTipe: 'Inventaris',
            objekId: (string) $inventaris->id,
            data: [
                'kode' => $inventaris->kode,
                'nama' => $inventaris->nama,
                'total' => $inventaris->total,
                'ruangan_id' => $inventaris->ruangan_id,
                'kategori_id' => $inventaris->kategori_id,
            ],
            pelaku: $request->user()
        );

        return back()->with('status', "Barang inventaris {$inventaris->nama} ({$inventaris->kode}) berhasil ditambahkan.");
    }

    /**
     * Perbarui data inventaris (khusus Super Admin).
     */
    public function update(Request $request, Inventaris $inventaris): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'kode' => ['required', 'string', 'max:50', Rule::unique('inventaris', 'kode')->ignore($inventaris->id)],
            'kategori_id' => ['required', 'exists:kategori_inventaris,id'],
            'ruangan_id' => ['nullable', 'exists:ruangan,id'],
            'total' => ['required', 'integer', 'min:0'],
        ], [
            'nama.required' => 'Nama barang inventaris wajib diisi.',
            'kode.required' => 'Kode barang inventaris wajib diisi.',
            'kode.unique' => 'Kode inventaris sudah digunakan barang lain.',
            'total.required' => 'Jumlah total inventaris wajib diisi.',
        ]);

        $totalBaru = (int) $validated['total'];
        $sedangDipinjam = $inventaris->jumlahSedangDipinjam();
        $rusakAtauHilang = $inventaris->jumlahRusakAtauHilang();

        // Aturan ubah total: total tidak boleh lebih kecil dari jumlah yang sedang dipinjam
        if ($totalBaru < $sedangDipinjam) {
            return back()->withErrors([
                'total' => "Jumlah total ({$totalBaru}) tidak boleh lebih kecil dari jumlah unit yang sedang dipinjam ({$sedangDipinjam}).",
            ]);
        }

        if ($totalBaru < ($sedangDipinjam + $rusakAtauHilang)) {
            return back()->withErrors([
                'total' => "Jumlah total ({$totalBaru}) tidak boleh lebih kecil dari jumlah unit yang sedang dipinjam ({$sedangDipinjam}) ditambah unit rusak/hilang ({$rusakAtauHilang}).",
            ]);
        }

        $tersediaBaru = $totalBaru - $sedangDipinjam - $rusakAtauHilang;

        $inventaris->update([
            'nama' => $validated['nama'],
            'kode' => $validated['kode'],
            'kategori_id' => $validated['kategori_id'],
            'ruangan_id' => array_key_exists('ruangan_id', $validated) ? $validated['ruangan_id'] : $inventaris->ruangan_id,
            'total' => $totalBaru,
            'tersedia' => $tersediaBaru,
        ]);

        AuditLog::catat(
            aksi: 'ubah_inventaris',
            objekTipe: 'Inventaris',
            objekId: (string) $inventaris->id,
            data: [
                'nama' => $inventaris->nama,
                'kode' => $inventaris->kode,
                'total' => $inventaris->total,
                'tersedia' => $inventaris->tersedia,
            ],
            pelaku: $request->user()
        );

        return back()->with('status', "Data barang inventaris {$inventaris->nama} berhasil diperbarui.");
    }

    /**
     * Pengeditan jumlah total langsung per baris di tabel (inline) dengan konfirmasi.
     */
    public function updateJumlahInline(Request $request, Inventaris $inventaris): RedirectResponse
    {
        $validated = $request->validate([
            'total' => ['required', 'integer', 'min:0'],
        ], [
            'total.required' => 'Jumlah total inventaris wajib diisi.',
            'total.min' => 'Jumlah total minimal 0.',
        ]);

        $totalBaru = (int) $validated['total'];
        $sedangDipinjam = $inventaris->jumlahSedangDipinjam();
        $rusakAtauHilang = $inventaris->jumlahRusakAtauHilang();

        // Aturan ubah total: total tidak boleh lebih kecil dari jumlah yang sedang dipinjam
        if ($totalBaru < $sedangDipinjam) {
            return back()->withErrors([
                'total' => "Jumlah total ({$totalBaru}) tidak boleh lebih kecil dari jumlah unit yang sedang dipinjam ({$sedangDipinjam}).",
            ]);
        }

        if ($totalBaru < ($sedangDipinjam + $rusakAtauHilang)) {
            return back()->withErrors([
                'total' => "Jumlah total ({$totalBaru}) tidak boleh lebih kecil dari jumlah unit yang sedang dipinjam ({$sedangDipinjam}) ditambah unit rusak/hilang ({$rusakAtauHilang}).",
            ]);
        }

        $tersediaBaru = $totalBaru - $sedangDipinjam - $rusakAtauHilang;

        $inventaris->update([
            'total' => $totalBaru,
            'tersedia' => $tersediaBaru,
        ]);

        AuditLog::catat(
            aksi: 'ubah_jumlah_inventaris_inline',
            objekTipe: 'Inventaris',
            objekId: (string) $inventaris->id,
            data: [
                'kode' => $inventaris->kode,
                'total_sebelumnya' => $inventaris->getOriginal('total'),
                'total_baru' => $totalBaru,
                'tersedia_baru' => $tersediaBaru,
            ],
            pelaku: $request->user()
        );

        return back()->with('status', "Jumlah barang {$inventaris->nama} berhasil diubah menjadi {$totalBaru} unit (Tersedia: {$tersediaBaru}).");
    }

    /**
     * Hapus barang inventaris (khusus Super Admin).
     */
    public function destroy(Request $request, Inventaris $inventaris): RedirectResponse
    {
        $sedangDipinjam = $inventaris->jumlahSedangDipinjam();

        if ($sedangDipinjam > 0) {
            return back()->withErrors([
                'inventaris' => "Barang inventaris {$inventaris->nama} tidak dapat dihapus karena masih ada {$sedangDipinjam} unit yang sedang dipinjam.",
            ]);
        }

        // Proteksi integritas transaksi peminjaman sarana aktif terlindungi via relasi sirkulasi sarpras.

        $nama = $inventaris->nama;
        $kode = $inventaris->kode;
        $id = $inventaris->id;

        $inventaris->delete();

        AuditLog::catat(
            aksi: 'hapus_inventaris',
            objekTipe: 'Inventaris',
            objekId: (string) $id,
            data: [
                'kode' => $kode,
                'nama' => $nama,
            ],
            pelaku: $request->user()
        );

        return back()->with('status', "Barang inventaris {$nama} ({$kode}) berhasil dihapus.");
    }
}
