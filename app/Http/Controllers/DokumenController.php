<?php

namespace App\Http\Controllers;

use App\Enums\KategoriNomorSurat;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\User;
use App\Services\PenerbitanService;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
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
     * Tampilkan daftar dokumen terbit milik mahasiswa yang sedang login (Persuratan & Disposisi Sarpras Sah).
     */
    public function indexMahasiswa(Request $request): View
    {
        $user = Auth::user();
        $jenisAktif = $request->query('jenis', 'semua');
        if (! in_array($jenisAktif, ['semua', 'persuratan', 'disposisi', 'kwitansi'], true)) {
            $jenisAktif = 'semua';
        }

        $query = Dokumen::with([
            'pengajuan.layanan',
            'peminjamanRuangan.ruangan',
            'peminjamanInventaris.details.inventaris',
            'tagihanMahasiswa.tagihan',
            'berkas',
        ])
            ->whereIn('status', [StatusDokumen::Sah->value, StatusDokumen::MenungguPengesahanLuar->value])
            ->bukanSuratPersetujuanYudisium()
            ->where(function ($q) use ($user) {
                $q->whereHas('pengajuan', fn ($pq) => $pq->where('user_id', $user->id))
                    ->orWhereHas('peminjamanRuangan', fn ($rq) => $rq->where('user_id', $user->id))
                    ->orWhereHas('peminjamanInventaris', fn ($iq) => $iq->where('user_id', $user->id))
                    ->orWhereHas('tagihanMahasiswa', fn ($tq) => $tq->where('user_id', $user->id));
            })
            ->orderByDesc('diterbitkan_pada')
            ->orderByDesc('id');

        if ($jenisAktif === 'persuratan') {
            $query->whereNotNull('pengajuan_id')
                ->bukanKwitansiLayanan();
        } elseif ($jenisAktif === 'disposisi') {
            $query->whereNull('pengajuan_id')
                ->where(function ($q) {
                    $q->whereHas('peminjamanRuangan')
                        ->orWhereHas('peminjamanInventaris');
                });
        } elseif ($jenisAktif === 'kwitansi') {
            $query->where(function ($q) {
                $q->whereHas('tagihanMahasiswa')
                    ->orWhere('jenis_dokumen', Dokumen::JENIS_KWITANSI_LAYANAN);
            });
        }

        if ($search = trim((string) $request->query('cari'))) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_surat', 'like', "%{$search}%")
                    ->orWhere('token_qr', 'like', "%{$search}%")
                    ->orWhere('jenis_dokumen', 'like', "%{$search}%")
                    ->orWhereHas('pengajuan.layanan', fn ($lq) => $lq->where('nama', 'like', "%{$search}%"))
                    ->orWhereHas('peminjamanRuangan.ruangan', fn ($rq) => $rq->where('nama', 'like', "%{$search}%"))
                    ->orWhereHas('peminjamanInventaris', fn ($iq) => $iq->where('nomor_peminjaman', 'like', "%{$search}%"))
                    ->orWhereHas('tagihanMahasiswa.tagihan', fn ($tq) => $tq->where('judul', 'like', "%{$search}%"));
            });
        }

        $dokumenList = $query->paginate(10)->withQueryString();

        return view('dasbor.mahasiswa.dokumen', compact('dokumenList', 'jenisAktif'));
    }

    /**
     * Tampilkan daftar dokumen resmi terbit milik dosen (Persuratan STD/SK dan Lembar Disposisi Sarpras Sah).
     */
    public function indexDosen(Request $request): View
    {
        $user = Auth::user();
        abort_unless($user && $user->punyaPeran(PeranKode::Dosen), 403, 'Akses khusus peran Dosen aktif.');

        $jenisAktif = $request->query('jenis', 'semua');
        if (! in_array($jenisAktif, ['semua', 'persuratan', 'disposisi'], true)) {
            $jenisAktif = 'semua';
        }

        $query = Dokumen::with([
            'pengajuan.layanan',
            'peminjamanRuangan.ruangan',
            'peminjamanInventaris.details.inventaris',
            'berkas',
        ])
            ->where('status', StatusDokumen::Sah->value)
            ->bukanSuratPersetujuanYudisium()
            ->where(function ($q) use ($user) {
                $q->whereHas('pengajuan', fn ($pq) => $pq->where('user_id', $user->id))
                    ->orWhereHas('peminjamanRuangan', fn ($rq) => $rq->where('user_id', $user->id))
                    ->orWhereHas('peminjamanInventaris', fn ($iq) => $iq->where('user_id', $user->id));
            })
            ->orderByDesc('diterbitkan_pada');

        if ($jenisAktif === 'persuratan') {
            $query->whereNotNull('pengajuan_id');
        } elseif ($jenisAktif === 'disposisi') {
            $query->whereNull('pengajuan_id')
                ->where(function ($q) {
                    $q->whereHas('peminjamanRuangan')
                        ->orWhereHas('peminjamanInventaris');
                });
        }

        if ($search = trim((string) $request->query('cari'))) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_surat', 'like', "%{$search}%")
                    ->orWhere('token_qr', 'like', "%{$search}%")
                    ->orWhereHas('pengajuan.layanan', fn ($lq) => $lq->where('nama', 'like', "%{$search}%"))
                    ->orWhereHas('peminjamanRuangan.ruangan', fn ($rq) => $rq->where('nama', 'like', "%{$search}%"))
                    ->orWhereHas('peminjamanInventaris', fn ($iq) => $iq->where('nomor_peminjaman', 'like', "%{$search}%"));
            });
        }

        $dokumenList = $query->paginate(10)->withQueryString();

        return view('dasbor.dosen.dokumen', compact('dokumenList', 'jenisAktif'));
    }

    /**
     * Tampilkan daftar arsip seluruh dokumen terbit FRS untuk Admin Fakultas.
     */
    public function indexAdmin(Request $request): View
    {
        $user = $request->user();
        abort_unless(
            $user && $user->punyaPeran([
                PeranKode::AdminFakultas,
                PeranKode::SuperAdmin,
                PeranKode::Dekan,
                PeranKode::WakilDekan,
            ]),
            403,
            'Anda tidak memiliki wewenang untuk membuka arsip dokumen terbit fakultas.'
        );

        $dokumenList = $this->arsipTersaring($request, [
            'pengajuan.layanan',
            'pengajuan.user.profilMahasiswa',
            'pengajuan.user.profilDosen',
            'peminjamanRuangan.ruangan',
            'peminjamanRuangan.user.profilMahasiswa',
            'peminjamanRuangan.user.profilDosen',
            'peminjamanInventaris.user.profilMahasiswa',
            'peminjamanInventaris.user.profilDosen',
            'tagihanMahasiswa.tagihan',
            'tagihanMahasiswa.user.profilMahasiswa',
            'diterbitkanOleh',
            'berkas',
        ]);
        $daftarLayanan = $this->daftarLayananArsip();

        return view('dasbor.admin-fakultas.dokumen', compact('dokumenList', 'daftarLayanan'));
    }

    /**
     * Tampilkan daftar arsip dokumen untuk Dekan & Wakil Dekan.
     */
    public function indexDekan(Request $request): View
    {
        $user = $request->user();
        abort_unless(
            $user && $user->punyaPeran([
                PeranKode::Dekan,
                PeranKode::WakilDekan,
                PeranKode::AdminFakultas,
                PeranKode::SuperAdmin,
            ]),
            403,
            'Anda tidak memiliki wewenang untuk membuka arsip dokumen pimpinan.'
        );

        $dokumenList = $this->arsipTersaring($request, [
            'pengajuan.layanan',
            'pengajuan.user.profilMahasiswa',
            'pengajuan.user.profilDosen',
            'peminjamanRuangan.ruangan',
            'peminjamanRuangan.user.profilMahasiswa',
            'peminjamanRuangan.user.profilDosen',
            'peminjamanInventaris.user.profilMahasiswa',
            'peminjamanInventaris.user.profilDosen',
            'tagihanMahasiswa.tagihan',
            'tagihanMahasiswa.user.profilMahasiswa',
            'diterbitkanOleh',
            'dibatalkanOleh',
            'berkas',
        ]);
        $daftarLayanan = $this->daftarLayananArsip();

        return view('dasbor.dekan.dokumen', compact('dokumenList', 'daftarLayanan'));
    }

    /**
     * Susun arsip dokumen terbit yang sudah disaring dan diurutkan.
     *
     * @param  list<string>  $relasi
     */
    private function arsipTersaring(Request $request, array $relasi): LengthAwarePaginator
    {
        $menaik = $request->string('urut')->toString() === 'terlama';

        $query = Dokumen::query()
            ->bukanSuratPersetujuanYudisium()
            ->with($relasi)
            ->orderBy('diterbitkan_pada', $menaik ? 'asc' : 'desc')
            ->orderBy('id', $menaik ? 'asc' : 'desc');

        $this->terapkanSaringanArsip($query, $request);

        return $query->paginate(15)->withQueryString();
    }

    /**
     * @param  Builder<Dokumen>  $query
     */
    private function terapkanSaringanArsip(Builder $query, Request $request): void
    {
        $status = $request->string('status')->toString();
        if (in_array($status, [StatusDokumen::Sah->value, StatusDokumen::MenungguPengesahanLuar->value, StatusDokumen::Dibatalkan->value], true)) {
            $query->where('status', $status);
        }

        $kategori = $request->string('kategori')->toString();
        if (KategoriNomorSurat::tryFrom($kategori) !== null) {
            $query->where('kategori_nomor', $kategori);
        }

        $layananId = $request->integer('layanan');
        if ($layananId > 0) {
            $query->whereHas('pengajuan', function (Builder $pengajuan) use ($layananId) {
                $pengajuan->where('layanan_id', $layananId);
            });
        }

        $dari = $this->tanggalSaring($request->string('dari')->toString());
        $sampai = $this->tanggalSaring($request->string('sampai')->toString());
        if ($dari !== null && $sampai !== null && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }
        if ($dari !== null) {
            $query->whereDate('diterbitkan_pada', '>=', $dari);
        }
        if ($sampai !== null) {
            $query->whereDate('diterbitkan_pada', '<=', $sampai);
        }

        $kataKunci = $request->string('cari')->trim()->toString();
        if ($kataKunci === '') {
            return;
        }

        $pola = '%'.addcslashes($kataKunci, '%_\\').'%';
        $query->where(function (Builder $saringan) use ($pola) {
            $saringan->where('nomor_surat', 'like', $pola)
                ->orWhere('token_qr', 'like', $pola)
                ->orWhere('jenis_dokumen', 'like', $pola)
                ->orWhereHas('pengajuan.user', function (Builder $pengguna) use ($pola) {
                    $pengguna->where('nama', 'like', $pola);
                })
                ->orWhereHas('pengajuan.user.profilMahasiswa', function (Builder $profil) use ($pola) {
                    $profil->where('nim', 'like', $pola);
                })
                ->orWhereHas('pengajuan.user.profilDosen', function (Builder $profil) use ($pola) {
                    $profil->where('nidn', 'like', $pola);
                })
                ->orWhereHas('pengajuan.user.profilPejabat', function (Builder $profil) use ($pola) {
                    $profil->where('nip_nidn', 'like', $pola);
                })
                ->orWhereHas('pengajuan.layanan', function (Builder $layanan) use ($pola) {
                    $layanan->where('nama', 'like', $pola);
                })
                ->orWhereHas('peminjamanRuangan', function (Builder $peminjaman) use ($pola) {
                    $peminjaman->where('nomor_peminjaman', 'like', $pola);
                })
                ->orWhereHas('peminjamanRuangan.user', function (Builder $pengguna) use ($pola) {
                    $pengguna->where('nama', 'like', $pola);
                })
                ->orWhereHas('peminjamanRuangan.ruangan', function (Builder $ruangan) use ($pola) {
                    $ruangan->where('nama', 'like', $pola);
                })
                ->orWhereHas('peminjamanInventaris', function (Builder $peminjaman) use ($pola) {
                    $peminjaman->where('nomor_peminjaman', 'like', $pola);
                })
                ->orWhereHas('peminjamanInventaris.user', function (Builder $pengguna) use ($pola) {
                    $pengguna->where('nama', 'like', $pola);
                })
                ->orWhereHas('tagihanMahasiswa.tagihan', function (Builder $tagihan) use ($pola) {
                    $tagihan->where('judul', 'like', $pola);
                })
                ->orWhereHas('tagihanMahasiswa.user', function (Builder $pengguna) use ($pola) {
                    $pengguna->where('nama', 'like', $pola);
                })
                ->orWhereHas('tagihanMahasiswa.user.profilMahasiswa', function (Builder $profil) use ($pola) {
                    $profil->where('nim', 'like', $pola);
                });
        });
    }

    private function tanggalSaring(string $nilai): ?string
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            return null;
        }

        $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d', $nilai);
        if ($tanggal === false || $tanggal->format('Y-m-d') !== $nilai) {
            return null;
        }

        return $nilai;
    }

    /**
     * @return Collection<int, Layanan>
     */
    private function daftarLayananArsip(): Collection
    {
        return Layanan::query()->orderBy('nama')->get(['id', 'nama']);
    }

    /**
     * Tampilkan detail dokumen resmi ber-QR.
     */
    public function show(Dokumen $dokumen): View
    {
        $user = Auth::user();

        // Otorisasi: Mahasiswa / Dosen hanya boleh melihat dokumen miliknya sendiri (pengajuan atau peminjaman)
        // atau disposisi laboratorium yang berada di bawah kewenangannya (Kepala Lab).
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin])) {
            $berwenang = false;
            if ($dokumen->pengajuan_id && (int) $dokumen->pengajuan?->user_id === (int) $user->id) {
                $berwenang = true;
            } elseif ($dokumen->peminjamanRuangan && ((int) $dokumen->peminjamanRuangan->user_id === (int) $user->id || Gate::forUser($user)->allows('unduhDisposisi', $dokumen->peminjamanRuangan))) {
                $berwenang = true;
            } elseif ($dokumen->peminjamanInventaris && ((int) $dokumen->peminjamanInventaris->user_id === (int) $user->id || Gate::forUser($user)->allows('unduhDisposisi', $dokumen->peminjamanInventaris))) {
                $berwenang = true;
            } elseif ($dokumen->tagihanMahasiswa && (int) $dokumen->tagihanMahasiswa->user_id === (int) $user->id) {
                $berwenang = true;
            }

            if (! $berwenang) {
                abort(403, 'Anda tidak berwenang melihat dokumen milik orang lain.');
            }
        }

        $dokumen->load([
            'pengajuan.layanan',
            'pengajuan.yudisium',
            'pengajuan.user.profilMahasiswa.prodi',
            'pengajuan.user.profilDosen.prodi',
            'peminjamanRuangan.ruangan',
            'peminjamanRuangan.user.profilMahasiswa.prodi',
            'peminjamanRuangan.user.profilDosen.prodi',
            'peminjamanInventaris.details.inventaris',
            'peminjamanInventaris.user.profilMahasiswa.prodi',
            'peminjamanInventaris.user.profilDosen.prodi',
            'tagihanMahasiswa.tagihan',
            'tagihanMahasiswa.tagihanProdi.prodi',
            'tagihanMahasiswa.user.profilMahasiswa.prodi',
            'diterbitkanOleh',
            'dibatalkanOleh',
            'berkas',
        ]);

        return view('dasbor.dokumen.detail', compact('dokumen'));
    }

    /**
     * Tampilkan pratinjau berkas fisik PDF dokumen resmi / lembar disposisi secara inline.
     */
    public function lihat(Dokumen $dokumen): BinaryFileResponse
    {
        $user = Auth::user();
        $this->otorisasiAksesBerkas($dokumen, $user);

        if ($dokumen->pengajuan && (int) $dokumen->pengajuan->user_id === (int) $user->id && $dokumen->pengajuan->diunduh_pertama_pada === null) {
            $dokumen->pengajuan->forceFill(['diunduh_pertama_pada' => now()])->save();
        }

        [$pathAbsolut, $namaUnduh] = $this->resolusiPathBerkas($dokumen);

        $response = response()->file($pathAbsolut, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$namaUnduh.'"',
        ]);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        // Tampilan inline tidak memakai no-store: penampil PDF Chrome gagal memuat ulang berkas.
        $response->headers->set('Cache-Control', 'private, max-age=120');

        return $response;
    }

    /**
     * Unduh berkas fisik PDF dokumen resmi / lembar disposisi secara aman dengan pemeriksaan hak akses (Policy).
     */
    public function unduh(Dokumen $dokumen): BinaryFileResponse
    {
        $user = Auth::user();
        $this->otorisasiAksesBerkas($dokumen, $user);

        if ($dokumen->pengajuan && (int) $dokumen->pengajuan->user_id === (int) $user->id && $dokumen->pengajuan->diunduh_pertama_pada === null) {
            $dokumen->pengajuan->forceFill(['diunduh_pertama_pada' => now()])->save();
        }

        [$pathAbsolut, $namaUnduh] = $this->resolusiPathBerkas($dokumen);

        $response = response()->download($pathAbsolut, $namaUnduh, [
            'Content-Type' => 'application/pdf',
        ]);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    /**
     * Validasi otorisasi pengguna untuk melihat atau mengunduh berkas PDF dokumen resmi.
     */
    protected function otorisasiAksesBerkas(Dokumen $dokumen, User $user): void
    {
        $adalahPejabatArsip = $user->punyaPeran([
            PeranKode::SuperAdmin,
            PeranKode::AdminFakultas,
            PeranKode::Dekan,
            PeranKode::WakilDekan,
        ]);

        // 1. Dokumen yang telah dibatalkan tidak dapat diakses oleh pemohon biasa (403); dokumen Menunggu Pengesahan Luar tetap boleh diakses pemohon untuk dicetak
        if (! $dokumen->isAktifAtauMenungguPengesahanLuar() && ! $adalahPejabatArsip) {
            abort(403, 'Dokumen resmi telah dicabut/dibatalkan oleh pimpinan fakultas dan tidak dapat diakses.');
        }

        // 2. Jika dokumen pengajuan layanan (termasuk Peminjaman Gedung PP & PIK)
        if ($dokumen->pengajuan_id) {
            if (! $adalahPejabatArsip && (int) $dokumen->pengajuan?->user_id !== (int) $user->id) {
                abort(403, 'Anda tidak berwenang mengakses dokumen milik orang lain.');
            }

            return;
        }

        // 3. Jika dokumen disposisi ruangan M4
        if ($dokumen->peminjamanRuangan) {
            if (! Gate::forUser($user)->allows('unduhDisposisi', $dokumen->peminjamanRuangan)) {
                abort(403, 'Anda tidak memiliki hak akses untuk mengakses disposisi peminjaman ruangan ini.');
            }

            return;
        }

        // 4. Jika dokumen disposisi inventaris M4
        if ($dokumen->peminjamanInventaris) {
            if (! Gate::forUser($user)->allows('unduhDisposisi', $dokumen->peminjamanInventaris)) {
                abort(403, 'Anda tidak memiliki hak akses untuk mengakses disposisi peminjaman inventaris ini.');
            }

            return;
        }

        // 4a. Jika dokumen kwitansi pembayaran tagihan mahasiswa
        if ($dokumen->tagihanMahasiswa) {
            if (! $adalahPejabatArsip && (int) $dokumen->tagihanMahasiswa->user_id !== (int) $user->id) {
                abort(403, 'Anda tidak berwenang mengakses kwitansi milik mahasiswa lain.');
            }

            return;
        }

        // 5. Dokumen tanpa relasi spesifik hanya boleh diakses pejabat arsip
        if (! $adalahPejabatArsip) {
            abort(403, 'Anda tidak berwenang mengakses dokumen ini.');
        }
    }

    /**
     * Resolusi path absolut berkas fisik PDF dokumen dan nama file unduhan yang aman.
     *
     * @return array{0: string, 1: string}
     */
    protected function resolusiPathBerkas(Dokumen $dokumen): array
    {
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
        $namaUnduh = $dokumen->namaFileUnduhan();

        return [$pathAbsolut, $namaUnduh];
    }

    /**
     * Batalkan dokumen resmi (Admin Fakultas, Dekan, atau Super Admin).
     * Dokumen dicabut permanen dan permohonan dikembalikan sebagai Perlu Revisi.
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

        $pesan = ($dokumen->tagihanMahasiswa || $dokumen->isKwitansiLayanan())
            ? "Kwitansi nomor {$dokumen->nomor_surat} telah dibatalkan. Status pembayaran dikembalikan ke antrean Menunggu Verifikasi."
            : "Dokumen nomor {$dokumen->nomor_surat} telah dibatalkan dan permohonan dikembalikan sebagai Perlu Revisi. Pemohon wajib memperbaiki dan mengirim ulang revisi sebelum dokumen baru diterbitkan.";

        return back()->with('status', $pesan);
    }
}
