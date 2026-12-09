<?php

namespace App\Http\Controllers\MasterData;

use App\Enums\StatusOrmawa;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Ormawa;
use App\Models\OrmawaDokumen;
use App\Models\OrmawaRiwayat;
use App\Services\OrmawaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        return view('dasbor.master-data.ormawa.index', [
            'ormawaList' => $ormawaList,
            'riwayatList' => $riwayatList,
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
