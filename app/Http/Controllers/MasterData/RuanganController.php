<?php

namespace App\Http\Controllers\MasterData;

use App\Enums\JenisRuangan;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\FasilitasRuangan;
use App\Models\Ruangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\View\View;

class RuanganController extends Controller
{
    /**
     * Tampilkan daftar master data ruangan & laboratorium (dikelompokkan per gedung).
     */
    public function index(Request $request): View
    {
        $ruanganList = Ruangan::with([
            'fasilitas' => fn ($q) => $q->orderBy('nama'),
            'induk',
            'anak' => fn ($q) => $q->withCount(['inventaris', 'fasilitas', 'anak'])->with(['fasilitas' => fn ($f) => $f->orderBy('nama')]),
        ])
            ->withCount(['inventaris', 'fasilitas', 'anak'])
            ->orderBy('nama')
            ->get();

        $gedungList = $ruanganList->where('jenis', JenisRuangan::Gedung)->values();
        $standalone = $ruanganList->filter(fn (Ruangan $r) => $r->jenis !== JenisRuangan::Gedung && $r->parent_id === null)->values();

        return view('dasbor.master-data.ruangan.index', [
            'ruanganList' => $ruanganList,
            'gedungList' => $gedungList,
            'standaloneList' => $standalone,
            'daftarGedung' => Ruangan::query()->where('jenis', JenisRuangan::Gedung)->orderBy('nama')->get(['id', 'nama']),
            'jenisRuanganEnum' => JenisRuangan::cases(),
        ]);
    }

