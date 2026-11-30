<?php

namespace App\Http\Controllers;

use App\Enums\KelasBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Models\Berkas;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Services\PdfRegistry;
use App\Services\PenerbitanService;
use App\Services\PengajuanService;
use App\Support\DataDummyUi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PengajuanMahasiswaController extends Controller
{
    public function __construct(
        protected PengajuanService $pengajuanService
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
        $isDosen = $user?->punyaPeran(PeranKode::Dosen);
        $isMahasiswa = $user?->punyaPeran(PeranKode::Mahasiswa);

        $query = Layanan::with(['persyaratan', 'jadwal' => function ($q) {
            $q->where('is_active', true);
        }])->where('is_active', true)->orderBy('urutan');

        if ($user) {
            if ($isDosen) {
                $query->whereIn('kelompok', ['dosen', 'fasilitas']);
            } elseif ($isMahasiswa) {
                $query->where('kelompok', '!=', 'dosen');
            }
        }

        if ($kelompok && $kelompok !== 'semua') {
            $query->where('kelompok', $kelompok);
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
        ]);
    }

    /**
     * Tampilkan pratinjau format PDF template layanan sebelum pengajuan dilakukan.
     */
    public function pratinjauTemplate(Layanan $layanan, PenerbitanService $penerbitanService, PdfRegistry $pdfRegistry): Response
    {
        if (! $pdfRegistry->punyaView($layanan)) {
            abort(404, "Pratinjau template untuk layanan '{$layanan->nama}' belum tersedia.");
        }

        $pdf = $penerbitanService->pratinjauTemplate($layanan);

        return $pdf->stream('Template_'.($layanan->slug ?? 'Layanan').'.pdf');
    }

    /**
     * Tampilkan daftar pengajuan "Layanan Saya" milik pemohon yang sedang masuk.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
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
            'perlu_revisi' => Pengajuan::where('user_id', $user->id)->where('status', StatusPengajuan::PerluRevisi)->count(),
            'selesai' => Pengajuan::where('user_id', $user->id)->where('status', StatusPengajuan::Diterbitkan)->count(),
        ];

        return view('dasbor.mahasiswa.layanan-saya', [
            'daftarPengajuan' => $daftarPengajuan,
            'statistik' => $statistik,
            'statusAktif' => $status ?? 'semua',
            'kataKunci' => $cari,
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

        // Jika membuka draf yang sudah ada
        if ($pengajuan) {
            Gate::authorize('view', $pengajuan);
            if (! in_array($pengajuan->status, [StatusPengajuan::Draf, StatusPengajuan::PerluRevisi], true)) {
                return redirect()->route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id)
                    ->with('warning', 'Pengajuan ini telah diserahkan dan tidak dapat diubah sebagai draf.');
            }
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

        $user->load('profilMahasiswa.prodi');

        return view('dasbor.mahasiswa.buat-pengajuan', [
            'layanan' => $layanan,
            'pengajuan' => $pengajuan,
            'user' => $user,
        ]);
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

        return redirect()->route('dasbor.mahasiswa.ajukan.edit', ['layanan' => $layanan->slug, 'pengajuan' => $draf->id])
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
        }

        $pengajuanDiajukan = $this->pengajuanService->ajukan($pengajuan, $dataForm);

        return redirect()->route('dasbor.mahasiswa.pengajuan.show', $pengajuanDiajukan->id)
            ->with('status', "Pengajuan berhasil diserahkan dengan Nomor Tiket {$pengajuanDiajukan->nomor_tiket}.");
    }

    /**
     * Tampilkan detail status pengajuan lengkap (Ringkasan, Berkas, Riwayat, Linimasa, Dokumen).
     */
    public function show(Pengajuan $pengajuan): View
    {
        Gate::authorize('view', $pengajuan);

        $pengajuan->load([
            'user.profilMahasiswa.prodi',
            'layanan.kolom' => fn ($q) => $q->orderBy('urutan'),
            'layanan.persyaratan' => fn ($q) => $q->orderBy('urutan'),
            'statusPersyaratan.persyaratan',
            'berkas.persyaratan',
            'anggotaKelompok',
            'linimasa.aktor',
            'dokumenSah',
        ]);

        return view('dasbor.mahasiswa.detail-pengajuan', [
            'pengajuan' => $pengajuan,
            'layanan' => $pengajuan->layanan,
            'statusPersyaratan' => $pengajuan->statusPersyaratan->keyBy('persyaratan_id'),
            'berkasAktif' => $pengajuan->berkas->where('aktif', true)->keyBy('persyaratan_id'),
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

        return redirect()->route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id)
            ->with('status', 'Pengajuan berhasil dibatalkan.');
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

        return redirect()->route('dasbor.mahasiswa.ajukan.edit', [
            'layanan' => $layanan->slug,
            'pengajuan' => $drafBaru->id,
        ])->with('status', 'Draf pengajuan ulang berhasil dibuat. Silakan periksa data dan unggah naskah revisi.');
    }
}
