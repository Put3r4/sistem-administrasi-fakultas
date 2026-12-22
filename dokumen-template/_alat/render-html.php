<?php

/**
 * Merender seluruh view Blade dokumen (resources/views/pdf) menjadi HTML
 * dengan data contoh, TANPA watermark pratinjau.
 *
 * Pemakaian: php render-html.php <folder-keluaran>
 * Berkas HTML ini dipakai oleh bangun-docx.py untuk menghasilkan berkas Word.
 */

use App\Services\PenerbitanService;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$keluaran = $argv[1] ?? sys_get_temp_dir().'/dokumen-template-html';
if (! is_dir($keluaran)) {
    mkdir($keluaran, 0777, true);
}

$tanggalTerbit = now()->locale('id')->translatedFormat('d F Y');
$diterbitkanPada = now();
$qrOptions = new QROptions([
    'outputInterface' => QRGdImagePNG::class,
    'eccLevel' => EccLevel::H,
    'addLogoSpace' => true,
    'logoSpaceWidth' => 7,
    'logoSpaceHeight' => 7,
    'scale' => 15,
    'quietzoneSize' => 1,
]);
$qrBase64 = (new QRCode($qrOptions))->render('https://contoh-verifikasi.invalid/verifikasi/CONTOH');
$qr = $qrBase64;
$logoPath = __DIR__.'/../../public/images/logo fakultas .jpg';
if (file_exists($logoPath) && str_starts_with($qrBase64, 'data:image/png;base64,')) {
    $qrBinary = base64_decode(substr($qrBase64, strrpos($qrBase64, ',') + 1));
    $qrImage = @imagecreatefromstring($qrBinary);
    $logoImage = @imagecreatefromstring((string) file_get_contents($logoPath));
    if ($qrImage instanceof GdImage && $logoImage instanceof GdImage) {
        $qrWidth = imagesx($qrImage);
        $qrHeight = imagesy($qrImage);
        $logoWidth = imagesx($logoImage);
        $logoHeight = imagesy($logoImage);
        $maxWidth = (int) round($qrWidth * 0.30);
        $maxHeight = (int) round($qrHeight * 0.30);
        $scale = min($maxWidth / $logoWidth, $maxHeight / $logoHeight);
        $logoDisplayWidth = max(1, (int) round($logoWidth * $scale));
        $logoDisplayHeight = max(1, (int) round($logoHeight * $scale));
        $padding = max(6, (int) round($logoDisplayWidth * 0.10));
        $totalWidth = $logoDisplayWidth + ($padding * 2);
        $totalHeight = $logoDisplayHeight + ($padding * 2);
        $centerX = intdiv($qrWidth - $totalWidth, 2);
        $centerY = intdiv($qrHeight - $totalHeight, 2);
        $white = imagecolorallocate($qrImage, 255, 255, 255);
        imagefilledrectangle($qrImage, $centerX, $centerY, $centerX + $totalWidth - 1, $centerY + $totalHeight - 1, $white);
        imagecopyresampled($qrImage, $logoImage, $centerX + $padding, $centerY + $padding, 0, 0, $logoDisplayWidth, $logoDisplayHeight, $logoWidth, $logoHeight);
        ob_start();
        imagepng($qrImage);
        $qr = 'data:image/png;base64,'.base64_encode(ob_get_clean());
        imagedestroy($logoImage);
        imagedestroy($qrImage);
    }
}

$pejabat = [
    'nama_pejabat' => 'Muhamad Hidayat, Ph.D',
    'nidn_pejabat' => '0803097102',
    'jabatan_pejabat' => 'Dekan Fakultas Rekayasa Sistem',
    'keterangan_an' => 'a.n. Dekan Fakultas Rekayasa Sistem oleh Admin Fakultas',
];

