<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Http\Controllers\Controller;
use App\Models\CutiMahasiswa;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use App\Services\CutiMahasiswaService;
use App\Services\PembayaranLayananService;
use App\Services\PengajuanService;
use App\Services\PengaturanService;
use App\Support\MenuHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CutiAkademikController extends Controller
{
    public function __construct(
        protected CutiMahasiswaService $cutiMahasiswaService,
        protected PengajuanService $pengajuanService,
    ) {}

    /**
     * Daftar pencatatan cuti akademik mahasiswa lintas peran (Super Admin, Admin Fakultas, Dekan, Wakil Dekan).
     */
    public function index(Request $request): View
    {
        Gate::authorize('lihat-cuti-akademik');

        $bisaKelola = $request->user()?->can('kelola-cuti-akademik') ?? false;
        $peranAktif = MenuHelper::peranAktif();

        $query = CutiMahasiswa::query()
            ->with(['user.profilMahasiswa.prodi', 'pengajuan', 'dicatatOleh', 'berkasSk', 'tagihanMahasiswa.tagihan']);

        if ($request->filled('q')) {
            $cari = trim((string) $request->input('q'));
            $query->where(function (Builder $sub) use ($cari) {
                $sub->where('alasan', 'like', "%{$cari}%")
                    ->orWhere('tahun_akademik_mulai', 'like', "%{$cari}%")
                    ->orWhere('tahun_akademik_aktif', 'like', "%{$cari}%")
                    ->orWhereHas('user', function (Builder $userQuery) use ($cari) {
                        $userQuery->where('nama', 'like', "%{$cari}%")
                            ->orWhereHas('profilMahasiswa', fn (Builder $profil) => $profil->where('nim', 'like', "%{$cari}%"));
                    });
            });
        }

        if ($request->filled('prodi_id')) {
            $prodiId = (int) $request->input('prodi_id');
            $query->whereHas('user.profilMahasiswa', fn (Builder $profil) => $profil->where('prodi_id', $prodiId));
        }

        if ($request->filled('angkatan')) {
            $angkatan = trim((string) $request->input('angkatan'));
            $query->whereHas('user.profilMahasiswa', function (Builder $profil) use ($angkatan) {
                $this->terapkanFilterAngkatan($profil, $angkatan);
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

        $daftarProdi = Prodi::query()->orderBy('nama')->get(['id', 'kode', 'nama']);
        $daftarAngkatan = $this->daftarAngkatanTersedia();

        $periodeAktif = PeriodeAkademik::aktif();
        $semesterDefault = $this->cutiMahasiswaService->normalisasiSemester($periodeAktif?->semester)
            ?? ((now()->month >= 9 || now()->month <= 1) ? 'Ganjil' : 'Genap');
        $tahunMulaiDefault = $periodeAktif?->tahun_mulai
            ? (string) $periodeAktif->tahun_mulai
            : (string) now()->year;
        $perkiraanAktifDefault = $this->cutiMahasiswaService->hitungPerkiraanAktifKembali(
            $semesterDefault,
            $tahunMulaiDefault,
            1
        );

        $mahasiswaAwal = [];
        $totalMahasiswaTerdaftar = 0;

        if ($bisaKelola) {
            $queryDasarMahasiswa = User::query()
                ->whereHas('perans', fn (Builder $q) => $q->where('kode', PeranKode::Mahasiswa->value));

            $totalMahasiswaTerdaftar = (clone $queryDasarMahasiswa)->count();

            $koleksiAwal = (clone $queryDasarMahasiswa)
                ->with('profilMahasiswa.prodi')
                ->orderBy('nama')
                ->limit(100)
                ->get(['id', 'nama']);

            $userLamaId = old('user_id') ? (int) old('user_id') : null;
            if ($userLamaId && ! $koleksiAwal->contains('id', $userLamaId)) {
                $userLama = (clone $queryDasarMahasiswa)
                    ->with('profilMahasiswa.prodi')
                    ->whereKey($userLamaId)
                    ->first(['id', 'nama']);

                if ($userLama) {
                    $koleksiAwal->prepend($userLama);
                }
            }

            $mahasiswaAwal = $this->formatOpsiMahasiswa($koleksiAwal);
        }

        $ruteDetailPengajuan = match ($peranAktif) {
            PeranKode::Dekan->value => 'dasbor.dekan.persetujuan.show',
            PeranKode::WakilDekan->value => 'dasbor.wakil-dekan.persetujuan.show',
            default => 'dasbor.admin-fakultas.antrean.show',
        };

        $pengaturanService = app(PengaturanService::class);
        $biayaCutiPerProdi = collect($pengaturanService->daftarBiayaCutiPerProdi($daftarProdi))
            ->mapWithKeys(fn (array $item, string $prodiId): array => [$prodiId => (int) $item['nominal']])
            ->all();

        return view('dasbor.super-admin.cuti-akademik.index', [
            'daftar' => $daftar,
            'bisaKelola' => $bisaKelola,
            'namaPeranAktif' => MenuHelper::namaPeranAktif($peranAktif),
            'ruteDetailPengajuan' => $ruteDetailPengajuan,
            'daftarProdi' => $daftarProdi,
            'daftarAngkatan' => $daftarAngkatan,
            'mahasiswaAwal' => $mahasiswaAwal,
            'totalMahasiswaTerdaftar' => $totalMahasiswaTerdaftar,
            'periodeAktif' => $periodeAktif,
            'semesterDefault' => $semesterDefault,
            'tahunMulaiDefault' => $tahunMulaiDefault,
            'tahunAktifDefault' => (string) ($perkiraanAktifDefault['tahun_awal'] ?? $tahunMulaiDefault),
            'biayaCutiDefault' => $pengaturanService->biayaCuti(),
            'biayaCutiPerProdi' => $biayaCutiPerProdi,
            'totalBerlangsung' => CutiMahasiswa::query()
                ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
                ->where('status', CutiMahasiswa::STATUS_BERLANGSUNG)
                ->distinct('user_id')
                ->count('user_id'),
            'totalDicutikanKampus' => CutiMahasiswa::query()
                ->where('jenis', CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS)
                ->where('status', CutiMahasiswa::STATUS_BERLANGSUNG)
                ->distinct('user_id')
                ->count('user_id'),
            'totalSelesai' => CutiMahasiswa::query()
                ->where('status', CutiMahasiswa::STATUS_SELESAI)
                ->count(),
        ]);
    }

    /**
     * Endpoint AJAX pencarian mahasiswa untuk form pencatatan manual (Prodi, Angkatan/Tahun Masuk, Nama/NIM).
     */
    public function cariMahasiswa(Request $request): JsonResponse
    {
        Gate::authorize('kelola-cuti-akademik');

        $prodiId = $request->filled('prodi_id') ? (int) $request->input('prodi_id') : null;
        $angkatan = trim((string) $request->input('angkatan', ''));
        $cari = trim((string) $request->input('q', ''));
        $hanyaSedangCuti = $request->boolean('hanya_sedang_cuti');
        $limit = max(10, min(150, (int) $request->input('limit', 80)));

        $query = User::query()
            ->whereHas('perans', fn (Builder $q) => $q->where('kode', PeranKode::Mahasiswa->value))
            ->with('profilMahasiswa.prodi');

        if ($prodiId !== null && $prodiId > 0) {
            $query->whereHas('profilMahasiswa', fn (Builder $profil) => $profil->where('prodi_id', $prodiId));
        }

        if ($angkatan !== '') {
            $query->whereHas('profilMahasiswa', function (Builder $profil) use ($angkatan) {
                $this->terapkanFilterAngkatan($profil, $angkatan);
            });
        }

        if ($cari !== '') {
            $query->where(function (Builder $sub) use ($cari) {
                $sub->where('nama', 'like', "%{$cari}%")
                    ->orWhereHas('profilMahasiswa', function (Builder $profil) use ($cari) {
                        $profil->where('nim', 'like', "%{$cari}%")
                            ->orWhere('angkatan', 'like', "%{$cari}%");
                    });
            });
        }

        if ($hanyaSedangCuti) {
            $idsDariRegistry = CutiMahasiswa::query()
                ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
                ->where('status', CutiMahasiswa::STATUS_BERLANGSUNG)
                ->pluck('user_id');

            $pengajuanTersinkronIds = CutiMahasiswa::query()
                ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
                ->whereNotNull('pengajuan_id')
                ->pluck('pengajuan_id');

            $idsDariPengajuan = Pengajuan::query()
                ->whereIn('status', [StatusPengajuan::Disetujui, StatusPengajuan::Diterbitkan])
                ->whereHas('layanan', fn (Builder $l) => $l->where('kode', '10')->orWhere('slug', 'cuti-akademik'))
                ->when($pengajuanTersinkronIds->isNotEmpty(), fn (Builder $q) => $q->whereNotIn('id', $pengajuanTersinkronIds))
                ->pluck('user_id');

            $query->whereIn('id', $idsDariRegistry->merge($idsDariPengajuan)->unique());
        }

        $totalCocok = (clone $query)->count();
        $hasil = $query->orderBy('nama')->limit($limit)->get(['id', 'nama']);

        return response()->json([
            'total' => $totalCocok,
            'data' => $this->formatOpsiMahasiswa($hasil),
        ]);
    }

    /**
     * Simpan entri manual cuti / dicutikan kampus / aktif kembali (Super Admin, Admin Fakultas, Dekan).
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('kelola-cuti-akademik');

        $jenis = (string) $request->input('jenis', '');
        $adalahAktifKembali = $jenis === CutiMahasiswa::JENIS_AKTIF_KEMBALI;

        if ($request->filled('nominal_biaya_cuti')) {
            $request->merge([
                'nominal_biaya_cuti' => app(PembayaranLayananService::class)->normalisasiInputNominal($request->input('nominal_biaya_cuti')),
            ]);
        }

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'jenis' => ['required', Rule::in([
                CutiMahasiswa::JENIS_CUTI_MANDIRI,
                CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS,
                CutiMahasiswa::JENIS_AKTIF_KEMBALI,
            ])],
            'semester_mulai' => [$adalahAktifKembali ? 'nullable' : 'required', Rule::in(['Ganjil', 'Genap'])],
            'tahun_akademik_mulai' => [$adalahAktifKembali ? 'nullable' : 'required', 'string', 'max:20'],
            'durasi_semester' => [$adalahAktifKembali ? 'nullable' : 'required', 'integer', 'in:1,2'],
            'tahun_akademik_aktif' => [$adalahAktifKembali ? 'required' : 'nullable', 'string', 'max:20'],
            'nominal_biaya_cuti' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'berkas_sk' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'alasan' => ['nullable', 'string', 'max:1000'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'user_id.required' => 'Mahasiswa wajib dipilih.',
            'user_id.exists' => 'Mahasiswa yang dipilih tidak ditemukan.',
            'jenis.required' => 'Jenis pencatatan wajib dipilih.',
            'jenis.in' => 'Jenis pencatatan tidak valid.',
            'semester_mulai.required' => 'Semester mulai wajib dipilih.',
            'semester_mulai.in' => 'Semester mulai harus Ganjil atau Genap.',
            'tahun_akademik_mulai.required' => 'Tahun akademik mulai wajib diisi.',
            'durasi_semester.required' => 'Durasi cuti wajib dipilih.',
            'durasi_semester.in' => 'Durasi cuti dibatasi 1 atau 2 semester.',
            'tahun_akademik_aktif.required' => 'Tahun akademik aktif kembali wajib diisi.',
            'nominal_biaya_cuti.integer' => 'Nominal biaya cuti harus berupa angka bulat dalam Rupiah.',
            'nominal_biaya_cuti.min' => 'Nominal biaya cuti minimal Rp 1.',
            'berkas_sk.mimes' => 'Berkas SK cuti harus berformat PDF, JPG, atau PNG.',
            'berkas_sk.max' => 'Ukuran berkas SK cuti maksimal 2 MB.',
        ]);

        $mahasiswaSah = User::query()
            ->whereKey((int) $validated['user_id'])
            ->whereHas('perans', fn (Builder $q) => $q->where('kode', PeranKode::Mahasiswa->value))
            ->exists();

        if (! $mahasiswaSah) {
            throw ValidationException::withMessages([
                'user_id' => 'Akun yang dipilih bukan akun mahasiswa.',
            ]);
        }

        $galatTahun = [];
        $tahunMulaiNormal = null;
        $tahunAktifNormal = null;

        if (! $adalahAktifKembali && filled($validated['tahun_akademik_mulai'] ?? null)) {
            $tahunMulaiNormal = $this->pengajuanService->normalisasiTahunAkademikCuti($validated['tahun_akademik_mulai']);
            if ($tahunMulaiNormal === null) {
                $galatTahun['tahun_akademik_mulai'] = 'Tahun akademik mulai harus berupa 4 digit tahun atau format YYYY/YYYY yang berurutan (contoh: 2026/2027).';
            }
        }

        if (filled($validated['tahun_akademik_aktif'] ?? null)) {
            $tahunAktifNormal = $this->pengajuanService->normalisasiTahunAkademikCuti($validated['tahun_akademik_aktif']);
            if ($tahunAktifNormal === null) {
                $galatTahun['tahun_akademik_aktif'] = 'Tahun akademik aktif kembali harus berupa 4 digit tahun atau format YYYY/YYYY yang berurutan (contoh: 2026/2027).';
            }
        }

        if ($galatTahun !== []) {
            throw ValidationException::withMessages($galatTahun);
        }

        $payload = [
            'user_id' => (int) $validated['user_id'],
            'jenis' => $validated['jenis'],
            'semester_mulai' => $adalahAktifKembali ? null : ($validated['semester_mulai'] ?? null),
            'tahun_akademik_mulai' => $adalahAktifKembali ? null : $tahunMulaiNormal,
            'durasi_semester' => $adalahAktifKembali ? 1 : (int) ($validated['durasi_semester'] ?? 1),
            'tahun_akademik_aktif' => $tahunAktifNormal,
            'nominal_biaya_cuti' => $validated['nominal_biaya_cuti'] ?? null,
            'berkas_sk' => $request->file('berkas_sk'),
            'alasan' => $validated['alasan'] ?? null,
            'catatan' => $validated['catatan'] ?? null,
        ];

        $catatan = $this->cutiMahasiswaService->catatManual($payload, $request->user());
        $pesanTambahan = $catatan->tagihan_mahasiswa_id !== null
            ? ' Tagihan biaya registrasi cuti otomatis diterbitkan ke mahasiswa.'
            : '';

        return back()->with('status', 'Pencatatan '.$catatan->labelJenis().' berhasil disimpan.'.$pesanTambahan);
    }

    /**
     * Terapkan filter angkatan/tahun masuk pada query profil mahasiswa (termasuk fallback 2 digit awal NIM).
     */
    protected function terapkanFilterAngkatan(Builder $profil, string $angkatan): void
    {
        $duaDigit = preg_match('/^20(\d{2})$/', $angkatan, $cocok) ? $cocok[1] : null;

        $profil->where(function (Builder $sub) use ($angkatan, $duaDigit) {
            $sub->where('angkatan', $angkatan);

            if ($duaDigit !== null) {
                $sub->orWhere(function (Builder $nimSub) use ($duaDigit) {
                    $nimSub->where(function (Builder $kosong) {
                        $kosong->whereNull('angkatan')->orWhere('angkatan', '');
                    })->where('nim', 'like', $duaDigit.'%');
                });
            }
        });
    }

    /**
     * Gabungkan daftar tahun angkatan dari basis data dengan rentang angkatan dinamis sistem.
     *
     * @return list<string>
     */
    protected function daftarAngkatanTersedia(): array
    {
        $dariDb = ProfilMahasiswa::query()
            ->whereNotNull('angkatan')
            ->where('angkatan', '!=', '')
            ->distinct()
            ->pluck('angkatan')
            ->map(fn ($tahun) => trim((string) $tahun))
            ->filter(fn ($tahun) => preg_match('/^\d{4}$/', $tahun) === 1);

        $dariSistem = collect(ProfilMahasiswa::daftarAngkatanTersedia())
            ->map(fn (int $tahun) => (string) $tahun);

        return $dariDb
            ->merge($dariSistem)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    /**
     * Format daftar mahasiswa beserta status cuti berlangsungnya (tanpa N+1).
     *
     * @param  Collection<int, User>  $users
     * @return list<array<string, mixed>>
     */
    protected function formatOpsiMahasiswa(Collection $users): array
    {
        if ($users->isEmpty()) {
            return [];
        }

        $cutiAktifPerUser = CutiMahasiswa::query()
            ->with('pengajuan:id,nomor_tiket')
            ->whereIn('user_id', $users->pluck('id'))
            ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
            ->where('status', CutiMahasiswa::STATUS_BERLANGSUNG)
            ->orderByDesc('id')
            ->get()
            ->unique('user_id')
            ->keyBy('user_id');

        $userIds = $users->pluck('id')->all();
        $pengajuanTersinkronIds = CutiMahasiswa::query()
            ->whereIn('user_id', $userIds)
            ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
            ->whereNotNull('pengajuan_id')
            ->pluck('pengajuan_id')
            ->all();

        $pengajuanCutiAktifPerUser = Pengajuan::query()
            ->whereIn('user_id', $userIds)
            ->whereIn('status', [StatusPengajuan::Disetujui, StatusPengajuan::Diterbitkan])
            ->whereHas('layanan', fn (Builder $l) => $l->where('kode', '10')->orWhere('slug', 'cuti-akademik'))
            ->when($pengajuanTersinkronIds !== [], fn (Builder $q) => $q->whereNotIn('id', $pengajuanTersinkronIds))
            ->orderByDesc('disetujui_pada')
            ->get()
            ->unique('user_id')
            ->keyBy('user_id');

        return $users->map(function (User $mhs) use ($cutiAktifPerUser, $pengajuanCutiAktifPerUser): array {
            $profil = $mhs->profilMahasiswa;
            $nim = $profil?->nim;
            $angkatan = filled($profil?->angkatan)
                ? (string) $profil->angkatan
                : ProfilMahasiswa::angkatanDariNim($nim);
            $cutiAktif = $cutiAktifPerUser->get($mhs->id);
            $pengajuanAktif = $cutiAktif === null ? $pengajuanCutiAktifPerUser->get($mhs->id) : null;
            $sedangCuti = $cutiAktif !== null || $pengajuanAktif !== null;

            $infoCuti = null;
            if ($cutiAktif !== null) {
                $infoCuti = [
                    'jenis_label' => $cutiAktif->labelJenis(),
                    'semester_mulai' => $cutiAktif->semester_mulai,
                    'tahun_akademik_mulai' => $cutiAktif->tahun_akademik_mulai,
                    'durasi_semester' => $cutiAktif->durasi_semester,
                    'nomor_tiket' => $cutiAktif->pengajuan?->nomor_tiket,
                ];
            } elseif ($pengajuanAktif !== null) {
                $dataForm = is_array($pengajuanAktif->snapshot_data['data_form'] ?? null)
                    ? $pengajuanAktif->snapshot_data['data_form']
                    : [];
                $infoCuti = [
                    'jenis_label' => 'Cuti Mandiri',
                    'semester_mulai' => $dataForm['semester_mulai'] ?? null,
                    'tahun_akademik_mulai' => $dataForm['tahun_akademik_mulai'] ?? null,
                    'durasi_semester' => $this->pengajuanService->parseDurasiSemesterCuti($dataForm['durasi_semester'] ?? '1 Semester'),
                    'nomor_tiket' => $pengajuanAktif->nomor_tiket,
                ];
            }

            return [
                'id' => $mhs->id,
                'nama' => $mhs->name,
                'nim' => $nim,
                'prodi_id' => $profil?->prodi_id,
                'prodi_nama' => $profil?->prodi?->nama,
                'angkatan' => $angkatan,
                'sedang_cuti' => $sedangCuti,
                'info_cuti' => $infoCuti,
            ];
        })->values()->all();
    }
}