    /**
     * Tambah ruangan / gedung baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150', 'unique:ruangan,nama'],
            'jenis' => ['required', new Enum(JenisRuangan::class)],
            'parent_id' => ['nullable', 'integer', 'exists:ruangan,id'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'aktif' => ['boolean'],
            'fasilitas' => ['nullable', 'array'],
            'fasilitas.*.nama' => ['required_with:fasilitas', 'string', 'max:150'],
            'fasilitas.*.jumlah' => ['required_with:fasilitas', 'integer', 'min:0', 'max:9999'],
            'fasilitas.*.kondisi' => ['nullable', 'string', 'max:50'],
            'fasilitas.*.keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'nama.required' => 'Nama ruangan wajib diisi.',
            'nama.unique' => 'Nama ruangan sudah terdaftar pada sistem.',
            'jenis.required' => 'Jenis ruangan wajib dipilih.',
            'fasilitas.*.nama.required_with' => 'Nama barang inventaris ruangan wajib diisi.',
            'fasilitas.*.jumlah.required_with' => 'Jumlah barang inventaris ruangan wajib diisi.',
            'fasilitas.*.jumlah.min' => 'Jumlah barang ruangan tidak boleh kurang dari 0.',
        ]);

        $jenis = JenisRuangan::from($validated['jenis']);
        $parentId = $validated['parent_id'] ?? null;

        if ($jenis === JenisRuangan::Gedung) {
            $parentId = null;
        } elseif ($parentId) {
            $induk = Ruangan::findOrFail($parentId);
            if ($induk->jenis !== JenisRuangan::Gedung) {
                return back()->withInput()->withErrors([
                    'parent_id' => 'Induk harus berupa gedung / lingkup.',
                ]);
            }
        }

        $ruangan = DB::transaction(function () use ($request, $validated, $jenis, $parentId) {
            $ruangan = Ruangan::create([
                'nama' => $validated['nama'],
                'jenis' => $jenis,
                'parent_id' => $parentId,
                'keterangan' => $validated['keterangan'] ?? null,
                'aktif' => $request->boolean('aktif', true),
            ]);

            if ($jenis !== JenisRuangan::Gedung) {
                foreach ($validated['fasilitas'] ?? [] as $item) {
                    $namaItem = trim((string) ($item['nama'] ?? ''));
                    if ($namaItem === '') {
                        continue;
                    }

                    FasilitasRuangan::create([
                        'ruangan_id' => $ruangan->id,
                        'nama' => $namaItem,
                        'jumlah' => max(0, (int) ($item['jumlah'] ?? 0)),
                        'kondisi' => trim((string) ($item['kondisi'] ?? 'Baik')) ?: 'Baik',
                        'keterangan' => filled($item['keterangan'] ?? null) ? trim((string) $item['keterangan']) : null,
                    ]);
                }
            }

            AuditLog::catat(
                aksi: 'tambah_ruangan',
                objekTipe: 'Ruangan',
                objekId: (string) $ruangan->id,
                data: [
                    'nama' => $ruangan->nama,
                    'jenis' => $ruangan->jenis->value,
                    'parent_id' => $ruangan->parent_id,
                    'aktif' => $ruangan->aktif,
                    'jumlah_fasilitas_ruangan' => $ruangan->fasilitas()->count(),
                ],
                pelaku: $request->user()
            );

            return $ruangan;
        });

        $pesan = $ruangan->parent_id
            ? "Sub-ruangan {$ruangan->nama} berhasil ditambahkan."
            : "Ruangan {$ruangan->nama} berhasil ditambahkan.";

        return back()->with('status', $pesan);
    }

    /**
     * Perbarui data ruangan beserta daftar fasilitas tetap di dalam ruangan tersebut.
     */
    public function update(Request $request, Ruangan $ruangan): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150', Rule::unique('ruangan', 'nama')->ignore($ruangan->id)],
            'jenis' => ['required', new Enum(JenisRuangan::class)],
            'parent_id' => ['nullable', 'integer', 'exists:ruangan,id'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'aktif' => ['boolean'],
            'fasilitas' => ['nullable', 'array'],
            'fasilitas.*.nama' => ['required_with:fasilitas', 'string', 'max:150'],
            'fasilitas.*.jumlah' => ['required_with:fasilitas', 'integer', 'min:0', 'max:9999'],
            'fasilitas.*.kondisi' => ['nullable', 'string', 'max:50'],
            'fasilitas.*.keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'nama.required' => 'Nama ruangan wajib diisi.',
            'nama.unique' => 'Nama ruangan sudah terdaftar pada sistem.',
            'jenis.required' => 'Jenis ruangan wajib dipilih.',
            'fasilitas.*.nama.required_with' => 'Nama barang inventaris ruangan wajib diisi.',
            'fasilitas.*.jumlah.required_with' => 'Jumlah barang inventaris ruangan wajib diisi.',
            'fasilitas.*.jumlah.min' => 'Jumlah barang ruangan tidak boleh kurang dari 0.',
        ]);

        $jenis = JenisRuangan::from($validated['jenis']);
        $parentId = $validated['parent_id'] ?? null;

        if ($jenis === JenisRuangan::Gedung) {
            $parentId = null;
        } elseif ($parentId) {
            if ((int) $parentId === (int) $ruangan->id) {
                return back()->withInput()->withErrors(['parent_id' => 'Ruangan tidak boleh menjadi induk dirinya sendiri.']);
            }
            $induk = Ruangan::findOrFail($parentId);
            if ($induk->jenis !== JenisRuangan::Gedung) {
                return back()->withInput()->withErrors(['parent_id' => 'Induk harus berupa gedung / lingkup.']);
            }
        }

        DB::transaction(function () use ($request, $ruangan, $validated, $jenis, $parentId) {
            $ruangan->update([
                'nama' => $validated['nama'],
                'jenis' => $jenis,
                'parent_id' => $parentId,
                'keterangan' => $validated['keterangan'] ?? null,
                'aktif' => $request->boolean('aktif', true),
            ]);

            if ($request->has('kelola_fasilitas')) {
                $ruangan->fasilitas()->delete();

                foreach ($validated['fasilitas'] ?? [] as $item) {
                    $namaItem = trim((string) ($item['nama'] ?? ''));
                    if ($namaItem === '') {
                        continue;
                    }

                    FasilitasRuangan::create([
                        'ruangan_id' => $ruangan->id,
                        'nama' => $namaItem,
                        'jumlah' => max(0, (int) ($item['jumlah'] ?? 0)),
                        'kondisi' => trim((string) ($item['kondisi'] ?? 'Baik')) ?: 'Baik',
                        'keterangan' => filled($item['keterangan'] ?? null) ? trim((string) $item['keterangan']) : null,
                    ]);
                }
            }

            AuditLog::catat(
                aksi: 'ubah_ruangan',
                objekTipe: 'Ruangan',
                objekId: (string) $ruangan->id,
                data: [
                    'nama' => $ruangan->nama,
                    'jenis' => $ruangan->jenis->value,
                    'parent_id' => $ruangan->parent_id,
                    'aktif' => $ruangan->aktif,
                    'jumlah_fasilitas_ruangan' => $ruangan->fasilitas()->count(),
                ],
                pelaku: $request->user()
            );
        });

        return back()->with('status', "Data ruangan {$ruangan->nama} beserta inventaris ruangannya berhasil diperbarui.");
    }

    /**
     * Hapus ruangan (diblokir bila berisi inventaris lepas atau masih punya ruang anak).
     */
    public function destroy(Request $request, Ruangan $ruangan): RedirectResponse
    {
        $jumlahAnak = $ruangan->anak()->count();
        if ($jumlahAnak > 0) {
            return back()->withErrors([
                'ruangan' => "Gedung {$ruangan->nama} tidak dapat dihapus karena masih memiliki {$jumlahAnak} ruang di dalamnya. Hapus atau pindahkan ruang anak terlebih dahulu.",
            ]);
        }

        $jumlahInventaris = $ruangan->inventaris()->count();

        if ($jumlahInventaris > 0) {
            return back()->withErrors([
                'ruangan' => "Ruangan {$ruangan->nama} tidak dapat dihapus karena masih menampung {$jumlahInventaris} barang inventaris. Silakan pindahkan barang inventaris terlebih dahulu ke ruangan lain atau nonaktifkan ruangan ini.",
            ]);
        }

        $nama = $ruangan->nama;
        $id = $ruangan->id;
        $ruangan->delete();

        AuditLog::catat(
            aksi: 'hapus_ruangan',
            objekTipe: 'Ruangan',
            objekId: (string) $id,
            data: ['nama' => $nama],
            pelaku: $request->user()
        );

        return back()->with('status', "Ruangan {$nama} berhasil dihapus dari master data.");
    }
}
