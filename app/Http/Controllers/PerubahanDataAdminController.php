<?php

namespace App\Http\Controllers;

use App\Enums\PeranKode;
use App\Enums\StatusPermohonanPerubahanData;
use App\Models\PermohonanPerubahanData;
use App\Models\User;
use App\Services\PerubahanDataService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PerubahanDataAdminController extends Controller
{
    public function __construct(protected PerubahanDataService $perubahanDataService) {}

    /**
     * Tampilkan antrean permohonan perubahan data yang dapat diputuskan pengguna saat ini.
     */
    public function index(Request $request): View
    {
        Gate::authorize('lihat-antrean-perubahan-data');

        $pengguna = $request->user();
        $statusFilter = (string) $request->input('status', StatusPermohonanPerubahanData::Menunggu->value);
        $cari = trim((string) $request->input('q', ''));

        $kueri = $this->kueriDapatDiputuskan($pengguna)
            ->with(['user.perans', 'items'])
            ->latest();

        if (StatusPermohonanPerubahanData::tryFrom($statusFilter)) {
            $kueri->where('status', $statusFilter);
        } else {
            $statusFilter = 'semua';
        }

        if ($cari !== '') {
            $kueri->whereHas('user', fn (Builder $q) => $q->where('nama', 'like', "%{$cari}%"));
        }

        $jumlahMenunggu = $this->kueriDapatDiputuskan($pengguna)->menunggu()->count();

        return view('dasbor.perubahan-data.index', [
            'daftarPermohonan' => $kueri->paginate(15)->withQueryString(),
            'statusFilter' => $statusFilter,
            'cari' => $cari,
            'jumlahMenunggu' => $jumlahMenunggu,
        ]);
    }

    /**
     * Tampilkan rincian permohonan, perbandingan data lama dan baru, serta bukti pendukung.
     */
    public function show(PermohonanPerubahanData $permohonan): View
    {
        Gate::authorize('putuskan-perubahan-data', $permohonan);

        $permohonan->load(['user.perans', 'user.profilMahasiswa', 'user.profilDosen', 'user.profilPejabat', 'items', 'bukti', 'pemutus']);

        return view('dasbor.perubahan-data.show', [
            'permohonan' => $permohonan,
            'jumlahPengajuanBerjalan' => $permohonan->masihMenunggu()
                ? $this->perubahanDataService->jumlahPengajuanBerjalan($permohonan)
                : 0,
        ]);
    }

    /**
     * Setujui permohonan dan terapkan perubahan data.
     */
    public function setujui(Request $request, PermohonanPerubahanData $permohonan): RedirectResponse
    {
        Gate::authorize('putuskan-perubahan-data', $permohonan);

        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:500'],
            'konfirmasi_peringatan' => ['nullable', 'boolean'],
        ]);

        $this->perubahanDataService->setujui(
            $permohonan,
            $request->user(),
            $validated['catatan'] ?? null,
            (bool) ($validated['konfirmasi_peringatan'] ?? false),
        );

        return redirect()->route('dasbor.perubahan-data')->with(
            'status',
            "Permohonan {$permohonan->user->nama} disetujui dan data identitas telah diperbarui."
        );
    }

    /**
     * Tolak permohonan dengan alasan wajib.
     */
    public function tolak(Request $request, PermohonanPerubahanData $permohonan): RedirectResponse
    {
        Gate::authorize('putuskan-perubahan-data', $permohonan);

        $validated = $request->validate([
            'catatan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'catatan.required' => 'Alasan penolakan wajib diisi.',
            'catatan.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $this->perubahanDataService->tolak($permohonan, $request->user(), $validated['catatan']);

        return redirect()->route('dasbor.perubahan-data')->with(
            'status',
            "Permohonan {$permohonan->user->nama} ditolak dengan alasan tercatat."
        );
    }

    /**
     * Kueri permohonan yang boleh dilihat dan diputuskan oleh pengguna.
     * Permohonan milik sendiri dan permohonan staf (Admin Fakultas/Super Admin) dikecualikan kecuali untuk Super Admin lain.
     *
     * @return Builder<PermohonanPerubahanData>
     */
    private function kueriDapatDiputuskan(User $pengguna): Builder
    {
        $kueri = PermohonanPerubahanData::query()->where('user_id', '!=', $pengguna->id);

        if (! $pengguna->punyaPeran(PeranKode::SuperAdmin)) {
            $kueri->whereDoesntHave('user.perans', fn (Builder $q) => $q->whereIn('kode', [
                PeranKode::SuperAdmin->value,
                PeranKode::AdminFakultas->value,
            ]));
        }

        return $kueri;
    }
}
