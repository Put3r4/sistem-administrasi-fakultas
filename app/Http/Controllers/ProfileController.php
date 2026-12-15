<?php

namespace App\Http\Controllers;

use App\Enums\JenisBerkas;
use App\Enums\JenisRelasi;
use App\Enums\KolomIdentitas;
use App\Enums\PeranKode;
use App\Enums\StatusRelasi;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\BerkasProfil;
use App\Models\PermohonanPerubahanData;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Services\PerubahanDataService;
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

        }

        $kolomPermohonan = KolomIdentitas::untukUser($user, langsung: false);

        $riwayatPermohonan = PermohonanPerubahanData::where('user_id', $user->id)
            ->with(['items', 'pemutus'])
            ->latest('id')
            ->take(10)
            ->get();

        return view('dasbor.profil', [
            'user' => $user,
            'dosenPaAktif' => $dosenPaAktif,
            'pengajuanMenunggu' => $pengajuanMenunggu,
            'pengajuanDitolakTerakhir' => $pengajuanDitolakTerakhir,
            'riwayatRelasi' => $riwayatRelasi,
            'berkasKtm' => $berkasKtm,
            'kolomPermohonan' => $kolomPermohonan,
            'kolomLangsung' => KolomIdentitas::untukUser($user, langsung: true),
            'riwayatPermohonan' => $riwayatPermohonan,
            'daftarProdi' => Prodi::orderBy('nama')->get(),
            'daftarAngkatan' => ProfilMahasiswa::daftarAngkatanTersedia(),
        ]);
    }

    /**
     * Perbarui data kontak (nomor WhatsApp dan alamat domisili) secara langsung.
     *
     * Identitas inti (nama, NIM/NIDN/NIP, tempat/tanggal lahir, prodi, angkatan, gelar, email)
     * tidak dapat diubah di sini; perubahannya wajib melalui permohonan (PerubahanDataController).
     */
    public function update(Request $request, PerubahanDataService $perubahanDataService): RedirectResponse
    {
        $user = Auth::user()->loadMissing(['profilMahasiswa', 'profilDosen', 'profilPejabat']);

        $kolomLangsung = KolomIdentitas::untukUser($user, langsung: true);

        if ($kolomLangsung === []) {
            return back()->with('status', 'Akun ini tidak memiliki data kontak yang dapat diperbarui.');
        }

        $dibersihkan = [];
        $rules = [];
        foreach ($kolomLangsung as $kolom) {
            if ($request->has($kolom->value)) {
                $dibersihkan[$kolom->value] = $kolom->bersihkan($request->input($kolom->value));
            }
            $rules[$kolom->value] = array_merge(['sometimes'], $kolom->aturan($user));
        }
        $request->merge($dibersihkan);

        $validated = $request->validate($rules, [
            'no_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'no_wa.regex' => 'Nomor WhatsApp wajib diawali 08 dan berjumlah tepat 12–13 digit angka.',
            'alamat.required' => 'Alamat tinggal wajib diisi.',
            'alamat.min' => 'Alamat tinggal minimal 5 karakter.',
        ]);

        $rekam = $perubahanDataService->perbaruiKontakMandiri($user, $validated);

        return back()->with('status', $rekam === []
            ? 'Tidak ada perubahan pada data kontak Anda.'
            : 'Data kontak Anda berhasil diperbarui.');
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
