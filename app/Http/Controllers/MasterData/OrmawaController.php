<?php

namespace App\Http\Controllers\MasterData;

use App\Enums\StatusOrmawa;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Layanan;
use App\Models\Ormawa;
use App\Models\OrmawaDokumen;
use App\Models\OrmawaRiwayat;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\Pengajuan;
use App\Services\OrmawaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrmawaController extends Controller
{
    public function __construct(
        protected OrmawaService $ormawaService,
    ) {}

    /**
     * Tampilkan daftar master data ormawa beserta tabel riwayat perubahan dan dokumen yang diberikan.
     */
    public function index(Request $request): View
    {
        $query = Ormawa::query()
            ->with(['diperbaruiOleh', 'pengajuanTerakhir', 'dokumen.berkas'])
            ->withCount(['dokumen', 'riwayat']);

        if ($request->filled('q')) {
            $cari = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($cari) {
                $sub->where('nama', 'like', "%{$cari}%")
                    ->orWhere('nomor_sk', 'like', "%{$cari}%")
                    ->orWhere('nama_penanggung_jawab', 'like', "%{$cari}%")
                    ->orWhere('periode_kepengurusan', 'like', "%{$cari}%");
            });
        }

        if ($request->filled('jenis')) {
            $query->where('jenis', (string) $request->input('jenis'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        $ormawaList = $query
            ->orderByDesc('updated_at')
            ->orderBy('nama')
            ->paginate(15, ['*'], 'page')
            ->withQueryString();

        $riwayatQuery = OrmawaRiwayat::query()
            ->with(['ormawa', 'pelaku', 'pengajuan']);

        if ($request->filled('riwayat_ormawa_id')) {
            $riwayatQuery->where('ormawa_id', (int) $request->input('riwayat_ormawa_id'));
        }

        $riwayatList = $riwayatQuery
            ->orderByDesc('waktu')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'riwayat_page')
            ->withQueryString();

        $filterSuratOrmawaId = $request->filled('surat_ormawa_id')
            ? (int) $request->input('surat_ormawa_id')
            : null;

        return view('dasbor.master-data.ormawa.index', [
            'ormawaList' => $ormawaList,
            'riwayatList' => $riwayatList,
            'daftarSuratOrmawa' => $this->kumpulkanSuratPengajuanOrmawa($filterSuratOrmawaId),
            'filterSuratOrmawaId' => $filterSuratOrmawaId,
            'semuaOrmawaRingkas' => Ormawa::query()->orderBy('nama')->get(['id', 'nama']),
            'totalOrmawa' => Ormawa::count(),
            'totalOrmawaAktif' => Ormawa::where('status', StatusOrmawa::Aktif->value)->count(),
            'totalDokumen' => OrmawaDokumen::count(),
            'totalRiwayat' => OrmawaRiwayat::count(),
            'daftarJenis' => Ormawa::daftarJenis(),
            'daftarStatus' => StatusOrmawa::cases(),
            'daftarJenisDokumen' => OrmawaDokumen::daftarJenisDokumen(),
        ]);
    }

    /**
     * Agregasi pengajuan/peminjaman yang mengatasnamakan Ormawa terdaftar.
     *
     * @return Collection<int, array{jenis: string, ormawa: string, ormawa_id: int|null, nomor: string, pemohon: string, status: string, tanggal: string|null, tautan: string|null}>
     */
    protected function kumpulkanSuratPengajuanOrmawa(?int $filterOrmawaId = null): Collection
    {
        $layananGedungId = Layanan::query()->where('kode', '05_peminjaman_gedung')->value('id');

        $pengajuanGedung = collect();
        if ($layananGedungId) {
            $pengajuanGedung = Pengajuan::query()
                ->with(['user', 'layanan'])
                ->where('layanan_id', $layananGedungId)
                ->where(function ($q) {
                    $q->where('snapshot_data->data_form->jenis_pemohon', 'Ormawa')
                        ->orWhereNotNull('snapshot_data->data_form->ormawa_id');
                })
                ->latest('id')
                ->limit(100)
                ->get()
                ->map(function (Pengajuan $pengajuan) {
                    $dataForm = is_array($pengajuan->snapshot_data['data_form'] ?? null)
                        ? $pengajuan->snapshot_data['data_form']
                        : [];
                    $ormawaId = isset($dataForm['ormawa_id']) ? (int) $dataForm['ormawa_id'] : null;

                    return [
                        'jenis' => 'Peminjaman Gedung',
                        'ormawa' => (string) ($dataForm['nama_ormawa'] ?? '-'),
                        'ormawa_id' => $ormawaId,
                        'nomor' => (string) ($pengajuan->nomor_tiket ?: '#'.$pengajuan->id),
                        'pemohon' => (string) ($pengajuan->user?->name ?? '-'),
                        'status' => (string) ($pengajuan->status?->value ?? '-'),
                        'tanggal' => optional($pengajuan->created_at)?->setTimezone('Asia/Makassar')->format('d/m/Y H:i'),
                        'tautan' => route('dasbor.admin-fakultas.antrean.show', $pengajuan->id),
                    ];
                });
        }

        $ruangan = PeminjamanRuangan::query()
            ->with('user')
            ->whereNotNull('ormawa_id')
            ->when($filterOrmawaId, fn ($q) => $q->where('ormawa_id', $filterOrmawaId))
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (PeminjamanRuangan $item) => [
                'jenis' => 'Peminjaman Ruangan',
                'ormawa' => (string) ($item->nama_organisasi ?? '-'),
                'ormawa_id' => $item->ormawa_id ? (int) $item->ormawa_id : null,
                'nomor' => (string) ($item->nomor_peminjaman ?? '#'.$item->id),
                'pemohon' => (string) ($item->user?->name ?? '-'),
                'status' => (string) ($item->status?->value ?? $item->status ?? '-'),
                'tanggal' => optional($item->created_at)?->setTimezone('Asia/Makassar')->format('d/m/Y H:i'),
                'tautan' => route('dasbor.sarpras.pemantauan.ruangan', $item),
            ]);

        $inventaris = PeminjamanInventaris::query()
            ->with('user')
            ->whereNotNull('ormawa_id')
            ->when($filterOrmawaId, fn ($q) => $q->where('ormawa_id', $filterOrmawaId))
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (PeminjamanInventaris $item) => [
                'jenis' => 'Peminjaman Inventaris',
                'ormawa' => (string) ($item->nama_organisasi ?? '-'),
                'ormawa_id' => $item->ormawa_id ? (int) $item->ormawa_id : null,
                'nomor' => (string) ($item->nomor_peminjaman ?? '#'.$item->id),
                'pemohon' => (string) ($item->user?->name ?? '-'),
                'status' => (string) ($item->status?->value ?? $item->status ?? '-'),
                'tanggal' => optional($item->created_at)?->setTimezone('Asia/Makassar')->format('d/m/Y H:i'),
                'tautan' => route('dasbor.sarpras.pemantauan.inventaris', $item),
            ]);

        return $pengajuanGedung
            ->concat($ruangan)
            ->concat($inventaris)
            ->when($filterOrmawaId, fn (Collection $koleksi) => $koleksi->where('ormawa_id', $filterOrmawaId)->values())
            ->sortByDesc('tanggal')
            ->values();
    }

    /**
     * Tampilkan halaman detail satu organisasi mahasiswa beserta arsip dokumen & riwayat lengkapnya.
     */
    public function show(Ormawa $ormawa): View
    {
        $ormawa->load([
            'penanggungJawab',
            'pengajuanTerakhir',
            'diperbaruiOleh',
            'dokumen.berkas',
            'dokumen.pengajuan',
            'dokumen.diunggahOleh',
            'riwayat.pelaku',
            'riwayat.pengajuan',
        ]);

        return view('dasbor.master-data.ormawa.show', [
            'ormawa' => $ormawa,
            'daftarJenis' => Ormawa::daftarJenis(),
            'daftarStatus' => StatusOrmawa::cases(),
            'daftarJenisDokumen' => OrmawaDokumen::daftarJenisDokumen(),
        ]);
    }

    /**
     * Tambah organisasi mahasiswa baru beserta dokumen awal opsional.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('kelola-ormawa');

        $daftarJenisDok = array_keys(OrmawaDokumen::daftarJenisDokumen());
        $daftarStatus = array_map(fn (StatusOrmawa $s) => $s->value, StatusOrmawa::cases());

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150', 'unique:ormawa,nama'],
            'jenis' => ['required', Rule::in(Ormawa::daftarJenis())],
            'periode_kepengurusan' => ['nullable', 'string', 'max:50'],
            'nama_penanggung_jawab' => ['nullable', 'string', 'max:150'],
            'nim_penanggung_jawab' => ['nullable', 'string', 'max:30'],
            'prodi_penanggung_jawab' => ['nullable', 'string', 'max:100'],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
            'status' => ['required', Rule::in($daftarStatus)],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'dokumen_awal' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
            'jenis_dokumen_awal' => ['nullable', Rule::in($daftarJenisDok)],
            'nama_dokumen_awal' => ['nullable', 'string', 'max:200'],
            'keterangan_dokumen_awal' => ['nullable', 'string', 'max:500'],
        ], [
            'nama.required' => 'Nama organisasi mahasiswa wajib diisi.',
            'nama.unique' => 'Nama organisasi mahasiswa sudah terdaftar.',
            'jenis.required' => 'Jenis organisasi wajib dipilih.',
            'status.required' => 'Status organisasi wajib dipilih.',
            'dokumen_awal.mimes' => 'Format dokumen awal harus PDF, DOC, DOCX, JPG, atau PNG.',
            'dokumen_awal.max' => 'Ukuran dokumen awal maksimal 10 MB.',
        ]);

        $ormawa = $this->ormawaService->buatOrmawa(
            data: $validated,
            pelaku: $request->user(),
            fileDokumen: $request->file('dokumen_awal'),
            jenisDokumen: $validated['jenis_dokumen_awal'] ?? null,
            namaDokumen: $validated['nama_dokumen_awal'] ?? null,
            keteranganDokumen: $validated['keterangan_dokumen_awal'] ?? null
        );

        return back()->with('status', "Data Ormawa {$ormawa->nama} berhasil ditambahkan.");
    }

    /**
     * Perbarui data organisasi mahasiswa dan catat riwayat perubahannya.
     */
    public function update(Request $request, Ormawa $ormawa): RedirectResponse
    {
        Gate::authorize('kelola-ormawa');

        $daftarStatus = array_map(fn (StatusOrmawa $s) => $s->value, StatusOrmawa::cases());

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150', Rule::unique('ormawa', 'nama')->ignore($ormawa->id)],
            'jenis' => ['required', Rule::in(Ormawa::daftarJenis())],
            'periode_kepengurusan' => ['nullable', 'string', 'max:50'],
            'nama_penanggung_jawab' => ['nullable', 'string', 'max:150'],
            'nim_penanggung_jawab' => ['nullable', 'string', 'max:30'],
            'prodi_penanggung_jawab' => ['nullable', 'string', 'max:100'],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
            'status' => ['required', Rule::in($daftarStatus)],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'catatan_perubahan' => ['nullable', 'string', 'max:500'],
        ], [
            'nama.required' => 'Nama organisasi mahasiswa wajib diisi.',
            'nama.unique' => 'Nama organisasi mahasiswa sudah digunakan entitas lain.',
            'jenis.required' => 'Jenis organisasi wajib dipilih.',
            'status.required' => 'Status organisasi wajib dipilih.',
        ]);

        $ormawa = $this->ormawaService->perbaruiOrmawa(
            ormawa: $ormawa,
            data: $validated,
            pelaku: $request->user(),
            catatanPerubahan: $validated['catatan_perubahan'] ?? null
        );

        return back()->with('status', "Data Ormawa {$ormawa->nama} berhasil diperbarui dan dicatat dalam riwayat.");
    }

    /**
     * Unggah dan simpan dokumen baru untuk sebuah ormawa.
     */
    public function simpanDokumen(Request $request, Ormawa $ormawa): RedirectResponse
    {
        Gate::authorize('kelola-ormawa');

        $daftarJenisDok = array_keys(OrmawaDokumen::daftarJenisDokumen());

        $validated = $request->validate([
            'berkas' => ['required', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
            'jenis_dokumen' => ['required', Rule::in($daftarJenisDok)],
            'nama_dokumen' => ['required', 'string', 'max:200'],
            'periode_kepengurusan' => ['nullable', 'string', 'max:50'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'berkas.required' => 'Berkas dokumen wajib diunggah.',
            'berkas.mimes' => 'Format dokumen harus PDF, DOC, DOCX, JPG, atau PNG.',
            'berkas.max' => 'Ukuran dokumen maksimal 10 MB.',
            'jenis_dokumen.required' => 'Jenis dokumen wajib dipilih.',
            'nama_dokumen.required' => 'Nama dokumen wajib diisi.',
        ]);

        $dokumen = $this->ormawaService->tambahDokumen(
            ormawa: $ormawa,
            file: $request->file('berkas'),
            meta: $validated,
            pelaku: $request->user()
        );

        return back()->with('status', "Dokumen '{$dokumen->nama_dokumen}' berhasil diarsipkan untuk {$ormawa->nama}.");
    }

    /**
     * Hapus dokumen dari arsip ormawa dan catat di riwayat perubahan.
     */
    public function hapusDokumen(Request $request, Ormawa $ormawa, OrmawaDokumen $dokumen): RedirectResponse
    {
        Gate::authorize('kelola-ormawa');

        if ((int) $dokumen->ormawa_id !== (int) $ormawa->id) {
            abort(404);
        }

        $validated = $request->validate([
            'alasan' => ['nullable', 'string', 'max:500'],
        ]);

        $namaDokumen = $dokumen->nama_dokumen;
        $this->ormawaService->hapusDokumen(
            ormawa: $ormawa,
            dokumen: $dokumen,
            pelaku: $request->user(),
            alasan: $validated['alasan'] ?? null
        );

        return back()->with('status', "Dokumen '{$namaDokumen}' berhasil dihapus dari arsip {$ormawa->nama}.");
    }

    /**
     * Hapus data ormawa jika belum memiliki dokumen arsip maupun riwayat pengajuan terkait.
     */
    public function destroy(Request $request, Ormawa $ormawa): RedirectResponse
    {
        Gate::authorize('kelola-ormawa');

        $jumlahDokumen = $ormawa->dokumen()->count();

        if ($jumlahDokumen > 0 || $ormawa->pengajuan_terakhir_id !== null) {
            return back()->withErrors([
                'ormawa' => "Data Ormawa {$ormawa->nama} tidak dapat dihapus karena masih memiliki {$jumlahDokumen} dokumen arsip atau riwayat pengajuan SK terkait.",
            ]);
        }

        $nama = $ormawa->nama;
        $id = $ormawa->id;
        $ormawa->delete();

        AuditLog::catat(
            aksi: 'hapus_ormawa',
            objekTipe: 'Ormawa',
            objekId: (string) $id,
            data: ['nama' => $nama],
            pelaku: $request->user()
        );

        return redirect()
            ->route('dasbor.super-admin.master-data.ormawa')
            ->with('status', "Data Ormawa {$nama} berhasil dihapus.");
    }
}
