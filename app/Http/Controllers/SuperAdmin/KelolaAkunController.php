<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\JenisBerkas;
use App\Enums\JenisJabatan;
use App\Enums\KolomIdentitas;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\AktifkanAkunRequest;
use App\Http\Requests\SuperAdmin\HapusAkunRequest;
use App\Http\Requests\SuperAdmin\NonaktifkanAkunRequest;
use App\Http\Requests\SuperAdmin\PerpanjangAkunRequest;
use App\Http\Requests\SuperAdmin\ResetDuaLangkahRequest;
use App\Http\Requests\SuperAdmin\UbahIdentitasLangsungRequest;
use App\Models\AuditLog;
use App\Models\BerkasProfil;
use App\Models\JabatanDosen;
use App\Models\Peran;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\Ruangan;
use App\Models\User;
use App\Notifications\JabatanDiakhiri;
use App\Notifications\JabatanDitetapkan;
use App\Services\AkunService;
use App\Services\BerkasService;
use App\Services\PerubahanDataService;
use App\Support\IdentitasAkunUnik;
use App\Support\UrutanTabel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KelolaAkunController extends Controller
{
    /**
     * Tampilkan daftar akun pengguna dengan filter dan penanda kedaluwarsa.
     */
    public function index(Request $request): View
    {
        $query = User::with([
            'perans',
            'profilMahasiswa.prodi',
            'profilDosen.prodi',
            'profilPejabat',
            'jabatanAktif.prodi',
        ]);

        // Filter Peran
        if ($request->filled('peran')) {
            $query->whereHas('perans', fn ($q) => $q->where('kode', $request->input('peran')));
        }

        // Filter Status Akun
        if ($request->filled('status')) {
            $query->where('status_akun', $request->input('status'));
        }

        // Filter Program Studi
        if ($request->filled('prodi_id')) {
            $prodiId = (int) $request->input('prodi_id');
            $query->where(function ($q) use ($prodiId) {
                $q->whereHas('profilMahasiswa', fn ($pm) => $pm->where('prodi_id', $prodiId))
                    ->orWhereHas('profilDosen', fn ($pd) => $pd->where('prodi_id', $prodiId));
            });
        }

        // Pencarian (Nama, Email, NIM, NIDN, NIP)
        if ($request->filled('q')) {
            $cari = trim($request->input('q'));
            $query->where(function ($sub) use ($cari) {
                $sub->where('nama', 'like', "%{$cari}%")
                    ->orWhere('email', 'like', "%{$cari}%")
                    ->orWhereHas('profilMahasiswa', fn ($pm) => $pm->where('nim', 'like', "%{$cari}%"))
                    ->orWhereHas('profilDosen', fn ($pd) => $pd->where('nidn', 'like', "%{$cari}%"))
                    ->orWhereHas('profilPejabat', fn ($pp) => $pp->where('nip_nidn', 'like', "%{$cari}%"));
            });
        }

        $perPageInput = (int) $request->input('per_page', 10);
        $perPage = in_array($perPageInput, [10, 15, 25, 50], true) ? $perPageInput : 10;

        UrutanTabel::terapkan($query, $request, [
            'nama' => 'nama',
            'email' => 'email',
            'status' => 'status_akun',
            'dibuat' => 'created_at',
        ], 'dibuat', 'desc');

        $semuaAkun = $query->paginate($perPage)->withQueryString();

        $daftarPeran = Peran::orderBy('nama')->get();
        $daftarProdi = Prodi::orderBy('nama')->get();

        return view('dasbor.super-admin.kelola-akun.index', [
            'semuaAkun' => $semuaAkun,
            'daftarPeran' => $daftarPeran,
            'daftarProdi' => $daftarProdi,
            'perPage' => $perPage,
        ]);
    }

    /**
     * Tampilkan detail data diri, peran, jabatan, relasi, 2FA, dan riwayat audit.
     */
    public function show(User $user, AkunService $akunService): View
    {
        $user->load([
            'perans',
            'profilMahasiswa.prodi',
            'profilMahasiswa.dosenPaSementara',
            'profilDosen.prodi',
            'profilPejabat',
            'jabatanDosen.prodi',
            'jabatanAktif.prodi',
            'relasiSebagaiMahasiswa.dosen',
            'relasiSebagaiDosen.mahasiswa',
        ]);

        $auditLogs = AuditLog::where(function ($q) use ($user) {
            $q->where(function ($sub) use ($user) {
                $sub->where('objek_tipe', 'User')
                    ->where('objek_id', (string) $user->id);
            })->orWhere('user_id', $user->id);
        })->latest()->take(30)->get();

        $punyaRiwayat = $akunService->punyaRiwayat($user);
        $daftarPeran = Peran::orderBy('id')->get();
        $daftarProdi = Prodi::orderBy('id')->get();
        $dekanAktif = User::whereHas('perans', fn ($q) => $q->where('kode', PeranKode::Dekan->value))
            ->where('status_akun', StatusAkun::Aktif->value)
            ->first();
        $jabatanAktifFakultas = JabatanDosen::with(['dosen', 'prodi'])
            ->aktif()
            ->get();
        $daftarLaboratorium = Ruangan::laboratoriumTerdaftar()->get();
        $berkasProfilList = BerkasProfil::where('user_id', $user->id)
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

        return view('dasbor.super-admin.kelola-akun.detail', [
            'targetUser' => $user,
            'auditLogs' => $auditLogs,
            'punyaRiwayat' => $punyaRiwayat,
            'daftarPeran' => $daftarPeran,
            'daftarProdi' => $daftarProdi,
            'dekanAktif' => $dekanAktif,
            'jabatanAktifFakultas' => $jabatanAktifFakultas,
            'daftarLaboratorium' => $daftarLaboratorium,
            'berkasProfilList' => $berkasProfilList,
            'kolomIdentitas' => KolomIdentitas::untukUser($user),
            'daftarAngkatan' => ProfilMahasiswa::daftarAngkatanTersedia(),
            'riwayatUbahLangsung' => AuditLog::where('aksi', PerubahanDataService::AKSI_UBAH_LANGSUNG)
                ->where('objek_tipe', 'User')
                ->where('objek_id', (string) $user->id)
                ->latest('id')
                ->take(10)
                ->get(),
        ]);
    }

    /**
     * Ganti berkas bukti identitas/profil pengguna oleh Super Admin (maksimal 2 versi tersimpan).
     */
    public function gantiBerkasProfil(Request $request, User $user, BerkasService $berkasService): RedirectResponse
    {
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

        return redirect()->to(route('dasbor.super-admin.kelola-akun.detail', $user).'#berkas-profil')->with(
            'status',
            "Berkas {$jenisBerkas->label()} milik {$user->nama} berhasil diganti (versi {$berkasBaru->versi})."
        );
    }

    /**
     * Ubah langsung identitas pengguna oleh Super Admin (alasan wajib, log khusus Super Admin).
     */
    public function ubahIdentitas(UbahIdentitasLangsungRequest $request, User $user, PerubahanDataService $perubahanDataService): RedirectResponse
    {
        $perubahanDataService->ubahLangsung(
            $user,
            $request->nilaiBaru(),
            (string) $request->validated('alasan'),
            $request->user(),
        );

        return redirect()->to(route('dasbor.super-admin.kelola-akun.detail', $user).'#ubah-identitas')->with(
            'status',
            "Identitas {$user->nama} berhasil diperbarui. Perubahan tercatat pada log khusus Super Admin."
        );
    }

    /**
     * Perbarui peran akun serta penugasan dosen (PA, Kaprodi, Sekprodi, Kepala Lab)
     * secara langsung dan tersinkronisasi dengan Manajemen Jabatan Dosen.
     */
    public function perbaruiPeran(Request $request, User $user): RedirectResponse
    {
        $rawDosenNidn = $request->input('dosen_nidn');
        if ($request->has('dosen_nidn')) {
            $nidnBersih = is_scalar($rawDosenNidn) ? trim((string) $rawDosenNidn) : '';
            $request->merge(['dosen_nidn' => $nidnBersih !== '' ? $nidnBersih : null]);
        }

        $validated = $request->validate([
            'peran_kodes' => ['required', 'array', 'min:1'],
            'peran_kodes.*' => ['string', 'exists:peran,kode'],
            'ganti_dekan_lama' => ['nullable', 'boolean'],
            'dosen_prodi_id' => ['nullable', 'exists:prodi,id'],
            'dosen_nidn' => [
                'nullable',
                'string',
                'regex:/^[0-9]+$/',
                'max:20',
                Rule::unique('profil_dosen', 'nidn')->ignore($user->id, 'user_id'),
                IdentitasAkunUnik::aturanNomorInduk($user->id),
            ],
            'is_pembimbing_akademik' => ['nullable', 'boolean'],
            'kaprodi_prodi_id' => ['nullable', 'exists:prodi,id'],
            'sekprodi_prodi_id' => ['nullable', 'exists:prodi,id'],
            'kepala_lab_prodi_id' => ['nullable', 'exists:prodi,id'],
            'nama_lab' => ['nullable', 'string', 'max:150'],
        ], [
            'peran_kodes.required' => 'Pilih minimal satu peran untuk akun ini.',
            'peran_kodes.min' => 'Pilih minimal satu peran untuk akun ini.',
            'dosen_nidn.regex' => 'NIDN hanya boleh berisi angka, maksimal 20 karakter.',
            'dosen_nidn.max' => 'NIDN hanya boleh berisi angka, maksimal 20 karakter.',
            'dosen_nidn.unique' => 'NIDN sudah terdaftar pada akun dosen lain.',
        ]);

        $peranKodes = array_values(array_unique($validated['peran_kodes']));
        $pelaku = $request->user();

        if ((int) $user->id === (int) $pelaku->id && ! in_array(PeranKode::SuperAdmin->value, $peranKodes, true)) {
            return back()->withErrors(['peran_kodes' => 'Anda tidak dapat mencabut peran Super Admin dari akun Anda sendiri.']);
        }

        if ($user->punyaPeranDiDb(PeranKode::SuperAdmin) && ! in_array(PeranKode::SuperAdmin->value, $peranKodes, true)) {
            $jumlahSuperAdminAktif = User::whereHas('perans', fn ($q) => $q->where('kode', PeranKode::SuperAdmin->value))
                ->where('status_akun', StatusAkun::Aktif->value)
                ->count();

            if ($jumlahSuperAdminAktif <= 1) {
                return back()->withErrors(['peran_kodes' => 'Sistem wajib memiliki minimal satu akun Super Admin yang aktif.']);
            }
        }

        // Aturan Dekan: maksimal 1 orang aktif memegang peran Dekan
        $dekanLain = null;
        if (in_array(PeranKode::Dekan->value, $peranKodes, true)) {
            $dekanLain = User::where('id', '!=', $user->id)
                ->where('status_akun', StatusAkun::Aktif->value)
                ->whereHas('perans', fn ($q) => $q->where('kode', PeranKode::Dekan->value))
                ->with('perans')
                ->first();

            if ($dekanLain) {
                if (! $request->boolean('ganti_dekan_lama')) {
                    return back()->withInput()->withErrors([
                        'peran_kodes' => "Peran Dekan hanya boleh dipegang oleh 1 orang (saat ini: {$dekanLain->nama}). Centang opsi alihkan Dekan jika ingin memindahkan jabatan Dekan.",
                    ]);
                }

                if ($dekanLain->perans->count() <= 1) {
                    return back()->withInput()->withErrors([
                        'peran_kodes' => "Akun {$dekanLain->nama} hanya memiliki peran tunggal Dekan. Tambahkan peran lain (misal Dosen) ke {$dekanLain->nama} terlebih dahulu sebelum mengalihkan Dekan.",
                    ]);
                }
            }
        }

        $punyaPeranDosen = in_array(PeranKode::Dosen->value, $peranKodes, true);
        $slotJabatan = [
            JenisJabatan::Kaprodi->value => $punyaPeranDosen && ! empty($validated['kaprodi_prodi_id']) ? (int) $validated['kaprodi_prodi_id'] : null,
            JenisJabatan::Sekprodi->value => $punyaPeranDosen && ! empty($validated['sekprodi_prodi_id']) ? (int) $validated['sekprodi_prodi_id'] : null,
            JenisJabatan::KepalaLab->value => $punyaPeranDosen && ! empty($validated['kepala_lab_prodi_id']) ? (int) $validated['kepala_lab_prodi_id'] : null,
        ];

        // Aturan pimpinan prodi: Kaprodi dan Sekprodi tidak boleh dipegang oleh 1 orang yang sama
        if ($slotJabatan[JenisJabatan::Kaprodi->value] !== null && $slotJabatan[JenisJabatan::Sekprodi->value] !== null) {
            return back()->withInput()->withErrors([
                'sekprodi_prodi_id' => 'Satu dosen tidak dapat merangkap jabatan Kaprodi dan Sekretaris Program Studi secara bersamaan. Kuota masing-masing satu dan tidak dapat dipegang oleh 1 orang yang sama.',
            ]);
        }

        // Aturan Kaprodi (dan jabatan struktural prodi lainnya): maksimal 1 pejabat aktif per Prodi
        foreach ($slotJabatan as $jenis => $prodiIdTarget) {
            if (! $prodiIdTarget) {
                continue;
            }

            $bentrok = JabatanDosen::with(['dosen', 'prodi'])
                ->where('jenis', $jenis)
                ->where('prodi_id', $prodiIdTarget)
                ->aktif()
                ->where('dosen_id', '!=', $user->id)
                ->first();

            if ($bentrok) {
                $labelJenis = JenisJabatan::from($jenis)->label();
                $namaProdi = $bentrok->prodi?->nama ?? "Prodi #{$prodiIdTarget}";
                $pemegangNama = $bentrok->dosen?->nama ?? 'Dosen lain';

                return back()->withInput()->withErrors([
                    'peran_kodes' => "Posisi {$labelJenis} ({$namaProdi}) sudah ditempati oleh {$pemegangNama}. Setiap Program Studi hanya memiliki 1 {$labelJenis} aktif.",
                ]);
            }
        }

        $namaLabInput = trim((string) ($validated['nama_lab'] ?? ''));
        $namaLabInput = $namaLabInput !== '' ? $namaLabInput : null;

        if ($slotJabatan[JenisJabatan::KepalaLab->value] !== null) {
            $daftarNamaLabTerdaftar = Ruangan::laboratoriumTerdaftar()->pluck('nama')->all();

            if (! empty($daftarNamaLabTerdaftar)) {
                $namaLabAktifUser = JabatanDosen::where('dosen_id', $user->id)
                    ->where('jenis', JenisJabatan::KepalaLab->value)
                    ->aktif()
                    ->value('nama_lab');
                $opsiNamaLabValid = array_values(array_unique(array_filter([
                    ...$daftarNamaLabTerdaftar,
                    $namaLabAktifUser,
                ])));

                if ($namaLabInput === null) {
                    return back()->withInput()->withErrors([
                        'nama_lab' => 'Pilih nama laboratorium terdaftar untuk jabatan Kepala Laboratorium.',
                    ]);
                }

                if (! in_array($namaLabInput, $opsiNamaLabValid, true)) {
                    return back()->withInput()->withErrors([
                        'nama_lab' => 'Nama laboratorium harus dipilih dari daftar ruangan laboratorium yang terdaftar pada Master Data Ruangan.',
                    ]);
                }
            }
        }

        $user->loadMissing(['perans', 'profilDosen', 'profilPejabat']);
        $peranSebelum = $user->perans->pluck('kode')->all();

        DB::transaction(function () use ($request, $user, $pelaku, $peranKodes, $validated, $dekanLain, $punyaPeranDosen, $slotJabatan, $namaLabInput, $peranSebelum) {
            if ($dekanLain && $request->boolean('ganti_dekan_lama')) {
                $peranDekan = Peran::where('kode', PeranKode::Dekan->value)->first();
                if ($peranDekan) {
                    $dekanLain->perans()->detach($peranDekan->id);
                }
            }

            $peranIds = Peran::whereIn('kode', $peranKodes)->pluck('id')->all();
            $user->perans()->sync($peranIds);
            $user->unsetRelation('perans');

            if ($punyaPeranDosen) {
                $prodiBawaanId = ! empty($validated['dosen_prodi_id'])
                    ? (int) $validated['dosen_prodi_id']
                    : ($user->profilDosen?->prodi_id ?? Prodi::orderBy('id')->value('id'));

                if ($prodiBawaanId) {
                    $nidnSimpan = $request->has('dosen_nidn')
                        ? ($validated['dosen_nidn'] ?? null)
                        : $user->profilDosen?->nidn;

                    ProfilDosen::updateOrCreate(
                        ['user_id' => $user->id],
                        [
                            'prodi_id' => $prodiBawaanId,
                            'nidn' => $nidnSimpan,
                            'is_pembimbing_akademik' => $request->boolean('is_pembimbing_akademik'),
                        ]
                    );
                }

                // Tahap 1: Akhiri terlebih dahulu seluruh jabatan yang dilepas atau berpindah prodi agar transisi antar-jabatan (mis. Sekprodi -> Kaprodi) bersih
                $aktifPerJenis = [];
                foreach ($slotJabatan as $jenis => $prodiIdTarget) {
                    $aktifJenisIni = JabatanDosen::where('dosen_id', $user->id)
                        ->where('jenis', $jenis)
                        ->aktif()
                        ->get();

                    $aktifPerJenis[$jenis] = $aktifJenisIni;

                    if (! $prodiIdTarget) {
                        foreach ($aktifJenisIni as $jabLama) {
                            $alasan = 'Penyesuaian penugasan melalui Kelola Akun oleh Super Admin';
                            $jabLama->update([
                                'berakhir' => now()->subDay()->toDateString(),
                                'diakhiri_pada' => now(),
                                'diakhiri_oleh' => $pelaku->id,
                                'alasan_pengakhiran' => $alasan,
                            ]);
                            $user->notify(new JabatanDiakhiri($jabLama, $alasan));
                        }

                        continue;
                    }

                    foreach ($aktifJenisIni as $jabLama) {
                        if ((int) $jabLama->prodi_id !== $prodiIdTarget) {
                            $alasan = 'Dialihkan ke program studi lain melalui Kelola Akun oleh Super Admin';
                            $jabLama->update([
                                'berakhir' => now()->subDay()->toDateString(),
                                'diakhiri_pada' => now(),
                                'diakhiri_oleh' => $pelaku->id,
                                'alasan_pengakhiran' => $alasan,
                            ]);
                            $user->notify(new JabatanDiakhiri($jabLama, $alasan));
                        }
                    }
                }

                // Tahap 2: Tetapkan jabatan baru atau perbarui atribut Kepala Lab pada prodi yang tetap
                foreach ($slotJabatan as $jenis => $prodiIdTarget) {
                    if (! $prodiIdTarget) {
                        continue;
                    }

                    $namaLab = $jenis === JenisJabatan::KepalaLab->value
                        ? $namaLabInput
                        : null;

                    $sudahSama = $aktifPerJenis[$jenis]->first(fn ($j) => (int) $j->prodi_id === $prodiIdTarget);

                    if ($sudahSama) {
                        if ($jenis === JenisJabatan::KepalaLab->value && $namaLab !== null && $sudahSama->nama_lab !== $namaLab) {
                            $sudahSama->update(['nama_lab' => $namaLab]);
                        }
                    } else {
                        if ($jenis === JenisJabatan::KepalaLab->value && $namaLab === null) {
                            $prodiNama = Prodi::find($prodiIdTarget)?->nama;
                            $namaLab = $prodiNama ? "Laboratorium {$prodiNama}" : 'Laboratorium Fakultas';
                        }

                        $jabBaru = JabatanDosen::create([
                            'dosen_id' => $user->id,
                            'jenis' => $jenis,
                            'prodi_id' => $prodiIdTarget,
                            'nama_lab' => $namaLab,
                            'mulai' => now()->toDateString(),
                            'ditetapkan_oleh' => $pelaku->id,
                        ]);

                        $user->notify(new JabatanDitetapkan($jabBaru));
                    }
                }
            } else {
                if ($user->profilDosen) {
                    $user->profilDosen->update(['is_pembimbing_akademik' => false]);
                }

                $semuaJabAktif = JabatanDosen::where('dosen_id', $user->id)->aktif()->get();
                foreach ($semuaJabAktif as $jabLama) {
                    $alasan = 'Peran Dosen dicabut melalui menu Kelola Akun';
                    $jabLama->update([
                        'berakhir' => now()->subDay()->toDateString(),
                        'diakhiri_pada' => now(),
                        'diakhiri_oleh' => $pelaku->id,
                        'alasan_pengakhiran' => $alasan,
                    ]);
                    $user->notify(new JabatanDiakhiri($jabLama, $alasan));
                }
            }

            if (array_intersect([PeranKode::Dekan->value, PeranKode::WakilDekan->value, PeranKode::AdminFakultas->value], $peranKodes) && ! $user->profilPejabat) {
                $jabLabel = in_array(PeranKode::Dekan->value, $peranKodes, true)
                    ? 'Dekan FRS'
                    : (in_array(PeranKode::WakilDekan->value, $peranKodes, true) ? 'Wakil Dekan FRS' : 'Admin Fakultas FRS');

                ProfilPejabat::create([
                    'user_id' => $user->id,
                    'nip_nidn' => $user->profilDosen?->nidn ?? 'NIP-'.$user->id,
                    'jabatan_struktural' => $jabLabel,
                ]);
            }

            AuditLog::catat(
                aksi: 'perbarui_peran_akun',
                objekTipe: 'User',
                objekId: (string) $user->id,
                data: [
                    'peran_sebelum' => $peranSebelum,
                    'peran_sesudah' => $peranKodes,
                    'is_pembimbing_akademik' => $punyaPeranDosen && $request->boolean('is_pembimbing_akademik'),
                    'jabatan_prodi' => $slotJabatan,
                ],
                pelaku: $pelaku
            );
        });

        return back()->with('status', "Peran dan penugasan akun {$user->nama} berhasil diperbarui dan disinkronkan.");
    }

    /**
     * Nonaktifkan akun pengguna dan putuskan seluruh sesi aktif.
     */
    public function nonaktifkan(NonaktifkanAkunRequest $request, User $user, AkunService $akunService): RedirectResponse
    {
        if ((int) $user->id === (int) $request->user()->id) {
            return back()->withErrors(['alasan' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        if ($user->punyaPeran(PeranKode::SuperAdmin)) {
            $jumlahSuperAdminAktif = User::whereHas('perans', fn ($q) => $q->where('kode', PeranKode::SuperAdmin->value))
                ->where('status_akun', StatusAkun::Aktif->value)
                ->count();

            if ($jumlahSuperAdminAktif <= 1) {
                return back()->withErrors(['alasan' => 'Tidak dapat menonaktifkan Super Admin terakhir yang aktif.']);
            }
        }

        $user->update([
            'status_akun' => StatusAkun::Nonaktif->value,
        ]);

        $akunService->putuskanSesiPengguna($user);

        AuditLog::catat(
            aksi: 'nonaktifkan_akun',
            objekTipe: 'User',
            objekId: (string) $user->id,
            data: [
                'alasan' => $request->input('alasan'),
                'nama' => $user->nama,
                'email' => $user->email,
            ],
            pelaku: $request->user()
        );

        return back()->with('status', "Akun {$user->nama} berhasil dinonaktifkan dan seluruh sesi aktifnya telah diputuskan.");
    }

    /**
     * Aktifkan kembali akun pengguna dengan memperbarui masa berlaku.
     */
    public function aktifkan(AktifkanAkunRequest $request, User $user): RedirectResponse
    {
        if ($user->dianonimkan_pada !== null) {
            return back()->withErrors([
                'alasan' => 'Akun yang sudah dianonimkan tidak dapat diaktifkan kembali.',
            ]);
        }

        $masaBerlakuTahun = (int) config('frs.masa_berlaku_tahun', 4);
        $berlakuBaru = $user->punyaPeran(PeranKode::SuperAdmin)
            ? null
            : now()->addYears($masaBerlakuTahun);

        $user->update([
            'status_akun' => StatusAkun::Aktif->value,
            'berlaku_hingga' => $berlakuBaru,
        ]);

        AuditLog::catat(
            aksi: 'aktifkan_akun',
            objekTipe: 'User',
            objekId: (string) $user->id,
            data: [
                'alasan' => $request->input('alasan'),
                'berlaku_hingga' => $berlakuBaru?->toDateString(),
            ],
            pelaku: $request->user()
        );

        return back()->with('status', "Akun {$user->nama} berhasil diaktifkan kembali.");
    }

    /**
     * Perpanjang masa berlaku akun pengguna (+4 tahun dari hari ini).
     */
    public function perpanjang(PerpanjangAkunRequest $request, User $user): RedirectResponse
    {
        if ($user->dianonimkan_pada !== null) {
            return back()->withErrors([
                'alasan' => 'Akun yang sudah dianonimkan tidak dapat diaktifkan kembali.',
            ]);
        }

        $masaBerlakuTahun = (int) config('frs.masa_berlaku_tahun', 4);
        $berlakuBaru = now()->addYears($masaBerlakuTahun);

        $user->update([
            'status_akun' => StatusAkun::Aktif->value,
            'berlaku_hingga' => $berlakuBaru,
        ]);

        AuditLog::catat(
            aksi: 'perpanjang_masa_berlaku',
            objekTipe: 'User',
            objekId: (string) $user->id,
            data: [
                'alasan' => $request->input('alasan'),
                'berlaku_hingga' => $berlakuBaru->toDateString(),
            ],
            pelaku: $request->user()
        );

        return back()->with('status', "Masa berlaku akun {$user->nama} berhasil diperpanjang hingga {$berlakuBaru->format('d/m/Y')}.");
    }

    /**
     * Reset autentikasi dua langkah akun pengguna (perangkat hilang).
     */
    public function resetDuaLangkah(ResetDuaLangkahRequest $request, User $user): RedirectResponse
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        AuditLog::catat(
            aksi: 'reset_dua_langkah',
            objekTipe: 'User',
            objekId: (string) $user->id,
            data: [
                'alasan' => $request->input('alasan'),
                'target_user' => $user->nama,
            ],
            pelaku: $request->user()
        );

        return back()->with('status', "Autentikasi dua langkah untuk akun {$user->nama} berhasil direset.");
    }

    /**
     * Hapus permanen akun pengguna (dengan pembatasan laju dan konfirmasi ketat).
     */
    public function hapusPermanen(HapusAkunRequest $request, User $user, AkunService $akunService): RedirectResponse
    {
        $throttleKey = Str::transliterate('hapus_akun|'.$request->user()->id.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'konfirmasi' => "Terlalu banyak permintaan penghapusan akun. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        RateLimiter::hit($throttleKey, 60);

        try {
            $hasil = $akunService->hapusPermanen($user, $request->input('alasan'), $request->user());
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['konfirmasi' => $e->getMessage()]);
        }

        return redirect()->route('dasbor.super-admin.kelola-akun')->with('status', $hasil['pesan']);
    }
}
