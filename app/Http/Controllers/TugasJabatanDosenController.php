<?php

namespace App\Http\Controllers;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Enums\StatusPengajuan;
use App\Enums\StatusRelasi;
use App\Enums\TahapYudisium;
use App\Models\Layanan;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\RelasiAkademik;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\PersetujuanTtdLuarService;
use App\Services\RemedialService;
use App\Services\TransisiStatusService;
use App\Services\YudisiumService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TugasJabatanDosenController extends Controller
{
    public function __construct(
        protected YudisiumService $yudisiumService,
        protected TransisiStatusService $transisiStatusService
    ) {}

    /**
     * Tampilkan ikhtisar seluruh tugas jabatan struktural dan penugasan bimbingan dosen yang aktif.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->punyaPeran(PeranKode::Dosen), 403, 'Akses khusus peran Dosen aktif.');

        $kartuTugas = [];

        // 1. Kaprodi
        if ($user->punyaJabatan(JenisJabatan::Kaprodi)) {
            $prodiIds = $user->cakupanProdiJabatanIds(JenisJabatan::Kaprodi);
            $namaProdis = Prodi::whereIn('id', $prodiIds)->pluck('nama')->implode(', ');
            $jumlahAktif = Pengajuan::bukanDrafAtauDibatalkan()
                ->whereIn('status', [StatusPengajuan::Diajukan->value, StatusPengajuan::DalamVerifikasi->value, StatusPengajuan::PerluRevisi->value])
                ->whereHas('user.profilMahasiswa', fn ($q) => $q->whereIn('prodi_id', $prodiIds))
                ->count();

            $kartuTugas[] = [
                'kunci' => 'kaprodi',
                'judul' => $namaProdis ? "Kaprodi {$namaProdis}" : 'Ketua Program Studi',
                'kategori' => 'Jabatan Struktural',
                'deskripsi' => 'Pemantauan pengajuan akademik, rekomendasi program studi, dan pendaftaran yudisium mahasiswa prodi.',
                'jumlah' => $jumlahAktif,
                'satuan' => 'Pengajuan Berjalan',
                'rute' => route('dasbor.dosen.tugas.kaprodi'),
                'aksi' => 'Buka Pantauan Kaprodi',
            ];
        }

        // 2. Sekprodi
        if ($user->punyaJabatan(JenisJabatan::Sekprodi)) {
            $prodiIds = $user->cakupanProdiJabatanIds(JenisJabatan::Sekprodi);
            $namaProdis = Prodi::whereIn('id', $prodiIds)->pluck('nama')->implode(', ');
            $jumlahAktif = Pengajuan::bukanDrafAtauDibatalkan()
                ->whereIn('status', [StatusPengajuan::Diajukan->value, StatusPengajuan::DalamVerifikasi->value, StatusPengajuan::PerluRevisi->value])
                ->whereHas('user.profilMahasiswa', fn ($q) => $q->whereIn('prodi_id', $prodiIds))
                ->count();

            $kartuTugas[] = [
                'kunci' => 'sekprodi',
                'judul' => $namaProdis ? "Sekprodi {$namaProdis}" : 'Sekretaris Program Studi',
                'kategori' => 'Jabatan Struktural',
                'deskripsi' => 'Pemantauan kelengkapan administrasi pengajuan dan penjadwalan akademik mahasiswa prodi.',
                'jumlah' => $jumlahAktif,
                'satuan' => 'Pengajuan Berjalan',
                'rute' => route('dasbor.dosen.tugas.sekprodi'),
                'aksi' => 'Buka Pantauan Sekprodi',
            ];
        }

        // 3. Dosen Pembimbing Akademik (PA)
        if ($user->apakahDosenPaAktif()) {
            $yudisiumMenunggu = PendaftaranYudisium::where('dosen_pa_id', $user->id)
                ->where('status_pa', 'Menunggu')
                ->where('tahap', TahapYudisium::VerifikasiPa)
                ->whereHas('pengajuan', fn ($q) => $q->where('status', '!=', StatusPengajuan::Dibatalkan->value))
                ->count();
            $mhsPaAktif = count($this->mahasiswaRelasiIds($user, [JenisRelasi::Pa->value]));

            $kartuTugas[] = [
                'kunci' => 'dosen_pa',
                'judul' => 'Dosen Pembimbing Akademik (PA)',
                'kategori' => 'Penugasan Akademik',
                'deskripsi' => "Verifikasi kelayakan yudisium dan pemantauan pengajuan {$mhsPaAktif} mahasiswa bimbingan PA.",
                'jumlah' => $yudisiumMenunggu,
                'satuan' => 'Yudisium Menunggu',
                'rute' => route('dasbor.dosen.tugas.yudisium', ['belum_selesai' => 1]),
                'aksi' => 'Buka Verifikasi Yudisium',
            ];
        }

        // 4. Pembimbing Tugas Akhir
        if ($user->apakahPembimbingAktif()) {
            $mhsTaIds = $this->mahasiswaRelasiIds($user, [JenisRelasi::Pembimbing1->value, JenisRelasi::Pembimbing2->value]);
            $jumlahTaAktif = Pengajuan::bukanDrafAtauDibatalkan()
                ->whereIn('user_id', $mhsTaIds)
                ->whereHas('layanan', fn ($q) => $q->whereIn('kode', ['06', '13', '15_16']))
                ->count();

            $kartuTugas[] = [
                'kunci' => 'pembimbing',
                'judul' => 'Dosen Pembimbing Tugas Akhir',
                'kategori' => 'Pembimbingan Skripsi',
                'deskripsi' => 'Pemantauan izin penelitian TA, pemeriksaan Turnitin, dan progres yudisium mahasiswa bimbingan skripsi.',
                'jumlah' => $jumlahTaAktif,
                'satuan' => 'Pengajuan TA Aktif',
                'rute' => route('dasbor.dosen.tugas.pembimbing'),
                'aksi' => 'Buka Pantauan Bimbingan',
            ];
        }

        // 5. Kepala Laboratorium
        if ($user->apakahKepalaLabAktif()) {
            $prodiIds = $user->cakupanProdiKepalaLabIds();
            $ruanganLabIds = Ruangan::whereHas('prodis', fn ($q) => $q->whereIn('prodi.id', $prodiIds))->pluck('id')->toArray();

            $antreanRuangan = PeminjamanRuangan::whereIn('ruangan_id', $ruanganLabIds)
                ->where('status', StatusPeminjamanRuangan::Diajukan->value)
                ->count();
            $antreanInventaris = PeminjamanInventaris::whereHas('details.inventaris', fn ($q) => $q->whereIn('ruangan_id', $ruanganLabIds))
                ->whereIn('status', [
                    StatusPeminjamanInventaris::Diajukan->value,
                    StatusPeminjamanInventaris::Dipinjam->value,
                    StatusPeminjamanInventaris::Terlambat->value,
                ])
                ->count();

            $kartuTugas[] = [
                'kunci' => 'kepala_lab',
                'judul' => 'Kepala Laboratorium',
                'kategori' => 'Otorisasi Sarpras Lab',
                'deskripsi' => 'Persetujuan peminjaman ruangan laboratorium serta serah terima dan inspeksi pengembalian inventaris.',
                'jumlah' => $antreanRuangan + $antreanInventaris,
                'satuan' => 'Antrean & Sirkulasi',
                'rute' => route('dasbor.dosen.laboratorium'),
                'aksi' => 'Buka Ruang Kerja Lab',
            ];
        }

        $relasiMenunggu = RelasiAkademik::where('dosen_id', $user->id)
            ->where('status', StatusRelasi::MenungguKonfirmasi->value)
            ->count();

        return view('dasbor.dosen.tugas.index', [
            'kartuTugas' => $kartuTugas,
            'relasiMenunggu' => $relasiMenunggu,
        ]);
    }

    /**
     * Ruang kerja pantauan pengajuan program studi untuk Ketua Program Studi (Kaprodi).
     */
    public function kaprodi(Request $request): View
    {
        $user = $request->user();
        abort_unless(
            $user && $user->punyaPeran(PeranKode::Dosen) && $user->punyaJabatan(JenisJabatan::Kaprodi),
            403,
            'Akses khusus Dosen dengan jabatan Ketua Program Studi aktif.'
        );

        return $this->renderProdiMonitoring(
            $request,
            $user,
            JenisJabatan::Kaprodi,
            'Kaprodi',
            'Pantau pengajuan administrasi akademik, penelitian tugas akhir, magang, dan yudisium mahasiswa pada program studi yang Anda pimpin.'
        );
    }

    /**
     * Ruang kerja pantauan pengajuan program studi untuk Sekretaris Program Studi (Sekprodi).
     */
    public function sekprodi(Request $request): View
    {
        $user = $request->user();
        abort_unless(
            $user && $user->punyaPeran(PeranKode::Dosen) && $user->punyaJabatan(JenisJabatan::Sekprodi),
            403,
            'Akses khusus Dosen dengan jabatan Sekretaris Program Studi aktif.'
        );

        return $this->renderProdiMonitoring(
            $request,
            $user,
            JenisJabatan::Sekprodi,
            'Sekprodi',
            'Pantau kelengkapan administrasi pengajuan layanan dan perkembangan studi mahasiswa pada program studi terkait.'
        );
    }

    /**
     * Ruang kerja Dosen Pembimbing Akademik (PA): Verifikasi yudisium & pantauan pengajuan mahasiswa PA.
     */
    public function dosenPa(Request $request): View
    {
        $user = $request->user();
        abort_unless(
            $user && $user->punyaPeran(PeranKode::Dosen) && $user->apakahDosenPaAktif(),
            403,
            'Akses khusus Dosen Pembimbing Akademik (PA) aktif.'
        );

        $daftarYudisium = PendaftaranYudisium::with([
            'pengajuan.user.profilMahasiswa.prodi',
            'pengajuan.layanan',
            'pengajuan.persetujuanDosenPaYudisium',
        ])
            ->where('dosen_pa_id', $user->id)
            ->where('tahap', '!=', TahapYudisium::Persiapan->value)
            ->whereHas('pengajuan', fn ($q) => $q->where('status', '!=', StatusPengajuan::Dibatalkan->value))
            ->orderByRaw("CASE WHEN status_pa = 'Menunggu' THEN 1 ELSE 2 END")
            ->latest('id')
            ->paginate(10, ['*'], 'page_yudisium')
            ->withQueryString()
            ->appends(['tab' => 'yudisium']);

        $mahasiswaPaIds = $this->mahasiswaRelasiIds($user, [JenisRelasi::Pa->value]);

        $queryPengajuan = Pengajuan::with(['user.profilMahasiswa.prodi', 'layanan', 'dokumenSah'])
            ->bukanDrafAtauDibatalkan()
            ->whereIn('user_id', empty($mahasiswaPaIds) ? [0] : $mahasiswaPaIds)
            ->latest();

        $cari = trim((string) $request->query('q', ''));
        if ($cari !== '') {
            $queryPengajuan->where(function ($q) use ($cari) {
                $q->where('nomor_tiket', 'like', "%{$cari}%")
                    ->orWhereHas('user', function ($uq) use ($cari) {
                        $uq->where('nama', 'like', "%{$cari}%")
                            ->orWhereHas('profilMahasiswa', fn ($pq) => $pq->where('nim', 'like', "%{$cari}%"));
                    })
                    ->orWhereHas('layanan', fn ($lq) => $lq->where('nama', 'like', "%{$cari}%"));
            });
        }

        $status = $request->query('status');
        if ($status && $status !== 'semua') {
            $queryPengajuan->where('status', $status);
        }

        $daftarPengajuan = $queryPengajuan->paginate(12, ['*'], 'page_pengajuan')
            ->withQueryString()
            ->appends(['tab' => 'pengajuan']);

        $menungguForm06 = PendaftaranYudisium::where('dosen_pa_id', $user->id)
            ->where('status_pa', 'Menunggu')
            ->where('tahap', TahapYudisium::VerifikasiPa)
            ->whereHas('pengajuan', fn ($q) => $q->where('status', '!=', StatusPengajuan::Dibatalkan->value))
            ->count();

        return view('dasbor.dosen.tugas.pa', [
            'daftarYudisium' => $daftarYudisium,
            'daftarPengajuan' => $daftarPengajuan,
            'jumlahMahasiswaPa' => count($mahasiswaPaIds),
            'menungguForm06' => $menungguForm06,
            'statusAktif' => $status ?? 'semua',
            'kataKunci' => $cari,
        ]);
    }

    /**
     * Endpoint legacy Form-06 dinonaktifkan agar verifikasi yudisium selalu melewati alur resmi PA -> Kaprodi.
     */
    public function verifikasiForm06(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        abort(403, 'Alur verifikasi yudisium lama telah dinonaktifkan. Gunakan menu Verifikasi Yudisium resmi.');
    }

    /**
     * Ruang kerja pantauan mahasiswa bimbingan tugas akhir (Pembimbing 1 & Pembimbing 2).
     */
    public function pembimbing(Request $request): View
    {
        $user = $request->user();
        abort_unless(
            $user && $user->punyaPeran(PeranKode::Dosen) && $user->apakahPembimbingAktif(),
            403,
            'Akses khusus Dosen Pembimbing Tugas Akhir aktif.'
        );

        $relasiAktif = RelasiAkademik::where('dosen_id', $user->id)
            ->whereIn('jenis', [JenisRelasi::Pembimbing1->value, JenisRelasi::Pembimbing2->value])
            ->where('status', StatusRelasi::Dikonfirmasi->value)
            ->where(function ($q) {
                $q->whereNull('berakhir')->orWhere('berakhir', '>=', now()->toDateString());
            })
            ->get();

        $peranMahasiswa = [];
        foreach ($relasiAktif as $rel) {
            $label = ($rel->jenis instanceof JenisRelasi ? $rel->jenis->label() : (string) $rel->jenis);
            $peranMahasiswa[$rel->mahasiswa_id][] = $label;
        }

        $mahasiswaIds = array_keys($peranMahasiswa);
        $cakupan = $request->query('cakupan', 'ta');
        if (! in_array($cakupan, ['ta', 'semua'], true)) {
            $cakupan = 'ta';
        }

        $query = Pengajuan::with(['user.profilMahasiswa.prodi', 'layanan', 'dokumenSah'])
            ->bukanDrafAtauDibatalkan()
            ->whereIn('user_id', empty($mahasiswaIds) ? [0] : $mahasiswaIds)
            ->latest();

        if ($cakupan === 'ta') {
            $query->whereHas('layanan', fn ($q) => $q->whereIn('kode', ['06', '13', '15_16']));
        }

        $status = $request->query('status');
        if ($status && $status !== 'semua') {
            $query->where('status', $status);
        }

        $cari = trim((string) $request->query('q', ''));
        if ($cari !== '') {
            $query->where(function ($q) use ($cari) {
                $q->where('nomor_tiket', 'like', "%{$cari}%")
                    ->orWhereHas('user', function ($uq) use ($cari) {
                        $uq->where('nama', 'like', "%{$cari}%")
                            ->orWhereHas('profilMahasiswa', fn ($pq) => $pq->where('nim', 'like', "%{$cari}%"));
                    })
                    ->orWhereHas('layanan', fn ($lq) => $lq->where('nama', 'like', "%{$cari}%"));
            });
        }

        $daftarPengajuan = $query->paginate(15)->withQueryString();

        return view('dasbor.dosen.tugas.pembimbing', [
            'daftarPengajuan' => $daftarPengajuan,
            'peranMahasiswa' => $peranMahasiswa,
            'jumlahMahasiswa' => count($mahasiswaIds),
            'cakupanAktif' => $cakupan,
            'statusAktif' => $status ?? 'semua',
            'kataKunci' => $cari,
        ]);
    }

    /**
     * Tampilkan detail peninjauan pengajuan mahasiswa dari perspektif pejabat prodi / PA / pembimbing.
     */
    public function showPengajuan(Pengajuan $pengajuan): View
    {
        $user = auth()->user();
        abort_unless($user && $user->punyaPeran(PeranKode::Dosen), 403, 'Akses khusus peran Dosen aktif.');

        $pengajuan->loadMissing(['yudisium', 'layanan']);
        $tahapYudisiumAwal = $pengajuan->yudisium?->tahap;
        $tahapVal = $tahapYudisiumAwal instanceof TahapYudisium
            ? $tahapYudisiumAwal->value
            : (string) ($tahapYudisiumAwal ?? '');
        $bolehTinjauDrafYudisium = $pengajuan->status === StatusPengajuan::Draf
            && ($pengajuan->layanan?->kode === '15_16' || $pengajuan->layanan?->slug === 'yudisium')
            && $tahapVal !== ''
            && $tahapVal !== TahapYudisium::Persiapan->value;

        if ($pengajuan->adalahDrafAtauDibatalkan() && ! $bolehTinjauDrafYudisium) {
            abort(403, 'Pengajuan berstatus Draf atau Dibatalkan tidak dapat ditinjau.');
        }

        Gate::authorize('view', $pengajuan);

        $pengajuan->load([
            'user.profilMahasiswa.prodi',
            'layanan.kolom' => fn ($q) => $q->orderBy('urutan'),
            'layanan.persyaratan' => fn ($q) => $q->orderBy('urutan'),
            'pengajuanSebelumnya',
            'statusPersyaratan.persyaratan',
            'berkas.persyaratan',
            'anggotaKelompok',
            'linimasa.pelaku',
            'catatanInternal.user',
            'dokumenSah',
            'dokumenTerbitAktif',
            'dokumenFormulirRemedial',
            'yudisium',
            'persetujuanDosenPaYudisium',
        ]);

        $yudisium = $pengajuan->yudisium;
        $tahapYudisium = $yudisium?->tahap instanceof TahapYudisium
            ? $yudisium->tahap
            : TahapYudisium::tryFrom((string) ($yudisium?->tahap ?? ''));
        $bisaVerifikasiYudisium = $yudisium !== null
            && (int) $yudisium->dosen_pa_id === (int) $user->id
            && $tahapYudisium === TahapYudisium::VerifikasiPa;

        $remedialService = app(RemedialService::class);
        $isRemedial = $pengajuan->adalahLayananRemedial();
        $ttdLuarService = app(PersetujuanTtdLuarService::class);
        $butuhTtdLuar = $pengajuan->butuhAlurTtdLuar();
        $dataTtdLuar = $butuhTtdLuar ? $ttdLuarService->dataPengesahan($pengajuan) : [];

        return view('dasbor.dosen.tugas.detail-pengajuan', [
            'pengajuan' => $pengajuan,
            'layanan' => $pengajuan->layanan,
            'statusPersyaratan' => $pengajuan->statusPersyaratan->keyBy('persyaratan_id'),
            'berkasAktif' => $pengajuan->berkas->where('aktif', true)->keyBy('persyaratan_id'),
            'bisaVerifikasiYudisium' => $bisaVerifikasiYudisium,
            'isRemedial' => $isRemedial,
            'bisaSahkanRemedial' => $isRemedial && $remedialService->bolehSahkanKaprodi($user, $pengajuan),
            'bisaCabutRemedial' => $isRemedial && $remedialService->bolehCabutPengesahanKaprodi($user, $pengajuan),
            'butuhTtdLuar' => $butuhTtdLuar,
            'dataTtdLuar' => $dataTtdLuar,
            'bisaSahkanPaTtdLuar' => $butuhTtdLuar && $ttdLuarService->bolehSahkanDosenPa($user, $pengajuan),
            'bisaSahkanKaprodiTtdLuar' => $butuhTtdLuar && $ttdLuarService->bolehSahkanKaprodi($user, $pengajuan),
            'rincianForm' => $pengajuan->rincianFormUntukTampilan(['kontak_simpan', 'whatsapp_simpan']),
        ]);
    }

    /**
     * Sahkan TTD digital Ketua Program Studi pada Formulir Pendaftaran Remedial.
     */
    public function sahkanRemedial(
        Request $request,
        Pengajuan $pengajuan,
        RemedialService $remedialService
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user && $user->punyaPeran(PeranKode::Dosen), 403, 'Akses khusus peran Dosen aktif.');

        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $dokumen = $remedialService->sahkanKaprodi($pengajuan, $user, $validated['catatan'] ?? null);

        return back()->with('status', "Formulir Pendaftaran Remedial ({$dokumen->nomor_surat}) berhasil disahkan dengan TTD digital Ketua Program Studi.");
    }

    /**
     * Cabut pengesahan TTD digital Ketua Program Studi pada Formulir Pendaftaran Remedial.
     */
    public function cabutRemedial(
        Request $request,
        Pengajuan $pengajuan,
        RemedialService $remedialService
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user && $user->punyaPeran(PeranKode::Dosen), 403, 'Akses khusus peran Dosen aktif.');

        $validated = $request->validate([
            'alasan_pencabutan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'alasan_pencabutan.required' => 'Alasan pencabutan pengesahan Kaprodi wajib diisi.',
            'alasan_pencabutan.min' => 'Alasan pencabutan minimal 5 karakter.',
        ]);

        $remedialService->cabutPengesahanKaprodi($pengajuan, $user, $validated['alasan_pencabutan']);

        return back()->with('status', 'Pengesahan TTD digital Kaprodi pada Formulir Pendaftaran Remedial telah dicabut.');
    }

    /**
     * Sahkan paraf digital Dosen Pembimbing Akademik pada pengajuan ber-alur TTD luar (mis. Pindah Universitas).
     */
    public function sahkanPaTtdLuar(
        Request $request,
        Pengajuan $pengajuan,
        PersetujuanTtdLuarService $ttdLuarService
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user && $user->punyaPeran(PeranKode::Dosen), 403, 'Akses khusus peran Dosen aktif.');

        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $ttdLuarService->sahkanDosenPa($pengajuan, $user, $validated['catatan'] ?? null);

        return back()->with('status', "Paraf digital Dosen PA untuk tiket {$pengajuan->nomor_tiket} berhasil disahkan.");
    }

    /**
     * Sahkan TTD digital Ketua Program Studi pada pengajuan ber-alur TTD luar (mis. Pindah Universitas).
     */
    public function sahkanKaprodiTtdLuar(
        Request $request,
        Pengajuan $pengajuan,
        PersetujuanTtdLuarService $ttdLuarService
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user && $user->punyaPeran(PeranKode::Dosen), 403, 'Akses khusus peran Dosen aktif.');

        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $ttdLuarService->sahkanKaprodi($pengajuan, $user, $validated['catatan'] ?? null);

        return back()->with('status', "TTD digital Ketua Program Studi untuk tiket {$pengajuan->nomor_tiket} berhasil disahkan.");
    }

    /**
     * Tambahkan catatan internal dosen/pejabat prodi pada pengajuan mahasiswa yang ditinjau.
     */
    public function simpanCatatanInternal(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->punyaPeran(PeranKode::Dosen), 403, 'Akses khusus peran Dosen aktif.');

        if ($pengajuan->adalahDrafAtauDibatalkan()) {
            abort(403, 'Catatan internal tidak dapat ditambahkan pada pengajuan Draf atau Dibatalkan.');
        }

        Gate::authorize('view', $pengajuan);

        $validated = $request->validate([
            'catatan' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'catatan.required' => 'Catatan internal wajib diisi.',
            'catatan.min' => 'Catatan internal minimal 3 karakter.',
        ]);

        $this->transisiStatusService->tambahCatatanInternal($pengajuan, $user, $validated['catatan']);

        return back()->with('status', 'Catatan internal berhasil ditambahkan.');
    }

    /**
     * Render tampilan pantauan pengajuan prodi untuk Kaprodi dan Sekprodi.
     */
    protected function renderProdiMonitoring(
        Request $request,
        User $user,
        JenisJabatan $jenisJabatan,
        string $peranJabatan,
        string $deskripsi
    ): View {
        $prodiIds = $user->cakupanProdiJabatanIds($jenisJabatan);
        $prodiList = Prodi::whereIn('id', $prodiIds)->orderBy('nama')->get();

        $baseQuery = Pengajuan::bukanDrafAtauDibatalkan()
            ->whereHas('user.profilMahasiswa', fn ($q) => $q->whereIn('prodi_id', empty($prodiIds) ? [0] : $prodiIds));

        $statistik = [
            'total' => (clone $baseQuery)->count(),
            'berjalan' => (clone $baseQuery)->whereIn('status', [
                StatusPengajuan::Diajukan->value,
                StatusPengajuan::DalamVerifikasi->value,
                StatusPengajuan::PerluRevisi->value,
            ])->count(),
            'yudisium' => (clone $baseQuery)->whereHas('layanan', fn ($q) => $q->where('kode', '15_16'))->count(),
            'diterbitkan' => (clone $baseQuery)->where('status', StatusPengajuan::Diterbitkan->value)->count(),
        ];

        $query = (clone $baseQuery)
            ->with(['user.profilMahasiswa.prodi', 'layanan', 'dokumenSah', 'yudisium'])
            ->latest();

        $layananId = $request->query('layanan_id');
        if ($layananId && $layananId !== 'semua') {
            $query->where('layanan_id', $layananId);
        }

        $status = $request->query('status');
        if ($status && $status !== 'semua') {
            $query->where('status', $status);
        }

        $cari = trim((string) $request->query('q', ''));
        if ($cari !== '') {
            $query->where(function ($q) use ($cari) {
                $q->where('nomor_tiket', 'like', "%{$cari}%")
                    ->orWhereHas('user', function ($uq) use ($cari) {
                        $uq->where('nama', 'like', "%{$cari}%")
                            ->orWhereHas('profilMahasiswa', fn ($pq) => $pq->where('nim', 'like', "%{$cari}%"));
                    })
                    ->orWhereHas('layanan', fn ($lq) => $lq->where('nama', 'like', "%{$cari}%"));
            });
        }

        $daftarPengajuan = $query->paginate(15)->withQueryString();
        $daftarLayanan = Layanan::where('is_active', true)->where('kelompok', '!=', 'dosen')->orderBy('urutan')->get();

        return view('dasbor.dosen.tugas.prodi', [
            'peranJabatan' => $peranJabatan,
            'deskripsi' => $deskripsi,
            'prodiList' => $prodiList,
            'statistik' => $statistik,
            'daftarPengajuan' => $daftarPengajuan,
            'daftarLayanan' => $daftarLayanan,
            'statusAktif' => $status ?? 'semua',
            'layananDipilih' => $layananId ?? 'semua',
            'kataKunci' => $cari,
            'ruteFilter' => $jenisJabatan === JenisJabatan::Kaprodi ? 'dasbor.dosen.tugas.kaprodi' : 'dasbor.dosen.tugas.sekprodi',
        ]);
    }

    /**
     * Ambil daftar ID mahasiswa yang memiliki relasi akademik terkonfirmasi aktif dengan dosen ini.
     *
     * @param  list<string>  $jenisList
     * @return list<int>
     */
    protected function mahasiswaRelasiIds(User $dosen, array $jenisList): array
    {
        return RelasiAkademik::where('dosen_id', $dosen->id)
            ->whereIn('jenis', $jenisList)
            ->where('status', StatusRelasi::Dikonfirmasi->value)
            ->where(function ($q) {
                $q->whereNull('berakhir')->orWhere('berakhir', '>=', now()->toDateString());
            })
            ->pluck('mahasiswa_id')
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }
}