$pemohon = [
    'nama' => 'Ahmad Dahlan Saputra',
    'nim' => '2201010001',
    'prodi' => 'Teknik Informatika',
    'semester' => 'V (Lima)',
    'angkatan' => '2022',
    'tahun_akademik' => 'Ganjil 2026/2027',
    'kontak_cetak' => '081234567890',
    'no_hp' => '081234567890',
    'alamat' => 'Jl. Raya Olat Maras, Batu Alang, Kec. Moyo Hulu, Kab. Sumbawa, NTB',
];

$dataForm = [
    'judul_penelitian' => 'Analisis Perancangan Sistem Administrasi Fakultas Rekayasa Sistem Berbasis Web Terintegrasi',
    'pencantuman_penerima' => 'instansi',
    'nama_instansi' => 'PT Teknologi Sistem Indonesia',
    'alamat_instansi' => 'Jl. Pendidikan No. 123, Mataram, Nusa Tenggara Barat',
    'instansi_tujuan' => 'PT Teknologi Sistem Indonesia',
    'rincian_data' => 'Data statistik, profil lembaga, dan dokumen pendukung untuk keperluan penelitian akademik tahun 2024-2026',
    'tempat_kunjungan' => 'PT Amman Mineral',
    'alamat_perusahaan' => 'Kawasan Industri Batu Hijau, Sumbawa Barat, Nusa Tenggara Barat',
    'tujuan_kunjungan' => 'Kunjungan studi dan observasi lapangan',
    'tanggal_kunjungan' => '20 Desember 2026',
    'keperluan_rekomendasi' => 'Mengikuti program kerja sama dan pertukaran mahasiswa',
    'jenis_magang' => 'Mandiri / KP',
    'alasan_cuti' => 'Mengikuti program pelatihan mandiri dan sertifikasi industri di luar kampus',
    'durasi_semester' => '1 Semester',
    'semester_mulai' => 'Ganjil',
    'tahun_akademik_mulai' => '2026/2027',
    'sks_lulus' => 90,
    'ipk' => '3.75',
    'semester_aktif' => 'Ganjil',
    'tahun_akademik_aktif' => '2027/2028',
    'kategori_pemohon' => 'Cuti Resmi',
    'nomor_surat_cuti' => '0123/UTS/FRS/SKCA/XI/2026',
    'alasan_pengaktifan' => 'Telah menyelesaikan masa cuti dan siap mengikuti seluruh kegiatan perkuliahan semester aktif.',
    'universitas_tujuan' => 'Universitas Indonesia',
    'prodi_tujuan' => 'Ilmu Komputer',
    'semester_pindah' => 'Ganjil',
    'tahun_akademik_pindah' => '2027/2028',
    'alasan_pindah' => 'Mengikuti perpindahan domisili keluarga ke luar daerah.',
];

$periode = '30 November 2026 s.d. 28 Februari 2027';

