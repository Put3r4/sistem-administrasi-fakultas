<?php

namespace App\Services;

use App\Enums\JenisBerkas;
use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\KodeSurat;
use App\Enums\ModePenandatanganan;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Enums\StatusPengajuan;
use App\Enums\StatusRelasi;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\Inventaris;
use App\Models\JabatanDosen;
use App\Models\Layanan;
use App\Models\LinimasaPengajuan;
use App\Models\PeminjamanGedung;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\Pengajuan;
use App\Models\ProfilPejabat;
use App\Models\RelasiAkademik;
use App\Models\RiwayatPeminjaman;
use App\Models\User;
use App\Notifications\DokumenDibatalkan;
use App\Notifications\DokumenDiterbitkan;
use App\Notifications\NotifikasiTurnitinMahasiswa;
use App\Notifications\TembusanDokumenTerbit;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PenerbitanService
{
    public function __construct(
        protected PenomoranService $penomoranService,
        protected NormalisasiService $normalisasiService,
        protected PdfRegistry $pdfRegistry
    ) {}

    /**
     * Hasilkan pratinjau PDF dokumen dengan tanda watermark "PRATINJAU".
     * Pratinjau TIDAK menaikkan counter nomor surat.
     */
    public function pratinjau(Pengajuan $pengajuan, User $admin): \Barryvdh\DomPDF\PDF
    {
        if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin, PeranKode::Dekan])) {
            abort(403, 'Hanya Admin Fakultas, Dekan, atau Super Admin yang berwenang menghasilkan pratinjau dokumen.');
        }

        if ($pengajuan->layanan?->kerangka_pdf === 'tanpa_dokumen') {
            abort(400, 'Layanan ini berjenis input-only (tanpa dokumen dinas).');
        }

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
        }

        $mode = $pengajuan->layanan?->mode_penandatanganan ?? ModePenandatanganan::AtasNama;
        $keteranganAn = ($mode === ModePenandatanganan::AtasNama)
            ? 'a.n. Dekan Fakultas Rekayasa Sistem, Kepala Tata Usaha'
            : null;

        // Pejabat Dekan
        $pejabat = ProfilPejabat::with('user')
            ->where('jabatan_struktural', 'like', '%Dekan%')
            ->first();

        $kodeSurat = $pengajuan->layanan->kode_surat_bawaan ?? KodeSurat::SPP;
        $nomorDummy = '[PRATINJAU]/UTS/FRS/'.($kodeSurat instanceof KodeSurat ? $kodeSurat->value : $kodeSurat).'/'.$this->normalisasiService->formatBulanRomawi(now()).'/'.now()->year;

        // QR Code Dummy
        $qrDummy = $this->renderQrCode(url('/verifikasi/pratinjau-dokumen-belum-terbit'));

        $dataView = [
            'judul_dokumen' => 'Pratinjau '.$pengajuan->layanan->nama,
            'nomor_surat' => $nomorDummy,
            'nama_pejabat' => $pejabat?->nama_gelar ?? 'Muhamad Hidayat, Ph.D',
            'nidn_pejabat' => $pejabat?->nidn ?? '0803097102',
            'jabatan_pejabat' => 'Dekan Fakultas Rekayasa Sistem',
            'nama_mahasiswa' => $pemohon['nama'] ?? '-',
            'nim' => $pemohon['nim'] ?? '-',
            'prodi' => $pemohon['prodi'] ?? '-',
            'semester' => $pemohon['semester'] ?? 'V (Lima)',
            'angkatan' => $pemohon['angkatan'] ?? ($pengajuan->user?->profilMahasiswa?->angkatan ?? '2024'),
            'tahun_akademik' => $pemohon['tahun_akademik'] ?? $this->normalisasiService->formatTahunAkademik(),
            'tanggal_terbit' => $this->normalisasiService->formatTanggalPanjang(now()),
            'qr_base64' => $qrDummy,
            'token_verifikasi' => 'PRATINJAU-SEMENTARA',
            'isPratinjau' => true,
            'data_form' => $dataForm,
            'anggota_kelompok' => $anggotaKelompok,
            'judul_penelitian' => $dataForm['judul_penelitian'] ?? $dataForm['judul'] ?? '-',
            'jabatan_tujuan' => $dataForm['jabatan_tujuan'] ?? '-',
            'nama_instansi' => $dataForm['nama_instansi'] ?? $dataForm['instansi'] ?? '-',
            'alamat_instansi' => $dataForm['alamat_instansi'] ?? '-',
            'periode_penelitian' => $periodeKegiatan,
            'periode_magang' => $periodeKegiatan,
            'jenis_pengajuan' => $dataForm['jenis_pengajuan'] ?? 'Personal',
            'kontak_cetak' => $pemohon['kontak_cetak'] ?? ($pemohon['no_hp'] ?? '-'),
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
            'waktu' => $dataForm['waktu'] ?? ($periodeKegiatan !== '-' ? $periodeKegiatan : '-'),
            'pembimbing_1_nama' => ! empty($dataForm['pembimbing_1_id']) ? (User::with('profilDosen')->find($dataForm['pembimbing_1_id'])?->profilDosen?->nama_gelar ?? User::find($dataForm['pembimbing_1_id'])?->name ?? '-') : '-',
            'pembimbing_2_nama' => ! empty($dataForm['pembimbing_2_id']) ? (User::with('profilDosen')->find($dataForm['pembimbing_2_id'])?->profilDosen?->nama_gelar ?? User::find($dataForm['pembimbing_2_id'])?->name ?? '-') : '-',
            'hasil_turnitin' => $snapshot['hasil_turnitin'] ?? ($dataForm['hasil_turnitin'] ?? [
                'persentase_similaritas' => 0,
                'status_kelolosan' => 'LOLOS',
                'pernyataan' => 'LOLOS',
                'kategori' => 'Tidak Terindikasi Plagiat',
                'tanggal_pemeriksaan' => now()->format('d/m/Y'),
                'keterangan_anjuran' => 'Naskah memenuhi syarat indeks kesamaan.',
            ]),
            'judul_tugas' => $dataForm['judul_tugas'] ?? $dataForm['topik_observasi'] ?? $dataForm['judul'] ?? '-',
            'mata_kuliah' => $dataForm['mata_kuliah'] ?? '-',
            'dosen_pengampu' => $this->resolveDosenPengampu($dataForm),
            'periode_observasi' => $periodeKegiatan,
            'data_observasi' => $dataForm['data_yang_dihimpun'] ?? $dataForm['data_observasi'] ?? '-',
            'tujuan_surat' => $dataForm['tujuan_surat'] ?? $dataForm['nama_instansi'] ?? $dataForm['instansi'] ?? 'Pimpinan Instansi',
        ];

        $view = $this->pdfRegistry->viewUntuk($pengajuan->layanan);

        return Pdf::loadView($view, $dataView)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'dpi' => 150,
                'defaultFont' => 'Times-Roman',
            ]);
    }

    /**
     * Hasilkan pratinjau PDF template layanan dengan data placeholder standar.
     * Dapat diakses pemohon/publik bahkan sebelum mengisi formulir permohonan.
     */
    public function pratinjauTemplate(Layanan $layanan): \Barryvdh\DomPDF\PDF
    {
        $pejabat = ProfilPejabat::with('user')
            ->where('jabatan_struktural', 'like', '%Dekan%')
            ->first();

        $kodeSurat = $layanan->kode_surat_bawaan ?? KodeSurat::SPP;
        $kodeStr = $kodeSurat instanceof KodeSurat ? $kodeSurat->value : ($kodeSurat ?: 'SPP');
        $nomorDummy = '[NOMOR SURAT RESMI]/UTS/FRS/'.$kodeStr.'/'.$this->normalisasiService->formatBulanRomawi(now()).'/'.now()->year;

        $qrDummy = $this->renderQrCode(url('/'));

        $mode = $layanan->mode_penandatanganan ?? ModePenandatanganan::AtasNama;
        $keteranganAn = ($mode === ModePenandatanganan::AtasNama)
            ? 'a.n. Dekan Fakultas Rekayasa Sistem, Kepala Tata Usaha'
            : null;

        $pemohon = [
            'nama' => 'Ahmad Dahlan Saputra',
            'nim' => '2201010001',
            'prodi' => 'Teknik Informatika',
            'semester' => 'V (Lima)',
            'angkatan' => '2024',
            'tahun_akademik' => $this->normalisasiService->formatTahunAkademik(),
            'kontak_cetak' => '081234567890',
            'no_hp' => '081234567890',
            'tempat_lahir' => 'Sumbawa Besar',
            'tanggal_lahir' => '15 Mei 2004',
            'alamat' => 'Jl. Raya Olat Maras, Batu Alang, Kec. Moyo Hulu, Kab. Sumbawa, NTB',
        ];

        $dataForm = [
            'judul_penelitian' => 'Analisis Perancangan Sistem Administrasi Fakultas Rekayasa Sistem Berbasis Web Terintegrasi',
            'jabatan_tujuan' => 'Pimpinan Lembaga / Perusahaan',
            'nama_instansi' => 'PT Teknologi Sistem Indonesia',
            'alamat_instansi' => 'Jl. Pendidikan No. 123, Mataram, Nusa Tenggara Barat',
            'tanggal_mulai' => now()->format('Y-m-d'),
            'tanggal_selesai' => now()->addMonths(3)->format('Y-m-d'),
            'jenis_magang' => 'Mandiri / KP',
            'jenis_pengajuan' => 'Personal',
            'alasan_cuti' => 'Mengikuti program pelatihan mandiri dan sertifikasi industri di luar kampus',
            'semester_cuti' => 'Ganjil 2026/2027',
            'lama_cuti' => '1 Semester',
            'alasan_pindah' => 'Mengikuti perpindahan domisili keluarga ke luar daerah',
            'pt_tujuan' => 'Universitas Indonesia',
            'prodi_tujuan' => 'Ilmu Komputer',
            'judul_skripsi' => 'Rancang Bangun Sistem Verifikasi Keaslian Dokumen Akademik Menggunakan Tanda Tangan Digital QR Code',
            'keperluan' => 'Kelengkapan berkas administrasi dan persyaratan beasiswa akademik',
            'keterangan' => 'Keperluan pengurusan berkas administrasi akademik mahasiswa.',
            'sks_ditempuh' => 90,
            'ipk' => '3.75',
            'dosen_pa' => 'Ahmad Dahlan, S.T., M.T.',
            'kaprodi' => 'Yuliadi, M.Kom',
        ];

        $periodeKegiatan = $this->normalisasiService->formatRentangTanggal($dataForm['tanggal_mulai'], $dataForm['tanggal_selesai']);

        $dataView = [
            'judul_dokumen' => 'Pratinjau Format Template - '.$layanan->nama,
            'nomor_surat' => $nomorDummy,
            'nama_pejabat' => $pejabat?->nama_gelar ?? 'Muhamad Hidayat, Ph.D',
            'nidn_pejabat' => $pejabat?->nidn ?? '0803097102',
            'jabatan_pejabat' => 'Dekan Fakultas Rekayasa Sistem',
            'nama_mahasiswa' => $pemohon['nama'],
            'nim' => $pemohon['nim'],
            'prodi' => $pemohon['prodi'],
            'semester' => $pemohon['semester'],
            'angkatan' => $pemohon['angkatan'],
            'tahun_akademik' => $pemohon['tahun_akademik'],
            'tanggal_terbit' => $this->normalisasiService->formatTanggalPanjang(now()),
            'qr_base64' => $qrDummy,
            'token_verifikasi' => 'CONTOH-TEMPLATE',
            'isPratinjau' => true,
            'watermark_teks' => 'CONTOH TEMPLATE DOKUMEN',
            'data_form' => $dataForm,
            'anggota_kelompok' => [],
            'judul_penelitian' => $dataForm['judul_penelitian'],
            'jabatan_tujuan' => $dataForm['jabatan_tujuan'],
            'nama_instansi' => $dataForm['nama_instansi'],
            'alamat_instansi' => $dataForm['alamat_instansi'],
            'periode_penelitian' => $periodeKegiatan,
            'periode_magang' => $periodeKegiatan,
            'jenis_pengajuan' => 'Personal',
            'kontak_cetak' => $pemohon['kontak_cetak'],
            'keterangan_an' => $keteranganAn,
            'pemohon' => $pemohon,
            'cuti_sebelumnya' => null,
            'judul_skripsi' => $dataForm['judul_skripsi'],
            'pembimbing_1_nama' => 'Ahmad Dahlan, S.T., M.T.',
            'pembimbing_2_nama' => 'Yuliadi, M.Kom',
            'hasil_turnitin' => [
                'persentase_similaritas' => 15.0,
                'status_kelolosan' => 'LOLOS',
                'pernyataan' => 'LOLOS',
                'kategori' => 'Tidak Terindikasi Plagiat',
                'tanggal_pemeriksaan' => now()->format('d/m/Y'),
                'keterangan_anjuran' => 'Naskah memenuhi syarat indeks kesamaan dan direkomendasikan untuk melanjutkan ke tahapan akademik berikutnya.',
            ],
        ];

        $view = $this->pdfRegistry->viewUntuk($layanan);

        return Pdf::loadView($view, $dataView)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'dpi' => 150,
                'defaultFont' => 'Times-Roman',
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
        $modeAwal = $pengajuan->layanan?->mode_penandatanganan ?? ModePenandatanganan::AtasNama;
        if (is_string($modeAwal)) {
            $modeAwal = ModePenandatanganan::tryFrom($modeAwal) ?? ModePenandatanganan::AtasNama;
        }

        if ($modeAwal === ModePenandatanganan::PejabatLangsung) {
            if (! $admin->punyaPeran([PeranKode::Dekan, PeranKode::SuperAdmin])) {
                abort(403, 'Layanan ini menggunakan mode penandatanganan Pejabat Langsung, hanya Dekan atau Super Admin yang berwenang menerbitkan.');
            }
        } else {
            if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin, PeranKode::Dekan])) {
                abort(403, 'Hanya Admin Fakultas atau Super Admin yang berwenang menerbitkan dokumen resmi.');
            }
        }

        return DB::transaction(function () use ($pengajuan, $admin) {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::with(['layanan', 'user.profilMahasiswa'])->where('id', $pengajuan->id)->lockForUpdate()->firstOrFail();

            $mode = $locked->layanan?->mode_penandatanganan ?? ModePenandatanganan::AtasNama;
            if (is_string($mode)) {
                $mode = ModePenandatanganan::tryFrom($mode) ?? ModePenandatanganan::AtasNama;
            }

            if ($mode === ModePenandatanganan::PejabatLangsung) {
                if (! $admin->punyaPeran([PeranKode::Dekan, PeranKode::SuperAdmin])) {
                    abort(403, 'Layanan ini menggunakan mode penandatanganan Pejabat Langsung, hanya Dekan atau Super Admin yang berwenang menerbitkan.');
                }
            } else {
                if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin, PeranKode::Dekan])) {
                    abort(403, 'Hanya Admin Fakultas atau Super Admin yang berwenang menerbitkan dokumen resmi.');
                }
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

            // Kasus Khusus Yudisium (M6-6): Validasi Dosen PA dan Admin
            if ($locked->layanan?->slug === 'yudisium' || $locked->layanan?->kode === '15_16') {
                $pendaftaranYudisium = $locked->yudisium;
                if (! $pendaftaranYudisium || $pendaftaranYudisium->status_pa !== 'Disetujui') {
                    throw ValidationException::withMessages([
                        'yudisium' => 'Penerbitan SKL tidak dapat diproses sebelum Dosen PA menyetujui rekomendasi kelulusan Form 06.',
                    ]);
                }
                if (empty($pendaftaranYudisium->ipk_kumulatif) || empty($pendaftaranYudisium->tanggal_lulus)) {
                    throw ValidationException::withMessages([
                        'yudisium' => 'Penerbitan SKL tidak dapat diproses sebelum Admin Fakultas mengisi IPK dan Tanggal Kelulusan.',
                    ]);
                }
            }

            // Jika sudah ada dokumen sah, kembalikan dokumen tersebut
            $dokumenAda = $locked->dokumenSah;
            if ($dokumenAda) {
                return $dokumenAda;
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
            $nomorSurat = $this->penomoranService->alokasiNomor($kodeSurat, now(), $formatKhusus);

            // Token acak 32 karakter untuk verifikasi publik
            $token = Str::random(32);

            // Generate QR Code base64 mengarah ke URL publik /verifikasi/{token}
            $verifikasiUrl = url('/verifikasi/'.$token);
            $qrBase64 = $this->renderQrCode($verifikasiUrl);

            // Data snapshot pemohon yang dibekukan
            $snapshot = $locked->snapshot_data ?? [];
            $pemohon = $snapshot['pemohon'] ?? [
                'nama' => $locked->user?->profilDosen ? ($locked->user->name.($locked->user->profilDosen->gelar ? ', '.$locked->user->profilDosen->gelar : '')) : $locked->user?->name,
                'nim' => $locked->user?->profilMahasiswa?->nim,
                'nidn' => $locked->user?->profilDosen?->nidn,
                'prodi' => $locked->user?->profilMahasiswa?->prodi?->nama ?? $locked->user?->profilDosen?->prodi?->nama,
                'semester' => $this->normalisasiService->formatSemester(5),
                'angkatan' => $locked->user?->profilMahasiswa?->angkatan ?? '2024',
                'tahun_akademik' => $this->normalisasiService->formatTahunAkademik(),
            ];

            $dataForm = $snapshot['data_form'] ?? [];
            $anggotaKelompok = $snapshot['anggota_kelompok'] ?? [];
            if (empty($anggotaKelompok) && $locked->anggotaKelompok->isNotEmpty()) {
                $anggotaKelompok = $locked->anggotaKelompok->map(fn ($a) => [
                    'nama' => $a->nama,
                    'nim' => $a->nim,
                    'prodi' => $a->prodi?->nama ?? ($pemohon['prodi'] ?? '-'),
                    'is_ketua' => $a->is_ketua,
                ])->toArray();
            }

            $periodeKegiatan = '-';
            if (! empty($dataForm['tanggal_mulai']) && ! empty($dataForm['tanggal_selesai'])) {
                $periodeKegiatan = $this->normalisasiService->formatRentangTanggal($dataForm['tanggal_mulai'], $dataForm['tanggal_selesai']);
            }

            $keteranganAn = ($mode === ModePenandatanganan::AtasNama)
                ? 'a.n. Dekan Fakultas Rekayasa Sistem, Kepala Tata Usaha'
                : null;

            $tanggalTerbitFormatted = $this->normalisasiService->formatTanggalPanjang(now());

            $dataView = [
                'judul_dokumen' => $locked->layanan->nama,
                'nomor_surat' => $nomorSurat,
                'nama_pejabat' => $namaPejabat,
                'nidn_pejabat' => $nidnPejabat,
                'jabatan_pejabat' => 'Dekan Fakultas Rekayasa Sistem',
                'nama_mahasiswa' => $pemohon['nama'] ?? '-',
                'nim' => $pemohon['nim'] ?? '-',
                'prodi' => $pemohon['prodi'] ?? '-',
                'semester' => $pemohon['semester'] ?? 'V (Lima)',
                'angkatan' => $pemohon['angkatan'] ?? ($locked->user?->profilMahasiswa?->angkatan ?? '2024'),
                'tahun_akademik' => $pemohon['tahun_akademik'] ?? $this->normalisasiService->formatTahunAkademik(),
                'tanggal_terbit' => $tanggalTerbitFormatted,
                'qr_base64' => $qrBase64,
                'token_verifikasi' => $token,
                'isPratinjau' => false,
                'data_form' => $dataForm,
                'anggota_kelompok' => $anggotaKelompok,
                'judul_penelitian' => $dataForm['judul_penelitian'] ?? $dataForm['judul'] ?? '-',
                'jabatan_tujuan' => $dataForm['jabatan_tujuan'] ?? '-',
                'nama_instansi' => $dataForm['nama_instansi'] ?? $dataForm['instansi'] ?? '-',
                'alamat_instansi' => $dataForm['alamat_instansi'] ?? '-',
                'periode_penelitian' => $periodeKegiatan,
                'periode_magang' => $periodeKegiatan,
                'jenis_pengajuan' => $dataForm['jenis_pengajuan'] ?? 'Personal',
                'kontak_cetak' => $pemohon['kontak_cetak'] ?? ($pemohon['no_hp'] ?? '-'),
                'keterangan_an' => $keteranganAn,
                'pemohon' => $pemohon,
                'cuti_sebelumnya' => $locked->pengajuanSebelumnya,
                'judul_skripsi' => $dataForm['judul_skripsi'] ?? '-',
                'nidn_dosen' => $pemohon['nidn'] ?? ($dataForm['nidn'] ?? '-'),
                'nama_dosen' => $pemohon['nama'] ?? ($dataForm['nama'] ?? '-'),
                'prodi_dosen' => $dataForm['prodi'] ?? ($pemohon['prodi'] ?? '-'),
                'penugasan_sebagai' => $dataForm['penugasan_sebagai'] ?? '-',
                'penyelenggara' => $dataForm['penyelenggara'] ?? '-',
                'tempat' => $dataForm['tempat'] ?? '-',
                'agenda' => $dataForm['agenda'] ?? ($dataForm['agenda_kegiatan'] ?? '-'),
                'waktu' => $dataForm['waktu'] ?? ($periodeKegiatan !== '-' ? $periodeKegiatan : '-'),
                'pembimbing_1_nama' => ! empty($dataForm['pembimbing_1_id']) ? (User::with('profilDosen')->find($dataForm['pembimbing_1_id'])?->profilDosen?->nama_gelar ?? User::find($dataForm['pembimbing_1_id'])?->name ?? '-') : '-',
                'pembimbing_2_nama' => ! empty($dataForm['pembimbing_2_id']) ? (User::with('profilDosen')->find($dataForm['pembimbing_2_id'])?->profilDosen?->nama_gelar ?? User::find($dataForm['pembimbing_2_id'])?->name ?? '-') : '-',
                'hasil_turnitin' => $snapshot['hasil_turnitin'] ?? ($dataForm['hasil_turnitin'] ?? [
                    'persentase_similaritas' => 0,
                    'status_kelolosan' => 'LOLOS',
                    'pernyataan' => 'LOLOS',
                    'kategori' => 'Tidak Terindikasi Plagiat',
                    'tanggal_pemeriksaan' => now()->format('d/m/Y'),
                    'keterangan_anjuran' => 'Naskah memenuhi syarat indeks kesamaan.',
                ]),
                'ipk' => $locked->yudisium?->ipk_kumulatif ?? ($dataForm['ipk'] ?? '-'),
                'tanggal_lulus' => $locked->yudisium?->tanggal_lulus ? $this->normalisasiService->formatTanggalPanjang($locked->yudisium->tanggal_lulus) : ($dataForm['tanggal_lulus'] ?? '-'),
                'judul_tugas' => $dataForm['judul_tugas'] ?? $dataForm['topik_observasi'] ?? $dataForm['judul'] ?? '-',
                'mata_kuliah' => $dataForm['mata_kuliah'] ?? '-',
                'dosen_pengampu' => $this->resolveDosenPengampu($dataForm),
                'periode_observasi' => $periodeKegiatan,
                'data_observasi' => $dataForm['data_yang_dihimpun'] ?? $dataForm['data_observasi'] ?? '-',
                'tujuan_surat' => $dataForm['tujuan_surat'] ?? $dataForm['nama_instansi'] ?? $dataForm['instansi'] ?? 'Pimpinan Instansi',
            ];

            // Render PDF resmi
            $viewPdf = $this->pdfRegistry->viewUntuk($locked->layanan);
            $dompdf = Pdf::loadView($viewPdf, $dataView)
                ->setPaper('a4', 'portrait')
                ->setOptions([
                    'isRemoteEnabled' => true,
                    'isHtml5ParserEnabled' => true,
                    'dpi' => 150,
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
            $namaAsliFile = Str::slug($locked->layanan->nama).'_'.($pemohon['nim'] ?? 'FRS').'.pdf';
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

            $keteranganAn = ($mode === ModePenandatanganan::AtasNama)
                ? 'a.n. Dekan Fakultas Rekayasa Sistem, Kepala Tata Usaha'
                : null;

            $dokumen = Dokumen::create([
                'uuid' => (string) Str::uuid(),
                'pengajuan_id' => $locked->id,
                'nomor_surat' => $nomorSurat,
                'kode_surat' => $kodeSuratVal,
                'nomor_urut' => $nomorUrut,
                'tahun' => $tahunVal,
                'token_qr' => $token,
                'hash_sha256' => $hashSha256,
                'path_berkas' => $relPath,
                'ukuran_bita' => strlen($pdfBinary),
                'mime_type' => 'application/pdf',
                'penandatangan_snapshot' => [
                    'nama' => $namaPejabat,
                    'nidn' => $nidnPejabat,
                    'jabatan' => 'Dekan Fakultas Rekayasa Sistem',
                    'keterangan_an' => $keteranganAn,
                ],
                'tembusan' => [],
                'status' => 'Sah',
                'diterbitkan_oleh' => $admin->id,
                'diterbitkan_pada' => now(),
            ]);

            // Perbarui status pengajuan menjadi Diterbitkan
            $statusAwal = $locked->status->value;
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

            // Catat audit log
            AuditLog::catat(
                'terbitkan_dokumen',
                'dokumen',
                (string) $dokumen->id,
                [
                    'pengajuan_id' => $locked->id,
                    'nomor_dokumen' => $nomorSurat,
                    'token' => $token,
                    'hash_sha256' => $hashSha256,
                ],
                $admin
            );

            // Beritahu pemohon via notifikasi lonceng
            $locked->user?->notify(new DokumenDiterbitkan($dokumen));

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
     * Terbitkan Lembar Disposisi Peminjaman Ruangan secara atomik dengan QR Code 32 karakter dan DomPDF.
     * Bila render gagal, exception akan membatalkan seluruh transaksi persetujuan.
     */
    public function terbitkanDisposisiRuangan(PeminjamanRuangan $peminjaman, User $petugas, ?string $catatan = null): Dokumen
    {
        $peminjaman->load(['ruangan', 'user.profilMahasiswa.prodi', 'user.profilDosen.prodi']);

        $pemohonUser = $peminjaman->user;
        $profilMhs = $pemohonUser?->profilMahasiswa;
        $profilDosen = $pemohonUser?->profilDosen;

        $isMhs = (bool) $profilMhs;
        $identitas = $isMhs ? ($profilMhs->nim ?? '-') : ($profilDosen?->nidn ?? '-');
        $jenisIdentitas = $isMhs ? 'NIM' : 'NIDN';
        $prodi = $isMhs ? ($profilMhs->prodi?->nama ?? 'Fakultas Rekayasa Sistem') : ($profilDosen?->prodi?->nama ?? 'Fakultas Rekayasa Sistem');
        $kontak = $profilMhs?->no_hp ?? $profilDosen?->no_hp ?? '-';

        $dataPemohon = [
            'nama' => $pemohonUser?->name ?? 'Pemohon FRS',
            'identitas' => $identitas,
            'jenis_identitas' => $jenisIdentitas,
            'prodi' => $prodi,
            'kategori' => $peminjaman->kategori ?? 'pribadi',
            'nama_organisasi' => $peminjaman->nama_organisasi,
            'kontak' => $kontak,
        ];

        // Format snapshot penandatangan
        $penandatangan = $this->bangunSnapshotPenandatangan($petugas, $peminjaman->ruangan?->nama);

        // Token acak 32 karakter untuk verifikasi QR
        $token = Str::random(32);
        $qrBase64 = $this->renderQrCode(url('/verifikasi/'.$token));

        $dataView = [
            'judul_dokumen' => 'Lembar Disposisi Peminjaman Ruangan',
            'nomor_surat' => $peminjaman->nomor_peminjaman,
            'pemohon' => $dataPemohon,
            'ruangan' => [
                'nama' => $peminjaman->ruangan?->nama ?? 'Ruangan FRS',
                'kapasitas' => $peminjaman->ruangan?->kapasitas ?? 40,
            ],
            'tanggal_pakai' => $peminjaman->tanggal_pinjam ? $peminjaman->tanggal_pinjam->format('d/m/Y') : '-',
            'jam_mulai' => substr((string) $peminjaman->jam_mulai, 0, 5),
            'jam_selesai' => substr((string) $peminjaman->jam_selesai, 0, 5),
            'durasi_menit' => $peminjaman->durasi_menit,
            'keperluan' => $peminjaman->keperluan,
            'jumlah_peserta' => $peminjaman->jumlah_peserta,
            'catatan' => $catatan ?? $peminjaman->catatan_admin,
            'penandatangan' => $penandatangan,
            'tanggal_terbit' => $this->normalisasiService->formatTanggalPanjang(now()),
            'qr_base64' => $qrBase64,
            'token_verifikasi' => $token,
            'isPratinjau' => false,
        ];

        // Render PDF dengan DomPDF
        $dompdf = Pdf::loadView('pdf.disposisi-ruangan', $dataView)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'dpi' => 150,
                'defaultFont' => 'Times-Roman',
            ]);

        $pdfBinary = $dompdf->output();

        // Simpan ke storage privat
        $tahun = now()->year;
        $bulan = sprintf('%02d', now()->month);
        $namaFileAcak = 'DISP_R_'.strtoupper(Str::random(12)).'.pdf';
        $relPath = "dokumen/{$tahun}/{$bulan}/{$namaFileAcak}";

        Storage::disk('local')->put($relPath, $pdfBinary);
        $hashSha256 = hash('sha256', $pdfBinary);

        // Ambil urutan nomor
        $nomorParts = explode('-', $peminjaman->nomor_peminjaman);
        $nomorUrut = (int) end($nomorParts);

        // Catat ke tabel dokumen
        $dokumen = Dokumen::create([
            'uuid' => (string) Str::uuid(),
            'pengajuan_id' => null,
            'jenis_dokumen' => 'disposisi_ruangan',
            'nomor_surat' => $peminjaman->nomor_peminjaman,
            'kode_surat' => KodeSurat::DISP,
            'nomor_urut' => $nomorUrut,
            'tahun' => $tahun,
            'token_qr' => $token,
            'hash_sha256' => $hashSha256,
            'path_berkas' => $relPath,
            'ukuran_bita' => strlen($pdfBinary),
            'mime_type' => 'application/pdf',
            'penandatangan_snapshot' => $penandatangan,
            'tembusan' => [],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $petugas->id,
            'diterbitkan_pada' => now(),
        ]);

        return $dokumen;
    }

    /**
     * Terbitkan Lembar Disposisi Peminjaman Inventaris secara atomik dengan QR Code 32 karakter dan DomPDF.
     * Bila render gagal, exception akan membatalkan seluruh transaksi persetujuan.
     */
    public function terbitkanDisposisiInventaris(PeminjamanInventaris $peminjaman, User $petugas): Dokumen
    {
        $peminjaman->load([
            'details.inventaris.ruangan',
            'user.profilMahasiswa.prodi',
            'user.profilDosen.prodi',
        ]);

        $pemohonUser = $peminjaman->user;
        $profilMhs = $pemohonUser?->profilMahasiswa;
        $profilDosen = $pemohonUser?->profilDosen;

        $isMhs = (bool) $profilMhs;
        $identitas = $isMhs ? ($profilMhs->nim ?? '-') : ($profilDosen?->nidn ?? '-');
        $jenisIdentitas = $isMhs ? 'NIM' : 'NIDN';
        $prodi = $isMhs ? ($profilMhs->prodi?->nama ?? 'Fakultas Rekayasa Sistem') : ($profilDosen?->prodi?->nama ?? 'Fakultas Rekayasa Sistem');
        $kontak = $profilMhs?->no_hp ?? $profilDosen?->no_hp ?? '-';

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
            ];
        })->all();

        // Format snapshot penandatangan
        $penandatangan = $this->bangunSnapshotPenandatangan($petugas, 'Laboratorium Sarpras FRS');

        // Token acak 32 karakter untuk verifikasi QR
        $token = Str::random(32);
        $qrBase64 = $this->renderQrCode(url('/verifikasi/'.$token));

        $dataView = [
            'judul_dokumen' => 'Lembar Disposisi Peminjaman Inventaris/Sarpras',
            'nomor_surat' => $peminjaman->nomor_peminjaman,
            'pemohon' => $dataPemohon,
            'tanggal_pinjam' => $peminjaman->tanggal_pinjam ? $peminjaman->tanggal_pinjam->format('d/m/Y') : '-',
            'rencana_kembali' => $peminjaman->rencana_kembali ? $peminjaman->rencana_kembali->format('d/m/Y') : '-',
            'keperluan' => $peminjaman->keperluan,
            'items' => $items,
            'penandatangan' => $penandatangan,
            'tanggal_terbit' => $this->normalisasiService->formatTanggalPanjang(now()),
            'qr_base64' => $qrBase64,
            'token_verifikasi' => $token,
            'isPratinjau' => false,
        ];

        // Render PDF dengan DomPDF
        $dompdf = Pdf::loadView('pdf.disposisi-inventaris', $dataView)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'dpi' => 150,
                'defaultFont' => 'Times-Roman',
            ]);

        $pdfBinary = $dompdf->output();

        // Simpan ke storage privat
        $tahun = now()->year;
        $bulan = sprintf('%02d', now()->month);
        $namaFileAcak = 'DISP_B_'.strtoupper(Str::random(12)).'.pdf';
        $relPath = "dokumen/{$tahun}/{$bulan}/{$namaFileAcak}";

        Storage::disk('local')->put($relPath, $pdfBinary);
        $hashSha256 = hash('sha256', $pdfBinary);

        // Ambil urutan nomor
        $nomorParts = explode('-', $peminjaman->nomor_peminjaman);
        $nomorUrut = (int) end($nomorParts);

        // Catat ke tabel dokumen
        $dokumen = Dokumen::create([
            'uuid' => (string) Str::uuid(),
            'pengajuan_id' => null,
            'jenis_dokumen' => 'disposisi_inventaris',
            'nomor_surat' => $peminjaman->nomor_peminjaman,
            'kode_surat' => KodeSurat::DISP,
            'nomor_urut' => $nomorUrut,
            'tahun' => $tahun,
            'token_qr' => $token,
            'hash_sha256' => $hashSha256,
            'path_berkas' => $relPath,
            'ukuran_bita' => strlen($pdfBinary),
            'mime_type' => 'application/pdf',
            'penandatangan_snapshot' => $penandatangan,
            'tembusan' => [],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $petugas->id,
            'diterbitkan_pada' => now(),
        ]);

        return $dokumen;
    }

    /**
     * Susun snapshot data pejabat penandatangan disposisi sesuai Keputusan 9:
     * - Admin Fakultas: a.n. Dekan Fakultas Rekayasa Sistem, Kepala Tata Usaha
     * - Kepala Lab: Kepala Laboratorium {nama_lab}
     */
    protected function bangunSnapshotPenandatangan(User $petugas, ?string $namaFasilitas = null): array
    {
        $petugas->load(['profilDosen', 'jabatanAktif.prodi']);

        // Jika petugas menandatangani sebagai Admin Fakultas / Super Admin
        if ($petugas->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin])) {
            $nidn = $petugas->profilDosen?->nidn;
            $nip = $petugas->profilDosen?->nip;

            return [
                'nama' => $petugas->name,
                'nip' => $nip,
                'nidn' => $nidn,
                'jabatan' => 'Kepala Tata Usaha',
                'keterangan_an' => 'a.n. Dekan Fakultas Rekayasa Sistem, Kepala Tata Usaha',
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
            'jabatan' => $namaLab,
            'keterangan_an' => null, // Langsung atas nama Kepala Lab
        ];
    }

    /**
     * Batalkan dokumen resmi yang telah diterbitkan (khusus Admin Fakultas, Dekan, atau Super Admin).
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

            if (! $lockedDokumen->isSah()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya dokumen berstatus Sah yang dapat dibatalkan.',
                ]);
            }

            $lockedDokumen->status = StatusDokumen::Dibatalkan;
            $lockedDokumen->dibatalkan_oleh = $pejabat->id;
            $lockedDokumen->dibatalkan_pada = now();
            $lockedDokumen->alasan_pembatalan = $alasan;
            $lockedDokumen->save();

            // 1. Dokumen Pengajuan Layanan M3
            if ($lockedDokumen->pengajuan_id) {
                // Kunci berkas fisik agar tidak dapat diunduh pemohon
                Berkas::where('pengajuan_id', $lockedDokumen->pengajuan_id)
                    ->where('jenis', JenisBerkas::DokumenTerbit->value)
                    ->update(['aktif' => false]);

                $pengajuan = $lockedDokumen->pengajuan;
                if ($pengajuan) {
                    $statusLama = $pengajuan->status->value;
                    $pengajuan->status = StatusPengajuan::Dibatalkan;
                    $pengajuan->save();

                    $peranPelaku = $pejabat->punyaPeran(PeranKode::AdminFakultas) ? 'admin_fakultas' : ($pejabat->punyaPeran(PeranKode::SuperAdmin) ? 'super_admin' : 'dekan');

                    LinimasaPengajuan::create([
                        'pengajuan_id' => $pengajuan->id,
                        'status_dari' => $statusLama,
                        'status_ke' => StatusPengajuan::Dibatalkan->value,
                        'pelaku_id' => $pejabat->id,
                        'peran_pelaku' => $peranPelaku,
                        'aksi' => 'Dokumen Dibatalkan',
                        'catatan' => "Dokumen nomor {$lockedDokumen->nomor_surat} dicabut/dibatalkan oleh {$pejabat->name}. Alasan: {$alasan}",
                        'created_at' => now(),
                    ]);

                    // Notifikasi ke pemohon
                    $pengajuan->user?->notify(new DokumenDibatalkan($lockedDokumen, $alasan));
                }
            }

            // 2. Dokumen Disposisi Peminjaman Ruangan M4
            if ($lockedDokumen->peminjamanRuangan) {
                $peminjamanR = $lockedDokumen->peminjamanRuangan;
                $statusLama = $peminjamanR->status instanceof StatusPeminjamanRuangan ? $peminjamanR->status->value : (string) $peminjamanR->status;

                $peminjamanR->update([
                    'status' => StatusPeminjamanRuangan::Dibatalkan,
                    'alasan_penolakan' => $alasan,
                ]);

                RiwayatPeminjaman::catat(
                    jenis: 'ruangan',
                    peminjamanId: $peminjamanR->id,
                    dari: $statusLama,
                    ke: StatusPeminjamanRuangan::Dibatalkan->value,
                    pelaku: $pejabat,
                    catatan: "Dokumen lembar disposisi dicabut oleh pimpinan fakultas. Alasan: {$alasan}"
                );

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

                        $peminjamanInv->update([
                            'status' => StatusPeminjamanInventaris::Dibatalkan,
                        ]);

                        RiwayatPeminjaman::catat(
                            jenis: 'inventaris',
                            peminjamanId: $peminjamanInv->id,
                            dari: $statusLama,
                            ke: StatusPeminjamanInventaris::Dibatalkan->value,
                            pelaku: $pejabat,
                            catatan: "Dokumen disposisi dicabut oleh pimpinan sebelum serah terima. Alasan: {$alasan}. Seluruh alokasi stok dipulihkan."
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
                ],
                $pejabat
            );

            return $lockedDokumen;
        });
    }

    /**
     * Terbitkan 2 dokumen dinas (PP & PIK) secara atomik untuk layanan peminjaman gedung luar.
     */
    public function terbitkanPeminjamanGedungAtomik(Pengajuan $pengajuan, User $admin): PeminjamanGedung
    {
        if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin, PeranKode::Dekan])) {
            abort(403, 'Hanya Admin Fakultas, Dekan, atau Super Admin yang berwenang menerbitkan dokumen peminjaman gedung.');
        }

        return DB::transaction(function () use ($pengajuan, $admin) {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::with(['layanan', 'user.profilMahasiswa', 'user.profilDosen', 'peminjamanGedung'])->where('id', $pengajuan->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== StatusPengajuan::Disetujui && $locked->status !== StatusPengajuan::Diterbitkan) {
                throw ValidationException::withMessages([
                    'status' => "Pengajuan dengan status '{$locked->status->value}' tidak dapat diterbitkan. Permohonan harus disetujui terlebih dahulu.",
                ]);
            }

            if ($locked->peminjamanGedung && $locked->peminjamanGedung->dokumen_pengantar_id && $locked->peminjamanGedung->dokumen_izin_id) {
                return $locked->peminjamanGedung;
            }

            // Ambil data pejabat dekan
            $pejabat = ProfilPejabat::with('user')
                ->where('jabatan_struktural', 'like', '%Dekan%')
                ->first();

            $namaPejabat = $pejabat?->nama_gelar ?? 'Muhamad Hidayat, Ph.D';
            $nidnPejabat = $pejabat?->nidn ?? '0803097102';

            $snapshot = $locked->snapshot_data ?? [];
            $dataForm = $snapshot['data_form'] ?? [];
            $pemohon = $snapshot['pemohon'] ?? [
                'nama' => $locked->user?->name,
                'nim' => $locked->user?->profilMahasiswa?->nim,
                'prodi' => $locked->user?->profilMahasiswa?->prodi?->nama,
            ];

            $jenisPemohon = $dataForm['jenis_pemohon'] ?? 'perorangan';
            $namaOrmawa = $dataForm['nama_ormawa'] ?? null;
            $namaPenyelenggara = ($jenisPemohon === 'ormawa' && ! empty($namaOrmawa)) ? $namaOrmawa : ($pemohon['nama'] ?? $locked->user?->name);
            $namaPj = $pemohon['nama'] ?? $locked->user?->name;
            $nomorIdentitasPj = $pemohon['nim'] ?? ($pemohon['nidn'] ?? ($dataForm['nim'] ?? '-'));
            $prodiPj = $pemohon['prodi'] ?? ($dataForm['prodi'] ?? '-');
            $kontakPj = $pemohon['kontak_cetak'] ?? ($pemohon['no_hp'] ?? ($dataForm['no_hp'] ?? '-'));
            $namaGedung = $dataForm['nama_gedung'] ?? 'Gedung Rektorat UTS';
            $ruanganDigunakan = $dataForm['ruangan_digunakan'] ?? 'Ruang Aula Utama';
            $agendaKegiatan = $dataForm['agenda_kegiatan'] ?? ($dataForm['agenda'] ?? '-');
            $tanggalMulai = $dataForm['tanggal_mulai'] ?? now()->format('Y-m-d');
            $tanggalSelesai = $dataForm['tanggal_selesai'] ?? $tanggalMulai;
            $rentangTanggal = $this->normalisasiService->formatRentangTanggal($tanggalMulai, $tanggalSelesai);
            $waktu = $dataForm['waktu'] ?? (! empty($dataForm['waktu_mulai']) ? ($dataForm['waktu_mulai'].' - '.($dataForm['waktu_selesai'] ?? 'Selesai').' WITA') : '08.00 - Selesai WITA');
            $pejabatTujuanNama = $dataForm['pejabat_tujuan_nama'] ?? ($dataForm['nama_pejabat_pengelola'] ?? 'Pimpinan Pengelola Gedung');
            $pejabatTujuanJabatan = $dataForm['pejabat_tujuan_jabatan'] ?? ($dataForm['jabatan_pejabat_pengelola'] ?? 'Kepala Bagian Umum & Sarpras');
            $instansiTujuanAlamat = $dataForm['instansi_tujuan_alamat'] ?? ($dataForm['alamat_instansi'] ?? 'Universitas Teknologi Sumbawa');

            $tanggalTerbitFormatted = $this->normalisasiService->formatTanggalPanjang(now());

            // 1. Dokumen 1: Surat Permohonan Peminjaman Gedung (PP)
            $nomorPP = $this->penomoranService->alokasiNomor(KodeSurat::PP, now());
            $tokenPP = Str::random(32);
            $qrBase64PP = $this->renderQrCode(url('/verifikasi/'.$tokenPP));

            $dataViewPP = [
                'judul_dokumen' => 'Surat Permohonan Peminjaman Gedung',
                'nomor_surat' => $nomorPP,
                'nama_pejabat' => $namaPejabat,
                'nidn_pejabat' => $nidnPejabat,
                'jabatan_pejabat' => 'Dekan Fakultas Rekayasa Sistem',
                'tanggal_terbit' => $tanggalTerbitFormatted,
                'qr_base64' => $qrBase64PP,
                'token_verifikasi' => $tokenPP,
                'pejabat_tujuan_nama' => $pejabatTujuanNama,
                'pejabat_tujuan_jabatan' => $pejabatTujuanJabatan,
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
                    'dpi' => 150,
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
                'nomor_urut' => $nomorUrutPP,
                'tahun' => $tahunPP,
                'token_qr' => $tokenPP,
                'hash_sha256' => hash('sha256', $binaryPP),
                'path_berkas' => $pathPP,
                'ukuran_bita' => strlen($binaryPP),
                'mime_type' => 'application/pdf',
                'penandatangan_snapshot' => [
                    'nama' => $namaPejabat,
                    'nidn' => $nidnPejabat,
                    'jabatan' => 'Dekan Fakultas Rekayasa Sistem',
                    'keterangan_an' => 'a.n. Dekan Fakultas Rekayasa Sistem, Kepala Tata Usaha',
                ],
                'tembusan' => [],
                'status' => StatusDokumen::Sah,
                'diterbitkan_oleh' => $admin->id,
                'diterbitkan_pada' => now(),
            ]);

            // 2. Dokumen 2: Surat Pemberian Izin Kegiatan (PIK)
            $nomorPIK = $this->penomoranService->alokasiNomor(KodeSurat::PIK, now());
            $tokenPIK = Str::random(32);
            $qrBase64PIK = $this->renderQrCode(url('/verifikasi/'.$tokenPIK));

            $dataViewPIK = [
                'judul_dokumen' => 'Surat Pemberian Izin Kegiatan',
                'nomor_surat' => $nomorPIK,
                'nama_pejabat' => $namaPejabat,
                'nidn_pejabat' => $nidnPejabat,
                'jabatan_pejabat' => 'Dekan Fakultas Rekayasa Sistem',
                'tanggal_terbit' => $tanggalTerbitFormatted,
                'qr_base64' => $qrBase64PIK,
                'token_verifikasi' => $tokenPIK,
                'nama_penyelenggara' => $namaPenyelenggara,
                'nama_pj' => $namaPj,
                'nomor_identitas_pj' => $nomorIdentitasPj,
                'prodi_pj' => $prodiPj,
                'kontak_pj' => $kontakPj,
                'agenda_kegiatan' => $agendaKegiatan,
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
                    'dpi' => 150,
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
                'nomor_urut' => $nomorUrutPIK,
                'tahun' => $tahunPIK,
                'token_qr' => $tokenPIK,
                'hash_sha256' => hash('sha256', $binaryPIK),
                'path_berkas' => $pathPIK,
                'ukuran_bita' => strlen($binaryPIK),
                'mime_type' => 'application/pdf',
                'penandatangan_snapshot' => [
                    'nama' => $namaPejabat,
                    'nidn' => $nidnPejabat,
                    'jabatan' => 'Dekan Fakultas Rekayasa Sistem',
                    'keterangan_an' => 'a.n. Dekan Fakultas Rekayasa Sistem, Kepala Tata Usaha',
                ],
                'tembusan' => [],
                'status' => StatusDokumen::Sah,
                'diterbitkan_oleh' => $admin->id,
                'diterbitkan_pada' => now(),
            ]);

            // 3. Catat entri PeminjamanGedung
            $peminjamanGedung = PeminjamanGedung::updateOrCreate(
                ['pengajuan_id' => $locked->id],
                [
                    'dokumen_pengantar_id' => $dokumenPP->id,
                    'dokumen_izin_id' => $dokumenPIK->id,
                    'jenis_pemohon' => $jenisPemohon,
                    'nama_ormawa' => $namaOrmawa,
                    'nama_gedung' => $namaGedung,
                    'ruangan_digunakan' => $ruanganDigunakan,
                    'agenda_kegiatan' => $agendaKegiatan,
                    'tanggal_mulai' => $tanggalMulai,
                    'waktu_mulai' => $dataForm['waktu_mulai'] ?? null,
                    'tanggal_selesai' => $tanggalSelesai,
                    'waktu_selesai' => $dataForm['waktu_selesai'] ?? null,
                    'pejabat_tujuan_nama' => $pejabatTujuanNama,
                    'pejabat_tujuan_jabatan' => $pejabatTujuanJabatan,
                    'instansi_tujuan_alamat' => $instansiTujuanAlamat,
                ]
            );

            // 4. Update status pengajuan
            $locked->status = StatusPengajuan::Diterbitkan;
            $locked->save();

            // 5. Linimasa & Audit Log
            LinimasaPengajuan::create([
                'pengajuan_id' => $locked->id,
                'status_dari' => StatusPengajuan::Disetujui->value,
                'status_ke' => StatusPengajuan::Diterbitkan->value,
                'pelaku_id' => $admin->id,
                'peran_pelaku' => 'admin_fakultas',
                'aksi' => 'Dokumen Peminjaman Gedung Diterbitkan Atomik',
                'catatan' => "Dua dokumen resmi diterbitkan: Surat Permohonan Gedung ({$nomorPP}) dan Surat Izin Kegiatan ({$nomorPIK}).",
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'terbitkan_peminjaman_gedung_atomik',
                'pengajuan',
                (string) $locked->id,
                [
                    'nomor_pp' => $nomorPP,
                    'nomor_pik' => $nomorPIK,
                    'gedung' => $namaGedung,
                ],
                $admin
            );

            return $peminjamanGedung;
        });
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
     * Render kode QR dalam format PNG base64 untuk stabilitas rendering Dompdf.
     */
    protected function renderQrCode(string $data): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'scale' => 3,
        ]);

        return (new QRCode($options))->render($data);
    }
}
