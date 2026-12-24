<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\FiturProdi;
use App\Models\Prodi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProdiController extends Controller
{
    /**
     * Tampilkan daftar master data program studi beserta konfigurasi fitur opsionalnya.
     */
    public function index(Request $request): View
    {
        $prodiList = Prodi::query()
            ->with('fiturProdi')
            ->withCount([
                'mahasiswa',
                'dosen',
                'jabatanDosen',
                'ruangans',
                'rekeningTagihan',
                'masterItemTagihan',
                'tagihanProdi',
            ])
            ->orderBy('id')
            ->get();

        return view('dasbor.master-data.prodi.index', [
            'prodiList' => $prodiList,
            'katalogFitur' => FiturProdi::daftarKatalog(),
        ]);
    }

    /**
     * Tambah program studi baru (Super Admin & Dekan).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:prodi,kode'],
            'nama' => ['required', 'string', 'max:100', 'unique:prodi,nama'],
        ], [
            'kode.required' => 'Kode program studi wajib diisi.',
            'kode.max' => 'Kode program studi maksimal 20 karakter.',
            'kode.unique' => 'Kode program studi sudah terdaftar.',
            'nama.required' => 'Nama program studi wajib diisi.',
            'nama.max' => 'Nama program studi maksimal 100 karakter.',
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
     * Perbarui data program studi (Super Admin & Dekan).
     */
    public function update(Request $request, Prodi $prodi): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('prodi', 'kode')->ignore($prodi->id)],
            'nama' => ['required', 'string', 'max:100', Rule::unique('prodi', 'nama')->ignore($prodi->id)],
        ], [
            'kode.required' => 'Kode program studi wajib diisi.',
            'kode.max' => 'Kode program studi maksimal 20 karakter.',
            'kode.unique' => 'Kode program studi sudah terdaftar.',
            'nama.required' => 'Nama program studi wajib diisi.',
            'nama.max' => 'Nama program studi maksimal 100 karakter.',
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
     * Simpan konfigurasi fitur opsional untuk program studi (mis. Magang/Seminar Magang & Pembayaran Praktikum).
     */
    public function simpanFitur(Request $request, Prodi $prodi): RedirectResponse
    {
        $katalog = FiturProdi::daftarKatalog();
        $fiturAktif = (array) $request->input('fitur', []);
        $ringkasan = [];

        foreach (array_keys($katalog) as $kodeFitur) {
            $aktif = ! empty($fiturAktif[$kodeFitur]);
            FiturProdi::updateOrCreate(
                [
                    'prodi_id' => $prodi->id,
                    'kode_fitur' => $kodeFitur,
                ],
                [
                    'aktif' => $aktif,
                ]
            );
            $ringkasan[$kodeFitur] = $aktif;
        }

        AuditLog::catat(
            aksi: 'ubah_fitur_prodi',
            objekTipe: 'Prodi',
            objekId: (string) $prodi->id,
            data: [
                'kode' => $prodi->kode,
                'nama' => $prodi->nama,
                'fitur' => $ringkasan,
            ],
            pelaku: $request->user()
        );

        return back()->with('status', "Konfigurasi fitur Program Studi {$prodi->nama} berhasil disimpan.");
    }

    /**
     * Hapus program studi (Super Admin & Dekan, diblokir bila masih dipakai relasi manapun).
     */
    public function destroy(Request $request, Prodi $prodi): RedirectResponse
    {
        $jumlahMahasiswa = $prodi->mahasiswa()->count();
        $jumlahDosen = $prodi->dosen()->count();
        $jumlahJabatan = $prodi->jabatanDosen()->count();
        $jumlahRuangan = $prodi->ruangans()->count();
        $jumlahRekening = $prodi->rekeningTagihan()->count();
        $jumlahMasterItem = $prodi->masterItemTagihan()->count();
        $jumlahTagihanProdi = $prodi->tagihanProdi()->count();

        $totalTerikat = $jumlahMahasiswa
            + $jumlahDosen
            + $jumlahJabatan
            + $jumlahRuangan
            + $jumlahRekening
            + $jumlahMasterItem
            + $jumlahTagihanProdi;

        if ($totalTerikat > 0) {
            $rincian = array_filter([
                $jumlahMahasiswa > 0 ? "{$jumlahMahasiswa} mahasiswa" : null,
                $jumlahDosen > 0 ? "{$jumlahDosen} dosen" : null,
                $jumlahJabatan > 0 ? "{$jumlahJabatan} riwayat jabatan" : null,
                $jumlahRuangan > 0 ? "{$jumlahRuangan} ruangan lab" : null,
                $jumlahRekening > 0 ? "{$jumlahRekening} rekening tagihan" : null,
                $jumlahMasterItem > 0 ? "{$jumlahMasterItem} tarif tagihan" : null,
                $jumlahTagihanProdi > 0 ? "{$jumlahTagihanProdi} tagihan prodi" : null,
            ]);

            return back()->withErrors([
                'prodi' => "Program studi {$prodi->nama} tidak dapat dihapus karena masih terhubung dengan data aktif: ".implode(', ', $rincian).'.',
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
