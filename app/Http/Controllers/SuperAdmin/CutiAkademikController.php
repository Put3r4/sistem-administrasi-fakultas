<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\PeranKode;
use App\Http\Controllers\Controller;
use App\Models\CutiMahasiswa;
use App\Models\User;
use App\Services\CutiMahasiswaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CutiAkademikController extends Controller
{
    public function __construct(
        protected CutiMahasiswaService $cutiMahasiswaService,
    ) {}

    /**
     * Daftar pencatatan cuti akademik mahasiswa.
     */
    public function index(Request $request): View
    {
        $this->otorisasi();

        $query = CutiMahasiswa::query()
            ->with(['user.profilMahasiswa.prodi', 'pengajuan', 'dicatatOleh']);

        if ($request->filled('q')) {
            $cari = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($cari) {
                $sub->where('alasan', 'like', "%{$cari}%")
                    ->orWhere('tahun_akademik_mulai', 'like', "%{$cari}%")
                    ->orWhereHas('user', function ($userQuery) use ($cari) {
                        $userQuery->where('name', 'like', "%{$cari}%")
                            ->orWhereHas('profilMahasiswa', fn ($profil) => $profil->where('nim', 'like', "%{$cari}%"));
                    });
            });
        }

        if ($request->filled('jenis')) {
            $query->where('jenis', (string) $request->input('jenis'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        $daftar = $query
            ->orderByDesc('dimulai_pada')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $mahasiswaOpsi = User::query()
            ->whereHas('perans', fn ($q) => $q->where('kode', PeranKode::Mahasiswa->value))
            ->with('profilMahasiswa')
            ->orderBy('name')
            ->limit(300)
            ->get(['id', 'name']);

        return view('dasbor.super-admin.cuti-akademik.index', [
            'daftar' => $daftar,
            'mahasiswaOpsi' => $mahasiswaOpsi,
            'totalBerlangsung' => CutiMahasiswa::query()
                ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
                ->where('status', CutiMahasiswa::STATUS_BERLANGSUNG)
                ->count(),
            'totalSelesai' => CutiMahasiswa::query()->where('status', CutiMahasiswa::STATUS_SELESAI)->count(),
        ]);
    }

    /**
     * Simpan entri manual cuti / dicutikan kampus / aktif kembali.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->otorisasi();

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'jenis' => ['required', Rule::in([
                CutiMahasiswa::JENIS_CUTI_MANDIRI,
                CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS,
                CutiMahasiswa::JENIS_AKTIF_KEMBALI,
            ])],
            'semester_mulai' => ['nullable', 'string', 'max:40'],
            'tahun_akademik_mulai' => ['nullable', 'string', 'max:20'],
            'durasi_semester' => ['nullable', 'integer', 'min:1', 'max:4'],
            'tahun_akademik_aktif' => ['nullable', 'string', 'max:20'],
            'alasan' => ['nullable', 'string', 'max:1000'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'user_id.required' => 'Mahasiswa wajib dipilih.',
            'jenis.required' => 'Jenis pencatatan wajib dipilih.',
        ]);

        $catatan = $this->cutiMahasiswaService->catatManual($validated, $request->user());

        return back()->with('status', 'Pencatatan '.$catatan->labelJenis().' berhasil disimpan.');
    }

    /**
     * Pastikan hanya Super Admin yang mengakses menu registry cuti.
     */
    protected function otorisasi(): void
    {
        $pengguna = auth()->user();
        abort_unless($pengguna !== null, 403);
        abort_unless(
            $pengguna->punyaPeran(PeranKode::SuperAdmin),
            403,
            'Menu Cuti Akademik hanya untuk Super Admin.'
        );
    }
}
