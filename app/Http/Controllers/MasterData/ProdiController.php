<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Prodi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProdiController extends Controller
{
    /**
     * Tampilkan daftar master data 4 program studi FRS UTS.
     */
    public function index(Request $request): View
    {
        $prodiList = Prodi::withCount(['mahasiswa', 'dosen', 'jabatanDosen'])
            ->orderBy('id')
            ->get();

        return view('dasbor.master-data.prodi.index', [
            'prodiList' => $prodiList,
        ]);
    }

    /**
     * Tambah program studi baru (khusus Super Admin).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:prodi,kode'],
            'nama' => ['required', 'string', 'max:150', 'unique:prodi,nama'],
        ], [
            'kode.required' => 'Kode program studi wajib diisi.',
            'kode.unique' => 'Kode program studi sudah terdaftar.',
            'nama.required' => 'Nama program studi wajib diisi.',
            'nama.unique' => 'Nama program studi sudah terdaftar.',
        ]);

        $prodi = Prodi::create([
            'kode' => strtoupper(trim($validated['kode'])),
            'nama' => trim($validated['nama']),
        ]);

        AuditLog::catat(
            aksi: 'tambah_prodi',
            objekTipe: 'Prodi',
            objekId: (string) $prodi->id,
            data: [
                'kode' => $prodi->kode,
                'nama' => $prodi->nama,
            ],
            pelaku: $request->user()
        );

        return back()->with('status', "Program Studi {$prodi->nama} berhasil ditambahkan.");
    }

    /**
     * Perbarui data program studi (khusus Super Admin).
     */
    public function update(Request $request, Prodi $prodi): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('prodi', 'kode')->ignore($prodi->id)],
            'nama' => ['required', 'string', 'max:150', Rule::unique('prodi', 'nama')->ignore($prodi->id)],
        ], [
            'kode.required' => 'Kode program studi wajib diisi.',
            'kode.unique' => 'Kode program studi sudah terdaftar.',
            'nama.required' => 'Nama program studi wajib diisi.',
            'nama.unique' => 'Nama program studi sudah terdaftar.',
        ]);

        $prodi->update([
            'kode' => strtoupper(trim($validated['kode'])),
            'nama' => trim($validated['nama']),
        ]);

        AuditLog::catat(
            aksi: 'ubah_prodi',
            objekTipe: 'Prodi',
            objekId: (string) $prodi->id,
            data: [
                'kode' => $prodi->kode,
                'nama' => $prodi->nama,
            ],
            pelaku: $request->user()
        );

        return back()->with('status', "Data Program Studi {$prodi->nama} berhasil diperbarui.");
    }

    /**
     * Hapus program studi (khusus Super Admin, diblokir bila dipakai profil atau jabatan).
     */
    public function destroy(Request $request, Prodi $prodi): RedirectResponse
    {
        $jumlahMahasiswa = $prodi->mahasiswa()->count();
        $jumlahDosen = $prodi->dosen()->count();
        $jumlahJabatan = $prodi->jabatanDosen()->count();

        if ($jumlahMahasiswa > 0 || $jumlahDosen > 0 || $jumlahJabatan > 0) {
            return back()->withErrors([
                'prodi' => "Program studi {$prodi->nama} tidak dapat dihapus karena masih terhubung dengan data aktif: {$jumlahMahasiswa} mahasiswa, {$jumlahDosen} dosen, dan {$jumlahJabatan} riwayat jabatan.",
            ]);
        }

        $nama = $prodi->nama;
        $id = $prodi->id;
        $prodi->delete();

        AuditLog::catat(
            aksi: 'hapus_prodi',
            objekTipe: 'Prodi',
            objekId: (string) $id,
            data: ['nama' => $nama],
            pelaku: $request->user()
        );

        return back()->with('status', "Program Studi {$nama} berhasil dihapus.");
    }
}
