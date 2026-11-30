<?php

namespace App\Http\Controllers;

use App\Enums\JenisBerkas;
use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusRelasi;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\BerkasProfil;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Tampilkan profil pengguna sesuai peran aktif.
     */
    public function show(): View
    {
        $user = Auth::user()->load([
            'perans',
            'profilMahasiswa.prodi',
            'profilMahasiswa.dosenPaSementara',
            'profilDosen.prodi',
            'profilPejabat',
            'jabatanAktif.prodi',
        ]);

        $dosenPaAktif = null;
        $pengajuanMenunggu = null;
        $pengajuanDitolakTerakhir = null;
        $riwayatRelasi = collect();
        $daftarDosenAktif = collect();
        $berkasKtm = null;

        if ($user->punyaPeran(PeranKode::Mahasiswa)) {
            $berkasKtm = BerkasProfil::where('user_id', $user->id)
                ->where('jenis', JenisBerkas::Ktm->value)
                ->with('berkas')
                ->latest('id')
                ->first()?->berkas;

            $dosenPaAktif = $user->relasiSebagaiMahasiswa()
                ->where('jenis', JenisRelasi::Pa->value)
                ->where('status', StatusRelasi::Dikonfirmasi->value)
                ->where(function ($q) {
                    $q->whereNull('berakhir')->orWhere('berakhir', '>=', now()->toDateString());
                })
                ->with('dosen.profilDosen.prodi')
                ->first();

            $pengajuanMenunggu = $user->relasiSebagaiMahasiswa()
                ->where('jenis', JenisRelasi::Pa->value)
                ->where('status', StatusRelasi::MenungguKonfirmasi->value)
                ->with('dosen.profilDosen.prodi')
                ->latest()
                ->first();

            $pengajuanDitolakTerakhir = $user->relasiSebagaiMahasiswa()
                ->where('jenis', JenisRelasi::Pa->value)
                ->where('status', StatusRelasi::Ditolak->value)
                ->with('dosen.profilDosen.prodi')
                ->latest('updated_at')
                ->first();

            $riwayatRelasi = $user->relasiSebagaiMahasiswa()
                ->where('jenis', JenisRelasi::Pa->value)
                ->with('dosen.profilDosen.prodi')
                ->latest()
                ->take(10)
                ->get();

            $daftarDosenAktif = User::whereHas('perans', fn ($q) => $q->where('kode', 'dosen'))
                ->where('status_akun', StatusAkun::Aktif->value)
                ->with('profilDosen.prodi')
                ->orderBy('nama')
                ->get();
        }

        return view('dasbor.profil', [
            'user' => $user,
            'dosenPaAktif' => $dosenPaAktif,
            'pengajuanMenunggu' => $pengajuanMenunggu,
            'pengajuanDitolakTerakhir' => $pengajuanDitolakTerakhir,
            'riwayatRelasi' => $riwayatRelasi,
            'daftarDosenAktif' => $daftarDosenAktif,
            'berkasKtm' => $berkasKtm,
        ]);
    }

    /**
     * Perbarui data diri pengguna sesuai peran (NIM/NIDN/NIP tidak dapat diubah sendiri).
     */
    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $rules = [
            'nama' => ['required', 'string', 'min:3', 'max:150'],
        ];

        if ($user->punyaPeran(PeranKode::Mahasiswa)) {
            $rawTanggal = $request->input('tanggal_lahir');
            if (is_string($rawTanggal) && trim($rawTanggal) !== '') {
                $trimmed = trim($rawTanggal);
                if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $trimmed, $m)) {
                    if (checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                        $request->merge([
                            'tanggal_lahir' => sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]),
                        ]);
                    }
                }
            }

            $batasTermuda = now()->subYears(15)->toDateString();
            $batasTertua = now()->subYears(70)->toDateString();

            $rules['no_wa'] = ['required', 'string', 'regex:/^08[0-9]{10,11}$/'];
            $rules['tempat_lahir'] = ['nullable', 'string', 'min:2', 'max:100', 'not_regex:/[0-9]/'];
            $rules['tanggal_lahir'] = ['nullable', 'date', "after_or_equal:{$batasTertua}", "before_or_equal:{$batasTermuda}"];
            $rules['alamat'] = ['nullable', 'string', 'min:5', 'max:500'];
        } elseif ($user->punyaPeran(PeranKode::Dosen)) {
            $rules['no_wa'] = ['required', 'string', 'regex:/^08[0-9]{10,11}$/'];
            $rules['gelar'] = ['nullable', 'string', 'max:50'];
        } elseif ($user->profilPejabat) {
            $rules['no_wa'] = ['required', 'string', 'regex:/^08[0-9]{10,11}$/'];
        }

        $validated = $request->validate($rules, [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.min' => 'Nama lengkap minimal 3 karakter.',
            'no_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'no_wa.regex' => 'Nomor WhatsApp wajib diawali 08 dan berjumlah tepat 12–13 digit angka.',
            'tempat_lahir.min' => 'Tempat lahir minimal 2 karakter.',
            'tempat_lahir.not_regex' => 'Tempat lahir tidak boleh mengandung angka.',
            'tanggal_lahir.date' => 'Format tanggal lahir tidak valid (gunakan dd/mm/yyyy).',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak logis (usia mahasiswa minimal 15 tahun).',
            'tanggal_lahir.after_or_equal' => 'Tanggal lahir tidak logis (usia mahasiswa maksimal 70 tahun).',
            'alamat.min' => 'Alamat tinggal minimal 5 karakter.',
        ]);

        $user->nama = $validated['nama'];
        $user->save();

        if ($user->profilMahasiswa) {
            $tanggal = $user->profilMahasiswa->tanggal_lahir;
            if (! empty($validated['tanggal_lahir'])) {
                try {
                    $tanggal = str_contains($validated['tanggal_lahir'], '/')
                        ? Carbon::createFromFormat('d/m/Y', trim($validated['tanggal_lahir']))->format('Y-m-d')
                        : Carbon::parse($validated['tanggal_lahir'])->format('Y-m-d');
                } catch (\Throwable) {
                    $tanggal = $user->profilMahasiswa->tanggal_lahir;
                }
            }

            $user->profilMahasiswa->update([
                'no_wa' => $validated['no_wa'] ?? $user->profilMahasiswa->no_wa,
                'tempat_lahir' => $validated['tempat_lahir'] ?? $user->profilMahasiswa->tempat_lahir,
                'tanggal_lahir' => $tanggal,
                'alamat' => $validated['alamat'] ?? $user->profilMahasiswa->alamat,
            ]);
        } elseif ($user->profilDosen) {
            $user->profilDosen->update([
                'no_wa' => $validated['no_wa'] ?? $user->profilDosen->no_wa,
                'gelar' => $validated['gelar'] ?? $user->profilDosen->gelar,
            ]);
        } elseif ($user->profilPejabat) {
            $user->profilPejabat->update([
                'no_wa' => $validated['no_wa'] ?? $user->profilPejabat->no_wa,
            ]);
        }

        AuditLog::catat(
            'perbarui_profil',
            'User',
            (string) $user->id,
            ['nama' => $user->nama],
            $user
        );

        return back()->with('status', 'Data profil Anda berhasil diperbarui.');
    }

    /**
     * Perbarui kata sandi akun dengan verifikasi kata sandi lama.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $request->validate([
            'sandi_lama' => ['required', 'current_password'],
            'sandi_baru' => ['required', 'string', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()],
        ], [
            'sandi_lama.required' => 'Kata sandi saat ini wajib diisi.',
            'sandi_lama.current_password' => 'Kata sandi saat ini tidak cocok dengan data kami.',
            'sandi_baru.required' => 'Kata sandi baru wajib diisi.',
            'sandi_baru.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'sandi_baru.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $user->update([
            'password' => Hash::make($request->input('sandi_baru')),
        ]);

        AuditLog::catat(
            'ubah_kata_sandi',
            'User',
            (string) $user->id,
            [],
            $user
        );

        return back()->with('status', 'Kata sandi Anda telah berhasil diperbarui.');
    }

    /**
     * Unggah atau perbarui Foto Kartu Tanda Mahasiswa (KTM) dari halaman profil.
     */
    public function unggahKtm(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if (! $user || ! $user->punyaPeran(PeranKode::Mahasiswa)) {
            abort(403, 'Hanya mahasiswa yang dapat mengunggah Foto KTM pada halaman profil.');
        }

        $request->validate([
            'foto_ktm' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ], [
            'foto_ktm.required' => 'Berkas Foto KTM wajib dipilih terlebih dahulu.',
            'foto_ktm.file' => 'Berkas Foto KTM tidak valid.',
            'foto_ktm.mimes' => 'Berkas KTM harus berformat JPG, JPEG, PNG, atau PDF.',
            'foto_ktm.max' => 'Ukuran berkas KTM maksimal 10 MB.',
        ]);

        $file = $request->file('foto_ktm');

        DB::transaction(function () use ($user, $file) {
            $riwayatSebelumnya = BerkasProfil::where('user_id', $user->id)
                ->where('jenis', JenisBerkas::Ktm->value)
                ->with('berkas')
                ->get();

            foreach ($riwayatSebelumnya as $item) {
                if ($item->berkas && $item->berkas->aktif) {
                    $item->berkas->update(['aktif' => false]);
                }
            }

            $versiBaru = $riwayatSebelumnya->count() + 1;
            $ext = $file->getClientOriginalExtension() ?: 'bin';
            $randomName = Str::random(40).'.'.$ext;
            $pathPrivat = $file->storeAs('berkas/identitas', $randomName, 'local');
            $hashSha256 = hash_file('sha256', $file->getRealPath());

            $berkas = Berkas::create([
                'pengajuan_id' => null,
                'persyaratan_id' => null,
                'jenis' => JenisBerkas::Ktm,
                'versi' => $versiBaru,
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
                'jenis' => JenisBerkas::Ktm->value,
                'periode_id' => null,
                'berkas_id' => $berkas->id,
            ]);

            AuditLog::catat(
                'unggah_ktm_profil',
                'User',
                (string) $user->id,
                [
                    'berkas_id' => $berkas->id,
                    'versi' => $versiBaru,
                    'nama_asli' => $berkas->nama_asli,
                ],
                $user
            );
        });

        return back()->with('status', 'Foto Kartu Tanda Mahasiswa (KTM) berhasil disimpan.');
    }
}
