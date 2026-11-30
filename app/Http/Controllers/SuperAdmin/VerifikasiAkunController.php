<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusRelasi;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BerkasProfil;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Notifications\RelasiDiminta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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

        return view('dasbor.super-admin.verifikasi-akun', [
            'daftarAkun' => $daftarAkun,
            'peranFilter' => $peranFilter,
            'search' => $search,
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
            ->latest()
            ->get()
            ->pluck('berkas');

        return view('dasbor.super-admin.verifikasi-detail', [
            'pendaftar' => $user,
            'berkasList' => $berkasList,
        ]);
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
            $user->update([
                'status_akun' => StatusAkun::Aktif->value,
                'diverifikasi_oleh' => auth()->id(),
                'diverifikasi_pada' => now(),
                'alasan_penolakan' => null,
            ]);

            // Jika mahasiswa memilih Dosen PA saat registrasi, buat relasi akademik berstatus menunggu konfirmasi
            if ($user->punyaPeran(PeranKode::Mahasiswa) && $user->profilMahasiswa?->dosen_pa_sementara_id) {
                $dosenId = $user->profilMahasiswa->dosen_pa_sementara_id;

                $relasi = RelasiAkademik::create([
                    'mahasiswa_id' => $user->id,
                    'dosen_id' => $dosenId,
                    'jenis' => JenisRelasi::Pa,
                    'status' => StatusRelasi::MenungguKonfirmasi,
                    'diajukan_oleh' => $user->id,
                    'mulai' => now()->toDateString(),
                ]);

                $dosen = User::find($dosenId);
                if ($dosen) {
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
        });

        return redirect()->route('dasbor.super-admin.verifikasi-akun')->with(
            'status',
            "Akun {$user->nama} berhasil disetujui dan telah aktif."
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
}
