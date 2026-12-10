<?php

namespace App\Http\Controllers;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\Inventaris;
use App\Models\KategoriInventaris;
use App\Models\Ormawa;
use App\Models\PeminjamanInventaris;
use App\Models\RiwayatPeminjaman;
use App\Models\User;
use App\Notifications\PeminjamanDiajukan;
use App\Notifications\PeminjamanDibatalkan;
use App\Services\BerkasService;
use App\Services\PeminjamanInventarisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PeminjamanInventarisPemohonController extends Controller
{
    public function __construct(
        protected PeminjamanInventarisService $inventarisService,
        protected BerkasService $berkasService
    ) {}

    /**
     * Tampilkan katalog barang inventaris, keranjang multi-barang, dan riwayat peminjaman.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Inventaris::with(['kategori', 'kelengkapan'])
            ->where('aktif', true);

        // Filter Kategori
        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->input('kategori_id'));
        }

        // Pencarian Nama / Kode
        if ($request->filled('q')) {
            $keyword = '%'.$request->input('q').'%';
            $query->where(function ($q) use ($keyword) {
                $q->where('nama', 'like', $keyword)
                    ->orWhere('kode', 'like', $keyword);
            });
        }

        // 6 item = 3 baris × 2 kolom, mendekati tinggi panel Keranjang + formulir di kanan.
        $daftarInventaris = $query->orderBy('nama')
            ->paginate(6, ['*'], 'katalog')
            ->withQueryString();
        $kategoriList = KategoriInventaris::orderBy('nama')->get();
        $ruanganList = collect();

        $riwayat = PeminjamanInventaris::with(['details.inventaris', 'dokumen'])
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(10, ['*'], 'riwayat')
            ->withQueryString();

        $peran = $user->punyaPeran(PeranKode::Mahasiswa) ? 'mahasiswa' : 'dosen';

        return view('dasbor.pemohon.peminjaman-inventaris.index', [
            'daftarInventaris' => $daftarInventaris,
            'kategoriList' => $kategoriList,
            'ruanganList' => $ruanganList,
            'riwayat' => $riwayat,
            'peran' => $peran,
        ]);
    }

    /**
     * Proses pengajuan peminjaman barang inventaris multi-item.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! Gate::forUser($user)->allows('create', PeminjamanInventaris::class)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengajukan peminjaman inventaris.');
        }

        $request->validate([
            'tanggal_pinjam' => ['required', 'date_format:Y-m-d'],
            'rencana_kembali' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_pinjam'],
            'keperluan' => ['required', 'string', 'max:1000'],
            'kategori' => ['required', 'in:pribadi,ormawa'],
            'ormawa_id' => ['required_if:kategori,ormawa', 'nullable', 'integer', 'exists:ormawa,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.inventaris_id' => ['required', 'exists:inventaris,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'surat_pengantar' => ['nullable', 'file'],
            'foto_selfie' => ['required', 'file', 'image', 'max:5120'],
            'selfie_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'selfie_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'selfie_akurasi' => ['nullable', 'numeric', 'min:0'],
            'selfie_waktu_lokal' => ['nullable', 'string', 'max:80'],
        ], [
            'tanggal_pinjam.required' => 'Tanggal pinjam wajib diisi.',
            'rencana_kembali.required' => 'Tanggal rencana kembali wajib diisi.',
            'rencana_kembali.after_or_equal' => 'Tanggal rencana kembali tidak boleh mendahului tanggal pinjam.',
            'keperluan.required' => 'Keperluan peminjaman wajib diisi.',
            'items.required' => 'Minimal satu barang inventaris harus dipilih dalam keranjang.',
            'items.min' => 'Minimal satu barang inventaris harus dipilih dalam keranjang.',
            'ormawa_id.required_if' => 'Organisasi mahasiswa wajib dipilih jika peminjaman atas nama Ormawa.',
            'foto_selfie.required' => 'Swafoto pemohon wajib dilampirkan saat mengajukan.',
            'foto_selfie.image' => 'Berkas swafoto harus berupa gambar.',
            'foto_selfie.max' => 'Ukuran swafoto maksimal 5 MB.',
        ]);

        // Simpan surat pengantar jika kategori Ormawa atau berkas dilampirkan
        $suratPengantarBerkasId = null;

        if ($request->hasFile('surat_pengantar')) {
            $berkas = $this->berkasService->simpanSuratPengantar($request->file('surat_pengantar'), $user);
            $suratPengantarBerkasId = $berkas->id;
        } elseif ($request->input('kategori') === 'ormawa') {
            throw ValidationException::withMessages([
                'surat_pengantar' => 'Permohonan atas nama Ormawa / Organisasi wajib melampirkan berkas surat pengantar kegiatan (PDF, maks 2 MB).',
            ]);
        }

        $ormawaId = null;
        $namaOrganisasi = null;
        if ($request->input('kategori') === 'ormawa') {
            $ormawa = Ormawa::query()
                ->terverifikasiUntukPilihan()
                ->whereKey((int) $request->input('ormawa_id'))
                ->first();
            if (! $ormawa) {
                throw ValidationException::withMessages([
                    'ormawa_id' => 'Organisasi mahasiswa yang dipilih belum terverifikasi atau SK kepengurusannya belum sah.',
                ]);
            }
            $ormawaId = $ormawa->id;
            $namaOrganisasi = $ormawa->nama;
        }

        $selfieBerkas = $this->berkasService->simpanSelfie(
            $request->file('foto_selfie'),
            $user,
            [
                'lat' => $request->input('selfie_lat'),
                'lng' => $request->input('selfie_lng'),
                'akurasi' => $request->input('selfie_akurasi'),
                'waktu_lokal' => $request->input('selfie_waktu_lokal'),
            ]
        );

        $data = [
            'tanggal_pinjam' => $request->input('tanggal_pinjam'),
            'rencana_kembali' => $request->input('rencana_kembali'),
            'keperluan' => $request->input('keperluan'),
            'ormawa_id' => $ormawaId,
            'nama_organisasi' => $namaOrganisasi,
            'surat_pengantar_berkas_id' => $suratPengantarBerkasId,
            'selfie_mulai_berkas_id' => $selfieBerkas->id,
        ];

        $items = $request->input('items', []);

        $peminjaman = $this->inventarisService->ajukan($user, $data, $items);

        // 1. Notifikasi ke pemohon sendiri
        $user->notify(new PeminjamanDiajukan($peminjaman, 'pemohon'));

        // 2. Notifikasi ke seluruh Admin Fakultas aktif
        $admins = User::whereHas('perans', fn ($q) => $q->where('kode', PeranKode::AdminFakultas->value))
            ->where('status_akun', StatusAkun::Aktif)
            ->get();

        foreach ($admins as $admin) {
            $admin->notify(new PeminjamanDiajukan($peminjaman, 'admin'));
        }

        // 3. Notifikasi ke Kepala Lab jika barang berasal dari laboratorium dalam cakupan
        $peminjaman->loadMissing('details.inventaris.ruangan.prodis');
        $prodiIds = $peminjaman->details->flatMap(function ($d) {
            return $d->inventaris?->ruangan?->prodis->pluck('id') ?? collect();
        })->unique()->toArray();

        if (! empty($prodiIds)) {
            $kalabs = User::whereHas('jabatanAktif', fn ($q) => $q->where('jenis', JenisJabatan::KepalaLab)->whereIn('prodi_id', $prodiIds))
                ->where('status_akun', StatusAkun::Aktif)
                ->get();

            foreach ($kalabs as $kalab) {
                $kalab->notify(new PeminjamanDiajukan($peminjaman, 'kalab'));
            }
        }

        $rutePrefix = $user->punyaPeran(PeranKode::Mahasiswa) ? 'dasbor.mahasiswa' : 'dasbor.dosen';

        return redirect()->route("{$rutePrefix}.peminjaman-inventaris.show", $peminjaman->id)
            ->with('status', "Permohonan peminjaman inventaris nomor {$peminjaman->nomor_peminjaman} berhasil diajukan.");
    }

    /**
     * Tampilkan detail permohonan peminjaman inventaris beserta detail barang dan riwayat status.
     */
    public function show(Request $request, PeminjamanInventaris $peminjaman): View
    {
        $user = $request->user();

        if (! Gate::forUser($user)->allows('view', $peminjaman)) {
            abort(403, 'Akses ditolak. Anda tidak berwenang melihat peminjaman ini.');
        }

        $peminjaman->load([
            'details.inventaris.ruangan',
            'details.inventaris.kategori',
            'details.kelengkapan',
            'suratPengantar',
            'disetujuiOleh',
            'petugasSerahTerima',
            'petugasPengembalian',
            'dokumen',
            'selfieMulai',
            'selfieSelesai',
        ]);

        $riwayatStatus = RiwayatPeminjaman::with('pelaku')
            ->where('jenis', 'inventaris')
            ->where('peminjaman_id', $peminjaman->id)
            ->orderBy('created_at', 'asc')
            ->get();

        $peran = $user->punyaPeran(PeranKode::Mahasiswa) ? 'mahasiswa' : 'dosen';

        return view('dasbor.pemohon.peminjaman-inventaris.show', [
            'peminjaman' => $peminjaman,
            'riwayatStatus' => $riwayatStatus,
            'peran' => $peran,
        ]);
    }

    /**
     * Batalkan permohonan peminjaman inventaris oleh pemohon
     * (Diajukan, Perlu Revisi, atau Ditolak).
     */
    public function batalkan(Request $request, PeminjamanInventaris $peminjaman): RedirectResponse
    {
        $user = $request->user();

        if (! Gate::forUser($user)->allows('batalkan', $peminjaman)) {
            abort(403, 'Akses ditolak. Anda tidak dapat membatalkan peminjaman ini.');
        }

        $request->validate([
            'alasan' => ['nullable', 'string', 'max:500'],
        ]);

        $alasan = $request->input('alasan', 'Dibatalkan oleh pemohon atas permintaan sendiri.');

        $this->inventarisService->batalkan($peminjaman, $user, $alasan);

        // Notifikasi ke seluruh Admin Fakultas aktif
        $admins = User::whereHas('perans', fn ($q) => $q->where('kode', PeranKode::AdminFakultas->value))
            ->where('status_akun', StatusAkun::Aktif)
            ->get();

        foreach ($admins as $admin) {
            $admin->notify(new PeminjamanDibatalkan($peminjaman, $alasan));
        }

        return back()->with('status', "Permohonan peminjaman inventaris {$peminjaman->nomor_peminjaman} berhasil dibatalkan.");
    }

    /**
     * Kirim ulang permohonan setelah memperbaiki berkas (status Perlu Revisi).
     */
    public function kirimUlang(Request $request, PeminjamanInventaris $peminjaman): RedirectResponse
    {
        Gate::authorize('view', $peminjaman);

        $suratId = null;
        if ($request->hasFile('surat_pengantar')) {
            $berkas = $this->berkasService->simpanSuratPengantar($request->file('surat_pengantar'), $request->user());
            $suratId = $berkas->id;
        }

        $this->inventarisService->kirimUlangSetelahRevisi($peminjaman, $request->user(), $suratId);

        return back()->with('status', "Permohonan {$peminjaman->nomor_peminjaman} berhasil dikirim ulang dan kembali menunggu verifikasi.");
    }

    /**
     * Unggah swafoto pengambilan barang sebagai bukti sebelum petugas mencatat serah terima.
     */
    public function selfieMulai(Request $request, PeminjamanInventaris $peminjaman): RedirectResponse
    {
        Gate::authorize('unggahSelfieMulai', $peminjaman);

        $request->validate([
            'foto_selfie' => ['required', 'file', 'image', 'max:5120'],
            'selfie_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'selfie_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'selfie_akurasi' => ['nullable', 'numeric', 'min:0'],
            'selfie_waktu_lokal' => ['nullable', 'string', 'max:80'],
        ], [
            'foto_selfie.required' => 'Swafoto pengambilan wajib diunggah.',
            'foto_selfie.image' => 'Berkas swafoto harus berupa gambar.',
            'foto_selfie.max' => 'Ukuran swafoto maksimal 5 MB.',
        ]);

        $berkas = $this->berkasService->simpanSelfie(
            $request->file('foto_selfie'),
            $request->user(),
            [
                'lat' => $request->input('selfie_lat'),
                'lng' => $request->input('selfie_lng'),
                'akurasi' => $request->input('selfie_akurasi'),
                'waktu_lokal' => $request->input('selfie_waktu_lokal'),
            ]
        );
        $this->inventarisService->unggahSelfieMulai($peminjaman, $request->user(), $berkas);

        return back()->with('status', 'Swafoto pengambilan berhasil diunggah. Petugas akan memverifikasi dan mencatat serah terima barang.');
    }

    /**
     * Unggah swafoto pengembalian barang; status berubah menjadi Menunggu Konfirmasi Kembali.
     */
    public function selfieKembali(Request $request, PeminjamanInventaris $peminjaman): RedirectResponse
    {
        Gate::authorize('unggahSelfieKembali', $peminjaman);

        $request->validate([
            'foto_selfie' => ['required', 'file', 'image', 'max:5120'],
            'selfie_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'selfie_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'selfie_akurasi' => ['nullable', 'numeric', 'min:0'],
            'selfie_waktu_lokal' => ['nullable', 'string', 'max:80'],
        ], [
            'foto_selfie.required' => 'Swafoto pengembalian wajib diunggah.',
            'foto_selfie.image' => 'Berkas swafoto harus berupa gambar.',
            'foto_selfie.max' => 'Ukuran swafoto maksimal 5 MB.',
        ]);

        $berkas = $this->berkasService->simpanSelfie(
            $request->file('foto_selfie'),
            $request->user(),
            [
                'lat' => $request->input('selfie_lat'),
                'lng' => $request->input('selfie_lng'),
                'akurasi' => $request->input('selfie_akurasi'),
                'waktu_lokal' => $request->input('selfie_waktu_lokal'),
            ]
        );
        $this->inventarisService->unggahSelfieKembali($peminjaman, $request->user(), $berkas);

        return back()->with('status', 'Swafoto pengembalian berhasil diunggah. Menunggu pengesahan pengembalian oleh petugas.');
    }
}
