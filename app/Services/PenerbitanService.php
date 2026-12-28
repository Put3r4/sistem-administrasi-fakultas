<?php

namespace App\Services;

use App\Enums\JenisBerkas;
use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\KategoriNomorSurat;
use App\Enums\KategoriTagihan;
use App\Enums\KodeSurat;
use App\Enums\ModePenandatanganan;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\StatusRelasi;
use App\Enums\StatusTagihanMahasiswa;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\Inventaris;
use App\Models\JabatanDosen;
use App\Models\Layanan;
use App\Models\LinimasaPengajuan;
use App\Models\Ormawa;
use App\Models\PeminjamanGedung;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\Pengajuan;
use App\Models\ProfilPejabat;
use App\Models\RelasiAkademik;
use App\Models\RiwayatPeminjaman;
use App\Models\RiwayatTagihanMahasiswa;
use App\Models\TagihanMahasiswa;
use App\Models\User;
use App\Notifications\DokumenDibatalkan;
use App\Notifications\DokumenDiterbitkan;
use App\Notifications\KwitansiLayananDiterbitkan;
use App\Notifications\KwitansiTagihanDiterbitkan;
use App\Notifications\NotifikasiTtdLuar;
use App\Notifications\NotifikasiTurnitinMahasiswa;
use App\Notifications\PerluRevisi;
use App\Notifications\TembusanDokumenTerbit;
use App\Support\DaftarDosenPilihan;
use App\Support\QrCodeFakultas;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PenerbitanService
{
    public const PENERIMA_GEDUNG_DEFAULT = 'Direktorat Pengelolaan dan Pemeliharaan Fasilitas (DPPF) Universitas Teknologi Sumbawa';

    public const JENIS_TUJUAN_GEDUNG_LAINNYA = 'Lainnya';

    public const MODE_GEDUNG_GABUNGAN = 'Peminjaman + Izin Kegiatan';

    public const MODE_GEDUNG_SAJA = 'Hanya Permohonan Gedung';

    public const MODE_GEDUNG_IZIN_SAJA = 'Hanya Izin Kegiatan';

    public function __construct(
        protected PenomoranService $penomoranService,
        protected NormalisasiService $normalisasiService,
        protected PdfRegistry $pdfRegistry
    ) {}

    /**
     * Ambil nama fakultas dinamis dari Pengaturan Sistem (fallback: Fakultas Rekayasa Sistem).
     */
    protected function namaFakultas(): string
    {
        $nama = trim((string) setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem'));

        return $nama !== '' ? $nama : 'Fakultas Rekayasa Sistem';
    }

    /**
     * Hasilkan pratinjau PDF dokumen dengan tanda watermark "PRATINJAU".
     * Pratinjau TIDAK menaikkan counter nomor surat.
     *
     * @param  array{ipk?: float|string|null, tanggal_lulus?: string|CarbonInterface|null}  $overrideData
     */
    public function pratinjau(Pengajuan $pengajuan, User $admin, array $overrideData = [], string $jenisPratinjau = ''): \Barryvdh\DomPDF\PDF
    {
        if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin, PeranKode::Dekan])) {
            abort(403, 'Hanya Admin Fakultas, Dekan, atau Super Admin yang berwenang menghasilkan pratinjau dokumen.');
        }

        if ($pengajuan->layanan?->kerangka_pdf === 'tanpa_dokumen') {
            abort(400, 'Layanan ini berjenis input-only (tanpa dokumen dinas).');
        }

        $pengajuan->loadMissing([
            'layanan',
            'user.profilMahasiswa.prodi',
            'user.profilDosen.prodi',
            'anggotaKelompok.prodi',
            'pengajuanSebelumnya.dokumenSah',
            'yudisium',
        ]);

        // Pejabat Dekan
        $pejabat = ProfilPejabat::with('user')
            ->where('jabatan_struktural', 'like', '%Dekan%')
            ->first();

        $dataForm = is_array($pengajuan->snapshot_data['data_form'] ?? null)
            ? $pengajuan->snapshot_data['data_form']
            : [];
        $isLayananGedung = $pengajuan->layanan?->kode === '05_peminjaman_gedung';
        $izinSajaGedung = $isLayananGedung && $this->apakahModeGedungIzinSaja($dataForm);
        $gedungSaja = $isLayananGedung && $this->apakahModeGedungSaja($dataForm);
        $tampilPratinjauIzin = $isLayananGedung && (
            $izinSajaGedung
            || (! $gedungSaja && $jenisPratinjau === 'izin')
        );

        // Mode izin saja atau pratinjau lembar izin memakai template PIK (lembar 2).
        $kodeSurat = $tampilPratinjauIzin
            ? KodeSurat::PIK
            : ($pengajuan->layanan->kode_surat_bawaan ?? KodeSurat::SPP);
        $nomorDummy = '[PRATINJAU]/UTS/FRS/'.($kodeSurat instanceof KodeSurat ? $kodeSurat->value : $kodeSurat).'/'.$this->normalisasiService->formatBulanRomawi(now()).'/'.now()->year;

        // QR Code Dummy
        $qrDummy = $this->renderQrCode(url('/verifikasi/pratinjau-dokumen-belum-terbit'));

        $dataView = $this->bangunDataViewSurat(
            pengajuan: $pengajuan,
            nomorSurat: $nomorDummy,
            tokenVerifikasi: 'PRATINJAU-SEMENTARA',
            qrBase64: $qrDummy,
            isPratinjau: true,
            pejabat: $pejabat
        );

        if (isset($overrideData['ipk']) && $overrideData['ipk'] !== '') {
            $dataView['ipk'] = number_format((float) $overrideData['ipk'], 2, '.', '');
        }

        if (isset($overrideData['tanggal_lulus']) && $overrideData['tanggal_lulus'] !== '') {
            $dataView['tanggal_lulus'] = $this->normalisasiService->formatTanggalPanjang($overrideData['tanggal_lulus']);
        }

        $view = $tampilPratinjauIzin
            ? 'pdf.gedung-izin-kegiatan'
            : $this->pdfRegistry->viewUntuk($pengajuan->layanan);

        return $this->muatPdf($view, $dataView);
    }

    /**
     * Gambar ulang berkas PDF surat sah tanpa mengubah nomor, token QR, status, atau waktu terbit.
     * Dipakai untuk menyelaraskan arsip yang sudah terbit dengan template yang diperbaiki.
     */
    public function renderUlangArsip(Dokumen $dokumen, ?User $pelaku = null): Dokumen
    {
        $dokumen->loadMissing('pengajuan.layanan');

        if (! $dokumen->isSah() || $dokumen->pengajuan?->layanan?->template_pdf !== 'pdf.layanan-06-penelitian-ta') {
            throw ValidationException::withMessages([
                'dokumen' => 'Hanya surat sah penelitian tugas akhir yang dapat dirender ulang.',
            ]);
        }

        if (! filled($dokumen->path_berkas) || ! filled($dokumen->token_qr) || ! filled($dokumen->nomor_surat)) {
            throw ValidationException::withMessages([
                'dokumen' => 'Arsip surat tidak lengkap sehingga tidak dapat digambar ulang.',
            ]);
        }

        $pengajuan = $dokumen->pengajuan;
        $pengajuan->loadMissing([
            'layanan',
            'user.profilMahasiswa.prodi',
            'user.profilDosen.prodi',
            'anggotaKelompok.prodi',
            'pengajuanSebelumnya.dokumenSah',
            'yudisium',
        ]);

        $qrBase64 = $this->renderQrCode(url('/verifikasi/'.$dokumen->token_qr));
        $dataView = $this->bangunDataViewSurat(
            pengajuan: $pengajuan,
            nomorSurat: $dokumen->nomor_surat,
            tokenVerifikasi: $dokumen->token_qr,
            qrBase64: $qrBase64,
            isPratinjau: false,
        );

        $penandatangan = $dokumen->penandatangan_snapshot ?? [];
        if (! empty($penandatangan['nama'])) {
            $dataView['nama_pejabat'] = $penandatangan['nama'];
        }
        if (! empty($penandatangan['nidn'])) {
            $dataView['nidn_pejabat'] = $penandatangan['nidn'];
        }
        if (! empty($penandatangan['keterangan_an'])) {
            $dataView['keterangan_an'] = $penandatangan['keterangan_an'];
        }
        if ($dokumen->diterbitkan_pada) {
            $dataView['tanggal_terbit'] = $this->normalisasiService->formatTanggalPanjang($dokumen->diterbitkan_pada);
            $dataView['diterbitkan_pada'] = $dokumen->diterbitkan_pada;
        }

        $binary = $this->muatPdf('pdf.layanan-06-penelitian-ta', $dataView)->output();
        Storage::disk('local')->put($dokumen->path_berkas, $binary);

        $hash = hash('sha256', $binary);
        $ukuran = strlen($binary);

        $dokumen->hash_sha256 = $hash;
        $dokumen->ukuran_bita = $ukuran;
        $dokumen->save();

        Berkas::query()
            ->where('path_privat', $dokumen->path_berkas)
            ->update([
                'hash_sha256' => $hash,
                'ukuran' => $ukuran,
            ]);

        AuditLog::catat(
            'render_ulang_arsip',
            'dokumen',
            (string) $dokumen->id,
            [
                'nomor_surat' => $dokumen->nomor_surat,
                'alasan' => 'Penyelarasan blok penerima menjadi di - Tempat.',
                'hash_sha256' => $hash,
            ],
            $pelaku
        );

        return $dokumen->fresh();
    }

    /**
     * Gambar ulang berkas PDF surat dinas dengan nomor yang sedang tersimpan.
     * Token QR, status, dan waktu terbit tidak diubah.
     */
    public function gambarUlangArsip(Dokumen $dokumen, ?User $pelaku = null): Dokumen
    {
        $dokumen->loadMissing([
            'pengajuan.layanan',
            'pengajuan.user.profilMahasiswa.prodi',
            'pengajuan.user.profilDosen.prodi',
            'pengajuan.anggotaKelompok.prodi',
            'pengajuan.pengajuanSebelumnya.dokumenSah',
            'pengajuan.yudisium',
            'peminjamanRuangan.ruangan',
            'peminjamanRuangan.user.profilMahasiswa.prodi',
            'peminjamanRuangan.user.profilDosen.prodi',
            'peminjamanInventaris.details.inventaris.ruangan',
            'peminjamanInventaris.details.kelengkapan',
            'peminjamanInventaris.user.profilMahasiswa.prodi',
            'peminjamanInventaris.user.profilDosen.prodi',
            'tagihanMahasiswa.tagihan.periode',
            'tagihanMahasiswa.tagihanProdi.prodi',
            'tagihanMahasiswa.user.profilMahasiswa.prodi',
            'diterbitkanOleh',
        ]);

        if (! filled($dokumen->token_qr) || ! filled($dokumen->nomor_surat) || ! filled($dokumen->path_berkas)) {
            throw ValidationException::withMessages([
                'dokumen' => 'Arsip surat tidak lengkap sehingga berkas PDF tidak dapat digambar ulang.',
            ]);
        }

        $qrBase64 = $this->renderQrCode(url('/verifikasi/'.$dokumen->token_qr));
        $petugasArsip = $dokumen->diterbitkanOleh ?? $pelaku;

        if ($dokumen->peminjamanRuangan) {
            if (! $petugasArsip) {
                throw ValidationException::withMessages([
                    'dokumen' => 'Data petugas penerbit disposisi ruangan tidak tersedia.',
                ]);
            }

            $view = 'pdf.disposisi-ruangan';
            $dataView = $this->bangunDataViewDisposisiRuangan(
                peminjaman: $dokumen->peminjamanRuangan,
                petugas: $petugasArsip,
                nomorDisposisi: $dokumen->nomor_surat,
                token: $dokumen->token_qr,
                qrBase64: $qrBase64,
                catatan: $dokumen->peminjamanRuangan->catatan_admin,
                penandatanganOverride: is_array($dokumen->penandatangan_snapshot) ? $dokumen->penandatangan_snapshot : null,
                diterbitkanPada: $dokumen->diterbitkan_pada,
            );
        } elseif ($dokumen->peminjamanInventaris) {
            if (! $petugasArsip) {
                throw ValidationException::withMessages([
                    'dokumen' => 'Data petugas penerbit disposisi inventaris tidak tersedia.',
                ]);
            }

            $view = 'pdf.disposisi-inventaris';
            $dataView = $this->bangunDataViewDisposisiInventaris(
                peminjaman: $dokumen->peminjamanInventaris,
                petugas: $petugasArsip,
                nomorDisposisi: $dokumen->nomor_surat,
                token: $dokumen->token_qr,
                qrBase64: $qrBase64,
                penandatanganOverride: is_array($dokumen->penandatangan_snapshot) ? $dokumen->penandatangan_snapshot : null,
                diterbitkanPada: $dokumen->diterbitkan_pada,
            );
        } elseif ($dokumen->tagihanMahasiswa || $dokumen->jenis_dokumen === 'kwitansi_tagihan') {
            if (! $dokumen->tagihanMahasiswa) {
                throw ValidationException::withMessages([
                    'dokumen' => 'Data tagihan mahasiswa untuk kwitansi ini tidak ditemukan.',
                ]);
            }

            $view = 'pdf.kwitansi-tagihan';
            $dataView = $this->bangunDataViewKwitansiTagihan(
                tagihanMahasiswa: $dokumen->tagihanMahasiswa,
                admin: $petugasArsip,
                nomorKwitansi: $dokumen->nomor_surat,
                token: $dokumen->token_qr,
                qrBase64: $qrBase64,
                diterbitkanPada: $dokumen->diterbitkan_pada,
            );
        } elseif ($dokumen->isKwitansiLayanan()) {
            $pengajuanKwitansi = $dokumen->pengajuan;
            if (! $pengajuanKwitansi) {
                throw ValidationException::withMessages([
                    'dokumen' => 'Data pengajuan layanan untuk kwitansi ini tidak ditemukan.',
                ]);
            }

            $view = 'pdf.kwitansi-tagihan';
            $dataView = $this->bangunDataViewKwitansiLayanan(
                pengajuan: $pengajuanKwitansi,
                admin: $petugasArsip,
                nomorKwitansi: $dokumen->nomor_surat,
                token: $dokumen->token_qr,
                qrBase64: $qrBase64,
                nominalOverride: isset($dokumen->penandatangan_snapshot['nominal_total'])
                    ? (int) $dokumen->penandatangan_snapshot['nominal_total']
                    : null,
                diterbitkanPada: $dokumen->diterbitkan_pada,
            );
        } else {
            $pengajuan = $dokumen->pengajuan;
            if (! $pengajuan?->layanan) {
                throw ValidationException::withMessages([
                    'dokumen' => 'Arsip surat tidak lengkap sehingga berkas PDF tidak dapat digambar ulang.',
                ]);
            }

            $jenis = (string) $dokumen->jenis_dokumen;
            $view = match (true) {
                str_contains($jenis, 'Izin Kegiatan') => 'pdf.gedung-izin-kegiatan',
                str_contains($jenis, 'Peminjaman Gedung') => 'pdf.gedung-permohonan-peminjaman',
                default => $this->pdfRegistry->viewUntuk($pengajuan->layanan),
            };

            $dataView = $this->bangunDataViewSurat(
                pengajuan: $pengajuan,
                nomorSurat: $dokumen->nomor_surat,
                tokenVerifikasi: $dokumen->token_qr,
                qrBase64: $qrBase64,
                isPratinjau: false,
            );

            $penandatangan = $dokumen->penandatangan_snapshot ?? [];
            if (! empty($penandatangan['nama'])) {
                $dataView['nama_pejabat'] = $penandatangan['nama'];
            }
            if (! empty($penandatangan['nidn'])) {
                $dataView['nidn_pejabat'] = $penandatangan['nidn'];
            }
            if (! empty($penandatangan['keterangan_an'])) {
                $dataView['keterangan_an'] = $penandatangan['keterangan_an'];
            }
            if (filled($dokumen->kode_kontrol)) {
                $dataView['kode_kontrol'] = $dokumen->kode_kontrol;
            }
            if (is_array($penandatangan['ttd_internal'] ?? null)) {
                $dataView = $this->sisipkanDataQrTtdInternal($dataView, $penandatangan['ttd_internal']);
            }
            if ($dokumen->diterbitkan_pada) {
                $dataView['tanggal_terbit'] = $this->normalisasiService->formatTanggalPanjang($dokumen->diterbitkan_pada);
                $dataView['diterbitkan_pada'] = $dokumen->diterbitkan_pada;
            }
        }

        $pdf = $view === 'pdf.kwitansi-tagihan'
            ? $this->muatPdfA5Lanskap($view, $dataView)
            : $this->muatPdf($view, $dataView);
        $binary = $pdf->output();
        Storage::disk('local')->put($dokumen->path_berkas, $binary);

        $hash = hash('sha256', $binary);
        $ukuran = strlen($binary);
        $dokumen->hash_sha256 = $hash;
        $dokumen->ukuran_bita = $ukuran;
        $dokumen->save();

        Berkas::query()
            ->where('path_privat', $dokumen->path_berkas)
            ->update([
                'hash_sha256' => $hash,
                'ukuran' => $ukuran,
            ]);

        AuditLog::catat(
            'gambar_ulang_nomor_surat',
            'dokumen',
            (string) $dokumen->id,
            [
                'nomor_surat' => $dokumen->nomor_surat,
                'hash_sha256' => $hash,
            ],
            $pelaku
        );

        return $dokumen->fresh();
    }

    /**
     * Pratinjau surat untuk pemohon dari isian yang sedang di layar.
     * Tidak menyimpan pengajuan, tidak menulis berkas, dan tidak memakai nomor surat sungguhan.
     *
     * @param  array<string, mixed>  $dataForm
     */
    public function pdfPratinjauPemohon(User $pemohon, Layanan $layanan, array $dataForm, string $kunci = 'utama', ?bool $sebagaiDosen = null): \Barryvdh\DomPDF\PDF
    {
        $susunan = collect($this->susunPratinjauPemohon($pemohon, $layanan, $dataForm, $sebagaiDosen))
            ->firstWhere('kunci', $kunci);

        if ($susunan === null) {
            abort(404, 'Jenis pratinjau surat tidak tersedia untuk layanan ini.');
        }

        return $this->muatPdf($susunan['view'], $susunan['data']);
    }

    /**
     * Hasilkan PDF Formulir Aktif Kuliah Kembali dinamis mengikuti isian pemohon saat ini
     * untuk dicetak, ditandatangani basah orang tua/wali & pemohon, lalu dipindai dan diunggah.
     * Hanya ruang QR & keterangan TTD elektronik Dekan yang dikosongkan sebelum diverifikasi dan diterbitkan sah.
     *
     * @param  array<string, mixed>  $dataForm
     */
    public function pdfFormulirAktifKembaliPemohon(
        User $pemohon,
        Layanan $layanan,
        array $dataForm = [],
        ?Pengajuan $pengajuanTersimpan = null
    ): \Barryvdh\DomPDF\PDF {
        return $this->muatPdf(
            'pdf.layanan-11-aktif-kembali',
            $this->dataFormulirAktifKembaliPemohon($pemohon, $layanan, $dataForm, $pengajuanTersimpan)
        );
    }

    /**
     * Susun data view Formulir Aktif Kuliah Kembali dinamis tanpa QR maupun keterangan TTD elektronik Dekan.
     *
     * @param  array<string, mixed>  $dataForm
     * @return array<string, mixed>
     */
    public function dataFormulirAktifKembaliPemohon(
        User $pemohon,
        Layanan $layanan,
        array $dataForm = [],
        ?Pengajuan $pengajuanTersimpan = null
    ): array {
        $pemohon->loadMissing(['profilMahasiswa.prodi', 'profilDosen.prodi']);

        $dataTersimpan = [];
        $cutiSebelumnya = null;

        if ($pengajuanTersimpan !== null && (int) $pengajuanTersimpan->user_id === (int) $pemohon->id) {
            $pengajuanTersimpan->loadMissing('pengajuanSebelumnya.dokumenSah');
            $dataSnapshot = $pengajuanTersimpan->snapshot_data['data_form'] ?? null;
            if (is_array($dataSnapshot)) {
                $dataTersimpan = $dataSnapshot;
            }
            $cutiSebelumnya = $pengajuanTersimpan->pengajuanSebelumnya;
        }

        if ($cutiSebelumnya === null) {
            $cutiSebelumnya = Pengajuan::query()
                ->with('dokumenSah')
                ->where('user_id', $pemohon->id)
                ->whereHas('layanan', fn ($query) => $query->where('kode', '10'))
                ->whereIn('status', [StatusPengajuan::Disetujui, StatusPengajuan::Diterbitkan, StatusPengajuan::Selesai])
                ->latest()
                ->first();
        }

        $dataGabungan = array_merge($dataTersimpan, $dataForm);
        $pengajuanSementara = $this->pengajuanSementara($pemohon, $layanan, $dataGabungan, false);
        $pengajuanSementara->setRelation('pengajuanSebelumnya', $cutiSebelumnya);

        $pejabat = ProfilPejabat::with('user')
            ->where('jabatan_struktural', 'like', '%Dekan%')
            ->first();

        $dataView = $this->bangunDataViewSurat(
            pengajuan: $pengajuanSementara,
            nomorSurat: '-',
            tokenVerifikasi: '',
            qrBase64: '',
            isPratinjau: false,
            pejabat: $pejabat
        );

        $dataView['judul_dokumen'] = 'Formulir Aktif Kuliah Kembali';
        $dataView['qr_base64'] = '';
        $dataView['keterangan_an'] = null;
        $dataView['sembunyikan_ttd'] = false;
        $dataView['is_formulir_ttd'] = true;

        return $dataView;
    }

    /**
     * PDF formulir cuti akademik dinamis tanpa QR Dekan (untuk dicetak & ditandatangani basah).
     *
     * @param  array<string, mixed>  $dataForm
     */
    public function pdfFormulirCutiPemohon(
        User $pemohon,
        Layanan $layanan,
        array $dataForm = [],
        ?Pengajuan $pengajuanTersimpan = null
    ): \Barryvdh\DomPDF\PDF {
        return $this->muatPdf(
            'pdf.layanan-10-cuti-akademik',
            $this->dataFormulirTtdPemohon($pemohon, $layanan, $dataForm, $pengajuanTersimpan, 'Formulir Cuti Akademik')
        );
    }

    /**
     * PDF formulir pindah universitas dinamis tanpa QR Dekan (untuk dicetak & diparaf).
     *
     * @param  array<string, mixed>  $dataForm
     */
    public function pdfFormulirPindahPemohon(
        User $pemohon,
        Layanan $layanan,
        array $dataForm = [],
        ?Pengajuan $pengajuanTersimpan = null
    ): \Barryvdh\DomPDF\PDF {
        return $this->muatPdf(
            'pdf.layanan-12-pindah-universitas',
            $this->dataFormulirTtdPemohon($pemohon, $layanan, $dataForm, $pengajuanTersimpan, 'Formulir Pindah Universitas')
        );
    }

    /**
     * Susun data view formulir bertanda tangan basah tanpa QR / e-sign Dekan.
     *
     * @param  array<string, mixed>  $dataForm
     * @return array<string, mixed>
     */
    public function dataFormulirTtdPemohon(
        User $pemohon,
        Layanan $layanan,
        array $dataForm = [],
        ?Pengajuan $pengajuanTersimpan = null,
        string $judulDokumen = 'Formulir'
    ): array {
        $pemohon->loadMissing(['profilMahasiswa.prodi', 'profilDosen.prodi']);

        $dataTersimpan = [];
        if ($pengajuanTersimpan !== null && (int) $pengajuanTersimpan->user_id === (int) $pemohon->id) {
            $dataSnapshot = $pengajuanTersimpan->snapshot_data['data_form'] ?? null;
            if (is_array($dataSnapshot)) {
                $dataTersimpan = $dataSnapshot;
            }
        }

        $pengajuanSementara = $this->pengajuanSementara(
            $pemohon,
            $layanan,
            array_merge($dataTersimpan, $dataForm),
            false
        );

        $pejabat = ProfilPejabat::with('user')
            ->where('jabatan_struktural', 'like', '%Dekan%')
            ->first();

        $dataView = $this->bangunDataViewSurat(
            pengajuan: $pengajuanSementara,
            nomorSurat: '-',
            tokenVerifikasi: '',
            qrBase64: '',
            isPratinjau: false,
            pejabat: $pejabat
        );

        $dataView['judul_dokumen'] = $judulDokumen;
        $dataView['qr_base64'] = '';
        $dataView['tampilkan_qr'] = false;
        $dataView['keterangan_an'] = null;
        $dataView['sembunyikan_ttd'] = false;
        $dataView['is_formulir_ttd'] = true;
        $dataView['is_formulir_kosong'] = false;

        return $dataView;
    }

    /**
     * @param  array<string, mixed>  $dataForm
     * @return list<array{kunci: string, judul: string, view: string, data: array<string, mixed>}>
     */
    public function susunPratinjauPemohon(User $pemohon, Layanan $layanan, array $dataForm, ?bool $sebagaiDosen = null): array
    {
        if ($layanan->kerangka_pdf === 'tanpa_dokumen') {
            abort(400, 'Layanan ini berjenis input-only (tanpa dokumen dinas).');
        }

        $pemohon->loadMissing(['profilMahasiswa.prodi', 'profilDosen.prodi']);
        $pengajuan = $this->pengajuanSementara($pemohon, $layanan, $dataForm, $sebagaiDosen);

        $dataView = $this->bangunDataViewSurat(
            pengajuan: $pengajuan,
            nomorSurat: '[DRAF]',
            tokenVerifikasi: 'PRATINJAU-PEMOHON',
            qrBase64: '',
            isPratinjau: true,
        );
        $dataView['watermark_teks'] = 'DRAF BELUM DITANDATANGANI';

        // Formulir cuti & pindah universitas: tampilkan ruang TTD basah tanpa QR sampai diterbitkan.
        if (in_array($layanan->kode, ['10', '12'], true) || in_array($layanan->slug, ['cuti-akademik', 'pindah-universitas'], true)) {
            $dataView['sembunyikan_ttd'] = false;
            $dataView['tampilkan_qr'] = false;
            $dataView['qr_base64'] = '';
            $dataView['is_formulir_ttd'] = true;
            $dataView['keterangan_an'] = null;
        } else {
            $dataView['sembunyikan_ttd'] = true;
        }

        if ($layanan->kode === '05_peminjaman_gedung') {
            $izinSaja = $this->apakahModeGedungIzinSaja($dataForm);
            $gedungSaja = $this->apakahModeGedungSaja($dataForm);
            $dataView['mode_izin_saja'] = $izinSaja;
            $dataView['tempat_kegiatan'] = trim((string) ($dataForm['tempat_kegiatan'] ?? ''));

            $permohonan = [
                'kunci' => 'permohonan',
                'judul' => 'Pratinjau Surat Permohonan Gedung',
                'view' => 'pdf.gedung-permohonan-peminjaman',
                'data' => $dataView,
            ];

            $izin = [
                'kunci' => 'izin',
                'judul' => 'Pratinjau Surat Izin Kegiatan',
                'view' => 'pdf.gedung-izin-kegiatan',
                'data' => $dataView,
            ];

            if ($izinSaja) {
                return [$izin];
            }

            if ($gedungSaja) {
                return [$permohonan];
            }

            return [$permohonan, $izin];
        }

        return [
            [
                'kunci' => 'utama',
                'judul' => 'Pratinjau '.$layanan->nama,
                'view' => $this->pdfRegistry->viewUntuk($layanan),
                'data' => $dataView,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $dataForm
     */
    protected function pengajuanSementara(User $pemohon, Layanan $layanan, array $dataForm, ?bool $sebagaiDosen = null): Pengajuan
    {
        $anggota = $dataForm['anggota_kelompok'] ?? [];
        if (! is_array($anggota)) {
            $anggota = [];
        }

        $isDosen = $sebagaiDosen ?? (
            $layanan->kelompok === 'dosen'
            || ($pemohon->punyaPeran(PeranKode::Dosen) && ! $pemohon->punyaPeran(PeranKode::Mahasiswa))
            || ($pemohon->profilDosen !== null && $pemohon->profilMahasiswa === null)
        );

        if (
            in_array($layanan->kode, ['05_surat_tugas_dosen', '05_izin_penelitian_dosen', '05_izin_pengabdian_dosen'], true)
            && filled($pemohon->profilDosen?->no_wa)
        ) {
            $dataForm['no_hp'] = $pemohon->profilDosen->no_wa;
        }

        if ($isDosen && $layanan->kode === '05_kunjungan_industri') {
            $dataForm['atas_nama'] = 'Program Studi';
        }

        $namaDosenLengkap = $pemohon->profilDosen
            ? ($pemohon->name.($pemohon->profilDosen->gelar ? ', '.$pemohon->profilDosen->gelar : ''))
            : $pemohon->name;

        if (
            $isDosen
            && in_array($layanan->kode, ['05_kunjungan_industri', '05_rekomendasi_prodi'], true)
            && trim((string) ($dataForm['atas_nama'] ?? '')) === 'Program Studi'
        ) {
            $jabatanProdi = $pemohon->jabatanPimpinanProdiAktif();
            if ($jabatanProdi !== null) {
                $jenisJabatan = $jabatanProdi->jenis instanceof JenisJabatan
                    ? $jabatanProdi->jenis
                    : JenisJabatan::from((string) $jabatanProdi->jenis);

                $dataForm['nama_program_studi'] = $jabatanProdi->prodi?->nama ?? $pemohon->profilDosen?->prodi?->nama ?? '';
                $dataForm['jabatan_pengaju'] = $jenisJabatan->label();
                $dataForm['nama_pengaju'] = $namaDosenLengkap;
                $dataForm['nidn_pengaju'] = $pemohon->profilDosen?->nidn ?? '';
                $dataForm['prodi_id_pengaju'] = $jabatanProdi->prodi_id;
            }
        }

        $kontakPemohon = $isDosen
            ? ($pemohon->profilDosen?->no_wa ?? null)
            : ($pemohon->profilMahasiswa?->no_wa ?? $pemohon->profilDosen?->no_wa);

        $pengajuan = new Pengajuan([
            'user_id' => $pemohon->id,
            'layanan_id' => $layanan->id,
            'snapshot_data' => [
                'data_form' => $dataForm,
                'anggota_kelompok' => $anggota,
                'pemohon' => [
                    'is_dosen' => $isDosen,
                    'nama' => $isDosen ? $namaDosenLengkap : $pemohon->name,
                    'nim' => $isDosen ? null : $pemohon->profilMahasiswa?->nim,
                    'nidn' => $pemohon->profilDosen?->nidn,
                    'prodi' => $isDosen
                        ? $pemohon->profilDosen?->prodi?->nama
                        : ($pemohon->profilMahasiswa?->prodi?->nama ?? $pemohon->profilDosen?->prodi?->nama),
                    'semester' => $this->normalisasiService->formatSemester((int) ($pemohon->profilMahasiswa?->semester_berjalan ?? 5)),
                    'angkatan' => $isDosen ? null : $pemohon->profilMahasiswa?->angkatan,
                    'alamat' => $isDosen ? null : $pemohon->profilMahasiswa?->alamat,
                    'no_hp' => $kontakPemohon,
                    'kontak_cetak' => filled($kontakPemohon)
                        ? $this->normalisasiService->formatWhatsAppCetak((string) $kontakPemohon)
                        : null,
                ],
            ],
        ]);
        $pengajuan->setRelation('user', $pemohon);
        $pengajuan->setRelation('layanan', $layanan);
        $pengajuan->setRelation('anggotaKelompok', collect());
        $pengajuan->setRelation('pengajuanSebelumnya', null);

        $yudisiumDraf = null;
        if ($layanan->kode === '15_16') {
            $yudisiumDraf = Pengajuan::query()
                ->where('user_id', $pemohon->id)
                ->where('layanan_id', $layanan->id)
                ->whereIn('status', [
                    StatusPengajuan::Draf,
                    StatusPengajuan::PerluRevisi,
                    StatusPengajuan::Ditolak,
                ])
                ->with('yudisium')
                ->latest('id')
                ->first()
                ?->yudisium;
        }
        $pengajuan->setRelation('yudisium', $yudisiumDraf);

        return $pengajuan;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function muatPdf(string $view, array $data): \Barryvdh\DomPDF\PDF
    {
        return Pdf::loadView($view, $data)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'dpi' => 96,
                'defaultFont' => 'Times-Roman',
            ]);
    }

    /**
     * Muat tampilan PDF berukuran A5 lanskap (210×148 mm) untuk kwitansi resmi tagihan.
     *
     * @param  array<string, mixed>  $data
     */
    protected function muatPdfA5Lanskap(string $view, array $data): \Barryvdh\DomPDF\PDF
    {
        return Pdf::loadView($view, $data)
            ->setPaper('a5', 'landscape')
            ->setOptions([
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'dpi' => 96,
                'defaultFont' => 'Helvetica',
            ]);
    }

    /**
     * Terbitkan dokumen resmi secara atomik:
     * - Validasi status Disetujui
     * - Alokasi nomor surat dinas resmi (no gap)
     * - Buat token verifikasi QR acak 32 char
     * - Render PDF resmi dari snapshot data
     * - Simpan PDF fisik di disk privat
     * - Catat hash SHA-256 dan entri dokumen
     * - Ubah status pengajuan menjadi Diterbitkan
     * - Catat linimasa & audit_log
     * - Kirim notifikasi ke pemohon
     */
    public function terbitkan(Pengajuan $pengajuan, User $admin): Dokumen
    {
        if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin, PeranKode::Dekan, PeranKode::WakilDekan])) {
            abort(403, 'Hanya Admin Fakultas, Dekan, Wakil Dekan, atau Super Admin yang berwenang menerbitkan dokumen resmi.');
        }

        return DB::transaction(function () use ($pengajuan, $admin) {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::with(['layanan.persyaratan', 'user.profilMahasiswa'])->where('id', $pengajuan->id)->lockForUpdate()->firstOrFail();

            $mode = $locked->layanan?->mode_penandatanganan ?? ModePenandatanganan::AtasNama;
            if (is_string($mode)) {
                $mode = ModePenandatanganan::tryFrom($mode) ?? ModePenandatanganan::AtasNama;
            }

            if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin, PeranKode::Dekan, PeranKode::WakilDekan])) {
                abort(403, 'Hanya Admin Fakultas, Dekan, Wakil Dekan, atau Super Admin yang berwenang menerbitkan dokumen resmi.');
            }

            if ($locked->status !== StatusPengajuan::Disetujui) {
                throw ValidationException::withMessages([
                    'status' => "Pengajuan dengan status '{$locked->status->value}' tidak dapat diterbitkan. Permohonan harus disetujui terlebih dahulu.",
                ]);
            }

            if ($locked->layanan?->kerangka_pdf === 'tanpa_dokumen') {
                throw ValidationException::withMessages([
                    'layanan' => 'Layanan ini berjenis input-only (tanpa dokumen dinas) sehingga tidak dapat diterbitkan dokumen fisik atau dialokasikan nomor surat.',
                ]);
            }

            // Kasus Khusus Peminjaman Gedung Luar (M6-5): Penerbitan Atomik 2 Dokumen (PP & PIK)
            if ($locked->layanan?->slug === 'peminjaman-gedung' || $locked->layanan?->kode === '05_peminjaman_gedung') {
                $peminjamanGedung = $this->terbitkanPeminjamanGedungAtomik($locked, $admin);

                return $peminjamanGedung->dokumenPengantar ?? $locked->dokumenSah;
            }

            // Kasus Khusus Cek Plagiasi Turnitin (Layanan 13): hasil & laporan lengkap PDF wajib ada
            if ($locked->adalahLayananTurnitin() && (empty($locked->snapshot_data['hasil_turnitin']) || $locked->resolusiLaporanTurnitin()['aktif'] === null)) {
                throw ValidationException::withMessages([
                    'turnitin' => 'Hasil uji kemiripan dan laporan lengkap Turnitin (PDF) wajib dilengkapi sebelum menerbitkan Surat Keterangan.',
                ]);
            }

            // Kasus Khusus Yudisium (M6-6): Validasi Dosen PA dan Admin
            if ($locked->layanan?->slug === 'yudisium' || $locked->layanan?->kode === '15_16') {
                $pendaftaranYudisium = $locked->yudisium;
                if (! $pendaftaranYudisium || $pendaftaranYudisium->status_pa !== 'Disetujui') {
                    throw ValidationException::withMessages([
                        'yudisium' => 'Penerbitan SKL tidak dapat diproses sebelum Dosen PA menyetujui Surat Persetujuan Yudisium.',
                    ]);
                }
                if ($pendaftaranYudisium->status_kaprodi !== 'Disetujui') {
                    throw ValidationException::withMessages([
                        'yudisium' => 'Penerbitan SKL tidak dapat diproses sebelum Ketua Program Studi menyetujui Surat Persetujuan Yudisium.',
                    ]);
                }
                if (empty($pendaftaranYudisium->ipk_kumulatif) || empty($pendaftaranYudisium->tanggal_lulus)) {
                    throw ValidationException::withMessages([
                        'yudisium' => 'Penerbitan SKL tidak dapat diproses sebelum Admin Fakultas mengisi IPK dan Tanggal Kelulusan.',
                    ]);
                }
            }

            // Jika sudah ada dokumen sah atau menunggu pengesahan luar, kembalikan dokumen tersebut
            $dokumenAda = $locked->dokumenTerbitAktif;
            if ($dokumenAda) {
                return $dokumenAda;
            }

            $butuhTtdLuar = $locked->butuhAlurTtdLuar();
            $ttdLuarService = $butuhTtdLuar ? app(PersetujuanTtdLuarService::class) : null;
            $ttdInternalSnapshot = $butuhTtdLuar ? $ttdLuarService->dataPengesahan($locked) : [];
            $kodeKontrol = $butuhTtdLuar ? $ttdLuarService->buatKodeKontrol($locked) : null;

            // Pastikan QR Pemohon selalu tersedia untuk layanan TTD luar (termasuk bila terbit langsung dari status Disetujui)
            if ($butuhTtdLuar && empty($ttdInternalSnapshot['pemohon']['token_qr'])) {
                $pemohonNamaFallback = (string) ($locked->snapshot_data['pemohon']['nama'] ?? $locked->user?->name ?? '-');
                $pemohonNimFallback = (string) ($locked->snapshot_data['pemohon']['nim'] ?? $locked->user?->profilMahasiswa?->nim ?? '-');
                $ttdInternalSnapshot['pemohon'] = [
                    'status' => 'disahkan',
                    'nama' => $pemohonNamaFallback,
                    'nim' => $pemohonNimFallback,
                    'waktu' => now('Asia/Makassar')->toIso8601String(),
                    'token_qr' => Str::random(32),
                ];
            }

            // Ambil data pejabat dekan
            $pejabat = ProfilPejabat::with('user')
                ->where('jabatan_struktural', 'like', '%Dekan%')
                ->first();

            $namaPejabat = $pejabat?->nama_gelar ?? 'Muhamad Hidayat, Ph.D';
            $nidnPejabat = $pejabat?->nidn ?? '0803097102';

            // Alokasi nomor surat resmi atomik
            $kodeSurat = $locked->layanan->kode_surat_bawaan ?? KodeSurat::SPP;
            $formatKhusus = null;
            if ($kodeSurat === KodeSurat::SKL) {
                $tahunAkademikBersih = str_replace([' ', '/'], ['.', '-'], $this->normalisasiService->formatTahunAkademik());
                $formatKhusus = "{nomor}/UTS/FRS/SKL.{$tahunAkademikBersih}/{bulan_romawi}/{tahun}";
            }
            $waktuTerbitWita = now('Asia/Makassar');
            $nomorSurat = $this->penomoranService->alokasiNomor($kodeSurat, $waktuTerbitWita, $formatKhusus);

            // Token acak 32 karakter untuk verifikasi publik
            $token = Str::random(32);

            // Generate QR Code base64 mengarah ke URL publik /verifikasi/{token}
            $verifikasiUrl = url('/verifikasi/'.$token);
            $qrBase64 = $this->renderQrCode($verifikasiUrl);

            $locked->loadMissing([
                'user.profilDosen.prodi',
                'anggotaKelompok.prodi',
                'pengajuanSebelumnya.dokumenSah',
                'yudisium',
            ]);

            $dataView = $this->bangunDataViewSurat(
                pengajuan: $locked,
                nomorSurat: $nomorSurat,
                tokenVerifikasi: $token,
                qrBase64: $qrBase64,
                isPratinjau: false,
                pejabat: $pejabat
            );

            $namaFakultas = $this->namaFakultas();
            $keteranganAn = $mode === ModePenandatanganan::AtasNama
                ? "a.n. Dekan {$namaFakultas} oleh Admin Fakultas"
                : null;
            $dataView['keterangan_an'] = $keteranganAn;

            if ($butuhTtdLuar) {
                $dataView['kode_kontrol'] = $kodeKontrol;
                $dataView['is_dokumen_ttd_luar'] = true;
                $dataView = $this->sisipkanDataQrTtdInternal($dataView, $ttdInternalSnapshot);
            }

            $pemohon = $dataView['pemohon'];

            // Render PDF resmi
            $viewPdf = $this->pdfRegistry->viewUntuk($locked->layanan);
            $dompdf = Pdf::loadView($viewPdf, $dataView)
                ->setPaper('a4', 'portrait')
                ->setOptions([
                    'isRemoteEnabled' => true,
                    'isHtml5ParserEnabled' => true,
                    'dpi' => 96,
                    'defaultFont' => 'Times-Roman',
                ]);

            $pdfBinary = $dompdf->output();

            // Simpan berkas PDF fisik ke storage privat
            $tahun = now()->year;
            $bulan = sprintf('%02d', now()->month);
            $namaFileAcak = 'DOK_'.strtoupper(Str::random(12)).'.pdf';
            $relPath = "dokumen/{$tahun}/{$bulan}/{$namaFileAcak}";

            Storage::disk('local')->put($relPath, $pdfBinary);
            $hashSha256 = hash('sha256', $pdfBinary);

            // Simpan catatan ke tabel berkas
            $namaAsliFile = Str::slug($locked->layanan->nama).'_'.($pemohon['nim'] ?? $pemohon['nidn'] ?? 'FRS').'.pdf';
            $berkasModel = Berkas::create([
                'pengajuan_id' => $locked->id,
                'persyaratan_id' => null,
                'jenis' => JenisBerkas::DokumenTerbit->value,
                'nama_asli' => $namaAsliFile,
                'path_privat' => $relPath,
                'mime' => 'application/pdf',
                'ukuran' => strlen($pdfBinary),
                'hash_sha256' => $hashSha256,
                'versi' => 1,
                'aktif' => true,
                'sensitif' => false,
                'diunggah_oleh' => $admin->id,
            ]);

            // Simpan catatan ke tabel dokumen
            $nomorParts = explode('/', $nomorSurat);
            $nomorUrut = (int) ($nomorParts[0] ?? 1);
            $kodeSuratVal = $kodeSurat instanceof KodeSurat ? $kodeSurat->value : explode('.', (string) ($nomorParts[3] ?? 'SPP'))[0];
            $tahunVal = (int) (end($nomorParts) ?: now()->year);

            $penandatanganPayload = [
                'nama' => $namaPejabat,
                'nidn' => $nidnPejabat,
                'jabatan' => "Dekan {$namaFakultas}",
                'keterangan_an' => $keteranganAn,
            ];
            if ($butuhTtdLuar) {
                $penandatanganPayload['alur_ttd_luar'] = true;
                $penandatanganPayload['kode_kontrol'] = $kodeKontrol;
                $penandatanganPayload['ttd_internal'] = [
                    'pemohon' => $ttdInternalSnapshot['pemohon'] ?? null,
                    'dosen_pa' => $ttdInternalSnapshot['dosen_pa'] ?? null,
                    'kaprodi' => $ttdInternalSnapshot['kaprodi'] ?? null,
                ];
            }

            $statusDokumenBaru = $butuhTtdLuar
                ? StatusDokumen::MenungguPengesahanLuar->value
                : StatusDokumen::Sah->value;

            $dokumen = Dokumen::create([
                'uuid' => (string) Str::uuid(),
                'pengajuan_id' => $locked->id,
                'nomor_surat' => $nomorSurat,
                'kode_surat' => $kodeSuratVal,
                'kategori_nomor' => $this->penomoranService->kategoriUntuk($kodeSuratVal),
                'nomor_urut' => $nomorUrut,
                'tahun' => $tahunVal,
                'tahun_akademik' => $this->penomoranService->tahunAkademikAktif(),
                'token_qr' => $token,
                'kode_kontrol' => $kodeKontrol,
                'hash_sha256' => $hashSha256,
                'path_berkas' => $relPath,
                'ukuran_bita' => strlen($pdfBinary),
                'mime_type' => 'application/pdf',
                'penandatangan_snapshot' => $penandatanganPayload,
                'tembusan' => [],
                'status' => $statusDokumenBaru,
                'diterbitkan_oleh' => $admin->id,
                'diterbitkan_pada' => now(),
            ]);

            // Perbarui status pengajuan: layanan TTD luar masuk Menunggu TTD Luar (Langkah 3B), selainnya langsung Diterbitkan
            $statusAwal = $locked->status->value;
            if ($butuhTtdLuar) {
                $slaHari = app(PengaturanService::class)->slaTtdLuarHari();
                $batasTtdLuar = now()->addDays($slaHari);

                $locked->status = StatusPengajuan::MenungguTtdLuar;
                $locked->langkah_saat_ini = 'kirim_persetujuan';
                $locked->batas_ttd_luar_pada = $batasTtdLuar;
                $locked->pengingat_ttd_luar_terkirim_pada = null;
                $locked->save();

                LinimasaPengajuan::create([
                    'pengajuan_id' => $locked->id,
                    'status_dari' => $statusAwal,
                    'status_ke' => StatusPengajuan::MenungguTtdLuar->value,
                    'pelaku_id' => $admin->id,
                    'peran_pelaku' => $admin->punyaPeran(PeranKode::Dekan) ? 'dekan' : 'admin_fakultas',
                    'aksi' => 'Lembar Persetujuan Ber-TTD Dekan Diterbitkan',
                    'catatan' => "Dokumen {$nomorSurat} (Kode Kontrol: {$kodeKontrol}) telah disahkan Dekan. Pemohon diminta mengunduh, melengkapi TTD/paraf pihak terkait, dan mengunggah hasil scan sebelum ".$batasTtdLuar->copy()->setTimezone('Asia/Makassar')->format('d/m/Y').'.',
                    'created_at' => now(),
                ]);
            } else {
                $locked->status = StatusPengajuan::Diterbitkan;
                $locked->langkah_saat_ini = 'dokumen_terbit';
                $locked->save();

                // Catat linimasa
                LinimasaPengajuan::create([
                    'pengajuan_id' => $locked->id,
                    'status_dari' => $statusAwal,
                    'status_ke' => StatusPengajuan::Diterbitkan->value,
                    'pelaku_id' => $admin->id,
                    'peran_pelaku' => 'admin_fakultas',
                    'aksi' => 'Dokumen Diterbitkan',
                    'catatan' => "Surat Keterangan resmi diterbitkan dengan nomor {$nomorSurat} dan kode verifikasi QR digital.",
                    'created_at' => now(),
                ]);
            }

            // Catat audit log
            AuditLog::catat(
                'terbitkan_dokumen',
                'dokumen',
                (string) $dokumen->id,
                [
                    'pengajuan_id' => $locked->id,
                    'nomor_dokumen' => $nomorSurat,
                    'token' => $token,
                    'kode_kontrol' => $kodeKontrol,
                    'status_dokumen' => $statusDokumenBaru,
                    'hash_sha256' => $hashSha256,
                ],
                $admin
            );

            // Beritahu pemohon via notifikasi lonceng
            if ($butuhTtdLuar) {
                $batasTeks = $locked->batas_ttd_luar_pada?->copy()->setTimezone('Asia/Makassar')->format('d/m/Y') ?? '-';
                $locked->user?->notify(new NotifikasiTtdLuar(
                    $locked,
                    'dokumen_siap_ttd_luar',
                    "Nomor Surat: {$nomorSurat}. Batas unggah scan: {$batasTeks}."
                ));
            } else {
                $locked->user?->notify(new DokumenDiterbitkan($dokumen));
            }

            if (! $butuhTtdLuar) {
                if (in_array($locked->layanan?->kode, ['10'], true) || $locked->layanan?->slug === 'cuti-akademik') {
                    app(CutiMahasiswaService::class)->sinkronkanDariPengajuanCuti($locked, $admin);
                }

                if (in_array($locked->layanan?->kode, ['11'], true) || $locked->layanan?->slug === 'aktif-kuliah-kembali') {
                    app(CutiMahasiswaService::class)->sinkronkanDariPengajuanAktifKembali($locked, $admin);
                }
            }

            if ($locked->layanan?->kode === '13') {
                $locked->user?->notify(new NotifikasiTurnitinMahasiswa($locked, 'terbit', $dokumen));
            }

            // Kirim tembusan resmi ke Kaprodi dan Dosen PA jika layanan status akademik (10, 11, 12)
            if (in_array($locked->layanan?->kode, ['10', '11', '12'], true)) {
                $prodiId = $locked->user?->profilMahasiswa?->prodi_id;
                $kaprodiUser = null;
                if ($prodiId) {
                    $jabatanKaprodi = JabatanDosen::where('prodi_id', $prodiId)
                        ->where('jenis', JenisJabatan::Kaprodi->value)
                        ->where(function ($sub) {
                            $sub->whereNull('berakhir')->orWhere('berakhir', '>=', now()->toDateString());
                        })
                        ->first();

                    if ($jabatanKaprodi?->dosen_id) {
                        $kaprodiUser = User::find($jabatanKaprodi->dosen_id);
                        if ($kaprodiUser) {
                            $kaprodiUser->notify(new TembusanDokumenTerbit($dokumen, 'Kaprodi'));
                        }
                    }
                }

                $relasiPa = RelasiAkademik::where('mahasiswa_id', $locked->user_id)
                    ->where('jenis', JenisRelasi::Pa->value)
                    ->where('status', StatusRelasi::Dikonfirmasi->value)
                    ->where(function ($sub) {
                        $sub->whereNull('berakhir')->orWhere('berakhir', '>=', now()->toDateString());
                    })
                    ->first();

                if ($relasiPa?->dosen_id) {
                    $dosenPaUser = User::find($relasiPa->dosen_id);
                    if ($dosenPaUser && (! $kaprodiUser || $kaprodiUser->id !== $dosenPaUser->id)) {
                        $dosenPaUser->notify(new TembusanDokumenTerbit($dokumen, 'Dosen PA'));
                    }
                }
            }

            return $dokumen;
        });
    }

    /**
     * Terbitkan Surat Persetujuan Yudisium ber-QR verifikasi PA & Ketua Program Studi serta masukkan ke berkas persyaratan.
     */
    public function terbitkanSuratPersetujuanYudisium(Pengajuan $pengajuan, ?User $kaprodiAtauAktor = null, bool $paksaCetakUlang = false): Dokumen
    {
        $pendaftaran = $pengajuan->yudisium;
        if (! $pendaftaran) {
            throw ValidationException::withMessages(['yudisium' => 'Data pendaftaran yudisium tidak ditemukan.']);
        }
        if (! $paksaCetakUlang && $pendaftaran->dokumen_persetujuan_id && $pendaftaran->dokumenPersetujuan) {
            return $pendaftaran->dokumenPersetujuan;
        }

        // Cetak ulang: batalkan form lama agar tidak bentrok UNIQUE nomor_surat dan token lama tidak lagi sah.
        Dokumen::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('status', StatusDokumen::Sah->value)
            ->where(function ($query): void {
                $query->where('kode_surat', KodeSurat::SPY->value)
                    ->orWhere('jenis_dokumen', Dokumen::JENIS_SURAT_PERSETUJUAN_YUDISIUM)
                    ->orWhere('nomor_surat', 'like', 'FORM-PERSETUJUAN-YUDISIUM%');
            })
            ->update([
                'status' => StatusDokumen::Dibatalkan->value,
                'dibatalkan_pada' => now(),
                'alasan_pembatalan' => 'Diterbitkan ulang dengan format dan QR verifikasi terbaru.',
            ]);

        $pemohon = $pengajuan->user;
        $pemohon?->loadMissing(['profilMahasiswa.prodi']);
        $dosenPa = $pendaftaran->dosenPa;
        $dosenPa?->loadMissing('profilDosen');

        $kaprodi = $kaprodiAtauAktor;
        if (! $kaprodi || ! $kaprodi->punyaJabatan(JenisJabatan::Kaprodi)) {
            $kaprodiDariProdi = app(YudisiumService::class)->cariKaprodi($pengajuan);
            $kaprodi = $kaprodiDariProdi ?? $kaprodi;
        }
        $kaprodi?->loadMissing('profilDosen');

        $waktuTerbit = now();
        $tahun = $waktuTerbit->year;
        $bulan = sprintf('%02d', $waktuTerbit->month);
        $nomorSurat = $this->penomoranService->alokasiNomorSuratPersetujuanYudisium($waktuTerbit);
        $nomorParts = explode('/', $nomorSurat);
        $nomorUrut = (int) ($nomorParts[0] ?? 1);
        $tokenQr = Str::random(32);
        $tokenQrPa = $pendaftaran->token_qr_pa ?: Str::random(32);
        $kaprodiSudahSetuju = $pendaftaran->status_kaprodi === 'Disetujui' && $pendaftaran->ttd_kaprodi_waktu !== null;
        $tokenQrKaprodi = $kaprodiSudahSetuju
            ? ($pendaftaran->token_qr_kaprodi ?: Str::random(32))
            : null;

        if ($pendaftaran->token_qr_pa !== $tokenQrPa || ($tokenQrKaprodi !== null && $pendaftaran->token_qr_kaprodi !== $tokenQrKaprodi)) {
            $pendaftaran->update([
                'token_qr_pa' => $tokenQrPa,
                'token_qr_kaprodi' => $tokenQrKaprodi,
            ]);
        }

        $qrPaBase64 = $this->renderQrCode(url('/verifikasi/'.$tokenQrPa));
        $qrKaprodiBase64 = $tokenQrKaprodi
            ? $this->renderQrCode(url('/verifikasi/'.$tokenQrKaprodi))
            : null;
        $waktuPa = $pendaftaran->ttd_pa_waktu ?? $pendaftaran->diverifikasi_pa_pada ?? now();
        $tanggalPersetujuanPa = $waktuPa->copy()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d F Y');
        $waktuKaprodi = $pendaftaran->ttd_kaprodi_waktu;
        $tanggalPersetujuanKaprodi = $waktuKaprodi
            ? $waktuKaprodi->copy()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d F Y')
            : null;
        $modeDokumen = $kaprodiSudahSetuju ? 'qr_pa_dan_qr_kaprodi' : 'qr_pa_dan_ttd_basah_kaprodi';

        $dataView = [
            'pengajuan' => $pengajuan,
            'layanan' => $pengajuan->layanan,
            'pendaftaran' => $pendaftaran->fresh(),
            'pemohon' => [
                'nama' => $pemohon?->name ?? '',
                'nim' => $pemohon?->profilMahasiswa?->nim ?? '',
                'prodi' => $pemohon?->profilMahasiswa?->prodi?->nama ?? '',
            ],
            'dosen_pa' => [
                'nama' => $dosenPa?->name ?? $pendaftaran->ttd_pa_nama ?? '',
                'nidn' => $dosenPa?->profilDosen?->nidn ?? $dosenPa?->profilDosen?->nbm ?? $pendaftaran->ttd_pa_nidn ?? '',
                'jabatan' => $pendaftaran->ttd_pa_jabatan ?? 'Dosen Pembimbing Akademik',
            ],
            'kaprodi' => [
                'nama' => $kaprodi?->name ?? $pendaftaran->ttd_kaprodi_nama ?? '',
                'nidn' => $kaprodi?->profilDosen?->nidn ?? $kaprodi?->profilDosen?->nbm ?? $pendaftaran->ttd_kaprodi_nidn ?? '',
                'jabatan' => 'Ketua Program Studi',
            ],
            'nomor_surat' => $nomorSurat,
            'token_qr' => $tokenQr,
            'token_qr_pa' => $tokenQrPa,
            'token_qr_kaprodi' => $tokenQrKaprodi,
            'url_verifikasi' => url('/verifikasi/'.$tokenQr),
            'tanggal_persetujuan_pa' => $tanggalPersetujuanPa,
            'tanggal_persetujuan_kaprodi' => $tanggalPersetujuanKaprodi,
            'qr_pa_base64' => $qrPaBase64,
            'qr_kaprodi_base64' => $qrKaprodiBase64,
            'qr_base64' => $qrPaBase64,
            'tampilkan_qr' => true,
            'tampilkan_qr_kaprodi' => $kaprodiSudahSetuju && $qrKaprodiBase64 !== null,
            'sembunyikan_ttd' => false,
            'diterbitkan_pada' => $waktuTerbit,
        ];

        $dompdf = Pdf::loadView('pdf.surat-persetujuan-yudisium', $dataView)
            ->setPaper('a4', 'portrait')
            ->setOptions(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true, 'dpi' => 96, 'defaultFont' => 'DejaVu Serif']);
        $pdfBinary = $dompdf->output();

        $namaFileAcak = 'FORM_PERSETUJUAN_YUDISIUM_'.strtoupper(Str::random(8)).'.pdf';
        $relPath = "dokumen-perizinan-yudisium/{$tahun}/{$bulan}/{$namaFileAcak}";
        Storage::disk('local')->put($relPath, $pdfBinary);

        $aktorId = $kaprodiSudahSetuju
            ? ($kaprodi?->id ?? $pendaftaran->kaprodi_id ?? $pendaftaran->dosen_pa_id ?? $pemohon?->id)
            : ($pendaftaran->dosen_pa_id ?? $kaprodiAtauAktor?->id ?? $pemohon?->id);
        $namaAsliUnduh = Dokumen::namaFileSuratPersetujuanYudisium($pengajuan);

        $dokumen = Dokumen::create([
            'uuid' => (string) Str::uuid(),
            'pengajuan_id' => $pengajuan->id,
            'jenis_dokumen' => Dokumen::JENIS_SURAT_PERSETUJUAN_YUDISIUM,
            'nomor_surat' => $nomorSurat,
            'kode_surat' => KodeSurat::SPY,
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
                'mode' => $modeDokumen,
                'pa_nama' => $pendaftaran->ttd_pa_nama ?? $dosenPa?->name,
                'pa_jabatan' => $pendaftaran->ttd_pa_jabatan ?? 'Dosen Pembimbing Akademik',
                'pa_nidn' => $pendaftaran->ttd_pa_nidn ?? $dosenPa?->profilDosen?->nidn ?? $dosenPa?->profilDosen?->nbm,
                'pa_waktu_setuju' => $waktuPa->toIso8601String(),
                'token_qr_pa' => $tokenQrPa,
                'kaprodi_nama' => $kaprodi?->name ?? $pendaftaran->ttd_kaprodi_nama,
                'kaprodi_jabatan' => 'Ketua Program Studi',
                'kaprodi_nidn' => $kaprodi?->profilDosen?->nidn ?? $kaprodi?->profilDosen?->nbm ?? $pendaftaran->ttd_kaprodi_nidn,
                'kaprodi_waktu_setuju' => $waktuKaprodi?->toIso8601String(),
                'token_qr_kaprodi' => $tokenQrKaprodi,
            ],
            'tembusan' => [],
            'status' => 'Sah',
            'diterbitkan_oleh' => $aktorId,
            'diterbitkan_pada' => $waktuTerbit,
        ]);

        $syaratSurat = app(YudisiumService::class)->persyaratanSuratPersetujuan($pengajuan->layanan);
        $berkasSlotSurat = Berkas::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->when(
                $syaratSurat !== null,
                fn ($query) => $query->where('persyaratan_id', $syaratSurat->id),
                fn ($query) => $query
                    ->where('jenis', JenisBerkas::DokumenTerbit->value)
                    ->where('metadata->otomatis_surat_persetujuan_yudisium', true)
            )
            ->orderByDesc('versi')
            ->orderByDesc('id')
            ->get();

        $berkasSebelumnya = $berkasSlotSurat->firstWhere('aktif', true) ?? $berkasSlotSurat->first();
        $versiBaru = $berkasSebelumnya instanceof Berkas ? ((int) $berkasSebelumnya->versi) + 1 : 1;

        if ($berkasSebelumnya instanceof Berkas) {
            $metadataLama = is_array($berkasSebelumnya->metadata) ? $berkasSebelumnya->metadata : [];
            $metadataLama[BerkasService::META_PERNAH_DIAJUKAN] = true;
            $berkasSebelumnya->aktif = false;
            $berkasSebelumnya->metadata = $metadataLama;
            $berkasSebelumnya->save();
        }

        $berkasBaru = Berkas::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratSurat?->id,
            'jenis' => JenisBerkas::DokumenTerbit->value,
            'nama_asli' => $namaAsliUnduh,
            'path_privat' => $relPath,
            'mime' => 'application/pdf',
            'ukuran' => strlen($pdfBinary),
            'hash_sha256' => $dokumen->hash_sha256,
            'versi' => $versiBaru,
            'aktif' => true,
            'sensitif' => false,
            'diunggah_oleh' => $aktorId,
            'metadata' => [
                'otomatis_surat_persetujuan_yudisium' => true,
                BerkasService::META_PERNAH_DIAJUKAN => true,
            ],
        ]);

        app(BerkasService::class)->pangkasKeMaksimalDuaBerkas(
            kandidat: $berkasSlotSurat,
            berkasAktifId: (int) $berkasBaru->id,
            berkasSebelumnyaId: $berkasSebelumnya instanceof Berkas ? (int) $berkasSebelumnya->id : null,
        );

        $pendaftaran->update(['dokumen_persetujuan_id' => $dokumen->id]);
        AuditLog::catat('terbitkan_surat_persetujuan_yudisium', 'pengajuan', (string) $pengajuan->id, ['dokumen_id' => $dokumen->id, 'mode' => $modeDokumen], $kaprodiAtauAktor);

        return $dokumen;
    }

    /**
     * Terbitkan Lembar Disposisi Peminjaman Ruangan secara atomik dengan QR Code 32 karakter dan DomPDF.
     * Bila render gagal, exception akan membatalkan seluruh transaksi persetujuan.
     */
    public function terbitkanDisposisiRuangan(PeminjamanRuangan $peminjaman, User $petugas, ?string $catatan = null): Dokumen
    {
        $waktuTerbit = now();
        $nomorDisposisi = $this->penomoranService->alokasiNomor(
            KodeSurat::DISP,
            $waktuTerbit,
            kategori: KategoriNomorSurat::Peminjaman
        );
        $token = Str::random(32);
        $qrBase64 = $this->renderQrCode(url('/verifikasi/'.$token));

        $dataView = $this->bangunDataViewDisposisiRuangan(
            peminjaman: $peminjaman,
            petugas: $petugas,
            nomorDisposisi: $nomorDisposisi,
            token: $token,
            qrBase64: $qrBase64,
            catatan: $catatan,
            diterbitkanPada: $waktuTerbit,
        );

        // Render PDF dengan DomPDF
        $pdfBinary = $this->muatPdf('pdf.disposisi-ruangan', $dataView)->output();

        // Simpan ke storage privat
        $tahun = $waktuTerbit->year;
        $bulan = sprintf('%02d', $waktuTerbit->month);
        $namaFileAcak = 'DISP_R_'.strtoupper(Str::random(12)).'.pdf';
        $relPath = "dokumen/{$tahun}/{$bulan}/{$namaFileAcak}";

        Storage::disk('local')->put($relPath, $pdfBinary);
        $hashSha256 = hash('sha256', $pdfBinary);

        $nomorParts = explode('/', $nomorDisposisi);
        $nomorUrut = (int) ($nomorParts[0] ?? 1);

        // Catat ke tabel dokumen
        $dokumen = Dokumen::create([
            'uuid' => (string) Str::uuid(),
            'pengajuan_id' => null,
            'jenis_dokumen' => 'disposisi_ruangan',
            'nomor_surat' => $nomorDisposisi,
            'kode_surat' => KodeSurat::DISP,
            'kategori_nomor' => KategoriNomorSurat::Peminjaman,
            'nomor_urut' => $nomorUrut,
            'tahun' => $tahun,
            'tahun_akademik' => $this->penomoranService->tahunAkademikAktif(),
            'token_qr' => $token,
            'hash_sha256' => $hashSha256,
            'path_berkas' => $relPath,
            'ukuran_bita' => strlen($pdfBinary),
            'mime_type' => 'application/pdf',
            'penandatangan_snapshot' => $dataView['penandatangan'],
            'tembusan' => [],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $petugas->id,
            'diterbitkan_pada' => $waktuTerbit,
        ]);

        return $dokumen;
    }

    /**
     * Terbitkan Lembar Disposisi Peminjaman Inventaris secara atomik dengan QR Code 32 karakter dan DomPDF.
     * Bila render gagal, exception akan membatalkan seluruh transaksi persetujuan.
     */
    public function terbitkanDisposisiInventaris(PeminjamanInventaris $peminjaman, User $petugas): Dokumen
    {
        $waktuTerbit = now();
        $nomorDisposisi = $this->penomoranService->alokasiNomor(
            KodeSurat::DISP,
            $waktuTerbit,
            kategori: KategoriNomorSurat::Peminjaman
        );
        $token = Str::random(32);
        $qrBase64 = $this->renderQrCode(url('/verifikasi/'.$token));

        $dataView = $this->bangunDataViewDisposisiInventaris(
            peminjaman: $peminjaman,
            petugas: $petugas,
            nomorDisposisi: $nomorDisposisi,
            token: $token,
            qrBase64: $qrBase64,
            diterbitkanPada: $waktuTerbit,
        );

        // Render PDF dengan DomPDF
        $pdfBinary = $this->muatPdf('pdf.disposisi-inventaris', $dataView)->output();

        // Simpan ke storage privat
        $tahun = $waktuTerbit->year;
        $bulan = sprintf('%02d', $waktuTerbit->month);
        $namaFileAcak = 'DISP_B_'.strtoupper(Str::random(12)).'.pdf';
        $relPath = "dokumen/{$tahun}/{$bulan}/{$namaFileAcak}";

        Storage::disk('local')->put($relPath, $pdfBinary);
        $hashSha256 = hash('sha256', $pdfBinary);

        $nomorParts = explode('/', $nomorDisposisi);
        $nomorUrut = (int) ($nomorParts[0] ?? 1);

        // Catat ke tabel dokumen
        $dokumen = Dokumen::create([
            'uuid' => (string) Str::uuid(),
            'pengajuan_id' => null,
            'jenis_dokumen' => 'disposisi_inventaris',
            'nomor_surat' => $nomorDisposisi,
            'kode_surat' => KodeSurat::DISP,
            'kategori_nomor' => KategoriNomorSurat::Peminjaman,
            'nomor_urut' => $nomorUrut,
            'tahun' => $tahun,
            'tahun_akademik' => $this->penomoranService->tahunAkademikAktif(),
            'token_qr' => $token,
            'hash_sha256' => $hashSha256,
            'path_berkas' => $relPath,
            'ukuran_bita' => strlen($pdfBinary),
            'mime_type' => 'application/pdf',
            'penandatangan_snapshot' => $dataView['penandatangan'],
            'tembusan' => [],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $petugas->id,
            'diterbitkan_pada' => $waktuTerbit,
        ]);

        return $dokumen;
    }

    /**
     * Verifikasi pembayaran tagihan mahasiswa & terbitkan kwitansi resmi A5 lanskap ber-QR secara atomik.
     * Menggunakan kode surat PA (Praktikum) dan SR (Skripsi) pada satu deret urutan kategori Keuangan.
     */
    public function terbitkanKwitansiTagihan(
        TagihanMahasiswa $tagihanMahasiswa,
        User $admin,
        ?Dokumen $dokumenDiganti = null,
    ): Dokumen {
        if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin])) {
            abort(403, 'Hanya Admin Fakultas atau Super Admin yang berwenang menerbitkan kwitansi tagihan.');
        }

        return DB::transaction(function () use ($tagihanMahasiswa, $admin, $dokumenDiganti): Dokumen {
            /** @var TagihanMahasiswa $locked */
            $locked = TagihanMahasiswa::with([
                'tagihan.periode',
                'tagihanProdi.prodi',
                'user.profilMahasiswa.prodi',
                'dokumen',
            ])->where('id', $tagihanMahasiswa->id)->lockForUpdate()->firstOrFail();

            if ($locked->dokumen && $locked->dokumen->isSah()) {
                return $locked->dokumen;
            }

            if ($locked->status !== StatusTagihanMahasiswa::MenungguVerifikasi) {
                throw ValidationException::withMessages([
                    'status' => 'Pembayaran hanya dapat diverifikasi dan diterbitkan kwitansi jika berstatus Menunggu Verifikasi.',
                ]);
            }

            $waktuTerbit = now('Asia/Makassar');
            $kategori = $locked->tagihan?->kategori ?? KategoriTagihan::Praktikum;
            $kodeSurat = $kategori->kodeSurat();

            $nomorKwitansi = $this->penomoranService->alokasiNomor(
                $kodeSurat,
                $waktuTerbit,
                kategori: KategoriNomorSurat::Keuangan,
            );

            $token = Str::random(32);
            $qrBase64 = $this->renderQrCode(url('/verifikasi/'.$token));

            $dataView = $this->bangunDataViewKwitansiTagihan(
                tagihanMahasiswa: $locked,
                admin: $admin,
                nomorKwitansi: $nomorKwitansi,
                token: $token,
                qrBase64: $qrBase64,
                diterbitkanPada: $waktuTerbit,
            );

            $pdfBinary = $this->muatPdfA5Lanskap('pdf.kwitansi-tagihan', $dataView)->output();

            $tahun = $waktuTerbit->year;
            $bulan = sprintf('%02d', $waktuTerbit->month);
            $namaFileAcak = 'KW_'.$kodeSurat->value.'_'.strtoupper(Str::random(12)).'.pdf';
            $relPath = "dokumen/{$tahun}/{$bulan}/{$namaFileAcak}";

            Storage::disk('local')->put($relPath, $pdfBinary);
            $hashSha256 = hash('sha256', $pdfBinary);

            $nomorParts = explode('/', $nomorKwitansi);
            $nomorUrut = (int) ($nomorParts[0] ?? 1);

            $dokumen = Dokumen::create([
                'uuid' => (string) Str::uuid(),
                'pengajuan_id' => null,
                'jenis_dokumen' => 'kwitansi_tagihan',
                'nomor_surat' => $nomorKwitansi,
                'kode_surat' => $kodeSurat,
                'kategori_nomor' => KategoriNomorSurat::Keuangan,
                'nomor_urut' => $nomorUrut,
                'tahun' => $tahun,
                'tahun_akademik' => $this->penomoranService->tahunAkademikAktif(),
                'token_qr' => $token,
                'hash_sha256' => $hashSha256,
                'path_berkas' => $relPath,
                'ukuran_bita' => strlen($pdfBinary),
                'mime_type' => 'application/pdf',
                'penandatangan_snapshot' => $dataView['penandatangan'],
                'tembusan' => [],
                'status' => StatusDokumen::Sah,
                'diterbitkan_oleh' => $admin->id,
                'diterbitkan_pada' => $waktuTerbit,
                'menggantikan_dokumen_id' => $dokumenDiganti?->id,
            ]);

            if ($dokumenDiganti) {
                $dokumenDiganti->update(['dokumen_pengganti_id' => $dokumen->id]);
            }

            $locked->update([
                'status' => StatusTagihanMahasiswa::Lunas,
                'diverifikasi_oleh' => $admin->id,
                'diverifikasi_pada' => $waktuTerbit,
                'catatan_verifikasi' => null,
                'dokumen_id' => $dokumen->id,
            ]);

            RiwayatTagihanMahasiswa::create([
                'tagihan_mahasiswa_id' => $locked->id,
                'status_dari' => StatusTagihanMahasiswa::MenungguVerifikasi->value,
                'status_ke' => StatusTagihanMahasiswa::Lunas->value,
                'catatan' => "Pembayaran diverifikasi. Kwitansi {$nomorKwitansi} diterbitkan.",
                'dilakukan_oleh' => $admin->id,
                'created_at' => $waktuTerbit,
            ]);

            AuditLog::catat(
                aksi: 'terbitkan_kwitansi_tagihan',
                objekTipe: 'tagihan_mahasiswa',
                objekId: (string) $locked->id,
                data: [
                    'dokumen_id' => $dokumen->id,
                    'nomor_surat' => $nomorKwitansi,
                    'kode_surat' => $kodeSurat->value,
                    'nominal_total' => $locked->nominal_total,
                    'hash_sha256' => $hashSha256,
                ],
                pelaku: $admin
            );

            $freshTm = $locked->fresh(['tagihan', 'user']);

            DB::afterCommit(function () use ($freshTm, $nomorKwitansi): void {
                if ($freshTm->user) {
                    $freshTm->user->notify(new KwitansiTagihanDiterbitkan($freshTm, $nomorKwitansi));
                }
            });

            return $dokumen;
        });
    }

    /**
     * Terbitkan kwitansi pembayaran resmi A5 lanskap ber-QR secara otomatis untuk pengajuan layanan berbayar
     * (Cuti Akademik, Ujian Remedial, Yudisium, dan layanan berbayar lainnya) pada deret penomoran Keuangan.
     */
    public function terbitkanKwitansiLayanan(
        Pengajuan $pengajuan,
        User $admin,
        ?Dokumen $dokumenDiganti = null,
    ): Dokumen {
        if (! $admin->punyaPeran([
            PeranKode::AdminFakultas,
            PeranKode::SuperAdmin,
            PeranKode::Dekan,
            PeranKode::WakilDekan,
        ])) {
            abort(403, 'Anda tidak berwenang menerbitkan kwitansi pembayaran layanan.');
        }

        return DB::transaction(function () use ($pengajuan, $admin, $dokumenDiganti): Dokumen {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::with([
                'layanan',
                'user.profilMahasiswa.prodi',
                'dokumenKwitansi',
            ])->where('id', $pengajuan->id)->lockForUpdate()->firstOrFail();

            if ($dokumenDiganti === null && $locked->dokumenKwitansi && $locked->dokumenKwitansi->isSah()) {
                return $locked->dokumenKwitansi;
            }

            $pembayaranService = app(PembayaranLayananService::class);
            $nominal = $pembayaranService->nominalPembayaran($locked);
            if ($nominal <= 0) {
                throw ValidationException::withMessages([
                    'nominal_bayar' => 'Kwitansi layanan hanya dapat diterbitkan jika nominal pembayaran lebih dari Rp 0.',
                ]);
            }

            $waktuTerbit = now('Asia/Makassar');
            $kodeSurat = $pembayaranService->kodeSuratKwitansi($locked);

            $nomorKwitansi = $this->penomoranService->alokasiNomor(
                $kodeSurat,
                $waktuTerbit,
                kategori: KategoriNomorSurat::Keuangan,
            );

            $token = Str::random(32);
            $qrBase64 = $this->renderQrCode(url('/verifikasi/'.$token));

            $dataView = $this->bangunDataViewKwitansiLayanan(
                pengajuan: $locked,
                admin: $admin,
                nomorKwitansi: $nomorKwitansi,
                token: $token,
                qrBase64: $qrBase64,
                nominalOverride: $nominal,
                diterbitkanPada: $waktuTerbit,
            );

            $pdfBinary = $this->muatPdfA5Lanskap('pdf.kwitansi-tagihan', $dataView)->output();

            $tahun = $waktuTerbit->year;
            $bulan = sprintf('%02d', $waktuTerbit->month);
            $namaFileAcak = 'KWL_'.$kodeSurat->value.'_'.strtoupper(Str::random(12)).'.pdf';
            $relPath = "dokumen/{$tahun}/{$bulan}/{$namaFileAcak}";

            Storage::disk('local')->put($relPath, $pdfBinary);
            $hashSha256 = hash('sha256', $pdfBinary);

            $nomorParts = explode('/', $nomorKwitansi);
            $nomorUrut = (int) ($nomorParts[0] ?? 1);

            $dokumen = Dokumen::create([
                'uuid' => (string) Str::uuid(),
                'pengajuan_id' => $locked->id,
                'jenis_dokumen' => Dokumen::JENIS_KWITANSI_LAYANAN,
                'nomor_surat' => $nomorKwitansi,
                'kode_surat' => $kodeSurat,
                'kategori_nomor' => KategoriNomorSurat::Keuangan,
                'nomor_urut' => $nomorUrut,
                'tahun' => $tahun,
                'tahun_akademik' => $this->penomoranService->tahunAkademikAktif(),
                'token_qr' => $token,
                'hash_sha256' => $hashSha256,
                'path_berkas' => $relPath,
                'ukuran_bita' => strlen($pdfBinary),
                'mime_type' => 'application/pdf',
                'penandatangan_snapshot' => $dataView['penandatangan'],
                'tembusan' => [],
                'status' => StatusDokumen::Sah,
                'diterbitkan_oleh' => $admin->id,
                'diterbitkan_pada' => $waktuTerbit,
                'menggantikan_dokumen_id' => $dokumenDiganti?->id,
            ]);

            if ($dokumenDiganti) {
                $dokumenDiganti->update(['dokumen_pengganti_id' => $dokumen->id]);
            }

            $locked->forceFill([
                'dokumen_kwitansi_id' => $dokumen->id,
            ])->save();

            $sumberDana = $pembayaranService->labelSumberDana($locked);

            AuditLog::catat(
                aksi: 'terbitkan_kwitansi_layanan',
                objekTipe: 'pengajuan',
                objekId: (string) $locked->id,
                data: [
                    'dokumen_id' => $dokumen->id,
                    'nomor_surat' => $nomorKwitansi,
                    'kode_surat' => $kodeSurat->value,
                    'sumber_dana' => $sumberDana,
                    'nominal_total' => $nominal,
                    'hash_sha256' => $hashSha256,
                ],
                pelaku: $admin
            );

            $freshPengajuan = $locked->fresh(['layanan', 'user']);

            DB::afterCommit(function () use ($freshPengajuan, $nomorKwitansi, $sumberDana, $nominal): void {
                if ($freshPengajuan?->user) {
                    $freshPengajuan->user->notify(new KwitansiLayananDiterbitkan(
                        pengajuan: $freshPengajuan,
                        nomorSurat: $nomorKwitansi,
                        sumberDana: $sumberDana,
                        nominal: $nominal,
                    ));
                }
            });

            return $dokumen;
        });
    }

    /**
     * Susun data tampilan PDF A5 lanskap untuk kwitansi pembayaran layanan administrasi.
     *
     * @return array<string, mixed>
     */
    protected function bangunDataViewKwitansiLayanan(
        Pengajuan $pengajuan,
        ?User $admin,
        string $nomorKwitansi,
        string $token,
        string $qrBase64,
        ?int $nominalOverride = null,
        ?CarbonInterface $diterbitkanPada = null,
    ): array {
        $pengajuan->loadMissing(['layanan', 'user.profilMahasiswa.prodi']);

        $pengaturan = app(PengaturanService::class);
        $pembayaranService = app(PembayaranLayananService::class);
        $waktuTerbit = ($diterbitkanPada ?? now('Asia/Makassar'))->copy()->timezone('Asia/Makassar');
        $namaFakultas = $this->namaFakultas();
        $snapshotPemohon = is_array($pengajuan->snapshot_data['pemohon'] ?? null)
            ? $pengajuan->snapshot_data['pemohon']
            : [];

        $namaMahasiswa = trim((string) ($snapshotPemohon['nama'] ?? $pengajuan->user?->nama ?? $pengajuan->user?->name ?? 'Mahasiswa'));
        $nim = trim((string) ($snapshotPemohon['nim'] ?? $pengajuan->user?->profilMahasiswa?->nim ?? '-')) ?: '-';
        $prodiNama = trim((string) ($snapshotPemohon['prodi'] ?? $pengajuan->user?->profilMahasiswa?->prodi?->nama ?? $namaFakultas)) ?: $namaFakultas;

        $sumberDana = $pembayaranService->labelSumberDana($pengajuan);
        $nominal = $nominalOverride !== null && $nominalOverride > 0
            ? $nominalOverride
            : $pembayaranService->nominalPembayaran($pengajuan);

        $totalSks = $pembayaranService->totalSksRemedial($pengajuan);
        $detailTambahan = ($pengajuan->adalahLayananRemedial() && $totalSks > 0)
            ? " ({$totalSks} SKS)"
            : '';
        $tiket = $pengajuan->nomor_tiket ? " — Tiket {$pengajuan->nomor_tiket}" : '';
        $untukPembayaran = trim("Pembayaran {$sumberDana}{$detailTambahan}{$tiket}");

        $alamatKampus = trim((string) $pengaturan->get('kontak_alamat', 'Jalan Raya Olat Maras Batu Alang, Sumbawa Besar - NTB 84371'));
        $emailTu = trim((string) $pengaturan->get('kontak_email_tu', 'frs@uts.ac.id'));
        $teleponTu = $this->normalisasiService->formatWhatsAppCetak((string) $pengaturan->get('kontak_whatsapp_tu', '081353840363'));

        $jabatanPenandatangan = 'Admin Fakultas';
        if ($admin?->punyaPeran(PeranKode::Dekan)) {
            $jabatanPenandatangan = 'Dekan';
        } elseif ($admin?->punyaPeran(PeranKode::WakilDekan)) {
            $jabatanPenandatangan = 'Wakil Dekan';
        } elseif ($admin?->punyaPeran(PeranKode::SuperAdmin) && ! $admin->punyaPeran(PeranKode::AdminFakultas)) {
            $jabatanPenandatangan = 'Super Admin';
        }

        return [
            'nama_fakultas' => $namaFakultas,
            'judul_dokumen' => "Kwitansi {$nomorKwitansi}",
            'nomor_surat' => $nomorKwitansi,
            'token_verifikasi' => $token,
            'qr_base64' => $qrBase64,
            'logo_data_uri' => $this->dataUriLogoFakultas(),
            'alamat_kampus' => $alamatKampus,
            'email_tu' => $emailTu,
            'telepon_tu' => $teleponTu,
            'nim' => $nim,
            'nama_mahasiswa' => $namaMahasiswa,
            'prodi_nama' => $prodiNama,
            'kategori_label' => $sumberDana,
            'untuk_pembayaran' => $untukPembayaran,
            'nominal_total' => $nominal,
            'nominal_formatted' => 'Rp '.number_format($nominal, 0, ',', '.'),
            'terbilang' => $this->normalisasiService->formatTerbilang($nominal),
            'tanggal_terbit' => $this->normalisasiService->formatTanggalPanjang($waktuTerbit),
            'diterbitkan_pada' => $waktuTerbit,
            'penandatangan' => [
                'nama' => $admin?->nama ?? $admin?->name ?? 'Admin Fakultas',
                'jabatan' => $jabatanPenandatangan,
                'penerima_tetap' => $namaFakultas,
                'user_id' => $admin?->id,
                'sumber_dana' => $sumberDana,
                'untuk_pembayaran' => $untukPembayaran,
                'nominal_total' => $nominal,
                'nomor_tiket' => $pengajuan->nomor_tiket,
            ],
        ];
    }

    /**
     * Susun data tampilan PDF A5 lanskap untuk kwitansi pembayaran tagihan.
     *
     * @return array<string, mixed>
     */
    protected function bangunDataViewKwitansiTagihan(
        TagihanMahasiswa $tagihanMahasiswa,
        ?User $admin,
        string $nomorKwitansi,
        string $token,
        string $qrBase64,
        ?CarbonInterface $diterbitkanPada = null,
    ): array {
        $tagihanMahasiswa->loadMissing(['tagihan.periode', 'tagihanProdi.prodi', 'user.profilMahasiswa.prodi']);

        $pengaturan = app(PengaturanService::class);
        $waktuTerbit = ($diterbitkanPada ?? now('Asia/Makassar'))->copy()->timezone('Asia/Makassar');
        $kategori = $tagihanMahasiswa->tagihan?->kategori ?? KategoriTagihan::Praktikum;
        $namaFakultas = $this->namaFakultas();
        $prodiNama = $tagihanMahasiswa->tagihanProdi?->prodi?->nama
            ?? $tagihanMahasiswa->user?->profilMahasiswa?->prodi?->nama
            ?? $namaFakultas;
        $daftarItem = $tagihanMahasiswa->ringkasanItemTeks();
        $judulTagihan = $tagihanMahasiswa->tagihan?->judul ?? 'Tagihan Fakultas';

        $untukPembayaran = match ($kategori) {
            KategoriTagihan::Praktikum => trim("Praktikum {$prodiNama}".($daftarItem !== '' ? " - {$daftarItem}" : '')." ({$judulTagihan})"),
            KategoriTagihan::Cuti => trim("Biaya Registrasi Cuti Akademik - {$prodiNama}".($daftarItem !== '' ? " ({$daftarItem})" : '')." — {$judulTagihan}"),
            default => trim("Pembayaran Skripsi - {$prodiNama} ({$judulTagihan})"),
        };

        $nominal = (int) $tagihanMahasiswa->nominal_total;
        $namaMahasiswa = $tagihanMahasiswa->user?->nama ?? $tagihanMahasiswa->user?->name ?? 'Mahasiswa';
        $nim = $tagihanMahasiswa->user?->profilMahasiswa?->nim ?? '-';
        $alamatKampus = trim((string) $pengaturan->get('kontak_alamat', 'Jalan Raya Olat Maras Batu Alang, Sumbawa Besar - NTB 84371'));
        $emailTu = trim((string) $pengaturan->get('kontak_email_tu', 'frs@uts.ac.id'));
        $teleponTu = $this->normalisasiService->formatWhatsAppCetak((string) $pengaturan->get('kontak_whatsapp_tu', '081353840363'));

        return [
            'nama_fakultas' => $namaFakultas,
            'judul_dokumen' => "Kwitansi {$nomorKwitansi}",
            'nomor_surat' => $nomorKwitansi,
            'token_verifikasi' => $token,
            'qr_base64' => $qrBase64,
            'logo_data_uri' => $this->dataUriLogoFakultas(),
            'alamat_kampus' => $alamatKampus,
            'email_tu' => $emailTu,
            'telepon_tu' => $teleponTu,
            'nim' => $nim,
            'nama_mahasiswa' => $namaMahasiswa,
            'prodi_nama' => $prodiNama,
            'kategori_label' => $kategori->label(),
            'untuk_pembayaran' => $untukPembayaran,
            'nominal_total' => $nominal,
            'nominal_formatted' => 'Rp '.number_format($nominal, 0, ',', '.'),
            'terbilang' => $this->normalisasiService->formatTerbilang($nominal),
            'tanggal_terbit' => $this->normalisasiService->formatTanggalPanjang($waktuTerbit),
            'diterbitkan_pada' => $waktuTerbit,
            'penandatangan' => [
                'nama' => $admin?->nama ?? $admin?->name ?? 'Admin Fakultas',
                'jabatan' => 'Admin Fakultas',
                'penerima_tetap' => $namaFakultas,
                'user_id' => $admin?->id,
            ],
        ];
    }

    /**
     * Encode logo resmi Fakultas Rekayasa Sistem menjadi Data URI dengan deteksi MIME asli.
     */
    protected function dataUriLogoFakultas(): string
    {
        $path = public_path('images/logo fakultas .jpg');
        if (! is_file($path)) {
            $path = public_path('images/logo.jpg');
        }
        if (! is_file($path)) {
            return '';
        }

        $bin = @file_get_contents($path);
        if ($bin === false || $bin === '') {
            return '';
        }

        $info = @getimagesize($path);
        $mime = is_array($info) && ! empty($info['mime']) ? $info['mime'] : 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($bin);
    }

    /**
     * Susun data tampilan PDF untuk Lembar Disposisi Peminjaman Ruangan.
     *
     * @param  array<string, mixed>|null  $penandatanganOverride
     * @return array<string, mixed>
     */
    protected function bangunDataViewDisposisiRuangan(
        PeminjamanRuangan $peminjaman,
        User $petugas,
        string $nomorDisposisi,
        string $token,
        string $qrBase64,
        ?string $catatan = null,
        ?array $penandatanganOverride = null,
        ?CarbonInterface $diterbitkanPada = null,
    ): array {
        $peminjaman->loadMissing(['ruangan', 'user.profilMahasiswa.prodi', 'user.profilDosen.prodi']);

        $pemohonUser = $peminjaman->user;
        $profilMhs = $pemohonUser?->profilMahasiswa;
        $profilDosen = $pemohonUser?->profilDosen;

        $namaFakultas = $this->namaFakultas();
        $isMhs = (bool) $profilMhs;
        $identitas = $isMhs ? ($profilMhs->nim ?? '-') : ($profilDosen?->nidn ?? '-');
        $jenisIdentitas = $isMhs ? 'NIM' : 'NIDN';
        $prodi = $isMhs ? ($profilMhs->prodi?->nama ?? $namaFakultas) : ($profilDosen?->prodi?->nama ?? $namaFakultas);
        $kontak = $profilMhs?->no_hp ?? $profilDosen?->no_hp ?? $profilDosen?->no_wa ?? '-';

        $dataPemohon = [
            'nama' => $pemohonUser?->name ?? 'Pemohon FRS',
            'identitas' => $identitas,
            'jenis_identitas' => $jenisIdentitas,
            'prodi' => $prodi,
            'kategori' => $peminjaman->kategori ?? 'pribadi',
            'nama_organisasi' => $peminjaman->nama_organisasi,
            'kontak' => $kontak,
        ];

        $penandatangan = $penandatanganOverride ?: $this->bangunSnapshotPenandatangan($petugas, $peminjaman->ruangan?->nama);
        $waktuTerbit = $diterbitkanPada ?? now();

        return [
            'nama_fakultas' => $namaFakultas,
            'judul_dokumen' => 'Lembar Disposisi Peminjaman Ruangan',
            'nomor_surat' => $nomorDisposisi,
            'nomor_peminjaman' => $peminjaman->nomor_peminjaman,
            'pemohon' => $dataPemohon,
            'ruangan' => [
                'nama' => $peminjaman->ruangan?->nama ?? 'Ruangan FRS',
            ],
            'tanggal_pakai' => $peminjaman->labelRentang(),
            'jam_mulai' => substr((string) $peminjaman->jam_mulai, 0, 5),
            'jam_selesai' => substr((string) $peminjaman->jam_selesai, 0, 5),
            'durasi_menit' => $peminjaman->durasi_menit,
            'label_durasi' => $peminjaman->labelDurasi(),
            'keperluan' => $peminjaman->keperluan,
            'jumlah_peserta' => $peminjaman->jumlah_peserta,
            'catatan' => $catatan ?? $peminjaman->catatan_admin,
            'penandatangan' => $penandatangan,
            'tanggal_terbit' => $this->normalisasiService->formatTanggalPanjang($waktuTerbit),
            'diterbitkan_pada' => $waktuTerbit,
            'qr_base64' => $qrBase64,
            'token_verifikasi' => $token,
            'isPratinjau' => false,
        ];
    }

    /**
     * Susun data tampilan PDF untuk Lembar Disposisi Peminjaman Inventaris.
     *
     * @param  array<string, mixed>|null  $penandatanganOverride
     * @return array<string, mixed>
     */
    protected function bangunDataViewDisposisiInventaris(
        PeminjamanInventaris $peminjaman,
        User $petugas,
        string $nomorDisposisi,
        string $token,
        string $qrBase64,
        ?array $penandatanganOverride = null,
        ?CarbonInterface $diterbitkanPada = null,
    ): array {
        $peminjaman->loadMissing([
            'details.inventaris.ruangan',
            'details.kelengkapan',
            'user.profilMahasiswa.prodi',
            'user.profilDosen.prodi',
        ]);

        $pemohonUser = $peminjaman->user;
        $profilMhs = $pemohonUser?->profilMahasiswa;
        $profilDosen = $pemohonUser?->profilDosen;

        $namaFakultas = $this->namaFakultas();
        $isMhs = (bool) $profilMhs;
        $identitas = $isMhs ? ($profilMhs->nim ?? '-') : ($profilDosen?->nidn ?? '-');
        $jenisIdentitas = $isMhs ? 'NIM' : 'NIDN';
        $prodi = $isMhs ? ($profilMhs->prodi?->nama ?? $namaFakultas) : ($profilDosen?->prodi?->nama ?? $namaFakultas);
        $kontak = $profilMhs?->no_hp ?? $profilDosen?->no_hp ?? $profilDosen?->no_wa ?? '-';

        $dataPemohon = [
            'nama' => $pemohonUser?->name ?? 'Pemohon FRS',
            'identitas' => $identitas,
            'jenis_identitas' => $jenisIdentitas,
            'prodi' => $prodi,
            'kategori' => $peminjaman->nama_organisasi ? 'ormawa' : 'pribadi',
            'nama_organisasi' => $peminjaman->nama_organisasi,
            'kontak' => $kontak,
        ];

        $items = $peminjaman->details->map(function ($detail) {
            return [
                'kode_barang' => $detail->inventaris?->kode ?? $detail->inventaris?->kode_barang ?? '-',
                'nama_barang' => $detail->inventaris?->nama ?? 'Barang Inventaris',
                'ruangan' => $detail->inventaris?->ruangan?->nama ?? 'Laboratorium',
                'jumlah' => $detail->jumlah_pinjam,
                'kondisi_awal' => $detail->kondisi_awal ?? 'Baik, layak',
                'kelengkapan' => $detail->kelengkapan
                    ->map(fn ($k) => $k->nama.($k->jumlah > 1 ? ' ('.$k->jumlah.')' : ''))
                    ->all(),
            ];
        })->all();

        $penandatangan = $penandatanganOverride ?: $this->bangunSnapshotPenandatangan($petugas, 'Laboratorium Sarpras FRS');
        $waktuTerbit = $diterbitkanPada ?? now();

        return [
            'judul_dokumen' => 'Lembar Disposisi Peminjaman Inventaris/Sarpras',
            'nomor_surat' => $nomorDisposisi,
            'nomor_peminjaman' => $peminjaman->nomor_peminjaman,
            'pemohon' => $dataPemohon,
            'tanggal_pinjam' => $peminjaman->tanggal_pinjam ? $peminjaman->tanggal_pinjam->format('d/m/Y') : '-',
            'rencana_kembali' => $peminjaman->rencana_kembali ? $peminjaman->rencana_kembali->format('d/m/Y') : '-',
            'keperluan' => $peminjaman->keperluan,
            'items' => $items,
            'penandatangan' => $penandatangan,
            'tanggal_terbit' => $this->normalisasiService->formatTanggalPanjang($waktuTerbit),
            'diterbitkan_pada' => $waktuTerbit,
            'qr_base64' => $qrBase64,
            'token_verifikasi' => $token,
            'isPratinjau' => false,
        ];
    }

    /**
     * Susun snapshot data pejabat penandatangan disposisi.
     * Baris jabatan di atas QR selalu Dekan; keterangan pelaku (Admin/Kalab) diletakkan di bawah.
     */
    protected function bangunSnapshotPenandatangan(User $petugas, ?string $namaFasilitas = null): array
    {
        $petugas->load(['profilDosen', 'jabatanAktif.prodi']);
        $namaFakultas = $this->namaFakultas();

        // Jika petugas menandatangani sebagai Admin Fakultas / Super Admin
        if ($petugas->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin])) {
            $nidn = $petugas->profilDosen?->nidn;
            $nip = $petugas->profilDosen?->nip;

            return [
                'nama' => $petugas->name,
                'nip' => $nip,
                'nidn' => $nidn,
                'jabatan' => "Dekan {$namaFakultas}",
                'keterangan_an' => "a.n. Dekan {$namaFakultas} oleh Admin Fakultas",
            ];
        }

        // Jika petugas adalah Kepala Lab
        $jabatanKalab = $petugas->jabatanAktif()
            ->where('jenis', JenisJabatan::KepalaLab)
            ->first();

        $namaLab = $jabatanKalab?->prodi?->nama
            ? "Kepala Laboratorium {$jabatanKalab->prodi->nama}"
            : ($namaFasilitas ? "Kepala {$namaFasilitas}" : 'Kepala Laboratorium FRS');

        return [
            'nama' => $petugas->name,
            'nip' => $petugas->profilDosen?->nip,
            'nidn' => $petugas->profilDosen?->nidn,
            'jabatan' => "Dekan {$namaFakultas}",
            'keterangan_an' => "a.n. Dekan {$namaFakultas} oleh {$namaLab}",
        ];
    }

    /**
     * Batalkan dokumen resmi yang telah diterbitkan (khusus Admin Fakultas, Dekan, atau Super Admin).
     * Dokumen lama tetap berstatus Dibatalkan secara permanen (QR tidak sah), sedangkan permohonan
     * dikembalikan sebagai Perlu Revisi agar pemohon wajib memperbaiki dan mengirim ulang revisi
     * sebelum dapat diterbitkan dokumen baru. Tidak ada penolakan permanen pada pembatalan dokumen.
     */
    public function batalkanDokumen(Dokumen $dokumen, string $alasan, User $pejabat): Dokumen
    {
        if (! $pejabat->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin])) {
            abort(403, 'Hanya Admin Fakultas, Dekan, atau Super Admin yang memiliki kewenangan membatalkan dokumen resmi.');
        }

        if (trim($alasan) === '') {
            throw ValidationException::withMessages([
                'alasan_pembatalan' => 'Alasan pembatalan dokumen wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($dokumen, $alasan, $pejabat) {
            /** @var Dokumen $lockedDokumen */
            $lockedDokumen = Dokumen::with([
                'pengajuan.user',
                'peminjamanRuangan.user',
                'peminjamanInventaris.details.inventaris',
                'peminjamanInventaris.user',
            ])->where('id', $dokumen->id)->lockForUpdate()->firstOrFail();

            if (! $lockedDokumen->isAktifAtauMenungguPengesahanLuar()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya dokumen berstatus Sah atau Menunggu Pengesahan Luar yang dapat dibatalkan.',
                ]);
            }

            if ($lockedDokumen->isSuratPersetujuanYudisium()) {
                throw ValidationException::withMessages([
                    'dokumen' => 'Surat Persetujuan Yudisium merupakan formulir prasyarat PA dan Kaprodi. Gunakan menu Verifikasi Yudisium jika perlu revisi.',
                ]);
            }

            $lockedDokumen->status = StatusDokumen::Dibatalkan;
            $lockedDokumen->dibatalkan_oleh = $pejabat->id;
            $lockedDokumen->dibatalkan_pada = now();
            $lockedDokumen->alasan_pembatalan = $alasan;
            $lockedDokumen->save();

            // 0. Dokumen Kwitansi Pembayaran Layanan -> lepas tautan kwitansi tanpa mencabut surat dinas utama (SKL/FCA)
            if ($lockedDokumen->isKwitansiLayanan()) {
                $pengajuan = $lockedDokumen->pengajuan;
                if ($pengajuan) {
                    if ((int) $pengajuan->dokumen_kwitansi_id === (int) $lockedDokumen->id) {
                        $pengajuan->forceFill(['dokumen_kwitansi_id' => null])->save();
                    }

                    $peranPelaku = $pejabat->punyaPeran(PeranKode::AdminFakultas)
                        ? 'admin_fakultas'
                        : ($pejabat->punyaPeran(PeranKode::SuperAdmin) ? 'super_admin' : 'dekan');

                    LinimasaPengajuan::create([
                        'pengajuan_id' => $pengajuan->id,
                        'status_dari' => $pengajuan->status->value,
                        'status_ke' => $pengajuan->status->value,
                        'pelaku_id' => $pejabat->id,
                        'peran_pelaku' => $peranPelaku,
                        'aksi' => 'Kwitansi Pembayaran Dibatalkan',
                        'catatan' => "Kwitansi {$lockedDokumen->nomor_surat} dibatalkan oleh {$pejabat->name}. Alasan: {$alasan}.",
                        'created_at' => now(),
                    ]);

                    $statusBayar = app(PembayaranLayananService::class)->temukanStatusSyaratBayar($pengajuan);
                    if ($statusBayar && ! $pengajuan->dokumenSah()->exists()) {
                        $statusBayar->update([
                            'status' => StatusPersyaratan::Menunggu,
                            'diverifikasi_oleh' => null,
                            'diverifikasi_pada' => null,
                        ]);
                    }

                    $pengajuan->user?->notify(new DokumenDibatalkan($lockedDokumen, $alasan));
                }
            }
            // 1. Dokumen Pengajuan Layanan M3/M5/M6/M7 -> kembalikan sebagai Perlu Revisi
            elseif ($lockedDokumen->pengajuan_id) {
                // Kunci berkas fisik lama agar tidak dapat diunduh pemohon
                Berkas::where('pengajuan_id', $lockedDokumen->pengajuan_id)
                    ->where('jenis', JenisBerkas::DokumenTerbit->value)
                    ->update(['aktif' => false]);

                $pengajuan = $lockedDokumen->pengajuan;
                if ($pengajuan) {
                    $statusLama = $pengajuan->status->value;
                    $peranPelaku = $pejabat->punyaPeran(PeranKode::AdminFakultas)
                        ? 'admin_fakultas'
                        : ($pejabat->punyaPeran(PeranKode::SuperAdmin) ? 'super_admin' : 'dekan');

                    $alasanRevisi = "Dokumen nomor {$lockedDokumen->nomor_surat} dibatalkan oleh {$pejabat->name}. Silakan perbaiki data/berkas yang diperlukan dan kirim ulang revisi. Alasan: {$alasan}";

                    $pengajuan->status = StatusPengajuan::PerluRevisi;
                    $pengajuan->langkah_saat_ini = 'verifikasi_admin';
                    $pengajuan->alasan_penolakan = $alasanRevisi;
                    $pengajuan->diproses_oleh = null;
                    $pengajuan->diproses_pada = null;
                    $pengajuan->disetujui_oleh = null;
                    $pengajuan->disetujui_pada = null;
                    $pengajuan->save();

                    app(BerkasService::class)->tandaiBerkasPengajuanDikembalikan($pengajuan);

                    LinimasaPengajuan::create([
                        'pengajuan_id' => $pengajuan->id,
                        'status_dari' => $statusLama,
                        'status_ke' => StatusPengajuan::PerluRevisi->value,
                        'pelaku_id' => $pejabat->id,
                        'peran_pelaku' => $peranPelaku,
                        'aksi' => 'Dokumen Dibatalkan (Perlu Revisi)',
                        'catatan' => $alasanRevisi,
                        'created_at' => now(),
                    ]);

                    // Notifikasi ke pemohon: pemberitahuan pencabutan + perintah revisi
                    $pengajuan->user?->notify(new DokumenDibatalkan($lockedDokumen, $alasan));
                    $pengajuan->user?->notify(new PerluRevisi($pengajuan, $alasanRevisi));
                }
            }

            // 2. Dokumen Disposisi Peminjaman Ruangan M4 -> kembali ke antrean (Diajukan)
            if ($lockedDokumen->peminjamanRuangan) {
                $peminjamanR = $lockedDokumen->peminjamanRuangan;
                $statusLama = $peminjamanR->status instanceof StatusPeminjamanRuangan ? $peminjamanR->status->value : (string) $peminjamanR->status;

                if ($peminjamanR->status === StatusPeminjamanRuangan::Disetujui) {
                    $peminjamanR->update([
                        'status' => StatusPeminjamanRuangan::Diajukan,
                        'disetujui_oleh' => null,
                        'disetujui_pada' => null,
                        'dokumen_id' => null,
                    ]);

                    RiwayatPeminjaman::catat(
                        jenis: 'ruangan',
                        peminjamanId: $peminjamanR->id,
                        dari: $statusLama,
                        ke: StatusPeminjamanRuangan::Diajukan->value,
                        pelaku: $pejabat,
                        catatan: "Dokumen lembar disposisi nomor {$lockedDokumen->nomor_surat} dicabut dan permohonan dikembalikan ke antrean verifikasi untuk diperbaiki serta diterbitkan ulang. Alasan: {$alasan}"
                    );
                } else {
                    // Barang/perizinan sudah dalam sirkulasi: dokumen dicabut tanpa mengubah status peminjaman
                    RiwayatPeminjaman::catat(
                        jenis: 'ruangan',
                        peminjamanId: $peminjamanR->id,
                        dari: $statusLama,
                        ke: $statusLama,
                        pelaku: $pejabat,
                        catatan: "Dokumen lembar disposisi nomor {$lockedDokumen->nomor_surat} dicabut oleh pimpinan. Alasan: {$alasan}. Peminjaman tetap dalam sirkulasi."
                    );
                }

                // Notifikasi ke pemohon
                $peminjamanR->user?->notify(new DokumenDibatalkan($lockedDokumen, $alasan));
            }

            // 3. Dokumen Disposisi Peminjaman Inventaris M4
            if ($lockedDokumen->peminjamanInventaris) {
                $peminjamanInv = PeminjamanInventaris::with('details')->lockForUpdate()->find($lockedDokumen->peminjamanInventaris->id);
                if ($peminjamanInv) {
                    $statusLama = $peminjamanInv->status instanceof StatusPeminjamanInventaris ? $peminjamanInv->status->value : (string) $peminjamanInv->status;

                    // Jika status masih Disetujui (belum serah terima fisik), pulihkan stok barang yang sebelumnya dialokasikan
                    if ($peminjamanInv->status === StatusPeminjamanInventaris::Disetujui) {
                        $inventarisIds = $peminjamanInv->details->pluck('inventaris_id')->unique()->sort()->values();
                        $lockedInventaris = Inventaris::whereIn('id', $inventarisIds)
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->get()
                            ->keyBy('id');

                        foreach ($peminjamanInv->details as $detail) {
                            $inv = $lockedInventaris->get($detail->inventaris_id);
                            if ($inv) {
                                $inv->increment('tersedia', $detail->jumlah_pinjam);
                            }
                        }

                        // Dokumen dicabut permanen, permohonan kembali ke antrean untuk diperbaiki dan diterbitkan ulang
                        $peminjamanInv->update([
                            'status' => StatusPeminjamanInventaris::Diajukan,
                            'disetujui_oleh' => null,
                            'disetujui_pada' => null,
                            'dokumen_id' => null,
                        ]);

                        RiwayatPeminjaman::catat(
                            jenis: 'inventaris',
                            peminjamanId: $peminjamanInv->id,
                            dari: $statusLama,
                            ke: StatusPeminjamanInventaris::Diajukan->value,
                            pelaku: $pejabat,
                            catatan: "Dokumen disposisi nomor {$lockedDokumen->nomor_surat} dicabut, seluruh alokasi stok dipulihkan, dan permohonan dikembalikan ke antrean verifikasi untuk diperbaiki serta diterbitkan ulang. Alasan: {$alasan}"
                        );
                    } else {
                        // Jika barang sudah Dipinjam, Terlambat, atau MenungguKonfirmasi, pencabutan dokumen tidak mengubah stok fisik
                        RiwayatPeminjaman::catat(
                            jenis: 'inventaris',
                            peminjamanId: $peminjamanInv->id,
                            dari: $statusLama,
                            ke: $statusLama,
                            pelaku: $pejabat,
                            catatan: "Dokumen disposisi nomor {$lockedDokumen->nomor_surat} dicabut oleh pimpinan. Alasan: {$alasan}. Barang tetap dalam sirkulasi peminjaman."
                        );
                    }

                    // Notifikasi ke pemohon
                    $peminjamanInv->user?->notify(new DokumenDibatalkan($lockedDokumen, $alasan));
                }
            }

            // 4. Pembatalan Ganda Dokumen Peminjaman Gedung Luar (M6-5)
            $peminjamanGedung = PeminjamanGedung::where('dokumen_pengantar_id', $lockedDokumen->id)
                ->orWhere('dokumen_izin_id', $lockedDokumen->id)
                ->first();

            if ($peminjamanGedung) {
                $pasanganId = ($peminjamanGedung->dokumen_pengantar_id === $lockedDokumen->id)
                    ? $peminjamanGedung->dokumen_izin_id
                    : $peminjamanGedung->dokumen_pengantar_id;

                if ($pasanganId) {
                    $pasangan = Dokumen::where('id', $pasanganId)->lockForUpdate()->first();
                    if ($pasangan && $pasangan->isSah()) {
                        $pasangan->status = StatusDokumen::Dibatalkan;
                        $pasangan->dibatalkan_oleh = $pejabat->id;
                        $pasangan->dibatalkan_pada = now();
                        $pasangan->alasan_pembatalan = "Dibatalkan otomatis karena dokumen pasangan ({$lockedDokumen->nomor_surat}) dibatalkan: {$alasan}";
                        $pasangan->save();

                        AuditLog::catat(
                            'pembatalan_ganda_dokumen_gedung',
                            'dokumen',
                            (string) $pasangan->id,
                            [
                                'nomor_surat' => $pasangan->nomor_surat,
                                'dokumen_pemicu' => $lockedDokumen->nomor_surat,
                                'alasan' => $alasan,
                            ],
                            $pejabat
                        );
                    }
                }

                // Selalu lepas tautan ke pasangan dokumen gedung agar dapat diterbitkan ulang
                $peminjamanGedung->update([
                    'dokumen_pengantar_id' => null,
                    'dokumen_izin_id' => null,
                ]);
            }

            // 5. Dokumen Kwitansi Tagihan Mahasiswa
            if ($lockedDokumen->tagihanMahasiswa) {
                $tm = TagihanMahasiswa::with(['tagihan', 'user'])
                    ->lockForUpdate()
                    ->find($lockedDokumen->tagihanMahasiswa->id);

                if ($tm) {
                    $statusLamaTm = $tm->status->value;
                    $tm->update([
                        'status' => StatusTagihanMahasiswa::MenungguVerifikasi,
                        'dokumen_id' => null,
                    ]);

                    RiwayatTagihanMahasiswa::create([
                        'tagihan_mahasiswa_id' => $tm->id,
                        'status_dari' => $statusLamaTm,
                        'status_ke' => StatusTagihanMahasiswa::MenungguVerifikasi->value,
                        'catatan' => "Kwitansi {$lockedDokumen->nomor_surat} dibatalkan oleh {$pejabat->name}. Alasan: {$alasan}. Menunggu penerbitan ulang kwitansi.",
                        'dilakukan_oleh' => $pejabat->id,
                        'created_at' => now(),
                    ]);

                    $tm->user?->notify(new DokumenDibatalkan($lockedDokumen, $alasan));
                }
            }

            // Catat audit log
            AuditLog::catat(
                'batalkan_dokumen',
                'dokumen',
                (string) $lockedDokumen->id,
                [
                    'nomor_surat' => $lockedDokumen->nomor_surat,
                    'alasan' => $alasan,
                    'dibatalkan_oleh' => $pejabat->name,
                    'tindak_lanjut' => 'perlu_revisi',
                ],
                $pejabat
            );

            return $lockedDokumen;
        });
    }

    /**
     * Terbitkan dokumen dinas peminjaman gedung: PP+PIK (mode gabungan) atau PIK saja.
     */
    public function terbitkanPeminjamanGedungAtomik(Pengajuan $pengajuan, User $admin): PeminjamanGedung
    {
        if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin, PeranKode::Dekan])) {
            abort(403, 'Hanya Admin Fakultas, Dekan, atau Super Admin yang berwenang menerbitkan dokumen peminjaman gedung.');
        }

        return DB::transaction(function () use ($pengajuan, $admin) {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::with([
                'layanan',
                'user.profilMahasiswa',
                'user.profilDosen',
                'peminjamanGedung.dokumenPengantar',
                'peminjamanGedung.dokumenIzin',
            ])->where('id', $pengajuan->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== StatusPengajuan::Disetujui && $locked->status !== StatusPengajuan::Diterbitkan) {
                throw ValidationException::withMessages([
                    'status' => "Pengajuan dengan status '{$locked->status->value}' tidak dapat diterbitkan. Permohonan harus disetujui terlebih dahulu.",
                ]);
            }

            $snapshot = $locked->snapshot_data ?? [];
            $dataForm = $snapshot['data_form'] ?? [];
            $izinSaja = $this->apakahModeGedungIzinSaja($dataForm);
            $gedungSaja = $this->apakahModeGedungSaja($dataForm);
            $terbitkanPP = ! $izinSaja;
            $terbitkanPIK = ! $gedungSaja;

            if ($locked->peminjamanGedung
                && (! $terbitkanPIK || $locked->peminjamanGedung->dokumenIzin?->isSah())
                && (! $terbitkanPP || $locked->peminjamanGedung->dokumenPengantar?->isSah())) {
                return $locked->peminjamanGedung;
            }

            // Ambil data pejabat dekan
            $pejabat = ProfilPejabat::with('user')
                ->where('jabatan_struktural', 'like', '%Dekan%')
                ->first();

            $namaPejabat = $pejabat?->nama_gelar ?? 'Muhamad Hidayat, Ph.D';
            $nidnPejabat = $pejabat?->nidn ?? '0803097102';

            $pemohon = $snapshot['pemohon'] ?? [
                'nama' => $locked->user?->profilDosen ? ($locked->user->name.($locked->user->profilDosen->gelar ? ', '.$locked->user->profilDosen->gelar : '')) : $locked->user?->name,
                'nim' => $locked->user?->profilMahasiswa?->nim,
                'nidn' => $locked->user?->profilDosen?->nidn,
                'prodi' => $locked->user?->profilMahasiswa?->prodi?->nama ?? $locked->user?->profilDosen?->prodi?->nama,
            ];

            $jenisPemohon = $dataForm['jenis_pemohon'] ?? 'Perorangan';
            $penyelenggaraGedung = $this->resolusiNamaPenyelenggaraGedung($dataForm, $pemohon, $locked->user);
            $namaOrmawa = $penyelenggaraGedung['nama_ormawa'];
            $namaPenyelenggara = $penyelenggaraGedung['nama_penyelenggara'];
            $namaPj = $pemohon['nama'] ?? $locked->user?->name;
            $identitasPj = $this->resolusiIdentitasPenanggungJawab($locked->user, $pemohon, $dataForm);
            $nomorIdentitasPj = $identitasPj['nomor'];
            $labelIdentitasPj = $identitasPj['label'];
            $prodiPj = $pemohon['prodi'] ?? ($dataForm['prodi'] ?? '-');
            $kontakPj = $pemohon['kontak_cetak'] ?? ($pemohon['no_hp'] ?? ($dataForm['no_hp'] ?? '-'));
            $tempatKegiatan = trim((string) ($dataForm['tempat_kegiatan'] ?? ''));
            $namaGedung = $izinSaja
                ? ''
                : (trim((string) ($dataForm['nama_gedung'] ?? '')) !== ''
                    ? trim((string) $dataForm['nama_gedung'])
                    : 'Gedung Rektorat UTS');
            $ruanganDigunakan = $izinSaja
                ? ''
                : (trim((string) ($dataForm['ruangan_digunakan'] ?? '')) !== ''
                    ? trim((string) $dataForm['ruangan_digunakan'])
                    : 'Ruang Aula Utama');
            $agendaKegiatan = $dataForm['agenda_kegiatan'] ?? ($dataForm['agenda'] ?? '-');
            $tanggalMulai = $dataForm['tanggal_mulai'] ?? now()->format('Y-m-d');
            $tanggalSelesai = $dataForm['tanggal_selesai'] ?? $tanggalMulai;
            $rentangTanggal = $this->normalisasiService->formatRentangTanggal($tanggalMulai, $tanggalSelesai);
            $waktu = $dataForm['waktu'] ?? (! empty($dataForm['waktu_mulai']) ? ($dataForm['waktu_mulai'].' - '.($dataForm['waktu_selesai'] ?? 'Selesai').' WITA') : '08.00 - Selesai WITA');
            $nomorSuratOrmawa = $dataForm['nomor_surat_ormawa'] ?? null;
            $pejabatTujuanNama = trim((string) ($dataForm['nama_pimpinan_tujuan'] ?? $dataForm['pejabat_tujuan_nama'] ?? $dataForm['nama_pejabat_pengelola'] ?? ''));
            $pejabatTujuanJabatan = trim((string) ($dataForm['jabatan_pimpinan_tujuan'] ?? $dataForm['pejabat_tujuan_jabatan'] ?? $dataForm['jabatan_pejabat_pengelola'] ?? ''));
            $pencantumanPenerima = trim((string) ($dataForm['pencantuman_penerima'] ?? ''));
            if ($pencantumanPenerima === '') {
                $pencantumanPenerima = ($pejabatTujuanJabatan !== '' || $pejabatTujuanNama !== '') ? 'nama_pejabat' : 'instansi';
            }
            if ($pencantumanPenerima !== 'nama_pejabat') {
                $pencantumanPenerima = 'instansi';
            }
            $tujuanGedung = $this->resolusiTujuanGedung($dataForm);
            $penerimaGedung = $tujuanGedung['penerima_gedung'];
            $instansiTujuanAlamat = $tujuanGedung['instansi_tujuan_alamat'];
            $tujuanGedungKustom = $tujuanGedung['tujuan_gedung_kustom'];

            $tanggalTerbitFormatted = $this->normalisasiService->formatTanggalPanjang(now());

            $dokumenPP = null;
            $nomorPP = null;

            if ($terbitkanPP) {
                // 1. Dokumen 1: Surat Permohonan Peminjaman Gedung (PP) -> Kategori 1 (Layanan Permohonan)
                $nomorPP = $this->penomoranService->alokasiNomor(
                    KodeSurat::PP,
                    now('Asia/Makassar'),
                    kategori: KategoriNomorSurat::Permohonan
                );
                $tokenPP = Str::random(32);
                $qrBase64PP = $this->renderQrCode(url('/verifikasi/'.$tokenPP));

                $namaFakultasGedung = $this->namaFakultas();
                $dataViewPP = [
                    'nama_fakultas' => $namaFakultasGedung,
                    'judul_dokumen' => 'Surat Permohonan Peminjaman Gedung',
                    'nomor_surat' => $nomorPP,
                    'nama_pejabat' => $namaPejabat,
                    'nidn_pejabat' => $nidnPejabat,
                    'jabatan_pejabat' => "Dekan {$namaFakultasGedung}",
                    'tanggal_terbit' => $tanggalTerbitFormatted,
                    'qr_base64' => $qrBase64PP,
                    'token_verifikasi' => $tokenPP,
                    'pejabat_tujuan_nama' => $pejabatTujuanNama !== '' ? $pejabatTujuanNama : null,
                    'pejabat_tujuan_jabatan' => $pejabatTujuanJabatan !== '' ? $pejabatTujuanJabatan : null,
                    'pencantuman_penerima' => $pencantumanPenerima,
                    'penerima_nama' => $pejabatTujuanNama,
                    'penerima_jabatan' => $pejabatTujuanJabatan,
                    'penerima_gedung' => $penerimaGedung,
                    'tujuan_gedung_kustom' => $tujuanGedungKustom,
                    'instansi_tujuan_alamat' => $instansiTujuanAlamat,
                    'agenda_kegiatan' => $agendaKegiatan,
                    'nama_penyelenggara' => $namaPenyelenggara,
                    'nama_gedung' => $namaGedung,
                    'ruangan_digunakan' => $ruanganDigunakan,
                    'rentang_tanggal' => $rentangTanggal,
                    'waktu' => $waktu,
                    'nama_pj' => $namaPj,
                    'kontak_pj' => $kontakPj,
                ];

                $dompdfPP = Pdf::loadView('pdf.gedung-permohonan-peminjaman', $dataViewPP)
                    ->setPaper('a4', 'portrait')
                    ->setOptions([
                        'isRemoteEnabled' => true,
                        'isHtml5ParserEnabled' => true,
                        'dpi' => 96,
                        'defaultFont' => 'Times-Roman',
                    ]);
                $binaryPP = $dompdfPP->output();
                $pathPP = 'dokumen/'.now()->year.'/'.sprintf('%02d', now()->month).'/'.Str::slug(str_replace('/', '-', $nomorPP)).'.pdf';
                Storage::disk('local')->put($pathPP, $binaryPP);

                $nomorPartsPP = explode('/', $nomorPP);
                $nomorUrutPP = (int) ($nomorPartsPP[0] ?? 1);
                $tahunPP = (int) ($nomorPartsPP[5] ?? now()->year);

                $dokumenPP = Dokumen::create([
                    'uuid' => (string) Str::uuid(),
                    'pengajuan_id' => $locked->id,
                    'jenis_dokumen' => 'Surat Permohonan Peminjaman Gedung',
                    'nomor_surat' => $nomorPP,
                    'kode_surat' => KodeSurat::PP->value,
                    'kategori_nomor' => KategoriNomorSurat::Permohonan,
                    'nomor_urut' => $nomorUrutPP,
                    'tahun' => $tahunPP,
                    'tahun_akademik' => $this->penomoranService->tahunAkademikAktif(),
                    'token_qr' => $tokenPP,
                    'hash_sha256' => hash('sha256', $binaryPP),
                    'path_berkas' => $pathPP,
                    'ukuran_bita' => strlen($binaryPP),
                    'mime_type' => 'application/pdf',
                    'penandatangan_snapshot' => [
                        'nama' => $namaPejabat,
                        'nidn' => $nidnPejabat,
                        'jabatan' => "Dekan {$namaFakultasGedung}",
                        'keterangan_an' => null,
                    ],
                    'tembusan' => [],
                    'status' => StatusDokumen::Sah,
                    'diterbitkan_oleh' => $admin->id,
                    'diterbitkan_pada' => now(),
                ]);
            }

            $dokumenPIK = null;
            $nomorPIK = null;

            if ($terbitkanPIK) {
                // Dokumen: Surat Pemberian Izin Kegiatan (PIK) -> Kategori 1 (Layanan Permohonan)
                $nomorPIK = $this->penomoranService->alokasiNomor(
                    KodeSurat::PIK,
                    now(),
                    kategori: KategoriNomorSurat::Permohonan
                );
                $tokenPIK = Str::random(32);
                $qrBase64PIK = $this->renderQrCode(url('/verifikasi/'.$tokenPIK));

                $namaFakultasIzin = $this->namaFakultas();
                $dataViewPIK = [
                    'nama_fakultas' => $namaFakultasIzin,
                    'judul_dokumen' => 'Surat Pemberian Izin Kegiatan',
                    'nomor_surat' => $nomorPIK,
                    'nama_pejabat' => $namaPejabat,
                    'nidn_pejabat' => $nidnPejabat,
                    'jabatan_pejabat' => "Dekan {$namaFakultasIzin}",
                    'tanggal_terbit' => $tanggalTerbitFormatted,
                    'qr_base64' => $qrBase64PIK,
                    'token_verifikasi' => $tokenPIK,
                    'nama_penyelenggara' => $namaPenyelenggara,
                    'nomor_surat_ormawa' => $nomorSuratOrmawa,
                    'nama_pj' => $namaPj,
                    'label_identitas_pj' => $labelIdentitasPj,
                    'nomor_identitas_pj' => $nomorIdentitasPj,
                    'prodi_pj' => $prodiPj,
                    'kontak_pj' => $kontakPj,
                    'agenda_kegiatan' => $agendaKegiatan,
                    'mode_izin_saja' => $izinSaja,
                    'tempat_kegiatan' => $tempatKegiatan !== '' ? $tempatKegiatan : '-',
                    'nama_gedung' => $namaGedung,
                    'ruangan_digunakan' => $ruanganDigunakan,
                    'rentang_tanggal' => $rentangTanggal,
                    'waktu' => $waktu,
                ];

                $dompdfPIK = Pdf::loadView('pdf.gedung-izin-kegiatan', $dataViewPIK)
                    ->setPaper('a4', 'portrait')
                    ->setOptions([
                        'isRemoteEnabled' => true,
                        'isHtml5ParserEnabled' => true,
                        'dpi' => 96,
                        'defaultFont' => 'Times-Roman',
                    ]);
                $binaryPIK = $dompdfPIK->output();
                $pathPIK = 'dokumen/'.now()->year.'/'.sprintf('%02d', now()->month).'/'.Str::slug(str_replace('/', '-', $nomorPIK)).'.pdf';
                Storage::disk('local')->put($pathPIK, $binaryPIK);

                $nomorPartsPIK = explode('/', $nomorPIK);
                $nomorUrutPIK = (int) ($nomorPartsPIK[0] ?? 1);
                $tahunPIK = (int) ($nomorPartsPIK[5] ?? now()->year);

                $dokumenPIK = Dokumen::create([
                    'uuid' => (string) Str::uuid(),
                    'pengajuan_id' => $locked->id,
                    'jenis_dokumen' => 'Surat Pemberian Izin Kegiatan',
                    'nomor_surat' => $nomorPIK,
                    'kode_surat' => KodeSurat::PIK->value,
                    'kategori_nomor' => KategoriNomorSurat::Permohonan,
                    'nomor_urut' => $nomorUrutPIK,
                    'tahun' => $tahunPIK,
                    'tahun_akademik' => $this->penomoranService->tahunAkademikAktif(),
                    'token_qr' => $tokenPIK,
                    'hash_sha256' => hash('sha256', $binaryPIK),
                    'path_berkas' => $pathPIK,
                    'ukuran_bita' => strlen($binaryPIK),
                    'mime_type' => 'application/pdf',
                    'penandatangan_snapshot' => [
                        'nama' => $namaPejabat,
                        'nidn' => $nidnPejabat,
                        'jabatan' => "Dekan {$namaFakultasIzin}",
                        'keterangan_an' => null,
                    ],
                    'tembusan' => [],
                    'status' => StatusDokumen::Sah,
                    'diterbitkan_oleh' => $admin->id,
                    'diterbitkan_pada' => now(),
                ]);
            }

            // Catat entri PeminjamanGedung
            $peminjamanGedung = PeminjamanGedung::updateOrCreate(
                ['pengajuan_id' => $locked->id],
                [
                    'dokumen_pengantar_id' => $dokumenPP?->id,
                    'dokumen_izin_id' => $dokumenPIK?->id,
                    'jenis_pemohon' => $jenisPemohon,
                    'nama_ormawa' => $namaOrmawa,
                    'nama_gedung' => $namaGedung,
                    'ruangan_digunakan' => $ruanganDigunakan,
                    'agenda_kegiatan' => $agendaKegiatan,
                    'tanggal_mulai' => $tanggalMulai,
                    'waktu_mulai' => $dataForm['waktu_mulai'] ?? null,
                    'tanggal_selesai' => $tanggalSelesai,
                    'waktu_selesai' => $dataForm['waktu_selesai'] ?? null,
                    'pejabat_tujuan_nama' => $pejabatTujuanNama !== '' ? $pejabatTujuanNama : null,
                    'pejabat_tujuan_jabatan' => $pejabatTujuanJabatan !== '' ? $pejabatTujuanJabatan : null,
                    'instansi_tujuan_alamat' => $izinSaja ? null : $instansiTujuanAlamat,
                ]
            );

            // Update status pengajuan
            $locked->status = StatusPengajuan::Diterbitkan;
            $locked->langkah_saat_ini = 'dokumen_terbit';
            $locked->save();

            $catatanTerbit = $izinSaja
                ? "Surat Izin Kegiatan diterbitkan: {$nomorPIK}."
                : ($gedungSaja
                    ? "Surat Permohonan Peminjaman Gedung diterbitkan: {$nomorPP}."
                    : "Dua dokumen resmi diterbitkan: Surat Permohonan Gedung ({$nomorPP}) dan Surat Izin Kegiatan ({$nomorPIK}).");

            LinimasaPengajuan::create([
                'pengajuan_id' => $locked->id,
                'status_dari' => StatusPengajuan::Disetujui->value,
                'status_ke' => StatusPengajuan::Diterbitkan->value,
                'pelaku_id' => $admin->id,
                'peran_pelaku' => 'admin_fakultas',
                'aksi' => $izinSaja
                    ? 'Dokumen Izin Kegiatan Gedung Diterbitkan'
                    : ($gedungSaja ? 'Dokumen Permohonan Gedung Diterbitkan' : 'Dokumen Peminjaman Gedung Diterbitkan Atomik'),
                'catatan' => $catatanTerbit,
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'terbitkan_peminjaman_gedung_atomik',
                'pengajuan',
                (string) $locked->id,
                [
                    'mode' => $izinSaja ? self::MODE_GEDUNG_IZIN_SAJA : ($gedungSaja ? self::MODE_GEDUNG_SAJA : self::MODE_GEDUNG_GABUNGAN),
                    'nomor_pp' => $nomorPP,
                    'nomor_pik' => $nomorPIK,
                    'gedung' => $namaGedung,
                ],
                $admin
            );

            if ($dokumenPP) {
                $locked->user?->notify(new DokumenDiterbitkan($dokumenPP));
            }
            if ($dokumenPIK) {
                $locked->user?->notify(new DokumenDiterbitkan($dokumenPIK));
            }

            return $peminjamanGedung;
        });
    }

    /**
     * Susun seluruh variabel tampilan Blade PDF secara konsisten untuk pratinjau maupun penerbitan resmi.
     *
     * @return array<string, mixed>
     */
    protected function bangunDataViewSurat(
        Pengajuan $pengajuan,
        string $nomorSurat,
        string $tokenVerifikasi,
        string $qrBase64,
        bool $isPratinjau,
        ?ProfilPejabat $pejabat = null
    ): array {
        $snapshot = $pengajuan->snapshot_data ?? [];
        $pemohon = $snapshot['pemohon'] ?? [
            'nama' => $pengajuan->user?->profilDosen ? ($pengajuan->user->name.($pengajuan->user->profilDosen->gelar ? ', '.$pengajuan->user->profilDosen->gelar : '')) : $pengajuan->user?->name,
            'nim' => $pengajuan->user?->profilMahasiswa?->nim,
            'nidn' => $pengajuan->user?->profilDosen?->nidn,
            'prodi' => $pengajuan->user?->profilMahasiswa?->prodi?->nama ?? $pengajuan->user?->profilDosen?->prodi?->nama,
            'semester' => $this->normalisasiService->formatSemester(5),
            'angkatan' => $pengajuan->user?->profilMahasiswa?->angkatan ?? '2024',
            'tahun_akademik' => $this->normalisasiService->formatTahunAkademik(),
        ];

        $dataForm = $snapshot['data_form'] ?? [];
        if ($pengajuan->layanan?->kode === '10' || $pengajuan->layanan?->slug === 'cuti-akademik') {
            if (trim((string) ($dataForm['durasi_semester'] ?? '')) === '') {
                $dataForm['durasi_semester'] = '1 Semester';
            }

            if (filled($dataForm['tahun_akademik_mulai'] ?? null)) {
                $tahunNormal = app(PengajuanService::class)->normalisasiTahunAkademikCuti($dataForm['tahun_akademik_mulai']);
                if ($tahunNormal !== null) {
                    $dataForm['tahun_akademik_mulai'] = $tahunNormal;
                }
            }
        }

        if ($pengajuan->layanan?->kode === '11' || $pengajuan->layanan?->slug === 'aktif-kuliah-kembali') {
            if (filled($dataForm['tahun_akademik_aktif'] ?? null)) {
                $tahunNormal = app(PengajuanService::class)->normalisasiTahunAkademikCuti($dataForm['tahun_akademik_aktif']);
                if ($tahunNormal !== null) {
                    $dataForm['tahun_akademik_aktif'] = $tahunNormal;
                }
            }
        }

        if ($pengajuan->layanan?->kode === '12' || $pengajuan->layanan?->slug === 'pindah-universitas') {
            if (filled($dataForm['tahun_akademik_pindah'] ?? null)) {
                $tahunNormal = app(PengajuanService::class)->normalisasiTahunAkademikCuti($dataForm['tahun_akademik_pindah']);
                if ($tahunNormal !== null) {
                    $dataForm['tahun_akademik_pindah'] = $tahunNormal;
                }
            }
        }
        $anggotaKelompok = $snapshot['anggota_kelompok'] ?? [];
        if (empty($anggotaKelompok) && $pengajuan->anggotaKelompok->isNotEmpty()) {
            $anggotaKelompok = $pengajuan->anggotaKelompok->map(fn ($a) => [
                'nama' => $a->nama,
                'nim' => $a->nim,
                'prodi' => $a->prodi?->nama ?? ($pemohon['prodi'] ?? '-'),
                'is_ketua' => $a->is_ketua,
            ])->toArray();
        }

        $periodeKegiatan = '-';
        if (! empty($dataForm['tanggal_mulai']) && ! empty($dataForm['tanggal_selesai'])) {
            $periodeKegiatan = $this->normalisasiService->formatRentangTanggal($dataForm['tanggal_mulai'], $dataForm['tanggal_selesai']);
        } elseif (! empty($dataForm['tanggal_mulai'])) {
            $periodeKegiatan = $this->normalisasiService->formatTanggalPanjang($dataForm['tanggal_mulai']);
        }

        $tanggalKunjungan = '-';
        if (! empty($dataForm['tanggal_kunjungan'])) {
            $tanggalKunjungan = $this->normalisasiService->formatTanggalPanjang($dataForm['tanggal_kunjungan']);
        }

        $mode = $pengajuan->layanan?->mode_penandatanganan ?? ModePenandatanganan::AtasNama;
        if (is_string($mode)) {
            $mode = ModePenandatanganan::tryFrom($mode) ?? ModePenandatanganan::AtasNama;
        }
        // Baris jabatan di atas QR selalu nama jabatan tanpa a.n.; keterangan pelaku diletakkan di bawah (qr-keterangan).
        $namaFakultasView = $this->namaFakultas();
        $keteranganAn = $mode === ModePenandatanganan::AtasNama
            ? "a.n. Dekan {$namaFakultasView} oleh Admin Fakultas"
            : null;

        $kontakCetak = $pemohon['kontak_cetak']
            ?? ($pemohon['no_hp'] ?? ($dataForm['no_hp'] ?? ($pengajuan->user?->profilMahasiswa?->no_wa ?? ($pengajuan->user?->profilDosen?->no_hp ?? $pengajuan->user?->profilDosen?->no_wa ?? '-'))));

        $jenisPemohon = $dataForm['jenis_pemohon'] ?? 'Perorangan';
        $penyelenggaraGedung = $this->resolusiNamaPenyelenggaraGedung($dataForm, $pemohon, $pengajuan->user);
        $namaOrmawa = $penyelenggaraGedung['nama_ormawa'];
        $namaPenyelenggara = $penyelenggaraGedung['nama_penyelenggara'];
        $waktuGedung = $pengajuan->layanan?->kode === '05_surat_tugas_dosen'
            ? $this->formatWaktuSuratTugas($dataForm, $periodeKegiatan)
            : ($dataForm['waktu']
                ?? (! empty($dataForm['waktu_mulai'])
                    ? ($dataForm['waktu_mulai'].' - '.($dataForm['waktu_selesai'] ?? 'Selesai').' WITA')
                    : ($periodeKegiatan !== '-' ? $periodeKegiatan : '-')));

        $namaInstansi = $dataForm['nama_instansi']
            ?? ($dataForm['instansi_tujuan'] ?? ($dataForm['tempat_kunjungan'] ?? ($dataForm['instansi'] ?? '-')));
        $instansiTujuanView = filled($dataForm['instansi_tujuan'] ?? null)
            ? trim((string) $dataForm['instansi_tujuan'])
            : ($pengajuan->layanan?->kode === '05_rekomendasi_prodi' ? null : $namaInstansi);
        $alamatInstansi = filled($dataForm['alamat_instansi'] ?? null)
            ? trim((string) $dataForm['alamat_instansi'])
            : (filled($dataForm['alamat_perusahaan'] ?? null)
                ? trim((string) $dataForm['alamat_perusahaan'])
                : '-');

        $atasNama = trim((string) ($dataForm['atas_nama'] ?? 'Perorangan'));
        $isAtasNamaProdi = $atasNama === 'Program Studi';
        $isDosenPribadi = ! $isAtasNamaProdi && (
            (bool) ($pemohon['is_dosen'] ?? false)
            || (! empty($pemohon['nidn']) && empty($pemohon['nim']))
            || (
                empty($pemohon['nim'])
                && $pengajuan->user !== null
                && $pengajuan->user->profilDosen !== null
                && $pengajuan->user->profilMahasiswa === null
            )
        );
        $namaProgramStudi = $dataForm['nama_program_studi'] ?? ($pemohon['prodi'] ?? '-');
        $jabatanPengajuProdi = $dataForm['jabatan_pengaju'] ?? 'Ketua Program Studi';
        $namaPengajuProdi = $dataForm['nama_pengaju'] ?? ($pemohon['nama'] ?? '-');
        $nidnPengajuProdi = $dataForm['nidn_pengaju'] ?? ($pemohon['nidn'] ?? '-');

        $penerimaJabatan = trim((string) ($dataForm['jabatan_pimpinan_tujuan'] ?? $dataForm['jabatan_tujuan'] ?? $dataForm['jabatan_pejabat_pengelola'] ?? ''));
        $penerimaNama = trim((string) ($dataForm['nama_pimpinan_tujuan'] ?? $dataForm['pejabat_tujuan_nama'] ?? $dataForm['nama_pejabat_pengelola'] ?? ''));
        $pencantumanPenerima = trim((string) ($dataForm['pencantuman_penerima'] ?? ''));
        if ($pencantumanPenerima === '') {
            $pencantumanPenerima = ($penerimaJabatan !== '' || $penerimaNama !== '') ? 'nama_pejabat' : 'instansi';
        }
        if ($pencantumanPenerima !== 'nama_pejabat') {
            $pencantumanPenerima = 'instansi';
        }
        $tujuanGedung = $this->resolusiTujuanGedung($dataForm);
        $penerimaGedung = $tujuanGedung['penerima_gedung'];

        return [
            'nama_fakultas' => $namaFakultasView,
            'judul_dokumen' => ($isPratinjau ? 'Pratinjau ' : '').$pengajuan->layanan->nama,
            'nomor_surat' => $nomorSurat,
            'nama_pejabat' => $pejabat?->nama_gelar ?? 'Muhamad Hidayat, Ph.D',
            'nidn_pejabat' => $pejabat?->nidn ?? '0803097102',
            'jabatan_pejabat' => "Dekan {$namaFakultasView}",
            'nama_mahasiswa' => $pemohon['nama'] ?? '-',
            'nim' => $pemohon['nim'] ?? '-',
            'prodi' => $pemohon['prodi'] ?? '-',
            'semester' => $pemohon['semester'] ?? 'V (Lima)',
            'angkatan' => $pemohon['angkatan'] ?? ($pengajuan->user?->profilMahasiswa?->angkatan ?? '2024'),
            'tahun_akademik' => $pemohon['tahun_akademik'] ?? $this->normalisasiService->formatTahunAkademik(),
            'tanggal_terbit' => $this->normalisasiService->formatTanggalPanjang(now()),
            'diterbitkan_pada' => now(),
            'qr_base64' => $qrBase64,
            'token_verifikasi' => $tokenVerifikasi,
            'isPratinjau' => $isPratinjau,
            'data_form' => $dataForm,
            'anggota_kelompok' => $anggotaKelompok,
            'judul_penelitian' => $dataForm['judul_penelitian'] ?? $dataForm['judul'] ?? '-',
            'jabatan_tujuan' => $penerimaJabatan !== '' ? $penerimaJabatan : '-',
            'pencantuman_penerima' => $pencantumanPenerima,
            'penerima_jabatan' => $penerimaJabatan,
            'penerima_nama' => $penerimaNama,
            'penerima_gedung' => $penerimaGedung,
            'tujuan_gedung_kustom' => $tujuanGedung['tujuan_gedung_kustom'],
            'nama_instansi' => $namaInstansi,
            'instansi_tujuan' => $instansiTujuanView,
            'alamat_instansi' => $alamatInstansi,
            'rincian_data' => $dataForm['rincian_data'] ?? '-',
            'tempat_kunjungan' => $dataForm['tempat_kunjungan'] ?? $namaInstansi,
            'alamat_perusahaan' => filled($dataForm['alamat_perusahaan'] ?? null)
                ? trim((string) $dataForm['alamat_perusahaan'])
                : $alamatInstansi,
            'tujuan_kunjungan' => $dataForm['tujuan_kunjungan'] ?? '-',
            'tanggal_kunjungan' => $tanggalKunjungan,
            'keperluan_rekomendasi' => $dataForm['keperluan_rekomendasi'] ?? '-',
            'periode_penelitian' => $periodeKegiatan,
            'periode_magang' => $periodeKegiatan,
            'jenis_pengajuan' => $dataForm['jenis_pengajuan'] ?? 'Personal',
            'kontak_cetak' => $kontakCetak,
            'keterangan_an' => $keteranganAn,
            'pemohon' => $pemohon,
            'cuti_sebelumnya' => $pengajuan->pengajuanSebelumnya,
            'judul_skripsi' => $dataForm['judul_skripsi'] ?? '-',
            'nidn_dosen' => $pemohon['nidn'] ?? ($dataForm['nidn'] ?? '-'),
            'nama_dosen' => $pemohon['nama'] ?? ($dataForm['nama'] ?? '-'),
            'prodi_dosen' => $dataForm['prodi'] ?? ($pemohon['prodi'] ?? '-'),
            'penugasan_sebagai' => $dataForm['penugasan_sebagai'] ?? '-',
            'penyelenggara' => $dataForm['penyelenggara'] ?? '-',
            'tempat' => $dataForm['tempat'] ?? '-',
            'agenda' => $dataForm['agenda'] ?? ($dataForm['agenda_kegiatan'] ?? '-'),
            'waktu' => $waktuGedung,
            'kegiatan_penelitian' => $dataForm['kegiatan_penelitian'] ?? '-',
            'tema_pengabdian' => $dataForm['tema_pengabdian'] ?? '-',
            'bentuk_kegiatan' => $dataForm['bentuk_kegiatan'] ?? '-',
            'sumber_dana' => $dataForm['sumber_dana'] ?? null,
            'periode_kegiatan' => $periodeKegiatan,
            'pembimbing_1_nama' => ! empty($dataForm['pembimbing_1_id'])
                ? (($dosenP1 = User::with('profilDosen')->find($dataForm['pembimbing_1_id'])) ? DaftarDosenPilihan::namaUntukArsip($dosenP1) : '-')
                : '-',
            'pembimbing_2_nama' => ! empty($dataForm['pembimbing_2_id'])
                ? (($dosenP2 = User::with('profilDosen')->find($dataForm['pembimbing_2_id'])) ? DaftarDosenPilihan::namaUntukArsip($dosenP2) : '-')
                : '-',
            'hasil_turnitin' => $snapshot['hasil_turnitin'] ?? ($dataForm['hasil_turnitin'] ?? [
                'persentase_similaritas' => 0,
                'status_kelolosan' => 'LOLOS',
                'pernyataan' => 'LOLOS',
                'kategori' => 'Tidak Terindikasi Plagiat',
                'tanggal_pemeriksaan' => now()->format('d/m/Y'),
                'keterangan_anjuran' => 'Naskah memenuhi syarat indeks kesamaan.',
            ]),
            'ipk' => $pengajuan->yudisium?->ipk_kumulatif ?? ($dataForm['ipk'] ?? '-'),
            'tanggal_lulus' => $pengajuan->yudisium?->tanggal_lulus ? $this->normalisasiService->formatTanggalPanjang($pengajuan->yudisium->tanggal_lulus) : ($dataForm['tanggal_lulus'] ?? '-'),
            'judul_tugas' => $dataForm['judul_tugas'] ?? $dataForm['topik_observasi'] ?? $dataForm['judul'] ?? '-',
            'mata_kuliah' => $dataForm['mata_kuliah'] ?? '-',
            'dosen_pengampu' => $this->resolveDosenPengampu($dataForm),
            'periode_observasi' => $periodeKegiatan,
            'data_observasi' => $dataForm['data_yang_dihimpun'] ?? $dataForm['data_observasi'] ?? '-',
            'tujuan_surat' => $dataForm['tujuan_surat'] ?? $namaInstansi ?? 'Instansi Tujuan',
            'pejabat_tujuan_nama' => $penerimaNama !== '' ? $penerimaNama : null,
            'pejabat_tujuan_jabatan' => $penerimaJabatan !== '' ? $penerimaJabatan : null,
            'instansi_tujuan_alamat' => $tujuanGedung['instansi_tujuan_alamat'],
            'agenda_kegiatan' => $dataForm['agenda_kegiatan'] ?? ($dataForm['agenda'] ?? '-'),
            'nama_penyelenggara' => $namaPenyelenggara,
            'nomor_surat_ormawa' => trim((string) ($dataForm['nomor_surat_ormawa'] ?? '')) !== ''
                ? trim((string) $dataForm['nomor_surat_ormawa'])
                : '-',
            'mode_izin_saja' => $this->apakahModeGedungIzinSaja($dataForm),
            'tempat_kegiatan' => trim((string) ($dataForm['tempat_kegiatan'] ?? '')) !== ''
                ? trim((string) $dataForm['tempat_kegiatan'])
                : '-',
            'nama_gedung' => $dataForm['nama_gedung'] ?? '-',
            'ruangan_digunakan' => $dataForm['ruangan_digunakan'] ?? '-',
            'rentang_tanggal' => $periodeKegiatan,
            'nama_pj' => $pemohon['nama'] ?? $pengajuan->user?->name ?? '-',
            ...$this->dataIdentitasPenanggungJawabView($pengajuan->user, $pemohon, $dataForm),
            'prodi_pj' => $pemohon['prodi'] ?? ($dataForm['prodi'] ?? '-'),
            'kontak_pj' => $kontakCetak,
            'atas_nama' => $atasNama,
            'is_atas_nama_prodi' => $isAtasNamaProdi,
            'is_dosen_pribadi' => $isDosenPribadi,
            'nama_program_studi' => $namaProgramStudi,
            'jabatan_pengaju_prodi' => $jabatanPengajuProdi,
            'nama_pengaju_prodi' => $namaPengajuProdi,
            'nidn_pengaju_prodi' => $nidnPengajuProdi,
        ];
    }

    /**
     * Format satu baris "Waktu" gabungan tanggal + jam (WITA) untuk Surat Tugas Dosen,
     * dengan fallback ke kolom `waktu` teks bebas untuk arsip historis.
     *
     * @param  array<string, mixed>  $dataForm
     */
    protected function formatWaktuSuratTugas(array $dataForm, string $periodeKegiatan): string
    {
        $normalisasiJam = static function (mixed $nilai): string {
            $teks = trim((string) ($nilai ?? ''));
            if ($teks === '') {
                return '';
            }

            if (preg_match('/^([01]?\d|2[0-3])[.:]([0-5]\d)$/', $teks, $cocok)) {
                return sprintf('%02d.%s', (int) $cocok[1], $cocok[2]);
            }

            return str_replace(':', '.', $teks);
        };

        $waktuMulai = $normalisasiJam($dataForm['waktu_mulai'] ?? null);
        $waktuSelesai = $normalisasiJam($dataForm['waktu_selesai'] ?? null);
        $tglMulaiStr = trim((string) ($dataForm['tanggal_mulai'] ?? ''));
        $tglSelesaiStr = trim((string) ($dataForm['tanggal_selesai'] ?? ''));

        if ($waktuMulai !== '' || $waktuSelesai !== '') {
            $dtMulai = null;
            $dtSelesai = null;

            if ($tglMulaiStr !== '') {
                try {
                    $dtMulai = Carbon::parse($tglMulaiStr);
                } catch (\Throwable) {
                    $dtMulai = null;
                }
            }

            if ($tglSelesaiStr !== '') {
                try {
                    $dtSelesai = Carbon::parse($tglSelesaiStr);
                } catch (\Throwable) {
                    $dtSelesai = null;
                }
            }

            if ($dtMulai !== null && $dtSelesai !== null) {
                if ($dtMulai->isSameDay($dtSelesai)) {
                    $labelTgl = $this->normalisasiService->formatTanggalPanjang($dtMulai);
                    if ($waktuMulai !== '' && $waktuSelesai !== '') {
                        return "{$labelTgl}, {$waktuMulai} – {$waktuSelesai} WITA";
                    }

                    return $this->normalisasiService->formatTanggalDanJam($dtMulai, $waktuMulai !== '' ? $waktuMulai : $waktuSelesai);
                }

                $mulaiFmt = $this->normalisasiService->formatTanggalDanJam($dtMulai, $waktuMulai !== '' ? $waktuMulai : null);
                $selesaiFmt = $this->normalisasiService->formatTanggalDanJam($dtSelesai, $waktuSelesai !== '' ? $waktuSelesai : null);

                return "{$mulaiFmt} s.d. {$selesaiFmt}";
            }

            if ($tglMulaiStr !== '') {
                $labelTgl = $this->normalisasiService->formatTanggalPanjang($tglMulaiStr);
                if ($waktuMulai !== '' && $waktuSelesai !== '') {
                    return "{$labelTgl}, {$waktuMulai} – {$waktuSelesai} WITA";
                }

                return $this->normalisasiService->formatTanggalDanJam($tglMulaiStr, $waktuMulai !== '' ? $waktuMulai : $waktuSelesai);
            }

            if ($tglSelesaiStr !== '') {
                return $this->normalisasiService->formatTanggalDanJam($tglSelesaiStr, $waktuSelesai !== '' ? $waktuSelesai : $waktuMulai);
            }

            if ($waktuMulai !== '' && $waktuSelesai !== '') {
                return "{$waktuMulai} – {$waktuSelesai} WITA";
            }

            return ($waktuMulai !== '' ? $waktuMulai : $waktuSelesai).' WITA';
        }

        if (filled($dataForm['waktu'] ?? null)) {
            return trim((string) $dataForm['waktu']);
        }

        return $periodeKegiatan !== '-' ? $periodeKegiatan : '-';
    }

    /**
     * Resolusi nama penyelenggara dan nama Ormawa untuk surat Peminjaman Gedung & Izin Kegiatan
     * (dipakai bersama oleh pratinjau formulir maupun penerbitan dokumen resmi).
     *
     * @param  array<string, mixed>  $dataForm
     * @param  array<string, mixed>  $pemohon
     * @return array{nama_penyelenggara: string, nama_ormawa: string|null}
     */
    protected function resolusiNamaPenyelenggaraGedung(array $dataForm, array $pemohon, ?User $user): array
    {
        $jenisPemohon = strtolower(trim((string) ($dataForm['jenis_pemohon'] ?? 'Perorangan')));
        $ormawaId = ! empty($dataForm['ormawa_id']) ? (int) $dataForm['ormawa_id'] : null;
        $namaOrmawa = trim((string) ($dataForm['nama_ormawa'] ?? ''));

        if (($jenisPemohon === 'ormawa' || $ormawaId !== null) && $namaOrmawa === '' && $ormawaId !== null) {
            $namaOrmawa = trim((string) (Ormawa::query()->whereKey($ormawaId)->value('nama') ?? ''));
        }

        $namaPemohon = trim((string) ($pemohon['nama'] ?? $user?->name ?? '-'));
        $namaPenyelenggara = (($jenisPemohon === 'ormawa' || $ormawaId !== null) && $namaOrmawa !== '')
            ? $namaOrmawa
            : ($namaPemohon !== '' ? $namaPemohon : '-');

        return [
            'nama_penyelenggara' => $namaPenyelenggara,
            'nama_ormawa' => $namaOrmawa !== '' ? $namaOrmawa : null,
        ];
    }

    /**
     * Resolusi nama dosen pengampu dari akun user atau isian teks manual.
     *
     * @param  array<string, mixed>  $dataForm
     */
    protected function resolveDosenPengampu(array $dataForm): string
    {
        if (! empty($dataForm['dosen_pengampu_id'])) {
            $dosen = User::with('profilDosen')->find($dataForm['dosen_pengampu_id']);
            if ($dosen) {
                return $dosen->profilDosen?->nama_gelar ?? $dosen->name;
            }
        }

        if (! empty($dataForm['dosen_pengampu'])) {
            return trim((string) $dataForm['dosen_pengampu']);
        }

        return '-';
    }

    /**
     * Apakah permohonan gedung hanya menerbitkan Surat Izin Kegiatan (PIK).
     *
     * @param  array<string, mixed>  $dataForm
     */
    public function apakahModeGedungIzinSaja(array $dataForm): bool
    {
        return trim((string) ($dataForm['mode_layanan_gedung'] ?? '')) === self::MODE_GEDUNG_IZIN_SAJA;
    }

    /**
     * Apakah permohonan gedung hanya menerbitkan Surat Permohonan Peminjaman Gedung (PP) tanpa Surat Izin Kegiatan (PIK).
     *
     * @param  array<string, mixed>  $dataForm
     */
    public function apakahModeGedungSaja(array $dataForm): bool
    {
        return trim((string) ($dataForm['mode_layanan_gedung'] ?? '')) === self::MODE_GEDUNG_SAJA;
    }

    /**
     * Tujuan surat permohonan gedung: DPPF bawaan, atau alamat kustom bila "Lainnya".
     *
     * @param  array<string, mixed>  $dataForm
     * @return array{penerima_gedung: string, instansi_tujuan_alamat: string, tujuan_gedung_kustom: bool}
     */
    protected function resolusiTujuanGedung(array $dataForm): array
    {
        $jenis = trim((string) ($dataForm['jenis_tujuan_gedung'] ?? ''));
        $alamatKustom = trim((string) ($dataForm['instansi_tujuan_alamat'] ?? ($dataForm['alamat_instansi'] ?? '')));

        if ($jenis === self::JENIS_TUJUAN_GEDUNG_LAINNYA) {
            $teks = $alamatKustom !== '' ? $alamatKustom : '-';

            return [
                'penerima_gedung' => $teks,
                'instansi_tujuan_alamat' => $teks,
                'tujuan_gedung_kustom' => true,
            ];
        }

        $penerima = trim((string) ($dataForm['penerima_gedung'] ?? ''));
        if ($penerima === '') {
            $penerima = ($jenis !== '' && $jenis !== self::JENIS_TUJUAN_GEDUNG_LAINNYA)
                ? $jenis
                : self::PENERIMA_GEDUNG_DEFAULT;
        }

        return [
            'penerima_gedung' => $penerima,
            'instansi_tujuan_alamat' => $alamatKustom,
            'tujuan_gedung_kustom' => false,
        ];
    }

    /**
     * Label dan nomor identitas penanggung jawab sesuai peran pemohon.
     * Mahasiswa memakai NIM; dosen memakai NIDN/NIP.
     *
     * @param  array<string, mixed>  $pemohon
     * @param  array<string, mixed>  $dataForm
     * @return array{label: string, nomor: string}
     */
    protected function resolusiIdentitasPenanggungJawab(?User $user, array $pemohon = [], array $dataForm = []): array
    {
        $user?->loadMissing(['profilMahasiswa', 'profilDosen']);

        if ($user?->profilMahasiswa) {
            return [
                'label' => 'NIM',
                'nomor' => (string) ($pemohon['nim'] ?? $user->profilMahasiswa->nim ?? $dataForm['nim'] ?? '-'),
            ];
        }

        if ($user?->profilDosen) {
            return [
                'label' => 'NIDN/NIP',
                'nomor' => (string) ($pemohon['nidn'] ?? $user->profilDosen->nidn ?? $dataForm['nidn'] ?? $dataForm['nip'] ?? '-'),
            ];
        }

        if (! empty($pemohon['nim'])) {
            return ['label' => 'NIM', 'nomor' => (string) $pemohon['nim']];
        }

        if (! empty($pemohon['nidn'])) {
            return ['label' => 'NIDN/NIP', 'nomor' => (string) $pemohon['nidn']];
        }

        return [
            'label' => 'NIM',
            'nomor' => (string) ($dataForm['nim'] ?? $dataForm['nidn'] ?? '-'),
        ];
    }

    /**
     * @param  array<string, mixed>  $pemohon
     * @param  array<string, mixed>  $dataForm
     * @return array{label_identitas_pj: string, nomor_identitas_pj: string}
     */
    protected function dataIdentitasPenanggungJawabView(?User $user, array $pemohon = [], array $dataForm = []): array
    {
        $identitas = $this->resolusiIdentitasPenanggungJawab($user, $pemohon, $dataForm);

        return [
            'label_identitas_pj' => $identitas['label'],
            'nomor_identitas_pj' => $identitas['nomor'],
        ];
    }

    /**
     * Sisipkan QR Code dan metadata TTD digital pihak internal (Pemohon, Dosen PA, Kaprodi) ke data view PDF.
     *
     * @param  array<string, mixed>  $dataView
     * @param  array<string, mixed>  $ttdInternal
     * @return array<string, mixed>
     */
    protected function sisipkanDataQrTtdInternal(array $dataView, array $ttdInternal): array
    {
        $pemohon = is_array($ttdInternal['pemohon'] ?? null) ? $ttdInternal['pemohon'] : [];
        $dosenPa = is_array($ttdInternal['dosen_pa'] ?? null) ? $ttdInternal['dosen_pa'] : [];
        $kaprodi = is_array($ttdInternal['kaprodi'] ?? null) ? $ttdInternal['kaprodi'] : [];

        $tokenPemohon = trim((string) ($pemohon['token_qr'] ?? ''));
        $tokenPa = trim((string) ($dosenPa['token_qr'] ?? ''));
        $tokenKaprodi = trim((string) ($kaprodi['token_qr'] ?? ''));

        $dataView['ttd_internal'] = [
            'pemohon' => $pemohon,
            'dosen_pa' => $dosenPa,
            'kaprodi' => $kaprodi,
        ];
        $dataView['qr_pemohon_base64'] = $tokenPemohon !== '' ? $this->renderQrCode(url('/verifikasi/'.$tokenPemohon)) : '';
        $dataView['qr_pa_base64'] = $tokenPa !== '' ? $this->renderQrCode(url('/verifikasi/'.$tokenPa)) : '';
        $dataView['qr_kaprodi_base64'] = $tokenKaprodi !== '' ? $this->renderQrCode(url('/verifikasi/'.$tokenKaprodi)) : '';

        return $dataView;
    }

    /**
     * Render kode QR dalam format PNG base64 untuk stabilitas rendering Dompdf.
     *
     * POC logo tengah: ECC H (30%) + ruang kosong di tengah, lalu logo
     * fakultas asli ditempelkan via GD tanpa dipotong — bentuk segi panjang
     * dipertahankan (public/images/logo fakultas .jpg). Logo dikecilkan agar
     * tetap terbaca pemindai.
     */
    protected function renderQrCode(string $data): string
    {
        return QrCodeFakultas::renderBase64($data);
    }
}
