<?php

namespace App\Http\Controllers;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Enums\TipeKolom;
use App\Models\Dokumen;
use App\Models\KolomLayanan;
use App\Models\Layanan;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\User;
use App\Services\PengajuanService;
use App\Services\RelasiAkademikService;
use App\Services\YudisiumService;
use App\Support\DaftarDosenPilihan;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class YudisiumMahasiswaController extends Controller
{
    /** Kolom otomatis / relasi — tidak diisi manual di menu Pendaftaran Yudisium. */
    private const KOLOM_OTOMATIS = ['dosen_pa_id', 'no_hp'];

    public function __construct(
        protected YudisiumService $yudisiumService,
        protected PengajuanService $pengajuanService,
        protected RelasiAkademikService $relasiAkademikService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->punyaPeran(PeranKode::Mahasiswa), 403, 'Halaman Pendaftaran Yudisium hanya tersedia untuk akun Mahasiswa.');
        $layanan = Layanan::query()->where('kode', YudisiumService::KODE_LAYANAN_YUDISIUM)->first();
        $layanan?->load(['kolom' => fn ($q) => $q->orderBy('urutan')]);

        $pengajuan = $layanan ? $user->pengajuan()->where('layanan_id', $layanan->id)->latest('created_at')->first() : null;
        $pengajuan?->loadMissing([
            'yudisium.dokumenPersetujuan.berkas',
            'yudisium.dosenPa',
            'dokumenSah.berkas',
            'layanan.persyaratan',
            'berkasAktif.persyaratan',
            'linimasa.pelaku',
        ]);
        $dokumenSkl = $pengajuan?->dokumenSah;
        $sudahDiajukanFakultas = $pengajuan !== null
            && ! in_array($pengajuan->status, [StatusPengajuan::Draf, StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak], true);

        $tahapEnum = $pengajuan?->yudisium?->tahap instanceof TahapYudisium
            ? $pengajuan->yudisium->tahap
            : TahapYudisium::tryFrom((string) ($pengajuan?->yudisium?->tahap ?? 'Persiapan')) ?? TahapYudisium::Persiapan;

        $dosenPaAktif = $this->relasiAkademikService->dosenPaAktifMahasiswa($user);
        $relasiPaMenunggu = $dosenPaAktif ? null : $this->relasiAkademikService->relasiPaMenungguMahasiswa($user);
        $persyaratanTranskrip = $this->yudisiumService->persyaratanTranskripPa($layanan);
        $berkasTranskrip = $persyaratanTranskrip
            ? $pengajuan?->berkasAktif?->firstWhere('persyaratan_id', $persyaratanTranskrip->id)
            : null;

        $kaprodiProdi = $pengajuan
            ? $this->yudisiumService->cariKaprodi($pengajuan)
            : ($user->profilMahasiswa?->prodi_id
                ? User::query()
                    ->whereHas('jabatanDosen', fn ($q) => $q->where('jenis', JenisJabatan::Kaprodi->value)
                        ->where('prodi_id', $user->profilMahasiswa->prodi_id)
                        ->aktif())
                    ->first()
                : null);

        $kolomIsian = $layanan
            ? $layanan->kolom->reject(fn (KolomLayanan $kolom) => in_array($kolom->nama_kolom, self::KOLOM_OTOMATIS, true))->values()
            : collect();

        $praisi = $this->siapkanIsianFormulir($pengajuan, $user);

        return view('dasbor.mahasiswa.yudisium', [
            'layanan' => $layanan,
            'pengajuan' => $pengajuan,
            'pendaftaran' => $pengajuan?->yudisium,
            'dokumenSkl' => $dokumenSkl,
            'sudahDiajukanFakultas' => $sudahDiajukanFakultas,
            'tahapEnum' => $tahapEnum,
            'bolehKirimPa' => in_array($tahapEnum, [TahapYudisium::Persiapan, TahapYudisium::RevisiMahasiswa], true),
            'siapFakultas' => $tahapEnum === TahapYudisium::SiapDiajukan,
            'dosenPaAktif' => $dosenPaAktif,
            'relasiPaMenunggu' => $relasiPaMenunggu,
            'kaprodiProdi' => $kaprodiProdi,
            'kaprodiBelumDitetapkan' => $kaprodiProdi === null,
            'persyaratanTranskrip' => $persyaratanTranskrip,
            'berkasTranskrip' => $berkasTranskrip,
            'kolomIsian' => $kolomIsian,
            'nilaiIsian' => $praisi['nilai'],
            'sumberPraisi' => $praisi['sumber'],
            'logTrail' => $pengajuan?->cuplikanLinimasa(5) ?? ['items' => [], 'total' => 0, 'dipotong' => false],
        ]);
    }

    public function kirimKePa(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->punyaPeran(PeranKode::Mahasiswa), 403, 'Pengajuan yudisium hanya tersedia untuk akun Mahasiswa.');
        $layanan = Layanan::query()->where('kode', YudisiumService::KODE_LAYANAN_YUDISIUM)->firstOrFail();
        $layanan->load(['kolom' => fn ($q) => $q->orderBy('urutan')]);

        $validated = $request->validate($this->aturanValidasiKirimPa($layanan), [
            'judul_skripsi.required' => 'Judul skripsi wajib diisi, minimal 10 karakter.',
            'judul_skripsi.min' => 'Judul skripsi minimal 10 karakter.',
            'judul_skripsi.max' => 'Judul skripsi maksimal 500 karakter.',
            'judul_skripsi_en.required' => 'Judul skripsi (EN) wajib diisi, minimal 10 karakter.',
            'judul_skripsi_en.min' => 'Judul skripsi (EN) minimal 10 karakter.',
            'judul_skripsi_en.max' => 'Judul skripsi (EN) maksimal 500 karakter.',
            'nilai_ta.required' => 'Nilai Tugas Akhir wajib dipilih.',
            'nilai_ta.in' => 'Nilai Tugas Akhir minimal B (pilih A, A-, B+, atau B).',
            'ukuran_toga.required' => 'Ukuran toga wajib dipilih.',
            'ukuran_toga.in' => 'Pilih ukuran toga yang tersedia.',
            'pembimbing_nama.required' => 'Dosen Pembimbing Skripsi wajib dipilih.',
            'penguji_1_nama.required' => 'Dosen Penguji 1 wajib dipilih.',
            'penguji_2_nama.required' => 'Dosen Penguji 2 wajib dipilih.',
            'pesan_kesan.max' => 'Pesan & kesan maksimal 1000 karakter.',
        ]);

        $dosenPaAktif = $this->relasiAkademikService->dosenPaAktifMahasiswa($user);
        if (! $dosenPaAktif) {
            $pesan = $this->relasiAkademikService->relasiPaMenungguMahasiswa($user)
                ? 'Permintaan relasi Dosen PA Anda masih menunggu konfirmasi dosen. Tunggu konfirmasi sebelum mengirim data yudisium.'
                : 'Anda belum memiliki relasi Dosen PA yang dikonfirmasi. Ajukan relasi ke dosen yang dituju terlebih dahulu sebelum mengirim data yudisium.';

            return back()->withInput()->withErrors(['dosen_pa_id' => $pesan]);
        }

        $galatDosen = $this->galatDosenSalingEksklusif($validated);
        if ($galatDosen !== []) {
            return back()->withInput()->withErrors($galatDosen);
        }

        $pengajuan = $user->pengajuan()->where('layanan_id', $layanan->id)->latest('created_at')->first();
        if ($pengajuan) {
            $pengajuan->loadMissing('yudisium');
            $tahap = $pengajuan->yudisium?->tahap;
            $tahapVal = $tahap instanceof TahapYudisium ? $tahap->value : (string) ($tahap ?? '');
            if ($tahapVal !== '' && ! in_array($tahapVal, [TahapYudisium::Persiapan->value, TahapYudisium::RevisiMahasiswa->value], true)) {
                return back()->withErrors(['judul_skripsi' => 'Isian tidak dapat diubah atau dikirim pada tahap ini.']);
            }
        }

        if ($pengajuan) {
            $this->yudisiumService->pastikanBerkasTranskripPa($pengajuan);
        } else {
            $syaratTranskrip = $this->yudisiumService->persyaratanTranskripPa($layanan);
            if ($syaratTranskrip) {
                return back()->withInput()->withErrors([
                    'berkas_'.YudisiumService::KODE_SLOT_TRANSKRIP_PA => "Persyaratan berkas '{$syaratTranskrip->nama_persyaratan}' wajib diunggah sebelum mengirim ke Dosen PA.",
                ]);
            }
        }

        $dataForm = array_merge($validated, [
            'dosen_pa_id' => $dosenPaAktif->id,
            'no_hp' => $validated['no_hp'] ?? $user->no_wa,
        ]);

        DB::transaction(function () use ($user, $layanan, $dataForm, $pengajuan): void {
            $pengajuanTersimpan = $this->pengajuanService->simpanDraf($user, $layanan, $dataForm, $pengajuan);
            $this->yudisiumService->daftarkanYudisium($pengajuanTersimpan, $dataForm, $user);
            $this->yudisiumService->kirimKePa($pengajuanTersimpan->fresh(['yudisium', 'layanan', 'berkas']), $user);
        });

        return back()->with('status', 'Data yudisium berhasil dikirim ke Dosen PA untuk Surat Persetujuan Yudisium.');
    }

    public function unduhSuratPersetujuan(Request $request, Pengajuan $pengajuan): StreamedResponse|Response|RedirectResponse
    {
        abort_unless($pengajuan->user_id === $request->user()->id, 403);

        $pendaftaran = $pengajuan->yudisium;
        if (! $pendaftaran || $pendaftaran->tahap !== TahapYudisium::SiapDiajukan) {
            return back()->withErrors(['tahap' => 'Surat Persetujuan Yudisium hanya tersedia setelah Dosen PA dan Ketua Program Studi menyetujui.']);
        }

        $dokumen = $pendaftaran->dokumenPersetujuan;
        if (! $dokumen || ! filled($dokumen->path_berkas) || ! Storage::disk('local')->exists($dokumen->path_berkas)) {
            return back()->withErrors(['dokumen' => 'File Surat Persetujuan Yudisium belum tersedia. Hubungi admin bila masalah berlanjut.']);
        }

        return Storage::disk('local')->download(
            $dokumen->path_berkas,
            Dokumen::namaFileSuratPersetujuanYudisium($pengajuan),
            ['Content-Type' => 'application/pdf']
        );
    }

    public function pilihTurnitin(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        abort_unless((int) $pengajuan->user_id === (int) $request->user()->id, 403, 'Anda tidak berwenang mengubah pengajuan yudisium ini.');

        $validated = $request->validate([
            'pengajuan_turnitin_id' => ['required', 'string'],
        ]);

        $this->yudisiumService->pilihTurnitin($pengajuan, $request->user(), $validated['pengajuan_turnitin_id']);

        return back()->with('status', 'Bukti Turnitin dipilih dari pengajuan Turnitin Anda.');
    }

    /**
     * @return array<string, mixed>
     */
    private function aturanValidasiKirimPa(Layanan $layanan): array
    {
        $aturan = [
            'judul_skripsi' => ['required', 'string', 'min:10', 'max:500'],
            'judul_skripsi_en' => ['required', 'string', 'min:10', 'max:500'],
            'nilai_ta' => [
                'required',
                'string',
                Rule::in(PendaftaranYudisium::OPSI_NILAI_TA_LULUS),
            ],
            'ukuran_toga' => ['required', 'in:S,M,L,XL,XXL,XXXL,XXXXL'],
            'pembimbing_nama' => ['required', Rule::exists('users', 'id')],
            'penguji_1_nama' => ['required', Rule::exists('users', 'id')],
            'penguji_2_nama' => ['required', Rule::exists('users', 'id')],
            'pesan_kesan' => ['nullable', 'string', 'max:1000'],
            'no_hp' => ['nullable', 'string', 'max:20'],
        ];

        foreach ($layanan->kolom as $kolom) {
            if (in_array($kolom->nama_kolom, self::KOLOM_OTOMATIS, true)) {
                continue;
            }

            if ($kolom->tipe_kolom === TipeKolom::PilihDosen && isset($aturan[$kolom->nama_kolom])) {
                $aturan[$kolom->nama_kolom][] = function (string $attribute, mixed $value, Closure $fail) use ($kolom): void {
                    if ($value !== null && $value !== '' && ! DaftarDosenPilihan::adalahDosenAktif($value)) {
                        $fail("{$kolom->label} harus dipilih dari dosen aktif.");
                    }
                };
            }
        }

        return $aturan;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private function galatDosenSalingEksklusif(array $data): array
    {
        $slot = [
            'pembimbing_nama' => 'Dosen Pembimbing',
            'penguji_1_nama' => 'Dosen Penguji 1',
            'penguji_2_nama' => 'Dosen Penguji 2',
        ];
        $terpakai = [];
        $galat = [];

        foreach ($slot as $kunci => $label) {
            $nilai = $data[$kunci] ?? null;
            if ($nilai === null || $nilai === '') {
                continue;
            }
            $id = (string) $nilai;
            if (isset($terpakai[$id])) {
                $galat[$kunci] = "{$label} tidak boleh sama dengan {$terpakai[$id]} pada formulir yang sama.";
            } else {
                $terpakai[$id] = $label;
            }
        }

        return $galat;
    }

    /**
     * Siapkan nilai isian formulir yudisium beserta praisi otomatis dari data SPRINT
     * (Relasi Pembimbing, pengajuan Cek Turnitin, dan Izin Penelitian Tugas Akhir).
     *
     * @return array{nilai: array<string, string>, sumber: list<string>}
     */
    private function siapkanIsianFormulir(?Pengajuan $pengajuan, User $user): array
    {
        $draft = $pengajuan?->snapshot_data['data_form'] ?? [];
        $py = $pengajuan?->yudisium;
        $sumber = [];

        $pembimbingDraft = $draft['pembimbing_nama'] ?? null;
        $penguji1Draft = $draft['penguji_1_nama'] ?? null;
        $penguji2Draft = $draft['penguji_2_nama'] ?? null;

        $judulTersimpan = trim((string) ($py?->judul_skripsi_id ?? $draft['judul_skripsi'] ?? ''));
        $pembimbingTersimpan = $this->nilaiIdDosen($pembimbingDraft, $py?->pembimbing_nama);

        $dataLayananSebelumnya = ($judulTersimpan === '' || $pembimbingTersimpan === null)
            ? $this->ambilPraisiDariLayananSebelumnya($user)
            : ['judul_skripsi' => null, 'judul_sumber' => null, 'pembimbing_id' => null, 'pembimbing_sumber' => null];

        $judulDefault = $judulTersimpan;
        if ($judulDefault === '' && filled($dataLayananSebelumnya['judul_skripsi'])) {
            $judulDefault = (string) $dataLayananSebelumnya['judul_skripsi'];
            if (old('judul_skripsi') === null && filled($dataLayananSebelumnya['judul_sumber'])) {
                $sumber[] = "Judul Skripsi dari {$dataLayananSebelumnya['judul_sumber']}";
            }
        }

        $pembimbingDefault = $pembimbingTersimpan;
        if ($pembimbingDefault === null) {
            try {
                $relasi = $user->relasiSebagaiMahasiswa()
                    ->whereIn('jenis', [JenisRelasi::Pembimbing1->value, JenisRelasi::Pembimbing2->value])
                    ->aktif()
                    ->whereHas('dosen', fn ($q) => $q->aktifUntukPilihan())
                    ->orderByRaw("CASE WHEN jenis = 'pembimbing_1' THEN 0 ELSE 1 END")
                    ->first();
                if ($relasi?->dosen_id) {
                    $pembimbingDefault = (string) $relasi->dosen_id;
                    if (old('pembimbing_nama') === null) {
                        $sumber[] = 'Dosen Pembimbing Skripsi dari Relasi Akademik SPRINT';
                    }
                }
            } catch (\Throwable) {
                $pembimbingDefault = null;
            }
        }

        if ($pembimbingDefault === null && filled($dataLayananSebelumnya['pembimbing_id'])) {
            $pembimbingDefault = (string) $dataLayananSebelumnya['pembimbing_id'];
            if (old('pembimbing_nama') === null && filled($dataLayananSebelumnya['pembimbing_sumber'])) {
                $sumber[] = "Dosen Pembimbing Skripsi dari {$dataLayananSebelumnya['pembimbing_sumber']}";
            }
        }

        $nilaiTaMentah = $py?->nilai_ta ?? $draft['nilai_ta'] ?? '';
        $nilaiTaDefault = (string) $nilaiTaMentah;
        if ($nilaiTaDefault !== '' && ! PendaftaranYudisium::apakahNilaiTaMemenuhiBatas($nilaiTaDefault)) {
            $infoNilai = PendaftaranYudisium::infoNilaiTa($nilaiTaDefault);
            if ($infoNilai !== null && $infoNilai['memenuhi_batas']) {
                $nilaiTaDefault = $infoNilai['huruf'];
            }
        }

        return [
            'nilai' => [
                'judul_skripsi' => (string) old('judul_skripsi', $judulDefault),
                'judul_skripsi_en' => (string) old('judul_skripsi_en', $py?->judul_skripsi_en ?? $draft['judul_skripsi_en'] ?? ''),
                'nilai_ta' => (string) old('nilai_ta', $nilaiTaDefault),
                'ukuran_toga' => (string) old('ukuran_toga', $py?->ukuran_toga ?? $draft['ukuran_toga'] ?? ''),
                'pesan_kesan' => (string) old('pesan_kesan', $py?->pesan_kesan ?? $draft['pesan_kesan'] ?? ''),
                'pembimbing_nama' => (string) old('pembimbing_nama', $pembimbingDefault ?? ''),
                'penguji_1_nama' => (string) old(
                    'penguji_1_nama',
                    $this->nilaiIdDosen($penguji1Draft, $py?->penguji_1_nama) ?? ''
                ),
                'penguji_2_nama' => (string) old(
                    'penguji_2_nama',
                    $this->nilaiIdDosen($penguji2Draft, $py?->penguji_2_nama) ?? ''
                ),
            ],
            'sumber' => $sumber,
        ];
    }

    /**
     * Tarik judul skripsi & pembimbing dari riwayat layanan Cek Turnitin (13) atau Izin Penelitian TA (06) milik mahasiswa.
     *
     * @return array{judul_skripsi: ?string, judul_sumber: ?string, pembimbing_id: ?string, pembimbing_sumber: ?string}
     */
    private function ambilPraisiDariLayananSebelumnya(User $user): array
    {
        $hasil = [
            'judul_skripsi' => null,
            'judul_sumber' => null,
            'pembimbing_id' => null,
            'pembimbing_sumber' => null,
        ];

        $riwayat = Pengajuan::query()
            ->where('user_id', $user->id)
            ->whereHas('layanan', fn ($q) => $q->whereIn('kode', ['13', '06']))
            ->whereNotIn('status', [
                StatusPengajuan::Draf->value,
                StatusPengajuan::Dibatalkan->value,
                StatusPengajuan::Ditolak->value,
            ])
            ->with('layanan:id,kode,nama')
            ->orderByDesc('updated_at')
            ->get();

        if ($riwayat->isEmpty()) {
            return $hasil;
        }

        $turnitin = $riwayat
            ->filter(fn (Pengajuan $p) => $p->layanan?->kode === '13')
            ->sortByDesc(function (Pengajuan $p): int {
                $lolos = data_get($p->snapshot_data, 'hasil_turnitin.status_kelolosan') === 'LOLOS' ? 20 : 0;
                $terbit = in_array($p->status, [StatusPengajuan::Diterbitkan, StatusPengajuan::Selesai], true) ? 10 : 0;

                return $lolos + $terbit;
            })
            ->first();

        $penelitian = $riwayat
            ->filter(fn (Pengajuan $p) => $p->layanan?->kode === '06')
            ->sortByDesc(fn (Pengajuan $p): int => in_array($p->status, [StatusPengajuan::Diterbitkan, StatusPengajuan::Selesai, StatusPengajuan::Disetujui], true) ? 10 : 0)
            ->first();

        if ($turnitin !== null) {
            $dataTurnitin = is_array($turnitin->snapshot_data['data_form'] ?? null) ? $turnitin->snapshot_data['data_form'] : [];
            $judulTurnitin = trim((string) ($dataTurnitin['judul_skripsi'] ?? $dataTurnitin['judul_dokumen'] ?? $turnitin->judul_dokumen ?? ''));
            if ($judulTurnitin !== '') {
                $hasil['judul_skripsi'] = $judulTurnitin;
                $hasil['judul_sumber'] = 'riwayat Cek Turnitin';
            }

            $pembimbingTurnitin = $dataTurnitin['pembimbing_1_id'] ?? null;
            if ($pembimbingTurnitin !== null && DaftarDosenPilihan::adalahDosenAktif($pembimbingTurnitin)) {
                $hasil['pembimbing_id'] = (string) (int) $pembimbingTurnitin;
                $hasil['pembimbing_sumber'] = 'riwayat Cek Turnitin';
            }
        }

        if ($penelitian !== null) {
            $dataPenelitian = is_array($penelitian->snapshot_data['data_form'] ?? null) ? $penelitian->snapshot_data['data_form'] : [];
            if ($hasil['judul_skripsi'] === null) {
                $judulPenelitian = trim((string) ($dataPenelitian['judul_penelitian'] ?? ''));
                if ($judulPenelitian !== '') {
                    $hasil['judul_skripsi'] = $judulPenelitian;
                    $hasil['judul_sumber'] = 'riwayat Izin Penelitian TA';
                }
            }

            if ($hasil['pembimbing_id'] === null) {
                $pembimbingPenelitian = $dataPenelitian['pembimbing_1_id'] ?? null;
                if ($pembimbingPenelitian !== null && DaftarDosenPilihan::adalahDosenAktif($pembimbingPenelitian)) {
                    $hasil['pembimbing_id'] = (string) (int) $pembimbingPenelitian;
                    $hasil['pembimbing_sumber'] = 'riwayat Izin Penelitian TA';
                }
            }
        }

        return $hasil;
    }

    private function nilaiIdDosen(mixed $dariDraft, ?string $namaArsip): ?string
    {
        if (is_numeric($dariDraft) && DaftarDosenPilihan::adalahDosenAktif($dariDraft)) {
            return (string) (int) $dariDraft;
        }

        if (is_string($dariDraft) && $dariDraft !== '' && ! is_numeric($dariDraft)) {
            return DaftarDosenPilihan::idDariNamaArsip($dariDraft);
        }

        return DaftarDosenPilihan::idDariNamaArsip($namaArsip);
    }
}
