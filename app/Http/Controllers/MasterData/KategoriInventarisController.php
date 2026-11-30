<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\KategoriInventaris;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KategoriInventarisController extends Controller
{
    /**
     * Tampilkan daftar master data kategori inventaris.
     */
    public function index(Request $request): View
    {
        $kategoriList = KategoriInventaris::withCount('inventaris')
            ->orderBy('nama')
            ->get();

        return view('dasbor.master-data.kategori.index', [
            'kategoriList' => $kategoriList,
        ]);
    }

    /**
     * Tambah kategori inventaris baru (khusus Super Admin).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100', 'unique:kategori_inventaris,nama'],
        ], [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.unique' => 'Nama kategori sudah terdaftar.',
        ]);

        $kategori = KategoriInventaris::create([
            'nama' => $validated['nama'],
        ]);

        AuditLog::catat(
            aksi: 'tambah_kategori_inventaris',
            objekTipe: 'KategoriInventaris',
            objekId: (string) $kategori->id,
            data: ['nama' => $kategori->nama],
            pelaku: $request->user()
        );

        return back()->with('status', "Kategori {$kategori->nama} berhasil ditambahkan.");
    }

    /**
     * Perbarui data kategori inventaris (khusus Super Admin).
     */
    public function update(Request $request, KategoriInventaris $kategori): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('kategori_inventaris', 'nama')->ignore($kategori->id)],
        ], [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.unique' => 'Nama kategori sudah terdaftar.',
        ]);

        $kategori->update([
            'nama' => $validated['nama'],
        ]);

        AuditLog::catat(
            aksi: 'ubah_kategori_inventaris',
            objekTipe: 'KategoriInventaris',
            objekId: (string) $kategori->id,
            data: ['nama' => $kategori->nama],
            pelaku: $request->user()
        );

        return back()->with('status', "Kategori {$kategori->nama} berhasil diperbarui.");
    }

    /**
     * Hapus kategori inventaris (diblokir bila dipakai barang inventaris).
     */
    public function destroy(Request $request, KategoriInventaris $kategori): RedirectResponse
    {
        $jumlahInventaris = $kategori->inventaris()->count();

        if ($jumlahInventaris > 0) {
            return back()->withErrors([
                'kategori' => "Kategori {$kategori->nama} tidak dapat dihapus karena masih digunakan oleh {$jumlahInventaris} barang inventaris.",
            ]);
        }

        $nama = $kategori->nama;
        $id = $kategori->id;
        $kategori->delete();

        AuditLog::catat(
            aksi: 'hapus_kategori_inventaris',
            objekTipe: 'KategoriInventaris',
            objekId: (string) $id,
            data: ['nama' => $nama],
            pelaku: $request->user()
        );

        return back()->with('status', "Kategori {$nama} berhasil dihapus.");
    }
}
