<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\JenisBerkas;
use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusRelasi;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\SetujuiAkunMassalRequest;
use App\Models\AuditLog;
use App\Models\BerkasProfil;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Notifications\RelasiDiminta;
use App\Services\BerkasService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VerifikasiAkunController extends Controller
{
    /**
     * Tampilkan antrean akun yang menunggu verifikasi oleh Super Admin.
     */
    public function index(Request $request): View
    {
        Gate::authorize('verifikasi-akun');

        $peranFilter = $request->input('peran');
        $search = $request->input('q');

        $query = User::where('status_akun', StatusAkun::Menunggu->value)
            ->with(['perans', 'profilMahasiswa.prodi', 'profilDosen.prodi', 'profilPejabat'])
            ->latest();

        if ($peranFilter) {
            $query->whereHas('perans', fn (Builder $q) => $q->where('kode', $peranFilter));
        }

        if ($search) {
            $query->where(function (Builder $q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('profilMahasiswa', fn ($m) => $m->where('nim', 'like', "%{$search}%"))
                    ->orWhereHas('profilDosen', fn ($d) => $d->where('nidn', 'like', "%{$search}%"))
                    ->orWhereHas('profilPejabat', fn ($p) => $p->where('nip_nidn', 'like', "%{$search}%"));
            });
        }

        $daftarAkun = $query->paginate(15)->withQueryString();

        $idsMassal = $daftarAkun->getCollection()
            ->filter(fn (User $akun): bool => $akun->bolehDisetujuiMassal())
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values();

        return view('dasbor.super-admin.verifikasi-akun', [
            'daftarAkun' => $daftarAkun,
            'peranFilter' => $peranFilter,
            'search' => $search,
            'idsMassal' => $idsMassal,
        ]);
    }

    /**
     * Tampilkan detail permohonan verifikasi akun dan berkas identitas.
     */
    public function show(User $user): View
    {
        Gate::authorize('verifikasi-akun');

        $user->load(['perans', 'profilMahasiswa.prodi', 'profilMahasiswa.dosenPaSementara', 'profilDosen.prodi', 'profilPejabat']);

        $berkasList = BerkasProfil::where('user_id', $user->id)
            ->with('berkas')
            ->orderByDesc('id')
            ->get()
            ->groupBy('jenis')
            ->flatMap(static function ($grup) {
                $ringkas = BerkasService::ringkasDuaVersiSlot($grup->pluck('berkas'));

                return array_values(array_filter([
                    $ringkas['aktif'],
                    $ringkas['sebelumnya'],
                ]));
            })
            ->unique('id')
            ->values();

        $riwayatPenolakan = AuditLog::where('aksi', 'verifikasi_akun_ditolak')
            ->where('objek_tipe', 'User')
            ->where('objek_id', (string) $user->id)
            ->with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('dasbor.super-admin.verifikasi-detail', [
            'pendaftar' => $user,
            'berkasList' => $berkasList,
            'riwayatPenolakan' => $riwayatPenolakan,
        ]);
    }

    /**
     * Ganti berkas bukti identitas pendaftar oleh Super Admin pada halaman verifikasi akun.
     */
    public function gantiBerkasProfil(Request $request, User $user, BerkasService $berkasService): RedirectResponse
    {
        Gate::authorize('verifikasi-akun');

        if ($user->dianonimkan_pada !== null) {
            return back()->withErrors([
                'berkas' => 'Berkas profil akun yang telah dianonimkan tidak dapat diubah.',
            ]);
        }

        $validated = $request->validate([
            'berkas' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'alasan' => ['nullable', 'string', 'max:500'],
        ], [
            'berkas.required' => 'Pilih berkas identitas pengganti terlebih dahulu.',
            'berkas.file' => 'Berkas identitas tidak valid.',
            'berkas.mimes' => 'Berkas identitas harus berformat JPG, JPEG, PNG, atau PDF.',
            'berkas.max' => 'Ukuran berkas identitas maksimal 2 MB.',
        ]);

        $user->loadMissing('perans');
        $jenisBerkas = match (true) {
            $user->punyaPeranDiDb(PeranKode::Mahasiswa) => JenisBerkas::Ktm,
            $user->punyaPeranDiDb(PeranKode::Dosen) => JenisBerkas::Identitas,
            default => JenisBerkas::SkJabatan,
        };

        $berkasBaru = $berkasService->simpanBerkasProfil(
            file: $request->file('berkas'),
            user: $user,
            jenisBerkas: $jenisBerkas,
            pelaku: $request->user(),
        );

        AuditLog::catat(
            'ganti_berkas_profil_admin',
            'User',
            (string) $user->id,
            [
                'jenis_berkas' => $jenisBerkas->value,
                'berkas_id' => $berkasBaru->id,
                'nama_asli' => $berkasBaru->nama_asli,
                'versi' => $berkasBaru->versi,
                'alasan' => trim((string) ($validated['alasan'] ?? '')) ?: null,
            ],
            $request->user()
        );

        return back()->with(
            'status',
            "Berkas {$jenisBerkas->label()} milik {$user->nama} berhasil diganti (versi {$berkasBaru->versi})."
        );
    }

    /**
     * Setujui pendaftaran akun dan ubah status menjadi aktif.
     */
    public function setujui(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('verifikasi-akun');

        // Pemeriksaan aturan khusus: Hanya boleh ada satu Dekan aktif di fakultas
        if ($user->punyaPeranDiDb(PeranKode::Dekan)) {
            $adaDekanAktif = User::where('id', '!=', $user->id)
                ->whereHas('perans', fn (Builder $q) => $q->where('kode', PeranKode::Dekan->value))
                ->where('status_akun', StatusAkun::Aktif->value)
                ->exists();

            if ($adaDekanAktif) {
                return back()->withErrors([
                    'error' => 'Hanya boleh ada satu Dekan aktif. Harap nonaktifkan akun Dekan yang sedang aktif terlebih dahulu sebelum mengaktifkan Dekan baru.',
                ]);
            }
        }

        DB::transaction(function () use ($user) {
            $this->aktifkanPendaftaran($user);
        });

        return redirect()->route('dasbor.super-admin.verifikasi-akun')->with(
            'status',
            "Akun {$user->nama} berhasil disetujui dan telah aktif."
        );
    }

    /**
     * Setujui beberapa akun Mahasiswa dan Dosen sekaligus.
     */
    public function setujuiMassal(SetujuiAkunMassalRequest $request): RedirectResponse
    {
        $ids = collect($request->validated('ids'))
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        $jumlah = DB::transaction(function () use ($ids): int {
            $pengguna = User::query()
                ->whereIn('id', $ids)
                ->lockForUpdate()
                ->get();

            $pengguna->load(['perans', 'profilMahasiswa']);

            if ($pengguna->count() !== count($ids)) {
                throw ValidationException::withMessages([
                    'ids' => 'Sebagian akun yang dipilih tidak ditemukan.',
                ]);
            }

            foreach ($pengguna as $akun) {
                if ($akun->status_akun !== StatusAkun::Menunggu->value || ! $akun->bolehDisetujuiMassal()) {
                    throw ValidationException::withMessages([
                        'ids' => 'Persetujuan massal hanya untuk akun Mahasiswa dan Dosen yang masih menunggu verifikasi. Akun lain harus diverifikasi satu per satu.',
                    ]);
                }
            }

            foreach ($pengguna as $akun) {
                $this->aktifkanPendaftaran($akun);
            }

            return $pengguna->count();
        });

        return redirect()->route('dasbor.super-admin.verifikasi-akun')->with(
            'status',
            "{$jumlah} akun Mahasiswa dan Dosen berhasil disetujui dan telah aktif."
        );
    }

    /**
     * Tolak pendaftaran akun dengan mencatat alasan penolakan wajib.
     */
    public function tolak(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('verifikasi-akun');

        $request->validate([
            'alasan_penolakan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan akun wajib diisi.',
            'alasan_penolakan.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $alasan = $request->input('alasan_penolakan');

        $user->update([
            'status_akun' => StatusAkun::Ditolak->value,
            'diverifikasi_oleh' => auth()->id(),
            'diverifikasi_pada' => now(),
            'alasan_penolakan' => $alasan,
        ]);

        AuditLog::catat(
            'verifikasi_akun_ditolak',
            'User',
            (string) $user->id,
            [
                'nama' => $user->nama,
                'email' => $user->email,
                'alasan' => $alasan,
            ],
            auth()->user()
        );

        return redirect()->route('dasbor.super-admin.verifikasi-akun')->with(
            'status',
            "Pendaftaran akun {$user->nama} telah ditolak dengan alasan tercatat."
        );
    }

    /**
     * Aktifkan pendaftaran akun yang sudah lolos pemeriksaan peran.
     */
    private function aktifkanPendaftaran(User $user): void
    {
        $user->loadMissing(['perans', 'profilMahasiswa']);

        $user->update([
            'status_akun' => StatusAkun::Aktif->value,
            'diverifikasi_oleh' => auth()->id(),
            'diverifikasi_pada' => now(),
            'alasan_penolakan' => null,
        ]);

        if ($user->punyaPeranDiDb(PeranKode::Mahasiswa) && $user->profilMahasiswa?->dosen_pa_sementara_id) {
            $dosenId = $user->profilMahasiswa->dosen_pa_sementara_id;
            $dosen = User::find($dosenId);

            if ($dosen && $dosen->punyaPeranDiDb(PeranKode::Dosen) && $dosen->aksesAktif()) {
                $relasi = RelasiAkademik::create([
                    'mahasiswa_id' => $user->id,
                    'dosen_id' => $dosenId,
                    'jenis' => JenisRelasi::Pa,
                    'status' => StatusRelasi::MenungguKonfirmasi,
                    'diajukan_oleh' => $user->id,
                    'mulai' => now()->toDateString(),
                ]);

                $dosen->notify(new RelasiDiminta($user, $relasi));
            }
        }

        AuditLog::catat(
            'verifikasi_akun_disetujui',
            'User',
            (string) $user->id,
            [
                'nama' => $user->nama,
                'email' => $user->email,
                'peran' => $user->perans->pluck('kode')->all(),
            ],
            auth()->user()
        );
    }
}
