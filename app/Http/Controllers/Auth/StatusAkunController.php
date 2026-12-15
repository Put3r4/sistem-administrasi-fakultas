<?php

namespace App\Http\Controllers\Auth;

use App\Enums\JenisBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\BerkasProfil;
use App\Models\User;
use App\Notifications\AkunPerluVerifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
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
            $berkasProfil = BerkasProfil::where('user_id', $user->id)->latest()->first();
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

        $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'no_wa' => ['required', 'string', 'regex:/^(\+62|62|0)8[1-9][0-9]{6,11}$/'],
            'berkas' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'alamat' => ['nullable', 'string'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'no_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'no_wa.regex' => 'Nomor WhatsApp harus berformat nomor Indonesia yang valid.',
            'berkas.mimes' => 'Berkas harus berformat JPG, JPEG, PNG, atau PDF.',
            'berkas.max' => 'Ukuran berkas maksimal 10 MB.',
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

            // 3. Simpan berkas baru (jika diunggah)
            if ($request->hasFile('berkas')) {
                $file = $request->file('berkas');
                $ext = $file->getClientOriginalExtension() ?: 'bin';
                $randomName = Str::random(40).'.'.$ext;
                $pathPrivat = $file->storeAs('berkas/identitas', $randomName, 'local');
                $hashSha256 = hash_file('sha256', $file->getRealPath());

                $peranKode = $user->perans->first()?->kode ?? 'mahasiswa';
                $jenisBerkas = match ($peranKode) {
                    'mahasiswa' => JenisBerkas::Ktm,
                    'dosen' => JenisBerkas::Identitas,
                    default => JenisBerkas::SkJabatan,
                };

                // Dapatkan versi berkas terakhir
                $versiTerakhir = BerkasProfil::where('user_id', $user->id)->count() + 1;

                $berkasBaru = Berkas::create([
                    'pengajuan_id' => null,
                    'persyaratan_id' => null,
                    'jenis' => $jenisBerkas,
                    'versi' => $versiTerakhir,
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
                    'berkas_id' => $berkasBaru->id,
                ]);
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
}
