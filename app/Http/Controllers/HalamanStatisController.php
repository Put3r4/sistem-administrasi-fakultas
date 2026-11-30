<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\HalamanStatis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HalamanStatisController extends Controller
{
    /**
     * Memastikan hanya staf berwenang (Super Admin & Admin Fakultas) yang dapat mengakses.
     */
    protected function otorisasiStaf(): void
    {
        $user = auth()->user();
        if (! $user || (! $user->memilikiPeran('super-admin') && ! $user->memilikiPeran('admin-fakultas'))) {
            abort(403, 'Akses khusus staf pengelola konten.');
        }
    }

    /**
     * Menentukan prefix rute berdasarkan peran aktif pengguna.
     */
    protected function getRoutePrefix(): string
    {
        $user = auth()->user();
        if ($user && $user->memilikiPeran('super-admin')) {
            return 'dasbor.super-admin.halaman-statis';
        }

        return 'dasbor.admin-fakultas.halaman-statis';
    }

    /**
     * Tampilkan daftar halaman statis.
     */
    public function index(): View
    {
        $this->otorisasiStaf();

        $daftarHalaman = HalamanStatis::with('editor')->get();
        $routePrefix = $this->getRoutePrefix();

        return view('dasbor.halaman-statis.index', compact('daftarHalaman', 'routePrefix'));
    }

    /**
     * Formulir penyuntingan halaman statis.
     */
    public function edit(HalamanStatis $halaman): View
    {
        $this->otorisasiStaf();
        $routePrefix = $this->getRoutePrefix();

        return view('dasbor.halaman-statis.edit', compact('halaman', 'routePrefix'));
    }

    /**
     * Simpan pembaruan halaman statis.
     */
    public function update(Request $request, HalamanStatis $halaman): RedirectResponse
    {
        $this->otorisasiStaf();

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string'],
            'gambar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'judul.required' => 'Judul halaman wajib diisi.',
            'isi.required' => 'Isi Markdown halaman wajib diisi.',
            'gambar.image' => 'Berkas harus berupa gambar.',
            'gambar.mimes' => 'Format gambar yang didukung: JPG, PNG, atau WEBP.',
            'gambar.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        $gambarPath = $halaman->gambar;
        if ($request->hasFile('gambar')) {
            if ($halaman->gambar && Storage::disk('public')->exists($halaman->gambar)) {
                Storage::disk('public')->delete($halaman->gambar);
            }

            $file = $request->file('gambar');
            $filename = Str::uuid().'.'.$file->getClientOriginalExtension();
            $gambarPath = $file->storeAs('halaman-statis', $filename, 'public');
        } elseif ($request->boolean('hapus_gambar')) {
            if ($halaman->gambar && Storage::disk('public')->exists($halaman->gambar)) {
                Storage::disk('public')->delete($halaman->gambar);
            }
            $gambarPath = null;
        }

        $halaman->update([
            'judul' => $validated['judul'],
            'isi' => $validated['isi'],
            'gambar' => $gambarPath,
            'diperbarui_oleh' => auth()->id(),
        ]);

        AuditLog::catat(
            aksi: 'ubah_halaman_statis',
            objekTipe: 'halaman_statis',
            objekId: (string) $halaman->id,
            data: ['keterangan' => "Memperbarui konten halaman statis {$halaman->slug}: {$halaman->judul}"]
        );

        return redirect()->route($this->getRoutePrefix().'.index')
            ->with('sukses', "Halaman statis '{$halaman->judul}' berhasil diperbarui.");
    }
}
