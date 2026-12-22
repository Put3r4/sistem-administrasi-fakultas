<?php

namespace App\Http\Controllers\Auth;

use App\Enums\JenisBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterDosenRequest;
use App\Http\Requests\RegisterMahasiswaRequest;
use App\Http\Requests\RegisterPejabatRequest;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\BerkasProfil;
use App\Models\Peran;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Notifications\AkunPerluVerifikasi;
use App\Support\MenuHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RegisterController extends Controller
{
    /**
     * Tampilkan formulir pendaftaran akun dua langkah.
     */
    public function showRegistrationForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user->status_akun === StatusAkun::Menunggu->value || $user->status_akun === StatusAkun::Ditolak->value) {
                return redirect()->route('status-akun');
            }

            return redirect()->route('dasbor');
        }

        $daftarProdi = collect();
        $daftarDosenPa = collect();

        try {
            if (Schema::hasTable('prodi')) {
                $daftarProdi = Prodi::orderBy('nama')->get();
            }
        } catch (\Throwable) {
            $daftarProdi = collect();
        }

        try {
            if (Schema::hasTable('users') && Schema::hasTable('peran')) {
                $daftarDosenPa = User::whereHas('perans', fn ($q) => $q->where('kode', PeranKode::Dosen->value))
                    ->where('status_akun', StatusAkun::Aktif->value)
                    ->whereNull('dianonimkan_pada')
                    ->with(['profilDosen.prodi'])
                    ->orderBy('nama')
                    ->get();
            }
        } catch (\Throwable) {
            $daftarDosenPa = collect();
        }

        return view('auth.register', [
            'daftarProdi' => $daftarProdi,
            'daftarDosenPa' => $daftarDosenPa,
            'daftarAngkatan' => ProfilMahasiswa::daftarAngkatanTersedia(),
        ]);
    }

    /**
     * Proses pendaftaran akun pengguna baru dan penyimpanan berkas identitas.
     */
    public function register(Request $request): RedirectResponse
    {
        $throttleKey = Str::transliterate('register|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput()
                ->withErrors([
                    'email' => "Terlalu banyak percobaan pendaftaran dari alamat IP ini. Silakan coba lagi dalam {$seconds} detik.",
                ]);
        }

        RateLimiter::hit($throttleKey, 60);

        $peran = $request->input('peran', 'mahasiswa');

        // Validasi dengan Form Request terpisah per peran
        $validated = match ($peran) {
            'mahasiswa' => app(RegisterMahasiswaRequest::class)->validated(),
            'dosen' => app(RegisterDosenRequest::class)->validated(),
            'admin_fakultas', 'dekan', 'wakil_dekan' => app(RegisterPejabatRequest::class)->validated(),
            default => abort(422, 'Peran pendaftaran tidak valid.'),
        };

        $user = DB::transaction(function () use ($request, $peran, $validated) {
            // 1. Buat User utama
            $user = User::create([
                'nama' => $validated['nama'],
                'email' => $validated['email'] ?? null,
                'password' => Hash::make($validated['password']),
                'status_akun' => StatusAkun::Menunggu->value,
                'berlaku_hingga' => now()->addYears(4)->toDateString(),
                'diverifikasi_oleh' => null,
                'diverifikasi_pada' => null,
                'alasan_penolakan' => null,
            ]);

            // 2. Hubungkan Peran
            $peranModel = Peran::where('kode', $peran)->firstOrFail();
            $user->perans()->attach($peranModel->id);

            // 3. Buat Profil sesuai peran
            if ($peran === 'mahasiswa') {
                ProfilMahasiswa::create([
                    'user_id' => $user->id,
                    'nim' => $validated['nim'],
                    'prodi_id' => $validated['prodi_id'],
                    'angkatan' => $validated['angkatan'],
                    'tempat_lahir' => $validated['tempat_lahir'],
                    'tanggal_lahir' => $validated['tanggal_lahir'],
                    'alamat' => $validated['alamat'],
                    'no_wa' => $validated['no_wa'],
                    'dosen_pa_sementara_id' => $validated['dosen_pa_id'] ?? null,
                ]);
            } elseif ($peran === 'dosen') {
                ProfilDosen::create([
                    'user_id' => $user->id,
                    'nidn' => $validated['nidn'],
                    'prodi_id' => $validated['prodi_id'],
                    'gelar' => $validated['gelar'] ?? null,
                    'no_wa' => $validated['no_wa'],
                ]);
            } else {
                ProfilPejabat::create([
                    'user_id' => $user->id,
                    'nip_nidn' => $validated['nip_nidn'],
                    'jabatan_struktural' => $validated['jabatan_struktural'],
                    'no_wa' => $validated['no_wa'],
                ]);
            }

            // 4. Simpan Berkas Identitas di Penyimpanan Privat (bila ada), dipetakan ketat per peran
            $file = match ($peran) {
                'mahasiswa' => $request->file('mhs_foto_ktm')
                    ?? $request->file('foto_ktm')
                    ?? $request->file('berkas'),
                'dosen' => $request->file('dosen_identitas')
                    ?? $request->file('identitas')
                    ?? $request->file('berkas'),
                'admin_fakultas' => $request->file('admin_sk')
                    ?? $request->file('sk_jabatan')
                    ?? $request->file('berkas'),
                'dekan', 'wakil_dekan' => $request->file('pimpinan_sk')
                    ?? $request->file('sk_jabatan')
                    ?? $request->file('berkas'),
                default => null,
            };

            if ($file) {
                $jenisBerkas = match ($peran) {
                    'mahasiswa' => JenisBerkas::Ktm,
                    'dosen' => JenisBerkas::Identitas,
                    default => JenisBerkas::SkJabatan,
                };

                $ext = $file->getClientOriginalExtension() ?: 'bin';
                $randomName = Str::random(40).'.'.$ext;
                $pathPrivat = $file->storeAs('berkas/identitas', $randomName, 'local');
                $hashSha256 = hash_file('sha256', $file->getRealPath());

                $berkas = Berkas::create([
                    'pengajuan_id' => null,
                    'persyaratan_id' => null,
                    'jenis' => $jenisBerkas,
                    'versi' => 1,
                    'aktif' => true,
                    'path_privat' => $pathPrivat,
                    'nama_asli' => $file->getClientOriginalName(),
                    'mime' => $file->getClientMimeType() ?: 'application/octet-stream',
                    'ukuran' => $file->getSize(),
                    'hash_sha256' => $hashSha256,
                    'sensitif' => true,
                    'diunggah_oleh' => $user->id,
                ]);

                BerkasProfil::create([
                    'user_id' => $user->id,
                    'jenis' => $jenisBerkas->value,
                    'periode_id' => null,
                    'berkas_id' => $berkas->id,
                ]);
            }

            // 5. Notifikasi ke seluruh Super Admin
            $superAdmins = User::whereHas('perans', fn ($q) => $q->where('kode', PeranKode::SuperAdmin->value))->get();
            if ($superAdmins->isNotEmpty()) {
                Notification::send($superAdmins, new AkunPerluVerifikasi($user));
            }

            // 6. Catat Audit Log
            AuditLog::catat(
                'registrasi_akun',
                'User',
                (string) $user->id,
                [
                    'peran' => $peran,
                    'email' => $user->email,
                    'nama' => $user->nama,
                ],
                $user
            );

            return $user;
        });

        // Masuk langsung untuk melihat status akun pribadi
        Auth::login($user);
        MenuHelper::buatTokenSesiNavigasiBaru();

        return redirect()->route('status-akun')->with(
            'status',
            'Pendaftaran berhasil diajukan! Silakan tunggu konfirmasi akun Anda.'
        );
    }
}
