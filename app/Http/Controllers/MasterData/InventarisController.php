<?php

namespace App\Http\Controllers\MasterData;

use App\Enums\PeranKode;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Inventaris;
use App\Models\KategoriInventaris;
use App\Models\Ruangan;
use App\Support\QrCodeFakultas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
        $query = Inventaris::with(['kategori', 'ruangan', 'kelengkapan']);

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

        $invBukaQr = null;
        if (session('buka_qr')) {
            $invBukaQr = Inventaris::with(['kategori', 'ruangan', 'kelengkapan'])
                ->find(session('buka_qr'));
        }

        return view('dasbor.master-data.inventaris.index', [
            'inventarisList' => $inventarisList,
            'daftarRuanganAktif' => $daftarRuanganAktif,
            'semuaRuangan' => $semuaRuangan,
            'daftarKategori' => $daftarKategori,
            'jumlahRuanganAktif' => $jumlahRuanganAktif,
            'invBukaQr' => $invBukaQr,
        ]);
    }

    /**
     * Tambah barang inventaris fakultas baru (Super Admin & Admin Fakultas).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'kategori_id' => ['required', 'exists:kategori_inventaris,id'],
            'ruangan_id' => [
                'nullable',
                Rule::exists('ruangan', 'id')->where(fn ($q) => $q->where('aktif', true)),
            ],
            'total' => ['required', 'integer', 'min:0'],
            'foto' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'nama.required' => 'Nama barang inventaris wajib diisi.',
            'kategori_id.required' => 'Kategori inventaris wajib dipilih.',
            'total.required' => 'Jumlah total inventaris wajib diisi.',
            'total.min' => 'Jumlah total tidak boleh kurang dari 0.',
            'foto.image' => 'Foto barang harus berupa gambar.',
            'foto.mimes' => 'Format foto yang didukung: JPG, JPEG, atau PNG.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $total = (int) $validated['total'];
        $tersedia = $total; // Pada saat awal penambahan, belum ada yang dipinjam

        $inventaris = Inventaris::create([
            'kode' => $this->buatKodeInventaris($validated['nama']),
            'nama' => $validated['nama'],
            'kategori_id' => $validated['kategori_id'],
            'ruangan_id' => $validated['ruangan_id'] ?? null,
            'total' => $total,
            'tersedia' => $tersedia,
            'aktif' => true,
            'foto_path' => $request->hasFile('foto')
                ? $this->simpanFoto($request->file('foto'))
                : null,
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
                'foto_path' => $inventaris->foto_path,
            ],
            pelaku: $request->user()
        );

        return back()
            ->with('status', "Barang inventaris {$inventaris->nama} ({$inventaris->kode}) berhasil ditambahkan.")
            ->with('buka_qr', $inventaris->id);
    }

    /**
     * Unduh / tampilkan PNG QR inventaris (terbatas hanya Super Admin, Admin Fakultas, Dekan, dan Wakil Dekan).
     */
    public function qr(Request $request, Inventaris $inventaris): Response
    {
        $user = $request->user();

        if (! $user || ! $user->punyaPeran([
            PeranKode::SuperAdmin,
            PeranKode::AdminFakultas,
            PeranKode::Dekan,
            PeranKode::WakilDekan,
        ])) {
            abort(403, 'Akses ditolak. Unduhan QR inventaris hanya tersedia untuk Admin Fakultas, Dekan, Wakil Dekan, dan Super Admin.');
        }

        if (empty($inventaris->token_qr)) {
            $inventaris->forceFill(['token_qr' => Str::random(32)])->save();
        }

        $png = QrCodeFakultas::renderPng($inventaris->urlPublik());
        $namaBerkas = 'qr-inventaris-'.Str::slug($inventaris->kode).'.png';

        $headers = [
            'Content-Type' => 'image/png',
            'Content-Disposition' => ($request->boolean('unduh') ? 'attachment' : 'inline').'; filename="'.$namaBerkas.'"',
        ];

        return response($png, 200, $headers);
    }

    /**
     * Perbarui data inventaris (Super Admin & Admin Fakultas).
     */
    public function update(Request $request, Inventaris $inventaris): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'kategori_id' => ['required', 'exists:kategori_inventaris,id'],
            'ruangan_id' => ['nullable', 'exists:ruangan,id'],
            'total' => ['required', 'integer', 'min:0'],
            'foto' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'hapus_foto' => ['nullable', 'boolean'],
        ], [
            'nama.required' => 'Nama barang inventaris wajib diisi.',
            'total.required' => 'Jumlah total inventaris wajib diisi.',
            'foto.image' => 'Foto barang harus berupa gambar.',
            'foto.mimes' => 'Format foto yang didukung: JPG, JPEG, atau PNG.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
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
        $fotoPath = $inventaris->foto_path;

        if ($request->hasFile('foto')) {
            $this->hapusFotoLama($fotoPath);
            $fotoPath = $this->simpanFoto($request->file('foto'));
        } elseif ($request->boolean('hapus_foto')) {
            $this->hapusFotoLama($fotoPath);
            $fotoPath = null;
        }

        $inventaris->update([
            'nama' => $validated['nama'],
            'kategori_id' => $validated['kategori_id'],
            'ruangan_id' => array_key_exists('ruangan_id', $validated) ? $validated['ruangan_id'] : $inventaris->ruangan_id,
            'total' => $totalBaru,
            'tersedia' => $tersediaBaru,
            'foto_path' => $fotoPath,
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
                'foto_path' => $inventaris->foto_path,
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
     * Hapus barang inventaris (Super Admin & Admin Fakultas).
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
        $fotoPath = $inventaris->foto_path;

        $inventaris->delete();
        $this->hapusFotoLama($fotoPath);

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

    /**
     * Kode inventaris selalu dibuat sistem (bukan isian formulir).
     */
    protected function buatKodeInventaris(string $nama): string
    {
        $awalan = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $nama) ?: 'BRG', 0, 3));

        do {
            $kode = 'INV-'.$awalan.'-'.strtoupper(Str::random(5));
        } while (Inventaris::where('kode', $kode)->exists());

        return $kode;
    }

    protected function simpanFoto(UploadedFile $file): string
    {
        $filename = (string) Str::uuid().'.'.$file->getClientOriginalExtension();

        return $file->storeAs('inventaris', $filename, 'public');
    }

    protected function hapusFotoLama(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
