<?php

namespace App\Http\Controllers;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\Berkas;
use App\Models\Ormawa;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\RiwayatPeminjaman;
use App\Models\Ruangan;
use App\Models\User;
use App\Notifications\PeminjamanDiajukan;
use App\Notifications\PeminjamanDibatalkan;
use App\Services\BerkasService;
use App\Services\PeminjamanRuanganService;
use App\Support\LencanaMenu;
use App\Support\NotifikasiAdministrasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PeminjamanRuanganPemohonController extends Controller
{
    public function __construct(
        protected PeminjamanRuanganService $ruanganService,
        protected BerkasService $berkasService
    ) {}

    /**
     * Tampilkan halaman formulir wizard pengajuan dan riwayat peminjaman ruangan.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $ruangans = Ruangan::with(['fasilitas' => fn ($q) => $q->orderBy('nama'), 'anak.fasilitas'])
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();

        $pinjamable = $ruangans->filter(fn (Ruangan $r) => ! $r->apakahGedung())->values();
        $kalenderUtama = Ruangan::query()
            ->untukKalenderUtama()
            ->with(['anak' => fn ($q) => $q->where('aktif', true)->orderBy('nama')])
            ->get();

        $riwayat = PeminjamanRuangan::with(['ruangan', 'details.ruangan', 'dokumen'])
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(5);

        $peran = $user->punyaPeran(PeranKode::Mahasiswa) ? 'mahasiswa' : 'dosen';
        $suratPengantarTersimpan = old('surat_pengantar_berkas_id')
            ? $this->cariBerkasSuratPengantarTersimpan((int) old('surat_pengantar_berkas_id'), $user)
            : null;

        return view('dasbor.pemohon.peminjaman-ruangan.index', [
            'ruangans' => $pinjamable,
            'daftarUtama' => $kalenderUtama,
            'semuaRuanganKalender' => $kalenderUtama,
            'riwayat' => $riwayat,
            'peran' => $peran,
            'suratPengantarTersimpan' => $suratPengantarTersimpan,
        ]);
    }

    /**
     * Proses pengajuan reservasi ruangan lewat formulir wizard 3 langkah.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! Gate::forUser($user)->allows('create', PeminjamanRuangan::class)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengajukan peminjaman ruangan.');
        }

        $berkasSebelumnya = $this->cariBerkasSuratPengantarTersimpan(
            $request->filled('surat_pengantar_berkas_id') ? (int) $request->input('surat_pengantar_berkas_id') : null,
            $user
        );
        $berkasSuratPengantar = $berkasSebelumnya;
        $suratPengantarErrors = [];

        $uploadedFile = $request->file('surat_pengantar');
        if ($uploadedFile instanceof UploadedFile) {
            if (! $uploadedFile->isValid()) {
                if (in_array($uploadedFile->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                    $suratPengantarErrors[] = 'Ukuran berkas surat pengantar melebihi batas maksimal 2 MB.';
                } elseif ($uploadedFile->getError() !== UPLOAD_ERR_NO_FILE) {
                    $suratPengantarErrors[] = 'Berkas surat pengantar gagal diunggah atau rusak.';
                }
            } else {
                try {
                    $berkasSuratPengantar = $this->berkasService->simpanSuratPengantar($uploadedFile, $user);
                } catch (ValidationException $e) {
                    $suratPengantarErrors = $e->errors()['surat_pengantar'] ?? ['Berkas surat pengantar tidak valid.'];
                }
            }
        }

        $validator = Validator::make($request->all(), [
            'mode_lingkup' => ['nullable', 'in:sebagian,penuh'],
            'gedung_id' => ['nullable', 'integer', 'exists:ruangan,id'],
            'ruangan_ids' => ['nullable', 'array'],
            'ruangan_ids.*' => ['integer', 'exists:ruangan,id'],
            'ruangan_id' => ['nullable', 'integer', 'exists:ruangan,id'],
            'tanggal_pinjam' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_pinjam'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i'],
            'keperluan' => ['required', 'string', 'max:1000'],
            'kategori' => ['required', 'in:pribadi,ormawa'],
            'ormawa_id' => ['required_if:kategori,ormawa', 'nullable', 'integer', 'exists:ormawa,id'],
            'nama_organisasi' => ['nullable', 'string', 'max:150'],
            'jumlah_peserta' => ['nullable', 'integer', 'min:1', 'max:500'],
            'surat_pengantar_berkas_id' => ['nullable', 'integer'],
        ], [
            'tanggal_pinjam.required' => 'Tanggal mulai peminjaman wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'jam_mulai.required' => 'Jam mulai peminjaman wajib diisi.',
            'jam_selesai.required' => 'Jam selesai peminjaman wajib diisi.',
            'keperluan.required' => 'Keperluan peminjaman wajib diisi.',
            'ormawa_id.required_if' => 'Organisasi mahasiswa wajib dipilih jika peminjaman atas nama Ormawa.',
        ]);

        $validator->fails();

        if ($suratPengantarErrors !== []) {
            foreach ($suratPengantarErrors as $pesan) {
                $validator->errors()->add('surat_pengantar', $pesan);
            }
        } elseif ($request->input('kategori') === 'ormawa' && $berkasSuratPengantar === null) {
            $validator->errors()->add(
                'surat_pengantar',
                'Permohonan atas nama Ormawa / Organisasi wajib melampirkan berkas surat pengantar kegiatan (PDF, maks 2 MB).'
            );
        }

        $ormawaId = null;
        $namaOrganisasi = null;
        if ($request->input('kategori') === 'ormawa') {
            $ormawa = Ormawa::query()
                ->terverifikasiUntukPilihan()
                ->whereKey((int) $request->input('ormawa_id'))
                ->first();
            if (! $ormawa) {
                $validator->errors()->add('ormawa_id', 'Organisasi mahasiswa yang dipilih belum terverifikasi atau SK kepengurusannya belum sah.');
            } else {
                $ormawaId = $ormawa->id;
                $namaOrganisasi = $ormawa->nama;
            }
        }

        if ($validator->errors()->isNotEmpty()) {
            return $this->redirectDenganGalat($request, $validator->errors()->toArray(), $berkasSuratPengantar);
        }

        $data = [
            'mode_lingkup' => $request->input('mode_lingkup', 'sebagian'),
            'gedung_id' => $request->filled('gedung_id') ? (int) $request->input('gedung_id') : null,
            'ruangan_ids' => $request->input('ruangan_ids', []),
            'ruangan_id' => $request->filled('ruangan_id') ? (int) $request->input('ruangan_id') : null,
            'tanggal_pinjam' => $request->input('tanggal_pinjam'),
            'tanggal_selesai' => $request->input('tanggal_selesai', $request->input('tanggal_pinjam')),
            'jam_mulai' => $request->input('jam_mulai'),
            'jam_selesai' => $request->input('jam_selesai'),
            'keperluan' => $request->input('keperluan'),
            'ormawa_id' => $ormawaId,
            'nama_organisasi' => $namaOrganisasi,
            'surat_pengantar_berkas_id' => $berkasSuratPengantar?->id,
            'jumlah_peserta' => $request->filled('jumlah_peserta') ? (int) $request->input('jumlah_peserta') : null,
        ];

        try {
            $peminjaman = $this->ruanganService->ajukan($user, $data);
        } catch (ValidationException $e) {
            return $this->redirectDenganGalat($request, $e->errors(), $berkasSuratPengantar);
        }

        // 1. Notifikasi ke pemohon sendiri
        $user->notify(new PeminjamanDiajukan($peminjaman, 'pemohon'));

        // 2. Notifikasi ke seluruh Admin Fakultas & Super Admin aktif
        NotifikasiAdministrasi::kirimKeStafAktif(new PeminjamanDiajukan($peminjaman, 'admin'));

        // 3. Notifikasi ke Kepala Lab dalam cakupan jika fasilitas laboratorium
        $peminjaman->loadMissing(['details.ruangan.prodis', 'ruangan.prodis']);
        $prodiIds = $peminjaman->details
            ->flatMap(fn ($d) => $d->ruangan?->prodis?->pluck('id') ?? collect())
            ->merge($peminjaman->ruangan?->prodis?->pluck('id') ?? collect())
            ->unique()
            ->filter()
            ->values()
            ->all();
        if (! empty($prodiIds)) {
            $kalabs = User::whereHas('jabatanAktif', fn ($q) => $q->where('jenis', JenisJabatan::KepalaLab)->whereIn('prodi_id', $prodiIds))
                ->where('status_akun', StatusAkun::Aktif)
                ->get();

            foreach ($kalabs as $kalab) {
                $kalab->notify(new PeminjamanDiajukan($peminjaman, 'kalab'));
                LencanaMenu::bersihkanDosen((int) $kalab->id);
            }
        }

        $rutePrefix = $request->routeIs('dasbor.dosen.*')
            ? 'dasbor.dosen'
            : ($user->punyaPeran(PeranKode::Mahasiswa) ? 'dasbor.mahasiswa' : 'dasbor.dosen');

        return redirect()->route("{$rutePrefix}.peminjaman-ruangan.show", $peminjaman->id)
            ->with('status', "Permohonan peminjaman ruangan dengan nomor {$peminjaman->nomor_peminjaman} berhasil diajukan.");
    }

    /**
     * Resolusi berkas surat pengantar tersimpan sementara milik pemohon yang belum terikat ke pengajuan lain.
     */
    protected function cariBerkasSuratPengantarTersimpan(?int $berkasId, User $user): ?Berkas
    {
        if (! $berkasId) {
            return null;
        }

        $berkas = Berkas::query()
            ->where('id', $berkasId)
            ->where('diunggah_oleh', $user->id)
            ->whereNull('pengajuan_id')
            ->where('aktif', true)
            ->where('mime', 'application/pdf')
            ->first();

        if (! $berkas) {
            return null;
        }

        $sudahTerikat = PeminjamanRuangan::where('surat_pengantar_berkas_id', $berkas->id)->exists()
            || PeminjamanInventaris::where('surat_pengantar_berkas_id', $berkas->id)->exists();

        return $sudahTerikat ? null : $berkas;
    }

    /**
     * Kembalikan pengguna ke formulir peminjaman ruangan dengan seluruh isian dan berkas sah tetap terjaga.
     *
     * @param  array<string, mixed>  $errors
     */
    protected function redirectDenganGalat(Request $request, array $errors, ?Berkas $berkasSuratPengantar): RedirectResponse
    {
        $input = $request->except(['surat_pengantar', '_token']);

        if ($berkasSuratPengantar !== null) {
            $input['surat_pengantar_berkas_id'] = $berkasSuratPengantar->id;
        } else {
            unset($input['surat_pengantar_berkas_id']);
        }

        $rutePrefix = $request->routeIs('dasbor.dosen.*')
            ? 'dasbor.dosen'
            : ($request->user()->punyaPeran(PeranKode::Mahasiswa) ? 'dasbor.mahasiswa' : 'dasbor.dosen');

        return redirect()
            ->to(route("{$rutePrefix}.peminjaman-ruangan").'#form-wizard-peminjaman')
            ->withErrors($errors)
            ->withInput($input);
    }

    /**
     * Tampilkan detail reservasi ruangan beserta riwayat transisi status.
     */
    public function show(Request $request, PeminjamanRuangan $peminjaman): View
    {
        $user = $request->user();

        if (! Gate::forUser($user)->allows('view', $peminjaman)) {
            abort(403, 'Akses ditolak. Anda tidak berwenang melihat peminjaman ini.');
        }

        $peminjaman->load(['ruangan', 'details.ruangan', 'suratPengantar', 'disetujuiOleh', 'dokumen', 'selfieSelesai']);

        $riwayatStatus = RiwayatPeminjaman::with('pelaku')
            ->where('jenis', 'ruangan')
            ->where('peminjaman_id', $peminjaman->id)
            ->orderBy('created_at', 'asc')
            ->get();

        $peran = $user->punyaPeran(PeranKode::Mahasiswa) ? 'mahasiswa' : 'dosen';

        return view('dasbor.pemohon.peminjaman-ruangan.show', [
            'peminjaman' => $peminjaman,
            'riwayatStatus' => $riwayatStatus,
            'peran' => $peran,
        ]);
    }

    /**
     * Batalkan permohonan reservasi ruangan oleh pemohon
     * (Diajukan, Perlu Revisi, atau Ditolak).
     */
    public function batalkan(Request $request, PeminjamanRuangan $peminjaman): RedirectResponse
    {
        $user = $request->user();

        if (! Gate::forUser($user)->allows('batalkan', $peminjaman)) {
            abort(403, 'Akses ditolak. Anda tidak dapat membatalkan peminjaman ini.');
        }

        $request->validate([
            'alasan' => ['nullable', 'string', 'max:500'],
        ]);

        $alasan = $request->input('alasan', 'Dibatalkan oleh pemohon atas permintaan sendiri.');

        $this->ruanganService->batalkan($peminjaman, $user, $alasan);

        // Notifikasi ke seluruh Admin Fakultas & Super Admin aktif
        NotifikasiAdministrasi::kirimKeStafAktif(new PeminjamanDibatalkan($peminjaman, $alasan));

        return back()->with('status', "Permohonan peminjaman ruangan {$peminjaman->nomor_peminjaman} berhasil dibatalkan.");
    }

    /**
     * Kirim ulang permohonan ruangan setelah memperbaiki berkas (status Perlu Revisi).
     */
    public function kirimUlang(Request $request, PeminjamanRuangan $peminjaman): RedirectResponse
    {
        $user = $request->user();
        if ($peminjaman->user_id !== $user->id && ! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            abort(403);
        }

        $suratId = null;
        if ($request->hasFile('surat_pengantar')) {
            $berkas = $this->berkasService->simpanSuratPengantar($request->file('surat_pengantar'), $user);
            $suratId = $berkas->id;
        }

        $this->ruanganService->kirimUlangSetelahRevisi($peminjaman, $user, $suratId);

        return back()->with('status', "Permohonan {$peminjaman->nomor_peminjaman} berhasil dikirim ulang dan kembali menunggu verifikasi.");
    }

    /**
     * Unggah foto selfie selesai penggunaan ruangan (Disetujui -> MenungguVerifikasiSelesai).
     */
    public function selfieSelesai(Request $request, PeminjamanRuangan $peminjaman): RedirectResponse
    {
        $user = $request->user();
        if ($peminjaman->user_id !== $user->id && ! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            abort(403);
        }

        $request->validate([
            'foto_selfie' => ['required', 'file', 'image', 'max:5120'],
            'selfie_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'selfie_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'selfie_akurasi' => ['nullable', 'numeric', 'min:0'],
            'selfie_waktu_lokal' => ['nullable', 'string', 'max:80'],
        ]);

        if (in_array($peminjaman->status, [
            StatusPeminjamanRuangan::Disetujui,
            StatusPeminjamanRuangan::Digunakan,
        ], true) && ! $peminjaman->bisaUnggahSelfieSelesai()) {
            return back()->withErrors([
                'foto_selfie' => 'Swafoto selesai penggunaan baru dapat diunggah mulai '.$peminjaman->waktuMulai()->format('d/m/Y H:i').' WITA.',
            ]);
        }

        $berkas = $this->berkasService->simpanSelfie(
            $request->file('foto_selfie'),
            $user,
            [
                'lat' => $request->input('selfie_lat'),
                'lng' => $request->input('selfie_lng'),
                'akurasi' => $request->input('selfie_akurasi'),
                'waktu_lokal' => $request->input('selfie_waktu_lokal'),
            ]
        );
        $adalahPenggantian = $peminjaman->status === StatusPeminjamanRuangan::MenungguVerifikasiSelesai;
        $this->ruanganService->selesaiGunakanRuangan($peminjaman, $user, $berkas);

        $pesan = $adalahPenggantian
            ? 'Swafoto selesai penggunaan ruangan berhasil diganti. Menunggu verifikasi fisik oleh petugas.'
            : 'Foto selfie selesai penggunaan berhasil diunggah. Menunggu verifikasi fisik oleh petugas.';

        return back()->with('status', $pesan);
    }

    /**
     * Batalkan foto selfie selesai penggunaan ruangan (MenungguVerifikasiSelesai -> Disetujui).
     */
    public function batalSelfieSelesai(Request $request, PeminjamanRuangan $peminjaman): RedirectResponse
    {
        $user = $request->user();
        if ($peminjaman->user_id !== $user->id && ! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            abort(403);
        }

        $this->ruanganService->batalkanSelfieSelesai($peminjaman, $user);

        return back()->with('status', 'Swafoto selesai penggunaan telah dibatalkan. Anda dapat mengambil ulang foto selesai.');
    }
}
