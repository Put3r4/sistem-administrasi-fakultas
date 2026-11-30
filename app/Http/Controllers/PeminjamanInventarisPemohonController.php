<?php

namespace App\Http\Controllers;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\Inventaris;
use App\Models\KategoriInventaris;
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

        $query = Inventaris::with(['kategori'])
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

        $daftarInventaris = $query->orderBy('nama')->get();
        $kategoriList = KategoriInventaris::orderBy('nama')->get();
        $ruanganList = collect();

        $riwayat = PeminjamanInventaris::with(['details.inventaris', 'dokumen'])
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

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
            'nama_organisasi' => ['required_if:kategori,ormawa', 'nullable', 'string', 'max:150'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.inventaris_id' => ['required', 'exists:inventaris,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'surat_pengantar' => ['nullable', 'file'],
        ], [
            'tanggal_pinjam.required' => 'Tanggal pinjam wajib diisi.',
            'rencana_kembali.required' => 'Tanggal rencana kembali wajib diisi.',
            'rencana_kembali.after_or_equal' => 'Tanggal rencana kembali tidak boleh mendahului tanggal pinjam.',
            'keperluan.required' => 'Keperluan peminjaman wajib diisi.',
            'items.required' => 'Minimal satu barang inventaris harus dipilih dalam keranjang.',
            'items.min' => 'Minimal satu barang inventaris harus dipilih dalam keranjang.',
            'nama_organisasi.required_if' => 'Nama organisasi / ormawa wajib diisi jika peminjaman atas nama Ormawa.',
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

        $data = [
            'tanggal_pinjam' => $request->input('tanggal_pinjam'),
            'rencana_kembali' => $request->input('rencana_kembali'),
            'keperluan' => $request->input('keperluan'),
            'nama_organisasi' => $request->input('kategori') === 'ormawa' ? $request->input('nama_organisasi') : null,
            'surat_pengantar_berkas_id' => $suratPengantarBerkasId,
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
            'suratPengantar',
            'disetujuiOleh',
            'petugasSerahTerima',
            'petugasPengembalian',
            'dokumen',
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
     * Batalkan permohonan peminjaman inventaris oleh pemohon (hanya saat status Diajukan).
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
}
