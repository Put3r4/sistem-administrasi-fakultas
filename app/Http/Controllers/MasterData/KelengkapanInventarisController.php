<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Inventaris;
use App\Models\KelengkapanInventaris;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class KelengkapanInventarisController extends Controller
{
    /**
     * Tambah kelengkapan yang melekat pada satu barang inventaris.
     */
    public function store(Request $request, Inventaris $inventaris): RedirectResponse
    {
        $validated = $this->validasi($request);

        $urutan = (int) $inventaris->kelengkapan()->max('urutan') + 1;
        $nama = trim($validated['nama']);

        $kelengkapan = $inventaris->kelengkapan()->create([
            'nama' => $nama,
            'kode' => $this->buatKodeKelengkapan($inventaris, $nama),
            'jumlah' => (int) $validated['jumlah'],
            'urutan' => $urutan,
        ]);

        AuditLog::catat(
            aksi: 'tambah_kelengkapan_inventaris',
            objekTipe: 'Inventaris',
            objekId: (string) $inventaris->id,
            data: [
                'inventaris' => $inventaris->kode,
                'kelengkapan' => $kelengkapan->nama,
                'kode_kelengkapan' => $kelengkapan->kode,
                'jumlah' => $kelengkapan->jumlah,
            ],
            pelaku: $request->user()
        );

        return $this->kembali($inventaris, "Kelengkapan '{$kelengkapan->nama}' ({$kelengkapan->kode}) ditambahkan pada {$inventaris->nama}.");
    }

    /**
     * Ubah satu baris kelengkapan.
     */
    public function update(Request $request, Inventaris $inventaris, KelengkapanInventaris $kelengkapan): RedirectResponse
    {
        abort_unless($kelengkapan->inventaris_id === $inventaris->id, 404);

        $validated = $this->validasi($request);

        $kelengkapan->update([
            'nama' => trim($validated['nama']),
            'kode' => $kelengkapan->kode ?: $this->buatKodeKelengkapan($inventaris, trim($validated['nama'])),
            'jumlah' => (int) $validated['jumlah'],
        ]);

        AuditLog::catat(
            aksi: 'ubah_kelengkapan_inventaris',
            objekTipe: 'Inventaris',
            objekId: (string) $inventaris->id,
            data: [
                'inventaris' => $inventaris->kode,
                'kelengkapan' => $kelengkapan->nama,
                'kode_kelengkapan' => $kelengkapan->kode,
                'jumlah' => $kelengkapan->jumlah,
            ],
            pelaku: $request->user()
        );

        return $this->kembali($inventaris, "Kelengkapan '{$kelengkapan->nama}' diperbarui.");
    }

    /**
     * Hapus satu baris kelengkapan dari master (snapshot peminjaman yang sudah ada tidak berubah).
     */
    public function destroy(Request $request, Inventaris $inventaris, KelengkapanInventaris $kelengkapan): RedirectResponse
    {
        abort_unless($kelengkapan->inventaris_id === $inventaris->id, 404);

        $nama = $kelengkapan->nama;
        $kelengkapan->delete();

        AuditLog::catat(
            aksi: 'hapus_kelengkapan_inventaris',
            objekTipe: 'Inventaris',
            objekId: (string) $inventaris->id,
            data: [
                'inventaris' => $inventaris->kode,
                'kelengkapan' => $nama,
            ],
            pelaku: $request->user()
        );

        return $this->kembali($inventaris, "Kelengkapan '{$nama}' dihapus dari {$inventaris->nama}.");
    }

    /**
     * @return array<string, mixed>
     */
    protected function validasi(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:999'],
        ], [
            'nama.required' => 'Nama kelengkapan wajib diisi.',
            'jumlah.required' => 'Jumlah kelengkapan wajib diisi.',
            'jumlah.min' => 'Jumlah kelengkapan minimal 1.',
        ]);
    }

    /**
     * Kode kelengkapan selalu dibuat sistem agar unik per barang induk.
     */
    protected function buatKodeKelengkapan(Inventaris $inventaris, string $nama): string
    {
        $awalan = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $nama) ?: 'ITM', 0, 3));

        do {
            $kode = 'KLK-'.$awalan.'-'.strtoupper(Str::random(4));
        } while (
            KelengkapanInventaris::query()
                ->where('inventaris_id', $inventaris->id)
                ->where('kode', $kode)
                ->exists()
        );

        return $kode;
    }

    protected function kembali(Inventaris $inventaris, string $pesan): RedirectResponse
    {
        return back()
            ->with('status', $pesan)
            ->with('buka_kelengkapan', $inventaris->id);
    }
}
