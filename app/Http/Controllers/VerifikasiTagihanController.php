<?php

namespace App\Http\Controllers;

use App\Enums\KategoriTagihan;
use App\Enums\StatusTagihanMahasiswa;
use App\Http\Requests\Tagihan\PutuskanPembayaranTagihanRequest;
use App\Models\Berkas;
use App\Models\Prodi;
use App\Models\TagihanMahasiswa;
use App\Services\BerkasService;
use App\Services\PenerbitanService;
use App\Services\TagihanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VerifikasiTagihanController extends Controller
{
    public function __construct(
        protected TagihanService $tagihanService,
        protected PenerbitanService $penerbitanService,
    ) {}

    /**
     * Tampilkan antrean verifikasi pembayaran tagihan mahasiswa.
     */
    public function index(Request $request): View
    {
        Gate::authorize('verifikasi-tagihan');

        $statusFilter = $request->input('status', StatusTagihanMahasiswa::MenungguVerifikasi->value);
        if (! in_array($statusFilter, [
            StatusTagihanMahasiswa::MenungguVerifikasi->value,
            StatusTagihanMahasiswa::PerluRevisi->value,
            StatusTagihanMahasiswa::Lunas->value,
            'semua',
        ], true)) {
            $statusFilter = StatusTagihanMahasiswa::MenungguVerifikasi->value;
        }

        $query = TagihanMahasiswa::query()
            ->with(['tagihan.periode', 'tagihanProdi.prodi', 'user.profilMahasiswa', 'dokumen'])
            ->whereIn('status', [
                StatusTagihanMahasiswa::MenungguVerifikasi->value,
                StatusTagihanMahasiswa::PerluRevisi->value,
                StatusTagihanMahasiswa::Lunas->value,
            ]);

        if ($statusFilter !== 'semua') {
            $query->where('status', $statusFilter);
        }

        if ($request->filled('kategori') && in_array($request->input('kategori'), [KategoriTagihan::Praktikum->value, KategoriTagihan::Skripsi->value], true)) {
            $kat = (string) $request->input('kategori');
            $query->whereHas('tagihan', fn ($q) => $q->where('kategori', $kat));
        }

        if ($request->filled('prodi_id') && $request->input('prodi_id') !== 'semua') {
            $prodiId = (int) $request->input('prodi_id');
            $query->whereHas('tagihanProdi', fn ($q) => $q->where('prodi_id', $prodiId));
        }

        if ($request->filled('q')) {
            $cari = trim((string) $request->input('q'));
            $query->whereHas('user', function ($u) use ($cari): void {
                $u->where('nama', 'like', "%{$cari}%")
                    ->orWhereHas('profilMahasiswa', fn ($m) => $m->where('nim', 'like', "%{$cari}%"));
            });
        }

        $antrean = $query->orderByRaw("CASE WHEN status = 'menunggu_verifikasi' THEN 0 WHEN status = 'perlu_revisi' THEN 1 ELSE 2 END")
            ->orderByDesc('diajukan_pada')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $jumlahMenunggu = TagihanMahasiswa::where('status', StatusTagihanMahasiswa::MenungguVerifikasi->value)->count();
        $daftarProdi = Prodi::query()->orderBy('nama')->get();

        return view('dasbor.tagihan.verifikasi', [
            'antrean' => $antrean,
            'statusFilter' => $statusFilter,
            'jumlahMenunggu' => $jumlahMenunggu,
            'daftarProdi' => $daftarProdi,
        ]);
    }

    /**
     * Tampilkan halaman pemeriksaan berkas pembayaran (KRS & Bukti Transfer) dan tombol putusan.
     */
    public function show(TagihanMahasiswa $tagihanMahasiswa): View
    {
        Gate::authorize('verifikasi-tagihan');

        $tagihanMahasiswa->load([
            'tagihan.periode',
            'tagihanProdi.prodi',
            'user.profilMahasiswa.prodi',
            'berkasKrs',
            'berkasBuktiTransfer',
            'berkasBuktiSiakad',
            'dokumen',
            'diverifikasiOleh',
            'riwayat.pelaku',
        ]);

        $ambilSebelumnyaSlot = static function (int $tagihanMahasiswaId, string $slot, ?Berkas $aktif): ?Berkas {
            $kandidat = Berkas::query()
                ->where('metadata->tagihan_mahasiswa_id', $tagihanMahasiswaId)
                ->where('metadata->slot', $slot)
                ->orderByDesc('versi')
                ->orderByDesc('id')
                ->get();

            return BerkasService::ringkasDuaVersiSlot($kandidat, $aktif)['sebelumnya'];
        };

        $berkasSebelumnyaPerSlot = [
            'krs' => $ambilSebelumnyaSlot((int) $tagihanMahasiswa->id, 'krs', $tagihanMahasiswa->berkasKrs),
            'bukti_transfer' => $ambilSebelumnyaSlot((int) $tagihanMahasiswa->id, 'bukti_transfer', $tagihanMahasiswa->berkasBuktiTransfer),
            'bukti_siakad' => $ambilSebelumnyaSlot((int) $tagihanMahasiswa->id, 'bukti_siakad', $tagihanMahasiswa->berkasBuktiSiakad),
        ];

        return view('dasbor.tagihan.detail-verifikasi', [
            'tagihanMahasiswa' => $tagihanMahasiswa,
            'berkasSebelumnyaPerSlot' => $berkasSebelumnyaPerSlot,
        ]);
    }

    /**
     * Setujui pembayaran mahasiswa dan terbitkan kwitansi PDF A5 ber-QR secara otomatis.
     */
    public function setujui(Request $request, TagihanMahasiswa $tagihanMahasiswa): RedirectResponse
    {
        Gate::authorize('verifikasi-tagihan');

        $dokumen = $this->penerbitanService->terbitkanKwitansiTagihan($tagihanMahasiswa, $request->user());

        return redirect()
            ->route('dasbor.tagihan.verifikasi.show', $tagihanMahasiswa)
            ->with('status', "Pembayaran disetujui (Lunas). Kwitansi nomor {$dokumen->nomor_surat} berhasil diterbitkan otomatis.");
    }

    /**
     * Kembalikan berkas pembayaran ke mahasiswa untuk diperbaiki (Perlu Revisi).
     */
    public function revisi(PutuskanPembayaranTagihanRequest $request, TagihanMahasiswa $tagihanMahasiswa): RedirectResponse
    {
        $this->tagihanService->kembalikanRevisi(
            tm: $tagihanMahasiswa,
            catatan: (string) $request->input('catatan'),
            admin: $request->user(),
        );

        return redirect()
            ->route('dasbor.tagihan.verifikasi.show', $tagihanMahasiswa)
            ->with('status', 'Pembayaran dikembalikan ke mahasiswa dengan status Perlu Revisi.');
    }

    /**
     * Batalkan kwitansi tagihan yang telah terbit dan kembalikan status tagihan mahasiswa ke Menunggu Verifikasi.
     */
    public function batalkanKwitansi(Request $request, TagihanMahasiswa $tagihanMahasiswa): RedirectResponse
    {
        Gate::authorize('verifikasi-tagihan');

        $validated = $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'alasan_pembatalan.required' => 'Alasan pembatalan kwitansi wajib diisi.',
            'alasan_pembatalan.min' => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        $dokumen = $tagihanMahasiswa->dokumen;
        if (! $dokumen || ! $dokumen->isSah()) {
            return back()->withErrors(['alasan_pembatalan' => 'Kwitansi aktif tidak ditemukan atau sudah dibatalkan.']);
        }

        $this->penerbitanService->batalkanDokumen($dokumen, $validated['alasan_pembatalan'], $request->user());

        return redirect()
            ->route('dasbor.tagihan.verifikasi.show', $tagihanMahasiswa)
            ->with('status', "Kwitansi {$dokumen->nomor_surat} telah dibatalkan. Tagihan kembali ke antrean Menunggu Verifikasi untuk diterbitkan ulang.");
    }
}
