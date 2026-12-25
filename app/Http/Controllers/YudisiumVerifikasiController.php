<?php

namespace App\Http\Controllers;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusPersyaratan;
use App\Enums\TahapYudisium;
use App\Models\KolomLayanan;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\PenilaianPersyaratanPa;
use App\Models\Prodi;
use App\Models\User;
use App\Services\YudisiumService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class YudisiumVerifikasiController extends Controller
{
    public function __construct(protected YudisiumService $yudisiumService) {}

    public function daftar(Request $request): View
    {
        $user = $request->user();
        $adalahPa = $user?->punyaPeran(PeranKode::Dosen) && $user->apakahDosenPaAktif();
        $adalahKaprodi = $user?->punyaPeran(PeranKode::Dosen) && $user->punyaJabatan(JenisJabatan::Kaprodi);
        abort_unless($adalahPa || $adalahKaprodi || $user?->punyaPeran([PeranKode::SuperAdmin]), 403);

        $q = trim((string) $request->query('q', ''));
        $prodiId = $request->query('prodi_id');
        $tahap = $request->query('tahap', 'semua');
        $belumSelesai = $request->boolean('belum_selesai');

        $daftar = $this->yudisiumService->pengajuanYudisiumAktif()
            ->filter(function (Pengajuan $p) use ($user, $adalahKaprodi, $adalahPa) {
                if ($user->punyaPeran([PeranKode::SuperAdmin]) && ! $adalahKaprodi && ! $adalahPa) {
                    return true;
                }

                $py = $p->yudisium;
                if ($adalahKaprodi) {
                    if ((int) $py->dosen_pa_id === (int) $user->id) {
                        return true;
                    }

                    $kaprodiUntukProdi = $this->yudisiumService->cariKaprodi($p);
                    if (! $kaprodiUntukProdi || (int) $kaprodiUntukProdi->id !== (int) $user->id) {
                        return false;
                    }

                    // Kaprodi memantau semua tahap pendaftaran yudisium di prodi-nya.
                    return true;
                }

                return (int) $py->dosen_pa_id === (int) $user->id;
            })
            ->filter(function (Pengajuan $p) use ($q, $prodiId, $tahap, $belumSelesai) {
                $py = $p->yudisium;
                $mhs = $p->user;
                $profil = $mhs?->profilMahasiswa;
                $namaPm = $mhs?->name ?? '';
                $nimPm = $profil?->nim ?? '';
                $tahapVal = $py?->tahap instanceof TahapYudisium
                    ? $py->tahap->value
                    : (string) ($py?->tahap ?? '');

                if ($q !== '' && ! str_contains(strtolower($namaPm.' '.$nimPm.' '.($p->nomor_tiket ?? '')), strtolower($q))) {
                    return false;
                }
                if ($prodiId && (int) $profil?->prodi_id !== (int) $prodiId) {
                    return false;
                }
                if ($tahap !== 'semua' && $tahapVal !== $tahap) {
                    return false;
                }
                if ($belumSelesai && $tahapVal === TahapYudisium::SiapDiajukan->value) {
                    return false;
                }

                return true;
            })
            ->sortByDesc(fn (Pengajuan $p) => $p->updated_at);

        $nilaiTahap = static function (Pengajuan $p): string {
            $tahap = $p->yudisium?->tahap;

            return $tahap instanceof TahapYudisium ? $tahap->value : (string) ($tahap ?? '');
        };

        $diurut = $daftar->sortBy(function (Pengajuan $p) use ($nilaiTahap, $adalahKaprodi) {
            $t = $nilaiTahap($p);
            if ($t === TahapYudisium::VerifikasiPa->value) {
                return 0;
            }
            if ($t === TahapYudisium::MenungguKaprodi->value) {
                return $adalahKaprodi ? 0 : 1;
            }

            return 2;
        })->values();

        $perHalaman = 10;
        $halaman = LengthAwarePaginator::resolveCurrentPage('page_verifikasi_yudisium');
        $paginated = new LengthAwarePaginator(
            $diurut->forPage($halaman, $perHalaman),
            $diurut->count(),
            $perHalaman,
            $halaman,
            ['pageName' => 'page_verifikasi_yudisium', 'path' => $request->url(), 'query' => $request->query()]
        );
        $paginated->setCollection($paginated->getCollection());

        $prodis = Prodi::query()->orderBy('nama')->get(['id', 'kode', 'nama']);

        return view('dasbor.dosen.tugas.yudisium-daftar', [
            'daftarPengajuan' => $paginated,
            'prodis' => $prodis,
            'q' => $q,
            'prodiId' => $prodiId,
            'tahap' => $tahap,
            'belumSelesai' => $belumSelesai,
            'adalahKaprodi' => $adalahKaprodi,
        ]);
    }

    public function tunjukkan(Request $request, Pengajuan $pengajuan): View
    {
        $user = $request->user();
        $pengajuan->loadMissing([
            'layanan.persyaratan',
            'yudisium.dokumenPersetujuan',
            'user.profilMahasiswa.prodi',
            'berkasAktif.persyaratan',
            'berkas.persyaratan',
            'linimasa.pelaku',
        ]);
        $this->pastikanBolehLihat($user, $pengajuan);

        $persyaratan = $pengajuan->layanan->persyaratan()->where('is_active', true)->orderBy('urutan')->get();
        $penilaian = PenilaianPersyaratanPa::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->with(['persyaratan', 'berkas'])
            ->get()
            ->keyBy('persyaratan_id');

        $kaprodiProdi = $this->yudisiumService->cariKaprodi($pengajuan);
        $py = $pengajuan->yudisium;
        $isSuperAdmin = $user->punyaPeran([PeranKode::SuperAdmin]);
        $bisaPutusPa = ($py && (int) $py->dosen_pa_id === (int) $user->id) || $isSuperAdmin;
        $bisaPutusKaprodi = ($kaprodiProdi && (int) $kaprodiProdi->id === (int) $user->id) || $isSuperAdmin;

        return view('dasbor.dosen.tugas.yudisium-verifikasi', [
            'pengajuan' => $pengajuan,
            'persyaratan' => $persyaratan,
            'penilaian' => $penilaian,
            'adalahKaprodi' => $user->punyaJabatan(JenisJabatan::Kaprodi)
                && (int) ($py?->dosen_pa_id ?? 0) !== (int) $user->id,
            'kaprodiProdi' => $kaprodiProdi,
            'kaprodiBelumDitetapkan' => $kaprodiProdi === null,
            'bisaPutusPa' => $bisaPutusPa,
            'bisaPutusKaprodi' => $bisaPutusKaprodi,
            'logTrail' => $pengajuan->cuplikanLinimasa(5),
        ]);
    }

    public function nilai(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $validated = $request->validate([
            'persyaratan_id' => ['required', 'integer'],
            'status' => ['required', 'in:'.StatusPersyaratan::Ditolak->value.','.StatusPersyaratan::Menunggu->value],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->yudisiumService->nilaiBerkasPa($pengajuan, (int) $validated['persyaratan_id'], $validated['status'], $request->user(), $validated['catatan'] ?? null);

        return back()->with('status', 'Penilaian PA disimpan.');
    }

    public function nilaiMassal(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->yudisiumService->tandaiSemuaBerkasPaSesuai($pengajuan, $request->user());

        return back()->with('status', 'Semua berkas ditandai Sesuai. Gunakan Setujui untuk keputusan akhir.');
    }

    public function putusPa(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $validated = $request->validate([
            'keputusan' => ['required', 'in:setujui,tolak'],
            'catatan' => [
                Rule::requiredIf(fn () => $request->input('keputusan') === 'tolak'),
                'nullable',
                'string',
                'max:1000',
            ],
            'ipk_riil' => [
                'nullable',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $pesan = KolomLayanan::pesanGalatIpk($value, 'IPK Riil', 2.0, 4.0);
                    if ($pesan !== null) {
                        $fail($pesan);
                    }
                },
            ],
            'sks_riil' => ['nullable', 'integer', 'min:144'],
            'syarat_sks_lengkap' => ['nullable', 'boolean'],
            'syarat_bebas_tunggakan' => ['nullable', 'boolean'],
            'syarat_nilai_lengkap' => ['nullable', 'boolean'],
            'syarat_naskah_skripsi' => ['nullable', 'boolean'],
            'syarat_rekomendasi_kelulusan' => ['nullable', 'boolean'],
            'syarat_tidak_ada_de' => ['nullable', 'boolean'],
            'syarat_keuangan_lunas' => ['nullable', 'boolean'],
            'kurikulum_universitas' => ['nullable', 'boolean'],
            'kurikulum_fakultas' => ['nullable', 'boolean'],
            'kurikulum_prodi' => ['nullable', 'boolean'],
            'kurikulum_peminatan' => ['nullable', 'boolean'],
            'kurikulum_pilihan' => ['nullable', 'boolean'],
            'kurikulum_pkl_ppl_magang' => ['nullable', 'boolean'],
        ], [
            'keputusan.required' => 'Pilih keputusan Setujui atau Kembalikan untuk Revisi terlebih dahulu.',
            'keputusan.in' => 'Keputusan tidak valid. Pilih Setujui atau Kembalikan untuk Revisi.',
            'catatan.required' => 'Catatan wajib diisi saat mengembalikan data yudisium kepada mahasiswa.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
            'sks_riil.integer' => 'SKS Riil harus berupa angka bulat.',
            'sks_riil.min' => 'SKS Riil minimal 144.',
        ]);

        $checklist = $request->only([
            'ipk_riil', 'sks_riil', 'syarat_sks_lengkap', 'syarat_bebas_tunggakan', 'syarat_nilai_lengkap',
            'syarat_naskah_skripsi', 'syarat_rekomendasi_kelulusan', 'syarat_tidak_ada_de', 'syarat_keuangan_lunas',
            'kurikulum_universitas', 'kurikulum_fakultas', 'kurikulum_prodi', 'kurikulum_peminatan',
            'kurikulum_pilihan', 'kurikulum_pkl_ppl_magang',
        ]);

        $this->yudisiumService->putusPa($pengajuan, $request->user(), $checklist, $validated['keputusan'] === 'setujui', $validated['catatan'] ?? null);

        return back()->with('status', $validated['keputusan'] === 'setujui'
            ? 'PA menyetujui Surat Persetujuan Yudisium dan meneruskannya ke Ketua Program Studi untuk verifikasi serta pengesahan digital.'
            : 'PA mengembalikan data; mahasiswa wajib merevisi lalu kirim ulang.');
    }

    public function putusKaprodi(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $nilaiTaEksisting = strtoupper(trim((string) ($pengajuan->yudisium?->nilai_ta ?? '')));

        $validated = $request->validate([
            'keputusan' => ['required', 'in:setujui,kembalikan_pa,tolak'],
            'konfirmasi_kaprodi' => [
                'exclude_unless:keputusan,setujui',
                'accepted',
            ],
            'catatan' => [
                'required',
                'string',
                'min:3',
                'max:1000',
            ],
            'ipk_riil' => [
                'exclude_unless:keputusan,setujui',
                'nullable',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null || trim((string) $value) === '') {
                        return;
                    }
                    $pesan = KolomLayanan::pesanGalatIpk($value, 'IPK Riil', 2.0, 4.0);
                    if ($pesan !== null) {
                        $fail($pesan);
                    }
                },
            ],
            'sks_riil' => ['exclude_unless:keputusan,setujui', 'nullable', 'integer', 'min:144', 'max:250'],
            'nilai_ta' => [
                'exclude_unless:keputusan,setujui',
                'nullable',
                'string',
                'max:10',
                function (string $attribute, mixed $value, Closure $fail) use ($nilaiTaEksisting): void {
                    if ($value === null || trim((string) $value) === '') {
                        return;
                    }
                    $normal = strtoupper(trim((string) $value));
                    if ($nilaiTaEksisting !== '' && $normal === $nilaiTaEksisting) {
                        return;
                    }
                    if (! PendaftaranYudisium::apakahNilaiTaMemenuhiBatas($normal)) {
                        $fail('Nilai Tugas Akhir minimal B (pilih A, A-, B+, atau B).');
                    }
                },
            ],
        ], [
            'keputusan.required' => 'Pilih keputusan Setujui, Kembalikan ke Dosen PA, atau Kembalikan ke Mahasiswa terlebih dahulu.',
            'keputusan.in' => 'Keputusan tidak valid.',
            'konfirmasi_kaprodi.required' => 'Centang pernyataan verifikasi sebelum menerbitkan tanda tangan digital Kaprodi.',
            'konfirmasi_kaprodi.accepted' => 'Centang pernyataan verifikasi sebelum menerbitkan tanda tangan digital Kaprodi.',
            'catatan.required' => 'Keterangan hasil pemeriksaan Kaprodi wajib diisi untuk semua keputusan.',
            'catatan.min' => 'Keterangan hasil pemeriksaan Kaprodi minimal 3 karakter.',
            'catatan.max' => 'Keterangan hasil pemeriksaan Kaprodi maksimal 1000 karakter.',
            'sks_riil.integer' => 'SKS Riil harus berupa angka bulat.',
            'sks_riil.min' => 'SKS Riil minimal 144 SKS.',
            'sks_riil.max' => 'SKS Riil maksimal 250 SKS.',
        ]);

        $koreksiNilai = $validated['keputusan'] === 'setujui'
            ? array_filter(
                $request->only(['ipk_riil', 'sks_riil', 'nilai_ta']),
                static fn (mixed $v): bool => $v !== null && trim((string) $v) !== ''
            )
            : [];

        $this->yudisiumService->putusKaprodi(
            $pengajuan,
            $request->user(),
            $validated['keputusan'],
            $validated['catatan'] ?? null,
            null,
            $koreksiNilai
        );

        $pesanStatus = match ($validated['keputusan']) {
            'setujui' => 'Pengesahan Kaprodi berhasil. Surat Persetujuan Yudisium ber-QR PA dan Kaprodi otomatis masuk ke berkas persyaratan mahasiswa.',
            'kembalikan_pa' => 'Data yudisium dikembalikan ke Dosen Pembimbing Akademik untuk pemeriksaan ulang.',
            default => 'Data yudisium dikembalikan kepada mahasiswa untuk revisi.',
        };

        return back()->with('status', $pesanStatus);
    }

    private function pastikanBolehLihat(?User $user, Pengajuan $pengajuan): void
    {
        $py = $pengajuan->yudisium;
        if ($user && $user->punyaPeran([PeranKode::SuperAdmin])) {
            return;
        }
        $pa = $py && (int) $py->dosen_pa_id === (int) $user->id;
        $kaprodiTerdampak = $py && (int) ($py->kaprodi_id ?? 0) === (int) $user->id;
        $kaprodiProdi = $user && $user->punyaJabatan(JenisJabatan::Kaprodi) && $this->yudisiumService->cariKaprodi($pengajuan)?->id === $user->id;

        if (! ($pa || $kaprodiTerdampak || $kaprodiProdi)) {
            abort(403);
        }
    }
}