$umum = array_merge($pejabat, [
    'judul_dokumen' => 'Dokumen',
    'nomor_surat' => '0123/UTS/FRS/SPP/XI/2026',
    'nama_mahasiswa' => $pemohon['nama'],
    'nim' => $pemohon['nim'],
    'prodi' => $pemohon['prodi'],
    'semester' => $pemohon['semester'],
    'angkatan' => $pemohon['angkatan'],
    'tahun_akademik' => $pemohon['tahun_akademik'],
    'tanggal_terbit' => $tanggalTerbit,
    'diterbitkan_pada' => $diterbitkanPada,
    'qr_base64' => $qr,
    'token_verifikasi' => 'CONTOHTOKENVERIFIKASI',
    'isPratinjau' => false,
    'data_form' => $dataForm,
    'anggota_kelompok' => [],
    'judul_penelitian' => $dataForm['judul_penelitian'],
    'pencantuman_penerima' => 'instansi',
    'penerima_jabatan' => '',
    'penerima_nama' => '',
    'penerima_gedung' => PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
    'tujuan_gedung_kustom' => false,
    'nama_instansi' => $dataForm['nama_instansi'],
    'instansi_tujuan' => $dataForm['instansi_tujuan'],
    'alamat_instansi' => $dataForm['alamat_instansi'],
    'rincian_data' => $dataForm['rincian_data'],
    'tempat_kunjungan' => $dataForm['tempat_kunjungan'],
    'alamat_perusahaan' => $dataForm['alamat_perusahaan'],
    'tujuan_kunjungan' => $dataForm['tujuan_kunjungan'],
    'tanggal_kunjungan' => $dataForm['tanggal_kunjungan'],
    'keperluan_rekomendasi' => $dataForm['keperluan_rekomendasi'],
    'atas_nama' => 'Perorangan',
    'is_atas_nama_prodi' => false,
    'is_dosen_pribadi' => false,
    'nama_program_studi' => $pemohon['prodi'],
    'jabatan_pengaju_prodi' => 'Ketua Program Studi',
    'nama_pengaju_prodi' => $pemohon['nama'],
    'nidn_pengaju_prodi' => '0803097102',
    'periode_penelitian' => $periode,
    'periode_magang' => $periode,
    'jenis_pengajuan' => 'Personal',
    'kontak_cetak' => $pemohon['kontak_cetak'],
    'pemohon' => $pemohon,
    'cuti_sebelumnya' => null,
    'judul_skripsi' => 'Rancang Bangun Sistem Verifikasi Keaslian Dokumen Akademik Menggunakan Tanda Tangan Digital QR Code',
    'pembimbing_1_nama' => 'Ahmad Dahlan, S.T., M.T.',
    'pembimbing_2_nama' => 'Yuliadi, M.Kom',
    'hasil_turnitin' => [
        'persentase_similaritas' => 15,
        'status_kelolosan' => 'LOLOS',
        'pernyataan' => 'LOLOS',
        'kategori' => 'Tidak Terindikasi Plagiat',
        'tanggal_pemeriksaan' => now()->format('d/m/Y'),
        'keterangan_anjuran' => 'Naskah memenuhi syarat indeks kesamaan dan direkomendasikan untuk melanjutkan ke tahapan akademik berikutnya.',
    ],
    'ipk' => '3.75',
    'tanggal_lulus' => '30 November 2026',
    'judul_tugas' => 'Observasi Penerapan Sistem Informasi pada Layanan Administrasi',
    'mata_kuliah' => 'Analisis dan Perancangan Sistem',
    'dosen_pengampu' => 'Ahmad Dahlan, S.T., M.T.',
    'periode_observasi' => $periode,
    'data_observasi' => 'Alur layanan administrasi, dokumen pendukung, dan hasil wawancara dengan petugas.',
    'tujuan_surat' => 'PT Teknologi Sistem Indonesia',
    'nidn_dosen' => '0812345678',
    'nama_dosen' => 'Ahmad Dahlan, S.T., M.T.',
    'prodi_dosen' => 'Teknik Informatika',
    'penugasan_sebagai' => 'Narasumber',
    'penyelenggara' => 'Universitas Teknologi Sumbawa',
    'tempat' => 'Aula Utama Universitas Teknologi Sumbawa',
    'agenda' => 'Seminar Nasional Teknologi Informasi',
    'waktu' => $periode,
    'kegiatan_penelitian' => 'Pengambilan data laboratorium dan pengujian material komposit serat sisal',
    'tema_pengabdian' => 'Penerapan Teknologi Energi Terbarukan IoT bagi Masyarakat Desa Mitra',
    'bentuk_kegiatan' => 'Pelatihan instalasi perangkat monitoring energi dan pendampingan masyarakat',
    'sumber_dana' => 'Hibah Pengabdian Internal FRS Universitas Teknologi Sumbawa',
    'periode_kegiatan' => $periode,
]);

$anggota = [
    ['nama' => 'Ahmad Dahlan Saputra', 'nim' => '2201010001', 'prodi' => 'Teknik Informatika', 'is_ketua' => true],
    ['nama' => 'Siti Aminah', 'nim' => '2201010002', 'prodi' => 'Teknik Informatika', 'is_ketua' => false],
    ['nama' => 'Budi Santoso', 'nim' => '2201010003', 'prodi' => 'Teknik Informatika', 'is_ketua' => false],
];

