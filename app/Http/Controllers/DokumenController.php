<?php

namespace App\Http\Controllers;

use App\Enums\PeranKode;
use App\Models\Dokumen;
use App\Services\PenerbitanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DokumenController extends Controller
{
    public function __construct(
        protected PenerbitanService $penerbitanService
    ) {}

    /**
     * Tampilkan daftar dokumen terbit milik mahasiswa yang sedang login.
     */
    public function indexMahasiswa(Request $request): View
    {
        $user = Auth::user();
        $query = Dokumen::with(['pengajuan.layanan', 'berkas'])
            ->whereHas('pengajuan', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->where('status', 'Sah')
            ->orderBy('diterbitkan_pada', 'desc');

        if ($search = $request->query('cari')) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_surat', 'like', "%{$search}%")
                    ->orWhere('token_qr', 'like', "%{$search}%");
            });
        }

        $dokumenList = $query->paginate(10)->withQueryString();

        return view('dasbor.mahasiswa.dokumen', compact('dokumenList'));
    }

    /**
     * Tampilkan daftar arsip seluruh dokumen terbit FRS untuk Admin Fakultas.
     */
    public function indexAdmin(Request $request): View
    {
        $query = Dokumen::with(['pengajuan.layanan', 'pengajuan.user', 'diterbitkanOleh', 'berkas'])
            ->orderBy('diterbitkan_pada', 'desc');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->query('cari')) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_surat', 'like', "%{$search}%")
                    ->orWhere('token_qr', 'like', "%{$search}%")
                    ->orWhereHas('pengajuan.user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $dokumenList = $query->paginate(15)->withQueryString();

        return view('dasbor.admin-fakultas.dokumen', compact('dokumenList'));
    }

    /**
     * Tampilkan daftar arsip dokumen untuk Dekan & Wakil Dekan.
     */
    public function indexDekan(Request $request): View
    {
        $query = Dokumen::with(['pengajuan.layanan', 'pengajuan.user', 'diterbitkanOleh', 'dibatalkanOleh', 'berkas'])
            ->orderBy('diterbitkan_pada', 'desc');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->query('cari')) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_surat', 'like', "%{$search}%")
                    ->orWhere('token_qr', 'like', "%{$search}%")
                    ->orWhereHas('pengajuan.user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $dokumenList = $query->paginate(15)->withQueryString();

        return view('dasbor.dekan.dokumen', compact('dokumenList'));
    }

    /**
     * Tampilkan detail dokumen resmi ber-QR.
     */
    public function show(Dokumen $dokumen): View
    {
        $user = Auth::user();

        // Otorisasi: Mahasiswa / Dosen hanya boleh melihat dokumen miliknya sendiri (pengajuan atau peminjaman)
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin])) {
            $isOwner = false;
            if ($dokumen->pengajuan_id && $dokumen->pengajuan?->user_id === $user->id) {
                $isOwner = true;
            } elseif ($dokumen->peminjamanRuangan && $dokumen->peminjamanRuangan->user_id === $user->id) {
                $isOwner = true;
            } elseif ($dokumen->peminjamanInventaris && $dokumen->peminjamanInventaris->user_id === $user->id) {
                $isOwner = true;
            }

            if (! $isOwner) {
                abort(403, 'Anda tidak berwenang melihat dokumen milik orang lain.');
            }
        }

        $dokumen->load([
            'pengajuan.layanan',
            'pengajuan.user.profilMahasiswa.prodi',
            'peminjamanRuangan.ruangan',
            'peminjamanInventaris.details.inventaris',
            'diterbitkanOleh',
            'dibatalkanOleh',
            'berkas',
        ]);

        return view('dasbor.dokumen.detail', compact('dokumen'));
    }

    /**
     * Unduh berkas fisik PDF dokumen resmi / lembar disposisi secara aman dengan pemeriksaan hak akses (Policy).
     */
    public function unduh(Dokumen $dokumen): BinaryFileResponse
    {
        $user = Auth::user();

        // 1. Dokumen yang telah dibatalkan tidak dapat diunduh oleh pemohon biasa (403)
        if (! $dokumen->isSah()) {
            if (! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan])) {
                abort(403, 'Dokumen resmi telah dicabut/dibatalkan oleh pimpinan fakultas dan tidak dapat diunduh.');
            }
        }

        // 2. Jika dokumen pengajuan layanan M3
        if ($dokumen->pengajuan_id) {
            $pengajuan = $dokumen->pengajuan;
            if ($user->punyaPeran(PeranKode::Mahasiswa) && ! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin])) {
                if ($pengajuan?->user_id !== $user->id) {
                    abort(403, 'Anda tidak berwenang mengunduh dokumen milik orang lain.');
                }
            }
        }

        // 3. Jika dokumen disposisi ruangan M4
        if ($dokumen->peminjamanRuangan) {
            $peminjaman = $dokumen->peminjamanRuangan;
            if (! Gate::forUser($user)->allows('unduhDisposisi', $peminjaman)) {
                abort(403, 'Anda tidak memiliki hak akses untuk mengunduh disposisi peminjaman ruangan ini.');
            }
        }

        // 4. Jika dokumen disposisi inventaris M4
        if ($dokumen->peminjamanInventaris) {
            $peminjaman = $dokumen->peminjamanInventaris;
            if (! Gate::forUser($user)->allows('unduhDisposisi', $peminjaman)) {
                abort(403, 'Anda tidak memiliki hak akses untuk mengunduh disposisi peminjaman inventaris ini.');
            }
        }

        $disk = Storage::disk('local');
        $pathRel = $dokumen->path_berkas;

        // Fallback bila berkas tersimpan via model Berkas (M3)
        if (! $pathRel && $dokumen->berkas) {
            $pathRel = $dokumen->berkas->path_privat;
        }

        if (! $pathRel || ! $disk->exists($pathRel)) {
            abort(404, 'Berkas fisik PDF tidak ditemukan pada penyimpanan server.');
        }

        $pathAbsolut = $disk->path($pathRel);
        $namaUnduh = str_replace(['/', '\\'], '_', $dokumen->nomor_surat).'.pdf';

        return response()->download($pathAbsolut, $namaUnduh, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * Batalkan dokumen resmi (Admin Fakultas, Dekan, atau Super Admin).
     */
    public function batalkan(Request $request, Dokumen $dokumen): RedirectResponse
    {
        Gate::authorize('batalkan', $dokumen);

        $request->validate([
            'alasan_pembatalan' => 'required|string|min:5|max:1000',
        ], [
            'alasan_pembatalan.required' => 'Alasan pembatalan dokumen wajib diisi.',
            'alasan_pembatalan.min' => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        $this->penerbitanService->batalkanDokumen(
            $dokumen,
            $request->input('alasan_pembatalan'),
            Auth::user()
        );

        return back()->with('status', "Dokumen nomor {$dokumen->nomor_surat} telah resmi dibatalkan/dicabut.");
    }
}
