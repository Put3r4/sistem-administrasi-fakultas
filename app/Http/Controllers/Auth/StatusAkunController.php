<?php

namespace App\Http\Controllers\Auth;

use App\Enums\JenisBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BerkasProfil;
use App\Models\User;
use App\Notifications\AkunPerluVerifikasi;
use App\Services\BerkasService;
use App\Support\IdentitasAkunUnik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class StatusAkunController extends Controller
{
    /**
     * Tampilkan halaman status akun pendaftar / pengguna.
     */
    public function show(Request $request): View
    {
        $user = Auth::user();

        // Ambil berkas identitas yang dilampirkan pengguna (jika ada)
        $berkas = null;
        $riwayatPenolakan = collect();
        if ($user) {
            $berkasProfil = BerkasProfil::where('user_id', $user->id)->latest('id')->first();
            $berkas = $berkasProfil?->berkas;

            $riwayatPenolakan = AuditLog::where('aksi', 'verifikasi_akun_ditolak')
                ->where('objek_tipe', 'User')
                ->where('objek_id', (string) $user->id)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get();
        }

        return view('auth.status-akun', [
            'user' => $user,
            'berkas' => $berkas,
            'riwayatPenolakan' => $riwayatPenolakan,
        ]);
    }

    /**
     * Ajukan perbaikan data dan unggah ulang berkas identitas untuk akun yang ditolak.
     */
    public function perbaiki(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if (! $user || $user->status_akun !== StatusAkun::Ditolak->value) {
            return redirect()->route('status-akun')->withErrors([
                'error' => 'Aksi perbaikan hanya diperbolehkan untuk akun dengan status ditolak.',
            ]);
        }

        $rawWa = preg_replace('/[^0-9]/', '', (string) $request->input('no_wa', '')) ?? '';
        if (str_starts_with($rawWa, '62')) {
            $rawWa = '0'.substr($rawWa, 2);
        }
        $request->merge(['no_wa' => $rawWa]);

        $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'no_wa' => ['required', 'string', 'regex:/^08[0-9]{10,11}$/', IdentitasAkunUnik::aturanNoWa($user->id)],
            'berkas' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'alamat' => ['nullable', 'string'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'no_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'no_wa.regex' => 'Nomor WhatsApp wajib diawali 08 dan berjumlah tepat 12–13 digit angka.',
            'berkas.mimes' => 'Berkas harus berformat JPG, JPEG, PNG, atau PDF.',
            'berkas.max' => 'Ukuran berkas maksimal 2 MB.',
        ]);

        DB::transaction(function () use ($request, $user) {
            // 1. Perbarui nama pada User
            $user->nama = $request->input('nama');
            $user->status_akun = StatusAkun::Menunggu->value;
            $user->alasan_penolakan = null;
            $user->save();

            // 2. Perbarui nomor WhatsApp dan alamat di Profil
            if ($user->profilMahasiswa) {
                $user->profilMahasiswa->update([
                    'no_wa' => $request->input('no_wa'),
                    'alamat' => $request->input('alamat') ?? $user->profilMahasiswa->alamat,
                ]);
            } elseif ($user->profilDosen) {
                $user->profilDosen->update([
                    'no_wa' => $request->input('no_wa'),
                ]);
            } elseif ($user->profilPejabat) {
                $user->profilPejabat->update([
                    'no_wa' => $request->input('no_wa'),
                ]);
            }

            // 3. Simpan berkas baru (maksimal 2 berkas unik per jenis: sebelumnya & terbaru)
            if ($request->hasFile('berkas')) {
                $peranKode = $user->perans->first()?->kode ?? 'mahasiswa';
                $jenisBerkas = match ($peranKode) {
                    'mahasiswa' => JenisBerkas::Ktm,
                    'dosen' => JenisBerkas::Identitas,
                    default => JenisBerkas::SkJabatan,
                };

                app(BerkasService::class)->simpanBerkasProfil(
                    file: $request->file('berkas'),
                    user: $user,
                    jenisBerkas: $jenisBerkas,
                );
            }

            // 4. Notifikasi ulang ke Super Admin
            $superAdmins = User::whereHas('perans', fn ($q) => $q->where('kode', PeranKode::SuperAdmin->value))->get();
            if ($superAdmins->isNotEmpty()) {
                Notification::send($superAdmins, new AkunPerluVerifikasi($user));
            }

            // 5. Catat Audit Log
            AuditLog::catat(
                'perbaikan_data_registrasi',
                'User',
                (string) $user->id,
                [
                    'pesan' => 'Pengguna mengajukan perbaikan data registrasi setelah ditolak.',
                ],
                $user
            );
        });

        return redirect()->route('status-akun')->with(
            'status',
            'Perbaikan data berhasil diajukan! Silakan tunggu konfirmasi akun Anda.'
        );
    }

    /**
     * Ganti berkas bukti identitas (KTM/Identitas/SK Jabatan) saat akun masih menunggu verifikasi.
     */
    public function gantiBerkas(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if (! $user || $user->status_akun !== StatusAkun::Menunggu->value) {
            abort(403, 'Penggantian berkas registrasi hanya diperbolehkan untuk akun yang masih menunggu verifikasi.');
        }

        $request->validate([
            'berkas' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'berkas.required' => 'Pilih berkas pengganti terlebih dahulu.',
            'berkas.file' => 'Berkas tidak valid.',
            'berkas.mimes' => 'Berkas harus berformat JPG, JPEG, PNG, atau PDF.',
            'berkas.max' => 'Ukuran berkas maksimal 2 MB.',
        ]);

        $peranKode = $user->perans->first()?->kode ?? 'mahasiswa';
        $jenisBerkas = match ($peranKode) {
            'mahasiswa' => JenisBerkas::Ktm,
            'dosen' => JenisBerkas::Identitas,
            default => JenisBerkas::SkJabatan,
        };

        $berkasBaru = app(BerkasService::class)->simpanBerkasProfil(
            file: $request->file('berkas'),
            user: $user,
            jenisBerkas: $jenisBerkas,
            pelaku: $user,
        );

        AuditLog::catat(
            'ganti_berkas_registrasi_menunggu',
            'User',
            (string) $user->id,
            [
                'jenis_berkas' => $jenisBerkas->value,
                'berkas_id' => $berkasBaru->id,
                'nama_asli' => $berkasBaru->nama_asli,
                'versi' => $berkasBaru->versi,
            ],
            $user
        );

        return redirect()->route('status-akun')->with(
            'status',
            'Berkas bukti identitas berhasil diperbarui. Super Admin akan meninjau berkas terbaru Anda.'
        );
    }
}
