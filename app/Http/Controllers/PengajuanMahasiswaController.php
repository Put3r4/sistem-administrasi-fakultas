<?php

namespace App\Http\Controllers;

use App\Enums\JenisJabatan;
use App\Enums\KelasBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Models\Berkas;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\PersyaratanLayanan;
use App\Models\User;
use App\Services\ContohDokumenRegistry;
use App\Services\CutiMahasiswaService;
use App\Services\PenerbitanService;
use App\Services\PengajuanService;
use App\Services\PengaturanService;
use App\Services\PersetujuanTtdLuarService;
use App\Services\RemedialService;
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
            $kodeTambahanDosen = ['05_peminjaman_gedung', '05_rekomendasi_prodi'];
            if ($user && $user->apakahPimpinanProdiAktif()) {
                $kodeTambahanDosen[] = '05_kunjungan_industri';
            }

            $query->where(function ($q) use ($kodeTambahanDosen) {
                $q->whereIn('kelompok', ['dosen', 'fasilitas'])
                    ->orWhereIn('kode', $kodeTambahanDosen);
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
        $varian = $request->query('varian');

        if ($varian === null || (is_string($varian) && trim($varian) === '')) {
            $varian = ContohDokumenRegistry::VARIAN_UTAMA;
            $audiens = $this->tentukanAudiensKatalog(Auth::user());

            if ($audiens === 'dosen') {
                if ($layanan->kode === '05_rekomendasi_prodi' && $contohDokumen->pathUntuk($layanan, 'dosen') !== null) {
                    $varian = 'dosen';
                } elseif ($layanan->kode === '05_kunjungan_industri' && $contohDokumen->pathUntuk($layanan, 'prodi') !== null) {
                    $varian = 'prodi';
                }
            }
        }

        $path = is_string($varian) ? $contohDokumen->pathUntuk($layanan, $varian) : null;

        if ($path === null) {
            abort(404, "Pratinjau template untuk layanan '{$layanan->nama}' belum tersedia.");
        }

        return response()->file($path, $this->headerPdfInline('Template_'.$layanan->slug.'.pdf'));
    }

    /**
     * Unduh template formulir untuk slot persyaratan (siap diisi/TTD pihak luar).
     * Khusus slot formulir aktif kembali (Layanan 11), PDF dibuat dinamis mengikuti isian pemohon
     * dengan ruang QR TTD elektronik Dekan tetap dikosongkan sebelum diverifikasi & diterbitkan sah.
     */
    public function unduhTemplate(
        Request $request,
        PersyaratanLayanan $persyaratan,
        TemplatePersyaratanService $templateService,
        PenerbitanService $penerbitan
    ): BinaryFileResponse|Response {
        $user = Auth::user();
        abort_unless($user, 403, 'Masuk terlebih dahulu untuk mengunduh template.');

        if ($this->adalahTemplateDinamisFormulirTtd($persyaratan)) {
            return $this->responsFormulirTtdDinamis($request, $user, $persyaratan, $penerbitan, unduh: true);
        }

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
     * Unduh PDF formulir dinamis dari isian yang sedang diubah di layar (tanpa menyimpan draf dan tanpa QR Dekan).
     */
    public function unduhTemplateDinamis(
        Request $request,
        PersyaratanLayanan $persyaratan,
        PenerbitanService $penerbitan
    ): Response {
        $user = Auth::user();
        abort_unless($user, 403, 'Masuk terlebih dahulu untuk mengunduh template.');
        abort_unless($this->adalahTemplateDinamisFormulirTtd($persyaratan), 404, 'Template dinamis tidak tersedia untuk persyaratan ini.');

        return $this->responsFormulirTtdDinamis($request, $user, $persyaratan, $penerbitan, unduh: true);
    }

    /**
     * Tampilkan pratinjau PDF template formulir untuk slot persyaratan secara inline di browser.
     * Khusus slot formulir aktif kembali (Layanan 11), PDF dibuat dinamis mengikuti isian pemohon tanpa QR Dekan.
     */
    public function lihatTemplate(
        Request $request,
        PersyaratanLayanan $persyaratan,
        TemplatePersyaratanService $templateService,
        PenerbitanService $penerbitan
    ): BinaryFileResponse|Response {
        $user = Auth::user();
        abort_unless($user, 403, 'Masuk terlebih dahulu untuk melihat template.');

        if ($this->adalahTemplateDinamisFormulirTtd($persyaratan)) {
            return $this->responsFormulirTtdDinamis($request, $user, $persyaratan, $penerbitan, unduh: false);
        }

        $path = $templateService->pathPratinjauUntuk($persyaratan, $user);
        if ($path === null) {
            abort(404, "Pratinjau template untuk persyaratan '{$persyaratan->nama_persyaratan}' belum tersedia.");
        }

        $namaAsli = 'Template_'.str_replace(' ', '_', $persyaratan->kode_slot).'.pdf';

        return response()->file($path, $this->headerPdfInline($namaAsli));
    }

    /**
     * Render pratinjau PDF formulir dinamis dari isian di layar, simpan sementara,
     * lalu arahkan dengan 303 ke URL GET agar penampil PDF Chrome dapat memuat ulang dengan aman.
     */
    public function lihatTemplateDinamis(
        Request $request,
        PersyaratanLayanan $persyaratan,
        PenerbitanService $penerbitan
    ): Response|RedirectResponse {
        $user = Auth::user();
        abort_unless($user, 403, 'Masuk terlebih dahulu untuk melihat template.');
        abort_unless($this->adalahTemplateDinamisFormulirTtd($persyaratan), 404, 'Template dinamis tidak tersedia untuk persyaratan ini.');

        $hasil = $this->renderBinaryFormulirTtd($request, $user, $persyaratan, $penerbitan);
        if ($hasil instanceof Response) {
            return $hasil;
        }

        $token = Str::random(40);
        $disk = Storage::disk('local');
        $disk->put($this->pathPratinjau($user->id, $token), $hasil['isi']);
        $disk->put($this->pathNamaPratinjau($user->id, $token), $hasil['nama']);

        return redirect()->route('layanan.template-lihat.tampil', [
            'persyaratan' => $persyaratan,
            'token' => $token,
        ], 303);
    }

    /**
     * Sajikan PDF formulir dinamis sementara lewat GET menggunakan token milik pemohon.
     */
    public function tampilTemplateDinamis(PersyaratanLayanan $persyaratan, string $token): Response
    {
        $user = Auth::user();
        abort_unless($user, 403, 'Masuk terlebih dahulu untuk melihat template.');
        abort_unless($this->adalahTemplateDinamisFormulirTtd($persyaratan), 404, 'Template dinamis tidak tersedia untuk persyaratan ini.');

        if (! preg_match('/^[A-Za-z0-9]{20,80}$/', $token)) {
            return $this->responsPratinjauHilang();
        }

        $tersimpan = $this->ambilPratinjau($user->id, $token);
        if ($tersimpan === null) {
            return $this->responsPratinjauHilang();
        }

        return response($tersimpan['isi'], 200, $this->headerPdfInline($tersimpan['nama']));
    }

    private function adalahTemplateDinamisFormulirTtd(PersyaratanLayanan $persyaratan): bool
    {
        $persyaratan->loadMissing('layanan');
        $kode = $persyaratan->layanan?->kode;
        $slot = $persyaratan->kode_slot;

        return ($slot === 'aktif_formulir_ttd' && $kode === '11')
            || ($slot === 'cuti_formulir_ttd' && $kode === '10')
            || ($slot === 'pindah_formulir_paraf' && $kode === '12');
    }

    private function responsFormulirTtdDinamis(
        Request $request,
        User $user,
        PersyaratanLayanan $persyaratan,
        PenerbitanService $penerbitan,
        bool $unduh
    ): Response {
        $hasil = $this->renderBinaryFormulirTtd($request, $user, $persyaratan, $penerbitan);
        if ($hasil instanceof Response) {
            return $hasil;
        }

        if ($unduh) {
            $namaAman = str_replace(['"', "\r", "\n"], '', $hasil['nama']);

            return response($hasil['isi'], 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$namaAman.'"',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $header = $this->headerPdfInline($hasil['nama']);
        $header['Cache-Control'] = 'private, no-cache, must-revalidate';

        return response($hasil['isi'], 200, $header);
    }

    /**
     * @return array{isi: string, nama: string}|Response
     */
    private function renderBinaryFormulirTtd(
        Request $request,
        User $user,
        PersyaratanLayanan $persyaratan,
        PenerbitanService $penerbitan
    ): array|Response {
        $persyaratan->loadMissing('layanan');
        $layanan = $persyaratan->layanan;
        abort_unless($layanan !== null, 404, 'Layanan untuk persyaratan ini tidak ditemukan.');

        $pengajuanTersimpan = $this->cariPengajuanMilikPemohon($request, $user, $persyaratan);
        $dataForm = $this->ekstrakDataFormulirTtd($request, $persyaratan);

        try {
            $binary = match ($persyaratan->kode_slot) {
                'aktif_formulir_ttd' => $penerbitan->pdfFormulirAktifKembaliPemohon($user, $layanan, $dataForm, $pengajuanTersimpan)->output(),
                'cuti_formulir_ttd' => $penerbitan->pdfFormulirCutiPemohon($user, $layanan, $dataForm, $pengajuanTersimpan)->output(),
                'pindah_formulir_paraf' => $penerbitan->pdfFormulirPindahPemohon($user, $layanan, $dataForm, $pengajuanTersimpan)->output(),
                default => throw new \RuntimeException('Slot formulir dinamis tidak dikenali.'),
            };
        } catch (\Throwable $e) {
            report($e);

            return response(
                'Formulir PDF gagal dibuat. Periksa isian formulir lalu coba lagi.',
                422,
                ['Content-Type' => 'text/plain; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']
            );
        }

        if (! str_starts_with($binary, '%PDF-')) {
            return response(
                'Formulir PDF gagal dibuat. Periksa isian formulir lalu coba lagi.',
                422,
                ['Content-Type' => 'text/plain; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']
            );
        }

        return [
            'isi' => $binary,
            'nama' => $this->namaBerkasFormulirTtd($user, $persyaratan),
        ];
    }

    private function cariPengajuanMilikPemohon(Request $request, User $user, PersyaratanLayanan $persyaratan): ?Pengajuan
    {
        $rawId = $request->input('pengajuan');
        if (! is_scalar($rawId)) {
            return null;
        }

        $teksId = trim((string) $rawId);
        if ($teksId === '' || ! Str::isUuid($teksId)) {
            return null;
        }

        return Pengajuan::query()
            ->whereKey($teksId)
            ->where('user_id', $user->id)
            ->where('layanan_id', $persyaratan->layanan_id)
            ->first();
    }

    /**
     * @return array<string, string>
     */
    private function ekstrakDataFormulirTtd(Request $request, PersyaratanLayanan $persyaratan): array
    {
        $batasKolom = match ($persyaratan->kode_slot) {
            'aktif_formulir_ttd' => [
                'kategori_pemohon' => 120,
                'nomor_surat_cuti' => 120,
                'semester_aktif' => 30,
                'tahun_akademik_aktif' => 30,
                'alasan_pengaktifan' => 2000,
                'alamat' => 500,
            ],
            'cuti_formulir_ttd' => [
                'sks_lulus' => 10,
                'ipk' => 10,
                'durasi_semester' => 30,
                'semester_mulai' => 30,
                'tahun_akademik_mulai' => 30,
                'alasan_cuti' => 2000,
                'alamat' => 500,
            ],
            'pindah_formulir_paraf' => [
                'sks_lulus' => 10,
                'ipk' => 10,
                'universitas_tujuan' => 200,
                'prodi_tujuan' => 200,
                'semester_pindah' => 30,
                'tahun_akademik_pindah' => 30,
                'alasan_pindah' => 2000,
                'alamat' => 500,
            ],
            default => [],
        };

        $data = [];
        foreach ($batasKolom as $kolom => $maksPanjang) {
            if (! $request->exists($kolom)) {
                continue;
            }

            $nilai = $request->input($kolom);
            if ($nilai === null) {
                $data[$kolom] = '';

                continue;
            }

            if (! is_scalar($nilai)) {
                continue;
            }

            $data[$kolom] = mb_substr(trim((string) $nilai), 0, $maksPanjang);
        }

        return $data;
    }

    private function namaBerkasFormulirTtd(User $user, PersyaratanLayanan $persyaratan): string
    {
        $user->loadMissing('profilMahasiswa');
        $nim = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($user->profilMahasiswa?->nim ?? ''));
        $awalan = match ($persyaratan->kode_slot) {
            'cuti_formulir_ttd' => 'Formulir_Cuti_Akademik',
            'pindah_formulir_paraf' => 'Formulir_Pindah_Universitas',
            default => 'Formulir_Aktif_Kuliah_Kembali',
        };

        return $awalan.($nim !== '' ? '_'.$nim : '').'.pdf';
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

        $query = Pengajuan::with(['layanan', 'dokumenSahSemua.berkas', 'dokumenTerbitAktifSemua.berkas'])
            ->where('user_id', $user->id)
            ->latest();

        if ($status && $status !== 'semua') {
            $query->where('status', $status);
        } else {
            // Filter Semua: sembunyikan riwayat Dibatalkan (buka lewat filter Arsip).
            $query->where('status', '!=', StatusPengajuan::Dibatalkan);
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
            'total' => Pengajuan::where('user_id', $user->id)
                ->where('status', '!=', StatusPengajuan::Dibatalkan)
                ->count(),
            'berjalan' => Pengajuan::where('user_id', $user->id)
                ->where(function ($q): void {
                    $q->whereIn('status', [
                        StatusPengajuan::Diajukan,
                        StatusPengajuan::DalamVerifikasi,
                        StatusPengajuan::MenungguTtdLuar,
                        StatusPengajuan::MenungguKonfirmasiAkhir,
                    ])
                        ->orWhere(function ($sub): void {
                            $sub->where('status', StatusPengajuan::Disetujui)
                                ->whereHas('layanan', fn ($lq) => $lq->where('kerangka_pdf', '!=', 'tanpa_dokumen'))
                                ->whereDoesntHave('dokumenSah');
                        });
                })
                ->count(),
            'perlu_revisi' => Pengajuan::where('user_id', $user->id)->whereIn('status', [StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak])->count(),
            'selesai' => Pengajuan::where('user_id', $user->id)->whereIn('status', [StatusPengajuan::Diterbitkan, StatusPengajuan::Selesai])->count(),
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
            abort_unless((int) $pengajuan->user_id === (int) $user->id, 403, 'Anda tidak memiliki hak untuk mengakses pengajuan ini.');
            abort_unless((int) $pengajuan->layanan_id === (int) $layanan->id, 404);
            if (! in_array($pengajuan->status, [StatusPengajuan::Draf, StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak], true)) {
                return redirect()->route("{$rutePrefix}.pengajuan.show", $pengajuan->id)
                    ->with('warning', 'Pengajuan ini telah diserahkan dan tidak dapat diubah sebagai draf.');
            }
            $pengajuan->loadMissing(['berkasAktif', 'statusPersyaratan', 'pengajuanSebelumnya', 'yudisium']);
        } else {
            // Cek apakah ada draf yang belum diajukan untuk layanan ini
            $pengajuan = Pengajuan::where('user_id', $user->id)
                ->where('layanan_id', $layanan->id)
                ->where('status', StatusPengajuan::Draf)
                ->with(['berkasAktif', 'statusPersyaratan', 'pengajuanSebelumnya', 'yudisium'])
                ->latest()
                ->first();
        }

        // Yudisium: isian data hanya di menu Pendaftaran Yudisium sampai PA menyetujui.
        if (($layanan->kode === '15_16' || $layanan->slug === 'yudisium') && ! $isDosen) {
            $revisiFakultas = $pengajuan && in_array($pengajuan->status, [StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak], true);
            $tahapMentah = $pengajuan?->yudisium?->tahap;
            $tahapYudisium = $tahapMentah instanceof TahapYudisium
                ? $tahapMentah
                : (TahapYudisium::tryFrom((string) ($tahapMentah ?? '')) ?? TahapYudisium::Persiapan);
            $siapFakultas = $tahapYudisium === TahapYudisium::SiapDiajukan;

            if (! $revisiFakultas && ! $siapFakultas) {
                return redirect()
                    ->route('dasbor.mahasiswa.yudisium')
                    ->with('status', 'Isi data yudisium dan kirim ke Dosen PA lewat menu Pendaftaran Yudisium. Setelah disetujui, unggah Daftar Persyaratan di sini.');
            }
        }

        $layanan->load([
            'kolom' => fn ($q) => $q->where('aktif', true)->orderBy('urutan'),
            'persyaratan' => fn ($q) => $q->orderBy('urutan'),
            'langkah' => fn ($q) => $q->orderBy('urutan'),
        ]);

        $user->load(['profilMahasiswa.prodi', 'profilDosen.prodi']);

        $jabatanProdiAktif = $isDosen ? $user->jabatanPimpinanProdiAktif() : null;
        $layananAtasNama = in_array($layanan->kode, ['05_data_penelitian', '05_kunjungan_industri', '05_rekomendasi_prodi'], true);
        $kunciAtasNamaProdi = $isDosen && $layanan->kode === '05_kunjungan_industri' && $jabatanProdiAktif !== null;
        $bolehPilihAtasNamaProdi = $isDosen && $layanan->kode === '05_rekomendasi_prodi' && $jabatanProdiAktif !== null;

        if ($layananAtasNama && ! $bolehPilihAtasNamaProdi) {
            $layanan->setRelation('kolom', $layanan->kolom->reject(fn ($kolom) => $kolom->nama_kolom === 'atas_nama')->values());
        }

        $infoJabatanProdi = null;
        if ($jabatanProdiAktif !== null) {
            $jenisJabatan = $jabatanProdiAktif->jenis instanceof JenisJabatan
                ? $jabatanProdiAktif->jenis
                : JenisJabatan::from((string) $jabatanProdiAktif->jenis);
            $infoJabatanProdi = [
                'jabatan' => $jenisJabatan->label(),
                'prodi' => $jabatanProdiAktif->prodi?->nama ?? $user->profilDosen?->prodi?->nama ?? '',
            ];
        }

        $riwayatPenolakanRevisi = $pengajuan ? $pengajuan->riwayatAlasanRevisiDanPenolakan() : [];
        $kuotaCuti = ($layanan->kode === '10' || $layanan->slug === 'cuti-akademik')
            ? $this->pengajuanService->ringkasanKuotaCuti($user, $layanan, $pengajuan?->id)
            : null;
        $buktiCutiOtomatis = in_array($layanan->kode, ['10', '11'], true)
            || in_array($layanan->slug, ['cuti-akademik', 'aktif-kuliah-kembali'], true)
            ? app(CutiMahasiswaService::class)->cariDokumenCutiResmiTerakhir($user, $pengajuan?->id)
            : null;

        if ($pengajuan && $buktiCutiOtomatis !== null) {
            $kodeSlotAuto = ($layanan->kode === '11' || $layanan->slug === 'aktif-kuliah-kembali')
                ? 'aktif_surat_cuti'
                : 'cuti_ket_fakultas';
            $syaratAuto = $layanan->persyaratan->firstWhere('kode_slot', $kodeSlotAuto);
            if ($syaratAuto !== null) {
                app(CutiMahasiswaService::class)->tautkanBerkasCutiOtomatisKePengajuan($pengajuan, $syaratAuto, $user);
                $pengajuan->load('berkasAktif');
            }
        }

        $pemeriksaanTurnitinKe = ($layanan->kode === '13' || $layanan->slug === 'cek-turnitin')
            ? $this->pengajuanService->hitungPemeriksaanTurnitinKe($user, $layanan, $pengajuan)
            : null;

        $isCuti = $layanan->kode === '10' || $layanan->slug === 'cuti-akademik';
        $riwayatCutiOtomatis = $isCuti
            ? app(CutiMahasiswaService::class)->ringkasanRiwayatCutiOtomatis($user, $pengajuan?->id)
            : null;
        $konfigTtdLuar = $layanan->butuhTtdLuarPascaDekan()
            ? app(PersetujuanTtdLuarService::class)->konfigurasiAlur($layanan)
            : null;
        $pengaturanCuti = $isCuti
            ? [
                'tarif_per_semester' => app(PengaturanService::class)->biayaCutiUntukProdi(
                    $user->profilMahasiswa?->prodi_id !== null ? (int) $user->profilMahasiswa->prodi_id : null
                ),
                'prodi_nama' => $user->profilMahasiswa?->prodi?->nama ?? '',
                'rekening' => app(PengaturanService::class)->rekeningCuti(),
            ]
            : null;

        $isRemedial = $layanan->kode === '17_18' || $layanan->slug === 'remedial';
        $ktmProfilOtomatis = $isRemedial
            ? app(RemedialService::class)->cariBerkasKtmProfil($user)
            : null;
        $pengaturanRemedial = $isRemedial
            ? [
                'tarif_per_sks' => app(PengaturanService::class)->biayaRemedialPerSks(),
                'rekening' => app(PengaturanService::class)->rekeningRemedial(),
            ]
            : null;

        if ($isRemedial && $pengajuan && $ktmProfilOtomatis !== null) {
            $syaratKtm = $layanan->persyaratan->firstWhere('kode_slot', RemedialService::SLOT_KTM);
            if ($syaratKtm !== null) {
                app(RemedialService::class)->tautkanKtmOtomatisKePengajuan($pengajuan, $syaratKtm, $user);
                $pengajuan->load('berkasAktif');
            }
        }

        return view('dasbor.mahasiswa.buat-pengajuan', [
            'layanan' => $layanan,
            'pengajuan' => $pengajuan,
            'user' => $user,
            'riwayatPenolakanRevisi' => $riwayatPenolakanRevisi,
            'kuotaCuti' => $kuotaCuti,
            'buktiCutiOtomatis' => $buktiCutiOtomatis,
            'riwayatCutiOtomatis' => $riwayatCutiOtomatis,
            'konfigTtdLuar' => $konfigTtdLuar,
            'pengaturanCuti' => $pengaturanCuti,
            'ktmProfilOtomatis' => $ktmProfilOtomatis,
            'pengaturanRemedial' => $pengaturanRemedial,
            'pemeriksaanTurnitinKe' => $pemeriksaanTurnitinKe,
            'isDosen' => $isDosen,
            'kunciAtasNamaProdi' => $kunciAtasNamaProdi,
            'infoJabatanProdi' => $infoJabatanProdi,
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

        $isRemedial = $layanan->kode === '17_18' || $layanan->slug === 'remedial';
        if ($layanan->kerangka_pdf === 'tanpa_dokumen' && ! $isRemedial) {
            abort(400, 'Layanan ini berjenis input-only (tanpa dokumen dinas).');
        }

        $dataForm = $this->bersihkanIsian($request->except(['_token', 'berkas']));

        // Yudisium fase fakultas: isian kolom ada di snapshot menu Pendaftaran Yudisium.
        if ($layanan->kode === '15_16' || $layanan->slug === 'yudisium') {
            $drafYudisium = Pengajuan::query()
                ->where('user_id', $user->id)
                ->where('layanan_id', $layanan->id)
                ->latest('created_at')
                ->first();
            $snapshotForm = $drafYudisium?->snapshot_data['data_form'] ?? [];
            if (is_array($snapshotForm) && $snapshotForm !== []) {
                $dataForm = array_merge($snapshotForm, $dataForm);
            }
        }

        $galatIpk = $this->pengajuanService->validasiIpkTerisi($layanan, $dataForm);
        if ($galatIpk !== []) {
            return response(
                implode(' ', $galatIpk),
                422,
                ['Content-Type' => 'text/plain; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']
            );
        }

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

        $isDosen = $this->isKonteksDosen($user) || $layanan->kelompok === 'dosen';

        try {
            // output() merender di sini, bukan di dalam stream, supaya galat tidak
            // terkirim sebagai tubuh PDF yang rusak setelah header application/pdf.
            $binary = $isRemedial
                ? app(RemedialService::class)->renderPdfPratinjau($user, $dataForm)->output()
                : $penerbitan->pdfPratinjauPemohon($user, $layanan, $dataForm, $kunci, $isDosen)->output();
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

        if ($pengajuan) {
            Gate::authorize('update', $pengajuan);
            abort_unless((int) $pengajuan->layanan_id === (int) $layanan->id, 404);
        }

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
            $draf->loadMissing('yudisium');
            $tahapYudisium = $draf->yudisium?->tahap;
            $tahapVal = $tahapYudisium instanceof TahapYudisium
                ? $tahapYudisium->value
                : (string) ($tahapYudisium ?? TahapYudisium::Persiapan->value);
            if ($draf->yudisium === null || in_array($tahapVal, [TahapYudisium::Persiapan->value, TahapYudisium::RevisiMahasiswa->value], true)) {
                $this->yudisiumService->daftarkanYudisium($draf, $dataForm, $user);
            }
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

        if ($pengajuan) {
            Gate::authorize('update', $pengajuan);
            abort_unless((int) $pengajuan->layanan_id === (int) $layanan->id, 404);
        }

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
            'pengajuanSebelumnya',
            'statusPersyaratan.persyaratan',
            'berkas.persyaratan',
            'berkas.diunggahOleh',
            'anggotaKelompok',
            'linimasa.pelaku',
            'dokumenSah',
            'dokumenSahSemua.berkas',
            'dokumenTerbitAktif.berkas',
            'dokumenTerbitAktifSemua.berkas',
            'dokumenFormulirRemedial',
        ]);

        $user = Auth::user();
        $isDosen = $this->isKonteksDosen($user) || $pengajuan->layanan?->kelompok === 'dosen';
        $rutePrefix = $isDosen ? 'dasbor.dosen' : 'dasbor.mahasiswa';
        $ruteDaftar = $isDosen ? 'dasbor.dosen.pengajuan' : 'dasbor.mahasiswa.layanan-saya';
        $laporanTurnitin = $pengajuan->layanan?->kode === '13'
            ? $pengajuan->resolusiLaporanTurnitin()
            : ['aktif' => null, 'riwayat' => collect()];

        $ttdLuarService = app(PersetujuanTtdLuarService::class);
        $butuhTtdLuar = $pengajuan->butuhAlurTtdLuar();

        return view('dasbor.mahasiswa.detail-pengajuan', [
            'pengajuan' => $pengajuan,
            'layanan' => $pengajuan->layanan,
            'statusPersyaratan' => $pengajuan->statusPersyaratan->keyBy('persyaratan_id'),
            'berkasAktif' => $pengajuan->berkas->where('aktif', true)->keyBy('persyaratan_id'),
            'laporanTurnitinAktif' => $laporanTurnitin['aktif'],
            'butuhTtdLuar' => $butuhTtdLuar,
            'konfigTtdLuar' => $butuhTtdLuar ? $ttdLuarService->konfigurasiAlur($pengajuan) : null,
            'dataTtdLuar' => $butuhTtdLuar ? $ttdLuarService->dataPengesahan($pengajuan) : [],
            'syaratScanTtdLuar' => $butuhTtdLuar ? $ttdLuarService->persyaratanPascaPersetujuanUtama($pengajuan) : null,
            'berkasScanTtdLuar' => $butuhTtdLuar ? $ttdLuarService->berkasScanAktif($pengajuan) : null,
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
     * Unggah & kirim scan persetujuan berparaf oleh pemohon pada Tahap Kirim Persetujuan (Langkah 3).
     */
    public function kirimPersetujuan(
        Request $request,
        Pengajuan $pengajuan,
        PersetujuanTtdLuarService $ttdLuarService
    ): RedirectResponse {
        $user = Auth::user();
        abort_unless($user && (int) $pengajuan->user_id === (int) $user->id, 403, 'Anda tidak berwenang mengirim scan persetujuan pada pengajuan ini.');

        $request->validate([
            'berkas' => ['nullable', 'file', 'max:5120'],
        ], [
            'berkas.file' => 'Berkas scan persetujuan tidak valid.',
            'berkas.max' => 'Ukuran berkas scan persetujuan maksimal 5 MB.',
        ]);

        $pengajuanDiperbarui = $ttdLuarService->kirimScanPersetujuan(
            pengajuan: $pengajuan,
            pemohon: $user,
            file: $request->file('berkas')
        );

        $rutePrefix = ($this->isKonteksDosen($user) || $pengajuan->layanan?->kelompok === 'dosen')
            ? 'dasbor.dosen'
            : 'dasbor.mahasiswa';

        return redirect()->route("{$rutePrefix}.pengajuan.show", $pengajuanDiperbarui->id)
            ->with('status', "Hasil pindaian persetujuan untuk tiket {$pengajuanDiperbarui->nomor_tiket} berhasil dikirim dan menunggu konfirmasi akhir Admin Fakultas.");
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

        $turnitinTidakLolos = $pengajuan->sudahSelesaiTurnitin()
            && ($pengajuan->snapshot_data['hasil_turnitin']['status_kelolosan'] ?? null) === 'TIDAK LOLOS';
        if (! in_array($pengajuan->status, [StatusPengajuan::Ditolak, StatusPengajuan::Dibatalkan], true) && ! $turnitinTidakLolos) {
            return back()->with('error', 'Hanya pengajuan yang ditolak, dibatalkan, atau hasil Turnitin belum lolos yang dapat diajukan ulang sebagai tiket baru.');
        }

        $snapshotLama = $pengajuan->snapshot_data ?? [];
        $dataFormLama = $snapshotLama['data_form'] ?? [];

        $pengajuanKe = ($layanan?->kode === '13' || $layanan?->slug === 'cek-turnitin')
            ? $this->pengajuanService->hitungPemeriksaanTurnitinKe($user, $layanan)
            : ((int) ($dataFormLama['pengajuan_ke'] ?? 1)) + 1;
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
