<?php

namespace App\Http\Controllers;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\PeminjamanRuangan;
use App\Models\RiwayatPeminjaman;
use App\Models\Ruangan;
use App\Models\User;
use App\Notifications\PeminjamanDiajukan;
use App\Notifications\PeminjamanDibatalkan;
use App\Services\BerkasService;
use App\Services\PeminjamanRuanganService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
        $ruangans = Ruangan::with(['fasilitas' => fn ($q) => $q->orderBy('nama')])
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();

        $riwayat = PeminjamanRuangan::with(['ruangan', 'dokumen'])
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $peran = $user->punyaPeran(PeranKode::Mahasiswa) ? 'mahasiswa' : 'dosen';

        return view('dasbor.pemohon.peminjaman-ruangan.index', [
            'ruangans' => $ruangans,
            'riwayat' => $riwayat,
            'peran' => $peran,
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

        $request->validate([
            'ruangan_id' => ['required', 'exists:ruangan,id'],
            'tanggal_pinjam' => ['required', 'date_format:Y-m-d'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'keperluan' => ['required', 'string', 'max:1000'],
            'kategori' => ['required', 'in:pribadi,ormawa'],
            'nama_organisasi' => ['required_if:kategori,ormawa', 'nullable', 'string', 'max:150'],
            'jumlah_peserta' => ['nullable', 'integer', 'min:1', 'max:500'],
            'surat_pengantar' => ['nullable', 'file'],
        ], [
            'ruangan_id.required' => 'Ruangan wajib dipilih.',
            'tanggal_pinjam.required' => 'Tanggal peminjaman wajib diisi.',
            'jam_mulai.required' => 'Jam mulai peminjaman wajib diisi.',
            'jam_selesai.required' => 'Jam selesai peminjaman wajib diisi.',
            'jam_selesai.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
            'keperluan.required' => 'Keperluan peminjaman wajib diisi.',
            'nama_organisasi.required_if' => 'Nama organisasi / ormawa wajib diisi jika peminjaman atas nama Ormawa.',
        ]);

        // Validasi dan simpan surat pengantar jika kategori Ormawa atau berkas dilampirkan
        $suratPengantarBerkasId = null;

        if ($request->hasFile('surat_pengantar')) {
            $berkas = $this->berkasService->simpanSuratPengantar($request->file('surat_pengantar'), $user);
            $suratPengantarBerkasId = $berkas->id;
        } elseif ($request->input('kategori') === 'ormawa') {
            throw ValidationException::withMessages([
                'surat_pengantar' => 'Permohonan atas nama Ormawa / Organisasi wajib melampirkan berkas surat pengantar kegiatan (PDF, maks 2 MB).',
            ]);
        }

        $data = [
            'ruangan_id' => (int) $request->input('ruangan_id'),
            'tanggal_pinjam' => $request->input('tanggal_pinjam'),
            'jam_mulai' => $request->input('jam_mulai'),
            'jam_selesai' => $request->input('jam_selesai'),
            'keperluan' => $request->input('keperluan'),
            'nama_organisasi' => $request->input('kategori') === 'ormawa' ? $request->input('nama_organisasi') : null,
            'surat_pengantar_berkas_id' => $suratPengantarBerkasId,
            'jumlah_peserta' => $request->filled('jumlah_peserta') ? (int) $request->input('jumlah_peserta') : null,
        ];

        $peminjaman = $this->ruanganService->ajukan($user, $data);

        // 1. Notifikasi ke pemohon sendiri
        $user->notify(new PeminjamanDiajukan($peminjaman, 'pemohon'));

        // 2. Notifikasi ke seluruh Admin Fakultas aktif
        $admins = User::whereHas('perans', fn ($q) => $q->where('kode', PeranKode::AdminFakultas->value))
            ->where('status_akun', StatusAkun::Aktif)
            ->get();

        foreach ($admins as $admin) {
            $admin->notify(new PeminjamanDiajukan($peminjaman, 'admin'));
        }

        // 3. Notifikasi ke Kepala Lab dalam cakupan jika fasilitas laboratorium
        $prodiIds = $peminjaman->ruangan?->prodis()->pluck('prodi.id')->toArray() ?? [];
        if (! empty($prodiIds)) {
            $kalabs = User::whereHas('jabatanAktif', fn ($q) => $q->where('jenis', JenisJabatan::KepalaLab)->whereIn('prodi_id', $prodiIds))
                ->where('status_akun', StatusAkun::Aktif)
                ->get();

            foreach ($kalabs as $kalab) {
                $kalab->notify(new PeminjamanDiajukan($peminjaman, 'kalab'));
            }
        }

        $rutePrefix = $user->punyaPeran(PeranKode::Mahasiswa) ? 'dasbor.mahasiswa' : 'dasbor.dosen';

        return redirect()->route("{$rutePrefix}.peminjaman-ruangan.show", $peminjaman->id)
            ->with('status', "Permohonan peminjaman ruangan dengan nomor {$peminjaman->nomor_peminjaman} berhasil diajukan.");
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

        $peminjaman->load(['ruangan', 'suratPengantar', 'disetujuiOleh', 'dokumen']);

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
     * Batalkan permohonan reservasi ruangan oleh pemohon (hanya saat status Diajukan).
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

        // Notifikasi ke seluruh Admin Fakultas aktif
        $admins = User::whereHas('perans', fn ($q) => $q->where('kode', PeranKode::AdminFakultas->value))
            ->where('status_akun', StatusAkun::Aktif)
            ->get();

        foreach ($admins as $admin) {
            $admin->notify(new PeminjamanDibatalkan($peminjaman, $alasan));
        }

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
     * Unggah foto selfie mulai penggunaan ruangan (Disetujui -> Digunakan).
     */
    public function selfieMulai(Request $request, PeminjamanRuangan $peminjaman): RedirectResponse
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
        $this->ruanganService->mulaiGunakanRuangan($peminjaman, $user, $berkas);

        return back()->with('status', 'Foto selfie mulai penggunaan berhasil diunggah. Status kini Sedang Digunakan.');
    }

    /**
     * Unggah foto selfie selesai penggunaan ruangan (Digunakan -> MenungguVerifikasiSelesai).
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
        $this->ruanganService->selesaiGunakanRuangan($peminjaman, $user, $berkas);

        return back()->with('status', 'Foto selfie selesai penggunaan berhasil diunggah. Menunggu verifikasi fisik oleh petugas.');
    }
}