$penandatanganTu = [
    'nama' => 'Siti Rahmawati, S.Kom',
    'nip' => '198501012010012001',
    'nidn' => null,
    'jabatan' => 'Dekan Fakultas Rekayasa Sistem',
    'keterangan_an' => 'a.n. Dekan Fakultas Rekayasa Sistem oleh Admin Fakultas',
];

$pemohonDisposisi = [
    'nama' => 'Ahmad Dahlan Saputra',
    'identitas' => '2201010001',
    'jenis_identitas' => 'NIM',
    'prodi' => 'Teknik Informatika',
    'kategori' => 'ormawa',
    'nama_organisasi' => 'Himpunan Mahasiswa Teknik Informatika',
    'kontak' => '081234567890',
];

$gedung = [
    'nama_penyelenggara' => 'Himpunan Mahasiswa Teknik Informatika',
    'nama_gedung' => 'Gedung Rektorat UTS',
    'ruangan_digunakan' => 'Ruang Aula Utama',
    'agenda_kegiatan' => 'Seminar Nasional Teknologi Informasi',
    'rentang_tanggal' => '15 - 16 Desember 2026',
    'waktu' => '08.00 - 16.00 WITA',
    'nama_pj' => 'Ahmad Dahlan Saputra',
    'kontak_pj' => '081234567890',
    'label_identitas_pj' => 'NIM',
    'nomor_identitas_pj' => '2201010001',
    'prodi_pj' => 'Teknik Informatika',
    'pencantuman_penerima' => 'instansi',
    'penerima_jabatan' => '',
    'penerima_nama' => '',
    'penerima_gedung' => PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
    'tujuan_gedung_kustom' => false,
    'instansi_tujuan_alamat' => '',
    'nomor_surat_ormawa' => '359/HMIT.UTS/IZK/XI/2026',
];

