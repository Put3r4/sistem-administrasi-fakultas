<?php

namespace App\Http\Controllers;

use App\Enums\KategoriTagihan;
use App\Enums\PeranKode;
use App\Enums\StatusTagihanMahasiswa;
use App\Http\Requests\Tagihan\KirimPembayaranTagihanRequest;
use App\Models\Pengajuan;
use App\Models\TagihanMahasiswa;
use App\Services\PembayaranLayananService;
use App\Services\TagihanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TagihanMahasiswaController extends Controller
{
    public function __construct(
        protected TagihanService $tagihanService,
        protected PembayaranLayananService $pembayaranLayananService,
    ) {}

    /**
     * Tampilkan daftar tagihan milik mahasiswa yang sedang masuk.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user || ! $user->punyaPeran(PeranKode::Mahasiswa)) {
            abort(403, 'Halaman ini khusus untuk Mahasiswa.');
        }

        $this->tagihanService->tutupTagihanKedaluwarsa(hanyaMahasiswa: $user);

        $query = TagihanMahasiswa::query()
            ->where('user_id', $user->id)
            ->with(['tagihan.periode', 'tagihanProdi.prodi', 'dokumen']);

        $kategori = (string) $request->input('kategori', 'semua');
        $kategoriHanyaLayanan = in_array($kategori, ['remedial', 'yudisium'], true);

        if (in_array($kategori, [KategoriTagihan::Praktikum->value, KategoriTagihan::Skripsi->value, KategoriTagihan::Cuti->value], true)) {
            $query->whereHas('tagihan', fn ($q) => $q->where('kategori', $kategori));
        } elseif ($kategoriHanyaLayanan) {
            $query->whereRaw('1 = 0');
        }

        $status = (string) $request->input('status', 'semua');
        if ($status !== 'semua' && filled($status)) {
            $query->where('status', $status);
        }

        $daftarTagihan = $query
            ->orderByRaw("CASE WHEN status IN ('belum_lunas', 'perlu_revisi') THEN 0 WHEN status = 'menunggu_verifikasi' THEN 1 WHEN status = 'tidak_bayar' THEN 2 WHEN status = 'lunas' THEN 3 ELSE 4 END")
            ->orderByDesc('id')
            ->get();

        // Rekapan seluruh pembayaran layanan milik mahasiswa (Cuti, Remedial, Yudisium, beserta kwitansi PDF)
        $queryLayanan = $this->pembayaranLayananService->queryDasar()
            ->where('user_id', $user->id);

        if (in_array($kategori, ['praktikum', 'skripsi'], true)) {
            $queryLayanan->whereRaw('1 = 0');
        } elseif (in_array($kategori, ['cuti', 'remedial', 'yudisium'], true)) {
            $this->pembayaranLayananService->terapkanFilter($queryLayanan, ['layanan' => $kategori]);
        }

        $daftarPembayaranLayanan = $queryLayanan->latest()->get();

        if ($status !== 'semua' && filled($status)) {
            $daftarPembayaranLayanan = $daftarPembayaranLayanan->filter(function (Pengajuan $p) use ($status): bool {
                $statusBayar = $this->pembayaranLayananService->statusBayar($p);

                return match ($status) {
                    StatusTagihanMahasiswa::Lunas->value => $statusBayar === 'lunas',
                    StatusTagihanMahasiswa::MenungguVerifikasi->value => $statusBayar === 'menunggu',
                    StatusTagihanMahasiswa::PerluRevisi->value => $statusBayar === 'ditolak',
                    StatusTagihanMahasiswa::BelumLunas->value => $statusBayar !== 'lunas',
                    default => false,
                };
            })->values();
        }

        $ringkasanLayanan = [
            'total' => $daftarPembayaranLayanan->count(),
            'lunas' => $daftarPembayaranLayanan->filter(fn (Pengajuan $p): bool => $this->pembayaranLayananService->statusBayar($p) === 'lunas')->count(),
            'menunggu' => $daftarPembayaranLayanan->filter(fn (Pengajuan $p): bool => $this->pembayaranLayananService->statusBayar($p) === 'menunggu')->count(),
            'revisi' => $daftarPembayaranLayanan->filter(fn (Pengajuan $p): bool => $this->pembayaranLayananService->statusBayar($p) === 'ditolak')->count(),
            'total_nominal_lunas' => (int) $daftarPembayaranLayanan
                ->filter(fn (Pengajuan $p): bool => $this->pembayaranLayananService->statusBayar($p) === 'lunas')
                ->sum(fn (Pengajuan $p): int => $this->pembayaranLayananService->nominalPembayaran($p)),
        ];

        $ringkasan = [
            'perlu_bayar' => $daftarTagihan->filter(fn (TagihanMahasiswa $tm): bool => $tm->status->apakahBisaDibayar())->count(),
            'menunggu' => $daftarTagihan->where('status', StatusTagihanMahasiswa::MenungguVerifikasi)->count() + $ringkasanLayanan['menunggu'],
            'lunas' => $daftarTagihan->where('status', StatusTagihanMahasiswa::Lunas)->count() + $ringkasanLayanan['lunas'],
            'tidak_bayar' => $daftarTagihan->where('status', StatusTagihanMahasiswa::TidakBayar)->count(),
        ];

        return view('dasbor.mahasiswa.tagihan.index', [
            'daftarTagihan' => $daftarTagihan,
            'daftarPembayaranLayanan' => $daftarPembayaranLayanan,
            'pembayaranLayananService' => $this->pembayaranLayananService,
            'ringkasanLayanan' => $ringkasanLayanan,
            'ringkasan' => $ringkasan,
            'kategoriFilter' => $kategori,
            'statusFilter' => $status,
            'daftarStatus' => StatusTagihanMahasiswa::cases(),
        ]);
    }

    /**
     * Tampilkan rincian tagihan mahasiswa, rekening tujuan, dan formulir unggah bukti pembayaran.
     */
    public function show(Request $request, TagihanMahasiswa $tagihanMahasiswa): View
    {
        Gate::authorize('view', $tagihanMahasiswa);

        $tagihanMahasiswa = $this->tagihanService->sinkronkanKedaluwarsaSatu($tagihanMahasiswa);

        $tagihanMahasiswa->load([
            'tagihan.periode',
            'tagihanProdi.prodi',
            'user.profilMahasiswa.prodi',
            'berkasKrs',
            'berkasBuktiTransfer',
            'berkasBuktiSiakad',
            'dokumen',
            'diverifikasiOleh',
            'dibukaKembaliOleh',
            'riwayat.pelaku',
        ]);

        return view('dasbor.mahasiswa.tagihan.show', [
            'tagihanMahasiswa' => $tagihanMahasiswa,
        ]);
    }

    /**
     * Kirim atau unggah ulang KRS dan bukti transfer pembayaran.
     */
    public function bayar(KirimPembayaranTagihanRequest $request, TagihanMahasiswa $tagihanMahasiswa): RedirectResponse
    {
        $this->tagihanService->kirimPembayaran(
            tm: $tagihanMahasiswa,
            fileKrs: $request->file('berkas_krs'),
            fileBukti: $request->file('berkas_bukti_transfer'),
            tanggalTransfer: (string) $request->input('tanggal_transfer'),
            mahasiswa: $request->user(),
            fileSiakad: $request->file('berkas_bukti_siakad'),
        );

        $tagihanMahasiswa->loadMissing('tagihan');
        $pesanBerkas = match ($tagihanMahasiswa->tagihan?->kategori) {
            KategoriTagihan::Skripsi => 'Bukti pembayaran, KRS, dan screenshot SIAKAD berhasil dikirim. Menunggu verifikasi Admin Fakultas.',
            KategoriTagihan::Cuti => 'Bukti pembayaran biaya cuti berhasil dikirim. Menunggu verifikasi Admin Fakultas.',
            default => 'Bukti pembayaran dan KRS berhasil dikirim. Menunggu verifikasi Admin Fakultas.',
        };

        return redirect()
            ->route('dasbor.mahasiswa.tagihan.show', $tagihanMahasiswa)
            ->with('status', $pesanBerkas);
    }
}
