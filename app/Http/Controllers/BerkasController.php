<?php

namespace App\Http\Controllers;

use App\Enums\KelasBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Models\Berkas;
use App\Models\Layanan;
use App\Models\LinimasaPengajuan;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\User;
use App\Services\BerkasService;
use App\Services\PengajuanService;
use App\Services\YudisiumService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BerkasController extends Controller
{
    public function __construct(
        protected BerkasService $berkasService,
        protected PengajuanService $pengajuanService,
    ) {}

    /**
     * Tampilkan atau pratinjau berkas privat secara inline dengan pemeriksaan BerkasPolicy.
     */
    public function lihat(Berkas $berkas): Response|BinaryFileResponse
    {
        Gate::authorize('view', $berkas);

        $disk = Storage::disk('local');

        if (! $disk->exists($berkas->path_privat)) {
            abort(404, 'Berkas fisik tidak ditemukan di penyimpanan server.');
        }

        $path = $disk->path($berkas->path_privat);

        $response = response()->file($path, [
            'Content-Type' => $berkas->mime,
            'Content-Disposition' => 'inline; filename="'.$berkas->nama_asli.'"',
        ]);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $adalahPdf = str_starts_with((string) $berkas->mime, 'application/pdf');
        $response->headers->set('Cache-Control', $adalahPdf ? 'private, max-age=120' : 'private, no-store');

        return $response;
    }

    /**
     * Unduh berkas fisik privat sebagai lampiran (attachment).
     */
    public function unduh(Berkas $berkas): BinaryFileResponse
    {
        Gate::authorize('download', $berkas);

        $disk = Storage::disk('local');

        if (! $disk->exists($berkas->path_privat)) {
            abort(404, 'Berkas fisik tidak ditemukan di penyimpanan server.');
        }

        $path = $disk->path($berkas->path_privat);

        $response = response()->download($path, $berkas->nama_asli, [
            'Content-Type' => $berkas->mime,
        ]);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    /**
     * Unggah berkas pada slot persyaratan (AJAX atau Form POST).
     */
    public function unggah(Request $request, PersyaratanLayanan $persyaratan, ?Pengajuan $pengajuan = null): JsonResponse|RedirectResponse
    {
        $request->validate([
            'berkas' => ['required', 'file'],
        ]);

        $user = $request->user();
        if ($persyaratan->kelas_berkas === KelasBerkas::Admin) {
            abort(403, 'Slot berkas ini khusus diunggah oleh Admin Fakultas pada panel hasil layanan.');
        }

        if ($persyaratan->kode_slot === YudisiumService::KODE_SLOT_SURAT_PERSETUJUAN) {
            abort(403, 'Surat Persetujuan Yudisium diterbitkan otomatis setelah persetujuan Dosen PA dan Ketua Program Studi.');
        }

        $persyaratan->loadMissing('layanan');
        $layanan = $persyaratan->layanan;
        abort_unless($layanan instanceof Layanan, 404);
        $drafBaru = $pengajuan === null;
        $pengajuan = $this->pastikanPengajuanUnggahan($user, $layanan, $pengajuan, $persyaratan);

        $berkas = $this->berkasService->simpanBerkasPengajuan(
            file: $request->file('berkas'),
            persyaratan: $persyaratan,
            pengajuan: $pengajuan,
            pengunggah: $user
        );

        if ($pengajuan->status === StatusPengajuan::Diajukan) {
            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => StatusPengajuan::Diajukan->value,
                'status_ke' => StatusPengajuan::Diajukan->value,
                'pelaku_id' => $user->id,
                'peran_pelaku' => $user->punyaPeran(PeranKode::Dosen) && ! $user->punyaPeran(PeranKode::Mahasiswa) ? 'dosen' : 'mahasiswa',
                'aksi' => 'Ganti Berkas Persyaratan',
                'catatan' => "Pemohon mengganti berkas pada slot {$persyaratan->nama_persyaratan} (versi {$berkas->versi}) sebelum proses verifikasi dimulai.",
                'created_at' => now(),
            ]);
        }

        $rutePrefix = $this->rutePrefixPengajuan($user, $layanan);
        $tautan = [
            'pengajuan_id' => $pengajuan->id,
            'kirim_url' => route("{$rutePrefix}.ajukan.kirim", ['layanan' => $layanan->slug, 'pengajuan' => $pengajuan->id]),
            'draf_url' => route("{$rutePrefix}.ajukan.draf", ['layanan' => $layanan->slug, 'pengajuan' => $pengajuan->id]),
            'edit_url' => route("{$rutePrefix}.ajukan.edit", ['layanan' => $layanan->slug, 'pengajuan' => $pengajuan->id]),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'sukses' => true,
                'pesan' => 'Berkas berhasil diunggah.',
                ...$tautan,
                'berkas' => [
                    'id' => $berkas->id,
                    'nama_asli' => $berkas->nama_asli,
                    'ukuran' => round($berkas->ukuran / 1024 / 1024, 2).' MB',
                    'versi' => $berkas->versi,
                    'lihat_url' => route('berkas.lihat', $berkas),
                    'unduh_url' => route('berkas.unduh', $berkas),
                    'hapus_url' => route('berkas.hapus', $berkas),
                ],
            ]);
        }

        if ($drafBaru) {
            return redirect()
                ->to($tautan['edit_url'])
                ->with('sukses', "Berkas {$berkas->nama_asli} berhasil diunggah.");
        }

        return back()->with('sukses', "Berkas {$berkas->nama_asli} berhasil diunggah.");
    }

    /**
     * Kaitkan unggahan ke draf milik pemohon. Tanpa pengajuan, buat draf baru agar berkas tidak tertinggal di luar permohonan.
     */
    protected function pastikanPengajuanUnggahan(
        User $user,
        Layanan $layanan,
        ?Pengajuan $pengajuan,
        PersyaratanLayanan $persyaratan
    ): Pengajuan {
        if ($pengajuan) {
            abort_unless((int) $pengajuan->user_id === (int) $user->id, 403);

            if ((int) $pengajuan->layanan_id !== (int) $layanan->id) {
                throw ValidationException::withMessages([
                    'berkas' => 'Berkas ini tidak sesuai dengan layanan pada pengajuan.',
                ]);
            }

            if ($persyaratan->adalahPascaPersetujuan()) {
                if ($pengajuan->status !== StatusPengajuan::MenungguTtdLuar) {
                    throw ValidationException::withMessages([
                        'berkas' => 'Berkas hasil pindaian persetujuan hanya dapat diunggah setelah Lembar Persetujuan ber-TTD Dekan diterbitkan (status Menunggu TTD Luar).',
                    ]);
                }

                return $pengajuan;
            }

            if ($pengajuan->dokumenTerbitAktif()->exists()) {
                throw ValidationException::withMessages([
                    'berkas' => 'Berkas tidak dapat diubah karena dokumen resmi sudah diterbitkan.',
                ]);
            }

            if (! in_array($pengajuan->status, [
                StatusPengajuan::Draf,
                StatusPengajuan::Diajukan,
                StatusPengajuan::PerluRevisi,
                StatusPengajuan::Ditolak,
            ], true)) {
                throw ValidationException::withMessages([
                    'berkas' => 'Berkas hanya dapat diganti saat pengajuan berstatus Draf, Diajukan (sebelum diverifikasi), atau Perlu Revisi.',
                ]);
            }

            $pengajuan->loadMissing('yudisium');
            $yudisium = $pengajuan->yudisium;

            if (in_array($yudisium?->tahap, [TahapYudisium::VerifikasiPa, TahapYudisium::MenungguKaprodi], true)) {
                throw ValidationException::withMessages([
                    'berkas' => 'Berkas dikunci sementara pendaftaran yudisium sedang diverifikasi Dosen PA atau Ketua Program Studi.',
                ]);
            }

            if (
                $persyaratan->kode_slot === YudisiumService::KODE_SLOT_TRANSKRIP_PA
                && $yudisium
                && (
                    $yudisium->status_pa === 'Disetujui'
                    || $yudisium->status_kaprodi === 'Disetujui'
                    || $yudisium->tahap === TahapYudisium::SiapDiajukan
                )
            ) {
                throw ValidationException::withMessages([
                    'berkas' => 'Transkrip Nilai yang sudah diverifikasi Dosen PA / Ketua Program Studi tidak dapat diganti secara mandiri.',
                ]);
            }

            return $pengajuan;
        }

        Gate::authorize('create', [Pengajuan::class, $layanan]);

        return $this->pengajuanService->simpanDraf($user, $layanan, []);
    }

    protected function rutePrefixPengajuan(User $user, Layanan $layanan): string
    {
        if ($layanan->kelompok === 'dosen' || ($user->punyaPeran(PeranKode::Dosen) && ! $user->punyaPeran(PeranKode::Mahasiswa))) {
            return 'dasbor.dosen';
        }

        return 'dasbor.mahasiswa';
    }

    /**
     * Hapus berkas draf unggahan.
     */
    public function hapus(Berkas $berkas): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $berkas);

        $this->berkasService->hapusBerkas($berkas);

        if (request()->wantsJson()) {
            return response()->json([
                'sukses' => true,
                'pesan' => 'Berkas berhasil dihapus.',
            ]);
        }

        return back()->with('sukses', 'Berkas berhasil dihapus.');
    }

    /**
     * Dapatkan daftar riwayat versi berkas pada slot tertentu.
     */
    public function riwayatVersi(Pengajuan $pengajuan, PersyaratanLayanan $persyaratan): JsonResponse
    {
        Gate::authorize('view', $pengajuan);

        $riwayat = $this->berkasService->riwayatVersi($pengajuan, $persyaratan);

        return response()->json([
            'sukses' => true,
            'riwayat' => $riwayat->map(fn (Berkas $b) => [
                'id' => $b->id,
                'versi' => $b->versi,
                'aktif' => $b->aktif,
                'nama_asli' => $b->nama_asli,
                'ukuran' => round($b->ukuran / 1024 / 1024, 2).' MB',
                'created_at' => $b->created_at?->format('d/m/Y H:i').' WITA',
                'lihat_url' => route('berkas.lihat', $b),
                'unduh_url' => route('berkas.unduh', $b),
            ]),
        ]);
    }
}
