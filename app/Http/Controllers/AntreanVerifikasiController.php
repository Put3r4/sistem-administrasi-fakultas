<?php

namespace App\Http\Controllers;

use App\Enums\JenisBerkas;
use App\Enums\KelasBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\Layanan;
use App\Models\LinimasaPengajuan;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Services\NormalisasiService;
use App\Services\PenerbitanService;
use App\Services\TransisiStatusService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AntreanVerifikasiController extends Controller
{
    public function __construct(
        protected TransisiStatusService $transisiStatusService,
        protected PenerbitanService $penerbitanService
    ) {}

    /**
     * Tampilkan daftar antrean verifikasi permohonan fakultas.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin, PeranKode::Dekan, PeranKode::WakilDekan])) {
            abort(403, 'Akses antrean verifikasi hanya untuk staf Tata Usaha dan Pimpinan Fakultas.');
        }

        $layananId = $request->query('layanan_id');
        $status = $request->query('status');
        $cari = $request->query('q');

        $query = Pengajuan::with(['user.profilMahasiswa.prodi', 'layanan', 'diprosesOleh'])
            ->where('status', '!=', StatusPengajuan::Draf)
            ->latest();

        if ($layananId && $layananId !== 'semua') {
            $query->where('layanan_id', $layananId);
        }

        if ($status && $status !== 'semua') {
            $query->where('status', $status);
        }

        if ($cari) {
            $query->where(function ($q) use ($cari) {
                $q->where('nomor_tiket', 'like', "%{$cari}%")
                    ->orWhereHas('user', function ($uq) use ($cari) {
                        $uq->where('name', 'like', "%{$cari}%")
                            ->orWhereHas('profilMahasiswa', fn ($pq) => $pq->where('nim', 'like', "%{$cari}%"));
                    })
                    ->orWhereHas('layanan', function ($lq) use ($cari) {
                        $lq->where('nama', 'like', "%{$cari}%");
                    });
            });
        }

        $daftarAntrean = $query->paginate(15)->withQueryString();

        $statistik = [
            'menunggu' => Pengajuan::where('status', StatusPengajuan::Diajukan)->count(),
            'sedang_proses' => Pengajuan::where('status', StatusPengajuan::DalamVerifikasi)->count(),
            'perlu_revisi' => Pengajuan::where('status', StatusPengajuan::PerluRevisi)->count(),
            'siap_terbit' => Pengajuan::where('status', StatusPengajuan::Disetujui)->count(),
        ];

        $daftarLayanan = Layanan::where('is_active', true)->orderBy('urutan')->get();

        return view('dasbor.admin-fakultas.antrean', [
            'daftarAntrean' => $daftarAntrean,
            'statistik' => $statistik,
            'daftarLayanan' => $daftarLayanan,
            'statusAktif' => $status ?? 'semua',
            'layananDipilih' => $layananId ?? 'semua',
            'kataKunci' => $cari,
        ]);
    }

    /**
     * Tampilkan detail pemeriksaan permohonan antrean verifikasi.
     */
    public function show(Pengajuan $pengajuan): View
    {
        $user = Auth::user();
        Gate::authorize('view', $pengajuan);

        // Jika status masih Diajukan, otomatis kunci atau tandai Dalam Verifikasi
        if ($pengajuan->status === StatusPengajuan::Diajukan && $user->punyaPeran(PeranKode::AdminFakultas)) {
            $pengajuan = $this->transisiStatusService->mulaiVerifikasi($pengajuan, $user);
        }

        $pengajuan->load([
            'user.profilMahasiswa.prodi',
            'layanan.kolom' => fn ($q) => $q->orderBy('urutan'),
            'layanan.persyaratan' => fn ($q) => $q->orderBy('urutan'),
            'statusPersyaratan.persyaratan',
            'berkas.persyaratan',
            'anggotaKelompok',
            'linimasa.pelaku',
            'catatanInternal.user',
            'dokumenSah',
            'diprosesOleh',
        ]);

        return view('dasbor.admin-fakultas.detail-antrean', [
            'pengajuan' => $pengajuan,
            'layanan' => $pengajuan->layanan,
            'statusPersyaratan' => $pengajuan->statusPersyaratan->keyBy('persyaratan_id'),
            'berkasAktif' => $pengajuan->berkas->where('aktif', true)->keyBy('persyaratan_id'),
        ]);
    }

    /**
     * Berikan penilaian per slot persyaratan berkas.
     */
    public function nilaiPersyaratan(Request $request, Pengajuan $pengajuan, PersyaratanLayanan $persyaratan): RedirectResponse
    {
        $statusStr = $request->input('status');
        $statusEnum = $statusStr === 'Sesuai' ? StatusPersyaratan::Sesuai : StatusPersyaratan::Ditolak;
        $catatan = $request->input('catatan_revisi');

        $this->transisiStatusService->nilaiPersyaratan($pengajuan, $persyaratan, $statusEnum, $catatan, Auth::user());

        return back()->with('status', "Status persyaratan '{$persyaratan->nama_persyaratan}' berhasil diperbarui menjadi {$statusStr}.");
    }

    /**
     * Ubah status pengajuan menjadi Perlu Revisi.
     */
    public function mintaRevisi(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_revisi' => 'required|string|min:3',
        ], [
            'alasan_revisi.required' => 'Alasan permintaan revisi wajib diisi.',
        ]);

        $this->transisiStatusService->mintaRevisi($pengajuan, $validated['alasan_revisi'], Auth::user());

        return redirect()->route('dasbor.admin-fakultas.antrean.index')
            ->with('status', "Pengajuan tiket {$pengajuan->nomor_tiket} telah dikembalikan ke pemohon untuk revisi berkas.");
    }

    /**
     * Setujui pengajuan.
     */
    public function setujui(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $catatan = $request->input('catatan_persetujuan');
        $this->transisiStatusService->setujui($pengajuan, Auth::user(), $catatan);

        return redirect()->route('dasbor.admin-fakultas.antrean.show', $pengajuan->id)
            ->with('status', "Pengajuan tiket {$pengajuan->nomor_tiket} berhasil disetujui. Dokumen siap diterbitkan.");
    }

    /**
     * Tolak pengajuan secara definitif.
     */
    public function tolak(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_penolakan' => 'required|string|min:3',
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan pengajuan wajib diisi.',
        ]);

        $this->transisiStatusService->tolak($pengajuan, $validated['alasan_penolakan'], Auth::user());

        return redirect()->route('dasbor.admin-fakultas.antrean.index')
            ->with('status', "Pengajuan tiket {$pengajuan->nomor_tiket} telah ditolak.");
    }

    /**
     * Simpan catatan internal staf.
     */
    public function simpanCatatanInternal(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $catatan = $request->input('catatan');
        $this->transisiStatusService->tambahCatatanInternal($pengajuan, Auth::user(), $catatan);

        return back()->with('status', 'Catatan internal berhasil ditambahkan.');
    }

    /**
     * Lepaskan kunci pemeriksaan pengajuan.
     */
    public function lepaskanKunci(Pengajuan $pengajuan): RedirectResponse
    {
        $this->transisiStatusService->lepaskanKunci($pengajuan, Auth::user());

        return redirect()->route('dasbor.admin-fakultas.antrean.index')
            ->with('status', 'Kunci pemeriksaan pengajuan telah dilepaskan.');
    }

    /**
     * Tampilkan pratinjau PDF bertanda PRATINJAU sebelum penerbitan resmi.
     */
    public function pratinjau(Pengajuan $pengajuan): Response
    {
        if ($pengajuan->layanan?->kerangka_pdf === 'tanpa_dokumen') {
            abort(400, 'Layanan ini berjenis input-only (tanpa dokumen dinas).');
        }

        $pdf = $this->penerbitanService->pratinjau($pengajuan, Auth::user());

        return $pdf->stream('Pratinjau_'.($pengajuan->nomor_tiket ?? 'Draf').'.pdf');
    }

    /**
     * Terbitkan dokumen resmi secara permanen.
     */
    public function terbitkan(Pengajuan $pengajuan): RedirectResponse
    {
        if ($pengajuan->layanan?->kerangka_pdf === 'tanpa_dokumen') {
            return redirect()->route('dasbor.admin-fakultas.antrean.show', $pengajuan->id)
                ->with('error', 'Layanan ini berjenis input-only dan tidak menghasilkan dokumen dinas fisik.');
        }

        $dokumen = $this->penerbitanService->terbitkan($pengajuan, Auth::user());

        return redirect()->route('dasbor.admin-fakultas.antrean.show', $pengajuan->id)
            ->with('status', "Dokumen resmi berhasil diterbitkan dengan nomor {$dokumen->nomor_dokumen}.");
    }

    /**
     * Koreksi semester pemohon pada pengajuan dengan jejak audit dan linimasa.
     */
    public function koreksiSemester(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $user = Auth::user();
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin])) {
            abort(403, 'Anda tidak memiliki wewenang untuk mengoreksi semester pengajuan.');
        }

        $validated = $request->validate([
            'semester' => 'required',
            'alasan_koreksi' => 'required|string|min:3',
        ], [
            'alasan_koreksi.required' => 'Alasan koreksi semester wajib dicatat untuk audit.',
        ]);

        $snapshot = $pengajuan->snapshot_data ?? [];
        $semesterLama = $snapshot['pemohon']['semester'] ?? '-';
        $semesterBaru = app(NormalisasiService::class)->formatSemester($validated['semester']);

        $snapshot['pemohon']['semester'] = $semesterBaru;
        if (isset($snapshot['data_form']['semester'])) {
            $snapshot['data_form']['semester'] = $semesterBaru;
        }

        $pengajuan->snapshot_data = $snapshot;
        $pengajuan->save();

        AuditLog::catat(
            'koreksi_semester',
            'pengajuan',
            (string) $pengajuan->id,
            [
                'nomor_tiket' => $pengajuan->nomor_tiket,
                'semester_lama' => $semesterLama,
                'semester_baru' => $semesterBaru,
                'alasan' => $validated['alasan_koreksi'],
            ],
            $user
        );

        LinimasaPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'status_dari' => $pengajuan->status->value,
            'status_ke' => $pengajuan->status->value,
            'pelaku_id' => $user->id,
            'peran_pelaku' => 'admin_fakultas',
            'aksi' => 'Koreksi Semester',
            'catatan' => "Semester pemohon dikoreksi dari {$semesterLama} menjadi {$semesterBaru}. Alasan: {$validated['alasan_koreksi']}",
            'created_at' => now(),
        ]);

        return back()->with('status', "Semester berhasil dikoreksi menjadi {$semesterBaru}.");
    }

    /**
     * Catat atau koreksi hasil pemeriksaan Turnitin oleh Admin Fakultas.
     */
    public function catatHasilTurnitin(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $user = Auth::user();
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin])) {
            abort(403, 'Hanya Admin Fakultas atau Pimpinan yang berwenang mencatat hasil Turnitin.');
        }

        $snapshot = $pengajuan->snapshot_data ?? [];
        $hasilAda = $snapshot['hasil_turnitin'] ?? null;

        $rules = [
            'persentase_similaritas' => 'required|numeric|min:0|max:100',
            'tanggal_pemeriksaan' => 'required',
            'laporan_turnitin' => 'nullable|file|mimes:pdf|max:10240',
            'catatan' => 'nullable|string',
        ];

        if ($hasilAda) {
            $rules['alasan_koreksi'] = 'required|string|min:3';
        }

        $validated = $request->validate($rules, [
            'persentase_similaritas.required' => 'Persentase kemiripan Turnitin wajib diisi.',
            'persentase_similaritas.numeric' => 'Persentase kemiripan harus berupa angka.',
            'persentase_similaritas.min' => 'Persentase kemiripan minimal 0%.',
            'persentase_similaritas.max' => 'Persentase kemiripan maksimal 100%.',
            'tanggal_pemeriksaan.required' => 'Tanggal pemeriksaan Turnitin wajib diisi.',
            'laporan_turnitin.mimes' => 'Laporan Turnitin harus berupa dokumen format PDF.',
            'laporan_turnitin.max' => 'Ukuran file laporan Turnitin maksimal 10 MB.',
            'alasan_koreksi.required' => 'Alasan koreksi persentase wajib dicatat untuk jejak audit.',
        ]);

        $persen = round((float) $validated['persentase_similaritas'], 1);
        $ambangBatas = (float) config('frs.turnitin.ambang_batas_lolos', 25.0);

        $isLolos = ($persen <= $ambangBatas);
        $statusKelolosan = $isLolos ? 'LOLOS' : 'TIDAK LOLOS';

        // Hitung Kategori & Anjuran (Keputusan D7: 0–25, 26–49, 50–74, 75–100)
        if ($persen <= 25.0) {
            $kategori = 'Tidak Terindikasi Plagiat';
            $anjuran = 'Naskah memenuhi syarat indeks kesamaan dan direkomendasikan untuk melanjutkan ke tahapan akademik berikutnya.';
        } elseif ($persen <= 49.0) {
            $kategori = 'Revisi Minor';
            $anjuran = 'Disarankan melakukan sitasi ulang dan parafrase pada bagian yang terindikasi memiliki kesamaan minor sebelum mengajukan pemeriksaan ulang.';
        } elseif ($persen <= 74.0) {
            $kategori = 'Revisi Mayor';
            $anjuran = 'Disarankan merekonstruksi paragraf dan pembahasan substansial bersama Dosen Pembimbing sebelum mengajukan pemeriksaan ulang.';
        } else {
            $kategori = 'Revisi Total';
            $anjuran = 'Naskah memiliki tingkat kemiripan sangat tinggi. Mahasiswa wajib melakukan penulisan ulang naskah tugas akhir secara komprehensif.';
        }

        $berkasId = null;
        if ($request->hasFile('laporan_turnitin')) {
            $file = $request->file('laporan_turnitin');
            $tahun = now()->year;
            $bulan = sprintf('%02d', now()->month);
            $namaFileAcak = 'TURNITIN_'.strtoupper(Str::random(12)).'.pdf';
            $relPath = "turnitin/{$tahun}/{$bulan}/{$namaFileAcak}";

            $binary = file_get_contents($file->getRealPath());
            Storage::disk('local')->put($relPath, $binary);
            $hash = hash('sha256', $binary);

            $persyaratanAdmin = $pengajuan->layanan?->persyaratan()
                ->where('kelas_berkas', KelasBerkas::Admin)
                ->first();

            $berkas = Berkas::create([
                'pengajuan_id' => $pengajuan->id,
                'persyaratan_id' => $persyaratanAdmin?->id,
                'jenis' => JenisBerkas::Persyaratan->value,
                'nama_asli' => $file->getClientOriginalName(),
                'path_privat' => $relPath,
                'mime' => 'application/pdf',
                'ukuran' => strlen($binary),
                'hash_sha256' => $hash,
                'versi' => 1,
                'aktif' => true,
                'sensitif' => false,
                'diunggah_oleh' => $user->id,
            ]);

            $berkasId = $berkas->id;
        }

        $tanggalPemeriksaan = $validated['tanggal_pemeriksaan'];
        try {
            $tanggalFormatted = Carbon::parse($tanggalPemeriksaan)->format('d/m/Y');
        } catch (\Throwable $e) {
            $tanggalFormatted = $tanggalPemeriksaan;
        }

        $hasilBaru = [
            'persentase_similaritas' => $persen,
            'ambang_batas' => $ambangBatas,
            'status_kelolosan' => $statusKelolosan,
            'pernyataan' => $statusKelolosan,
            'kategori' => $kategori,
            'tanggal_pemeriksaan' => $tanggalFormatted,
            'keterangan_anjuran' => $anjuran,
            'catatan' => $validated['catatan'] ?? null,
            'laporan_berkas_id' => $berkasId ?? ($hasilAda['laporan_berkas_id'] ?? null),
            'dicatat_oleh' => $user->name,
            'dicatat_pada' => now()->toIso8601String(),
        ];

        $snapshot['hasil_turnitin'] = $hasilBaru;
        $snapshot['data_form']['hasil_turnitin'] = $hasilBaru;
        $pengajuan->snapshot_data = $snapshot;

        // Jika pengajuan dalam verifikasi dan berkas sudah disetujui, siap terbit
        if ($pengajuan->status === StatusPengajuan::DalamVerifikasi) {
            $pengajuan->status = StatusPengajuan::Disetujui;
        }
        $pengajuan->save();

        if ($hasilAda) {
            AuditLog::catat(
                'koreksi_hasil_turnitin',
                'pengajuan',
                (string) $pengajuan->id,
                [
                    'nomor_tiket' => $pengajuan->nomor_tiket,
                    'persentase_lama' => $hasilAda['persentase_similaritas'],
                    'persentase_baru' => $persen,
                    'alasan' => $validated['alasan_koreksi'],
                ],
                $user
            );

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => $pengajuan->status->value,
                'status_ke' => $pengajuan->status->value,
                'pelaku_id' => $user->id,
                'peran_pelaku' => 'admin_fakultas',
                'aksi' => 'Koreksi Hasil Turnitin',
                'catatan' => "Persentase Turnitin dikoreksi dari {$hasilAda['persentase_similaritas']}% menjadi {$persen}%. Alasan: {$validated['alasan_koreksi']}",
                'created_at' => now(),
            ]);
        } else {
            AuditLog::catat(
                'catat_hasil_turnitin',
                'pengajuan',
                (string) $pengajuan->id,
                [
                    'nomor_tiket' => $pengajuan->nomor_tiket,
                    'persentase' => $persen,
                    'status' => $statusKelolosan,
                    'kategori' => $kategori,
                ],
                $user
            );

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => StatusPengajuan::DalamVerifikasi->value,
                'status_ke' => $pengajuan->status->value,
                'pelaku_id' => $user->id,
                'peran_pelaku' => 'admin_fakultas',
                'aksi' => 'Catat Hasil Turnitin',
                'catatan' => "Hasil pemeriksaan Turnitin dicatat: {$persen}% ({$statusKelolosan} - {$kategori}).",
                'created_at' => now(),
            ]);
        }

        return back()->with('status', "Hasil Turnitin berhasil dicatat: {$persen}% ({$statusKelolosan} - {$kategori}).");
    }
}
