<?php

namespace Database\Seeders;

use App\Enums\KategoriNomorSurat;
use App\Enums\KelasBerkas;
use App\Enums\KodeSurat;
use App\Enums\ModePenandatanganan;
use App\Enums\TahapUnggahPersyaratan;
use App\Enums\TipeKolom;
use App\Enums\TipeLangkah;
use App\Models\JadwalLayanan;
use App\Models\KolomLayanan;
use App\Models\LangkahLayanan;
use App\Models\Layanan;
use App\Models\PenghitungNomorSurat;
use App\Models\PenghitungNomorTiket;
use App\Models\PeriodeAkademik;
use App\Models\PersyaratanLayanan;
use App\Services\PenerbitanService;
use Illuminate\Database\Seeder;

class LayananKatalogSeeder extends Seeder
{
    /**
     * Jalankan seeder katalog layanan, persyaratan, definisi kolom, dan counter penomoran.
     */
    public function run(): void
    {
        // 1. Periode Akademik Aktif Bawaan (pastikan hanya tepat 1 periode aktif)
        $periode = PeriodeAkademik::updateOrCreate(
            ['nama' => 'Ganjil 2026/2027'],
            [
                'tahun_mulai' => 2026,
                'tahun_selesai' => 2027,
                'semester' => 'ganjil',
                'tanggal_mulai' => '2026-09-01',
                'tanggal_selesai' => '2027-01-31',
                'is_active' => true,
            ]
        );
        PeriodeAkademik::where('id', '!=', $periode->id)->update(['is_active' => false]);

        // 2. Katalog 13 Layanan Terpadu FRS UTS
        $katalog = [
            [
                'kode' => '05',
                'slug' => 'surat-permohonan',
                'nama' => 'Surat Permohonan (Dosen & Mahasiswa)',
                'kelompok' => 'surat',
                'deskripsi' => 'Pengajuan surat permohonan resmi dari mahasiswa, dosen, maupun program studi kepada Dekanat (Dipecah menjadi kartu mandiri di katalog Pola 2).',
                'is_active' => false, // Dipecah menjadi kartu mandiri di katalog
                'kode_surat_bawaan' => KodeSurat::SPP,
                'kerangka_pdf' => 'kerangka_1',
                'mode_penandatanganan' => ModePenandatanganan::AtasNama,
                'butuh_periode' => false,
                'bisa_kelompok' => false,
                'min_anggota' => 1,
                'max_anggota' => 1,
                'urutan' => 1,
            ],
            [
                'kode' => '05_data_penelitian',
                'slug' => 'surat-permohonan-data-penelitian',
                'nama' => 'Surat Permohonan Data Penelitian',
                'kelompok' => 'kemahasiswaan',
                'sub_kategori' => 'surat_mahasiswa',
                'deskripsi' => 'Surat permohonan resmi izin pengambilan data penelitian dan survei pada instansi/lembaga terkait.',
                'is_active' => true,
                'kode_surat_bawaan' => KodeSurat::SPP,
                'kerangka_pdf' => 'kerangka_1',
                'mode_penandatanganan' => ModePenandatanganan::AtasNama,
                'butuh_periode' => false,
                'bisa_kelompok' => false,
                'min_anggota' => 1,
                'max_anggota' => 1,
                'template_pdf' => 'pdf.layanan-05-data-penelitian',
                'urutan' => 101,
            ],
            [
                'kode' => '05_kunjungan_industri',
                'slug' => 'surat-izin-kunjungan-industri',
                'nama' => 'Surat Izin Kunjungan Industri / Lapangan',
                'kelompok' => 'kemahasiswaan',
                'sub_kategori' => 'surat_mahasiswa',
                'deskripsi' => 'Surat permohonan izin kunjungan industri, studi ekskursi, atau observasi lapangan ke perusahaan/mitra.',
                'is_active' => true,
                'kode_surat_bawaan' => KodeSurat::SPP,
                'kerangka_pdf' => 'kerangka_1',
                'mode_penandatanganan' => ModePenandatanganan::AtasNama,
                'butuh_periode' => false,
                'bisa_kelompok' => false,
                'min_anggota' => 1,
                'max_anggota' => 1,
                'template_pdf' => 'pdf.layanan-05-kunjungan-industri',
                'urutan' => 102,
            ],
            [
                'kode' => '05_rekomendasi_prodi',
                'slug' => 'surat-rekomendasi-prodi',
                'nama' => 'Surat Rekomendasi Program Studi',
                'kelompok' => 'kemahasiswaan',
                'sub_kategori' => 'surat_mahasiswa',
                'deskripsi' => 'Surat rekomendasi resmi program studi untuk beasiswa, lomba, atau kegiatan eksternal.',
                'is_active' => true,
                'kode_surat_bawaan' => KodeSurat::SPP,
                'kerangka_pdf' => 'kerangka_1',
                'mode_penandatanganan' => ModePenandatanganan::AtasNama,
                'butuh_periode' => false,
                'bisa_kelompok' => false,
                'min_anggota' => 1,
                'max_anggota' => 1,
                'template_pdf' => 'pdf.layanan-05-rekomendasi-prodi',
                'urutan' => 103,
            ],
            [
                'kode' => '06',
                'slug' => 'penelitian-tugas-akhir',
                'nama' => 'Permohonan Penelitian Tugas Akhir',
                'kelompok' => 'tugas-akhir',
                'deskripsi' => 'Penerbitan surat izin pengambilan data dan riset lapangan pada instansi/perusahaan tempat skripsi.',
                'is_active' => true, // AKTIF M5-3
                'kode_surat_bawaan' => KodeSurat::SPP,
                'kerangka_pdf' => 'kerangka_1',
                'mode_penandatanganan' => ModePenandatanganan::AtasNama,
                'butuh_periode' => false,
                'bisa_kelompok' => false,
                'min_anggota' => 1,
                'max_anggota' => 1,
                'template_pdf' => 'pdf.layanan-06-penelitian-ta',
                'urutan' => 2,
            ],
            [
                'kode' => '07',
                'slug' => 'observasi-mata-kuliah',
                'nama' => 'Permohonan Observasi Tugas Mata Kuliah',
                'kelompok' => 'surat',
                'deskripsi' => 'Surat izin melakukan observasi, wawancara, atau pengambilan data perorangan maupun kelompok untuk mata kuliah tertentu.',
                'is_active' => true,
                'kode_surat_bawaan' => KodeSurat::OB,
                'kerangka_pdf' => 'kerangka_1',
                'mode_penandatanganan' => ModePenandatanganan::AtasNama,
                'butuh_periode' => true,
                'bisa_kelompok' => true,
                'min_anggota' => 2,
                'max_anggota' => 6,
                'template_pdf' => 'pdf.layanan-observasi',
                'urutan' => 3,
            ],
            [
                'kode' => '08',
                'slug' => 'magang-mbkm',
                'nama' => 'Permohonan Magang / PKL / MBKM Mandiri',
                'kelompok' => 'akademik',
                'deskripsi' => 'Surat pengantar resmi pendaftaran magang kerja industri atau praktik kerja lapangan MBKM Mandiri.',
                'is_active' => true, // AKTIF M5-3
                'kode_surat_bawaan' => KodeSurat::SPP,
                'kerangka_pdf' => 'kerangka_1',
                'mode_penandatanganan' => ModePenandatanganan::AtasNama,
                'butuh_periode' => false,
                'bisa_kelompok' => true,
                'min_anggota' => 2,
                'max_anggota' => 6,
                'template_pdf' => 'pdf.layanan-08-magang',
                'urutan' => 4,
            ],
            [
                'kode' => '09',
                'slug' => 'aktif-kuliah',
                'nama' => 'Surat Keterangan Aktif Kuliah',
                'kelompok' => 'surat',
                'deskripsi' => 'Penerbitan surat keterangan sah bahwa mahasiswa terdaftar dan aktif berkuliah pada semester berjalan.',
                'is_active' => true, // PILOT M3
                'kode_surat_bawaan' => KodeSurat::SPP,
                'kerangka_pdf' => 'kerangka_1',
                'mode_penandatanganan' => ModePenandatanganan::AtasNama,
                'butuh_periode' => false,
                'bisa_kelompok' => false,
                'min_anggota' => 1,
                'max_anggota' => 1,
                'template_pdf' => 'pdf.layanan-09-aktif-kuliah',
                'urutan' => 5,
            ],
            [
                'kode' => '10',
                'slug' => 'cuti-akademik',
                'nama' => 'Permohonan Cuti Akademik',
                'kelompok' => 'akademik',
                'deskripsi' => 'Pengajuan penghentian studi sementara secara sah tanpa kehilangan hak status kemahasiswaan.',
                'is_active' => true, // M5-4
                'kode_surat_bawaan' => KodeSurat::FCA,
                'kerangka_pdf' => 'kerangka_2',
                'mode_penandatanganan' => ModePenandatanganan::PejabatLangsung,
                'butuh_periode' => true,
                'bisa_kelompok' => false,
                'min_anggota' => 1,
                'max_anggota' => 1,
                'template_pdf' => 'pdf.layanan-10-cuti-akademik',
                'urutan' => 6,
            ],
            [
                'kode' => '11',
                'slug' => 'aktif-kuliah-kembali',
                'nama' => 'Permohonan Aktif Kuliah Kembali',
                'kelompok' => 'akademik',
                'deskripsi' => 'Permohonan pengaktifan kembali status perkuliahan setelah masa cuti akademik atau non-aktif.',
                'is_active' => true, // M5-4
                'kode_surat_bawaan' => KodeSurat::FAK,
                'kerangka_pdf' => 'kerangka_2',
                'mode_penandatanganan' => ModePenandatanganan::PejabatLangsung,
                'butuh_periode' => true,
                'bisa_kelompok' => false,
                'min_anggota' => 1,
                'max_anggota' => 1,
                'template_pdf' => 'pdf.layanan-11-aktif-kembali',
                'urutan' => 7,
            ],
            [
                'kode' => '12',
                'slug' => 'pindah-universitas',
                'nama' => 'Permohonan Pindah Universitas',
                'kelompok' => 'akademik',
                'deskripsi' => 'Penerbitan surat pelepasan dan transkrip akademik resmi untuk mutasi ke perguruan tinggi lain.',
                'is_active' => true, // M5-4
                'kode_surat_bawaan' => KodeSurat::SPP,
                'kerangka_pdf' => 'kerangka_2',
                'mode_penandatanganan' => ModePenandatanganan::PejabatLangsung,
                'butuh_periode' => false,
                'bisa_kelompok' => false,
                'min_anggota' => 1,
                'max_anggota' => 1,
                'template_pdf' => 'pdf.layanan-12-pindah-universitas',
                'urutan' => 8,
            ],
            [
                'kode' => '13',
                'slug' => 'cek-turnitin',
                'nama' => 'Cek Plagiasi Turnitin',
                'kelompok' => 'tugas-akhir',
                'deskripsi' => 'Pengecekan indeks kesamaan naskah skripsi Bab 1-4 untuk memenuhi ambang batas kelayakan sidang.',
                'is_active' => true, // M5-5
                'kode_surat_bawaan' => KodeSurat::SKT,
                'kerangka_pdf' => 'kerangka_1',
                'mode_penandatanganan' => ModePenandatanganan::AtasNama,
                'butuh_periode' => false,
                'bisa_kelompok' => false,
                'min_anggota' => 1,
                'max_anggota' => 1,
                'template_pdf' => 'pdf.layanan-13-turnitin',
                'urutan' => 9,
            ],
            [
                'kode' => '14',
                'slug' => 'peminjaman-ruangan',
                'nama' => 'Peminjaman Ruangan & Fasilitas',
                'kelompok' => 'fasilitas',
                'deskripsi' => 'Reservasi Seminar Fakultas, Laboratorium Dasar, dan Laboratorium Lanjut.',
                'is_active' => false, // Dikelola melalui portal sirkulasi sarpras khusus
                'kode_surat_bawaan' => KodeSurat::DISP,
                'kerangka_pdf' => 'kerangka_3',
                'mode_penandatanganan' => ModePenandatanganan::AtasNama,
                'butuh_periode' => false,
                'bisa_kelompok' => false,
                'min_anggota' => 1,
                'max_anggota' => 1,
                'urutan' => 10,
            ],
            [
                'kode' => '15_16',
                'slug' => 'yudisium',
                'nama' => 'Pendaftaran & Syarat Yudisium',
                'kelompok' => 'tugas-akhir',
                'deskripsi' => 'Isi data di menu Pendaftaran Yudisium, verifikasi Dosen PA (Surat Persetujuan), lalu unggah Daftar Persyaratan dan ajukan ke Fakultas untuk penetapan kelulusan.',
                'is_active' => true,
                'kode_surat_bawaan' => KodeSurat::SKL,
                'kerangka_pdf' => 'kerangka_1',
                'mode_penandatanganan' => ModePenandatanganan::AtasNama,
                'butuh_periode' => false,
                'bisa_kelompok' => false,
                'min_anggota' => 1,
                'max_anggota' => 1,
                'template_pdf' => 'pdf.layanan-skl',
                'urutan' => 11,
            ],
            [
                'kode' => '17_18',
                'slug' => 'remedial',
                'nama' => 'Pendaftaran Ujian Remedial',
                'kelompok' => 'akademik',
                'deskripsi' => 'Pendaftaran perbaikan nilai ujian mata kuliah bagi mahasiswa yang memenuhi syarat evaluasi.',
                'is_active' => true,
                'kode_surat_bawaan' => null,
                'kerangka_pdf' => 'tanpa_dokumen',
                'urutan' => 12,
            ],
            [
                'kode' => '19',
                'slug' => 'prestasi-mahasiswa',
                'nama' => 'Pendataan Prestasi Mahasiswa',
                'kelompok' => 'prestasi',
                'deskripsi' => 'Pencatatan rekam jejak juara lomba akademik maupun non-akademik tingkat wilayah, nasional, dan internasional.',
                'is_active' => true,
                'kode_surat_bawaan' => null,
                'kerangka_pdf' => 'tanpa_dokumen',
                'urutan' => 13,
            ],
            [
                'kode' => 'sk-ormawa',
                'slug' => 'sk-ormawa',
                'nama' => 'Pengajuan Legalitas SK Pengurus Ormawa (BEM / DPM / Himpunan)',
                'kelompok' => 'kemahasiswaan',
                'sub_kategori' => 'ormawa',
                'deskripsi' => 'Pengajuan legalitas pengurus Organisasi Kemahasiswaan (BEM, DPM, atau Himpunan Mahasiswa Program Studi) Fakultas Rekayasa Sistem.',
                'is_active' => true,
                'kode_surat_bawaan' => null,
                'kerangka_pdf' => 'tanpa_dokumen',
                'mode_penandatanganan' => ModePenandatanganan::AtasNama,
                'butuh_periode' => false,
                'bisa_kelompok' => false,
                'min_anggota' => 1,
                'max_anggota' => 1,
                'urutan' => 104,
            ],
            [
                'kode' => '05_surat_tugas_dosen',
                'slug' => 'surat-tugas-dosen',
                'nama' => 'Surat Tugas Dosen',
                'kelompok' => 'dosen',
                'sub_kategori' => 'surat_dosen',
                'deskripsi' => 'Surat tugas dinas resmi Dekanat bagi dosen dalam rangka pelaksanaan kegiatan Tri Dharma Perguruan Tinggi.',
                'is_active' => true,
                'kode_surat_bawaan' => KodeSurat::STD,
                'kerangka_pdf' => 'kerangka_1',
                'mode_penandatanganan' => ModePenandatanganan::AtasNama,
                'butuh_periode' => false,
                'bisa_kelompok' => false,
                'min_anggota' => 1,
                'max_anggota' => 1,
                'template_pdf' => 'pdf.layanan-surat-tugas-dosen',
                'urutan' => 105,
            ],
            [
                'kode' => '05_izin_penelitian_dosen',
                'slug' => 'surat-izin-penelitian-dosen',
                'nama' => 'Surat Pengantar Izin Penelitian Dosen',
                'kelompok' => 'dosen',
                'sub_kategori' => 'surat_dosen',
                'deskripsi' => 'Surat pengantar resmi Dekanat untuk permohonan izin pelaksanaan penelitian dosen pada instansi, laboratorium, atau mitra terkait.',
                'is_active' => true,
                'kode_surat_bawaan' => KodeSurat::AK,
                'kerangka_pdf' => 'kerangka_1',
                'mode_penandatanganan' => ModePenandatanganan::AtasNama,
                'butuh_periode' => false,
                'bisa_kelompok' => false,
                'min_anggota' => 1,
                'max_anggota' => 1,
                'template_pdf' => 'pdf.layanan-izin-penelitian-dosen',
                'urutan' => 106,
            ],
            [
                'kode' => '05_izin_pengabdian_dosen',
                'slug' => 'surat-izin-pengabdian-dosen',
                'nama' => 'Surat Pengantar Izin Pengabdian Dosen',
                'kelompok' => 'dosen',
                'sub_kategori' => 'surat_dosen',
                'deskripsi' => 'Surat pengantar resmi Dekanat untuk permohonan izin dan kerja sama pelaksanaan Pengabdian Kepada Masyarakat (PkM) dosen pada instansi/mitra.',
                'is_active' => true,
                'kode_surat_bawaan' => KodeSurat::SPP,
                'kerangka_pdf' => 'kerangka_1',
                'mode_penandatanganan' => ModePenandatanganan::AtasNama,
                'butuh_periode' => false,
                'bisa_kelompok' => false,
                'min_anggota' => 1,
                'max_anggota' => 1,
                'template_pdf' => 'pdf.layanan-izin-pengabdian-dosen',
                'urutan' => 107,
            ],
            [
                'kode' => '05_peminjaman_gedung',
                'slug' => 'peminjaman-gedung',
                'nama' => 'Permohonan Peminjaman Gedung & Izin Kegiatan',
                'kelompok' => 'kemahasiswaan',
                'sub_kategori' => 'gedung',
                'deskripsi' => 'Layanan permohonan peminjaman gedung universitas (PP) dan penerbitan izin kegiatan dekanat (PIK).',
                'is_active' => true,
                'kode_surat_bawaan' => KodeSurat::PP,
                'kerangka_pdf' => 'kerangka_1',
                'mode_penandatanganan' => ModePenandatanganan::AtasNama,
                'butuh_periode' => false,
                'bisa_kelompok' => false,
                'min_anggota' => 1,
                'max_anggota' => 1,
                'template_pdf' => 'pdf.gedung-permohonan-peminjaman',
                'urutan' => 108,
            ],
        ];

        $layananModelMap = [];
        foreach ($katalog as $item) {
            $model = Layanan::updateOrCreate(
                ['kode' => $item['kode']],
                $item
            );
            $layananModelMap[$item['kode']] = $model;
        }

        // 3. Persyaratan Berkas Sesuai Lampiran A PROMPT-M3.md (Tepat 30 Baris)
        $persyaratanLampiranA = [
            // Layanan 05 (Mhs & Dosen)
            [
                'layanan_kode' => '05',
                'kode_slot' => 'gedung_surat_pengantar',
                'nama_persyaratan' => 'Surat Pengantar Peminjaman Gedung',
                'deskripsi' => 'Surat pengantar permohonan peminjaman gedung ke universitas',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 1,
            ],
            [
                'layanan_kode' => '05',
                'kode_slot' => 'ormawa_adrt',
                'nama_persyaratan' => 'ADRT',
                'deskripsi' => 'Anggaran Dasar dan Anggaran Rumah Tangga organisasi',
                'wajib' => true,
                'format_diizinkan' => 'PDF, DOC, DOCX',
                'kelas_berkas' => KelasBerkas::Naskah,
                'ukuran_maks_mb' => 10,
                'urutan' => 2,
            ],
            [
                'layanan_kode' => '05',
                'kode_slot' => 'ormawa_struktur',
                'nama_persyaratan' => 'Struktur Organisasi',
                'deskripsi' => 'Bagan susunan pengurus ormawa',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 3,
            ],
            [
                'layanan_kode' => '05',
                'kode_slot' => 'ormawa_lpj',
                'nama_persyaratan' => 'LPJ',
                'deskripsi' => 'Laporan Pertanggungjawaban periode sebelumnya',
                'wajib' => true,
                'format_diizinkan' => 'PDF, DOC, DOCX',
                'kelas_berkas' => KelasBerkas::Naskah,
                'ukuran_maks_mb' => 10,
                'urutan' => 4,
            ],
            [
                'layanan_kode' => '05',
                'kode_slot' => 'ormawa_mubes',
                'nama_persyaratan' => 'Hasil Rapat Mubes',
                'deskripsi' => 'Notula atau berita acara hasil musyawarah besar',
                'wajib' => true,
                'format_diizinkan' => 'PDF, DOC, DOCX',
                'kelas_berkas' => KelasBerkas::Naskah,
                'ukuran_maks_mb' => 10,
                'urutan' => 5,
            ],
            [
                'layanan_kode' => '05',
                'kode_slot' => 'tugas_bukti_kegiatan',
                'nama_persyaratan' => 'Surat Pengantar atau Bukti Kegiatan (poster, undangan)',
                'deskripsi' => 'Bukti pendukung permohonan surat tugas mahasiswa',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 6,
            ],
            [
                'layanan_kode' => '05',
                'kode_slot' => 'dosen_bukti_kegiatan',
                'nama_persyaratan' => 'Surat Pengantar Prodi atau Bukti Kegiatan',
                'deskripsi' => 'Surat pengantar prodi untuk permohonan dinas/penelitian dosen',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 7,
            ],

            // Layanan 06 (Penelitian Tugas Akhir)
            [
                'layanan_kode' => '06',
                'kode_slot' => 'surat_persetujuan_pembimbing',
                'nama_persyaratan' => 'Surat Persetujuan Dosen Pembimbing',
                'deskripsi' => 'Surat rekomendasi atau persetujuan dari dosen pembimbing tugas akhir',
                'wajib' => false,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 1,
            ],
            [
                'layanan_kode' => '06',
                'kode_slot' => 'proposal_penelitian',
                'nama_persyaratan' => 'Proposal / Matriks Penelitian',
                'deskripsi' => 'Naskah proposal skripsi atau matriks pengumpulan data',
                'wajib' => false,
                'format_diizinkan' => 'PDF',
                'kelas_berkas' => KelasBerkas::Naskah,
                'ukuran_maks_mb' => 10,
                'urutan' => 2,
            ],

            // Layanan 08 (Magang MBKM / Mandiri)
            [
                'layanan_kode' => '08',
                'kode_slot' => 'izin_prodi',
                'nama_persyaratan' => 'Surat Izin / Rekomendasi Program Studi',
                'deskripsi' => 'Bukti surat persetujuan atau rekomendasi magang dari program studi',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 1,
            ],
            [
                'layanan_kode' => '08',
                'kode_slot' => 'proposal_magang',
                'nama_persyaratan' => 'Proposal Kegiatan Magang',
                'deskripsi' => 'Naskah rencana kegiatan atau proposal magang di instansi tujuan',
                'wajib' => false,
                'format_diizinkan' => 'PDF',
                'kelas_berkas' => KelasBerkas::Naskah,
                'ukuran_maks_mb' => 10,
                'urutan' => 2,
            ],
            [
                'layanan_kode' => '08',
                'kode_slot' => 'cv_portofolio',
                'nama_persyaratan' => 'CV / Portofolio Mahasiswa',
                'deskripsi' => 'Curriculum Vitae atau portofolio pendukung pemohon',
                'wajib' => false,
                'format_diizinkan' => 'PDF',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 3,
            ],

            // Layanan 10 (Cuti Akademik)
            [
                'layanan_kode' => '10',
                'kode_slot' => 'cuti_ktm',
                'nama_persyaratan' => 'Fotokopi KTM',
                'deskripsi' => 'Kartu Tanda Mahasiswa aktif',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 1,
            ],
            [
                'layanan_kode' => '10',
                'kode_slot' => 'cuti_transkrip',
                'nama_persyaratan' => 'Transkrip Nilai',
                'deskripsi' => 'Transkrip nilai semester berjalan',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 2,
            ],
            [
                'layanan_kode' => '10',
                'kode_slot' => 'cuti_ket_fakultas',
                'nama_persyaratan' => 'Surat keterangan cuti dari Fakultas (sudah atau belum pernah cuti)',
                'deskripsi' => 'Riwayat cuti diverifikasi otomatis dari sistem Fakultas (opsional unggah manual bila ada arsip lama sebelum sistem digital).',
                'wajib' => false,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'template_path' => 'formulir-unduh/cuti-akademik/surat-keterangan-belum-pernah-cuti.docx',
                'template_varian' => json_encode(['pdf' => 'formulir-unduh/cuti-akademik/surat-keterangan-belum-pernah-cuti.pdf']),
                'urutan' => 3,
            ],
            [
                'layanan_kode' => '10',
                'kode_slot' => 'cuti_bebas_keuangan',
                'nama_persyaratan' => 'Bukti bebas keuangan BAUK',
                'deskripsi' => 'Surat keterangan bebas tunggakan dari BAUK',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 4,
            ],
            [
                'layanan_kode' => '10',
                'kode_slot' => 'cuti_bebas_pustaka',
                'nama_persyaratan' => 'Bukti bebas pustaka',
                'deskripsi' => 'Lakukan permintaan di surat di Perpustakaan Universitas, scan dan upload',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 5,
            ],
            [
                'layanan_kode' => '10',
                'kode_slot' => 'cuti_formulir_ttd',
                'nama_persyaratan' => 'Formulir cuti bertanda tangan orang tua atau wali (scan)',
                'deskripsi' => 'Unggah hasil pindaian Formulir Cuti Akademik ber-TTD Dekan yang telah ditandatangani Orang Tua / Wali.',
                'wajib' => true,
                'tahap_unggah' => TahapUnggahPersyaratan::PascaPersetujuan->value,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 5,
                'template_path' => 'formulir-unduh/cuti-akademik/formulir-cuti-akademik.docx',
                'template_varian' => json_encode(['pdf' => 'formulir-unduh/cuti-akademik/formulir-cuti-akademik.pdf']),
                'urutan' => 6,
            ],
            [
                'layanan_kode' => '10',
                'kode_slot' => 'cuti_bukti_bayar_25',
                'nama_persyaratan' => 'Bukti Pembayaran Registrasi Cuti (25% dari SPP)',
                'deskripsi' => 'Bukti setoran atau kwitansi pembayaran registrasi cuti akademik 25% dari SPP melalui BAUK / bank',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 7,
            ],

            // Layanan 11 (Aktif Akademik)
            [
                'layanan_kode' => '11',
                'kode_slot' => 'aktif_surat_cuti',
                'nama_persyaratan' => 'Surat persetujuan cuti semester lalu',
                'deskripsi' => 'Salinan SK Cuti Akademik periode sebelumnya (wajib untuk Cuti Resmi)',
                'wajib' => true,
                'kondisi_kolom' => 'kategori_pemohon',
                'kondisi_nilai' => 'Cuti Resmi',
                'kondisi_operator' => '=',
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 1,
            ],
            [
                'layanan_kode' => '11',
                'kode_slot' => 'aktif_ket_kaprodi',
                'nama_persyaratan' => 'Surat keterangan Kaprodi (cuti karena biaya atau lalai registrasi)',
                'deskripsi' => 'Surat rekomendasi Kaprodi (wajib untuk Dicutikan Kampus / Kendala Registrasi)',
                'wajib' => true,
                'kondisi_kolom' => 'kategori_pemohon',
                'kondisi_nilai' => 'Dicutikan Kampus / Non-Aktif',
                'kondisi_operator' => '=',
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 2,
            ],
            [
                'layanan_kode' => '11',
                'kode_slot' => 'aktif_formulir_ttd',
                'nama_persyaratan' => 'Formulir bertanda tangan orang tua atau wali (scan)',
                'deskripsi' => 'Unggah hasil pindaian Formulir Aktif Kuliah Kembali ber-TTD Dekan yang telah ditandatangani Orang Tua / Wali.',
                'wajib' => true,
                'tahap_unggah' => TahapUnggahPersyaratan::PascaPersetujuan->value,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 5,
                'template_path' => 'formulir-unduh/aktif-kembali/formulir-aktif-kembali.docx',
                'template_varian' => json_encode(['pdf' => 'formulir-unduh/aktif-kembali/formulir-aktif-kembali.pdf']),
                'urutan' => 3,
            ],
            [
                'layanan_kode' => '11',
                'kode_slot' => 'aktif_bukti_bayar_spp',
                'nama_persyaratan' => 'Bukti Pembayaran SPP Daftar Ulang Semester Baru',
                'deskripsi' => 'Dinonaktifkan: permohonan aktif kuliah kembali tidak dipungut biaya fakultas.',
                'wajib' => false,
                'is_active' => false,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 4,
            ],

            // Layanan 12 (Pindah Universitas)
            [
                'layanan_kode' => '12',
                'kode_slot' => 'pindah_transkrip',
                'nama_persyaratan' => 'Transkrip Nilai',
                'deskripsi' => 'Transkrip nilai kumulatif resmi',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 1,
            ],
            [
                'layanan_kode' => '12',
                'kode_slot' => 'pindah_loa',
                'nama_persyaratan' => 'Surat keterangan diterima di universitas tujuan',
                'deskripsi' => 'Letter of Acceptance (LoA) dari PT tujuan',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 2,
            ],
            [
                'layanan_kode' => '12',
                'kode_slot' => 'pindah_formulir_paraf',
                'nama_persyaratan' => 'Formulir berparaf 4 pejabat (scan)',
                'deskripsi' => 'Unggah hasil pindaian Formulir Pindah Universitas ber-TTD Dekan yang telah ditandatangani Orang Tua/Wali serta diparaf Kepala Perpustakaan, Direktur Keuangan, dan Direktur Akademik.',
                'wajib' => true,
                'tahap_unggah' => TahapUnggahPersyaratan::PascaPersetujuan->value,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 5,
                'template_path' => 'formulir-unduh/pindah-universitas/formulir-pindah-universitas.docx',
                'template_varian' => json_encode(['pdf' => 'formulir-unduh/pindah-universitas/formulir-pindah-universitas.pdf']),
                'urutan' => 3,
            ],

            // Layanan 13 (Turnitin)
            [
                'layanan_kode' => '13',
                'kode_slot' => 'turnitin_persetujuan',
                'nama_persyaratan' => 'Surat Persetujuan Pembimbing TA',
                'deskripsi' => 'Lembar persetujuan Dosen Pembimbing untuk cek similaritas skripsi',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'template_path' => 'formulir-unduh/turnitin/surat-persetujuan-pembimbing-ta.docx',
                'template_varian' => json_encode(['pdf' => 'formulir-unduh/turnitin/surat-persetujuan-pembimbing-ta.pdf']),
                'urutan' => 1,
            ],
            [
                'layanan_kode' => '13',
                'kode_slot' => 'turnitin_krs',
                'nama_persyaratan' => 'Bukti KRS',
                'deskripsi' => 'KRS aktif yang memprogram mata kuliah Tugas Akhir/Skripsi',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 2,
            ],
            [
                'layanan_kode' => '13',
                'kode_slot' => 'turnitin_bayar_ta',
                'nama_persyaratan' => 'Bukti Bayar Tugas Akhir',
                'deskripsi' => 'Kuitansi pembayaran administrasi bimbingan Tugas Akhir',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 3,
            ],
            [
                'layanan_kode' => '13',
                'kode_slot' => 'turnitin_naskah',
                'nama_persyaratan' => 'Naskah Skripsi (Bab 1 sampai 4)',
                'deskripsi' => 'Dokumen naskah skripsi lengkap format Microsoft Word (.doc/.docx) tanpa cover & lampiran (bukan PDF)',
                'wajib' => true,
                'format_diizinkan' => 'DOC, DOCX',
                'kelas_berkas' => KelasBerkas::Naskah,
                'ukuran_maks_mb' => 10,
                'urutan' => 4,
            ],
            [
                'layanan_kode' => '13',
                'kode_slot' => 'turnitin_laporan',
                'nama_persyaratan' => 'Laporan asli Turnitin (diunggah admin)',
                'deskripsi' => 'Laporan digital unduhan resmi sistem Turnitin FRS',
                'wajib' => false,
                'format_diizinkan' => 'PDF',
                'kelas_berkas' => KelasBerkas::Admin,
                'ukuran_maks_mb' => 25,
                'urutan' => 5,
            ],

            // Layanan 14 (Peminjaman Inventaris)
            [
                'layanan_kode' => '14',
                'kode_slot' => 'inventaris_surat_pengantar',
                'nama_persyaratan' => 'Surat Pengantar Peminjaman Inventaris',
                'deskripsi' => 'Surat pengantar permohonan peminjaman alat lab atau fasilitas',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 1,
            ],

            // Layanan 17+18 (Remedial)
            [
                'layanan_kode' => '17_18',
                'kode_slot' => 'remedial_formulir',
                'nama_persyaratan' => 'Formulir Pendaftaran Remedial (Otomatis dari Sistem)',
                'deskripsi' => 'Formulir pendaftaran remedial dibuat otomatis dari isian formulir online lengkap dengan TTD digital Mahasiswa dan pengesahan Kaprodi.',
                'wajib' => true,
                'format_diizinkan' => 'PDF',
                'kelas_berkas' => KelasBerkas::Naskah,
                'ukuran_maks_mb' => 2,
                'template_path' => null,
                'template_varian' => null,
                'urutan' => 1,
            ],
            [
                'layanan_kode' => '17_18',
                'kode_slot' => 'remedial_krs',
                'nama_persyaratan' => 'Bukti KRS Mata Kuliah Remedial',
                'deskripsi' => 'Salinan atau tangkapan layar KRS SIAKAD yang mencantumkan mata kuliah remedial yang diprogram.',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 2,
            ],
            [
                'layanan_kode' => '17_18',
                'kode_slot' => 'remedial_khs',
                'nama_persyaratan' => 'KHS SIAKAD',
                'deskripsi' => 'Kartu Hasil Studi (KHS) dari SIAKAD yang mencantumkan nilai lama (B- s.d. E) mata kuliah yang akan diremedial.',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 3,
            ],
            [
                'layanan_kode' => '17_18',
                'kode_slot' => 'remedial_bukti_bayar',
                'nama_persyaratan' => 'Bukti Pembayaran Rekening Mandiri',
                'deskripsi' => 'Bukti transfer pembayaran ujian remedial ke Bank Mandiri 161-00-0766375-5 a.n. Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa (tarif per SKS × total SKS).',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 4,
            ],
            [
                'layanan_kode' => '17_18',
                'kode_slot' => 'remedial_ktm',
                'nama_persyaratan' => 'Kartu Tanda Mahasiswa (KTM) (Opsional)',
                'deskripsi' => 'Otomatis diambil dari berkas KTM profil akun Anda bila sudah tersedia; Anda juga dapat mengunggah KTM secara opsional.',
                'wajib' => false,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 5,
            ],
            [
                'layanan_kode' => '05_rekomendasi_prodi',
                'kode_slot' => 'rekomendasi_berkas_pendukung',
                'nama_persyaratan' => 'Berkas Pendukung Rekomendasi (Opsional)',
                'deskripsi' => 'Pamflet, brosur, undangan, atau bukti sejenis yang menjelaskan keperluan surat (mis. pamflet magang, beasiswa, atau lomba)',
                'wajib' => false,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 1,
            ],

            // Layanan 19 (Prestasi)
            [
                'layanan_kode' => '19',
                'kode_slot' => 'prestasi_sertifikat',
                'nama_persyaratan' => 'Sertifikat atau piagam',
                'deskripsi' => 'Pindaian sertifikat atau piagam penghargaan kejuaraan',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 1,
            ],
            [
                'layanan_kode' => '19',
                'kode_slot' => 'prestasi_dokumentasi',
                'nama_persyaratan' => 'Bukti dokumentasi kegiatan',
                'deskripsi' => 'Foto penyerahan medali/piala atau dokumentasi perlombaan',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 2,
            ],

            // Layanan sk-ormawa (SK BEM / DPM / Himpunan - Input Only)
            [
                'layanan_kode' => 'sk-ormawa',
                'kode_slot' => 'ad_art',
                'nama_persyaratan' => 'Anggaran Dasar / Anggaran Rumah Tangga (AD/ART) Ormawa',
                'deskripsi' => 'Salinan AD/ART ormawa yang berlaku',
                'wajib' => true,
                'format_diizinkan' => 'PDF, DOCX',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 10,
                'urutan' => 1,
            ],
            [
                'layanan_kode' => 'sk-ormawa',
                'kode_slot' => 'struktur_organisasi',
                'nama_persyaratan' => 'Struktur Susunan Pengurus Resmi',
                'deskripsi' => 'Bagan dan daftar susunan pengurus resmi periode berjalan',
                'wajib' => true,
                'format_diizinkan' => 'PDF, DOCX, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 10,
                'urutan' => 2,
            ],
            [
                'layanan_kode' => 'sk-ormawa',
                'kode_slot' => 'sk_pengurus',
                'nama_persyaratan' => 'SK Kepengurusan Ormawa',
                'deskripsi' => 'Surat Keputusan (SK) kepengurusan resmi organisasi mahasiswa',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 10,
                'urutan' => 3,
                'is_active' => true,
            ],
            [
                'layanan_kode' => 'sk-ormawa',
                'kode_slot' => 'notula_mubes',
                'nama_persyaratan' => 'Berita Acara / Notula Musyawarah Besar (Mubes)',
                'deskripsi' => 'Berita acara atau notula musyawarah besar pemilihan pengurus',
                'wajib' => true,
                'format_diizinkan' => 'PDF, DOCX',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 10,
                'urutan' => 4,
                'is_active' => true,
            ],
            [
                'layanan_kode' => 'sk-ormawa',
                'kode_slot' => 'lpj_kegiatan',
                'nama_persyaratan' => 'Laporan Pertanggungjawaban (LPJ) Periode Sebelumnya',
                'deskripsi' => 'Arsip lama LPJ kegiatan kepengurusan periode sebelumnya (tidak lagi menjadi syarat wajib pendaftaran SK)',
                'wajib' => false,
                'format_diizinkan' => 'PDF, DOCX',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 10,
                'urutan' => 5,
                'is_active' => false,
            ],

            // Layanan 05_surat_tugas_dosen (Surat Tugas Dosen - STD)
            [
                'layanan_kode' => '05_surat_tugas_dosen',
                'kode_slot' => 'poster_kegiatan',
                'nama_persyaratan' => 'Poster / Brosur Kegiatan',
                'deskripsi' => 'Salinan poster, pamflet, atau brosur resmi kegiatan',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 1,
            ],
            [
                'layanan_kode' => '05_surat_tugas_dosen',
                'kode_slot' => 'undangan_kegiatan',
                'nama_persyaratan' => 'Surat Undangan Resmi Kegiatan (Opsional)',
                'deskripsi' => 'Surat undangan resmi dari pihak penyelenggara kegiatan (jika tersedia)',
                'wajib' => false,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 2,
            ],

            // Layanan 05_izin_penelitian_dosen (Surat Pengantar Izin Penelitian Dosen - AK)
            [
                'layanan_kode' => '05_izin_penelitian_dosen',
                'kode_slot' => 'pengantar_prodi_penelitian',
                'nama_persyaratan' => 'Surat Pengantar Program Studi atau Bukti Kegiatan',
                'deskripsi' => 'Surat pengantar program studi, undangan, atau bukti pendukung rencana penelitian dosen',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 10,
                'urutan' => 1,
            ],
            [
                'layanan_kode' => '05_izin_penelitian_dosen',
                'kode_slot' => 'proposal_penelitian_dosen',
                'nama_persyaratan' => 'Proposal Penelitian / Surat Keterangan Mitra (Opsional)',
                'deskripsi' => 'Ringkasan proposal penelitian atau surat keterangan mitra lokasi penelitian jika tersedia',
                'wajib' => false,
                'format_diizinkan' => 'PDF, DOC, DOCX, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Naskah,
                'ukuran_maks_mb' => 10,
                'urutan' => 2,
            ],

            // Layanan 05_izin_pengabdian_dosen (Surat Pengantar Izin Pengabdian Dosen - SPP)
            [
                'layanan_kode' => '05_izin_pengabdian_dosen',
                'kode_slot' => 'pengantar_prodi_pengabdian',
                'nama_persyaratan' => 'Surat Pengantar Program Studi atau Bukti Kegiatan',
                'deskripsi' => 'Surat pengantar program studi, undangan, atau bukti pendukung kegiatan PkM dosen',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 10,
                'urutan' => 1,
            ],
            [
                'layanan_kode' => '05_izin_pengabdian_dosen',
                'kode_slot' => 'proposal_pengabdian_dosen',
                'nama_persyaratan' => 'Proposal PkM / Surat Kesediaan Mitra (Opsional)',
                'deskripsi' => 'Proposal kegiatan pengabdian atau surat kesediaan instansi/mitra jika tersedia',
                'wajib' => false,
                'format_diizinkan' => 'PDF, DOC, DOCX, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Naskah,
                'ukuran_maks_mb' => 10,
                'urutan' => 2,
            ],

            // Layanan 15_16 (Pendaftaran & Syarat Yudisium) — dikelompokkan per kategori dekat
            [
                'layanan_kode' => '15_16',
                'kode_slot' => 'form_01_bebas_perpus_prodi',
                'nama_persyaratan' => 'Bebas Perpustakaan Program Studi',
                'deskripsi' => 'Pindaian surat bebas perpustakaan program studi yang telah disahkan pengelola',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'template_path' => 'formulir-unduh/yudisium/01-bebas-perpustakaan-prodi/if.pdf',
                'template_varian' => json_encode(['if' => 'formulir-unduh/yudisium/01-bebas-perpustakaan-prodi/if.pdf', 'te' => 'formulir-unduh/yudisium/01-bebas-perpustakaan-prodi/te.pdf', 'tm' => 'formulir-unduh/yudisium/01-bebas-perpustakaan-prodi/tm.pdf', 'ti' => 'formulir-unduh/yudisium/01-bebas-perpustakaan-prodi/ti.pdf', 'tse' => 'formulir-unduh/yudisium/01-bebas-perpustakaan-prodi/tse.pdf']),
                'urutan' => 1,
            ],
            [
                'layanan_kode' => '15_16',
                'kode_slot' => 'form_02_tanda_terima_buku_prodi',
                'nama_persyaratan' => 'Tanda Terima Sumbangan Buku Program Studi',
                'deskripsi' => 'Pindaian tanda terima penyerahan buku sumbangan ke program studi',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'template_path' => 'formulir-unduh/yudisium/02-tanda-terima-buku-prodi/if.docx',
                'template_varian' => json_encode(['if' => 'formulir-unduh/yudisium/02-tanda-terima-buku-prodi/if.docx', 'te' => 'formulir-unduh/yudisium/02-tanda-terima-buku-prodi/te.docx', 'tm' => 'formulir-unduh/yudisium/02-tanda-terima-buku-prodi/tm.docx', 'ti' => 'formulir-unduh/yudisium/02-tanda-terima-buku-prodi/ti.docx', 'tse' => 'formulir-unduh/yudisium/02-tanda-terima-buku-prodi/tse.docx']),
                'urutan' => 2,
            ],
            [
                'layanan_kode' => '15_16',
                'kode_slot' => 'bebas_perpus_universitas',
                'nama_persyaratan' => 'Surat Keterangan Bebas Perpustakaan Universitas',
                'deskripsi' => 'Pindaian fisik surat bebas pustaka dari UPT Perpustakaan UTS',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 3,
            ],
            [
                'layanan_kode' => '15_16',
                'kode_slot' => 'bukti_sumbangan_buku_universitas',
                'nama_persyaratan' => 'Bukti Sumbangan Buku Perpustakaan Universitas',
                'deskripsi' => 'Pindaian bukti tanda terima sumbangan buku ke perpustakaan universitas',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 4,
            ],
            [
                'layanan_kode' => '15_16',
                'kode_slot' => 'bukti_upload_repositori',
                'nama_persyaratan' => 'Bukti Unggah Mandiri Repositori Perpustakaan UTS',
                'deskripsi' => 'Nonaktif: tidak tercantum pada Daftar Persyaratan Yudisium resmi.',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'is_active' => false,
                'urutan' => 5,
            ],
            [
                'layanan_kode' => '15_16',
                'kode_slot' => 'form_03_bebas_lab_prodi',
                'nama_persyaratan' => 'Bebas Laboratorium Program Studi',
                'deskripsi' => 'Pindaian surat bebas alat laboratorium dari Kepala Lab program studi',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'template_path' => 'formulir-unduh/yudisium/03-bebas-laboratorium-prodi/if.docx',
                'template_varian' => json_encode(['if' => 'formulir-unduh/yudisium/03-bebas-laboratorium-prodi/if.docx', 'te' => 'formulir-unduh/yudisium/03-bebas-laboratorium-prodi/te.docx', 'tm' => 'formulir-unduh/yudisium/03-bebas-laboratorium-prodi/tm.docx', 'ti' => 'formulir-unduh/yudisium/03-bebas-laboratorium-prodi/ti.docx', 'tse' => 'formulir-unduh/yudisium/03-bebas-laboratorium-prodi/tse.docx']),
                'urutan' => 6,
            ],
            [
                'layanan_kode' => '15_16',
                'kode_slot' => 'form_05_serah_terima_skripsi',
                'nama_persyaratan' => 'Serah Terima Berkas Skripsi',
                'deskripsi' => 'Pindaian bukti serah terima berkas naskah skripsi final',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'template_path' => 'formulir-unduh/yudisium/04-serah-terima-berkas-skripsi.pdf',
                'urutan' => 7,
            ],
            [
                'layanan_kode' => '15_16',
                'kode_slot' => 'bukti_input_siakad',
                'nama_persyaratan' => 'Bukti Penginputan Tugas Akhir di SIAKAD',
                'deskripsi' => 'Tangkapan layar atau bukti penginputan data tugas akhir/skripsi di SIAKAD',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 8,
            ],
            [
                'layanan_kode' => '15_16',
                'kode_slot' => 'bukti_turnitin',
                'nama_persyaratan' => 'Uji Plagiasi Turnitin (Pilih Pengajuan Layanan 13)',
                'deskripsi' => 'Tidak tercantum pada Daftar Persyaratan Yudisium resmi (PDF 06); dinonaktifkan.',
                'wajib' => false,
                'is_active' => false,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 9,
            ],
            [
                'layanan_kode' => '15_16',
                'kode_slot' => 'bukti_loa_publikasi',
                'nama_persyaratan' => 'Bukti Publikasi LoA',
                'deskripsi' => 'Letter of Acceptance (LoA) publikasi yang telah disubmit',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 10,
            ],
            [
                'layanan_kode' => '15_16',
                'kode_slot' => 'ijazah_terakhir_legalisir',
                'nama_persyaratan' => 'Ijazah Terakhir Legalisir',
                'deskripsi' => 'Tidak tercantum pada Daftar Persyaratan Yudisium resmi (PDF 06).',
                'wajib' => false,
                'is_active' => false,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 11,
            ],
            [
                'layanan_kode' => '15_16',
                'kode_slot' => 'transkrip_nilai_sementara',
                'nama_persyaratan' => 'Transkrip Nilai',
                'deskripsi' => 'Unggah transkrip nilai akademik sementara yang disahkan program studi. Berkas ini wajib dilampirkan saat mengisi data yudisium sebelum dikirim ke Dosen PA.',
                'wajib' => true,
                'is_active' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 12,
            ],
            [
                'layanan_kode' => '15_16',
                'kode_slot' => 'pas_foto_wisuda',
                'nama_persyaratan' => 'Pas Foto Wisuda Standar Ijazah',
                'deskripsi' => 'Tidak tercantum pada Daftar Persyaratan Yudisium resmi (PDF 06).',
                'wajib' => false,
                'is_active' => false,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 13,
            ],
            [
                'layanan_kode' => '15_16',
                'kode_slot' => 'sertifikat_toefl_kompetensi',
                'nama_persyaratan' => 'Sertifikat TOEFL / Public Speaking / Kompetensi',
                'deskripsi' => 'Sertifikat TOEFL, Public Speaking, atau sertifikat kompetensi program studi',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 14,
            ],
            [
                'layanan_kode' => '15_16',
                'kode_slot' => 'bukti_bayar_yudisium',
                'nama_persyaratan' => 'Bukti Struk Bayar Yudisium Rp 500.000',
                'deskripsi' => 'Bukti struk pembayaran yudisium Rp 500.000 yang diverifikasi melalui Pencatatan & Verifikasi Pembayaran Layanan',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 5,
                'urutan' => 15,
            ],
            [
                'layanan_kode' => '15_16',
                'kode_slot' => 'surat_lunas_spp_bebas_beasiswa',
                'nama_persyaratan' => 'Surat Lunas SPP dan Bebas UPT Beasiswa',
                'deskripsi' => 'Surat keterangan lunas SPP dari Bagian Keuangan UTS dan surat bebas administrasi UPT Beasiswa (khusus mahasiswa berbeasiswa)',
                'wajib' => false,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 16,
            ],
            [
                'layanan_kode' => '15_16',
                'kode_slot' => 'surat_persetujuan_yudisium_ttd',
                'nama_persyaratan' => 'Surat Persetujuan Yudisium (Persetujuan PA & Kaprodi)',
                'deskripsi' => 'Terisi otomatis setelah Dosen PA dan Ketua Program Studi memverifikasi serta menyetujui Surat Persetujuan Yudisium secara digital.',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 2,
                'urutan' => 17,
            ],
        ];

        foreach ($persyaratanLampiranA as $row) {
            $layanan = $layananModelMap[$row['layanan_kode']] ?? null;
            if ($layanan) {
                PersyaratanLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layanan->id,
                        'kode_slot' => $row['kode_slot'],
                    ],
                    [
                        'nama_persyaratan' => $row['nama_persyaratan'],
                        'deskripsi' => $row['deskripsi'],
                        'wajib' => $row['wajib'],
                        'tahap_unggah' => $row['tahap_unggah'] ?? TahapUnggahPersyaratan::Awal->value,
                        'format_diizinkan' => $row['format_diizinkan'],
                        'kelas_berkas' => $row['kelas_berkas'],
                        'ukuran_maks_mb' => $row['ukuran_maks_mb'],
                        'template_path' => $row['template_path'] ?? null,
                        'template_varian' => $row['template_varian'] ?? null,
                        'is_active' => $row['is_active'] ?? true,
                        'urutan' => $row['urutan'],
                        'kondisi_kolom' => $row['kondisi_kolom'] ?? null,
                        'kondisi_nilai' => $row['kondisi_nilai'] ?? null,
                        'kondisi_operator' => $row['kondisi_operator'] ?? '=',
                    ]
                );
            }
        }

        // 4. Definisi Kolom Formulir Layanan 09 (Pilot Permohonan Aktif Kuliah)
        $layanan09 = $layananModelMap['09'];
        $kolom09 = [
            [
                'nama_kolom' => 'nama',
                'label' => 'Nama Lengkap Mahasiswa',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:150']),
                'nilai_pilihan' => null,
                'urutan' => 1,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'nim',
                'label' => 'Nomor Induk Mahasiswa (NIM)',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:20']),
                'nilai_pilihan' => null,
                'urutan' => 2,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'prodi',
                'label' => 'Program Studi',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:100']),
                'nilai_pilihan' => null,
                'urutan' => 3,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'semester',
                'label' => 'Semester Berjalan',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:30']),
                'nilai_pilihan' => null,
                'urutan' => 4,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'tahun_akademik',
                'label' => 'Tahun Akademik',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:50']),
                'nilai_pilihan' => null,
                'urutan' => 5,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'keperluan',
                'label' => 'Keperluan Surat',
                'tipe_kolom' => TipeKolom::Teks,
                'aturan_validasi' => json_encode(['required', 'string', 'max:255']),
                'nilai_pilihan' => null,
                'urutan' => 6,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'tujuan_surat',
                'label' => 'Instansi / Pihak Dituju (Opsional)',
                'tipe_kolom' => TipeKolom::Teks,
                'aturan_validasi' => json_encode(['nullable', 'string', 'max:255']),
                'nilai_pilihan' => null,
                'urutan' => 7,
                'wajib' => false,
            ],
        ];

        foreach ($kolom09 as $k) {
            KolomLayanan::updateOrCreate(
                [
                    'layanan_id' => $layanan09->id,
                    'nama_kolom' => $k['nama_kolom'],
                ],
                $k
            );
        }

        // 5. Langkah Alur Generik Layanan 09
        $langkah09 = [
            [
                'nama_langkah' => 'Pengisian Formulir Permohonan',
                'tipe_langkah' => TipeLangkah::IsiFormulir,
                'peran_pelaku' => 'mahasiswa',
                'urutan' => 1,
                'is_active' => true,
            ],
            [
                'nama_langkah' => 'Verifikasi Berkas Admin FRS',
                'tipe_langkah' => TipeLangkah::VerifikasiAdmin,
                'peran_pelaku' => 'admin_fakultas',
                'urutan' => 2,
                'is_active' => true,
            ],
            [
                'nama_langkah' => 'Penerbitan Surat Keterangan Sah',
                'tipe_langkah' => TipeLangkah::PenerbitanDokumen,
                'peran_pelaku' => 'admin_fakultas',
                'urutan' => 3,
                'is_active' => true,
            ],
        ];

        foreach ($langkah09 as $l) {
            LangkahLayanan::updateOrCreate(
                [
                    'layanan_id' => $layanan09->id,
                    'urutan' => $l['urutan'],
                ],
                $l
            );
        }

        // 6. Jadwal Buka Layanan 09 pada Periode Berjalan
        JadwalLayanan::updateOrCreate(
            [
                'periode_id' => $periode->id,
                'layanan_id' => $layanan09->id,
            ],
            [
                'tanggal_buka' => '2026-09-01 00:00:00',
                'tanggal_tutup' => '2027-01-31 23:59:59',
                'is_active' => true,
            ]
        );

        // 7. Definisi Kolom & Langkah Layanan 06 (Permohonan Penelitian Tugas Akhir)
        $layanan06 = $layananModelMap['06'];
        $kolom06 = [
            [
                'nama_kolom' => 'nama',
                'label' => 'Nama Lengkap Mahasiswa',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:150']),
                'nilai_pilihan' => null,
                'urutan' => 1,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'nim',
                'label' => 'Nomor Induk Mahasiswa (NIM)',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:20']),
                'nilai_pilihan' => null,
                'urutan' => 2,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'prodi',
                'label' => 'Program Studi',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:100']),
                'nilai_pilihan' => null,
                'urutan' => 3,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'semester',
                'label' => 'Semester Berjalan',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:30']),
                'nilai_pilihan' => null,
                'urutan' => 4,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'judul_penelitian',
                'label' => 'Judul Skripsi / Penelitian',
                'tipe_kolom' => TipeKolom::AreaTeks,
                'aturan_validasi' => json_encode(['required', 'string', 'min:5', 'max:300']),
                'nilai_pilihan' => null,
                'urutan' => 5,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'rincian_data',
                'label' => 'Uraikan Data Penelitian yang Dibutuhkan',
                'tipe_kolom' => TipeKolom::AreaTeks,
                'aturan_validasi' => json_encode(['required', 'string', 'min:5', 'max:1000']),
                'nilai_pilihan' => null,
                'urutan' => 6,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'pembimbing_1_id',
                'label' => 'Dosen Pembimbing Tugas Akhir',
                'tipe_kolom' => TipeKolom::PilihDosen,
                'aturan_validasi' => json_encode(['required']),
                'nilai_pilihan' => null,
                'urutan' => 7,
                'wajib' => true,
                'aktif' => true,
            ],
            [
                'nama_kolom' => 'pembimbing_2_id',
                'label' => 'Dosen Pembimbing 2 (Opsional)',
                'tipe_kolom' => TipeKolom::PilihDosen,
                'aturan_validasi' => json_encode(['nullable']),
                'nilai_pilihan' => null,
                'urutan' => 8,
                'wajib' => false,
                'aktif' => false,
            ],
            [
                'nama_kolom' => 'nama_instansi',
                'label' => 'Nama Instansi / Perusahaan Tujuan',
                'tipe_kolom' => TipeKolom::Teks,
                'aturan_validasi' => json_encode(['required', 'string', 'max:150']),
                'nilai_pilihan' => null,
                'urutan' => 9,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'alamat_instansi',
                'label' => 'Alamat Lengkap Instansi',
                'tipe_kolom' => TipeKolom::AreaTeks,
                'aturan_validasi' => json_encode(['required', 'string', 'max:255']),
                'nilai_pilihan' => null,
                'urutan' => 10,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'tanggal_mulai',
                'label' => 'Tanggal Mulai Penelitian',
                'tipe_kolom' => TipeKolom::Tanggal,
                'aturan_validasi' => json_encode(['required', 'date']),
                'nilai_pilihan' => null,
                'urutan' => 11,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'tanggal_selesai',
                'label' => 'Tanggal Selesai Penelitian',
                'tipe_kolom' => TipeKolom::Tanggal,
                'aturan_validasi' => json_encode(['required', 'date']),
                'nilai_pilihan' => null,
                'urutan' => 12,
                'wajib' => true,
            ],
        ];

        // Penerima surat cukup instansi saja; jabatan diisi admin saat verifikasi bila perlu.
        KolomLayanan::where('layanan_id', $layanan06->id)->where('nama_kolom', 'jabatan_tujuan')->delete();

        foreach ($kolom06 as $k) {
            KolomLayanan::updateOrCreate(
                [
                    'layanan_id' => $layanan06->id,
                    'nama_kolom' => $k['nama_kolom'],
                ],
                $k
            );
        }

        $langkah06 = [
            [
                'nama_langkah' => 'Pengisian Formulir Permohonan',
                'tipe_langkah' => TipeLangkah::IsiFormulir,
                'peran_pelaku' => 'mahasiswa',
                'urutan' => 1,
                'is_active' => true,
            ],
            [
                'nama_langkah' => 'Verifikasi Berkas Admin FRS',
                'tipe_langkah' => TipeLangkah::VerifikasiAdmin,
                'peran_pelaku' => 'admin_fakultas',
                'urutan' => 2,
                'is_active' => true,
            ],
            [
                'nama_langkah' => 'Penerbitan Surat Pengantar Penelitian',
                'tipe_langkah' => TipeLangkah::PenerbitanDokumen,
                'peran_pelaku' => 'admin_fakultas',
                'urutan' => 3,
                'is_active' => true,
            ],
        ];

        foreach ($langkah06 as $l) {
            LangkahLayanan::updateOrCreate(
                [
                    'layanan_id' => $layanan06->id,
                    'urutan' => $l['urutan'],
                ],
                $l
            );
        }

        JadwalLayanan::updateOrCreate(
            [
                'periode_id' => $periode->id,
                'layanan_id' => $layanan06->id,
            ],
            [
                'tanggal_buka' => '2026-09-01 00:00:00',
                'tanggal_tutup' => '2027-01-31 23:59:59',
                'is_active' => true,
            ]
        );

        // 8. Definisi Kolom & Langkah Layanan 08 (Permohonan Magang MBKM / Mandiri)
        $layanan08 = $layananModelMap['08'];
        $kolom08 = [
            [
                'nama_kolom' => 'nama',
                'label' => 'Nama Lengkap Mahasiswa',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:150']),
                'nilai_pilihan' => null,
                'urutan' => 1,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'nim',
                'label' => 'Nomor Induk Mahasiswa (NIM)',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:20']),
                'nilai_pilihan' => null,
                'urutan' => 2,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'prodi',
                'label' => 'Program Studi',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:100']),
                'nilai_pilihan' => null,
                'urutan' => 3,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'semester',
                'label' => 'Semester Berjalan',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:30']),
                'nilai_pilihan' => null,
                'urutan' => 4,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'jenis_pengajuan',
                'label' => 'Jenis Pengajuan',
                'tipe_kolom' => TipeKolom::Pilihan,
                'aturan_validasi' => json_encode(['required', 'in:Personal,Kelompok']),
                'nilai_pilihan' => ['Personal', 'Kelompok'],
                'urutan' => 5,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'jumlah_anggota',
                'label' => 'Jumlah Anggota Tim',
                'tipe_kolom' => TipeKolom::Angka,
                'aturan_validasi' => json_encode(['nullable', 'integer', 'min:2', 'max:6']),
                'nilai_pilihan' => null,
                'urutan' => 6,
                'wajib' => true,
                'kondisi_kolom' => 'jenis_pengajuan',
                'kondisi_nilai' => 'Kelompok',
                'kondisi_operator' => '=',
            ],
            [
                'nama_kolom' => 'anggota_kelompok',
                'label' => 'Daftar Anggota Kelompok',
                'tipe_kolom' => TipeKolom::AnggotaKelompok,
                'aturan_validasi' => json_encode(['nullable']),
                'nilai_pilihan' => null,
                'urutan' => 7,
                'wajib' => true,
                'kondisi_kolom' => 'jenis_pengajuan',
                'kondisi_nilai' => 'Kelompok',
                'kondisi_operator' => '=',
            ],
            [
                'nama_kolom' => 'nama_instansi',
                'label' => 'Nama Perusahaan / Instansi Tujuan',
                'tipe_kolom' => TipeKolom::Teks,
                'aturan_validasi' => json_encode(['required', 'string', 'max:150']),
                'nilai_pilihan' => null,
                'urutan' => 8,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'alamat_instansi',
                'label' => 'Alamat Lengkap Instansi',
                'tipe_kolom' => TipeKolom::AreaTeks,
                'aturan_validasi' => json_encode(['required', 'string', 'max:255']),
                'nilai_pilihan' => null,
                'urutan' => 9,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'tanggal_mulai',
                'label' => 'Tanggal Mulai Magang',
                'tipe_kolom' => TipeKolom::Tanggal,
                'aturan_validasi' => json_encode(['required', 'date']),
                'nilai_pilihan' => null,
                'urutan' => 10,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'tanggal_selesai',
                'label' => 'Tanggal Selesai Magang',
                'tipe_kolom' => TipeKolom::Tanggal,
                'aturan_validasi' => json_encode(['required', 'date']),
                'nilai_pilihan' => null,
                'urutan' => 11,
                'wajib' => true,
            ],
        ];

        // Penerima surat cukup instansi saja; jabatan diisi admin saat verifikasi bila perlu.
        KolomLayanan::where('layanan_id', $layanan08->id)->where('nama_kolom', 'jabatan_tujuan')->delete();

        foreach ($kolom08 as $k) {
            KolomLayanan::updateOrCreate(
                [
                    'layanan_id' => $layanan08->id,
                    'nama_kolom' => $k['nama_kolom'],
                ],
                $k
            );
        }

        $langkah08 = [
            [
                'nama_langkah' => 'Pengisian Formulir Permohonan',
                'tipe_langkah' => TipeLangkah::IsiFormulir,
                'peran_pelaku' => 'mahasiswa',
                'urutan' => 1,
                'is_active' => true,
            ],
            [
                'nama_langkah' => 'Verifikasi Berkas Admin FRS',
                'tipe_langkah' => TipeLangkah::VerifikasiAdmin,
                'peran_pelaku' => 'admin_fakultas',
                'urutan' => 2,
                'is_active' => true,
            ],
            [
                'nama_langkah' => 'Penerbitan Surat Permohonan Magang',
                'tipe_langkah' => TipeLangkah::PenerbitanDokumen,
                'peran_pelaku' => 'admin_fakultas',
                'urutan' => 3,
                'is_active' => true,
            ],
        ];

        foreach ($langkah08 as $l) {
            LangkahLayanan::updateOrCreate(
                [
                    'layanan_id' => $layanan08->id,
                    'urutan' => $l['urutan'],
                ],
                $l
            );
        }

        JadwalLayanan::updateOrCreate(
            [
                'periode_id' => $periode->id,
                'layanan_id' => $layanan08->id,
            ],
            [
                'tanggal_buka' => '2026-09-01 00:00:00',
                'tanggal_tutup' => '2027-01-31 23:59:59',
                'is_active' => true,
            ]
        );

        // 9. Definisi Kolom & Langkah Layanan 10 (Permohonan Cuti Akademik)
        $layanan10 = $layananModelMap['10'];
        $kolom10 = [
            [
                'nama_kolom' => 'nama',
                'label' => 'Nama Lengkap Mahasiswa',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:150']),
                'nilai_pilihan' => null,
                'urutan' => 1,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'nim',
                'label' => 'Nomor Induk Mahasiswa (NIM)',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:20']),
                'nilai_pilihan' => null,
                'urutan' => 2,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'prodi',
                'label' => 'Program Studi',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:100']),
                'nilai_pilihan' => null,
                'urutan' => 3,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'semester',
                'label' => 'Semester Berjalan',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:30']),
                'nilai_pilihan' => null,
                'urutan' => 4,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'sks_lulus',
                'label' => 'Jumlah SKS yang Sudah Ditempuh',
                'tipe_kolom' => TipeKolom::Angka,
                'aturan_validasi' => json_encode(['required', 'integer', 'min:0', 'max:160']),
                'nilai_pilihan' => null,
                'urutan' => 5,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'ipk',
                'label' => 'IPK Terakhir',
                'tipe_kolom' => TipeKolom::Teks,
                'aturan_validasi' => json_encode(['required', 'numeric', 'min:0', 'max:4', 'regex:/^(?:0|[1-9]\d*)(?:\.\d{1,2})?$/']),
                'nilai_pilihan' => null,
                'urutan' => 6,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'durasi_semester',
                'label' => 'Durasi Cuti',
                'tipe_kolom' => TipeKolom::Pilihan,
                'aturan_validasi' => json_encode(['required', 'in:1 Semester']),
                'nilai_pilihan' => ['1 Semester'],
                'urutan' => 7,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'semester_mulai',
                'label' => 'Semester Mulai Cuti',
                'tipe_kolom' => TipeKolom::Pilihan,
                'aturan_validasi' => json_encode(['required', 'in:Ganjil,Genap']),
                'nilai_pilihan' => ['Ganjil', 'Genap'],
                'urutan' => 8,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'tahun_akademik_mulai',
                'label' => 'Tahun Akademik Cuti',
                'tipe_kolom' => TipeKolom::Teks,
                'aturan_validasi' => json_encode(['required', 'regex:/^\d{4}\/\d{4}$/']),
                'nilai_pilihan' => null,
                'urutan' => 9,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'alasan_cuti',
                'label' => 'Alasan Pengajuan Cuti',
                'tipe_kolom' => TipeKolom::AreaTeks,
                'aturan_validasi' => json_encode(['required', 'string', 'min:5', 'max:500']),
                'nilai_pilihan' => null,
                'urutan' => 10,
                'wajib' => true,
            ],
        ];

        foreach ($kolom10 as $k) {
            KolomLayanan::updateOrCreate(
                [
                    'layanan_id' => $layanan10->id,
                    'nama_kolom' => $k['nama_kolom'],
                ],
                $k
            );
        }

        $langkah10 = [
            [
                'nama_langkah' => 'Isian Formulir Permohonan Cuti Akademik',
                'tipe_langkah' => TipeLangkah::IsiFormulir,
                'peran_pelaku' => 'mahasiswa',
                'urutan' => 1,
                'is_active' => true,
            ],
            [
                'nama_langkah' => 'Unggah Berkas Syarat Awal & Bukti Bayar 25% SPP',
                'tipe_langkah' => TipeLangkah::UnggahBerkas,
                'peran_pelaku' => 'mahasiswa',
                'urutan' => 2,
                'is_active' => true,
            ],
            [
                'nama_langkah' => 'Kirim Persetujuan (TTD Digital Dekan & Scan TTD Orang Tua/Wali)',
                'tipe_langkah' => TipeLangkah::UnggahUlangBerkasTtd,
                'peran_pelaku' => 'mahasiswa',
                'urutan' => 3,
                'is_active' => true,
            ],
            [
                'nama_langkah' => 'Konfirmasi Akhir Kelengkapan Berkas oleh Fakultas',
                'tipe_langkah' => TipeLangkah::VerifikasiAdmin,
                'peran_pelaku' => 'admin_fakultas',
                'urutan' => 4,
                'is_active' => true,
            ],
        ];

        foreach ($langkah10 as $l) {
            LangkahLayanan::updateOrCreate(
                [
                    'layanan_id' => $layanan10->id,
                    'urutan' => $l['urutan'],
                ],
                $l
            );
        }

        JadwalLayanan::updateOrCreate(
            [
                'periode_id' => $periode->id,
                'layanan_id' => $layanan10->id,
            ],
            [
                'tanggal_buka' => '2026-09-01 00:00:00',
                'tanggal_tutup' => '2027-01-31 23:59:59',
                'is_active' => true,
            ]
        );

        // 10. Definisi Kolom & Langkah Layanan 11 (Permohonan Aktif Kuliah Kembali)
        $layanan11 = $layananModelMap['11'];
        $kolom11 = [
            [
                'nama_kolom' => 'nama',
                'label' => 'Nama Lengkap Mahasiswa',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:150']),
                'nilai_pilihan' => null,
                'urutan' => 1,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'nim',
                'label' => 'Nomor Induk Mahasiswa (NIM)',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:20']),
                'nilai_pilihan' => null,
                'urutan' => 2,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'prodi',
                'label' => 'Program Studi',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:100']),
                'nilai_pilihan' => null,
                'urutan' => 3,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'semester',
                'label' => 'Semester Berjalan',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:30']),
                'nilai_pilihan' => null,
                'urutan' => 4,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'kategori_pemohon',
                'label' => 'Kategori Pemohon',
                'tipe_kolom' => TipeKolom::Pilihan,
                'aturan_validasi' => json_encode(['required', 'in:Cuti Resmi,Dicutikan Kampus / Non-Aktif']),
                'nilai_pilihan' => ['Cuti Resmi', 'Dicutikan Kampus / Non-Aktif'],
                'urutan' => 5,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'nomor_surat_cuti',
                'label' => 'Nomor Surat Persetujuan Cuti Lalu',
                'tipe_kolom' => TipeKolom::Teks,
                'aturan_validasi' => json_encode(['nullable', 'string', 'max:100']),
                'nilai_pilihan' => null,
                'urutan' => 6,
                'wajib' => true,
                'kondisi_kolom' => 'kategori_pemohon',
                'kondisi_nilai' => 'Cuti Resmi',
                'kondisi_operator' => '=',
            ],
            [
                'nama_kolom' => 'semester_aktif',
                'label' => 'Semester Kembali Aktif',
                'tipe_kolom' => TipeKolom::Pilihan,
                'aturan_validasi' => json_encode(['required', 'in:Ganjil,Genap']),
                'nilai_pilihan' => ['Ganjil', 'Genap'],
                'urutan' => 7,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'tahun_akademik_aktif',
                'label' => 'Tahun Akademik Aktif',
                'tipe_kolom' => TipeKolom::Teks,
                'aturan_validasi' => json_encode(['required', 'regex:/^\d{4}\/\d{4}$/']),
                'nilai_pilihan' => null,
                'urutan' => 8,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'alasan_pengaktifan',
                'label' => 'Keterangan Kesiapan Melanjutkan Studi',
                'tipe_kolom' => TipeKolom::AreaTeks,
                'aturan_validasi' => json_encode(['required', 'string', 'min:5', 'max:500']),
                'nilai_pilihan' => null,
                'urutan' => 9,
                'wajib' => true,
            ],
        ];

        foreach ($kolom11 as $k) {
            KolomLayanan::updateOrCreate(
                [
                    'layanan_id' => $layanan11->id,
                    'nama_kolom' => $k['nama_kolom'],
                ],
                $k
            );
        }

        $langkah11 = [
            [
                'nama_langkah' => 'Isian Formulir Aktif Kuliah Kembali',
                'tipe_langkah' => TipeLangkah::IsiFormulir,
                'peran_pelaku' => 'mahasiswa',
                'urutan' => 1,
                'is_active' => true,
            ],
            [
                'nama_langkah' => 'Unggah Berkas Syarat Awal',
                'tipe_langkah' => TipeLangkah::UnggahBerkas,
                'peran_pelaku' => 'mahasiswa',
                'urutan' => 2,
                'is_active' => true,
            ],
            [
                'nama_langkah' => 'Kirim Persetujuan (TTD Digital Dekan & Scan TTD Orang Tua/Wali)',
                'tipe_langkah' => TipeLangkah::UnggahUlangBerkasTtd,
                'peran_pelaku' => 'mahasiswa',
                'urutan' => 3,
                'is_active' => true,
            ],
            [
                'nama_langkah' => 'Konfirmasi Akhir Kelengkapan Berkas oleh Fakultas',
                'tipe_langkah' => TipeLangkah::VerifikasiAdmin,
                'peran_pelaku' => 'admin_fakultas',
                'urutan' => 4,
                'is_active' => true,
            ],
        ];

        foreach ($langkah11 as $l) {
            LangkahLayanan::updateOrCreate(
                [
                    'layanan_id' => $layanan11->id,
                    'urutan' => $l['urutan'],
                ],
                $l
            );
        }

        JadwalLayanan::updateOrCreate(
            [
                'periode_id' => $periode->id,
                'layanan_id' => $layanan11->id,
            ],
            [
                'tanggal_buka' => '2026-09-01 00:00:00',
                'tanggal_tutup' => '2027-01-31 23:59:59',
                'is_active' => true,
            ]
        );

        // 11. Definisi Kolom & Langkah Layanan 12 (Permohonan Pindah Universitas)
        $layanan12 = $layananModelMap['12'];
        $kolom12 = [
            [
                'nama_kolom' => 'nama',
                'label' => 'Nama Lengkap Mahasiswa',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:150']),
                'nilai_pilihan' => null,
                'urutan' => 1,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'nim',
                'label' => 'Nomor Induk Mahasiswa (NIM)',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:20']),
                'nilai_pilihan' => null,
                'urutan' => 2,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'prodi',
                'label' => 'Program Studi',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:100']),
                'nilai_pilihan' => null,
                'urutan' => 3,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'semester',
                'label' => 'Semester Berjalan',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:30']),
                'nilai_pilihan' => null,
                'urutan' => 4,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'sks_lulus',
                'label' => 'Jumlah SKS yang Sudah Ditempuh',
                'tipe_kolom' => TipeKolom::Angka,
                'aturan_validasi' => json_encode(['required', 'integer', 'min:0', 'max:160']),
                'nilai_pilihan' => null,
                'urutan' => 5,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'ipk',
                'label' => 'IPK Kumulatif Terakhir',
                'tipe_kolom' => TipeKolom::Teks,
                'aturan_validasi' => json_encode(['required', 'numeric', 'min:0', 'max:4', 'regex:/^(?:0|[1-9]\d*)(?:\.\d{1,2})?$/']),
                'nilai_pilihan' => null,
                'urutan' => 6,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'universitas_tujuan',
                'label' => 'Universitas / Institut Tujuan',
                'tipe_kolom' => TipeKolom::Teks,
                'aturan_validasi' => json_encode(['required', 'string', 'min:3', 'max:150']),
                'nilai_pilihan' => null,
                'urutan' => 7,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'prodi_tujuan',
                'label' => 'Program Studi Tujuan',
                'tipe_kolom' => TipeKolom::Teks,
                'aturan_validasi' => json_encode(['required', 'string', 'min:3', 'max:150']),
                'nilai_pilihan' => null,
                'urutan' => 8,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'semester_pindah',
                'label' => 'Semester Terhitung Mulai Pindah',
                'tipe_kolom' => TipeKolom::Pilihan,
                'aturan_validasi' => json_encode(['required', 'in:Ganjil,Genap']),
                'nilai_pilihan' => ['Ganjil', 'Genap'],
                'urutan' => 9,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'tahun_akademik_pindah',
                'label' => 'Tahun Akademik Pindah',
                'tipe_kolom' => TipeKolom::Teks,
                'aturan_validasi' => json_encode(['required', 'regex:/^\d{4}\/\d{4}$/']),
                'nilai_pilihan' => null,
                'urutan' => 10,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'alasan_pindah',
                'label' => 'Alasan Kepindahan',
                'tipe_kolom' => TipeKolom::AreaTeks,
                'aturan_validasi' => json_encode(['required', 'string', 'min:5', 'max:500']),
                'nilai_pilihan' => null,
                'urutan' => 11,
                'wajib' => true,
            ],
        ];

        foreach ($kolom12 as $k) {
            KolomLayanan::updateOrCreate(
                [
                    'layanan_id' => $layanan12->id,
                    'nama_kolom' => $k['nama_kolom'],
                ],
                $k
            );
        }

        $langkah12 = [
            [
                'nama_langkah' => 'Isian Formulir Pindah Universitas',
                'tipe_langkah' => TipeLangkah::IsiFormulir,
                'peran_pelaku' => 'mahasiswa',
                'urutan' => 1,
                'is_active' => true,
            ],
            [
                'nama_langkah' => 'Unggah Berkas Syarat Awal (Transkrip & LoA)',
                'tipe_langkah' => TipeLangkah::UnggahBerkas,
                'peran_pelaku' => 'mahasiswa',
                'urutan' => 2,
                'is_active' => true,
            ],
            [
                'nama_langkah' => 'Kirim Persetujuan (TTD Digital PA, Kaprodi, Dekan & Unggah Scan Paraf Luar)',
                'tipe_langkah' => TipeLangkah::UnggahUlangBerkasTtd,
                'peran_pelaku' => 'mahasiswa',
                'urutan' => 3,
                'is_active' => true,
            ],
            [
                'nama_langkah' => 'Konfirmasi Akhir Kelengkapan Berkas oleh Fakultas',
                'tipe_langkah' => TipeLangkah::VerifikasiAdmin,
                'peran_pelaku' => 'admin_fakultas',
                'urutan' => 4,
                'is_active' => true,
            ],
        ];

        foreach ($langkah12 as $l) {
            LangkahLayanan::updateOrCreate(
                [
                    'layanan_id' => $layanan12->id,
                    'urutan' => $l['urutan'],
                ],
                $l
            );
        }

        JadwalLayanan::updateOrCreate(
            [
                'periode_id' => $periode->id,
                'layanan_id' => $layanan12->id,
            ],
            [
                'tanggal_buka' => '2026-09-01 00:00:00',
                'tanggal_tutup' => '2027-01-31 23:59:59',
                'is_active' => true,
            ]
        );

        // 11. Konfigurasi Kolom, Langkah, dan Jadwal Layanan 13 (Cek Turnitin)
        $layanan13 = Layanan::where('kode', '13')->first();
        if ($layanan13) {
            $kolom13 = [
                [
                    'nama_kolom' => 'judul_skripsi',
                    'label' => 'Judul Lengkap Skripsi / Tugas Akhir',
                    'tipe_kolom' => TipeKolom::AreaTeks,
                    'aturan_validasi' => json_encode(['required', 'string', 'min:10', 'max:300']),
                    'nilai_pilihan' => null,
                    'urutan' => 1,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'pembimbing_1_id',
                    'label' => 'Dosen Pembimbing Tugas Akhir',
                    'tipe_kolom' => TipeKolom::PilihDosen,
                    'aturan_validasi' => json_encode(['required']),
                    'nilai_pilihan' => null,
                    'urutan' => 2,
                    'wajib' => true,
                    'aktif' => true,
                ],
                [
                    'nama_kolom' => 'pembimbing_2_id',
                    'label' => 'Dosen Pembimbing Pendamping (Pembimbing 2)',
                    'tipe_kolom' => TipeKolom::PilihDosen,
                    'aturan_validasi' => json_encode(['nullable']),
                    'nilai_pilihan' => null,
                    'urutan' => 3,
                    'wajib' => false,
                    'aktif' => false,
                ],
                [
                    'nama_kolom' => 'pengajuan_ke',
                    'label' => 'Pemeriksaan Ke-',
                    'tipe_kolom' => TipeKolom::Angka,
                    'aturan_validasi' => json_encode(['nullable', 'integer', 'min:1']),
                    'nilai_pilihan' => null,
                    'urutan' => 4,
                    'wajib' => false,
                ],
                [
                    'nama_kolom' => 'pengajuan_sebelumnya_id',
                    'label' => 'ID Pengajuan Sebelumnya (Jika Revisi)',
                    'tipe_kolom' => TipeKolom::Teks,
                    'aturan_validasi' => json_encode(['nullable', 'string']),
                    'nilai_pilihan' => null,
                    'urutan' => 5,
                    'wajib' => false,
                ],
            ];

            foreach ($kolom13 as $k) {
                KolomLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layanan13->id,
                        'nama_kolom' => $k['nama_kolom'],
                    ],
                    $k
                );
            }

            $langkah13 = [
                [
                    'nama_langkah' => 'Pengisian Data Skripsi & Pembimbing',
                    'tipe_langkah' => TipeLangkah::IsiFormulir,
                    'peran_pelaku' => 'mahasiswa',
                    'urutan' => 1,
                    'is_active' => true,
                ],
                [
                    'nama_langkah' => 'Pemeriksaan Berkas & Uji Turnitin',
                    'tipe_langkah' => TipeLangkah::VerifikasiAdmin,
                    'peran_pelaku' => 'admin_fakultas',
                    'urutan' => 2,
                    'is_active' => true,
                ],
                [
                    'nama_langkah' => 'Penerbitan Surat Keterangan Turnitin',
                    'tipe_langkah' => TipeLangkah::PenerbitanDokumen,
                    'peran_pelaku' => 'admin_fakultas',
                    'urutan' => 3,
                    'is_active' => true,
                ],
            ];

            foreach ($langkah13 as $l) {
                LangkahLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layanan13->id,
                        'urutan' => $l['urutan'],
                    ],
                    $l
                );
            }

            JadwalLayanan::updateOrCreate(
                [
                    'periode_id' => $periode->id,
                    'layanan_id' => $layanan13->id,
                ],
                [
                    'tanggal_buka' => '2026-09-01 00:00:00',
                    'tanggal_tutup' => '2027-01-31 23:59:59',
                    'is_active' => true,
                ]
            );
        }

        // 11b. Konfigurasi Kolom dan Langkah Modul Remedial (17_18)
        $layanan17 = $layananModelMap['17_18'] ?? null;
        if ($layanan17) {
            $kolom17 = [
                [
                    'nama_kolom' => 'semester_aktif',
                    'label' => 'Semester Berjalan',
                    'tipe_kolom' => TipeKolom::Pilihan,
                    'aturan_validasi' => json_encode(['required', 'string']),
                    'nilai_pilihan' => ['1', '2', '3', '4', '5', '6', '7', '8'],
                    'urutan' => 1,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'total_sks',
                    'label' => 'Total SKS yang Diajukan',
                    'tipe_kolom' => TipeKolom::Angka,
                    'aturan_validasi' => json_encode(['required', 'integer', 'min:1', 'max:9']),
                    'nilai_pilihan' => null,
                    'urutan' => 2,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'mata_kuliah',
                    'label' => 'Rincian Mata Kuliah Remedial',
                    'tipe_kolom' => TipeKolom::AreaTeks,
                    'aturan_validasi' => json_encode(['required']),
                    'nilai_pilihan' => null,
                    'urutan' => 3,
                    'wajib' => true,
                ],
            ];

            foreach ($kolom17 as $k) {
                KolomLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layanan17->id,
                        'nama_kolom' => $k['nama_kolom'],
                    ],
                    $k
                );
            }

            $langkah17 = [
                [
                    'nama_langkah' => 'Pengisian Formulir Pendaftaran Remedial',
                    'tipe_langkah' => TipeLangkah::IsiFormulir,
                    'peran_pelaku' => 'mahasiswa',
                    'urutan' => 1,
                    'is_active' => true,
                ],
                [
                    'nama_langkah' => 'Verifikasi Pembayaran & Berkas Remedial',
                    'tipe_langkah' => TipeLangkah::VerifikasiAdmin,
                    'peran_pelaku' => 'admin_fakultas',
                    'urutan' => 2,
                    'is_active' => true,
                ],
            ];

            foreach ($langkah17 as $l) {
                LangkahLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layanan17->id,
                        'urutan' => $l['urutan'],
                    ],
                    $l
                );
            }
        }

        // 11c. Konfigurasi Kartu Mandiri Mahasiswa (05_data_penelitian, 05_kunjungan_industri, 05_rekomendasi_prodi)
        $layananDataPenelitian = $layananModelMap['05_data_penelitian'] ?? null;
        if ($layananDataPenelitian) {
            $kolomDataPenelitian = [
                [
                    'nama_kolom' => 'atas_nama',
                    'label' => 'Atas Nama Pengajuan',
                    'tipe_kolom' => TipeKolom::Pilihan,
                    'aturan_validasi' => json_encode(['required', 'string', 'in:Perorangan,Program Studi']),
                    'nilai_pilihan' => ['Perorangan', 'Program Studi'],
                    'urutan' => 1,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'judul_penelitian',
                    'label' => 'Judul Penelitian / Skripsi',
                    'tipe_kolom' => TipeKolom::Teks,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:255']),
                    'nilai_pilihan' => null,
                    'urutan' => 2,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'instansi_tujuan',
                    'label' => 'Instansi / Lembaga Dituju',
                    'tipe_kolom' => TipeKolom::Teks,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:255']),
                    'nilai_pilihan' => null,
                    'urutan' => 3,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'alamat_instansi',
                    'label' => 'Alamat Lengkap Instansi',
                    'tipe_kolom' => TipeKolom::AreaTeks,
                    'aturan_validasi' => json_encode(['required', 'string']),
                    'nilai_pilihan' => null,
                    'urutan' => 4,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'rincian_data',
                    'label' => 'Rincian Data yang Dibutuhkan',
                    'tipe_kolom' => TipeKolom::AreaTeks,
                    'aturan_validasi' => json_encode(['required', 'string']),
                    'nilai_pilihan' => null,
                    'urutan' => 5,
                    'wajib' => true,
                ],
            ];

            foreach ($kolomDataPenelitian as $k) {
                KolomLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layananDataPenelitian->id,
                        'nama_kolom' => $k['nama_kolom'],
                    ],
                    $k
                );
            }

            $langkahDataPenelitian = [
                [
                    'nama_langkah' => 'Pengisian Permohonan Data Penelitian',
                    'tipe_langkah' => TipeLangkah::IsiFormulir,
                    'peran_pelaku' => 'mahasiswa',
                    'urutan' => 1,
                    'is_active' => true,
                ],
                [
                    'nama_langkah' => 'Verifikasi dan Penerbitan Surat',
                    'tipe_langkah' => TipeLangkah::PenerbitanDokumen,
                    'peran_pelaku' => 'admin_fakultas',
                    'urutan' => 2,
                    'is_active' => true,
                ],
            ];

            foreach ($langkahDataPenelitian as $l) {
                LangkahLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layananDataPenelitian->id,
                        'urutan' => $l['urutan'],
                    ],
                    $l
                );
            }
        }

        $layananKunjungan = $layananModelMap['05_kunjungan_industri'] ?? null;
        if ($layananKunjungan) {
            $kolomKunjungan = [
                [
                    'nama_kolom' => 'atas_nama',
                    'label' => 'Atas Nama Pengajuan',
                    'tipe_kolom' => TipeKolom::Pilihan,
                    'aturan_validasi' => json_encode(['required', 'string', 'in:Perorangan,Program Studi']),
                    'nilai_pilihan' => ['Perorangan', 'Program Studi'],
                    'urutan' => 1,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'tempat_kunjungan',
                    'label' => 'Perusahaan / Tempat Kunjungan',
                    'tipe_kolom' => TipeKolom::Teks,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:255']),
                    'nilai_pilihan' => null,
                    'urutan' => 2,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'alamat_perusahaan',
                    'label' => 'Alamat Lengkap Perusahaan',
                    'tipe_kolom' => TipeKolom::AreaTeks,
                    'aturan_validasi' => json_encode(['required', 'string']),
                    'nilai_pilihan' => null,
                    'urutan' => 3,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'tujuan_kunjungan',
                    'label' => 'Keperluan / Tujuan Kunjungan',
                    'tipe_kolom' => TipeKolom::AreaTeks,
                    'aturan_validasi' => json_encode(['required', 'string']),
                    'nilai_pilihan' => null,
                    'urutan' => 4,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'tanggal_kunjungan',
                    'label' => 'Tanggal Pelaksanaan Kunjungan',
                    'tipe_kolom' => TipeKolom::Tanggal,
                    'aturan_validasi' => json_encode(['required', 'date']),
                    'nilai_pilihan' => null,
                    'urutan' => 5,
                    'wajib' => true,
                ],
            ];

            foreach ($kolomKunjungan as $k) {
                KolomLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layananKunjungan->id,
                        'nama_kolom' => $k['nama_kolom'],
                    ],
                    $k
                );
            }

            $langkahKunjungan = [
                [
                    'nama_langkah' => 'Pengisian Permohonan Kunjungan Industri',
                    'tipe_langkah' => TipeLangkah::IsiFormulir,
                    'peran_pelaku' => 'mahasiswa',
                    'urutan' => 1,
                    'is_active' => true,
                ],
                [
                    'nama_langkah' => 'Verifikasi dan Penerbitan Surat',
                    'tipe_langkah' => TipeLangkah::PenerbitanDokumen,
                    'peran_pelaku' => 'admin_fakultas',
                    'urutan' => 2,
                    'is_active' => true,
                ],
            ];

            foreach ($langkahKunjungan as $l) {
                LangkahLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layananKunjungan->id,
                        'urutan' => $l['urutan'],
                    ],
                    $l
                );
            }
        }

        $layananRekomendasi = $layananModelMap['05_rekomendasi_prodi'] ?? null;
        if ($layananRekomendasi) {
            $kolomRekomendasi = [
                [
                    'nama_kolom' => 'atas_nama',
                    'label' => 'Atas Nama Pengajuan',
                    'tipe_kolom' => TipeKolom::Pilihan,
                    'aturan_validasi' => json_encode(['required', 'string', 'in:Perorangan,Program Studi']),
                    'nilai_pilihan' => ['Perorangan', 'Program Studi'],
                    'urutan' => 1,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'instansi_tujuan',
                    'label' => 'Instansi / Lembaga yang Dituju (Opsional)',
                    'tipe_kolom' => TipeKolom::Teks,
                    'aturan_validasi' => json_encode(['nullable', 'string', 'max:255']),
                    'nilai_pilihan' => null,
                    'urutan' => 2,
                    'wajib' => false,
                ],
                [
                    'nama_kolom' => 'keperluan_rekomendasi',
                    'label' => 'Keperluan Surat Rekomendasi',
                    'tipe_kolom' => TipeKolom::AreaTeks,
                    'aturan_validasi' => json_encode(['required', 'string']),
                    'nilai_pilihan' => null,
                    'urutan' => 3,
                    'wajib' => true,
                ],
            ];

            foreach ($kolomRekomendasi as $k) {
                KolomLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layananRekomendasi->id,
                        'nama_kolom' => $k['nama_kolom'],
                    ],
                    $k
                );
            }

            $langkahRekomendasi = [
                [
                    'nama_langkah' => 'Pengisian Permohonan Surat Rekomendasi',
                    'tipe_langkah' => TipeLangkah::IsiFormulir,
                    'peran_pelaku' => 'mahasiswa',
                    'urutan' => 1,
                    'is_active' => true,
                ],
                [
                    'nama_langkah' => 'Verifikasi dan Penerbitan Rekomendasi',
                    'tipe_langkah' => TipeLangkah::PenerbitanDokumen,
                    'peran_pelaku' => 'admin_fakultas',
                    'urutan' => 2,
                    'is_active' => true,
                ],
            ];

            foreach ($langkahRekomendasi as $l) {
                LangkahLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layananRekomendasi->id,
                        'urutan' => $l['urutan'],
                    ],
                    $l
                );
            }
        }

        // 11d. Konfigurasi Kolom dan Langkah Layanan SK Ormawa (sk-ormawa)
        $layananOrmawa = $layananModelMap['sk-ormawa'] ?? null;
        if ($layananOrmawa) {
            $kolomOrmawa = [
                [
                    'nama_kolom' => 'nama',
                    'label' => 'Nama Penanggung Jawab',
                    'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:150']),
                    'nilai_pilihan' => null,
                    'urutan' => 1,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'nim',
                    'label' => 'NIM Penanggung Jawab',
                    'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:20']),
                    'nilai_pilihan' => null,
                    'urutan' => 2,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'prodi',
                    'label' => 'Program Studi',
                    'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:100']),
                    'nilai_pilihan' => null,
                    'urutan' => 3,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'nama_ormawa',
                    'label' => 'Nama Organisasi Mahasiswa',
                    'tipe_kolom' => TipeKolom::Teks,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:150']),
                    'nilai_pilihan' => null,
                    'urutan' => 4,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'periode_kepengurusan',
                    'label' => 'Periode Kepengurusan',
                    'tipe_kolom' => TipeKolom::Teks,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:50']),
                    'nilai_pilihan' => null,
                    'urutan' => 5,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'catatan',
                    'label' => 'Catatan Permohonan',
                    'tipe_kolom' => TipeKolom::AreaTeks,
                    'aturan_validasi' => json_encode(['nullable', 'string']),
                    'nilai_pilihan' => null,
                    'urutan' => 6,
                    'wajib' => false,
                ],
            ];

            foreach ($kolomOrmawa as $k) {
                KolomLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layananOrmawa->id,
                        'nama_kolom' => $k['nama_kolom'],
                    ],
                    $k
                );
            }

            $langkahOrmawa = [
                [
                    'nama_langkah' => 'Pengisian Formulir Legalitas Ormawa',
                    'tipe_langkah' => TipeLangkah::IsiFormulir,
                    'peran_pelaku' => 'mahasiswa',
                    'urutan' => 1,
                    'is_active' => true,
                ],
                [
                    'nama_langkah' => 'Unggah Berkas Legalitas Ormawa',
                    'tipe_langkah' => TipeLangkah::UnggahBerkas,
                    'peran_pelaku' => 'mahasiswa',
                    'urutan' => 2,
                    'is_active' => true,
                ],
                [
                    'nama_langkah' => 'Verifikasi & Validasi Dokumen Legalitas oleh Admin FRS',
                    'tipe_langkah' => TipeLangkah::VerifikasiAdmin,
                    'peran_pelaku' => 'admin_fakultas',
                    'urutan' => 3,
                    'is_active' => true,
                ],
            ];

            foreach ($langkahOrmawa as $l) {
                LangkahLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layananOrmawa->id,
                        'urutan' => $l['urutan'],
                    ],
                    $l
                );
            }
        }

        // 11e. Konfigurasi Kolom dan Langkah Layanan Surat Tugas Dosen (05_surat_tugas_dosen)
        $layananStd = $layananModelMap['05_surat_tugas_dosen'] ?? null;
        if ($layananStd) {
            $kolomStd = [
                [
                    'nama_kolom' => 'nama',
                    'label' => 'Nama Lengkap & Gelar',
                    'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:150']),
                    'nilai_pilihan' => null,
                    'urutan' => 1,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'nidn',
                    'label' => 'NIDN Dosen',
                    'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:20']),
                    'nilai_pilihan' => null,
                    'urutan' => 2,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'prodi',
                    'label' => 'Program Studi',
                    'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:100']),
                    'nilai_pilihan' => null,
                    'urutan' => 3,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'no_hp',
                    'label' => 'Nomor WhatsApp Aktif',
                    'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:30']),
                    'nilai_pilihan' => null,
                    'urutan' => 4,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'penugasan_sebagai',
                    'label' => 'Penugasan Sebagai',
                    'tipe_kolom' => TipeKolom::Teks,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:100']),
                    'nilai_pilihan' => null,
                    'urutan' => 5,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'penyelenggara',
                    'label' => 'Penyelenggara Kegiatan',
                    'tipe_kolom' => TipeKolom::Teks,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:150']),
                    'nilai_pilihan' => null,
                    'urutan' => 6,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'tempat',
                    'label' => 'Tempat Kegiatan',
                    'tipe_kolom' => TipeKolom::Teks,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:150']),
                    'nilai_pilihan' => null,
                    'urutan' => 7,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'agenda',
                    'label' => 'Agenda / Nama Kegiatan',
                    'tipe_kolom' => TipeKolom::AreaTeks,
                    'aturan_validasi' => json_encode(['required', 'string']),
                    'nilai_pilihan' => null,
                    'urutan' => 8,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'tanggal_mulai',
                    'label' => 'Tanggal Mulai Kegiatan',
                    'tipe_kolom' => TipeKolom::Tanggal,
                    'aturan_validasi' => json_encode(['required', 'date']),
                    'nilai_pilihan' => null,
                    'urutan' => 9,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'waktu_mulai',
                    'label' => 'Jam Mulai Kegiatan (WITA)',
                    'tipe_kolom' => TipeKolom::Teks,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:20']),
                    'nilai_pilihan' => null,
                    'urutan' => 10,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'tanggal_selesai',
                    'label' => 'Tanggal Selesai Kegiatan',
                    'tipe_kolom' => TipeKolom::Tanggal,
                    'aturan_validasi' => json_encode(['required', 'date']),
                    'nilai_pilihan' => null,
                    'urutan' => 11,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'waktu_selesai',
                    'label' => 'Jam Selesai Kegiatan (WITA)',
                    'tipe_kolom' => TipeKolom::Teks,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:20']),
                    'nilai_pilihan' => null,
                    'urutan' => 12,
                    'wajib' => true,
                ],
            ];

            KolomLayanan::where('layanan_id', $layananStd->id)
                ->where('nama_kolom', 'waktu')
                ->delete();

            foreach ($kolomStd as $k) {
                KolomLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layananStd->id,
                        'nama_kolom' => $k['nama_kolom'],
                    ],
                    $k
                );
            }

            $langkahStd = [
                [
                    'nama_langkah' => 'Pengisian Formulir Surat Tugas Dosen',
                    'tipe_langkah' => TipeLangkah::IsiFormulir,
                    'peran_pelaku' => 'dosen',
                    'urutan' => 1,
                    'is_active' => true,
                ],
                [
                    'nama_langkah' => 'Unggah Bukti Undangan & Brosur Kegiatan',
                    'tipe_langkah' => TipeLangkah::UnggahBerkas,
                    'peran_pelaku' => 'dosen',
                    'urutan' => 2,
                    'is_active' => true,
                ],
                [
                    'nama_langkah' => 'Verifikasi dan Penerbitan Surat Tugas (STD)',
                    'tipe_langkah' => TipeLangkah::PenerbitanDokumen,
                    'peran_pelaku' => 'admin_fakultas',
                    'urutan' => 3,
                    'is_active' => true,
                ],
            ];

            foreach ($langkahStd as $l) {
                LangkahLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layananStd->id,
                        'urutan' => $l['urutan'],
                    ],
                    $l
                );
            }
        }

        // 11e-2. Konfigurasi Kolom dan Langkah Layanan Surat Pengantar Izin Penelitian & Izin Pengabdian Dosen
        $kolomIdentitasDosen = [
            ['nama_kolom' => 'nama', 'label' => 'Nama Lengkap & Gelar', 'tipe_kolom' => TipeKolom::OtomatisDariAkun, 'aturan' => ['required', 'string', 'max:150'], 'wajib' => true],
            ['nama_kolom' => 'nidn', 'label' => 'NIDN Dosen', 'tipe_kolom' => TipeKolom::OtomatisDariAkun, 'aturan' => ['required', 'string', 'max:20'], 'wajib' => true],
            ['nama_kolom' => 'prodi', 'label' => 'Program Studi', 'tipe_kolom' => TipeKolom::OtomatisDariAkun, 'aturan' => ['required', 'string', 'max:100'], 'wajib' => true],
            ['nama_kolom' => 'no_hp', 'label' => 'Nomor WhatsApp Aktif', 'tipe_kolom' => TipeKolom::OtomatisDariAkun, 'aturan' => ['required', 'string', 'max:30'], 'wajib' => true],
        ];

        $konfigurasiSuratDosen = [
            '05_izin_penelitian_dosen' => [
                'kolom' => array_merge($kolomIdentitasDosen, [
                    ['nama_kolom' => 'nama_instansi', 'label' => 'Nama Instansi / Lembaga Tujuan', 'tipe_kolom' => TipeKolom::Teks, 'aturan' => ['required', 'string', 'max:200'], 'wajib' => true],
                    ['nama_kolom' => 'alamat_instansi', 'label' => 'Alamat / Kota Tujuan', 'tipe_kolom' => TipeKolom::AreaTeks, 'aturan' => ['required', 'string', 'max:300'], 'wajib' => true],
                    ['nama_kolom' => 'judul_penelitian', 'label' => 'Judul Penelitian', 'tipe_kolom' => TipeKolom::AreaTeks, 'aturan' => ['required', 'string', 'max:300'], 'wajib' => true],
                    ['nama_kolom' => 'kegiatan_penelitian', 'label' => 'Kegiatan / Bentuk Penelitian', 'tipe_kolom' => TipeKolom::AreaTeks, 'aturan' => ['required', 'string', 'max:300'], 'wajib' => true],
                    ['nama_kolom' => 'tanggal_mulai', 'label' => 'Tanggal Mulai Penelitian', 'tipe_kolom' => TipeKolom::Tanggal, 'aturan' => ['required', 'date'], 'wajib' => true],
                    ['nama_kolom' => 'tanggal_selesai', 'label' => 'Tanggal Selesai Penelitian', 'tipe_kolom' => TipeKolom::Tanggal, 'aturan' => ['required', 'date'], 'wajib' => true],
                ]),
                'langkah' => [
                    ['nama_langkah' => 'Pengisian Formulir Surat Pengantar Izin Penelitian Dosen', 'tipe_langkah' => TipeLangkah::IsiFormulir, 'peran_pelaku' => 'dosen'],
                    ['nama_langkah' => 'Unggah Surat Pengantar Prodi / Bukti Pendukung', 'tipe_langkah' => TipeLangkah::UnggahBerkas, 'peran_pelaku' => 'dosen'],
                    ['nama_langkah' => 'Verifikasi dan Penerbitan Surat Pengantar Izin Penelitian (AK)', 'tipe_langkah' => TipeLangkah::PenerbitanDokumen, 'peran_pelaku' => 'admin_fakultas'],
                ],
            ],
            '05_izin_pengabdian_dosen' => [
                'kolom' => array_merge($kolomIdentitasDosen, [
                    ['nama_kolom' => 'nama_instansi', 'label' => 'Nama Instansi / Mitra Pengabdian', 'tipe_kolom' => TipeKolom::Teks, 'aturan' => ['required', 'string', 'max:200'], 'wajib' => true],
                    ['nama_kolom' => 'alamat_instansi', 'label' => 'Alamat / Lokasi Mitra', 'tipe_kolom' => TipeKolom::AreaTeks, 'aturan' => ['required', 'string', 'max:300'], 'wajib' => true],
                    ['nama_kolom' => 'tema_pengabdian', 'label' => 'Tema / Judul Pengabdian (PkM)', 'tipe_kolom' => TipeKolom::AreaTeks, 'aturan' => ['required', 'string', 'max:300'], 'wajib' => true],
                    ['nama_kolom' => 'bentuk_kegiatan', 'label' => 'Bentuk Kegiatan & Sasaran Peserta', 'tipe_kolom' => TipeKolom::AreaTeks, 'aturan' => ['required', 'string', 'max:300'], 'wajib' => true],
                    ['nama_kolom' => 'tanggal_mulai', 'label' => 'Tanggal Mulai Pelaksanaan', 'tipe_kolom' => TipeKolom::Tanggal, 'aturan' => ['required', 'date'], 'wajib' => true],
                    ['nama_kolom' => 'tanggal_selesai', 'label' => 'Tanggal Selesai Pelaksanaan', 'tipe_kolom' => TipeKolom::Tanggal, 'aturan' => ['required', 'date'], 'wajib' => true],
                    ['nama_kolom' => 'sumber_dana', 'label' => 'Sumber Dana / Hibah (Opsional)', 'tipe_kolom' => TipeKolom::Teks, 'aturan' => ['nullable', 'string', 'max:255'], 'wajib' => false],
                ]),
                'langkah' => [
                    ['nama_langkah' => 'Pengisian Formulir Surat Pengantar Izin Pengabdian Dosen', 'tipe_langkah' => TipeLangkah::IsiFormulir, 'peran_pelaku' => 'dosen'],
                    ['nama_langkah' => 'Unggah Surat Pengantar Prodi / Bukti Pendukung', 'tipe_langkah' => TipeLangkah::UnggahBerkas, 'peran_pelaku' => 'dosen'],
                    ['nama_langkah' => 'Verifikasi dan Penerbitan Surat Pengantar Izin Pengabdian (SPP)', 'tipe_langkah' => TipeLangkah::PenerbitanDokumen, 'peran_pelaku' => 'admin_fakultas'],
                ],
            ],
        ];

        foreach ($konfigurasiSuratDosen as $kodeLayananDosen => $konfigurasi) {
            $layananDosen = $layananModelMap[$kodeLayananDosen] ?? null;
            if (! $layananDosen) {
                continue;
            }

            // Penerima surat cukup instansi saja; jabatan diisi admin saat verifikasi bila perlu.
            KolomLayanan::where('layanan_id', $layananDosen->id)->where('nama_kolom', 'jabatan_tujuan')->delete();

            foreach ($konfigurasi['kolom'] as $indeks => $kolom) {
                KolomLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layananDosen->id,
                        'nama_kolom' => $kolom['nama_kolom'],
                    ],
                    [
                        'nama_kolom' => $kolom['nama_kolom'],
                        'label' => $kolom['label'],
                        'tipe_kolom' => $kolom['tipe_kolom'],
                        'aturan_validasi' => json_encode($kolom['aturan']),
                        'nilai_pilihan' => null,
                        'urutan' => $indeks + 1,
                        'wajib' => $kolom['wajib'],
                    ]
                );
            }

            foreach ($konfigurasi['langkah'] as $indeks => $langkah) {
                LangkahLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layananDosen->id,
                        'urutan' => $indeks + 1,
                    ],
                    $langkah + ['urutan' => $indeks + 1, 'is_active' => true]
                );
            }
        }

        // 11f. Konfigurasi Kolom dan Langkah Layanan Peminjaman Gedung (05_peminjaman_gedung)
        $layananGedung = $layananModelMap['05_peminjaman_gedung'] ?? null;
        if ($layananGedung) {
            $kolomGedung = [
                [
                    'nama_kolom' => 'mode_layanan_gedung',
                    'label' => 'Jenis Permohonan',
                    'tipe_kolom' => TipeKolom::Pilihan,
                    'aturan_validasi' => json_encode(['required', 'string']),
                    'nilai_pilihan' => [
                        PenerbitanService::MODE_GEDUNG_GABUNGAN,
                        PenerbitanService::MODE_GEDUNG_SAJA,
                        PenerbitanService::MODE_GEDUNG_IZIN_SAJA,
                    ],
                    'urutan' => 1,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'jenis_pemohon',
                    'label' => 'Kategori Pemohon',
                    'tipe_kolom' => TipeKolom::Pilihan,
                    'aturan_validasi' => json_encode(['required', 'string']),
                    'nilai_pilihan' => ['Perorangan', 'Ormawa'],
                    'urutan' => 2,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'ormawa_id',
                    'label' => 'Organisasi Mahasiswa (Ormawa)',
                    'tipe_kolom' => TipeKolom::Pilihan,
                    'aturan_validasi' => json_encode(['required', 'integer']),
                    'nilai_pilihan' => null,
                    'urutan' => 3,
                    'wajib' => true,
                    'kondisi_kolom' => 'jenis_pemohon',
                    'kondisi_nilai' => 'Ormawa',
                    'kondisi_operator' => '=',
                ],
                [
                    'nama_kolom' => 'nama',
                    'label' => 'Nama Penanggung Jawab',
                    'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:150']),
                    'nilai_pilihan' => null,
                    'urutan' => 4,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'nim',
                    'label' => 'NIM / NIDN Penanggung Jawab',
                    'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:20']),
                    'nilai_pilihan' => null,
                    'urutan' => 5,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'prodi',
                    'label' => 'Program Studi',
                    'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:100']),
                    'nilai_pilihan' => null,
                    'urutan' => 6,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'no_hp',
                    'label' => 'Nomor WhatsApp Aktif',
                    'tipe_kolom' => TipeKolom::Teks,
                    'aturan_validasi' => json_encode(['required', 'string', 'digits_between:1,13']),
                    'nilai_pilihan' => null,
                    'urutan' => 7,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'nama_gedung',
                    'label' => 'Nama Gedung yang Dipinjam',
                    'tipe_kolom' => TipeKolom::Teks,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:150']),
                    'nilai_pilihan' => null,
                    'urutan' => 8,
                    'wajib' => true,
                    'kondisi_kolom' => 'mode_layanan_gedung',
                    'kondisi_nilai' => PenerbitanService::MODE_GEDUNG_IZIN_SAJA,
                    'kondisi_operator' => '!=',
                ],
                [
                    'nama_kolom' => 'ruangan_digunakan',
                    'label' => 'Ruangan yang Digunakan',
                    'tipe_kolom' => TipeKolom::AreaTeks,
                    'aturan_validasi' => json_encode(['required', 'string']),
                    'nilai_pilihan' => null,
                    'urutan' => 9,
                    'wajib' => true,
                    'kondisi_kolom' => 'mode_layanan_gedung',
                    'kondisi_nilai' => PenerbitanService::MODE_GEDUNG_IZIN_SAJA,
                    'kondisi_operator' => '!=',
                ],
                [
                    'nama_kolom' => 'tempat_kegiatan',
                    'label' => 'Tempat Kegiatan',
                    'tipe_kolom' => TipeKolom::Teks,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:255']),
                    'nilai_pilihan' => null,
                    'urutan' => 10,
                    'wajib' => true,
                    'kondisi_kolom' => 'mode_layanan_gedung',
                    'kondisi_nilai' => PenerbitanService::MODE_GEDUNG_IZIN_SAJA,
                    'kondisi_operator' => '=',
                ],
                [
                    'nama_kolom' => 'agenda_kegiatan',
                    'label' => 'Agenda / Keperluan Kegiatan',
                    'tipe_kolom' => TipeKolom::AreaTeks,
                    'aturan_validasi' => json_encode(['required', 'string']),
                    'nilai_pilihan' => null,
                    'urutan' => 11,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'tanggal_mulai',
                    'label' => 'Tanggal Mulai Penggunaan',
                    'tipe_kolom' => TipeKolom::Tanggal,
                    'aturan_validasi' => json_encode(['required', 'date']),
                    'nilai_pilihan' => null,
                    'urutan' => 12,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'waktu_mulai',
                    'label' => 'Jam Mulai (WITA)',
                    'tipe_kolom' => TipeKolom::Teks,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:20']),
                    'nilai_pilihan' => null,
                    'urutan' => 13,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'tanggal_selesai',
                    'label' => 'Tanggal Selesai Penggunaan',
                    'tipe_kolom' => TipeKolom::Tanggal,
                    'aturan_validasi' => json_encode(['required', 'date']),
                    'nilai_pilihan' => null,
                    'urutan' => 14,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'waktu_selesai',
                    'label' => 'Jam Selesai (WITA)',
                    'tipe_kolom' => TipeKolom::Teks,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:20']),
                    'nilai_pilihan' => null,
                    'urutan' => 15,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'jenis_tujuan_gedung',
                    'label' => 'Tujuan Surat (Yth.)',
                    'tipe_kolom' => TipeKolom::Pilihan,
                    'aturan_validasi' => json_encode(['required', 'string']),
                    'nilai_pilihan' => [
                        PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
                        PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA,
                    ],
                    'urutan' => 16,
                    'wajib' => true,
                    'kondisi_kolom' => 'mode_layanan_gedung',
                    'kondisi_nilai' => PenerbitanService::MODE_GEDUNG_IZIN_SAJA,
                    'kondisi_operator' => '!=',
                ],
                [
                    'nama_kolom' => 'instansi_tujuan_alamat',
                    'label' => 'Alamat / Instansi Tujuan',
                    'tipe_kolom' => TipeKolom::AreaTeks,
                    'aturan_validasi' => json_encode(['nullable', 'string', 'max:500']),
                    'nilai_pilihan' => null,
                    'urutan' => 17,
                    'wajib' => true,
                    'kondisi_kolom' => 'jenis_tujuan_gedung',
                    'kondisi_nilai' => PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA,
                    'kondisi_operator' => '=',
                ],
                [
                    'nama_kolom' => 'nomor_surat_ormawa',
                    'label' => 'Nomor Surat Pengajuan dari Ormawa / Pemohon',
                    'tipe_kolom' => TipeKolom::Teks,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:100']),
                    'nilai_pilihan' => null,
                    'urutan' => 18,
                    'wajib' => true,
                    'kondisi_kolom' => 'jenis_pemohon',
                    'kondisi_nilai' => 'Ormawa',
                    'kondisi_operator' => '=',
                ],
            ];

            // Penerima Gedung default DPPF; nama/jabatan pengelola diisi admin saat verifikasi bila perlu.
            // Migrasi pilihan Ormawa: hapus teks bebas lama `nama_ormawa`.
            KolomLayanan::where('layanan_id', $layananGedung->id)
                ->whereIn('nama_kolom', ['pejabat_tujuan_nama', 'pejabat_tujuan_jabatan', 'nama_ormawa'])
                ->delete();

            foreach ($kolomGedung as $k) {
                KolomLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layananGedung->id,
                        'nama_kolom' => $k['nama_kolom'],
                    ],
                    $k
                );
            }

            $langkahGedung = [
                [
                    'nama_langkah' => 'Pengisian Formulir Peminjaman Gedung & Izin Kegiatan',
                    'tipe_langkah' => TipeLangkah::IsiFormulir,
                    'peran_pelaku' => 'mahasiswa',
                    'urutan' => 1,
                    'is_active' => true,
                ],
                [
                    'nama_langkah' => 'Verifikasi Substantif & Jadwal Gedung oleh Admin FRS',
                    'tipe_langkah' => TipeLangkah::VerifikasiAdmin,
                    'peran_pelaku' => 'admin_fakultas',
                    'urutan' => 2,
                    'is_active' => true,
                ],
                [
                    'nama_langkah' => 'Penerbitan Atomik 2 Surat Dinas (Permohonan PP & Izin PIK)',
                    'tipe_langkah' => TipeLangkah::PenerbitanDokumen,
                    'peran_pelaku' => 'admin_fakultas',
                    'urutan' => 3,
                    'is_active' => true,
                ],
            ];

            foreach ($langkahGedung as $l) {
                LangkahLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layananGedung->id,
                        'urutan' => $l['urutan'],
                    ],
                    $l
                );
            }
        }

        // Definisi Kolom & Langkah Formulir Layanan 15_16 (Pendaftaran & Syarat Yudisium)
        $layananYudisium = $layananModelMap['15_16'] ?? null;
        if ($layananYudisium) {
            $kolomYudisium = [
                [
                    'nama_kolom' => 'dosen_pa_id',
                    'label' => 'Dosen Pembimbing Akademik (Dosen PA)',
                    'tipe_kolom' => TipeKolom::PilihDosen,
                    'aturan_validasi' => json_encode(['required', 'exists:users,id']),
                    'nilai_pilihan' => null,
                    'urutan' => 1,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'judul_skripsi',
                    'label' => 'Judul Skripsi (Bahasa Indonesia)',
                    'tipe_kolom' => TipeKolom::AreaTeks,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:500']),
                    'nilai_pilihan' => null,
                    'urutan' => 2,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'judul_skripsi_en',
                    'label' => 'Judul Skripsi (Bahasa Inggris / US)',
                    'tipe_kolom' => TipeKolom::AreaTeks,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:500']),
                    'nilai_pilihan' => null,
                    'urutan' => 3,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'pembimbing_nama',
                    'label' => 'Nama Dosen Pembimbing Skripsi',
                    'tipe_kolom' => TipeKolom::PilihDosen,
                    'aturan_validasi' => json_encode(['required', 'exists:users,id']),
                    'nilai_pilihan' => null,
                    'urutan' => 4,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'penguji_1_nama',
                    'label' => 'Nama Dosen Penguji 1',
                    'tipe_kolom' => TipeKolom::PilihDosen,
                    'aturan_validasi' => json_encode(['required', 'exists:users,id']),
                    'nilai_pilihan' => null,
                    'urutan' => 5,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'penguji_2_nama',
                    'label' => 'Nama Dosen Penguji 2',
                    'tipe_kolom' => TipeKolom::PilihDosen,
                    'aturan_validasi' => json_encode(['required', 'exists:users,id']),
                    'nilai_pilihan' => null,
                    'urutan' => 6,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'nilai_ta',
                    'label' => 'Nilai Tugas Akhir',
                    'tipe_kolom' => TipeKolom::Pilihan,
                    'aturan_validasi' => json_encode(['required', 'in:A,A-,B+,B']),
                    'nilai_pilihan' => json_encode(['A', 'A-', 'B+', 'B']),
                    'urutan' => 7,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'ukuran_toga',
                    'label' => 'Ukuran Baju Toga Wisuda',
                    'tipe_kolom' => TipeKolom::Pilihan,
                    'aturan_validasi' => json_encode(['required', 'in:S,M,L,XL,XXL,XXXL,XXXXL']),
                    'nilai_pilihan' => json_encode(['S', 'M', 'L', 'XL', 'XXL', 'XXXL', 'XXXXL']),
                    'urutan' => 8,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'no_hp',
                    'label' => 'Nomor WhatsApp Aktif Mahasiswa',
                    'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                    'aturan_validasi' => json_encode(['required', 'string', 'max:30']),
                    'nilai_pilihan' => null,
                    'urutan' => 9,
                    'wajib' => true,
                ],
                [
                    'nama_kolom' => 'pesan_kesan',
                    'label' => 'Pesan & Kesan Selama Menempuh Studi di FRS',
                    'tipe_kolom' => TipeKolom::AreaTeks,
                    'aturan_validasi' => json_encode(['nullable', 'string', 'max:1000']),
                    'nilai_pilihan' => null,
                    'urutan' => 10,
                    'wajib' => false,
                ],
            ];

            foreach ($kolomYudisium as $k) {
                KolomLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layananYudisium->id,
                        'nama_kolom' => $k['nama_kolom'],
                    ],
                    $k
                );
            }

            $langkahYudisium = [
                [
                    'nama_langkah' => 'Isi Data Yudisium & Kirim ke Dosen PA (menu Pendaftaran Yudisium)',
                    'tipe_langkah' => TipeLangkah::IsiFormulir,
                    'peran_pelaku' => 'mahasiswa',
                    'urutan' => 1,
                    'is_active' => true,
                ],
                [
                    'nama_langkah' => 'Verifikasi Checklist Surat Persetujuan Yudisium oleh Dosen PA',
                    'tipe_langkah' => TipeLangkah::PersetujuanPejabat,
                    'peran_pelaku' => 'dosen',
                    'urutan' => 2,
                    'is_active' => true,
                ],
                [
                    'nama_langkah' => 'Cetak TTD Basah, Unggah Daftar Persyaratan & Ajukan ke Fakultas',
                    'tipe_langkah' => TipeLangkah::IsiFormulir,
                    'peran_pelaku' => 'mahasiswa',
                    'urutan' => 3,
                    'is_active' => true,
                ],
                [
                    'nama_langkah' => 'Verifikasi Berkas & Input Nilai Kelulusan oleh Admin FRS',
                    'tipe_langkah' => TipeLangkah::VerifikasiAdmin,
                    'peran_pelaku' => 'admin_fakultas',
                    'urutan' => 4,
                    'is_active' => true,
                ],
                [
                    'nama_langkah' => 'Penerbitan Surat Keterangan Lulus (SKL) Resmi Ber-QR',
                    'tipe_langkah' => TipeLangkah::PenerbitanDokumen,
                    'peran_pelaku' => 'admin_fakultas',
                    'urutan' => 5,
                    'is_active' => true,
                ],
            ];

            foreach ($langkahYudisium as $l) {
                LangkahLayanan::updateOrCreate(
                    [
                        'layanan_id' => $layananYudisium->id,
                        'urutan' => $l['urutan'],
                    ],
                    $l
                );
            }
        }

        // Pastikan jadwal buka Layanan 07 (Observasi Mata Kuliah) terbuka pada periode berjalan
        if (isset($layananModelMap['07'])) {
            JadwalLayanan::updateOrCreate(
                [
                    'periode_id' => $periode->id,
                    'layanan_id' => $layananModelMap['07']->id,
                ],
                [
                    'tanggal_buka' => '2026-09-01 00:00:00',
                    'tanggal_tutup' => '2027-01-31 23:59:59',
                    'is_active' => true,
                ]
            );
        }

        // 12. Dua kategori penghitung nomor surat (Permohonan & Peminjaman) untuk tahun akademik 2026/2027
        $tahunSekarang = 2026;
        foreach (KategoriNomorSurat::cases() as $kategori) {
            PenghitungNomorSurat::firstOrCreate(
                [
                    'kategori_nomor' => $kategori->value,
                    'tahun' => $tahunSekarang,
                ],
                [
                    'kode_surat' => '',
                    'nomor_terakhir' => 0,
                    'nomor_awal' => 1,
                ]
            );
        }

        PenghitungNomorTiket::firstOrCreate(
            ['tahun' => $tahunSekarang],
            ['nomor_terakhir' => 0]
        );
    }
}
