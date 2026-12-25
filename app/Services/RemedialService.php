<?php

namespace App\Services;

use App\Enums\JenisBerkas;
use App\Enums\JenisJabatan;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\BerkasProfil;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\LinimasaPengajuan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\PersyaratanLayanan;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\User;
use App\Notifications\PerluRevisi;
use App\Support\LencanaMenu;
use App\Support\NotifikasiAdministrasi;
use App\Support\QrCodeFakultas;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RemedialService
{
    public const KODE_LAYANAN = '17_18';

    public const SLOT_FORMULIR = 'remedial_formulir';

    public const SLOT_KRS = 'remedial_krs';

    public const SLOT_KHS = 'remedial_khs';

    public const SLOT_BUKTI_BAYAR = 'remedial_bukti_bayar';

    public const SLOT_KTM = 'remedial_ktm';

    public function __construct(
        protected PenomoranService $penomoranService,
        protected NormalisasiService $normalisasiService,
        protected PengaturanService $pengaturanService,
    ) {}

    /**
     * Ambil persyaratan slot tertentu pada layanan Remedial (17_18).
     */
    public function persyaratanSlot(string $kodeSlot, ?Layanan $layanan = null): ?PersyaratanLayanan
    {
        $layanan ??= Layanan::query()->where('kode', self::KODE_LAYANAN)->first();
        if (! $layanan) {
            return null;
        }

        return PersyaratanLayanan::query()
            ->where('layanan_id', $layanan->id)
            ->where('kode_slot', $kodeSlot)
            ->first();
    }

    /**
     * Cari Ketua Program Studi (Kaprodi) aktif untuk program studi mahasiswa pemohon.
     */
    public function cariKaprodi(Pengajuan $pengajuan): ?User
    {
        $pengajuan->loadMissing('user.profilMahasiswa');
        $prodiId = $pengajuan->user?->profilMahasiswa?->prodi_id;
        if (! $prodiId) {
            return null;
        }

        return User::query()
            ->aktifUntukPilihan()
            ->whereHas('jabatanDosen', fn ($q) => $q->where('jenis', JenisJabatan::Kaprodi->value)
                ->where('prodi_id', $prodiId)
                ->aktif())
            ->with('profilDosen')
            ->first();
    }

    /**
     * Periksa apakah aktor berwenang mengesahkan TTD Kaprodi (langsung atau a.n. Kaprodi).
     */
    public function bolehSahkanKaprodi(User $aktor, Pengajuan $pengajuan): bool
    {
        if (! $aktor->aksesAktif()) {
            return false;
        }

        if ($aktor->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin])) {
            return true;
        }

        return $aktor->punyaPeran(PeranKode::Dosen)
            && $pengajuan->user !== null
            && $aktor->apakahKaprodiDari($pengajuan->user);
    }

    /**
     * Periksa apakah aktor berwenang mencabut pengesahan TTD Kaprodi (khusus Kaprodi prodi terkait & Super Admin).
     */
    public function bolehCabutPengesahanKaprodi(User $aktor, Pengajuan $pengajuan): bool
    {
        if (! $aktor->aksesAktif()) {
            return false;
        }

        if ($aktor->punyaPeran(PeranKode::SuperAdmin)) {
            return true;
        }

        return $aktor->punyaPeran(PeranKode::Dosen)
            && $pengajuan->user !== null
            && $aktor->apakahKaprodiDari($pengajuan->user);
    }

    /**
     * Cari berkas KTM aktif pada profil akun mahasiswa (diambil otomatis untuk lampiran opsional Remedial).
     */
    public function cariBerkasKtmProfil(User $mahasiswa): ?Berkas
    {
        $profilKtm = BerkasProfil::query()
            ->with('berkas')
            ->where('user_id', $mahasiswa->id)
            ->where('jenis', JenisBerkas::Ktm->value)
            ->latest('id')
            ->first();

        $berkas = $profilKtm?->berkas;
        if (! $berkas instanceof Berkas || ! filled($berkas->path_privat)) {
            return null;
        }

        return $berkas;
    }

    /**
     * Tautkan berkas KTM dari profil akun mahasiswa secara otomatis ke slot `remedial_ktm` bila belum ada berkas aktif.
     */
    public function tautkanKtmOtomatisKePengajuan(
        Pengajuan $pengajuan,
        PersyaratanLayanan $syaratKtm,
        User $mahasiswa
    ): ?Berkas {
        $sudahAda = $pengajuan->berkas()
            ->where('persyaratan_id', $syaratKtm->id)
            ->where('aktif', true)
            ->first();

        if ($sudahAda instanceof Berkas) {
            return $sudahAda;
        }

        $ktmProfil = $this->cariBerkasKtmProfil($mahasiswa);
        if (! $ktmProfil instanceof Berkas) {
            return null;
        }

        $versiBaru = ((int) ($pengajuan->berkas()->where('persyaratan_id', $syaratKtm->id)->max('versi') ?? 0)) + 1;

        return Berkas::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratKtm->id,
            'jenis' => JenisBerkas::Pengajuan->value,
            'versi' => $versiBaru,
            'aktif' => true,
            'path_privat' => $ktmProfil->path_privat,
            'nama_asli' => $ktmProfil->nama_asli,
            'mime' => $ktmProfil->mime,
            'ukuran' => $ktmProfil->ukuran,
            'hash_sha256' => $ktmProfil->hash_sha256,
            'sensitif' => true,
            'metadata' => [
                'otomatis_ktm_profil' => true,
                'berkas_profil_sumber_id' => $ktmProfil->id,
            ],
            'diunggah_oleh' => $mahasiswa->id,
        ]);
    }

    /**
     * Ekstrak rincian mata kuliah remedial yang terstandar untuk tampilan dan PDF.
     *
     * @param  array<string, mixed>  $dataForm
     * @return list<array{kode: string, nama: string, nilai_lama: string, sks: int}>
     */
    public function ekstrakRincianMkUntukPdf(array $dataForm): array
    {
        $sumber = $dataForm['rincian_mk'] ?? $dataForm['mata_kuliah'] ?? [];
        if (is_string($sumber)) {
            $decoded = json_decode($sumber, true);
            $sumber = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($sumber)) {
            return [];
        }

        $hasil = [];
        foreach ($sumber as $baris) {
            if (! is_array($baris)) {
                continue;
            }
            $nama = trim((string) ($baris['nama'] ?? $baris['nama_mk'] ?? ''));
            $kode = strtoupper(trim((string) ($baris['kode'] ?? $baris['kode_mk'] ?? '')));
            $nilaiLama = strtoupper(trim((string) ($baris['nilai_lama'] ?? '')));
            $sks = (int) ($baris['sks'] ?? 0);

            if ($nama === '' && $kode === '' && $sks <= 0) {
                continue;
            }

            $hasil[] = [
                'kode' => $kode !== '' ? $kode : '-',
                'nama' => $nama !== '' ? $nama : '-',
                'nilai_lama' => $nilaiLama !== '' ? $nilaiLama : '-',
                'sks' => max(0, $sks),
            ];
        }

        return $hasil;
    }

    /**
     * Susun data tampilan Blade PDF Formulir Pendaftaran Remedial (untuk pratinjau maupun penerbitan resmi).
     *
     * @param  array<string, mixed>  $dataForm
     * @param  array<string, mixed>  $opsi
     * @return array<string, mixed>
     */
    public function bangunDataViewFormulir(User $pemohon, array $dataForm, array $opsi = []): array
    {
        $pemohon->loadMissing('profilMahasiswa.prodi');
        $profil = $pemohon->profilMahasiswa;
        $periodeAktif = PeriodeAkademik::aktif();
        $semesterLabel = strtoupper((string) ($periodeAktif?->semester ?? 'GANJIL'));
        $tahunAkademik = $periodeAktif
            ? "{$periodeAktif->tahun_mulai}/{$periodeAktif->tahun_selesai}"
            : $this->normalisasiService->formatTahunAkademik();

        $rincianMk = $this->ekstrakRincianMkUntukPdf($dataForm);
        $totalSks = collect($rincianMk)->sum('sks');
        if ($totalSks <= 0) {
            $totalSks = (int) ($dataForm['total_sks'] ?? 0);
        }

        $tarifPerSks = (int) ($dataForm['biaya_per_sks'] ?? $this->pengaturanService->biayaRemedialPerSks());
        $nominalBayar = (int) ($dataForm['nominal_bayar'] ?? ($totalSks * $tarifPerSks));
        $rekening = $this->pengaturanService->rekeningRemedial();

        $logoPath = public_path('images/logo-uts-frs.png');
        if (! is_file($logoPath)) {
            $logoPath = public_path('images/logo fakultas .jpg');
        }
        $logoBase64 = is_file($logoPath)
            ? 'data:image/'.(str_ends_with(strtolower($logoPath), '.png') ? 'png' : 'jpeg').';base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        $prodiNama = $opsi['prodi_nama'] ?? ($profil?->prodi?->nama ?? '-');

        return [
            'is_pratinjau' => (bool) ($opsi['is_pratinjau'] ?? false),
            'nomor_surat' => $opsi['nomor_surat'] ?? null,
            'nama_fakultas' => setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem'),
            'nama_universitas' => setting('instansi_nama_universitas', 'Universitas Teknologi Sumbawa'),
            'alamat_fakultas' => setting('kontak_alamat', 'Jl. Raya Olat Maras Batu Alang, Moyo Hulu, Sumbawa, NTB 84371'),
            'email_fakultas' => setting('kontak_email_tu', 'frs@uts.ac.id'),
            'logo_base64' => $logoBase64,
            'semester_periode' => $semesterLabel,
            'tahun_akademik' => $tahunAkademik,
            'pemohon' => [
                'nama' => $opsi['pemohon_nama'] ?? ($pemohon->name ?? '-'),
                'nim' => $opsi['pemohon_nim'] ?? ($profil?->nim ?? '-'),
                'prodi' => $prodiNama,
                'semester' => (string) ($dataForm['semester_aktif'] ?? $profil?->semester_berjalan ?? '-'),
            ],
            'rincian_mk' => $rincianMk,
            'total_sks' => $totalSks,
            'tarif_per_sks' => $tarifPerSks,
            'nominal_bayar' => $nominalBayar,
            'rekening' => $rekening,
            'tanggal_mahasiswa' => $opsi['tanggal_mahasiswa'] ?? now()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d F Y'),
            'qr_mahasiswa_base64' => $opsi['qr_mahasiswa_base64'] ?? null,
            'token_qr_mahasiswa' => $opsi['token_qr_mahasiswa'] ?? null,
            'kaprodi_disahkan' => (bool) ($opsi['kaprodi_disahkan'] ?? false),
            'kaprodi_dicabut' => (bool) ($opsi['kaprodi_dicabut'] ?? false),
            'kaprodi' => [
                'nama' => $opsi['kaprodi_nama'] ?? '',
                'nidn' => $opsi['kaprodi_nidn'] ?? '',
                'jabatan_atas' => $opsi['kaprodi_jabatan_atas'] ?? "Ketua Program Studi {$prodiNama}",
                'keterangan_an' => $opsi['kaprodi_keterangan_an'] ?? null,
                'tanggal' => $opsi['tanggal_kaprodi'] ?? null,
            ],
            'qr_kaprodi_base64' => $opsi['qr_kaprodi_base64'] ?? null,
            'token_qr_kaprodi' => $opsi['token_qr_kaprodi'] ?? null,
            'token_qr' => $opsi['token_qr'] ?? null,
        ];
    }

    /**
     * Render pratinjau PDF Formulir Pendaftaran Remedial langsung dari isian di layar (tanpa menyimpan).
     *
     * @param  array<string, mixed>  $dataForm
     */
    public function renderPdfPratinjau(User $pemohon, array $dataForm): \Barryvdh\DomPDF\PDF
    {
        $dataView = $this->bangunDataViewFormulir($pemohon, $dataForm, [
            'is_pratinjau' => true,
            'nomor_surat' => '[PRATINJAU FORMULIR]',
        ]);

        return Pdf::loadView('pdf.formulir-remedial', $dataView)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'dpi' => 96,
                'defaultFont' => 'DejaVu Serif',
            ]);
    }

    /**
     * Terbitkan otomatis Formulir Pendaftaran Remedial ber-TTD digital Mahasiswa saat pengajuan diserahkan.
     * Otomatis dilampirkan ke slot `remedial_formulir` tanpa perlu unggah manual.
     */
    public function terbitkanFormulirMahasiswa(Pengajuan $pengajuan, User $mahasiswa): Dokumen
    {
        $pengajuan->loadMissing(['layanan', 'user.profilMahasiswa.prodi']);

        return DB::transaction(function () use ($pengajuan, $mahasiswa): Dokumen {
            $snapshot = is_array($pengajuan->snapshot_data) ? $pengajuan->snapshot_data : [];
            $dataForm = is_array($snapshot['data_form'] ?? null) ? $snapshot['data_form'] : [];
            $pemohonSnapshot = is_array($snapshot['pemohon'] ?? null) ? $snapshot['pemohon'] : [];
            $kaprodiProdi = $this->cariKaprodi($pengajuan);

            // Batalkan dokumen formulir remedial lama bila kirim ulang revisi
            Dokumen::query()
                ->where('pengajuan_id', $pengajuan->id)
                ->where('jenis_dokumen', Dokumen::JENIS_FORMULIR_REMEDIAL)
                ->where('status', StatusDokumen::Sah->value)
                ->update([
                    'status' => StatusDokumen::Dibatalkan->value,
                    'dibatalkan_pada' => now(),
                    'alasan_pembatalan' => 'Digantikan versi terbaru saat pengiriman ulang formulir remedial.',
                ]);

            $waktuTerbit = now();
            $tahun = $waktuTerbit->year;
            $bulan = sprintf('%02d', $waktuTerbit->month);
            $nomorSurat = $this->penomoranService->alokasiNomorFormulirRemedial($waktuTerbit);
            $nomorUrut = (int) (explode('/', $nomorSurat)[0] ?? 1);
            $tokenQr = Str::random(32);
            $tokenQrMahasiswa = Str::random(32);
            $qrMahasiswaBase64 = QrCodeFakultas::renderBase64(url('/verifikasi/'.$tokenQrMahasiswa));

            $prodiNama = $pemohonSnapshot['prodi'] ?? $mahasiswa->profilMahasiswa?->prodi?->nama ?? '-';

            $dataView = $this->bangunDataViewFormulir($mahasiswa, $dataForm, [
                'is_pratinjau' => false,
                'nomor_surat' => $nomorSurat,
                'pemohon_nama' => $pemohonSnapshot['nama'] ?? $mahasiswa->name,
                'pemohon_nim' => $pemohonSnapshot['nim'] ?? $mahasiswa->profilMahasiswa?->nim ?? '-',
                'prodi_nama' => $prodiNama,
                'tanggal_mahasiswa' => $waktuTerbit->copy()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d F Y'),
                'qr_mahasiswa_base64' => $qrMahasiswaBase64,
                'token_qr_mahasiswa' => $tokenQrMahasiswa,
                'kaprodi_disahkan' => false,
                'kaprodi_nama' => $kaprodiProdi?->name ?? '',
                'kaprodi_nidn' => $kaprodiProdi?->profilDosen?->nidn ?? $kaprodiProdi?->profilDosen?->nbm ?? '',
                'kaprodi_jabatan_atas' => "Ketua Program Studi {$prodiNama}",
                'token_qr' => $tokenQr,
            ]);

            $pdfBinary = Pdf::loadView('pdf.formulir-remedial', $dataView)
                ->setPaper('a4', 'portrait')
                ->setOptions([
                    'isRemoteEnabled' => true,
                    'isHtml5ParserEnabled' => true,
                    'dpi' => 96,
                    'defaultFont' => 'DejaVu Serif',
                ])
                ->output();

            $namaFileAcak = 'FORM_REMEDIAL_'.strtoupper(Str::random(10)).'.pdf';
            $relPath = "dokumen-formulir-remedial/{$tahun}/{$bulan}/{$namaFileAcak}";
            Storage::disk('local')->put($relPath, $pdfBinary);

            $dokumen = Dokumen::create([
                'uuid' => (string) Str::uuid(),
                'pengajuan_id' => $pengajuan->id,
                'jenis_dokumen' => Dokumen::JENIS_FORMULIR_REMEDIAL,
                'nomor_surat' => $nomorSurat,
                'kode_surat' => KodeSurat::FRM,
                'kategori_nomor' => null,
                'nomor_urut' => $nomorUrut,
                'tahun' => $tahun,
                'tahun_akademik' => $this->penomoranService->tahunAkademikAktif(),
                'token_qr' => $tokenQr,
                'hash_sha256' => hash('sha256', $pdfBinary),
                'path_berkas' => $relPath,
                'ukuran_bita' => strlen($pdfBinary),
                'mime_type' => 'application/pdf',
                'penandatangan_snapshot' => [
                    'mode' => 'qr_mahasiswa_menunggu_kaprodi',
                    'mahasiswa_nama' => $pemohonSnapshot['nama'] ?? $mahasiswa->name,
                    'mahasiswa_nim' => $pemohonSnapshot['nim'] ?? $mahasiswa->profilMahasiswa?->nim ?? '-',
                    'mahasiswa_waktu' => $waktuTerbit->toIso8601String(),
                    'token_qr_mahasiswa' => $tokenQrMahasiswa,
                    'kaprodi_disahkan' => false,
                    'kaprodi_nama' => $kaprodiProdi?->name,
                    'kaprodi_nidn' => $kaprodiProdi?->profilDosen?->nidn ?? $kaprodiProdi?->profilDosen?->nbm,
                    'token_qr_kaprodi' => null,
                    'total_sks' => $dataView['total_sks'],
                    'jumlah_mk' => count($dataView['rincian_mk']),
                ],
                'tembusan' => [],
                'status' => StatusDokumen::Sah,
                'diterbitkan_oleh' => $mahasiswa->id,
                'diterbitkan_pada' => $waktuTerbit,
            ]);

            $this->lampirkanPdfFormulirKeSlot($pengajuan, $dokumen, $mahasiswa, $pdfBinary, $relPath);

            $snapshot['pengesahan_remedial'] = [
                'status' => 'menunggu_kaprodi',
                'dokumen_formulir_id' => $dokumen->id,
                'nomor_formulir' => $nomorSurat,
                'ttd_mahasiswa_nama' => $pemohonSnapshot['nama'] ?? $mahasiswa->name,
                'ttd_mahasiswa_nim' => $pemohonSnapshot['nim'] ?? $mahasiswa->profilMahasiswa?->nim ?? '-',
                'ttd_mahasiswa_waktu' => $waktuTerbit->toIso8601String(),
                'token_qr_mahasiswa' => $tokenQrMahasiswa,
                'ttd_kaprodi_nama' => null,
                'ttd_kaprodi_nidn' => null,
                'ttd_kaprodi_jabatan' => null,
                'ttd_kaprodi_mode' => null,
                'ttd_kaprodi_keterangan_an' => null,
                'ttd_kaprodi_oleh_id' => null,
                'ttd_kaprodi_waktu' => null,
                'token_qr_kaprodi' => null,
                'catatan_kaprodi' => null,
                'dicabut_oleh_id' => null,
                'dicabut_oleh_nama' => null,
                'dicabut_pada' => null,
                'alasan_pencabutan' => null,
            ];
            $pengajuan->snapshot_data = $snapshot;
            $pengajuan->save();

            AuditLog::catat(
                'terbitkan_formulir_remedial_mahasiswa',
                'pengajuan',
                (string) $pengajuan->id,
                [
                    'nomor_tiket' => $pengajuan->nomor_tiket,
                    'nomor_formulir' => $nomorSurat,
                    'dokumen_id' => $dokumen->id,
                ],
                $mahasiswa
            );

            return $dokumen;
        });
    }

    /**
     * Sahkan TTD Digital Kaprodi pada Formulir Pendaftaran Remedial.
     * Dapat dilakukan langsung oleh Kaprodi prodi pemohon, atau a.n. Ketua Program Studi
     * oleh Admin Fakultas, Dekan, Wakil Dekan, atau Super Admin.
     */
    public function sahkanKaprodi(Pengajuan $pengajuan, User $aktor, ?string $catatan = null): Dokumen
    {
        $pengajuan->loadMissing(['layanan', 'user.profilMahasiswa.prodi']);

        if (! $pengajuan->adalahLayananRemedial()) {
            throw ValidationException::withMessages([
                'remedial' => 'Pengesahan formulir remedial hanya berlaku untuk layanan Pendaftaran Ujian Remedial.',
            ]);
        }

        if ($pengajuan->adalahDrafAtauDibatalkan() || $pengajuan->status === StatusPengajuan::Ditolak) {
            throw ValidationException::withMessages([
                'status' => "Formulir remedial tidak dapat disahkan pada pengajuan berstatus '{$pengajuan->status->value}'.",
            ]);
        }

        if (! $this->bolehSahkanKaprodi($aktor, $pengajuan)) {
            throw new AuthorizationException('Anda tidak berwenang mengesahkan TTD Kaprodi pada formulir remedial ini.');
        }

        $pemohon = $pengajuan->user;
        $adalahKaprodiLangsung = $aktor->punyaPeran(PeranKode::Dosen)
            && $pemohon !== null
            && $aktor->apakahKaprodiDari($pemohon);

        $modeTtd = $adalahKaprodiLangsung ? 'langsung' : 'atas_nama';
        $kaprodiProdi = $this->cariKaprodi($pengajuan);
        $aktor->loadMissing(['profilDosen', 'profilPejabat']);

        $snapshotAwal = is_array($pengajuan->snapshot_data) ? $pengajuan->snapshot_data : [];
        $pemohonSnapshot = is_array($snapshotAwal['pemohon'] ?? null) ? $snapshotAwal['pemohon'] : [];
        $prodiNama = $pemohonSnapshot['prodi'] ?? $pemohon?->profilMahasiswa?->prodi?->nama ?? '-';

        $jabatanPenandatangan = $adalahKaprodiLangsung
            ? "Ketua Program Studi {$prodiNama}"
            : $this->labelJabatanAtasNama($aktor);
        $keteranganAn = $adalahKaprodiLangsung
            ? null
            : "a.n. Ketua Program Studi {$prodiNama}";

        $namaPenandatangan = $aktor->profilPejabat?->nama_gelar
            ?? $aktor->profilDosen?->nama_gelar
            ?? $aktor->name;
        $nidnPenandatangan = $aktor->profilDosen?->nidn
            ?? $aktor->profilDosen?->nbm
            ?? $aktor->profilPejabat?->nidn
            ?? $aktor->profilPejabat?->nip_nidn
            ?? '';

        $catatanBersih = trim((string) ($catatan ?? ''));

        $dokumenBaru = DB::transaction(function () use (
            $pengajuan,
            $pemohon,
            $aktor,
            $modeTtd,
            $prodiNama,
            $jabatanPenandatangan,
            $keteranganAn,
            $namaPenandatangan,
            $nidnPenandatangan,
            $catatanBersih,
            $kaprodiProdi
        ): Dokumen {
            $snapshot = is_array($pengajuan->snapshot_data) ? $pengajuan->snapshot_data : [];
            $dataForm = is_array($snapshot['data_form'] ?? null) ? $snapshot['data_form'] : [];
            $pemohonSnapshot = is_array($snapshot['pemohon'] ?? null) ? $snapshot['pemohon'] : [];
            $pengesahanLama = is_array($snapshot['pengesahan_remedial'] ?? null) ? $snapshot['pengesahan_remedial'] : [];

            // Batalkan versi dokumen formulir remedial lama agar token lama tidak menggantung
            Dokumen::query()
                ->where('pengajuan_id', $pengajuan->id)
                ->where('jenis_dokumen', Dokumen::JENIS_FORMULIR_REMEDIAL)
                ->where('status', StatusDokumen::Sah->value)
                ->update([
                    'status' => StatusDokumen::Dibatalkan->value,
                    'dibatalkan_pada' => now(),
                    'alasan_pembatalan' => 'Digantikan versi terbaru setelah pengesahan TTD digital Kaprodi.',
                ]);

            $waktuSahkan = now();
            $tahun = $waktuSahkan->year;
            $bulan = sprintf('%02d', $waktuSahkan->month);
            $nomorSurat = $this->penomoranService->alokasiNomorFormulirRemedial($waktuSahkan);
            $nomorUrut = (int) (explode('/', $nomorSurat)[0] ?? 1);
            $tokenQr = Str::random(32);
            $tokenQrMahasiswa = filled($pengesahanLama['token_qr_mahasiswa'] ?? null)
                ? (string) $pengesahanLama['token_qr_mahasiswa']
                : Str::random(32);
            $tokenQrKaprodi = Str::random(32);

            $waktuMhsRaw = $pengesahanLama['ttd_mahasiswa_waktu'] ?? ($pengajuan->created_at?->toIso8601String() ?? $waktuSahkan->toIso8601String());
            $tanggalMahasiswa = Carbon::parse($waktuMhsRaw)->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d F Y');
            $tanggalKaprodi = $waktuSahkan->copy()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d F Y');

            $dataView = $this->bangunDataViewFormulir($pemohon, $dataForm, [
                'is_pratinjau' => false,
                'nomor_surat' => $nomorSurat,
                'pemohon_nama' => $pemohonSnapshot['nama'] ?? $pemohon->name,
                'pemohon_nim' => $pemohonSnapshot['nim'] ?? $pemohon->profilMahasiswa?->nim ?? '-',
                'prodi_nama' => $prodiNama,
                'tanggal_mahasiswa' => $tanggalMahasiswa,
                'qr_mahasiswa_base64' => QrCodeFakultas::renderBase64(url('/verifikasi/'.$tokenQrMahasiswa)),
                'token_qr_mahasiswa' => $tokenQrMahasiswa,
                'kaprodi_disahkan' => true,
                'kaprodi_nama' => $namaPenandatangan,
                'kaprodi_nidn' => $nidnPenandatangan,
                'kaprodi_jabatan_atas' => $jabatanPenandatangan,
                'kaprodi_keterangan_an' => $keteranganAn,
                'tanggal_kaprodi' => $tanggalKaprodi,
                'qr_kaprodi_base64' => QrCodeFakultas::renderBase64(url('/verifikasi/'.$tokenQrKaprodi)),
                'token_qr_kaprodi' => $tokenQrKaprodi,
                'token_qr' => $tokenQr,
            ]);

            $pdfBinary = Pdf::loadView('pdf.formulir-remedial', $dataView)
                ->setPaper('a4', 'portrait')
                ->setOptions([
                    'isRemoteEnabled' => true,
                    'isHtml5ParserEnabled' => true,
                    'dpi' => 96,
                    'defaultFont' => 'DejaVu Serif',
                ])
                ->output();

            $namaFileAcak = 'FORM_REMEDIAL_SAH_'.strtoupper(Str::random(10)).'.pdf';
            $relPath = "dokumen-formulir-remedial/{$tahun}/{$bulan}/{$namaFileAcak}";
            Storage::disk('local')->put($relPath, $pdfBinary);

            $dokumen = Dokumen::create([
                'uuid' => (string) Str::uuid(),
                'pengajuan_id' => $pengajuan->id,
                'jenis_dokumen' => Dokumen::JENIS_FORMULIR_REMEDIAL,
                'nomor_surat' => $nomorSurat,
                'kode_surat' => KodeSurat::FRM,
                'kategori_nomor' => null,
                'nomor_urut' => $nomorUrut,
                'tahun' => $tahun,
                'tahun_akademik' => $this->penomoranService->tahunAkademikAktif(),
                'token_qr' => $tokenQr,
                'hash_sha256' => hash('sha256', $pdfBinary),
                'path_berkas' => $relPath,
                'ukuran_bita' => strlen($pdfBinary),
                'mime_type' => 'application/pdf',
                'penandatangan_snapshot' => [
                    'mode' => $modeTtd === 'langsung' ? 'qr_mahasiswa_dan_qr_kaprodi' : 'qr_mahasiswa_dan_qr_kaprodi_an',
                    'mahasiswa_nama' => $pemohonSnapshot['nama'] ?? $pemohon->name,
                    'mahasiswa_nim' => $pemohonSnapshot['nim'] ?? $pemohon->profilMahasiswa?->nim ?? '-',
                    'mahasiswa_waktu' => $waktuMhsRaw,
                    'token_qr_mahasiswa' => $tokenQrMahasiswa,
                    'kaprodi_disahkan' => true,
                    'kaprodi_mode' => $modeTtd,
                    'kaprodi_nama' => $namaPenandatangan,
                    'kaprodi_nidn' => $nidnPenandatangan,
                    'kaprodi_jabatan' => $jabatanPenandatangan,
                    'keterangan_an' => $keteranganAn,
                    'kaprodi_prodi_nama' => $kaprodiProdi?->name,
                    'kaprodi_waktu' => $waktuSahkan->toIso8601String(),
                    'token_qr_kaprodi' => $tokenQrKaprodi,
                    'total_sks' => $dataView['total_sks'],
                    'jumlah_mk' => count($dataView['rincian_mk']),
                ],
                'tembusan' => [],
                'status' => StatusDokumen::Sah,
                'diterbitkan_oleh' => $aktor->id,
                'diterbitkan_pada' => $waktuSahkan,
            ]);

            $this->lampirkanPdfFormulirKeSlot($pengajuan, $dokumen, $aktor, $pdfBinary, $relPath);

            // Tandai slot persyaratan formulir sebagai Sesuai
            $syaratFormulir = $this->persyaratanSlot(self::SLOT_FORMULIR, $pengajuan->layanan);
            if ($syaratFormulir !== null) {
                StatusPersyaratanPengajuan::updateOrCreate(
                    [
                        'pengajuan_id' => $pengajuan->id,
                        'persyaratan_id' => $syaratFormulir->id,
                    ],
                    [
                        'status' => StatusPersyaratan::Sesuai,
                        'catatan_revisi' => null,
                        'diverifikasi_oleh' => $aktor->id,
                        'diverifikasi_pada' => $waktuSahkan,
                    ]
                );
            }

            $snapshot['pengesahan_remedial'] = [
                'status' => 'disahkan',
                'dokumen_formulir_id' => $dokumen->id,
                'nomor_formulir' => $nomorSurat,
                'ttd_mahasiswa_nama' => $pemohonSnapshot['nama'] ?? $pemohon->name,
                'ttd_mahasiswa_nim' => $pemohonSnapshot['nim'] ?? $pemohon->profilMahasiswa?->nim ?? '-',
                'ttd_mahasiswa_waktu' => $waktuMhsRaw,
                'token_qr_mahasiswa' => $tokenQrMahasiswa,
                'ttd_kaprodi_nama' => $namaPenandatangan,
                'ttd_kaprodi_nidn' => $nidnPenandatangan,
                'ttd_kaprodi_jabatan' => $jabatanPenandatangan,
                'ttd_kaprodi_mode' => $modeTtd,
                'ttd_kaprodi_keterangan_an' => $keteranganAn,
                'ttd_kaprodi_oleh_id' => $aktor->id,
                'ttd_kaprodi_waktu' => $waktuSahkan->toIso8601String(),
                'token_qr_kaprodi' => $tokenQrKaprodi,
                'catatan_kaprodi' => $catatanBersih !== '' ? $catatanBersih : null,
                'dicabut_oleh_id' => null,
                'dicabut_oleh_nama' => null,
                'dicabut_pada' => null,
                'alasan_pencabutan' => null,
            ];
            $pengajuan->snapshot_data = $snapshot;
            $pengajuan->save();

            $aksiLabel = $modeTtd === 'langsung'
                ? 'Pengesahan TTD Digital Kaprodi (Formulir Remedial)'
                : 'Pengesahan TTD Digital a.n. Kaprodi (Formulir Remedial)';

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => $pengajuan->status->value,
                'status_ke' => $pengajuan->status->value,
                'pelaku_id' => $aktor->id,
                'peran_pelaku' => $this->kodePeranAktor($aktor, $modeTtd),
                'aksi' => $aksiLabel,
                'catatan' => $catatanBersih !== ''
                    ? $catatanBersih
                    : ($modeTtd === 'langsung'
                        ? "Formulir Pendaftaran Remedial {$nomorSurat} telah disahkan secara digital oleh Ketua Program Studi {$prodiNama}."
                        : "Formulir Pendaftaran Remedial {$nomorSurat} disahkan oleh {$namaPenandatangan} ({$keteranganAn}). Kaprodi tetap berhak mencabut pengesahan ini."),
                'created_at' => $waktuSahkan,
            ]);

            AuditLog::catat(
                'sahkan_ttd_kaprodi_remedial',
                'pengajuan',
                (string) $pengajuan->id,
                [
                    'nomor_tiket' => $pengajuan->nomor_tiket,
                    'nomor_formulir' => $nomorSurat,
                    'dokumen_id' => $dokumen->id,
                    'mode' => $modeTtd,
                    'keterangan_an' => $keteranganAn,
                    'penandatangan' => $namaPenandatangan,
                    'catatan' => $catatanBersih !== '' ? $catatanBersih : null,
                ],
                $aktor
            );

            return $dokumen;
        });

        LencanaMenu::bersihkanStafAdministrasi();
        if ($pemohon) {
            LencanaMenu::bersihkanMahasiswa((int) $pemohon->id);
        }
        if ($kaprodiProdi && $modeTtd === 'atas_nama' && (int) $kaprodiProdi->id !== (int) $aktor->id) {
            LencanaMenu::bersihkanDosen((int) $kaprodiProdi->id);
            $kaprodiProdi->notify(new PerluRevisi(
                $pengajuan->fresh(),
                "Formulir Pendaftaran Remedial tiket {$pengajuan->nomor_tiket} telah disahkan a.n. Ketua Program Studi oleh {$namaPenandatangan}. Anda dapat meninjau atau mencabut pengesahan bila diperlukan."
            ));
        }

        return $dokumenBaru;
    }

    /**
     * Cabut pengesahan TTD Digital Kaprodi pada Formulir Pendaftaran Remedial.
     * Hanya dapat dilakukan oleh Ketua Program Studi prodi mahasiswa terkait (atau Super Admin).
     * Otomatis membatalkan dokumen PDF & QR Kaprodi lama sehingga pemindaian QR menampilkan DICABUT.
     */
    public function cabutPengesahanKaprodi(Pengajuan $pengajuan, User $pelaku, string $alasan): Pengajuan
    {
        $pengajuan->loadMissing(['layanan', 'user.profilMahasiswa.prodi']);

        if (! $pengajuan->adalahLayananRemedial()) {
            throw ValidationException::withMessages([
                'remedial' => 'Pencabutan pengesahan hanya berlaku untuk layanan Pendaftaran Ujian Remedial.',
            ]);
        }

        if (! $this->bolehCabutPengesahanKaprodi($pelaku, $pengajuan)) {
            throw new AuthorizationException('Hanya Ketua Program Studi terkait atau Super Admin yang berwenang mencabut pengesahan TTD Kaprodi.');
        }

        $alasanBersih = trim($alasan);
        if (mb_strlen($alasanBersih) < 5) {
            throw ValidationException::withMessages([
                'alasan_pencabutan' => 'Alasan pencabutan pengesahan Kaprodi wajib diisi minimal 5 karakter.',
            ]);
        }

        $snapshot = is_array($pengajuan->snapshot_data) ? $pengajuan->snapshot_data : [];
        $pengesahan = is_array($snapshot['pengesahan_remedial'] ?? null) ? $snapshot['pengesahan_remedial'] : [];
        if (($pengesahan['status'] ?? null) !== 'disahkan') {
            throw ValidationException::withMessages([
                'remedial' => 'Formulir Pendaftaran Remedial ini belum memiliki pengesahan Kaprodi yang aktif untuk dicabut.',
            ]);
        }

        $hasil = DB::transaction(function () use ($pengajuan, $pelaku, $alasanBersih, $snapshot, $pengesahan): Pengajuan {
            $waktuCabut = now();

            $dokumenDicabutIds = Dokumen::query()
                ->where('pengajuan_id', $pengajuan->id)
                ->where('jenis_dokumen', Dokumen::JENIS_FORMULIR_REMEDIAL)
                ->where('status', StatusDokumen::Sah->value)
                ->pluck('id')
                ->all();

            if ($dokumenDicabutIds !== []) {
                Dokumen::query()
                    ->whereIn('id', $dokumenDicabutIds)
                    ->update([
                        'status' => StatusDokumen::Dibatalkan->value,
                        'dibatalkan_oleh' => $pelaku->id,
                        'dibatalkan_pada' => $waktuCabut,
                        'alasan_pembatalan' => "Pengesahan Kaprodi dicabut oleh {$pelaku->name}: {$alasanBersih}",
                    ]);
            }

            // Tandai slot formulir remedial sebagai Ditolak agar tidak lolos verifikasi sebelum disahkan ulang
            $syaratFormulir = $this->persyaratanSlot(self::SLOT_FORMULIR, $pengajuan->layanan);
            if ($syaratFormulir !== null) {
                Berkas::query()
                    ->where('pengajuan_id', $pengajuan->id)
                    ->where('persyaratan_id', $syaratFormulir->id)
                    ->where('aktif', true)
                    ->update(['aktif' => false]);

                StatusPersyaratanPengajuan::updateOrCreate(
                    [
                        'pengajuan_id' => $pengajuan->id,
                        'persyaratan_id' => $syaratFormulir->id,
                    ],
                    [
                        'status' => StatusPersyaratan::Ditolak,
                        'catatan_revisi' => "Pengesahan TTD Kaprodi dicabut: {$alasanBersih}",
                        'diverifikasi_oleh' => $pelaku->id,
                        'diverifikasi_pada' => $waktuCabut,
                    ]
                );
            }

            $statusDari = $pengajuan->status->value;
            if ($pengajuan->status === StatusPengajuan::Disetujui) {
                $pengajuan->status = StatusPengajuan::DalamVerifikasi;
                $pengajuan->disetujui_oleh = null;
                $pengajuan->disetujui_pada = null;
            }

            $pengesahan['status'] = 'dicabut';
            $pengesahan['token_qr_kaprodi'] = null;
            $pengesahan['dicabut_oleh_id'] = $pelaku->id;
            $pengesahan['dicabut_oleh_nama'] = $pelaku->name;
            $pengesahan['dicabut_pada'] = $waktuCabut->toIso8601String();
            $pengesahan['alasan_pencabutan'] = $alasanBersih;
            $snapshot['pengesahan_remedial'] = $pengesahan;
            $pengajuan->snapshot_data = $snapshot;
            $pengajuan->save();

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => $statusDari,
                'status_ke' => $pengajuan->status->value,
                'pelaku_id' => $pelaku->id,
                'peran_pelaku' => $pelaku->punyaPeran(PeranKode::SuperAdmin) ? PeranKode::SuperAdmin->value : 'dosen',
                'aksi' => 'Pengesahan TTD Kaprodi Remedial Dicabut',
                'catatan' => "Kaprodi ({$pelaku->name}) mencabut pengesahan TTD digital formulir remedial. Alasan: {$alasanBersih}",
                'created_at' => $waktuCabut,
            ]);

            AuditLog::catat(
                'cabut_ttd_kaprodi_remedial',
                'pengajuan',
                (string) $pengajuan->id,
                [
                    'nomor_tiket' => $pengajuan->nomor_tiket,
                    'dokumen_dicabut_ids' => $dokumenDicabutIds,
                    'alasan' => $alasanBersih,
                ],
                $pelaku
            );

            return $pengajuan->fresh();
        });

        LencanaMenu::bersihkanStafAdministrasi();
        if ($pengajuan->user) {
            LencanaMenu::bersihkanMahasiswa((int) $pengajuan->user_id);
            $pengajuan->user->notify(new PerluRevisi(
                $hasil,
                "Pengesahan TTD Kaprodi pada Formulir Pendaftaran Remedial Anda telah dicabut oleh {$pelaku->name}. Alasan: {$alasanBersih}"
            ));
        }

        NotifikasiAdministrasi::kirimKeStafAktif(
            new PerluRevisi(
                $hasil,
                "Kaprodi ({$pelaku->name}) mencabut pengesahan TTD pada Formulir Remedial tiket {$hasil->nomor_tiket}. Alasan: {$alasanBersih}"
            )
        );

        return $hasil;
    }

    /**
     * Lampirkan PDF formulir remedial yang digenerate otomatis ke slot `remedial_formulir`.
     */
    protected function lampirkanPdfFormulirKeSlot(
        Pengajuan $pengajuan,
        Dokumen $dokumen,
        User $pelaku,
        string $pdfBinary,
        string $relPath
    ): Berkas {
        $syaratFormulir = $this->persyaratanSlot(self::SLOT_FORMULIR, $pengajuan->layanan);

        $berkasLama = Berkas::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->when(
                $syaratFormulir !== null,
                fn ($q) => $q->where('persyaratan_id', $syaratFormulir->id),
                fn ($q) => $q->where('metadata->otomatis_formulir_remedial', true)
            )
            ->orderByDesc('versi')
            ->orderByDesc('id')
            ->get();

        $sebelumnya = $berkasLama->firstWhere('aktif', true) ?? $berkasLama->first();
        $versiBaru = $sebelumnya instanceof Berkas ? ((int) $sebelumnya->versi) + 1 : 1;

        if ($sebelumnya instanceof Berkas) {
            $metaLama = is_array($sebelumnya->metadata) ? $sebelumnya->metadata : [];
            $metaLama[BerkasService::META_PERNAH_DIAJUKAN] = true;
            $sebelumnya->aktif = false;
            $sebelumnya->metadata = $metaLama;
            $sebelumnya->save();
        }

        $nim = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($pengajuan->user?->profilMahasiswa?->nim ?? 'MHS'));
        $namaAsli = "Formulir-Pendaftaran-Remedial-{$nim}.pdf";

        $berkasBaru = Berkas::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratFormulir?->id,
            'jenis' => JenisBerkas::DokumenTerbit->value,
            'nama_asli' => $namaAsli,
            'path_privat' => $relPath,
            'mime' => 'application/pdf',
            'ukuran' => strlen($pdfBinary),
            'hash_sha256' => $dokumen->hash_sha256,
            'versi' => $versiBaru,
            'aktif' => true,
            'sensitif' => true,
            'metadata' => [
                'otomatis_formulir_remedial' => true,
                'dokumen_id' => $dokumen->id,
                BerkasService::META_PERNAH_DIAJUKAN => true,
            ],
            'diunggah_oleh' => $pelaku->id,
        ]);

        if ($berkasLama->isNotEmpty()) {
            app(BerkasService::class)->pangkasKeMaksimalDuaBerkas(
                kandidat: $berkasLama,
                berkasAktifId: (int) $berkasBaru->id,
                berkasSebelumnyaId: $sebelumnya instanceof Berkas ? (int) $sebelumnya->id : null,
            );
        }

        return $berkasBaru;
    }

    protected function labelJabatanAtasNama(User $aktor): string
    {
        $fakultas = setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem');

        if ($aktor->punyaPeran(PeranKode::Dekan)) {
            return "Dekan {$fakultas}";
        }

        if ($aktor->punyaPeran(PeranKode::WakilDekan)) {
            return "Wakil Dekan {$fakultas}";
        }

        if ($aktor->punyaPeran(PeranKode::SuperAdmin)) {
            return "Administrator Sistem {$fakultas}";
        }

        return "Admin {$fakultas}";
    }

    protected function kodePeranAktor(User $aktor, string $modeTtd): string
    {
        if ($modeTtd === 'langsung') {
            return 'dosen';
        }
        if ($aktor->punyaPeran(PeranKode::Dekan)) {
            return PeranKode::Dekan->value;
        }
        if ($aktor->punyaPeran(PeranKode::WakilDekan)) {
            return PeranKode::WakilDekan->value;
        }
        if ($aktor->punyaPeran(PeranKode::SuperAdmin)) {
            return PeranKode::SuperAdmin->value;
        }

        return PeranKode::AdminFakultas->value;
    }
}
