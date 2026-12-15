<?php

namespace App\Http\Controllers;

use App\Enums\JenisJabatan;
use App\Enums\KelasBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Models\Berkas;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\PersyaratanLayanan;
use App\Models\User;
use App\Services\ContohDokumenRegistry;
use App\Services\PenerbitanService;
use App\Services\PengajuanService;
use App\Services\TemplatePersyaratanService;
use App\Services\TransisiStatusService;
use App\Services\YudisiumService;
use App\Support\DataDummyUi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PengajuanMahasiswaController extends Controller
{
    public function __construct(
        protected PengajuanService $pengajuanService,
        protected TransisiStatusService $transisiStatusService,
        protected YudisiumService $yudisiumService
    ) {}

    /**
     * Tampilkan katalog layanan terpadu FRS (halaman publik /layanan).
     */
    public function katalog(Request $request): View
    {
        $kelompok = $request->query('kelompok');
        $cari = $request->query('q');

        // Fallback backward-compatible untuk lingkungan pengujian tanpa migrasi penuh
        if (! Schema::hasTable('layanan') || Layanan::count() === 0) {
            $dummyList = collect(DataDummyUi::katalogLayanan())->map(function ($item) {
                return (object) [
                    'id' => $item['id'],
                    'kode' => $item['kode'] ?? sprintf('LAY-%02d', $item['id']),
                    'slug' => $item['slug'],
                    'nama' => $item['nama'],
                    'deskripsi' => $item['deskripsi'] ?? '',
                    'kelompok' => $item['kelompok'],
                    'aktif' => $item['aktif'] ?? true,
                    'kode_surat_bawaan' => null,
                    'persyaratan' => collect([]),
                    'jadwal' => collect([]),
                    'ikon' => $item['ikon'] ?? 'dokumen',
                ];
            });

            if ($kelompok && $kelompok !== 'semua') {
                $dummyList = $dummyList->where('kelompok', $kelompok);
            }

            if ($cari) {
                $dummyList = $dummyList->filter(function ($item) use ($cari) {
                    return str_contains(strtolower($item->nama), strtolower($cari))
                        || str_contains(strtolower($item->deskripsi), strtolower($cari))
                        || str_contains(strtolower($item->kode ?? ''), strtolower($cari));
                });
            }

            return view('beranda.layanan', [
                'layananList' => $dummyList,
                'kelompokDipilih' => $kelompok ?? 'semua',
                'kataKunci' => $cari,
                'periodeAktif' => null,
            ]);
        }

        $user = Auth::user();
        $audiensKatalog = $this->tentukanAudiensKatalog($user);

        $query = Layanan::with(['persyaratan', 'jadwal' => function ($q) {
            $q->where('is_active', true);
        }])->where('is_active', true)->orderBy('urutan');

        if ($audiensKatalog === 'dosen') {
            $query->where(function ($q) {
                $q->whereIn('kelompok', ['dosen', 'fasilitas'])
                    ->orWhereIn('kode', ['05_peminjaman_gedung', '05_data_penelitian', '05_kunjungan_industri', '05_rekomendasi_prodi']);
            });
        } elseif ($audiensKatalog === 'mahasiswa') {
            $query->where('kelompok', '!=', 'dosen');
        }

        if ($kelompok && $kelompok !== 'semua') {
            if ($audiensKatalog === 'dosen' && $kelompok === 'fasilitas') {
                $query->where(function ($q) {
                    $q->where('kelompok', 'fasilitas')
                        ->orWhere('kode', '05_peminjaman_gedung');
                });
            } else {
                $query->where('kelompok', $kelompok);
            }
        }

        if ($cari) {
            $query->where(function ($q) use ($cari) {
                $q->where('nama', 'like', "%{$cari}%")
                    ->orWhere('deskripsi', 'like', "%{$cari}%")
                    ->orWhere('kode', 'like', "%{$cari}%");
            });
        }

        $layananList = $query->get();
        $periodeAktif = PeriodeAkademik::aktif();

        return view('beranda.layanan', [
            'layananList' => $layananList,
            'kelompokDipilih' => $kelompok ?? 'semua',
            'kataKunci' => $cari,
            'periodeAktif' => $periodeAktif,
            'audiensKatalog' => $audiensKatalog,
        ]);
    }

    /**
     * Tentukan audiens katalog layanan (mahasiswa atau dosen) berdasarkan peran aktif pengguna.
     * Mengembalikan null untuk tamu atau peran lain agar katalog tidak disaring.
     */
    protected function tentukanAudiensKatalog(?User $user): ?string
    {
        if (! $user) {
            return null;
        }

        $punyaDosen = $user->punyaPeran(PeranKode::Dosen);
        $punyaMahasiswa = $user->punyaPeran(PeranKode::Mahasiswa);
        $peranAktif = str_replace('-', '_', strtolower((string) session('peran_aktif', '')));

        if ($peranAktif === 'mahasiswa' && $punyaMahasiswa) {
            return 'mahasiswa';
        }

        if ($peranAktif === 'dosen' && $punyaDosen) {
            return 'dosen';
        }

        if ($punyaDosen) {
            return 'dosen';
        }

        return $punyaMahasiswa ? 'mahasiswa' : null;
    }

    /**
     * Tampilkan contoh dokumen (PDF dari folder `dokumen-template`) sebelum pengajuan dilakukan.
     * Varian dokumen lain (mis. kelompok) dipilih lewat query `varian`.
     */
    public function pratinjauTemplate(Request $request, Layanan $layanan, ContohDokumenRegistry $contohDokumen): BinaryFileResponse
    {
        $varian = $request->query('varian', ContohDokumenRegistry::VARIAN_UTAMA);
        $path = is_string($varian) ? $contohDokumen->pathUntuk($layanan, $varian) : null;

        if ($path === null) {
            abort(404, "Pratinjau template untuk layanan '{$layanan->nama}' belum tersedia.");
        }

        return response()->file($path, $this->headerPdfInline('Template_'.$layanan->slug.'.pdf'));
    }

    /**
     * Unduh template formulir kosong untuk slot persyaratan (siap diisi/TTD pihak luar).
     * Memakai varian Prodi pemohon secara otomatis; hak akses: pengguna login.
     */
    public function unduhTemplate(PersyaratanLayanan $persyaratan, TemplatePersyaratanService $templateService): BinaryFileResponse
    {
        $user = Auth::user();
        abort_unless($user, 403, 'Masuk terlebih dahulu untuk mengunduh template.');

        $path = $templateService->pathUntuk($persyaratan, $user);
        if ($path === null) {
            abort(404, "Template untuk persyaratan '{$persyaratan->nama_persyaratan}' belum tersedia.");
        }

        $namaAsli = 'Template_'.str_replace(' ', '_', $persyaratan->kode_slot).'.'.pathinfo($path, PATHINFO_EXTENSION);

        return response()->download($path, $namaAsli, [
            'Content-Type' => $templateService->mimeUntuk($path),
            'Content-Disposition' => 'attachment; filename="'.$namaAsli.'"',
        ]);
    }

    /**
     * Tentukan apakah permintaan berada dalam konteks peran/rute Dosen.
     */
    protected function isKonteksDosen(?User $user = null): bool
    {
        if (request()->routeIs('dasbor.dosen.*')) {
            return true;
        }

        if (request()->routeIs('dasbor.mahasiswa.*')) {
            return false;
        }

        $user = $user ?? Auth::user();

        return $user !== null
            && $user->punyaPeran(PeranKode::Dosen)
            && ! $user->punyaPeran(PeranKode::Mahasiswa);
    }

    /**
     * Tentukan prefix nama rute pengajuan sesuai konteks pemohon.
     */
    protected function rutePrefix(?User $user = null): string
    {
        return $this->isKonteksDosen($user) ? 'dasbor.dosen' : 'dasbor.mahasiswa';
    }

    /**
     * Tampilkan daftar pengajuan "Layanan Saya" / "Pengajuan Saya" milik pemohon yang sedang masuk.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        if (request()->routeIs('dasbor.dosen.pengajuan')) {
            abort_unless($user && $user->punyaPeran(PeranKode::Dosen), 403, 'Akses khusus peran Dosen aktif.');
        }

        $isDosen = $this->isKonteksDosen($user);
        $rutePrefix = $this->rutePrefix($user);
        $ruteDaftar = $isDosen ? 'dasbor.dosen.pengajuan' : 'dasbor.mahasiswa.layanan-saya';
        $ruteKatalog = $isDosen ? 'dasbor.dosen.ajukan' : 'layanan';

        $status = $request->query('status');
        $cari = $request->query('q');

        $query = Pengajuan::with(['layanan', 'dokumenSah'])
            ->where('user_id', $user->id)
            ->latest();

        if ($status && $status !== 'semua') {
            $query->where('status', $status);
        }

        if ($cari) {
            $query->where(function ($q) use ($cari) {
                $q->where('nomor_tiket', 'like', "%{$cari}%")
                    ->orWhereHas('layanan', function ($lq) use ($cari) {
                        $lq->where('nama', 'like', "%{$cari}%");
                    });
            });
        }

        $daftarPengajuan = $query->paginate(10)->withQueryString();

        // Hitung ringkasan status
        $statistik = [
            'total' => Pengajuan::where('user_id', $user->id)->count(),
            'berjalan' => Pengajuan::where('user_id', $user->id)->whereIn('status', [StatusPengajuan::Diajukan, StatusPengajuan::DalamVerifikasi])->count(),
            'perlu_revisi' => Pengajuan::where('user_id', $user->id)->whereIn('status', [StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak])->count(),
            'selesai' => Pengajuan::where('user_id', $user->id)->where('status', StatusPengajuan::Diterbitkan)->count(),
        ];

        return view('dasbor.mahasiswa.layanan-saya', [
            'daftarPengajuan' => $daftarPengajuan,
            'statistik' => $statistik,
            'statusAktif' => $status ?? 'semua',
            'kataKunci' => $cari,
            'isDosen' => $isDosen,
            'rutePrefix' => $rutePrefix,
            'ruteDaftar' => $ruteDaftar,
            'ruteKatalog' => $ruteKatalog,
        ]);
    }

    /**
     * Tampilkan formulir wizard pengajuan layanan bertahap.
     */
    public function buat(Layanan $layanan, ?Pengajuan $pengajuan = null): View|RedirectResponse
    {
        // Arahkan Layanan 19 (Prestasi Mahasiswa) ke modul khusus pencatatan prestasi
        if ($layanan->kode === '19' || $layanan->slug === 'prestasi-mahasiswa') {
            return redirect()->route('dasbor.mahasiswa.prestasi.create');
        }

        Gate::authorize('create', [Pengajuan::class, $layanan]);

        $user = Auth::user();
        $isDosen = $this->isKonteksDosen($user) || $layanan->kelompok === 'dosen';
        $rutePrefix = $isDosen ? 'dasbor.dosen' : 'dasbor.mahasiswa';
        $ruteDaftar = $isDosen ? 'dasbor.dosen.pengajuan' : 'dasbor.mahasiswa.layanan-saya';

        // Jika membuka draf atau pengajuan ditolak/revisi yang sudah ada
        if ($pengajuan) {
            Gate::authorize('view', $pengajuan);
            if (! in_array($pengajuan->status, [StatusPengajuan::Draf, StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak], true)) {
                return redirect()->route("{$rutePrefix}.pengajuan.show", $pengajuan->id)
                    ->with('warning', 'Pengajuan ini telah diserahkan dan tidak dapat diubah sebagai draf.');
            }
            $pengajuan->loadMissing(['berkasAktif', 'statusPersyaratan']);
        } else {
            // Cek apakah ada draf yang belum diajukan untuk layanan ini
            $pengajuan = Pengajuan::where('user_id', $user->id)
                ->where('layanan_id', $layanan->id)
                ->where('status', StatusPengajuan::Draf)
                ->latest()
                ->first();
        }

        $layanan->load([
            'kolom' => fn ($q) => $q->orderBy('urutan'),
            'persyaratan' => fn ($q) => $q->orderBy('urutan'),
            'langkah' => fn ($q) => $q->orderBy('urutan'),
        ]);

        $user->load(['profilMahasiswa.prodi', 'profilDosen.prodi']);

        $layananAtasNamaProdi = in_array($layanan->kode, ['05_data_penelitian', '05_kunjungan_industri', '05_rekomendasi_prodi'], true);
        $bolehAtasNamaProdi = $layananAtasNamaProdi && $user->punyaPeran(PeranKode::Dosen) && $user->jabatanAktif()->whereIn('jenis', [JenisJabatan::Kaprodi, JenisJabatan::Sekprodi])->exists();

        if ($layananAtasNamaProdi && ! $bolehAtasNamaProdi) {
            $layanan->setRelation('kolom', $layanan->kolom->reject(fn ($kolom) => $kolom->nama_kolom === 'atas_nama')->values());
        }

        $riwayatPenolakanRevisi = $pengajuan ? $pengajuan->riwayatAlasanRevisiDanPenolakan() : [];

        return view('dasbor.mahasiswa.buat-pengajuan', [
            'layanan' => $layanan,
            'pengajuan' => $pengajuan,
            'user' => $user,
            'riwayatPenolakanRevisi' => $riwayatPenolakanRevisi,
            'isDosen' => $isDosen,
            'rutePrefix' => $rutePrefix,
            'ruteDaftar' => $ruteDaftar,
        ]);
    }

    /**
     * Tanggapan bila URL pratinjau tanpa token dibuka lewat GET.
     * Menghindari HTML 404 dari rute edit {pengajuan} yang memicu "Failed to load PDF document".
     */
    public function pratinjauIsianHanyaPost(Layanan $layanan): Response
    {
        return response(
            'Pratinjau surat "'.$layanan->nama.'" hanya tersedia lewat tombol "Pratinjau Surat" pada formulir (POST). Tutup tab ini, lalu klik tombol tersebut lagi.',
            405,
            [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Allow' => 'POST',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    /**
     * Pratinjau PDF dari isian yang sedang di layar, tanpa menyimpan pengajuan dan tanpa tanda tangan.
     */
    public function pratinjauIsian(Request $request, Layanan $layanan, PenerbitanService $penerbitan): Response|RedirectResponse
    {
        $user = Auth::user();
        Gate::authorize('create', [Pengajuan::class, $layanan]);

        if ($layanan->kerangka_pdf === 'tanpa_dokumen') {
            abort(400, 'Layanan ini berjenis input-only (tanpa dokumen dinas).');
        }

        $dataForm = $this->bersihkanIsian($request->except(['_token', 'berkas']));
        $kunci = trim((string) $request->input('jenis_pratinjau', ''));
        if ($kunci === '') {
            if ($layanan->kode === '05_peminjaman_gedung') {
                $kunci = app(PenerbitanService::class)->apakahModeGedungIzinSaja($dataForm)
                    ? 'izin'
                    : 'permohonan';
            } else {
                $kunci = 'utama';
            }
        }

        try {
            // output() merender di sini, bukan di dalam stream, supaya galat tidak
            // terkirim sebagai tubuh PDF yang rusak setelah header application/pdf.
            $binary = $penerbitan->pdfPratinjauPemohon($user, $layanan, $dataForm, $kunci)->output();
        } catch (\Throwable $e) {
            report($e);

            return response(
                'Pratinjau PDF gagal dibuat. Periksa isian formulir (terutama tanggal) lalu coba lagi.',
                422,
                ['Content-Type' => 'text/plain; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']
            );
        }

        if (! str_starts_with($binary, '%PDF-')) {
            return response(
                'Pratinjau PDF gagal dibuat. Periksa isian formulir lalu coba lagi.',
                422,
                ['Content-Type' => 'text/plain; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']
            );
        }

        $akhiran = $kunci === 'utama' ? '' : '-'.preg_replace('/[^A-Za-z0-9_-]/', '', $kunci);
        $namaBerkas = 'Pratinjau-'.$layanan->slug.$akhiran.'.pdf';
        $token = Str::random(40);
        $disk = Storage::disk('local');
        $disk->put($this->pathPratinjau($user->id, $token), $binary);
        $disk->put($this->pathNamaPratinjau($user->id, $token), $namaBerkas);

        $rute = $request->routeIs('dasbor.dosen.*')
            ? 'dasbor.dosen.ajukan.pratinjau.tampil'
            : 'dasbor.mahasiswa.ajukan.pratinjau.tampil';

        // 303 memaksa tab baru memakai GET. Penampil PDF Chrome memuat ulang URL;
        // respons POST tidak bisa dimuat ulang dan tampil sebagai "Failed to load PDF document".
        return redirect()->route($rute, [
            'layanan' => $layanan->slug,
            'token' => $token,
        ], 303);
    }

    /**
     * Sajikan berkas pratinjau yang baru dibuat, lewat GET agar penampil PDF bisa memuat ulang.
     */
    public function tampilPratinjauIsian(Layanan $layanan, string $token): Response
    {
        $user = Auth::user();
        Gate::authorize('create', [Pengajuan::class, $layanan]);

        if (! preg_match('/^[A-Za-z0-9]{20,80}$/', $token)) {
            return $this->responsPratinjauHilang();
        }

        $tersimpan = $this->ambilPratinjau($user->id, $token);
        if ($tersimpan === null) {
            return $this->responsPratinjauHilang();
        }

        $isi = $tersimpan['isi'];
        $nama = $tersimpan['nama'];

        return response($isi, 200, $this->headerPdfInline($nama));
    }

    /**
     * Simpan isian form sebagai draf sementara (tanpa nomor tiket).
     */
    public function simpanDraf(Request $request, Layanan $layanan, ?Pengajuan $pengajuan = null): RedirectResponse
    {
        $user = Auth::user();
        Gate::authorize('create', [Pengajuan::class, $layanan]);

        $bersihkanFile = function ($data) use (&$bersihkanFile) {
            if (! is_array($data)) {
                return $data instanceof UploadedFile ? null : $data;
            }
            $clean = [];
            foreach ($data as $k => $v) {
                if ($v instanceof UploadedFile) {
                    continue;
                }
                $clean[$k] = is_array($v) ? $bersihkanFile($v) : $v;
            }

            return $clean;
        };

        $dataForm = $bersihkanFile($request->except(['_token', 'berkas']));

        $draf = $this->pengajuanService->simpanDraf($user, $layanan, $dataForm, $pengajuan);
        if ($layanan->kode === '15_16') {
            $this->yudisiumService->daftarkanYudisium($draf, $dataForm, $user);
        }
        $rutePrefix = ($this->isKonteksDosen($user) || $layanan->kelompok === 'dosen')
            ? 'dasbor.dosen'
            : 'dasbor.mahasiswa';

        return redirect()->route("{$rutePrefix}.ajukan.edit", ['layanan' => $layanan->slug, 'pengajuan' => $draf->id])
            ->with('status', 'Draf pengajuan berhasil disimpan. Anda dapat melanjutkannya kapan saja.');
    }

    /**
     * Ajukan permohonan secara resmi.
     */
    public function ajukan(Request $request, Layanan $layanan, ?Pengajuan $pengajuan = null): RedirectResponse
    {
        $user = Auth::user();
        Gate::authorize('create', [Pengajuan::class, $layanan]);

        $bersihkanFile = function ($data) use (&$bersihkanFile) {
            if (! is_array($data)) {
                return $data instanceof UploadedFile ? null : $data;
            }
            $clean = [];
            foreach ($data as $k => $v) {
                if ($v instanceof UploadedFile) {
                    continue;
                }
                $clean[$k] = is_array($v) ? $bersihkanFile($v) : $v;
            }

            return $clean;
        };

        $dataForm = $bersihkanFile($request->except(['_token', 'berkas']));

        if (! $pengajuan) {
            $pengajuan = $this->pengajuanService->simpanDraf($user, $layanan, $dataForm);
            if ($layanan->kode === '15_16') {
                $this->yudisiumService->daftarkanYudisium($pengajuan, $dataForm, $user);
            }
        }

        $adalahRevisi = in_array($pengajuan->status, [StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak], true);
        $rutePrefix = ($this->isKonteksDosen($user) || $layanan->kelompok === 'dosen')
            ? 'dasbor.dosen'
            : 'dasbor.mahasiswa';

        try {
            $pengajuanDiajukan = $this->pengajuanService->ajukan($pengajuan, $dataForm);
        } catch (ValidationException $exception) {
            return redirect()
                ->route("{$rutePrefix}.ajukan.edit", [
                    'layanan' => $layanan->slug,
                    'pengajuan' => $pengajuan->id,
                ])
                ->withInput()
                ->withErrors($exception->errors());
        }

        $pesanSukses = $adalahRevisi
            ? "Perbaikan pengajuan tiket {$pengajuanDiajukan->nomor_tiket} berhasil dikirim ulang dan masuk kembali ke antrean verifikasi."
            : "Pengajuan berhasil diserahkan dengan Nomor Tiket {$pengajuanDiajukan->nomor_tiket}.";

        return redirect()->route("{$rutePrefix}.pengajuan.show", $pengajuanDiajukan->id)
            ->with('status', $pesanSukses);
    }

    private function pathPratinjau(int $userId, string $token): string
    {
        return 'pratinjau/'.$userId.'/'.$token.'.pdf';
    }

    private function pathNamaPratinjau(int $userId, string $token): string
    {
        return 'pratinjau/'.$userId.'/'.$token.'.nama';
    }

    /**
     * @return array{isi: string, nama: string}|null
     */
    private function ambilPratinjau(int $userId, string $token): ?array
    {
        $disk = Storage::disk('local');
        $path = $this->pathPratinjau($userId, $token);
        $pathNama = $this->pathNamaPratinjau($userId, $token);

        if (! $disk->exists($path) || ! $disk->exists($pathNama)) {
            return null;
        }

        $diubah = $disk->lastModified($path);
        if ($diubah < now()->subMinutes(10)->getTimestamp()) {
            $disk->delete([$path, $pathNama]);

            return null;
        }

        $isi = $disk->get($path);
        $nama = trim((string) $disk->get($pathNama));

        if (! is_string($isi) || ! str_starts_with($isi, '%PDF-') || $nama === '') {
            return null;
        }

        return ['isi' => $isi, 'nama' => $nama];
    }

    private function responsPratinjauHilang(): Response
    {
        return response(
            'Pratinjau sudah tidak tersedia. Tutup tab ini, lalu klik "Pratinjau Surat" lagi.',
            404,
            [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }

    /**
     * Header tampilan PDF di tab browser.
     * no-store membuat penampil PDF Chrome gagal memuat ulang berkas.
     *
     * @return array<string, string>
     */
    private function headerPdfInline(string $namaBerkas): array
    {
        $namaAman = str_replace(['"', "\r", "\n"], '', $namaBerkas);

        return [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$namaAman.'"',
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ];
    }

    /**
     * Buang unggahan berkas dari isian formulir agar hanya data teks yang diproses.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function bersihkanIsian(array $data): array
    {
        $bersih = [];
        foreach ($data as $kunci => $nilai) {
            if ($nilai instanceof UploadedFile) {
                continue;
            }
            $bersih[$kunci] = is_array($nilai) ? $this->bersihkanIsian($nilai) : $nilai;
        }

        return $bersih;
    }

    /**
     * Tampilkan detail status pengajuan lengkap (Ringkasan, Berkas, Riwayat, Linimasa, Dokumen).
     */
    public function show(Pengajuan $pengajuan): View
    {
        Gate::authorize('view', $pengajuan);

        $pengajuan->load([
            'user.profilMahasiswa.prodi',
            'user.profilDosen.prodi',
            'layanan.kolom' => fn ($q) => $q->orderBy('urutan'),
            'layanan.persyaratan' => fn ($q) => $q->orderBy('urutan'),
            'statusPersyaratan.persyaratan',
            'berkas.persyaratan',
            'anggotaKelompok',
            'linimasa.pelaku',
            'dokumenSah',
            'dokumenSahSemua.berkas',
        ]);

        $user = Auth::user();
        $isDosen = $this->isKonteksDosen($user) || $pengajuan->layanan?->kelompok === 'dosen';
        $rutePrefix = $isDosen ? 'dasbor.dosen' : 'dasbor.mahasiswa';
        $ruteDaftar = $isDosen ? 'dasbor.dosen.pengajuan' : 'dasbor.mahasiswa.layanan-saya';

        return view('dasbor.mahasiswa.detail-pengajuan', [
            'pengajuan' => $pengajuan,
            'layanan' => $pengajuan->layanan,
            'statusPersyaratan' => $pengajuan->statusPersyaratan->keyBy('persyaratan_id'),
            'berkasAktif' => $pengajuan->berkas->where('aktif', true)->keyBy('persyaratan_id'),
            'riwayatPenolakanRevisi' => $pengajuan->riwayatAlasanRevisiDanPenolakan(),
            'rincianForm' => $pengajuan->rincianFormUntukTampilan([
                'nama',
                'nim',
                'nidn',
                'prodi',
                'semester',
                'tahun_akademik',
                'anggota_kelompok',
                'kontak_simpan',
                'kontak_cetak',
                'whatsapp_simpan',
                'whatsapp_cetak',
            ]),
            'isDosen' => $isDosen,
            'rutePrefix' => $rutePrefix,
            'ruteDaftar' => $ruteDaftar,
        ]);
    }

    /**
     * Batalkan pengajuan oleh pemohon.
     */
    public function batalkan(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        Gate::authorize('batalkan', $pengajuan);

        $alasan = $request->input('alasan', 'Dibatalkan oleh pemohon.');
        $this->pengajuanService->batalkanPengajuan($pengajuan, Auth::user(), $alasan);
        $rutePrefix = ($this->isKonteksDosen(Auth::user()) || $pengajuan->layanan?->kelompok === 'dosen')
            ? 'dasbor.dosen'
            : 'dasbor.mahasiswa';

        return redirect()->route("{$rutePrefix}.pengajuan.show", $pengajuan->id)
            ->with('status', 'Pengajuan berhasil dibatalkan.');
    }

    /**
     * Kirim ulang pengajuan berstatus Ditolak / Perlu Revisi setelah pemohon memperbaiki berkas pada halaman detail.
     */
    public function kirimRevisi(Pengajuan $pengajuan): RedirectResponse
    {
        Gate::authorize('update', $pengajuan);

        $user = Auth::user();
        $pengajuanDiperbarui = $this->transisiStatusService->unggahRevisi($pengajuan, $user);

        $rutePrefix = ($this->isKonteksDosen($user) || $pengajuan->layanan?->kelompok === 'dosen')
            ? 'dasbor.dosen'
            : 'dasbor.mahasiswa';

        return redirect()->route("{$rutePrefix}.pengajuan.show", $pengajuanDiperbarui->id)
            ->with('status', "Perbaikan pengajuan tiket {$pengajuanDiperbarui->nomor_tiket} berhasil dikirim ulang dan masuk kembali ke antrean verifikasi.");
    }

    /**
     * Buat draf pengajuan ulang yang mewarisi data dan tertaut ke pengajuan sebelumnya.
     */
    public function ajukanUlang(Pengajuan $pengajuan): RedirectResponse
    {
        $user = Auth::user();
        if ($pengajuan->user_id !== $user->id) {
            abort(403, 'Anda tidak berwenang mengajukan ulang permohonan ini.');
        }

        $layanan = $pengajuan->layanan;
        $rutePrefix = ($this->isKonteksDosen($user) || $layanan?->kelompok === 'dosen')
            ? 'dasbor.dosen'
            : 'dasbor.mahasiswa';

        if ($pengajuan->status === StatusPengajuan::PerluRevisi) {
            return redirect()->route("{$rutePrefix}.ajukan.edit", [
                'layanan' => $layanan->slug,
                'pengajuan' => $pengajuan->id,
            ])->with('status', 'Pengajuan ini berstatus Perlu Revisi. Silakan perbaiki langsung pada tiket yang sama tanpa membuat tiket baru.');
        }

        $turnitinTidakLolos = ($pengajuan->snapshot_data['hasil_turnitin']['status_kelolosan'] ?? null) === 'TIDAK LOLOS';
        if (! in_array($pengajuan->status, [StatusPengajuan::Ditolak, StatusPengajuan::Dibatalkan], true) && ! $turnitinTidakLolos) {
            return back()->with('error', 'Hanya pengajuan yang ditolak, dibatalkan, atau hasil Turnitin belum lolos yang dapat diajukan ulang sebagai tiket baru.');
        }

        $snapshotLama = $pengajuan->snapshot_data ?? [];
        $dataFormLama = $snapshotLama['data_form'] ?? [];

        $pengajuanKe = ((int) ($dataFormLama['pengajuan_ke'] ?? 1)) + 1;
        $dataFormBaru = $dataFormLama;
        $dataFormBaru['pengajuan_ke'] = $pengajuanKe;
        $dataFormBaru['pengajuan_sebelumnya_id'] = $pengajuan->id;
        unset($dataFormBaru['hasil_turnitin']);

        $snapshotBaru = $snapshotLama;
        $snapshotBaru['data_form'] = $dataFormBaru;
        unset($snapshotBaru['hasil_turnitin']);

        $drafBaru = Pengajuan::create([
            'user_id' => $user->id,
            'layanan_id' => $pengajuan->layanan_id,
            'pengajuan_sebelumnya_id' => $pengajuan->id,
            'status' => StatusPengajuan::Draf,
            'langkah_saat_ini' => 'isi_formulir',
            'snapshot_data' => $snapshotBaru,
        ]);

        // Wariskan berkas pendukung non-naskah (mahasiswa wajib mengunggah naskah revisi)
        foreach ($pengajuan->berkas()->where('aktif', true)->get() as $oldBerkas) {
            if ($oldBerkas->persyaratan?->kode_slot !== 'turnitin_naskah' && $oldBerkas->persyaratan?->kelas_berkas !== KelasBerkas::Admin) {
                Berkas::create([
                    'pengajuan_id' => $drafBaru->id,
                    'persyaratan_id' => $oldBerkas->persyaratan_id,
                    'jenis' => $oldBerkas->jenis,
                    'nama_asli' => $oldBerkas->nama_asli,
                    'path_privat' => $oldBerkas->path_privat,
                    'mime' => $oldBerkas->mime,
                    'ukuran' => $oldBerkas->ukuran,
                    'hash_sha256' => $oldBerkas->hash_sha256,
                    'versi' => 1,
                    'aktif' => true,
                    'sensitif' => false,
                    'diunggah_oleh' => $user->id,
                ]);
            }
        }

        $rutePrefix = ($this->isKonteksDosen($user) || $layanan->kelompok === 'dosen')
            ? 'dasbor.dosen'
            : 'dasbor.mahasiswa';

        return redirect()->route("{$rutePrefix}.ajukan.edit", [
            'layanan' => $layanan->slug,
            'pengajuan' => $drafBaru->id,
        ])->with('status', 'Draf pengajuan ulang berhasil dibuat. Silakan periksa data dan unggah naskah revisi.');
    }
}
