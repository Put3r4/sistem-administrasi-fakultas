<?php

namespace App\Http\Controllers;

use App\Enums\JenisRelasi;
use App\Enums\StatusRelasi;
use App\Http\Requests\AjukanRelasiPaRequest;
use App\Http\Requests\AkhiriRelasiRequest;
use App\Http\Requests\OverrideRelasiRequest;
use App\Http\Requests\TolakRelasiRequest;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Services\RelasiAkademikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RelasiAkademikController extends Controller
{
    public function __construct(
        protected RelasiAkademikService $relasiService
    ) {}

    /**
     * Tampilkan antrean permintaan konfirmasi relasi yang ditujukan ke dosen bersangkutan.
     */
    public function konfirmasiIndex(): View
    {
        Gate::authorize('konfirmasi-relasi');

        $dosen = auth()->user();

        // Permintaan menunggu konfirmasi yang ditujukan ke dosen ini
        $permintaanMenunggu = RelasiAkademik::with(['mahasiswa.profilMahasiswa.prodi', 'mahasiswa.profilMahasiswa'])
            ->where('dosen_id', $dosen->id)
            ->where('status', StatusRelasi::MenungguKonfirmasi->value)
            ->latest()
            ->get();

        // Riwayat tanggapan dosen (dikonfirmasi atau ditolak)
        $riwayatTanggapan = RelasiAkademik::with(['mahasiswa.profilMahasiswa.prodi'])
            ->where('dosen_id', $dosen->id)
            ->whereIn('status', [StatusRelasi::Dikonfirmasi->value, StatusRelasi::Ditolak->value, StatusRelasi::Berakhir->value])
            ->latest('updated_at')
            ->take(15)
            ->get();

        return view('dasbor.dosen.konfirmasi-relasi', [
            'permintaanMenunggu' => $permintaanMenunggu,
            'riwayatTanggapan' => $riwayatTanggapan,
        ]);
    }

    /**
     * Tampilkan daftar mahasiswa bimbingan aktif dosen, dikelompokkan per jenis.
     */
    public function bimbinganIndex(): View
    {
        Gate::authorize('akhiri-relasi');

        $dosen = auth()->user();

        $relasiAktif = RelasiAkademik::with(['mahasiswa.profilMahasiswa.prodi'])
            ->where('dosen_id', $dosen->id)
            ->where('status', StatusRelasi::Dikonfirmasi->value)
            ->where(function ($q) {
                $q->whereNull('berakhir')->orWhere('berakhir', '>=', now()->toDateString());
            })
            ->latest('dikonfirmasi_pada')
            ->get();

        $bimbinganPa = $relasiAktif->filter(fn ($r) => ($r->jenis instanceof JenisRelasi ? $r->jenis->value : $r->jenis) === JenisRelasi::Pa->value);
        $bimbinganP1 = $relasiAktif->filter(fn ($r) => ($r->jenis instanceof JenisRelasi ? $r->jenis->value : $r->jenis) === JenisRelasi::Pembimbing1->value);
        $bimbinganP2 = $relasiAktif->filter(fn ($r) => ($r->jenis instanceof JenisRelasi ? $r->jenis->value : $r->jenis) === JenisRelasi::Pembimbing2->value);

        return view('dasbor.dosen.mahasiswa-bimbingan', [
            'bimbinganPa' => $bimbinganPa,
            'bimbinganP1' => $bimbinganP1,
            'bimbinganP2' => $bimbinganP2,
            'totalBimbingan' => $relasiAktif->count(),
        ]);
    }

    /**
     * Mahasiswa mengajukan permohonan Dosen Pembimbing Akademik.
     */
    public function ajukanPa(AjukanRelasiPaRequest $request): RedirectResponse
    {
        $dosen = User::findOrFail($request->dosen_id);

        try {
            $this->relasiService->ajukan(
                mahasiswa: $request->user(),
                dosen: $dosen,
                jenis: JenisRelasi::Pa
            );

            return back()->with('status', 'Permintaan Dosen Pembimbing Akademik berhasil dikirim. Menunggu konfirmasi dari dosen yang bersangkutan.');
        } catch (\DomainException $e) {
            return back()->withInput()->withErrors(['dosen_id' => $e->getMessage()]);
        }
    }

    /**
     * Mahasiswa membatalkan permohonan Dosen PA yang masih berstatus menunggu konfirmasi.
     */
    public function batalPa(RelasiAkademik $relasi): RedirectResponse
    {
        $user = auth()->user();

        if ((int) $relasi->mahasiswa_id !== (int) $user->id) {
            abort(403, 'Anda tidak berhak membatalkan permohonan ini.');
        }

        if ($relasi->status !== StatusRelasi::MenungguKonfirmasi) {
            return back()->withErrors(['batal' => 'Hanya permohonan yang masih menunggu konfirmasi yang dapat dibatalkan.']);
        }

        $relasi->update([
            'status' => StatusRelasi::Ditolak,
            'alasan_penolakan' => 'Dibatalkan oleh mahasiswa yang bersangkutan.',
        ]);

        return back()->with('status', 'Permintaan relasi akademik berhasil dibatalkan.');
    }

    /**
     * Dosen target mengonfirmasi pengajuan relasi akademik.
     */
    public function konfirmasi(RelasiAkademik $relasi): RedirectResponse
    {
        Gate::authorize('konfirmasi-relasi', $relasi);

        $this->relasiService->konfirmasi($relasi, auth()->user());

        return back()->with('status', 'Relasi akademik berhasil dikonfirmasi.');
    }

    /**
     * Dosen target menolak pengajuan relasi bimbingan dengan alasan wajib.
     */
    public function tolak(TolakRelasiRequest $request, RelasiAkademik $relasi): RedirectResponse
    {
        Gate::authorize('tolak-relasi', $relasi);

        $this->relasiService->tolak($relasi, $request->alasan_penolakan, auth()->user());

        return back()->with('status', 'Pengajuan relasi bimbingan berhasil ditolak.');
    }

    /**
     * Dosen atau Super Admin mengakhiri relasi akademik aktif dengan alasan wajib.
     */
    public function akhiri(AkhiriRelasiRequest $request, RelasiAkademik $relasi): RedirectResponse
    {
        Gate::authorize('akhiri-relasi', $relasi);

        $this->relasiService->akhiri($relasi, $request->alasan, auth()->user());

        return back()->with('status', 'Relasi akademik berhasil diakhiri.');
    }

    /**
     * Super Admin menetapkan atau mengubah relasi langsung (override) dengan alasan wajib.
     */
    public function override(OverrideRelasiRequest $request): RedirectResponse
    {
        Gate::authorize('override-relasi');

        $mahasiswa = User::findOrFail($request->mahasiswa_id);
        $dosen = User::findOrFail($request->dosen_id);

        $this->relasiService->override(
            mahasiswa: $mahasiswa,
            dosen: $dosen,
            jenis: $request->jenis,
            alasan: $request->alasan,
            pelaku: auth()->user()
        );

        return back()->with('status', 'Relasi akademik berhasil ditetapkan melalui override Super Admin.');
    }
}
