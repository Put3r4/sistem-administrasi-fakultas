<?php

namespace App\Http\Controllers;

use App\Enums\KategoriTagihan;
use App\Enums\StatusTagihanMahasiswa;
use App\Http\Requests\Tagihan\BukaAksesTagihanRequest;
use App\Http\Requests\Tagihan\SimpanTagihanRequest;
use App\Http\Requests\Tagihan\TambahPenerimaTagihanRequest;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\Tagihan;
use App\Models\TagihanMahasiswa;
use App\Services\PembayaranEksporService;
use App\Services\PembayaranLayananService;
use App\Services\PengaturanService;
use App\Services\TagihanEksporService;
use App\Services\TagihanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TagihanAdminController extends Controller
{
    public function __construct(
        protected TagihanService $tagihanService,
        protected PengaturanService $pengaturanService,
        protected PembayaranLayananService $pembayaranLayananService,
    ) {}

    /**
     * Tampilkan halaman Ringkasan Statistik dan Daftar Tagihan (Admin Fakultas, Super Admin, Dekan, Wakil Dekan).
     */
    public function index(Request $request): View
    {
        Gate::authorize('lihat-rekap-tagihan');

        $this->tagihanService->tutupTagihanKedaluwarsa();

        $filter = [
            'kategori' => $request->input('kategori', 'semua'),
            'periode_id' => $request->input('periode_id', 'semua'),
            'tagihan_id' => $request->input('tagihan_id'),
            'prodi_id' => $request->input('prodi_id', 'semua'),
            'angkatan' => $request->input('angkatan', 'semua'),
        ];

        $tab = $request->input('tab', 'ringkasan');
        if (! in_array($tab, ['ringkasan', 'daftar', 'pembayaran'], true)) {
            $tab = 'ringkasan';
        }

        $statistik = $this->tagihanService->hitungStatistik($filter);

        // Rekapan Pembayaran Layanan (Cuti, Remedial & Yudisium) agar seluruh pembayaran & kwitansi mahasiswa terangkum di menu Tagihan
        $layananFilter = (string) $request->input('layanan', 'semua');
        if (! in_array($layananFilter, ['semua', 'cuti', 'remedial', 'yudisium', 'aktif_kembali'], true)) {
            $layananFilter = 'semua';
        }
        $statusBayarLayananFilter = (string) $request->input('status_bayar', 'semua');
        if (! in_array($statusBayarLayananFilter, ['semua', 'lunas', 'menunggu', 'ditolak', 'piutang'], true)) {
            $statusBayarLayananFilter = 'semua';
        }
        $tanggalMulai = trim((string) $request->input('tanggal_mulai', ''));
        $tanggalSelesai = trim((string) $request->input('tanggal_selesai', ''));

        $queryLayananBayar = $this->pembayaranLayananService->queryDasar();
        $this->pembayaranLayananService->terapkanFilter($queryLayananBayar, [
            'q' => (string) $request->input('q', ''),
            'layanan' => $layananFilter,
            'status' => $statusBayarLayananFilter,
            'periode_id' => $filter['periode_id'],
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
        ]);

        if ($filter['prodi_id'] !== 'semua' && filled($filter['prodi_id'])) {
            $prodiIdFilter = (int) $filter['prodi_id'];
            $queryLayananBayar->whereHas('user.profilMahasiswa', fn ($q) => $q->where('prodi_id', $prodiIdFilter));
        }
        if ($filter['angkatan'] !== 'semua' && filled($filter['angkatan'])) {
            $angkatanFilter = (string) $filter['angkatan'];
            $queryLayananBayar->whereHas('user.profilMahasiswa', fn ($q) => $q->where('angkatan', $angkatanFilter));
        }

        $semuaLayananTersaring = (clone $queryLayananBayar)->get();
        $piutangLayanan = $this->pembayaranLayananService->hitungPiutangLayanan($semuaLayananTersaring);
        $lunasLayanan = $semuaLayananTersaring->filter(
            fn ($p): bool => $this->pembayaranLayananService->statusBayar($p) === 'lunas'
        );
        $rekapPembayaranLayanan = [
            'total_count' => $semuaLayananTersaring->count(),
            'lunas_count' => $lunasLayanan->count(),
            'menunggu_count' => $piutangLayanan['menunggu_count'],
            'ditolak_count' => $piutangLayanan['ditolak_count'],
            'dana_masuk' => (int) $lunasLayanan->sum(fn ($p): int => $this->pembayaranLayananService->nominalPembayaran($p)),
            'piutang_nominal' => $piutangLayanan['nominal'],
        ];

        $daftarPembayaranLayanan = $queryLayananBayar->latest()->paginate(15, ['*'], 'hal_layanan')->withQueryString();

        $daftarKwitansiTagihan = TagihanMahasiswa::query()
            ->with(['tagihan.periode', 'tagihanProdi.prodi', 'user.profilMahasiswa.prodi', 'dokumen'])
            ->where('status', '!=', StatusTagihanMahasiswa::Dibatalkan->value)
            ->when($filter['kategori'] !== 'semua' && filled($filter['kategori']), fn ($q) => $q->whereHas('tagihan', fn ($tq) => $tq->where('kategori', $filter['kategori'])))
            ->when($filter['periode_id'] !== 'semua' && filled($filter['periode_id']), fn ($q) => $q->whereHas('tagihan', fn ($tq) => $tq->where('periode_akademik_id', (int) $filter['periode_id'])))
            ->when($filter['prodi_id'] !== 'semua' && filled($filter['prodi_id']), fn ($q) => $q->whereHas('tagihanProdi', fn ($tp) => $tp->where('prodi_id', (int) $filter['prodi_id'])))
            ->when($filter['angkatan'] !== 'semua' && filled($filter['angkatan']), fn ($q) => $q->whereHas('user.profilMahasiswa', fn ($m) => $m->where('angkatan', (string) $filter['angkatan'])))
            ->when($request->filled('q'), function ($q) use ($request): void {
                $cari = trim((string) $request->input('q'));
                $q->whereHas('user', function ($u) use ($cari): void {
                    $u->where('nama', 'like', "%{$cari}%")
                        ->orWhereHas('profilMahasiswa', fn ($m) => $m->where('nim', 'like', "%{$cari}%"));
                });
            })
            ->orderByDesc('diverifikasi_pada')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'hal_tagihan_rekap')
            ->withQueryString();

        $queryDaftar = Tagihan::query()
            ->with(['periode', 'tagihanProdi.prodi', 'dibuatOleh'])
            ->withCount([
                'tagihanMahasiswa as total_penerima_count' => fn ($q) => $q->where('status', '!=', StatusTagihanMahasiswa::Dibatalkan->value),
                'tagihanMahasiswa as lunas_count' => fn ($q) => $q->where('status', StatusTagihanMahasiswa::Lunas->value),
                'tagihanMahasiswa as antrean_count' => fn ($q) => $q->where('status', StatusTagihanMahasiswa::MenungguVerifikasi->value),
                'tagihanMahasiswa as tidak_bayar_count' => fn ($q) => $q->where('status', StatusTagihanMahasiswa::TidakBayar->value),
            ])
            ->withSum([
                'tagihanMahasiswa as total_dana_lunas' => fn ($q) => $q->where('status', StatusTagihanMahasiswa::Lunas->value),
            ], 'nominal_total');

        if ($filter['kategori'] !== 'semua' && filled($filter['kategori'])) {
            $queryDaftar->where('kategori', $filter['kategori']);
        }
        if ($filter['periode_id'] !== 'semua' && filled($filter['periode_id'])) {
            $queryDaftar->where('periode_akademik_id', (int) $filter['periode_id']);
        }
        if ($request->filled('status') && $request->input('status') !== 'semua') {
            $queryDaftar->where('status', $request->input('status'));
        }
        if ($request->filled('q')) {
            $cari = trim((string) $request->input('q'));
            $queryDaftar->where('judul', 'like', "%{$cari}%");
        }

        $daftarTagihan = $queryDaftar->latest('id')->paginate(12)->withQueryString();

        $daftarPeriode = PeriodeAkademik::query()->orderByDesc('tahun_mulai')->orderByDesc('id')->get();
        $daftarTahunAkademik = $daftarPeriode
            ->map(fn (PeriodeAkademik $p): string => "{$p->tahun_mulai}/{$p->tahun_selesai}")
            ->filter(fn (string $v): bool => $v !== '/')
            ->unique()
            ->values();
        $daftarProdi = Prodi::query()->orderBy('nama')->get();
        $daftarAngkatan = ProfilMahasiswa::query()->select('angkatan')->distinct()->orderByDesc('angkatan')->pluck('angkatan');
        $pilihanTagihan = Tagihan::query()->select('id', 'judul', 'kategori')->latest('id')->get();

        return view('dasbor.tagihan.index', [
            'tab' => $tab,
            'filter' => $filter,
            'statistik' => $statistik,
            'rekapPembayaranLayanan' => $rekapPembayaranLayanan,
            'daftarPembayaranLayanan' => $daftarPembayaranLayanan,
            'daftarKwitansiTagihan' => $daftarKwitansiTagihan,
            'pembayaranLayananService' => $this->pembayaranLayananService,
            'layananFilter' => $layananFilter,
            'statusBayarLayananFilter' => $statusBayarLayananFilter,
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'daftarTagihan' => $daftarTagihan,
            'daftarPeriode' => $daftarPeriode,
            'daftarTahunAkademik' => $daftarTahunAkademik,
            'daftarProdi' => $daftarProdi,
            'daftarAngkatan' => $daftarAngkatan,
            'pilihanTagihan' => $pilihanTagihan,
            'bisaKelola' => Gate::allows('kelola-tagihan'),
        ]);
    }

    /**
     * Unduh rekapitulasi pembayaran terpadu (Tagihan + Layanan Administrasi) dalam format Excel (.xlsx)
     * dengan filter kategori, tahun ajaran/periode, rentang tanggal, dan status.
     */
    public function eksporPembayaranTerpadu(Request $request, PembayaranEksporService $eksporService): Response
    {
        Gate::authorize('lihat-rekap-tagihan');

        $scopeInput = (string) ($request->input('scope') ?? $request->input('kategori') ?? PembayaranEksporService::SCOPE_SEMUA);
        $scopeValid = [
            PembayaranEksporService::SCOPE_SEMUA,
            PembayaranEksporService::SCOPE_LAYANAN,
            PembayaranEksporService::SCOPE_CUTI,
            PembayaranEksporService::SCOPE_AKTIF_KEMBALI,
            PembayaranEksporService::SCOPE_REMEDIAL,
            PembayaranEksporService::SCOPE_YUDISIUM,
            PembayaranEksporService::SCOPE_TAGIHAN,
            PembayaranEksporService::SCOPE_PRAKTIKUM,
            PembayaranEksporService::SCOPE_SKRIPSI,
            PembayaranEksporService::SCOPE_TAGIHAN_CUTI,
        ];
        $scope = in_array($scopeInput, $scopeValid, true)
            ? $scopeInput
            : PembayaranEksporService::SCOPE_SEMUA;

        $binary = $eksporService->eksporXlsx(
            user: $request->user(),
            scope: $scope,
            filter: [
                'q' => $request->input('q'),
                'status' => $request->input('status', 'semua'),
                'layanan' => $request->input('layanan', 'semua'),
                'periode_id' => $request->input('periode_id', 'semua'),
                'tahun_akademik' => $request->input('tahun_akademik', 'semua'),
                'tanggal_mulai' => $request->input('tanggal_mulai'),
                'tanggal_selesai' => $request->input('tanggal_selesai'),
            ],
        );

        $namaFile = 'rekap-pembayaran-terpadu-'.$scope.'-'.now('Asia/Makassar')->format('Ymd-His').'.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$namaFile.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Unduh rekapitulasi tagihan dalam format Excel (.xlsx) untuk Praktikum, Skripsi, atau Keduanya.
     */
    public function ekspor(Request $request, TagihanEksporService $eksporService): Response
    {
        Gate::authorize('lihat-rekap-tagihan');

        $kategori = (string) $request->input('kategori', 'keduanya');
        $kategoriNormal = in_array($kategori, ['praktikum', 'skripsi', 'keduanya'], true)
            ? $kategori
            : 'keduanya';

        $binary = $eksporService->eksporXlsx(
            user: $request->user(),
            kategori: $kategoriNormal,
            filter: [
                'periode_id' => $request->input('periode_id'),
                'prodi_id' => $request->input('prodi_id'),
                'angkatan' => $request->input('angkatan'),
                'status' => $request->input('status'),
                'tagihan_id' => $request->input('tagihan_id'),
            ],
        );

        $namaFile = 'rekap-tagihan-'.$kategoriNormal.'-'.now('Asia/Makassar')->format('Ymd-His').'.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$namaFile.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Tampilkan formulir bertahap pembuatan tagihan baru (Praktikum / Skripsi).
     */
    public function create(): View
    {
        Gate::authorize('kelola-tagihan');

        $daftarProdi = Prodi::query()
            ->with([
                'rekeningTagihan' => fn ($q) => $q->where('aktif', true),
                'masterItemTagihan' => fn ($q) => $q->where('aktif', true)->orderBy('urutan')->orderBy('nama_item'),
            ])
            ->orderBy('nama')
            ->get();

        $daftarPeriode = PeriodeAkademik::query()->orderByDesc('is_active')->orderByDesc('tahun_mulai')->orderByDesc('id')->get();
        $angkatanPerProdi = $this->tagihanService->daftarAngkatanAktifPerProdi(
            $daftarProdi->pluck('id')->all()
        );
        $daftarAngkatan = collect($angkatanPerProdi)
            ->flatten()
            ->map(fn ($angkatan): string => trim((string) $angkatan))
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $rekeningFakultas = $this->pengaturanService->rekeningFakultas();
        $biayaSkripsiDefault = $this->pengaturanService->biayaSkripsiDefault();

        return view('dasbor.tagihan.buat', [
            'daftarProdi' => $daftarProdi,
            'daftarPeriode' => $daftarPeriode,
            'daftarAngkatan' => $daftarAngkatan,
            'angkatanPerProdi' => $angkatanPerProdi,
            'rekeningFakultas' => $rekeningFakultas,
            'biayaSkripsiDefault' => $biayaSkripsiDefault,
            'daftarKategori' => KategoriTagihan::cases(),
        ]);
    }

    /**
     * Endpoint JSON pratinjau penerima (filter prodi -> angkatan -> individual/pengecualian).
     */
    public function pratinjauPenerima(Request $request): JsonResponse
    {
        Gate::authorize('kelola-tagihan');

        $pratinjau = $this->tagihanService->pratinjauPenerima(
            prodiIds: (array) $request->input('prodi_ids', []),
            angkatanList: (array) $request->input('angkatan', []),
            tambahanIds: (array) $request->input('tambahan_user_ids', []),
            kecualikanIds: (array) $request->input('dikecualikan_user_ids', []),
        );

        return response()->json($pratinjau);
    }

    /**
     * Endpoint JSON pencarian mahasiswa aktif berdasarkan NIM/nama untuk penambahan individual.
     */
    public function cariMahasiswa(Request $request): JsonResponse
    {
        Gate::authorize('kelola-tagihan');

        $mahasiswa = $this->tagihanService->cariMahasiswaAktif(
            prodiIds: (array) $request->input('prodi_ids', []),
            kataKunci: (string) $request->input('q', ''),
            kecualikanIds: (array) $request->input('kecualikan_ids', []),
        );

        return response()->json([
            'data' => $mahasiswa->map(fn ($user): array => [
                'id' => $user->id,
                'nama' => $user->nama,
                'nim' => $user->profilMahasiswa?->nim ?? '-',
                'prodi_id' => $user->profilMahasiswa?->prodi_id,
                'prodi_nama' => $user->profilMahasiswa?->prodi?->nama ?? '-',
                'angkatan' => $user->profilMahasiswa?->angkatan ?? '-',
            ])->values(),
        ]);
    }

    /**
     * Simpan tagihan baru dan terbitkan ke mahasiswa penerima.
     */
    public function store(SimpanTagihanRequest $request): RedirectResponse
    {
        $tagihan = $this->tagihanService->buatTagihan($request->validated(), $request->user());

        return redirect()
            ->route('dasbor.tagihan.show', $tagihan)
            ->with('status', 'Tagihan berhasil diterbitkan dan notifikasi dikirim ke mahasiswa penerima.');
    }

    /**
     * Tampilkan detail tagihan, rincian rekening prodi, dan daftar penerima mahasiswa.
     */
    public function show(Request $request, Tagihan $tagihan): View
    {
        Gate::authorize('lihat-rekap-tagihan');

        $this->tagihanService->tutupTagihanKedaluwarsa(hanyaTagihan: $tagihan);

        $tagihan->load(['periode', 'tagihanProdi.prodi', 'tagihanProdi.items', 'dibuatOleh', 'ditutupOleh']);

        $query = TagihanMahasiswa::query()
            ->where('tagihan_id', $tagihan->id)
            ->with(['user.profilMahasiswa.prodi', 'tagihanProdi.prodi', 'dokumen']);

        if ($request->filled('status') && $request->input('status') !== 'semua') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('prodi_id') && $request->input('prodi_id') !== 'semua') {
            $prodiId = (int) $request->input('prodi_id');
            $query->whereHas('tagihanProdi', fn ($q) => $q->where('prodi_id', $prodiId));
        }

        if ($request->filled('angkatan') && $request->input('angkatan') !== 'semua') {
            $angkatan = (string) $request->input('angkatan');
            $query->whereHas('user.profilMahasiswa', fn ($q) => $q->where('angkatan', $angkatan));
        }

        if ($request->filled('q')) {
            $cari = trim((string) $request->input('q'));
            $query->whereHas('user', function ($u) use ($cari): void {
                $u->where('nama', 'like', "%{$cari}%")
                    ->orWhereHas('profilMahasiswa', fn ($m) => $m->where('nim', 'like', "%{$cari}%"));
            });
        }

        $penerima = $query->orderByRaw("CASE WHEN status = 'menunggu_verifikasi' THEN 0 WHEN status = 'tidak_bayar' THEN 1 WHEN status = 'perlu_revisi' THEN 2 WHEN status = 'belum_lunas' THEN 3 WHEN status = 'lunas' THEN 4 ELSE 5 END")
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $statistik = $this->tagihanService->hitungStatistik(['tagihan_id' => $tagihan->id]);
        $daftarAngkatan = ProfilMahasiswa::query()->select('angkatan')->distinct()->orderByDesc('angkatan')->pluck('angkatan');

        return view('dasbor.tagihan.show', [
            'tagihan' => $tagihan,
            'penerima' => $penerima,
            'statistik' => $statistik,
            'daftarAngkatan' => $daftarAngkatan,
            'daftarStatus' => StatusTagihanMahasiswa::cases(),
            'bisaKelola' => Gate::allows('kelola-tagihan'),
        ]);
    }

    /**
     * Perbarui detail tagihan induk dan rekening Praktikum per prodi.
     */
    public function update(Request $request, Tagihan $tagihan): RedirectResponse
    {
        Gate::authorize('kelola-tagihan');

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'batas_bayar' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'rekening_prodi' => ['nullable', 'array'],
            'rekening_prodi.*.nama_bank' => ['sometimes', 'required', 'string', 'max:80'],
            'rekening_prodi.*.nomor_rekening' => ['sometimes', 'required', 'string', 'max:50'],
            'rekening_prodi.*.atas_nama_rekening' => ['sometimes', 'required', 'string', 'max:150'],
            'rekening_prodi.*.catatan_pembayaran' => ['nullable', 'string', 'max:500'],
        ], [
            'judul.required' => 'Judul tagihan wajib diisi.',
        ]);

        $this->tagihanService->perbaruiTagihan($tagihan, $validated, $request->user());

        return back()->with('status', 'Informasi tagihan berhasil diperbarui.');
    }

    /**
     * Tutup tagihan induk secara manual.
     */
    public function tutup(Request $request, Tagihan $tagihan): RedirectResponse
    {
        Gate::authorize('kelola-tagihan');

        $this->tagihanService->tutupTagihan($tagihan, $request->user());

        return back()->with('status', 'Tagihan telah ditutup.');
    }

    /**
     * Tambahkan penerima susulan ke tagihan aktif.
     */
    public function tambahPenerima(TambahPenerimaTagihanRequest $request, Tagihan $tagihan): RedirectResponse
    {
        $jumlah = $this->tagihanService->tambahPenerima(
            tagihan: $tagihan,
            angkatanList: (array) $request->input('angkatan', []),
            tambahanIds: (array) $request->input('tambahan_user_ids', []),
            admin: $request->user(),
        );

        return back()->with('status', $jumlah > 0
            ? "{$jumlah} mahasiswa susulan berhasil ditambahkan ke tagihan."
            : 'Tidak ada mahasiswa baru yang ditambahkan (sudah terdaftar atau tidak memenuhi filter prodi aktif).');
    }

    /**
     * Buka kembali akses bayar untuk mahasiswa berstatus Tidak Bayar (satuan atau batch).
     */
    public function bukaAkses(BukaAksesTagihanRequest $request, Tagihan $tagihan): RedirectResponse
    {
        $jumlah = $this->tagihanService->bukaAksesBayar(
            uuidsAtauIds: (array) $request->input('penerima_ids', []),
            batasBayarKhusus: $request->input('batas_bayar_khusus'),
            alasan: (string) $request->input('alasan'),
            admin: $request->user(),
            tagihan: $tagihan,
        );

        return back()->with('status', "Akses pembayaran berhasil dibuka kembali untuk {$jumlah} mahasiswa.");
    }

    /**
     * Sesuaikan daftar item untuk satu mahasiswa tertentu.
     */
    public function updateItemMahasiswa(Request $request, Tagihan $tagihan, TagihanMahasiswa $tagihanMahasiswa): RedirectResponse
    {
        Gate::authorize('kelola-tagihan');

        if ((int) $tagihanMahasiswa->tagihan_id !== (int) $tagihan->id) {
            abort(404);
        }

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.nama_item' => ['required', 'string', 'max:150'],
            'items.*.nominal' => ['required', 'integer', 'min:1'],
        ]);

        $this->tagihanService->sesuaikanItemMahasiswa($tagihanMahasiswa, $validated['items'], $request->user());

        return back()->with('status', 'Rincian item tagihan mahasiswa berhasil disesuaikan.');
    }

    /**
     * Batalkan tagihan untuk satu mahasiswa tertentu.
     */
    public function batalkanMahasiswa(Request $request, Tagihan $tagihan, TagihanMahasiswa $tagihanMahasiswa): RedirectResponse
    {
        Gate::authorize('kelola-tagihan');

        if ((int) $tagihanMahasiswa->tagihan_id !== (int) $tagihan->id) {
            abort(404);
        }

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
        ]);

        $this->tagihanService->batalkanTagihanMahasiswa($tagihanMahasiswa, $validated['alasan'], $request->user());

        return back()->with('status', 'Tagihan untuk mahasiswa tersebut berhasil dibatalkan.');
    }
}