/** @var array<string, array{view: string, data: array<string, mixed>}> */
$dokumen = [
    '05-surat-tugas-dosen' => ['pdf.layanan-surat-tugas-dosen', [
        'nomor_surat' => '0124/UTS/FRS/ST/XI/2026',
        'waktu' => '10 Desember 2026, 08.00 – 16.00 WITA',
    ]],
    '05-surat-izin-penelitian-dosen' => ['pdf.layanan-izin-penelitian-dosen', ['nomor_surat' => '0129/UTS/FRS/AK/XI/2026']],
    '05-surat-izin-pengabdian-dosen' => ['pdf.layanan-izin-pengabdian-dosen', ['nomor_surat' => '0130/UTS/FRS/SPP/XI/2026']],
    '05-surat-permohonan-data-penelitian' => ['pdf.layanan-05-data-penelitian', ['nomor_surat' => '0131/UTS/FRS/SPP/XI/2026']],
    '05-surat-izin-kunjungan-industri' => ['pdf.layanan-05-kunjungan-industri', ['nomor_surat' => '0132/UTS/FRS/SPP/XI/2026']],
    '05-surat-izin-kunjungan-industri-prodi' => ['pdf.layanan-05-kunjungan-industri', [
        'nomor_surat' => '0132/UTS/FRS/SPP/XI/2026',
        'atas_nama' => 'Program Studi',
        'is_atas_nama_prodi' => true,
        'is_dosen_pribadi' => false,
        'nama_program_studi' => 'Teknik Informatika',
        'jabatan_pengaju_prodi' => 'Ketua Program Studi',
        'nama_pengaju_prodi' => 'Rodianto, S.Kom., M.Kom',
        'nidn_pengaju_prodi' => '0812345678',
    ]],
    '05-surat-rekomendasi-prodi' => ['pdf.layanan-05-rekomendasi-prodi', ['nomor_surat' => '0133/UTS/FRS/SPP/XI/2026']],
    '05-surat-rekomendasi-prodi-dosen' => ['pdf.layanan-05-rekomendasi-prodi', [
        'nomor_surat' => '0133/UTS/FRS/SPP/XI/2026',
        'atas_nama' => 'Perorangan',
        'is_atas_nama_prodi' => false,
        'is_dosen_pribadi' => true,
        'nama_dosen' => 'Ahmad Dahlan, S.T., M.T.',
        'nidn_dosen' => '0812345678',
        'prodi_dosen' => 'Teknik Informatika',
        'keperluan_rekomendasi' => 'Mengikuti seleksi hibah penelitian dan kegiatan visiting lecturer',
    ]],
    '05-surat-rekomendasi-prodi-prodi' => ['pdf.layanan-05-rekomendasi-prodi', [
        'nomor_surat' => '0133/UTS/FRS/SPP/XI/2026',
        'atas_nama' => 'Program Studi',
        'is_atas_nama_prodi' => true,
        'is_dosen_pribadi' => false,
        'nama_program_studi' => 'Teknik Informatika',
        'jabatan_pengaju_prodi' => 'Ketua Program Studi',
        'nama_pengaju_prodi' => 'Rodianto, S.Kom., M.Kom',
        'nidn_pengaju_prodi' => '0812345678',
        'keperluan_rekomendasi' => 'Pengajuan kerja sama program studi dan pendampingan akreditasi',
    ]],
    '06-surat-pengantar-penelitian-tugas-akhir' => ['pdf.layanan-06-penelitian-ta', []],
    '07-surat-pengantar-observasi-mata-kuliah-personal' => ['pdf.layanan-observasi', ['jenis_pengajuan' => 'Mandiri']],
    '07-surat-pengantar-observasi-mata-kuliah-kelompok' => ['pdf.layanan-observasi', ['jenis_pengajuan' => 'Kelompok', 'anggota_kelompok' => $anggota]],
    '08-surat-pengantar-magang-personal' => ['pdf.layanan-08-magang', ['jenis_pengajuan' => 'Personal']],
    '08-surat-pengantar-magang-kelompok' => ['pdf.layanan-08-magang', ['jenis_pengajuan' => 'Kelompok', 'anggota_kelompok' => $anggota]],
    '09-surat-keterangan-aktif-kuliah' => ['pdf.layanan-09-aktif-kuliah', ['nomor_surat' => '0125/UTS/FRS/SKAK/XI/2026']],
    '10-formulir-cuti-akademik' => ['pdf.layanan-10-cuti-akademik', []],
    '11-formulir-aktif-kembali' => ['pdf.layanan-11-aktif-kembali', []],
    '12-formulir-pindah-universitas' => ['pdf.layanan-12-pindah-universitas', []],
    '13-surat-keterangan-hasil-uji-turnitin' => ['pdf.layanan-13-turnitin', []],
    '15-surat-keterangan-lulus' => ['pdf.layanan-skl', ['nomor_surat' => '0126/UTS/FRS/SKL/XI/2026']],
    'peminjaman-gedung-1-surat-permohonan' => ['pdf.gedung-permohonan-peminjaman', $gedung + ['nomor_surat' => '0127/UTS/FRS/PP/XI/2026']],
    'peminjaman-gedung-2-surat-izin-kegiatan' => ['pdf.gedung-izin-kegiatan', $gedung + ['nomor_surat' => '0128/UTS/FRS/PIK/XI/2026']],
    'disposisi-peminjaman-ruangan' => ['pdf.disposisi-ruangan', $pejabat + [
        'judul_dokumen' => 'Lembar Disposisi Peminjaman Ruangan',
        'nomor_surat' => 'DISP-R-2026-0001',
        'pemohon' => $pemohonDisposisi,
        'ruangan' => ['nama' => 'Ruang Seminar FRS'],
        'tanggal_pakai' => '15/12/2026',
        'jam_mulai' => '08:00',
        'jam_selesai' => '12:00',
        'durasi_menit' => 240,
        'keperluan' => 'Seminar proposal kegiatan himpunan mahasiswa',
        'jumlah_peserta' => 50,
        'catatan' => 'Mohon ruangan dikembalikan dalam keadaan bersih dan rapi.',
        'penandatangan' => $penandatanganTu,
        'tanggal_terbit' => $tanggalTerbit,
        'qr_base64' => $qr,
        'token_verifikasi' => 'CONTOHTOKENVERIFIKASI',
        'isPratinjau' => false,
    ]],
    'disposisi-peminjaman-inventaris' => ['pdf.disposisi-inventaris', $pejabat + [
        'judul_dokumen' => 'Lembar Disposisi Peminjaman Inventaris/Sarpras',
        'nomor_surat' => 'DISP-B-2026-0001',
        'pemohon' => $pemohonDisposisi,
        'tanggal_pinjam' => '15/12/2026',
        'rencana_kembali' => '17/12/2026',
        'keperluan' => 'Kegiatan seminar nasional himpunan mahasiswa',
        'items' => [
            ['kode_barang' => 'INV-001', 'nama_barang' => 'Proyektor', 'ruangan' => 'Laboratorium Komputer 1', 'jumlah' => 1, 'kondisi_awal' => 'Baik, layak'],
            ['kode_barang' => 'INV-014', 'nama_barang' => 'Mikrofon Nirkabel', 'ruangan' => 'Laboratorium Komputer 1', 'jumlah' => 2, 'kondisi_awal' => 'Baik, layak'],
        ],
        'penandatangan' => $penandatanganTu,
        'tanggal_terbit' => $tanggalTerbit,
        'qr_base64' => $qr,
        'token_verifikasi' => 'CONTOHTOKENVERIFIKASI',
        'isPratinjau' => false,
    ]],
];

