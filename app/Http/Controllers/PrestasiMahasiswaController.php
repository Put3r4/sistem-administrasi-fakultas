<?php

namespace App\Http\Controllers;

use App\Enums\JenisPrestasi;
use App\Enums\PeranKode;
use App\Enums\StatusPrestasi;
use App\Enums\TingkatPrestasi;
use App\Models\AuditLog;
use App\Models\PrestasiMahasiswa;
use App\Models\PrestasiRiwayat;
use App\Models\Prodi;
use App\Models\User;
use App\Notifications\PrestasiDiajukan;
use App\Notifications\PrestasiDiverifikasi;
use App\Services\BerkasService;
use App\Services\PrestasiEksporService;
use App\Support\DaftarDosenPilihan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PrestasiMahasiswaController extends Controller
{
    /**
     * Tampilan daftar riwayat prestasi mahasiswa (khusus mahasiswa pemohon).
     */
    public function indexMahasiswa(Request $request): View
    {
        $user = auth()->user();

        $query = PrestasiMahasiswa::where('user_id', $user->id)
            ->with(['prodi', 'sertifikat', 'dokumentasi', 'riwayat.aktor'])
            ->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $daftarPrestasi = $query->paginate(10)->withQueryString();

        $ringkasan = [
            'total' => PrestasiMahasiswa::where('user_id', $user->id)->count(),
            'menunggu' => PrestasiMahasiswa::where('user_id', $user->id)->where('status', StatusPrestasi::Menunggu)->count(),
            'disetujui' => PrestasiMahasiswa::where('user_id', $user->id)->where('status', StatusPrestasi::Disetujui)->count(),
            'ditolak' => PrestasiMahasiswa::where('user_id', $user->id)->where('status', StatusPrestasi::Ditolak)->count(),
        ];

        return view('dasbor.mahasiswa.prestasi.index', compact('daftarPrestasi', 'ringkasan'));
    }

    /**
     * Formulir permohonan pencatatan prestasi mahasiswa baru.
     */
    public function createMahasiswa(): View
    {
        $user = auth()->user();
        $prodi = $user->profilMahasiswa?->prodi;

        return view('dasbor.mahasiswa.prestasi.create', compact('prodi'));
    }

    /**
     * Simpan pengajuan pencatatan prestasi baru oleh mahasiswa.
     *
     * @throws ValidationException
     */
    public function storeMahasiswa(Request $request, BerkasService $berkasService): RedirectResponse
    {
        $user = auth()->user();

        $validated = $request->validate([
            'nama_kompetisi' => ['required', 'string', 'max:255'],
            'jenis_prestasi' => ['required', Rule::enum(JenisPrestasi::class)],
            'tingkat_prestasi' => ['required', Rule::enum(TingkatPrestasi::class)],
            'capaian' => ['required', 'string', 'max:255'],
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'tanggal_kompetisi' => ['required', 'date'],
            'tempat' => ['nullable', 'string', 'max:255'],
            'dosen_pembimbing_id' => $this->aturanDosenPembimbing(),
            'url_kegiatan' => ['nullable', 'url', 'max:255'],
            'nomor_wa' => ['nullable', 'string', 'max:25'],
            'sertifikat' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'dokumentasi' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ], [
            'nama_kompetisi.required' => 'Nama kompetisi atau kejuaraan wajib diisi.',
            'jenis_prestasi.required' => 'Pilih bidang/jenis prestasi.',
            'tingkat_prestasi.required' => 'Pilih tingkat capaian kejuaraan.',
            'capaian.required' => 'Capaian prestasi (contoh: Juara 1, Medali Emas) wajib diisi.',
            'nama_kegiatan.required' => 'Nama lengkap kegiatan wajib diisi.',
            'tanggal_kompetisi.required' => 'Tanggal pelaksanaan kompetisi wajib diisi.',
            'sertifikat.required' => 'Pindaian piagam atau sertifikat penghargaan wajib diunggah.',
            'sertifikat.max' => 'Ukuran berkas sertifikat maksimal 2 MB.',
            'dokumentasi.max' => 'Ukuran berkas dokumentasi maksimal 2 MB.',
        ]);

        // Pencegahan prestasi ganda identik (user, nama_kompetisi, tanggal_kompetisi, capaian)
        $duplikat = PrestasiMahasiswa::where('user_id', $user->id)
            ->where('nama_kompetisi', $validated['nama_kompetisi'])
            ->whereDate('tanggal_kompetisi', $validated['tanggal_kompetisi'])
            ->where('capaian', $validated['capaian'])
            ->exists();

        if ($duplikat) {
            throw ValidationException::withMessages([
                'nama_kompetisi' => 'Data prestasi dengan nama kompetisi, tanggal, dan capaian yang sama sudah pernah diajukan sebelumnya.',
            ]);
        }

        // Simpan berkas melalui BerkasService
        $berkasSertifikat = $berkasService->simpanBerkasPrestasi($request->file('sertifikat'), 'sertifikat', $user);
        $berkasDokumentasi = $request->hasFile('dokumentasi')
            ? $berkasService->simpanBerkasPrestasi($request->file('dokumentasi'), 'dokumentasi', $user)
            : null;

        $prodiId = $user->profilMahasiswa?->prodi_id ?? Prodi::first()?->id ?? 1;
        $pembimbing = $this->susunPembimbing($validated['dosen_pembimbing_id'] ?? null);

        $prestasi = PrestasiMahasiswa::create([
            'user_id' => $user->id,
            'prodi_id' => $prodiId,
            'nama_kompetisi' => $validated['nama_kompetisi'],
            'jenis_prestasi' => $validated['jenis_prestasi'],
            'tingkat_prestasi' => $validated['tingkat_prestasi'],
            'capaian' => $validated['capaian'],
            'nama_kegiatan' => $validated['nama_kegiatan'],
            'tanggal_kompetisi' => $validated['tanggal_kompetisi'],
            'tempat' => $validated['tempat'] ?? null,
            'dosen_pembimbing_id' => $pembimbing['dosen_pembimbing_id'],
            'nama_pembimbing' => $pembimbing['nama_pembimbing'],
            'url_kegiatan' => $validated['url_kegiatan'] ?? null,
            'nomor_wa' => $validated['nomor_wa'] ?? $user->profilMahasiswa?->no_hp,
            'status' => StatusPrestasi::Menunggu,
            'diverifikasi_oleh' => null,
            'diverifikasi_pada' => null,
            'berkas_sertifikat_id' => $berkasSertifikat->id,
            'berkas_dokumentasi_id' => $berkasDokumentasi?->id,
        ]);

        // Catat riwayat pengajuan awal
        PrestasiRiwayat::create([
            'prestasi_id' => $prestasi->id,
            'aksi' => 'diajukan',
            'catatan' => 'Pengajuan pencatatan prestasi baru oleh mahasiswa.',
            'aktor_id' => $user->id,
            'waktu' => now(),
        ]);

        // Catat log audit aktivitas
        AuditLog::catat(
            aksi: 'pengajuan_prestasi_mahasiswa',
            objekTipe: 'prestasi_mahasiswa',
            objekId: (string) $prestasi->id,
            data: [
                'nama_kompetisi' => $prestasi->nama_kompetisi,
                'capaian' => $prestasi->capaian,
                'tingkat' => $prestasi->tingkat_prestasi->value,
            ],
            pelaku: $user
        );

        // Kirim notifikasi lonceng ke Admin Fakultas
        $daftarAdmin = User::whereHas('perans', fn ($q) => $q->whereIn('kode', [PeranKode::AdminFakultas->value, PeranKode::SuperAdmin->value]))->get();
        foreach ($daftarAdmin as $admin) {
            $admin->notify(new PrestasiDiajukan($prestasi, 'diajukan'));
        }

        return redirect()->route('dasbor.mahasiswa.prestasi')
            ->with('status', 'Pencatatan prestasi berhasil diajukan dan sedang menunggu verifikasi Admin Fakultas.');
    }

    /**
     * Pratinjau rincian prestasi untuk mahasiswa pemohon.
     */
    public function showMahasiswa(PrestasiMahasiswa $prestasi): View
    {
        $user = auth()->user();

        if ((int) $prestasi->user_id !== (int) $user->id && ! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin, PeranKode::Dekan, PeranKode::WakilDekan])) {
            abort(403, 'Anda tidak memiliki hak untuk melihat data prestasi ini.');
        }

        $prestasi->load(['prodi', 'sertifikat', 'dokumentasi', 'riwayat.aktor']);

        return view('dasbor.mahasiswa.prestasi.show', compact('prestasi'));
    }

    /**
     * Formulir penyuntingan atau perbaikan setelah pengajuan ditolak.
     */
    public function editMahasiswa(PrestasiMahasiswa $prestasi): View
    {
        $user = auth()->user();

        if ((int) $prestasi->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki hak untuk menyunting data prestasi ini.');
        }

        if ($prestasi->status === StatusPrestasi::Disetujui) {
            abort(403, 'Prestasi yang sudah disetujui telah terkunci dan tidak dapat disunting kembali.');
        }

        $prestasi->load(['prodi', 'sertifikat', 'dokumentasi', 'riwayat.aktor']);

        return view('dasbor.mahasiswa.prestasi.edit', compact('prestasi'));
    }

    /**
     * Simpan perbaikan data prestasi setelah ditolak atau sebelum disetujui.
     *
     * @throws ValidationException
     */
    public function updateMahasiswa(Request $request, PrestasiMahasiswa $prestasi, BerkasService $berkasService): RedirectResponse
    {
        $user = auth()->user();

        if ((int) $prestasi->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki hak untuk memperbarui data prestasi ini.');
        }

        if ($prestasi->status === StatusPrestasi::Disetujui) {
            abort(403, 'Prestasi yang telah disetujui telah terkunci.');
        }

        $validated = $request->validate([
            'nama_kompetisi' => ['required', 'string', 'max:255'],
            'jenis_prestasi' => ['required', Rule::enum(JenisPrestasi::class)],
            'tingkat_prestasi' => ['required', Rule::enum(TingkatPrestasi::class)],
            'capaian' => ['required', 'string', 'max:255'],
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'tanggal_kompetisi' => ['required', 'date'],
            'tempat' => ['nullable', 'string', 'max:255'],
            'dosen_pembimbing_id' => $this->aturanDosenPembimbing(),
            'url_kegiatan' => ['nullable', 'url', 'max:255'],
            'nomor_wa' => ['nullable', 'string', 'max:25'],
            'sertifikat' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'dokumentasi' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ]);

        // Pencegahan duplikat
        $duplikat = PrestasiMahasiswa::where('user_id', $user->id)
            ->where('nama_kompetisi', $validated['nama_kompetisi'])
            ->whereDate('tanggal_kompetisi', $validated['tanggal_kompetisi'])
            ->where('capaian', $validated['capaian'])
            ->where('id', '!=', $prestasi->id)
            ->exists();

        if ($duplikat) {
            throw ValidationException::withMessages([
                'nama_kompetisi' => 'Data prestasi dengan nama kompetisi, tanggal, dan capaian yang sama sudah pernah diajukan.',
            ]);
        }

        if ($request->hasFile('sertifikat')) {
            $berkasSertifikat = $berkasService->simpanBerkasPrestasi($request->file('sertifikat'), 'sertifikat', $user);
            $prestasi->berkas_sertifikat_id = $berkasSertifikat->id;
        }

        if ($request->hasFile('dokumentasi')) {
            $berkasDokumentasi = $berkasService->simpanBerkasPrestasi($request->file('dokumentasi'), 'dokumentasi', $user);
            $prestasi->berkas_dokumentasi_id = $berkasDokumentasi->id;
        }

        $statusSebelumnya = $prestasi->status;
        $prestasi->nama_kompetisi = $validated['nama_kompetisi'];
        $prestasi->jenis_prestasi = $validated['jenis_prestasi'];
        $prestasi->tingkat_prestasi = $validated['tingkat_prestasi'];
        $prestasi->capaian = $validated['capaian'];
        $prestasi->nama_kegiatan = $validated['nama_kegiatan'];
        $prestasi->tanggal_kompetisi = $validated['tanggal_kompetisi'];
        $prestasi->tempat = $validated['tempat'] ?? null;
        $pembimbing = $this->susunPembimbing($validated['dosen_pembimbing_id'] ?? null, $prestasi);
        $prestasi->dosen_pembimbing_id = $pembimbing['dosen_pembimbing_id'];
        $prestasi->nama_pembimbing = $pembimbing['nama_pembimbing'];
        $prestasi->url_kegiatan = $validated['url_kegiatan'] ?? null;
        $prestasi->nomor_wa = $validated['nomor_wa'] ?? $prestasi->nomor_wa;
        $prestasi->status = StatusPrestasi::Menunggu;
        $prestasi->save();

        // Tambah riwayat kronologis perbaikan
        PrestasiRiwayat::create([
            'prestasi_id' => $prestasi->id,
            'aksi' => $statusSebelumnya === StatusPrestasi::Ditolak ? 'direvisi' : 'diperbarui',
            'catatan' => $statusSebelumnya === StatusPrestasi::Ditolak
                ? 'Mahasiswa telah memperbaiki berkas/data yang sebelumnya ditolak.'
                : 'Pembaruan data prestasi oleh mahasiswa.',
            'aktor_id' => $user->id,
            'waktu' => now(),
        ]);

        AuditLog::catat(
            aksi: 'perbaikan_prestasi_mahasiswa',
            objekTipe: 'prestasi_mahasiswa',
            objekId: (string) $prestasi->id,
            data: [
                'nama_kompetisi' => $prestasi->nama_kompetisi,
                'status_sebelum' => $statusSebelumnya->value,
                'status_sesudah' => StatusPrestasi::Menunggu->value,
            ],
            pelaku: $user
        );

        // Notifikasi ke Admin Fakultas bahwa ada data perbaikan
        $daftarAdmin = User::whereHas('perans', fn ($q) => $q->whereIn('kode', [PeranKode::AdminFakultas->value, PeranKode::SuperAdmin->value]))->get();
        foreach ($daftarAdmin as $admin) {
            $admin->notify(new PrestasiDiajukan($prestasi, 'direvisi'));
        }

        return redirect()->route('dasbor.mahasiswa.prestasi')
            ->with('status', 'Perbaikan data prestasi berhasil disimpan dan status kembali Menunggu Verifikasi.');
    }

    /**
     * Dasbor antrean verifikasi prestasi untuk Admin Fakultas, Super Admin, Dekan, Wakil Dekan.
     */
    public function indexAdmin(Request $request): View
    {
        $user = auth()->user();
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin, PeranKode::Dekan, PeranKode::WakilDekan])) {
            abort(403, 'Akses ditolak. Anda tidak berwenang melihat modul verifikasi prestasi.');
        }

        $query = PrestasiMahasiswa::with(['user.profilMahasiswa', 'prodi', 'sertifikat', 'dokumentasi', 'verifikator']);

        $statusAktif = $request->has('status')
            ? $request->query('status')
            : StatusPrestasi::Disetujui->value;

        if ($statusAktif && $statusAktif !== 'semua') {
            $query->where('status', $statusAktif);
        }

        if ($prodiId = $request->query('prodi_id')) {
            $query->where('prodi_id', $prodiId);
        }

        if ($tingkat = $request->query('tingkat')) {
            $query->where('tingkat_prestasi', $tingkat);
        }

        if ($q = $request->query('q')) {
            $query->where(function ($w) use ($q) {
                $w->where('nama_kompetisi', 'like', "%{$q}%")
                    ->orWhere('capaian', 'like', "%{$q}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('nama', 'like', "%{$q}%"))
                    ->orWhereHas('user.profilMahasiswa', fn ($pq) => $pq->where('nim', 'like', "%{$q}%"));
            });
        }

        $daftarPrestasi = $query->latest()->paginate(15)->withQueryString();
        $daftarProdi = Prodi::orderBy('nama')->get();

        $ringkasan = [
            'total' => PrestasiMahasiswa::count(),
            'menunggu' => PrestasiMahasiswa::where('status', StatusPrestasi::Menunggu)->count(),
            'disetujui' => PrestasiMahasiswa::where('status', StatusPrestasi::Disetujui)->count(),
            'ditolak' => PrestasiMahasiswa::where('status', StatusPrestasi::Ditolak)->count(),
        ];

        return view('dasbor.admin-fakultas.prestasi.index', compact('daftarPrestasi', 'daftarProdi', 'ringkasan', 'statusAktif'));
    }

    /**
     * Detail rincian prestasi untuk pemeriksaan oleh Admin Fakultas / Pimpinan.
     */
    public function showAdmin(PrestasiMahasiswa $prestasi): View
    {
        $user = auth()->user();
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin, PeranKode::Dekan, PeranKode::WakilDekan])) {
            abort(403, 'Akses ditolak.');
        }

        $prestasi->load(['user.profilMahasiswa', 'prodi', 'sertifikat', 'dokumentasi', 'verifikator', 'riwayat.aktor']);

        return view('dasbor.admin-fakultas.prestasi.show', compact('prestasi'));
    }

    /**
     * Setujui pengajuan prestasi mahasiswa.
     */
    public function setujui(Request $request, PrestasiMahasiswa $prestasi): RedirectResponse
    {
        $user = auth()->user();
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin])) {
            abort(403, 'Hanya Admin Fakultas dan Super Admin yang berhak menyetujui prestasi.');
        }

        $catatan = $request->input('catatan', 'Prestasi telah diverifikasi dan disetujui.');

        $prestasi->status = StatusPrestasi::Disetujui;
        $prestasi->diverifikasi_oleh = $user->id;
        $prestasi->diverifikasi_pada = now();
        $prestasi->save();

        PrestasiRiwayat::create([
            'prestasi_id' => $prestasi->id,
            'aksi' => 'disetujui',
            'catatan' => $catatan,
            'aktor_id' => $user->id,
            'waktu' => now(),
        ]);

        AuditLog::catat(
            aksi: 'persetujuan_prestasi_mahasiswa',
            objekTipe: 'prestasi_mahasiswa',
            objekId: (string) $prestasi->id,
            data: [
                'nama_kompetisi' => $prestasi->nama_kompetisi,
                'capaian' => $prestasi->capaian,
                'verifikator' => $user->name,
            ],
            pelaku: $user
        );

        // Notifikasi ke mahasiswa pemilik prestasi
        $prestasi->user?->notify(new PrestasiDiverifikasi($prestasi));

        return redirect()->back()->with('status', 'Prestasi mahasiswa berhasil diverifikasi dan disetujui.');
    }

    /**
     * Tolak pengajuan prestasi mahasiswa dengan alasan wajib.
     */
    public function tolak(Request $request, PrestasiMahasiswa $prestasi): RedirectResponse
    {
        $user = auth()->user();
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin])) {
            abort(403, 'Hanya Admin Fakultas dan Super Admin yang berhak menolak prestasi.');
        }

        $validated = $request->validate([
            'catatan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'catatan.required' => 'Alasan penolakan prestasi wajib diisi.',
            'catatan.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $prestasi->status = StatusPrestasi::Ditolak;
        $prestasi->diverifikasi_oleh = $user->id;
        $prestasi->diverifikasi_pada = now();
        $prestasi->save();

        PrestasiRiwayat::create([
            'prestasi_id' => $prestasi->id,
            'aksi' => 'ditolak',
            'catatan' => $validated['catatan'],
            'aktor_id' => $user->id,
            'waktu' => now(),
        ]);

        AuditLog::catat(
            aksi: 'penolakan_prestasi_mahasiswa',
            objekTipe: 'prestasi_mahasiswa',
            objekId: (string) $prestasi->id,
            data: [
                'nama_kompetisi' => $prestasi->nama_kompetisi,
                'alasan' => $validated['catatan'],
                'verifikator' => $user->name,
            ],
            pelaku: $user
        );

        $prestasi->user?->notify(new PrestasiDiverifikasi($prestasi, $validated['catatan']));

        return redirect()->back()->with('status', 'Pengajuan prestasi telah ditolak dan catatan telah dikirimkan ke mahasiswa.');
    }

    /**
     * Batalkan persetujuan prestasi (hanya Admin Fakultas / Super Admin dengan alasan wajib).
     */
    public function batalkanPersetujuan(Request $request, PrestasiMahasiswa $prestasi): RedirectResponse
    {
        $user = auth()->user();
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin])) {
            abort(403, 'Hanya Admin Fakultas dan Super Admin yang berhak membatalkan persetujuan prestasi.');
        }

        $validated = $request->validate([
            'catatan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'catatan.required' => 'Alasan pembatalan persetujuan prestasi wajib diisi.',
        ]);

        $prestasi->status = StatusPrestasi::Menunggu;
        $prestasi->diverifikasi_oleh = null;
        $prestasi->diverifikasi_pada = null;
        $prestasi->save();

        PrestasiRiwayat::create([
            'prestasi_id' => $prestasi->id,
            'aksi' => 'dibatalkan',
            'catatan' => 'Persetujuan dibatalkan oleh Admin: '.$validated['catatan'],
            'aktor_id' => $user->id,
            'waktu' => now(),
        ]);

        AuditLog::catat(
            aksi: 'pembatalan_persetujuan_prestasi',
            objekTipe: 'prestasi_mahasiswa',
            objekId: (string) $prestasi->id,
            data: [
                'nama_kompetisi' => $prestasi->nama_kompetisi,
                'alasan' => $validated['catatan'],
            ],
            pelaku: $user
        );

        return redirect()->back()->with('status', 'Persetujuan prestasi berhasil dibatalkan dan status kembali Menunggu Verifikasi.');
    }

    /**
     * Ekspor tabulasi rekapitulasi prestasi mahasiswa ke berkas spreadsheet .xlsx OpenXML murni.
     */
    public function ekspor(Request $request, PrestasiEksporService $eksporService): Response
    {
        $user = auth()->user();

        $prodiId = $request->query('prodi_id');
        $tingkat = $request->query('tingkat');
        $tglMulai = $request->query('tgl_mulai');
        $tglSelesai = $request->query('tgl_selesai');

        $xlsxContent = $eksporService->eksporXlsx($user, $prodiId, $tingkat, $tglMulai, $tglSelesai);
        $fileName = 'Rekap_Prestasi_Mahasiswa_FRS_UTS_'.now()->format('Ymd_His').'.xlsx';

        return response($xlsxContent, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Cache-Control' => 'max-age=0, private, no-store',
        ]);
    }

    /**
     * Aturan isian dosen pembimbing. Kosong diizinkan. Nilai terisi harus dosen aktif, termasuk lintas prodi.
     *
     * @return list<mixed>
     */
    private function aturanDosenPembimbing(): array
    {
        return [
            'nullable',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value === null || $value === '') {
                    return;
                }

                if (! DaftarDosenPilihan::adalahDosenAktif($value)) {
                    $fail('Dosen pembimbing harus dipilih dari dosen aktif.');
                }
            },
        ];
    }

    /**
     * Simpan ID dosen dan salinan namanya. Nama lama tanpa ID dipertahankan bila pemohon belum memilih ulang.
     *
     * @return array{dosen_pembimbing_id: int|null, nama_pembimbing: string|null}
     */
    private function susunPembimbing(mixed $dosenId, ?PrestasiMahasiswa $sebelum = null): array
    {
        if ($dosenId !== null && $dosenId !== '' && DaftarDosenPilihan::adalahDosenAktif($dosenId)) {
            $dosen = User::query()->with('profilDosen')->find((int) $dosenId);

            return [
                'dosen_pembimbing_id' => $dosen?->id,
                'nama_pembimbing' => $dosen instanceof User ? DaftarDosenPilihan::namaUntukArsip($dosen) : null,
            ];
        }

        if ($sebelum && $sebelum->dosen_pembimbing_id === null && filled($sebelum->nama_pembimbing)) {
            return [
                'dosen_pembimbing_id' => null,
                'nama_pembimbing' => $sebelum->nama_pembimbing,
            ];
        }

        return [
            'dosen_pembimbing_id' => null,
            'nama_pembimbing' => null,
        ];
    }
}
