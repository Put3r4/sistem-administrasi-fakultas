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
     * Tampilkan daftar master data ruangan & laboratorium.
     */
    public function index(Request $request): View
    {
        $ruanganList = Ruangan::with(['fasilitas' => fn ($q) => $q->orderBy('nama')])
            ->withCount(['inventaris', 'fasilitas'])
            ->orderBy('nama')
            ->get();

        return view('dasbor.master-data.ruangan.index', [
            'ruanganList' => $ruanganList,
            'jenisRuanganEnum' => JenisRuangan::cases(),
        ]);
    }

    /**
     * Tambah ruangan baru (khusus Super Admin).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150', 'unique:ruangan,nama'],
            'jenis' => ['required', new Enum(JenisRuangan::class)],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'aktif' => ['boolean'],
        ], [
            'nama.required' => 'Nama ruangan wajib diisi.',
            'nama.unique' => 'Nama ruangan sudah terdaftar pada sistem.',
            'jenis.required' => 'Jenis ruangan wajib dipilih.',
        ]);

        $ruangan = Ruangan::create([
            'nama' => $validated['nama'],
            'jenis' => $validated['jenis'],
            'keterangan' => $validated['keterangan'] ?? null,
            'aktif' => $request->boolean('aktif', true),
        ]);

        AuditLog::catat(
            aksi: 'tambah_ruangan',
            objekTipe: 'Ruangan',
            objekId: (string) $ruangan->id,
            data: [
                'nama' => $ruangan->nama,
                'jenis' => $ruangan->jenis->value,
                'aktif' => $ruangan->aktif,
            ],
            pelaku: $request->user()
        );

        return back()->with('status', "Ruangan {$ruangan->nama} berhasil ditambahkan.");
    }

    /**
     * Perbarui data ruangan beserta daftar inventaris/fasilitas tetap di dalam ruangan tersebut.
     */
    public function update(Request $request, Ruangan $ruangan): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150', Rule::unique('ruangan', 'nama')->ignore($ruangan->id)],
            'jenis' => ['required', new Enum(JenisRuangan::class)],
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

        DB::transaction(function () use ($request, $ruangan, $validated) {
            $ruangan->update([
                'nama' => $validated['nama'],
                'jenis' => $validated['jenis'],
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
                    'aktif' => $ruangan->aktif,
                    'jumlah_fasilitas_ruangan' => $ruangan->fasilitas()->count(),
                ],
                pelaku: $request->user()
            );
        });

        return back()->with('status', "Data ruangan {$ruangan->nama} beserta inventaris ruangannya berhasil diperbarui.");
    }

    /**
     * Hapus ruangan (khusus Super Admin, diblokir bila berisi inventaris).
     */
    public function destroy(Request $request, Ruangan $ruangan): RedirectResponse
    {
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
