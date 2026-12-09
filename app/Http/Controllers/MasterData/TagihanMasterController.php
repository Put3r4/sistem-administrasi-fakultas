<?php

namespace App\Http\Controllers\MasterData;

use App\Enums\KategoriTagihan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tagihan\SimpanMasterItemTagihanRequest;
use App\Http\Requests\Tagihan\SimpanRekeningProdiRequest;
use App\Models\AuditLog;
use App\Models\MasterItemTagihan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\RekeningTagihanProdi;
use App\Services\PengaturanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TagihanMasterController extends Controller
{
    /**
     * Tampilkan halaman Master Data Tagihan (Rekening Default Fakultas, Rekening Prodi, Katalog Item & Panel Ekspor).
     */
    public function index(PengaturanService $pengaturanService): View
    {
        Gate::authorize('lihat-master-data');

        $daftarProdi = Prodi::query()
            ->with([
                'rekeningTagihan',
                'masterItemTagihan' => fn ($q) => $q->orderBy('kategori')->orderBy('urutan')->orderBy('nama_item'),
            ])
            ->orderBy('nama')
            ->get();

        $daftarItem = MasterItemTagihan::query()
            ->with('prodi')
            ->orderBy('prodi_id')
            ->orderBy('kategori')
            ->orderBy('urutan')
            ->orderBy('nama_item')
            ->get();

        $daftarPeriode = PeriodeAkademik::query()
            ->orderByDesc('tahun_mulai')
            ->orderByDesc('id')
            ->get();

        $daftarAngkatan = ProfilMahasiswa::query()
            ->select('angkatan')
            ->distinct()
            ->orderByDesc('angkatan')
            ->pluck('angkatan');

        $rekeningFakultas = $pengaturanService->rekeningFakultas();

        return view('dasbor.master-data.tagihan.index', [
            'daftarProdi' => $daftarProdi,
            'daftarItem' => $daftarItem,
            'daftarPeriode' => $daftarPeriode,
            'daftarAngkatan' => $daftarAngkatan,
            'rekeningFakultas' => $rekeningFakultas,
            'bisaKelola' => Gate::allows('kelola-master-tagihan'),
            'bisaUbahRekeningFakultas' => Gate::allows('akses-super-admin'),
            'daftarKategori' => KategoriTagihan::cases(),
        ]);
    }

    /**
     * Simpan pembaruan rekening default Fakultas (khusus tagihan Skripsi) oleh Super Admin.
     */
    public function updateRekeningFakultas(Request $request, PengaturanService $pengaturanService): RedirectResponse
    {
        Gate::authorize('akses-super-admin');

        $validated = $request->validate([
            'rekening_fakultas_bank' => ['required', 'string', 'max:80'],
            'rekening_fakultas_nomor' => ['required', 'string', 'max:50'],
            'rekening_fakultas_atas_nama' => ['required', 'string', 'max:150'],
        ], [
            'rekening_fakultas_bank.required' => 'Nama bank fakultas wajib diisi.',
            'rekening_fakultas_nomor.required' => 'Nomor rekening fakultas wajib diisi.',
            'rekening_fakultas_atas_nama.required' => 'Atas nama rekening fakultas wajib diisi.',
        ]);

        $lama = $pengaturanService->rekeningFakultas();

        $pengaturanService->set('rekening_fakultas_bank', trim($validated['rekening_fakultas_bank']), auth()->id());
        $pengaturanService->set('rekening_fakultas_nomor', trim($validated['rekening_fakultas_nomor']), auth()->id());
        $pengaturanService->set('rekening_fakultas_atas_nama', trim($validated['rekening_fakultas_atas_nama']), auth()->id());

        AuditLog::catat(
            aksi: 'ubah_rekening_fakultas_tagihan',
            objekTipe: 'pengaturan_sistem',
            objekId: 'rekening_fakultas',
            data: ['lama' => $lama, 'baru' => $validated],
        );

        return back()->with('status', 'Rekening default Fakultas (Skripsi) berhasil diperbarui.');
    }

    /**
     * Simpan atau perbarui rekening penerimaan Praktikum untuk satu program studi.
     */
    public function storeRekeningProdi(SimpanRekeningProdiRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $rekening = RekeningTagihanProdi::query()->updateOrCreate(
            ['prodi_id' => (int) $validated['prodi_id']],
            [
                'nama_bank' => trim($validated['nama_bank']),
                'nomor_rekening' => trim($validated['nomor_rekening']),
                'atas_nama_rekening' => trim($validated['atas_nama_rekening']),
                'catatan_pembayaran' => filled($validated['catatan_pembayaran'] ?? null)
                    ? trim((string) $validated['catatan_pembayaran'])
                    : null,
                'aktif' => $request->boolean('aktif', true),
            ]
        );

        AuditLog::catat(
            aksi: 'simpan_rekening_tagihan_prodi',
            objekTipe: 'rekening_tagihan_prodi',
            objekId: (string) $rekening->id,
            data: [
                'prodi_id' => $rekening->prodi_id,
                'nama_bank' => $rekening->nama_bank,
                'nomor_rekening' => $rekening->nomor_rekening,
            ],
        );

        return back()->with('status', 'Rekening program studi berhasil disimpan.');
    }

    /**
     * Hapus master rekening program studi.
     */
    public function destroyRekeningProdi(RekeningTagihanProdi $rekening): RedirectResponse
    {
        Gate::authorize('kelola-master-tagihan');

        $dataAudit = [
            'prodi_id' => $rekening->prodi_id,
            'nama_bank' => $rekening->nama_bank,
            'nomor_rekening' => $rekening->nomor_rekening,
        ];
        $id = $rekening->id;
        $rekening->delete();

        AuditLog::catat(
            aksi: 'hapus_rekening_tagihan_prodi',
            objekTipe: 'rekening_tagihan_prodi',
            objekId: (string) $id,
            data: $dataAudit,
        );

        return back()->with('status', 'Master rekening program studi berhasil dihapus.');
    }

    /**
     * Tambah master item / tarif tagihan baru.
     */
    public function storeItem(SimpanMasterItemTagihanRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $item = MasterItemTagihan::create([
            'prodi_id' => (int) $validated['prodi_id'],
            'kategori' => $validated['kategori'],
            'nama_item' => trim($validated['nama_item']),
            'nominal_default' => (int) $validated['nominal_default'],
            'urutan' => (int) ($validated['urutan'] ?? 1),
            'aktif' => $request->boolean('aktif', true),
        ]);

        AuditLog::catat(
            aksi: 'tambah_master_item_tagihan',
            objekTipe: 'master_item_tagihan',
            objekId: (string) $item->id,
            data: [
                'prodi_id' => $item->prodi_id,
                'kategori' => $item->kategori?->value,
                'nama_item' => $item->nama_item,
                'nominal_default' => $item->nominal_default,
            ],
        );

        return back()->with('status', 'Master item tarif tagihan berhasil ditambahkan.');
    }

    /**
     * Perbarui master item / tarif tagihan.
     */
    public function updateItem(SimpanMasterItemTagihanRequest $request, MasterItemTagihan $item): RedirectResponse
    {
        $validated = $request->validated();

        $item->update([
            'prodi_id' => (int) $validated['prodi_id'],
            'kategori' => $validated['kategori'],
            'nama_item' => trim($validated['nama_item']),
            'nominal_default' => (int) $validated['nominal_default'],
            'urutan' => (int) ($validated['urutan'] ?? $item->urutan),
            'aktif' => $request->boolean('aktif', true),
        ]);

        AuditLog::catat(
            aksi: 'ubah_master_item_tagihan',
            objekTipe: 'master_item_tagihan',
            objekId: (string) $item->id,
            data: [
                'nama_item' => $item->nama_item,
                'nominal_default' => $item->nominal_default,
                'aktif' => $item->aktif,
            ],
        );

        return back()->with('status', 'Master item tarif tagihan berhasil diperbarui.');
    }

    /**
     * Hapus master item / tarif tagihan.
     */
    public function destroyItem(MasterItemTagihan $item): RedirectResponse
    {
        Gate::authorize('kelola-master-tagihan');

        $dataAudit = [
            'prodi_id' => $item->prodi_id,
            'nama_item' => $item->nama_item,
            'nominal_default' => $item->nominal_default,
        ];
        $id = $item->id;
        $item->delete();

        AuditLog::catat(
            aksi: 'hapus_master_item_tagihan',
            objekTipe: 'master_item_tagihan',
            objekId: (string) $id,
            data: $dataAudit,
        );

        return back()->with('status', 'Master item tarif tagihan berhasil dihapus.');
    }
}
