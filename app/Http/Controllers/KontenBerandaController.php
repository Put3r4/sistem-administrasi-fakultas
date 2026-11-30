<?php

namespace App\Http\Controllers;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\AuditLog;
use App\Models\KontenBeranda;
use App\Models\User;
use App\Notifications\PengumumanDiterbitkan;
use App\Support\MenuHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KontenBerandaController extends Controller
{
    /**
     * Daftar peran pengelola yang boleh melihat dan membuat pengumuman.
     *
     * @return array<int, PeranKode>
     */
    protected function peranPengelola(): array
    {
        return [
            PeranKode::SuperAdmin,
            PeranKode::AdminFakultas,
            PeranKode::Dekan,
            PeranKode::WakilDekan,
        ];
    }

    /**
     * Periksa apakah pengguna saat ini berhak mengelola/membuat pengumuman.
     */
    protected function bisaKelola(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->punyaPeran($this->peranPengelola());
    }

    /**
     * Otorisasi pengelola (Super Admin, Admin Fakultas, Dekan, Wakil Dekan).
     */
    protected function otorisasiPengelola(): void
    {
        if (! $this->bisaKelola()) {
            abort(403, 'Akses ditolak. Hanya Super Admin, Admin Fakultas, Dekan, dan Wakil Dekan yang dapat membuat atau mengelola pengumuman.');
        }
    }

    /**
     * Tentukan prefix rute utama pengumuman.
     */
    protected function getRoutePrefix(): string
    {
        return 'dasbor.pengumuman';
    }

    /**
     * Tampilkan halaman Pengumuman:
     * - Super Admin, Admin Fakultas, Dekan, Wakil Dekan: opsi Lihat Pengumuman & Buat/Kelola Pengumuman
     * - Dosen & Mahasiswa: Lihat Pengumuman saja (khusus pengumuman aktif WITA yang ditujukan untuk perannya)
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $bisaKelola = $this->bisaKelola();
        $peranAktif = MenuHelper::peranAktif();

        $tampilan = $bisaKelola
            ? $request->query('tampilan', 'kelola')
            : 'lihat';

        if (! in_array($tampilan, ['lihat', 'kelola'], true)) {
            $tampilan = $bisaKelola ? 'kelola' : 'lihat';
        }

        // Kueri pengumuman aktif untuk tampilan "Lihat Pengumuman"
        $queryLihat = KontenBeranda::with('penulis')
            ->aktifWita()
            ->untukPeran($bisaKelola ? [$peranAktif, ...$user->perans->pluck('kode')->all()] : [$peranAktif])
            ->orderByDesc('disematkan')
            ->orderByDesc('diterbitkan_pada')
            ->orderByDesc('id');

        if ($request->filled('cari')) {
            $cari = trim((string) $request->input('cari'));
            $queryLihat->where(function ($q) use ($cari) {
                $q->where('judul', 'like', "%{$cari}%")
                    ->orWhere('ringkasan', 'like', "%{$cari}%")
                    ->orWhere('isi', 'like', "%{$cari}%");
            });
        }

        $daftarLihat = $queryLihat->paginate(10, ['*'], 'page_lihat')->withQueryString();

        // Kueri manajemen seluruh draf & pengumuman terbit (khusus pengelola)
        $daftarKelola = null;
        if ($bisaKelola) {
            $queryKelola = KontenBeranda::with('penulis')->latest('id');

            if ($request->filled('status')) {
                $queryKelola->where('status', $request->input('status'));
            }

            if ($request->filled('cari')) {
                $cari = trim((string) $request->input('cari'));
                $queryKelola->where(function ($q) use ($cari) {
                    $q->where('judul', 'like', "%{$cari}%")
                        ->orWhere('ringkasan', 'like', "%{$cari}%");
                });
            }

            $daftarKelola = $queryKelola->paginate(12, ['*'], 'page_kelola')->withQueryString();
        }

        $totalSematan = KontenBeranda::where('disematkan', true)->where('status', 'tayang')->count();
        $routePrefix = $this->getRoutePrefix();
        $daftarPeranOpsi = $this->daftarPeranTarget();

        return view('dasbor.konten-beranda.index', [
            'bisaKelola' => $bisaKelola,
            'tampilan' => $tampilan,
            'daftarLihat' => $daftarLihat,
            'daftarKonten' => $daftarKelola ?? $daftarLihat,
            'totalSematan' => $totalSematan,
            'routePrefix' => $routePrefix,
            'daftarPeranOpsi' => $daftarPeranOpsi,
        ]);
    }

    /**
     * Tampilkan detail satu pengumuman (otorisasi penerima atau pengelola).
     */
    public function show(Request $request, KontenBeranda $konten): View
    {
        $user = $request->user();
        $bisaKelola = $this->bisaKelola();

        if (! $bisaKelola) {
            $peranAktif = MenuHelper::peranAktif();
            if (! $konten->isSedangTayangWita() || ! $konten->isUntukPeran($peranAktif)) {
                abort(403, 'Anda tidak memiliki akses untuk melihat pengumuman ini.');
            }
        }

        return view('dasbor.konten-beranda.show', [
            'pengumuman' => $konten->load('penulis'),
            'bisaKelola' => $bisaKelola,
            'routePrefix' => $this->getRoutePrefix(),
        ]);
    }

    /**
     * Unduh file lampiran pengumuman dengan verifikasi hak akses.
     */
    public function lampiran(Request $request, KontenBeranda $konten): StreamedResponse
    {
        $bisaKelola = $this->bisaKelola();

        if (! $bisaKelola) {
            $peranAktif = MenuHelper::peranAktif();
            if (! $konten->isSedangTayangWita() || ! $konten->isUntukPeran($peranAktif)) {
                abort(403, 'Anda tidak memiliki akses ke lampiran pengumuman ini.');
            }
        }

        if (! $konten->lampiran_path || ! Storage::disk('local')->exists($konten->lampiran_path)) {
            abort(404, 'Berkas lampiran pengumuman tidak ditemukan.');
        }

        $namaUnduh = $konten->lampiran_nama ?: basename($konten->lampiran_path);

        return Storage::disk('local')->download($konten->lampiran_path, $namaUnduh);
    }

    /**
     * Tampilkan form tambah pengumuman baru.
     */
    public function create(): View
    {
        $this->otorisasiPengelola();
        $routePrefix = $this->getRoutePrefix();
        $totalSematan = KontenBeranda::where('disematkan', true)->where('status', 'tayang')->count();

        return view('dasbor.konten-beranda.create', [
            'routePrefix' => $routePrefix,
            'totalSematan' => $totalSematan,
            'daftarPeranOpsi' => $this->daftarPeranTarget(),
        ]);
    }

    /**
     * Simpan pengumuman baru (sebagai Draf atau langsung Terbitkan + Kirim Notifikasi).
     */
    public function store(Request $request): RedirectResponse
    {
        $this->otorisasiPengelola();

        $validated = $this->validasiPengumuman($request);

        $statusFinal = $request->input('aksi_simpan') === 'draf'
            ? 'draf'
            : ($request->input('aksi_simpan') === 'terbitkan' ? 'tayang' : $validated['status']);

        $mulaiTayang = $this->parseWaktuWita($request->input('mulai_tayang'));
        $selesaiTayang = $this->parseWaktuWita($request->input('selesai_tayang'));

        if ($mulaiTayang && $selesaiTayang && $selesaiTayang->lt($mulaiTayang)) {
            return back()->withInput()->withErrors([
                'selesai_tayang' => 'Waktu selesai penayangan harus lebih akhir dari waktu mulai (WITA).',
            ]);
        }

        $disematkan = $request->boolean('disematkan');
        if ($disematkan) {
            $totalSematanAktif = KontenBeranda::where('disematkan', true)->where('status', 'tayang')->count();
            if ($totalSematanAktif >= 3) {
                return back()->withInput()->withErrors([
                    'disematkan' => 'Maksimal hanya 3 pengumuman yang dapat disematkan sekaligus.',
                ]);
            }
        }

        $baseSlug = Str::slug($validated['judul']) ?: 'pengumuman';
        $slug = $baseSlug;
        $counter = 1;
        while (KontenBeranda::where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        $gambarPath = null;
        if ($request->hasFile('gambar_sampul')) {
            $file = $request->file('gambar_sampul');
            $filename = Str::uuid().'.'.$file->getClientOriginalExtension();
            $gambarPath = $file->storeAs('konten-beranda', $filename, 'public');
        }

        $lampiranPath = null;
        $lampiranNama = null;
        if ($request->hasFile('lampiran')) {
            $fileLampiran = $request->file('lampiran');
            $lampiranNama = $fileLampiran->getClientOriginalName();
            $lampiranPath = $fileLampiran->storeAs('pengumuman', Str::uuid().'.'.$fileLampiran->getClientOriginalExtension(), 'local');
        }

        $targetPeran = $this->normalisasiTargetPeran($request->input('target_peran', []));
        $diterbitkanPada = ($statusFinal === 'tayang') ? now() : null;

        $konten = KontenBeranda::create([
            'judul' => $validated['judul'],
            'slug' => $slug,
            'kategori' => $validated['kategori'] ?? 'pengumuman',
            'target_peran' => $targetPeran,
            'ringkasan' => $validated['ringkasan'],
            'isi' => $validated['isi'],
            'gambar_sampul' => $gambarPath,
            'lampiran_path' => $lampiranPath,
            'lampiran_nama' => $lampiranNama,
            'status' => $statusFinal,
            'disematkan' => $disematkan,
            'penulis_id' => auth()->id(),
            'diterbitkan_pada' => $diterbitkanPada,
            'mulai_tayang' => $mulaiTayang,
            'selesai_tayang' => $selesaiTayang,
        ]);

        $jumlahPenerima = 0;
        if ($statusFinal === 'tayang') {
            $jumlahPenerima = $this->kirimNotifikasiTarget($konten);
        }

        AuditLog::catat(
            aksi: 'tambah_pengumuman',
            objekTipe: 'pengumuman',
            objekId: (string) $konten->id,
            data: [
                'judul' => $konten->judul,
                'status' => $konten->status,
                'target_peran' => $targetPeran,
                'notifikasi_terkirim' => $jumlahPenerima,
            ]
        );

        $pesan = $statusFinal === 'tayang'
            ? "Pengumuman '{$konten->judul}' berhasil diterbitkan dan notifikasi dikirim ke {$jumlahPenerima} penerima."
            : "Pengumuman '{$konten->judul}' berhasil disimpan sebagai draf.";

        return redirect()->route($this->getRoutePrefix().'.index', ['tampilan' => 'kelola'])
            ->with('sukses', $pesan);
    }

    /**
     * Form edit pengumuman.
     */
    public function edit(KontenBeranda $konten): View
    {
        $this->otorisasiPengelola();
        $routePrefix = $this->getRoutePrefix();
        $totalSematan = KontenBeranda::where('disematkan', true)
            ->where('status', 'tayang')
            ->where('id', '!=', $konten->id)
            ->count();

        return view('dasbor.konten-beranda.edit', [
            'konten' => $konten,
            'routePrefix' => $routePrefix,
            'totalSematan' => $totalSematan,
            'daftarPeranOpsi' => $this->daftarPeranTarget(),
        ]);
    }

    /**
     * Perbarui pengumuman (simpan sebagai draf atau terbitkan).
     */
    public function update(Request $request, KontenBeranda $konten): RedirectResponse
    {
        $this->otorisasiPengelola();

        $validated = $this->validasiPengumuman($request);

        $statusFinal = $request->input('aksi_simpan') === 'draf'
            ? 'draf'
            : ($request->input('aksi_simpan') === 'terbitkan' ? 'tayang' : $validated['status']);

        $mulaiTayang = $this->parseWaktuWita($request->input('mulai_tayang'));
        $selesaiTayang = $this->parseWaktuWita($request->input('selesai_tayang'));

        if ($mulaiTayang && $selesaiTayang && $selesaiTayang->lt($mulaiTayang)) {
            return back()->withInput()->withErrors([
                'selesai_tayang' => 'Waktu selesai penayangan harus lebih akhir dari waktu mulai (WITA).',
            ]);
        }

        $disematkan = $request->boolean('disematkan');
        if ($disematkan) {
            $totalSematanLain = KontenBeranda::where('disematkan', true)
                ->where('status', 'tayang')
                ->where('id', '!=', $konten->id)
                ->count();

            if ($totalSematanLain >= 3) {
                return back()->withInput()->withErrors([
                    'disematkan' => 'Maksimal hanya 3 pengumuman yang dapat disematkan sekaligus.',
                ]);
            }
        }

        $gambarPath = $konten->gambar_sampul;
        if ($request->hasFile('gambar_sampul')) {
            if ($konten->gambar_sampul && Storage::disk('public')->exists($konten->gambar_sampul)) {
                Storage::disk('public')->delete($konten->gambar_sampul);
            }
            $file = $request->file('gambar_sampul');
            $filename = Str::uuid().'.'.$file->getClientOriginalExtension();
            $gambarPath = $file->storeAs('konten-beranda', $filename, 'public');
        } elseif ($request->boolean('hapus_gambar')) {
            if ($konten->gambar_sampul && Storage::disk('public')->exists($konten->gambar_sampul)) {
                Storage::disk('public')->delete($konten->gambar_sampul);
            }
            $gambarPath = null;
        }

        $lampiranPath = $konten->lampiran_path;
        $lampiranNama = $konten->lampiran_nama;
        if ($request->hasFile('lampiran')) {
            if ($konten->lampiran_path && Storage::disk('local')->exists($konten->lampiran_path)) {
                Storage::disk('local')->delete($konten->lampiran_path);
            }
            $fileLampiran = $request->file('lampiran');
            $lampiranNama = $fileLampiran->getClientOriginalName();
            $lampiranPath = $fileLampiran->storeAs('pengumuman', Str::uuid().'.'.$fileLampiran->getClientOriginalExtension(), 'local');
        } elseif ($request->boolean('hapus_lampiran')) {
            if ($konten->lampiran_path && Storage::disk('local')->exists($konten->lampiran_path)) {
                Storage::disk('local')->delete($konten->lampiran_path);
            }
            $lampiranPath = null;
            $lampiranNama = null;
        }

        $targetPeran = $this->normalisasiTargetPeran($request->input('target_peran', []));
        $diterbitkanPada = $konten->diterbitkan_pada;
        if ($statusFinal === 'tayang' && ! $diterbitkanPada) {
            $diterbitkanPada = now();
        }

        $konten->update([
            'judul' => $validated['judul'],
            'kategori' => $validated['kategori'] ?? 'pengumuman',
            'target_peran' => $targetPeran,
            'ringkasan' => $validated['ringkasan'],
            'isi' => $validated['isi'],
            'gambar_sampul' => $gambarPath,
            'lampiran_path' => $lampiranPath,
            'lampiran_nama' => $lampiranNama,
            'status' => $statusFinal,
            'disematkan' => $disematkan,
            'diterbitkan_pada' => $diterbitkanPada,
            'mulai_tayang' => $mulaiTayang,
            'selesai_tayang' => $selesaiTayang,
        ]);

        $jumlahPenerima = 0;
        if ($statusFinal === 'tayang' && (! $konten->notifikasi_terkirim_pada || $request->boolean('kirim_notifikasi_ulang'))) {
            $jumlahPenerima = $this->kirimNotifikasiTarget($konten);
        }

        AuditLog::catat(
            aksi: 'ubah_pengumuman',
            objekTipe: 'pengumuman',
            objekId: (string) $konten->id,
            data: [
                'judul' => $konten->judul,
                'status' => $konten->status,
                'target_peran' => $targetPeran,
                'notifikasi_terkirim' => $jumlahPenerima,
            ]
        );

        $pesan = $jumlahPenerima > 0
            ? "Pengumuman '{$konten->judul}' berhasil diterbitkan dan notifikasi dikirim ke {$jumlahPenerima} penerima."
            : "Pengumuman '{$konten->judul}' berhasil diperbarui.";

        return redirect()->route($this->getRoutePrefix().'.index', ['tampilan' => 'kelola'])
            ->with('sukses', $pesan);
    }

    /**
     * Terbitkan pengumuman yang sebelumnya disimpan sebagai draf & kirim notifikasi ke peran target.
     */
    public function terbitkan(KontenBeranda $konten): RedirectResponse
    {
        $this->otorisasiPengelola();

        $konten->update([
            'status' => 'tayang',
            'diterbitkan_pada' => $konten->diterbitkan_pada ?? now(),
        ]);

        $jumlahPenerima = $this->kirimNotifikasiTarget($konten);

        AuditLog::catat(
            aksi: 'terbitkan_pengumuman',
            objekTipe: 'pengumuman',
            objekId: (string) $konten->id,
            data: [
                'judul' => $konten->judul,
                'target_peran' => $konten->target_peran,
                'notifikasi_terkirim' => $jumlahPenerima,
            ]
        );

        return redirect()->route($this->getRoutePrefix().'.index', ['tampilan' => 'kelola'])
            ->with('sukses', "Pengumuman '{$konten->judul}' resmi diterbitkan dan notifikasi dikirim ke {$jumlahPenerima} pengguna.");
    }

    /**
     * Hapus pengumuman beserta lampiran dan gambarnya.
     */
    public function destroy(KontenBeranda $konten): RedirectResponse
    {
        $this->otorisasiPengelola();

        $judul = $konten->judul;

        if ($konten->gambar_sampul && Storage::disk('public')->exists($konten->gambar_sampul)) {
            Storage::disk('public')->delete($konten->gambar_sampul);
        }

        if ($konten->lampiran_path && Storage::disk('local')->exists($konten->lampiran_path)) {
            Storage::disk('local')->delete($konten->lampiran_path);
        }

        AuditLog::catat(
            aksi: 'hapus_pengumuman',
            objekTipe: 'pengumuman',
            objekId: (string) $konten->id,
            data: ['judul' => $judul]
        );

        $konten->delete();

        return redirect()->route($this->getRoutePrefix().'.index', ['tampilan' => 'kelola'])
            ->with('sukses', "Pengumuman '{$judul}' berhasil dihapus.");
    }

    /**
     * Beralih status sematan (sticky toggle).
     */
    public function toggleSematkan(KontenBeranda $konten): RedirectResponse
    {
        $this->otorisasiPengelola();

        $keadaanBaru = ! $konten->disematkan;

        if ($keadaanBaru) {
            $totalSematanLain = KontenBeranda::where('disematkan', true)
                ->where('status', 'tayang')
                ->where('id', '!=', $konten->id)
                ->count();

            if ($totalSematanLain >= 3) {
                return back()->with('bahaya', 'Maksimal hanya 3 pengumuman yang dapat disematkan sekaligus.');
            }
        }

        $konten->update(['disematkan' => $keadaanBaru]);

        AuditLog::catat(
            aksi: $keadaanBaru ? 'sematkan_pengumuman' : 'lepas_sematan_pengumuman',
            objekTipe: 'pengumuman',
            objekId: (string) $konten->id,
            data: ['judul' => $konten->judul]
        );

        $pesan = $keadaanBaru ? 'Pengumuman berhasil disematkan di urutan teratas.' : 'Sematan pengumuman berhasil dilepas.';

        return back()->with('sukses', $pesan);
    }

    /**
     * Daftar pilihan peran target pengumuman.
     *
     * @return array<string, string>
     */
    protected function daftarPeranTarget(): array
    {
        return [
            PeranKode::Mahasiswa->value => 'Mahasiswa',
            PeranKode::Dosen->value => 'Dosen',
            PeranKode::AdminFakultas->value => 'Admin Fakultas',
            PeranKode::Dekan->value => 'Dekan',
            PeranKode::WakilDekan->value => 'Wakil Dekan',
            PeranKode::SuperAdmin->value => 'Super Admin',
        ];
    }

    /**
     * Validasi input formulir pengumuman.
     *
     * @return array<string, mixed>
     */
    protected function validasiPengumuman(Request $request): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'kategori' => ['nullable', 'in:berita,pengumuman'],
            'target_peran' => ['nullable', 'array'],
            'target_peran.*' => ['in:semua,mahasiswa,dosen,admin_fakultas,dekan,wakil_dekan,super_admin'],
            'ringkasan' => ['required', 'string', 'max:1000'],
            'isi' => ['required', 'string'],
            'status' => ['required', 'in:draf,tayang'],
            'disematkan' => ['nullable', 'boolean'],
            'gambar_sampul' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png', 'max:5120'],
            'mulai_tayang' => ['nullable', 'string', 'max:50'],
            'selesai_tayang' => ['nullable', 'string', 'max:50'],
        ], [
            'judul.required' => 'Judul pengumuman wajib diisi.',
            'ringkasan.required' => 'Ringkasan pengumuman wajib diisi.',
            'isi.required' => 'Isi pengumuman wajib diisi.',
            'gambar_sampul.image' => 'Berkas gambar sampul harus berupa gambar.',
            'gambar_sampul.mimes' => 'Format gambar yang didukung: JPG, PNG, atau WEBP.',
            'gambar_sampul.max' => 'Ukuran gambar sampul maksimal 2 MB.',
            'lampiran.mimes' => 'Format lampiran yang didukung: PDF, DOC, DOCX, XLS, XLSX, JPG, atau PNG.',
            'lampiran.max' => 'Ukuran berkas lampiran pengumuman maksimal 5 MB.',
        ]);
    }

    /**
     * Normalisasi target peran (default ke semua peran bila kosong).
     *
     * @param  array<int, string>|string  $input
     * @return array<int, string>
     */
    protected function normalisasiTargetPeran(array|string $input): array
    {
        $items = array_values(array_unique(array_filter((array) $input)));

        if (empty($items) || in_array('semua', $items, true)) {
            return array_keys($this->daftarPeranTarget());
        }

        return $items;
    }

    /**
     * Parse input tanggal/waktu format Indonesia/ISO dalam zona waktu WITA dan ubah ke timezone aplikasi.
     */
    protected function parseWaktuWita(?string $nilai): ?Carbon
    {
        $teks = trim((string) $nilai);
        if ($teks === '') {
            return null;
        }

        $formatList = ['d/m/Y H:i', 'd/m/Y H.i', 'Y-m-d\TH:i', 'Y-m-d H:i', 'Y-m-d H:i:s', 'd-m-Y H:i'];
        foreach ($formatList as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $teks, 'Asia/Makassar');
                if ($dt !== false) {
                    return $dt->setTimezone(config('app.timezone', 'UTC'));
                }
            } catch (\Throwable) {
                continue;
            }
        }

        try {
            return Carbon::parse($teks, 'Asia/Makassar')->setTimezone(config('app.timezone', 'UTC'));
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Kirim notifikasi ke seluruh pengguna aktif pada peran target pengumuman.
     */
    protected function kirimNotifikasiTarget(KontenBeranda $konten): int
    {
        $targetPeran = $konten->target_peran ?? [];
        if (empty($targetPeran) || in_array('semua', $targetPeran, true)) {
            $targetPeran = array_keys($this->daftarPeranTarget());
        }

        $penerima = User::where('status_akun', StatusAkun::Aktif->value)
            ->whereHas('perans', fn ($q) => $q->whereIn('kode', $targetPeran))
            ->get();

        foreach ($penerima as $user) {
            $user->notify(new PengumumanDiterbitkan($konten));
        }

        $konten->update(['notifikasi_terkirim_pada' => now()]);

        return $penerima->count();
    }
}