/** @var array<string, array{0: string, 1: array<string, mixed>}> */
$formulirUnduh = [
    'formulir-cuti-akademik' => ['pdf.layanan-10-cuti-akademik', [
        'judul_dokumen' => 'Formulir Cuti Akademik FRS UTS',
        'is_formulir_kosong' => true,
        'is_formulir_ttd' => true,
        'qr_base64' => '',
        'keterangan_an' => null,
        'nomor_surat' => null,
    ]],
    'surat-keterangan-belum-pernah-cuti' => ['pdf.formulir-keterangan-belum-pernah-cuti', [
        'judul_dokumen' => 'Surat Keterangan Belum Pernah Cuti Akademik FRS UTS',
        'qr_base64' => '',
        'keterangan_an' => null,
        'nomor_surat' => null,
    ]],
    'formulir-aktif-kembali' => ['pdf.layanan-11-aktif-kembali', [
        'judul_dokumen' => 'Formulir Aktif Kuliah Kembali FRS UTS',
        'is_formulir_kosong' => true,
        'qr_base64' => '',
        'keterangan_an' => null,
        'nomor_surat' => null,
    ]],
    'formulir-pindah-universitas' => ['pdf.layanan-12-pindah-universitas', [
        'judul_dokumen' => 'Formulir Pindah Universitas FRS UTS',
        'is_formulir_kosong' => true,
        'qr_base64' => '',
        'keterangan_an' => null,
        'nomor_surat' => null,
    ]],
];

$mode = $argv[2] ?? null;
$target = $mode === 'formulir-unduh' ? $formulirUnduh : $dokumen;

foreach ($target as $nama => [$view, $data]) {
    $payload = array_merge($umum, $data);
    $payload['judul_dokumen'] = $payload['judul_dokumen'] === 'Dokumen' ? $nama : $payload['judul_dokumen'];

    file_put_contents($keluaran.'/'.$nama.'.html', view($view, $payload)->render());

    if ($mode === 'pdf') {
        Pdf::loadView($view, $payload)
            ->setPaper('a4', 'portrait')
            ->setOptions(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true, 'dpi' => 96, 'defaultFont' => 'Times-Roman'])
            ->save($keluaran.'/'.$nama.'.pdf');
    }

    echo "OK  {$nama}\n";
}
