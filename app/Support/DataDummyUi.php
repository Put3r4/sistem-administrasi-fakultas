<?php

namespace App\Support;

/**
 * Sumber Tunggal Data Dummy Antarmuka UI (Tahap 2 & Tahap 4)
 *
 * Seluruh data representasi publik, katalog layanan, kalender akademik,
 * struktur organisasi, peminjaman ruangan, notifikasi, dan profil pengguna dipusatkan di sini.
 *
 * Data dummy simulasi antarmuka untuk modul M3 s.d. M7.
 */
class DataDummyUi
{
    /**
     * Data Pita Angka Statistik Beranda
     */
    public static function statistikBeranda(): array
    {
        return [
            [
                'label' => 'Layanan Digital',
                'nilai' => 20,
                'satuan' => '',
                'keterangan' => 'Administrasi terintegrasi',
                'ikon' => 'dokumen',
            ],
            [
                'label' => 'Program Studi',
                'nilai' => 4,
                'satuan' => 'Prodi',
                'keterangan' => 'Informatika, Elektro, Mesin, Industri',
                'ikon' => 'fakultas',
            ],
            [
                'label' => 'Dokumen Terverifikasi QR',
                'nilai' => 1480,
                'satuan' => '+',
                'keterangan' => 'Tanda tangan digital sah',
                'ikon' => 'qr',
            ],
            [
                'label' => 'Waktu Proses Rata-rata',
                'nilai' => 2,
                'satuan' => 'Hari Kerja',
                'keterangan' => 'Efisien tanpa antrean fisik',
                'ikon' => 'waktu',
            ],
        ];
    }

    /**
     * Langkah-langkah Cara Kerja Sistem Administrasi
     */
    public static function caraKerja(): array
    {
        return [
            [
                'langkah' => '01',
                'judul' => 'Daftar & Verifikasi Akun',
                'deskripsi' => 'Mahasiswa dan Dosen membuat akun menggunakan surel institusi @uts.ac.id dan diverifikasi secara cepat oleh Admin Fakultas.',
                'ikon' => 'pengguna',
            ],
            [
                'langkah' => '02',
                'judul' => 'Ajukan Layanan',
                'deskripsi' => 'Pilih dari 13 layanan administrasi terpadu, lengkapi formulir digital, dan unggah berkas persyaratan tanpa mencetak fisik.',
                'ikon' => 'formulir',
            ],
            [
                'langkah' => '03',
                'judul' => 'Pantau Status Real-Time',
                'deskripsi' => 'Lacak tahapan persetujuan dari Dosen PA, Kaprodi, hingga verifikasi Tata Usaha Fakultas secara transparan dan akuntabel.',
                'ikon' => 'status',
            ],
            [
                'langkah' => '04',
                'judul' => 'Unduh Dokumen Ber-QR',
                'deskripsi' => 'Dokumen resmi diterbitkan langsung oleh sistem dengan QR Code verifikasi unik yang dapat diuji keasliannya secara publik.',
                'ikon' => 'unduh',
            ],
        ];
    }

    /**
     * Kartu Layanan Dikelompokkan Seperti Rekap Resmi (4 Kelompok)
     */
    public static function kelompokLayanan(): array
    {
        return [
            [
                'id' => 'tentang',
                'nama' => 'Tentang Fakultas',
                'deskripsi' => 'Profil resmi, landasan mutu, visi misi keilmuan, dan bagan tata kelola Fakultas Rekayasa Sistem.',
                'layanan' => [
                    [
                        'nama' => 'Visi Misi Fakultas',
                        'deskripsi' => 'Arah strategis pendidikan rekayasa berbasis kearifan lokal berdaya saing nasional.',
                        'badge' => 'Informasi Publik',
                        'badge_varian' => 'info',
                        'tautan' => route('tentang', ['tab' => 'visi-misi']),
                        'tipe_aksi' => 'tautan',
                        'label_aksi' => 'Lihat Visi Misi',
                    ],
                    [
                        'nama' => 'Struktur Organisasi',
                        'deskripsi' => 'Bagan kepemimpinan Dekanat, Unit Penjamin Mutu, Manajer, serta 4 Ketua Program Studi.',
                        'badge' => 'Bagan Resmi',
                        'badge_varian' => 'info',
                        'tautan' => route('tentang', ['tab' => 'struktur']),
                        'tipe_aksi' => 'tautan',
                        'label_aksi' => 'Buka Struktur',
                    ],
                ],
            ],
            [
                'id' => 'layanan-informasi',
                'nama' => 'Layanan dan Informasi',
                'deskripsi' => 'Permohonan persuratan akademik, penelitian tugas akhir, izin observasi, cuti, dan cek plagiasi.',
                'layanan' => [
                    [
                        'nama' => 'Surat Permohonan (Dosen & Mhs)',
                        'deskripsi' => 'Penerbitan surat tugas, pengantar izin riset, surat rekomendasi, dan permohonan resmi fakultas.',
                        'badge' => 'Dibuka',
                        'badge_varian' => 'sukses',
                        'tautan' => route('login'),
                        'tipe_aksi' => 'login',
                        'label_aksi' => 'Masuk untuk mengajukan',
                    ],
                    [
                        'nama' => 'Permohonan Penelitian Tugas Akhir',
                        'deskripsi' => 'Surat izin pengambilan data lapangan pada instansi mitra untuk skripsi dan tugas akhir.',
                        'badge' => 'Dibuka',
                        'badge_varian' => 'sukses',
                        'tautan' => route('login'),
                        'tipe_aksi' => 'login',
                        'label_aksi' => 'Masuk untuk mengajukan',
                    ],
                    [
                        'nama' => 'Permohonan Observasi Mata Kuliah',
                        'deskripsi' => 'Surat pengantar survei lapangan atau praktikum kelompok mata kuliah semester berjalan.',
                        'badge' => 'Dibuka',
                        'badge_varian' => 'sukses',
                        'tautan' => route('login'),
                        'tipe_aksi' => 'login',
                        'label_aksi' => 'Masuk untuk mengajukan',
                    ],
                    [
                        'nama' => 'Permohonan Magang / MBKM Mandiri',
                        'deskripsi' => 'Pengantar magang industri dan validasi konversi SKS program Merdeka Belajar Kampus Merdeka.',
                        'badge' => 'Dibuka 02/02/2026 sampai 10/02/2026',
                        'badge_varian' => 'peringatan',
                        'tautan' => route('login'),
                        'tipe_aksi' => 'login',
                        'label_aksi' => 'Masuk untuk mengajukan',
                    ],
                    [
                        'nama' => 'Surat Keterangan Aktif Kuliah',
                        'deskripsi' => 'Dokumen resmi bukti status aktif untuk tunjangan gaji orang tua, beasiswa, dan BPJS.',
                        'badge' => 'Dibuka',
                        'badge_varian' => 'sukses',
                        'tautan' => route('login'),
                        'tipe_aksi' => 'login',
                        'label_aksi' => 'Masuk untuk mengajukan',
                    ],
                    [
                        'nama' => 'Cek Plagiasi Turnitin',
                        'deskripsi' => 'Uji kesamaan naskah proposal, skripsi Bab 1-4, dan artikel ilmiah sebelum diajukan sidang.',
                        'badge' => 'Dibuka',
                        'badge_varian' => 'sukses',
                        'tautan' => route('login'),
                        'tipe_aksi' => 'login',
                        'label_aksi' => 'Masuk untuk mengajukan',
                    ],
                ],
            ],
            [
                'id' => 'event-class',
                'nama' => 'Event, Ruangan & Akademik Terjadwal',
                'deskripsi' => 'Peminjaman fasilitas auditorium/lab dan tahapan evaluasi semesteran terikat jadwal.',
                'layanan' => [
                    [
                        'nama' => 'Peminjaman Ruangan & Lab',
                        'deskripsi' => 'Peminjaman Seminar Fakultas, Laboratorium Dasar, dan Laboratorium Lanjut.',
                        'badge' => 'Tersedia Slot',
                        'badge_varian' => 'sukses',
                        'tautan' => route('peminjaman-ruangan'),
                        'tipe_aksi' => 'tautan',
                        'label_aksi' => 'Cek Jadwal Ruangan',
                    ],
                    [
                        'nama' => 'Syarat & Pendaftaran Yudisium',
                        'deskripsi' => 'Verifikasi bebas pustaka, berkas skripsi final, dan persetujuan prodi untuk kelulusan.',
                        'badge' => 'Dibuka 13/07/2026 sampai 20/07/2026',
                        'badge_varian' => 'peringatan',
                        'tautan' => route('login'),
                        'tipe_aksi' => 'login',
                        'label_aksi' => 'Masuk untuk mengajukan',
                    ],
                    [
                        'nama' => 'Pendaftaran Ujian Remedial',
                        'deskripsi' => 'Pendaftaran perbaikan nilai mata kuliah bagi mahasiswa eligible di akhir semester.',
                        'badge' => 'Dibuka Akhir Semester',
                        'badge_varian' => 'peringatan',
                        'tautan' => route('login'),
                        'tipe_aksi' => 'login',
                        'label_aksi' => 'Masuk untuk mengajukan',
                    ],
                ],
            ],
            [
                'id' => 'informasi-kontak',
                'nama' => 'Informasi Kontak & Prestasi',
                'deskripsi' => 'Pusat bantuan langsung, rekonsiliasi data prestasi mahasiswa, dan saluran komunikasi terpadu.',
                'layanan' => [
                    [
                        'nama' => 'Pendataan Prestasi Mahasiswa',
                        'deskripsi' => 'Pelaporan raihan juara kompetisi sains, teknologi, seni, dan olahraga tingkat nasional/internasional.',
                        'badge' => 'Terbuka Sepanjang Tahun',
                        'badge_varian' => 'sukses',
                        'tautan' => route('login'),
                        'tipe_aksi' => 'login',
                        'label_aksi' => 'Masuk untuk mengajukan',
                    ],
                    [
                        'nama' => 'Layanan Bantuan & WhatsApp Terpadu',
                        'deskripsi' => 'Hubungi Tata Usaha Fakultas Rekayasa Sistem untuk konsultasi berkas dan kendala sistem.',
                        'badge' => 'Aktif Jam Kerja',
                        'badge_varian' => 'info',
                        'tautan' => route('kontak'),
                        'tipe_aksi' => 'tautan',
                        'label_aksi' => 'Hubungi Petugas',
                    ],
                ],
            ],
        ];
    }

    /**
     * Katalog 13 Layanan Publik untuk Halaman /layanan
     */
    public static function katalogLayanan(): array
    {
        return [
            [
                'id' => 1,
                'slug' => 'surat-permohonan',
                'nama' => 'Surat Permohonan (Dosen & Mahasiswa)',
                'kelompok' => 'surat',
                'kelompok_label' => 'Layanan Persuratan',
                'deskripsi' => 'Pengajuan surat permohonan resmi dari mahasiswa, dosen, maupun program studi kepada Dekanat.',
                'periode' => 'Dibuka',
                'periode_varian' => 'sukses',
                'waktu_proses' => '1-2 Hari Kerja',
                'sasaran' => 'Mahasiswa & Dosen',
                'persyaratan' => [
                    'Menggunakan akun surel kampus @uts.ac.id',
                    'Mengisi data perihal, instansi tujuan, dan alamat lengkap',
                    'Melampirkan draf kerangka acuan atau proposal kegiatan jika diperlukan',
                ],
                'butuh_login' => true,
            ],
            [
                'id' => 2,
                'slug' => 'penelitian-tugas-akhir',
                'nama' => 'Permohonan Penelitian Tugas Akhir',
                'kelompok' => 'tugas-akhir',
                'kelompok_label' => 'Tugas Akhir & Skripsi',
                'deskripsi' => 'Penerbitan surat izin pengambilan data dan riset lapangan pada instansi/perusahaan tempat skripsi.',
                'periode' => 'Dibuka',
                'periode_varian' => 'sukses',
                'waktu_proses' => '1-2 Hari Kerja',
                'sasaran' => 'Mahasiswa Tingkat Akhir',
                'persyaratan' => [
                    'Telah lulus Seminar Proposal Skripsi',
                    'Nama dan persetujuan Dosen Pembimbing Tugas Akhir',
                    'Nama instansi mitra, divisi, dan nama pejabat yang dituju',
                ],
                'butuh_login' => true,
            ],
            [
                'id' => 3,
                'slug' => 'observasi-mata-kuliah',
                'nama' => 'Permohonan Observasi Tugas Mata Kuliah',
                'kelompok' => 'surat',
                'kelompok_label' => 'Layanan Persuratan',
                'deskripsi' => 'Surat izin melakukan observasi, wawancara, atau pengambilan data kelompok untuk mata kuliah tertentu.',
                'periode' => 'Dibuka',
                'periode_varian' => 'sukses',
                'waktu_proses' => '1 Hari Kerja',
                'sasaran' => 'Mahasiswa Aktif',
                'persyaratan' => [
                    'Nama mata kuliah dan dosen pengampu mata kuliah terkait',
                    'Daftar lengkap nama dan NIM anggota kelompok',
                    'Lokasi instansi sasaran observasi',
                ],
                'butuh_login' => true,
            ],
            [
                'id' => 4,
                'slug' => 'magang-mbkm',
                'nama' => 'Permohonan Magang / PKL / MBKM Mandiri',
                'kelompok' => 'akademik',
                'kelompok_label' => 'Program Akademik',
                'deskripsi' => 'Surat pengantar resmi pendaftaran magang kerja industri atau praktik kerja lapangan MBKM Mandiri.',
                'periode' => 'Dibuka 02/02/2026 sampai 10/02/2026',
                'periode_varian' => 'peringatan',
                'waktu_proses' => '2-3 Hari Kerja',
                'sasaran' => 'Mahasiswa Minimal Semester 5',
                'persyaratan' => [
                    'Telah menyelesaikan minimal 80 SKS dengan IPK >= 2.50',
                    'Persetujuan Dosen Pembimbing Akademik (DPA)',
                    'Profil perusahaan mitra magang dan periode waktu pelaksanaan',
                ],
                'butuh_login' => true,
            ],
            [
                'id' => 5,
                'slug' => 'aktif-kuliah',
                'nama' => 'Surat Keterangan Aktif Kuliah',
                'kelompok' => 'surat',
                'kelompok_label' => 'Layanan Persuratan',
                'deskripsi' => 'Penerbitan surat keterangan sah bahwa mahasiswa terdaftar dan aktif berkuliah pada semester berjalan.',
                'periode' => 'Dibuka',
                'periode_varian' => 'sukses',
                'waktu_proses' => '1 Hari Kerja (Instan QR)',
                'sasaran' => 'Mahasiswa Aktif Terdaftar',
                'persyaratan' => [
                    'Telah menyelesaikan pembayaran SPP semester berjalan',
                    'KRS semester aktif telah disetujui Dosen PA',
                    'Data orang tua / instansi penjamin tunjangan kerja',
                ],
                'butuh_login' => true,
            ],
            [
                'id' => 6,
                'slug' => 'cuti-akademik',
                'nama' => 'Permohonan Cuti Akademik',
                'kelompok' => 'akademik',
                'kelompok_label' => 'Status Akademik',
                'deskripsi' => 'Pengajuan penghentian studi sementara secara sah tanpa kehilangan hak status kemahasiswaan.',
                'periode' => 'Dibuka 02/02/2026 sampai 10/02/2026',
                'periode_varian' => 'peringatan',
                'waktu_proses' => '3-5 Hari Kerja',
                'sasaran' => 'Mahasiswa Minimal Semester 3',
                'persyaratan' => [
                    'Bebas tanggungan administrasi keuangan dan perpustakaan',
                    'Surat persetujuan orang tua / wali bermaterai',
                    'Rekomendasi tertulis dari Dosen Pembimbing Akademik',
                ],
                'butuh_login' => true,
            ],
            [
                'id' => 7,
                'slug' => 'aktif-kuliah-kembali',
                'nama' => 'Permohonan Aktif Kuliah Kembali',
                'kelompok' => 'akademik',
                'kelompok_label' => 'Status Akademik',
                'deskripsi' => 'Permohonan pengaktifan kembali status perkuliahan setelah masa cuti akademik atau non-aktif.',
                'periode' => 'Dibuka 02/02/2026 sampai 10/02/2026',
                'periode_varian' => 'peringatan',
                'waktu_proses' => '2-3 Hari Kerja',
                'sasaran' => 'Mahasiswa Pasca Cuti',
                'persyaratan' => [
                    'Salinan Surat Keputusan Cuti Akademik sebelumnya',
                    'Bukti pelunasan registrasi administrasi aktif kembali',
                    'Konsultasi rencana studi bersama Dosen PA',
                ],
                'butuh_login' => true,
            ],
            [
                'id' => 8,
                'slug' => 'pindah-universitas',
                'nama' => 'Permohonan Pindah Universitas',
                'kelompok' => 'akademik',
                'kelompok_label' => 'Status Akademik',
                'deskripsi' => 'Penerbitan surat pelepasan dan transkrip akademik resmi untuk mutasi ke perguruan tinggi lain.',
                'periode' => 'Dibuka Mengikuti Periode',
                'periode_varian' => 'info',
                'waktu_proses' => '3-5 Hari Kerja',
                'sasaran' => 'Mahasiswa',
                'persyaratan' => [
                    'Surat permohonan bermaterai dengan tanda tangan orang tua',
                    'Surat bebas pinjaman lab, perpustakaan, dan keuangan',
                    'Surat penerimaan dari universitas tujuan jika ada',
                ],
                'butuh_login' => true,
            ],
            [
                'id' => 9,
                'slug' => 'cek-turnitin',
                'nama' => 'Cek Plagiasi Turnitin',
                'kelompok' => 'tugas-akhir',
                'kelompok_label' => 'Tugas Akhir & Skripsi',
                'deskripsi' => 'Pengecekan indeks kesamaan naskah skripsi Bab 1-4 untuk memenuhi ambang batas kelayakan sidang.',
                'periode' => 'Dibuka',
                'periode_varian' => 'sukses',
                'waktu_proses' => '1-2 Hari Kerja',
                'sasaran' => 'Mahasiswa Skripsi',
                'persyaratan' => [
                    'Mengunggah berkas naskah format .docx / .doc',
                    'Naskah terdiri dari Bab 1 sampai Bab 4 lengkap',
                    'Batas maksimal similarity index sesuai standar prodi (< 25%)',
                ],
                'butuh_login' => true,
            ],
            [
                'id' => 10,
                'slug' => 'peminjaman-ruangan',
                'nama' => 'Peminjaman Ruangan & Fasilitas',
                'kelompok' => 'fasilitas',
                'kelompok_label' => 'Fasilitas & Ruangan',
                'deskripsi' => 'Reservasi Seminar Fakultas, Laboratorium Dasar, dan Laboratorium Lanjut.',
                'periode' => 'Dibuka Tiap Hari Kerja',
                'periode_varian' => 'sukses',
                'waktu_proses' => '1 Hari Kerja',
                'sasaran' => 'Dosen & Lembaga Mahasiswa',
                'persyaratan' => [
                    'Nama penanggung jawab kegiatan (Dosen / Ketua Panitia)',
                    'Deskripsi kegiatan, perkiraan peserta, dan kebutuhan alat',
                    'Mematuhi tata tertib kebersihan dan keselamatan laboratorium',
                ],
                'butuh_login' => true,
            ],
            [
                'id' => 11,
                'slug' => 'yudisium',
                'nama' => 'Pendaftaran & Syarat Yudisium',
                'kelompok' => 'tugas-akhir',
                'kelompok_label' => 'Tugas Akhir & Kelulusan',
                'deskripsi' => 'Validasi 18 berkas persyaratan yudisium fakultas dan penetapan kelulusan sarjana teknik.',
                'periode' => 'Dibuka 13/07/2026 sampai 20/07/2026',
                'periode_varian' => 'peringatan',
                'waktu_proses' => '2-4 Hari Kerja',
                'sasaran' => 'Calon Wisudawan',
                'persyaratan' => [
                    'Formulir persetujuan yudisium ditandatangani Kaprodi',
                    'Tanda terima berkas skripsi lengkap & bukti bebas lab',
                    'Sertifikat TOEFL, SKPI, dan bukti bebas tanggungan perpus',
                ],
                'butuh_login' => true,
            ],
            [
                'id' => 12,
                'slug' => 'remedial',
                'nama' => 'Pendaftaran Ujian Remedial',
                'kelompok' => 'akademik',
                'kelompok_label' => 'Program Akademik',
                'deskripsi' => 'Pendaftaran perbaikan nilai ujian mata kuliah bagi mahasiswa yang memenuhi syarat evaluasi.',
                'periode' => 'Dibuka Sesuai Jadwal Semester',
                'periode_varian' => 'peringatan',
                'waktu_proses' => '1-2 Hari Kerja',
                'sasaran' => 'Mahasiswa Peserta Remedial',
                'persyaratan' => [
                    'Mata kuliah telah ditempuh pada semester bersangkutan',
                    'Memenuhi kuota kehadiran minimal 75%',
                    'Mendapat rekomendasi dari Dosen Pengampu Mata Kuliah',
                ],
                'butuh_login' => true,
            ],
            [
                'id' => 13,
                'slug' => 'prestasi-mahasiswa',
                'nama' => 'Pendataan Prestasi Mahasiswa',
                'kelompok' => 'prestasi',
                'kelompok_label' => 'Prestasi & Reputasi',
                'deskripsi' => 'Pencatatan rekam jejak juara lomba akademik maupun non-akademik tingkat wilayah, nasional, dan internasional.',
                'periode' => 'Dibuka Sepanjang Tahun',
                'periode_varian' => 'sukses',
                'waktu_proses' => '1-2 Hari Kerja',
                'sasaran' => 'Seluruh Mahasiswa FRS',
                'persyaratan' => [
                    'Sertifikat atau piagam penghargaan resmi',
                    'Foto piala / medali dan foto saat penerimaan penghargaan',
                    'Tautan publikasi berita atau surat tugas dari kampus',
                ],
                'butuh_login' => true,
            ],
        ];
    }

    /**
     * Tiga Agenda Kalender Terdekat untuk Ditampilkan di Beranda
     */
    public static function ringkasanKalender(): array
    {
        return [
            [
                'kegiatan' => 'Masa Perkuliahan Semester Ganjil 2026/2027',
                'periode' => '14/09/2026 - 26/12/2026',
                'status' => 'sedang_berlangsung',
                'status_label' => 'Sedang Berlangsung',
                'status_varian' => 'sukses',
                'keterangan' => 'Masa tatap muka perkuliahan teori dan praktikum semester ganjil tahun ajaran 2026/2027.',
            ],
            [
                'kegiatan' => 'Pelaksanaan Ujian Tengah Semester (UTS)',
                'periode' => '02/11/2026 - 06/11/2026',
                'status' => 'akan_datang',
                'status_label' => 'Akan Datang',
                'status_varian' => 'info',
                'keterangan' => 'Pelaksanaan ujian tengah semester tertulis dan praktikum di laboratorium komputer FRS.',
            ],
            [
                'kegiatan' => 'Batas Akhir Pendaftaran Seminar Proposal',
                'periode' => '13/11/2026',
                'status' => 'akan_datang',
                'status_label' => 'Akan Datang',
                'status_varian' => 'info',
                'keterangan' => 'Batas waktu mahasiswa mengajukan pendaftaran seminar proposal tugas akhir periode ganjil.',
            ],
        ];
    }

    /**
     * Agenda Kalender Akademik Lengkap Semester Ganjil 2026/2027
     * Berdasarkan SK Dekan No: 026 / UTS.FRS / SK.K / IX / 2026 (Juli 2026 s.d. Mei 2027)
     */
    public static function kalenderAkademikLengkap(): array
    {
        return [
            [
                'bulan' => 'Juli 2026',
                'tema' => 'Penerimaan Mahasiswa Baru & Registrasi Administrasi',
                'agenda' => [
                    [
                        'tanggal' => '01/07/2026 - 31/08/2026',
                        'judul' => 'Pendaftaran Mahasiswa Baru Gelombang 3',
                        'kategori' => 'PMB',
                        'layanan_terkait' => 'Admisi FRS',
                        'status_layanan' => 'selesai',
                        'deskripsi' => 'Pendaftaran mahasiswa baru jalur mandiri dan reguler Fakultas Rekayasa Sistem.',
                    ],
                    [
                        'tanggal' => '20/07/2026 - 17/08/2026',
                        'judul' => 'Registrasi Administrasi & Pembayaran SPP / Cuti',
                        'kategori' => 'Keuangan',
                        'layanan_terkait' => 'Bagian Keuangan FRS',
                        'status_layanan' => 'selesai',
                        'deskripsi' => 'Pembayaran SPP, Cuti Kuliah, dan biaya registrasi administrasi semester ganjil 2026/2027.',
                    ],
                ],
            ],
            [
                'bulan' => 'Agustus 2026',
                'tema' => 'Persiapan Perkuliahan, RPS & Registrasi Akademik',
                'agenda' => [
                    [
                        'tanggal' => '01/08/2026 - 14/08/2026',
                        'judul' => 'Pendaftaran Program MBKM',
                        'kategori' => 'MBKM',
                        'layanan_terkait' => 'Koordinator MBKM',
                        'status_layanan' => 'selesai',
                        'deskripsi' => 'Pendaftaran program MBKM oleh program studi dan seleksi mahasiswa.',
                    ],
                    [
                        'tanggal' => '03/08/2026 - 07/08/2026',
                        'judul' => 'Penentuan Dosen Pengampu & Jadwal Kuliah ke SIAKAD',
                        'kategori' => 'Perkuliahan',
                        'layanan_terkait' => 'Tata Usaha / Prodi',
                        'status_layanan' => 'selesai',
                        'deskripsi' => 'Penetapan dosen pengampu mata kuliah dan penyusunan jadwal kuliah fakultas.',
                    ],
                    [
                        'tanggal' => '10/08/2026 - 21/08/2026',
                        'judul' => 'Unggah Sajian Mata Kuliah pada RPS',
                        'kategori' => 'Kurikulum',
                        'layanan_terkait' => 'GPM FRS',
                        'status_layanan' => 'selesai',
                        'deskripsi' => 'Dosen pengampu mengunggah Rencana Pembelajaran Semester (RPS).',
                    ],
                    [
                        'tanggal' => '17/08/2026 - 28/08/2026',
                        'judul' => 'Permohonan Cuti Kuliah / Non Aktif & Aktif Kembali',
                        'kategori' => 'Status Akademik',
                        'layanan_terkait' => 'Layanan Cuti & Aktif Kembali',
                        'status_layanan' => 'selesai',
                        'deskripsi' => 'Pengajuan berkas cuti kuliah atau surat permohonan aktif kembali bagi mahasiswa lama.',
                    ],
                    [
                        'tanggal' => '17/08/2026 - 28/08/2026',
                        'judul' => 'Bimbingan Akademik & Pengisian KRS Mahasiswa Lama',
                        'kategori' => 'Akademik',
                        'layanan_terkait' => 'Bimbingan Dosen PA',
                        'status_layanan' => 'selesai',
                        'deskripsi' => 'Periode bimbingan dengan Dosen Pembimbing Akademik dan pengisian KRS online di SIAKAD (FRS: 24 - 28 Agustus 2026).',
                    ],
                    [
                        'tanggal' => '24/08/2026 - 28/08/2026',
                        'judul' => 'Batas Akhir Persetujuan & Evaluasi RPS oleh Kaprodi',
                        'kategori' => 'Penjamin Mutu',
                        'layanan_terkait' => 'Program Studi',
                        'status_layanan' => 'selesai',
                        'deskripsi' => 'Validasi dan evaluasi pengisian RPS oleh masing-masing Ketua Program Studi.',
                    ],
                    [
                        'tanggal' => '31/08/2026 - 05/09/2026',
                        'judul' => 'RESPEK (Pengenalan Kehidupan Kampus Mahasiswa Baru)',
                        'kategori' => 'Kemahasiswaan',
                        'layanan_terkait' => 'Kemahasiswaan',
                        'status_layanan' => 'selesai',
                        'deskripsi' => 'Kegiatan penyambutan dan orientasi mahasiswa baru tingkat universitas.',
                    ],
                ],
            ],
            [
                'bulan' => 'September 2026',
                'tema' => 'Awal Perkuliahan, RESFAK & Penetapan Judul TA',
                'agenda' => [
                    [
                        'tanggal' => '01/09/2026 - 15/10/2026',
                        'judul' => 'Pendaftaran Mahasiswa Baru Gelombang 4',
                        'kategori' => 'PMB',
                        'layanan_terkait' => 'Admisi FRS',
                        'status_layanan' => 'selesai',
                        'deskripsi' => 'Masa pendaftaran PMB penerimaan gelombang 4.',
                    ],
                    [
                        'tanggal' => '07/09/2026 - 11/09/2026',
                        'judul' => 'KRS Mahasiswa Baru Online & Masa Perubahan KRS (Add/Drop)',
                        'kategori' => 'Akademik',
                        'layanan_terkait' => 'SIAKAD',
                        'status_layanan' => 'selesai',
                        'deskripsi' => 'Pengisian KRS mahasiswa baru serta masa revisi/penyesuaian KRS mahasiswa lama.',
                    ],
                    [
                        'tanggal' => '09/09/2026 - 10/09/2026',
                        'judul' => 'RESFAK Rekayasa Sistem',
                        'kategori' => 'Kemahasiswaan',
                        'layanan_terkait' => 'Fakultas Rekayasa Sistem',
                        'status_layanan' => 'selesai',
                        'deskripsi' => 'Orientasi akademik fakultas dan pengenalan laboratorium di lingkungan FRS UTS.',
                    ],
                    [
                        'tanggal' => '14/09/2026',
                        'judul' => 'Awal Perkuliahan Semester Ganjil 2026/2027',
                        'kategori' => 'Perkuliahan',
                        'layanan_terkait' => 'Akademik FRS',
                        'status_layanan' => 'berlangsung',
                        'deskripsi' => 'Hari pertama perkuliahan aktif semester ganjil tahun ajaran 2026/2027.',
                    ],
                    [
                        'tanggal' => '14/09/2026 - 30/09/2026',
                        'judul' => 'Pengajuan Tema / Judul Penelitian Tugas Akhir',
                        'kategori' => 'Tugas Akhir',
                        'layanan_terkait' => 'Koordinator Tugas Akhir',
                        'status_layanan' => 'berlangsung',
                        'deskripsi' => 'Pengajuan judul skripsi/tugas akhir dan penyampaian usulan pembimbing oleh prodi.',
                    ],
                    [
                        'tanggal' => '15/09/2026 - 25/12/2026',
                        'judul' => 'Pelaksanaan Kegiatan MBKM',
                        'kategori' => 'MBKM',
                        'layanan_terkait' => 'Koordinator MBKM',
                        'status_layanan' => 'berlangsung',
                        'deskripsi' => 'Pelaksanaan magang, studi independen, riset, dan proyek kemanusiaan MBKM.',
                    ],
                    [
                        'tanggal' => '28/09/2026 - 02/10/2026',
                        'judul' => 'Pembagian SK Mengajar Dosen di Lingkungan FRS',
                        'kategori' => 'Administrasi',
                        'layanan_terkait' => 'Dekanat FRS',
                        'status_layanan' => 'berlangsung',
                        'deskripsi' => 'Pendistribusian SK Mengajar semester ganjil kepada seluruh dosen pengampu.',
                    ],
                    [
                        'tanggal' => '28/09/2026 - 30/09/2026',
                        'judul' => 'Pelaporan PDDIKTI Check Point I (Status Keaktifan)',
                        'kategori' => 'Pelaporan',
                        'layanan_terkait' => 'Tata Usaha FRS',
                        'status_layanan' => 'berlangsung',
                        'deskripsi' => 'Sinkronisasi data keaktifan kuliah mahasiswa dan penugasan dosen ke PDDIKTI.',
                    ],
                ],
            ],
            [
                'bulan' => 'Oktober 2026',
                'tema' => 'SK Pembimbing TA & Persiapan Ujian Tengah Semester',
                'agenda' => [
                    [
                        'tanggal' => '01/10/2026 - 09/10/2026',
                        'judul' => 'Penerbitan SK Pembimbing Tugas Akhir (TA)',
                        'kategori' => 'Tugas Akhir',
                        'layanan_terkait' => 'Dekanat FRS',
                        'status_layanan' => 'berlangsung',
                        'deskripsi' => 'Penerbitan SK resmi penetapan dosen pembimbing tugas akhir bagi mahasiswa semester akhir.',
                    ],
                    [
                        'tanggal' => '12/10/2026 - 01/11/2026',
                        'judul' => 'Pembayaran Ujian Tengah Semester (UTS)',
                        'kategori' => 'Keuangan',
                        'layanan_terkait' => 'Bagian Keuangan FRS',
                        'status_layanan' => 'berlangsung',
                        'deskripsi' => 'Pembayaran biaya UTS bagi mahasiswa sebagai syarat mengikuti ujian.',
                    ],
                    [
                        'tanggal' => '19/10/2026 - 23/10/2026',
                        'judul' => 'Pengumpulan Naskah Soal UTS',
                        'kategori' => 'Evaluasi',
                        'layanan_terkait' => 'Panitia Ujian FRS',
                        'status_layanan' => 'berlangsung',
                        'deskripsi' => 'Penyerahan naskah soal UTS oleh dosen pengampu mata kuliah ke fakultas.',
                    ],
                    [
                        'tanggal' => '26/10/2026 - 30/10/2026',
                        'judul' => 'Penggandaan Soal & Pembuatan Jadwal UTS di SIAKAD',
                        'kategori' => 'Evaluasi',
                        'layanan_terkait' => 'Tim IT & Akademik',
                        'status_layanan' => 'berlangsung',
                        'deskripsi' => 'Penggandaan berkas ujian dan perilisan jadwal ruang ujian tengah semester.',
                    ],
                ],
            ],
            [
                'bulan' => 'November 2026',
                'tema' => 'Pelaksanaan UTS, Evaluasi & Batas Akhir Sempro',
                'agenda' => [
                    [
                        'tanggal' => '02/11/2026 - 06/11/2026',
                        'judul' => 'Pelaksanaan Ujian Tengah Semester (UTS)',
                        'kategori' => 'Evaluasi',
                        'layanan_terkait' => 'Panitia Ujian FRS',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Pelaksanaan ujian tengah semester ganjil tertulis dan praktikum di laboratorium FRS.',
                    ],
                    [
                        'tanggal' => '09/11/2026 - 13/11/2026',
                        'judul' => 'Evaluasi Pelaksanaan UTS & Verifikasi Kehadiran',
                        'kategori' => 'Penjamin Mutu',
                        'layanan_terkait' => 'GPM & Akademik',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Rekapitulasi hasil UTS dan verifikasi presensi kehadiran mahasiswa minimal 75%.',
                    ],
                    [
                        'tanggal' => '13/11/2026',
                        'judul' => 'Batas Akhir Pendaftaran Seminar Proposal (Sempro)',
                        'kategori' => 'Tugas Akhir',
                        'layanan_terkait' => 'Layanan Tugas Akhir',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Batas waktu mahasiswa mendaftarkan diri pada seminar proposal tugas akhir periode ganjil.',
                    ],
                    [
                        'tanggal' => '16/11/2026 - 20/11/2026',
                        'judul' => 'Pekan Monitoring dan Evaluasi Pembelajaran sampai UTS',
                        'kategori' => 'Penjamin Mutu',
                        'layanan_terkait' => 'Gugus Penjamin Mutu',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Monev proses pembelajaran dan ketercapaian capaian pembelajaran mata kuliah (CPMK).',
                    ],
                ],
            ],
            [
                'bulan' => 'Desember 2026',
                'tema' => 'Persiapan UAS, Ujian Tugas Akhir & Akhir Perkuliahan',
                'agenda' => [
                    [
                        'tanggal' => '01/12/2026 - 13/12/2026',
                        'judul' => 'Pembayaran Ujian Akhir Semester (UAS)',
                        'kategori' => 'Keuangan',
                        'layanan_terkait' => 'Bagian Keuangan FRS',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Masa pembayaran biaya UAS semester ganjil 2026/2027.',
                    ],
                    [
                        'tanggal' => '14/12/2026 - 18/12/2026',
                        'judul' => 'Penginputan Daftar Mahasiswa & Penguji Tugas Akhir',
                        'kategori' => 'Tugas Akhir',
                        'layanan_terkait' => 'Program Studi',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Pengusulan susunan tim dosen penguji sidang skripsi oleh kaprodi.',
                    ],
                    [
                        'tanggal' => '18/12/2026',
                        'judul' => 'Batas Akhir Pelaksanaan Sidang Tugas Akhir',
                        'kategori' => 'Tugas Akhir',
                        'layanan_terkait' => 'Panitia Ujian TA',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Batas akhir pelaksanaan sidang tugas akhir bagi calon peserta yudisium Januari 2027.',
                    ],
                    [
                        'tanggal' => '21/12/2026 - 26/12/2026',
                        'judul' => 'SK Penetapan Tim Penguji Tugas Akhir (TA)',
                        'kategori' => 'Administrasi',
                        'layanan_terkait' => 'Dekanat FRS',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Penerbitan SK Dekan tentang penetapan dosen penguji sidang tugas akhir.',
                    ],
                    [
                        'tanggal' => '21/12/2026 - 28/12/2026',
                        'judul' => 'Pengumpulan Naskah Soal UAS',
                        'kategori' => 'Evaluasi',
                        'layanan_terkait' => 'Panitia Ujian FRS',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Penyerahan naskah soal UAS dari para dosen pengampu mata kuliah.',
                    ],
                    [
                        'tanggal' => '26/12/2026',
                        'judul' => 'Akhir Perkuliahan Semester Ganjil 2026/2027',
                        'kategori' => 'Perkuliahan',
                        'layanan_terkait' => 'Akademik FRS',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Batas akhir tatap muka perkuliahan teori dan praktikum semester ganjil.',
                    ],
                    [
                        'tanggal' => '28/12/2026 - 01/01/2027',
                        'judul' => 'Penggandaan Soal & Pembuatan Jadwal UAS di SIAKAD',
                        'kategori' => 'Evaluasi',
                        'layanan_terkait' => 'Panitia Ujian FRS',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Penggandaan soal UAS dan pengaturan jadwal ruang ujian di sistem.',
                    ],
                ],
            ],
            [
                'bulan' => 'Januari 2027',
                'tema' => 'Pelaksanaan UAS, Nilai Akhir, EDOM & Yudisium Fakultas',
                'agenda' => [
                    [
                        'tanggal' => '04/01/2027 - 08/01/2027',
                        'judul' => 'Pelaksanaan Ujian Akhir Semester (UAS)',
                        'kategori' => 'Evaluasi',
                        'layanan_terkait' => 'Panitia Ujian FRS',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Pelaksanaan ujian akhir semester ganjil tahun ajaran 2026/2027.',
                    ],
                    [
                        'tanggal' => '10/01/2027',
                        'judul' => 'Batas Akhir Pengumpulan Nama Calon Yudisium',
                        'kategori' => 'Yudisium',
                        'layanan_terkait' => 'Program Studi',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Penyerahan nominasi calon lulusan oleh program studi ke fakultas.',
                    ],
                    [
                        'tanggal' => '11/01/2027 - 15/01/2027',
                        'judul' => 'Pengisian Nilai Akhir di SIAKAD & Pendaftaran Yudisium',
                        'kategori' => 'Penilaian',
                        'layanan_terkait' => 'SIAKAD & Akademik',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Input nilai online oleh dosen pengampu dan pembukaan pendaftaran yudisium.',
                    ],
                    [
                        'tanggal' => '15/01/2027 - 19/01/2027',
                        'judul' => 'Rapat Pleno Yudisium Kelulusan',
                        'kategori' => 'Yudisium',
                        'layanan_terkait' => 'Senat / Pimpinan FRS',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Sidang pleno pimpinan dan dewan dosen untuk menetapkan kelulusan mahasiswa.',
                    ],
                    [
                        'tanggal' => '18/01/2027 - 22/01/2027',
                        'judul' => 'Masa Sanggah Nilai Akhir & Monev Pembelajaran Prodi',
                        'kategori' => 'Evaluasi',
                        'layanan_terkait' => 'Program Studi',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Masa sanggah nilai mahasiswa dan evaluasi mutu perkuliahan akhir semester.',
                    ],
                    [
                        'tanggal' => '22/01/2027',
                        'judul' => 'Batas Akhir Penyerahan SK Yudisium ke Universitas',
                        'kategori' => 'Kelulusan',
                        'layanan_terkait' => 'Dekanat FRS',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Penyerahan SK Yudisium FRS ke Direktorat Akademik UTS.',
                    ],
                    [
                        'tanggal' => '25/01/2027 - 29/01/2027',
                        'judul' => 'Pengisian EDOM Online & Penerbitan KHS di SIAKAD',
                        'kategori' => 'Penjamin Mutu',
                        'layanan_terkait' => 'SIAKAD',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Mahasiswa mengisi Evaluasi Dosen oleh Mahasiswa dan mengunduh KHS.',
                    ],
                    [
                        'tanggal' => '25/01/2027 - 29/01/2027',
                        'judul' => 'Laporan Kegiatan Semester Prodi ke Dekan',
                        'kategori' => 'Laporan',
                        'layanan_terkait' => 'Dekanat FRS',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Penyerahan laporan pertanggungjawaban kegiatan semester prodi kepada Dekan FRS.',
                    ],
                    [
                        'tanggal' => '28/01/2027',
                        'judul' => 'Pelaksanaan Upacara Yudisium FRS UTS',
                        'kategori' => 'Yudisium',
                        'layanan_terkait' => 'Fakultas Rekayasa Sistem',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Pelepasan resmi calon sarjana teknik Fakultas Rekayasa Sistem Semester Ganjil 2026/2027.',
                    ],
                ],
            ],
            [
                'bulan' => 'Februari 2027',
                'tema' => 'Pelaporan Kinerja Dosen (BKD SISTER) & SK Wisuda',
                'agenda' => [
                    [
                        'tanggal' => '01/09/2026 - 10/02/2027',
                        'judul' => 'Penarikan & Pengisian Kinerja Dosen di SISTER',
                        'kategori' => 'Kinerja Dosen',
                        'layanan_terkait' => 'Tata Usaha Dosen',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Batas penarikan data dan pengisian BKD Dosen di platform SISTER.',
                    ],
                    [
                        'tanggal' => '07/09/2026 - 13/02/2027',
                        'judul' => 'Penilaian Kinerja Dosen oleh Asesor BKD di SISTER',
                        'kategori' => 'Kinerja Dosen',
                        'layanan_terkait' => 'Asesor BKD',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Penilaian beban kerja dosen oleh tim asesor independen.',
                    ],
                    [
                        'tanggal' => '12/02/2027',
                        'judul' => 'Penerbitan SK Wisuda Universitas Teknologi Sumbawa',
                        'kategori' => 'Kelulusan',
                        'layanan_terkait' => 'Rektorat UTS',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Penerbitan SK daftar wisudawan resmi tingkat universitas.',
                    ],
                    [
                        'tanggal' => '13/02/2027 - 15/02/2027',
                        'judul' => 'Evaluasi Internal Hasil Penilaian Asesor BKD',
                        'kategori' => 'Penjamin Mutu',
                        'layanan_terkait' => 'Dekanat FRS',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Evaluasi hasil rekapitulasi capaian BKD dosen FRS oleh Dekan.',
                    ],
                ],
            ],
            [
                'bulan' => 'Maret 2027',
                'tema' => 'Pelaporan PDDIKTI Check Point II (Kelulusan Mahasiswa)',
                'agenda' => [
                    [
                        'tanggal' => '03/03/2027 - 31/03/2027',
                        'judul' => 'Pelaporan Data ke PDDIKTI Check Point II (Kelulusan)',
                        'kategori' => 'Pelaporan',
                        'layanan_terkait' => 'Tata Usaha FRS',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Pelaporan data kelulusan, nomor ijazah nasional, dan status alumni yudisium ke PDDIKTI.',
                    ],
                ],
            ],
            [
                'bulan' => 'April 2027',
                'tema' => 'Pelaksanaan Wisuda UTS & Evaluasi Mutu Akademik',
                'agenda' => [
                    [
                        'tanggal' => '03/04/2027',
                        'judul' => 'Pelaksanaan Upacara Wisuda Universitas Teknologi Sumbawa',
                        'kategori' => 'Kelulusan',
                        'layanan_terkait' => 'Panitia Wisuda UTS',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Prosesi wisuda sarjana di tingkat Universitas Teknologi Sumbawa.',
                    ],
                    [
                        'tanggal' => '05/04/2027 - 05/05/2027',
                        'judul' => 'Pengisian Borang Evaluasi Internal Mutu Akademik',
                        'kategori' => 'Penjamin Mutu',
                        'layanan_terkait' => 'GPM & Dekanat',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Pengisian borang evaluasi internal tahunan dan pelaporan tabel kuantitatif semester ganjil.',
                    ],
                ],
            ],
            [
                'bulan' => 'Mei 2027',
                'tema' => 'Batas Akhir Pelaporan Evaluasi Mutu Akademik',
                'agenda' => [
                    [
                        'tanggal' => '05/05/2027',
                        'judul' => 'Batas Akhir Pengisian Borang Evaluasi Internal Tahunan',
                        'kategori' => 'Penjamin Mutu',
                        'layanan_terkait' => 'Unit Penjamin Mutu',
                        'status_layanan' => 'akan_datang',
                        'deskripsi' => 'Penutupan sistem pengisian borang evaluasi mutu akademik dan pelaporan hasil ke Dekan FRS.',
                    ],
                ],
            ],
        ];
    }

    /**
     * Konten Visi, Misi, Definisi Kata Kunci, dan Tujuan FRS UTS
     * (Berdasarkan VMTS FAKULTAS .pdf - SK Dekan Mietra Anggara, S.T., M.T.)
     */
    public static function visiMisi(): array
    {
        return [
            'visi' => 'Menjadi Fakultas Yang Terkemuka Di Bidang Rekayasa Teknologi Berbasis Kearifan lokal Yang Menghasilkan Lulusan Berkompeten Dan Berkarakter Serta Memiliki Daya Saing Di Tingkat Nasional',
            'kata_kunci' => [
                [
                    'istilah' => 'Terkemuka di Bidang Rekayasa Teknologi',
                    'makna' => 'Mampu menjadi pelopor dalam rekayasa dan pengembangan teknologi tepat guna di masa yang akan datang.',
                ],
                [
                    'istilah' => 'Kompeten',
                    'makna' => 'Bekerja berdasarkan kecerdasan intelektual, bertanggung jawab terhadap hasil pekerjaan, menjunjung norma profesional, dan memiliki etika profesi rekayasa.',
                ],
                [
                    'istilah' => 'Berkarakter',
                    'makna' => 'Memiliki integritas kepribadian, akhlak mulia, perilaku yang bersifat membangun, serta menjadi agent of change dalam perkembangan teknologi.',
                ],
                [
                    'istilah' => 'Kearifan Lokal',
                    'makna' => 'Pengembangan inovasi teknologi dapat membantu menyelesaikan masalah konkret masyarakat Sumbawa dan Nusa Tenggara Barat tanpa menggeser entitas kebudayaan dan norma luhur kehidupan.',
                ],
                [
                    'istilah' => 'Berdaya Saing',
                    'makna' => 'Kemampuan unggul dalam mengikuti arus percepatan perubahan zaman dan kompetisi industri tanpa melupakan nilai-nilai yang berlaku.',
                ],
            ],
            'misi' => [
                'Melaksanakan Sistem Penjaminan Mutu internal sesuai Standar Nasional Pendidikan Tinggi (SN Dikti).',
                'Mengkoordinasi dan membina seluruh sivitas akademika fakultas dalam penyelenggaraan Tridharma Perguruan Tinggi yang berkesinambungan.',
                'Meningkatkan pembinaan softskill dan hardskill dalam pengembangan potensi diri serta prestasi mahasiswa di berbagai tingkatan.',
                'Menghasilkan lulusan sarjana teknik yang berkompeten, berkarakter luhur, dan berdaya saing tinggi di dunia kerja.',
                'Meningkatkan dan merealisasikan program kemitraan strategis fakultas dengan stakeholder industri, pemerintah, dan masyarakat.',
            ],
            'tujuan' => [
                'Menghasilkan Sistem Penjaminan Mutu dan tata kelola fakultas yang sistematis, akuntabel, dan transparan.',
                'Tercapainya sumber daya manusia tenaga pendidik dan kependidikan yang berkualitas sesuai kapasitas dan kapabilitasnya.',
                'Mahasiswa mampu menghasilkan karya inovatif dan solutif di bidang rekayasa teknologi terapan.',
                'Menghasilkan lulusan yang berkompeten, berkarakter, dan berdaya saing tinggi baik pada skala daerah maupun nasional.',
                'Meningkatkan kuantitas dan kualitas kerjasama kemitraan dalam bidang pendidikan, penelitian terapan, dan pengabdian masyarakat.',
            ],
            'pengesahan' => [
                'pejabat' => 'Mietra Anggara, S.T., M.T.',
                'jabatan' => 'Dekan Fakultas Rekayasa Sistem UTS',
                'nidn' => '0807039002',
                'tanggal' => '30 September 2021',
            ],
        ];
    }

    /**
     * Struktur Organisasi Fakultas Rekayasa Sistem
     * (Berdasarkan Flyer Struktur Fakultas.jpeg)
     */
    public static function strukturOrganisasi(): array
    {
        return [
            'senat' => [
                'nama' => 'Senat Fakultas Rekayasa Sistem',
                'jabatan' => 'Badan Pertimbangan & Pengawasan Akademik',
                'tipe_relasi' => 'koordinasi', // Garis putus-putus merah
            ],
            'pimpinan' => [
                'dekan' => [
                    'nama' => 'Muhamad Hidayat, Ph.D',
                    'nidn' => '0803097102',
                    'jabatan' => 'Dekan Fakultas Rekayasa Sistem',
                ],
                'wakil_dekan' => [
                    'nama' => 'Nora Dery Sofya, S.Kom., M.M.Inov',
                    'jabatan' => 'Wakil Dekan Fakultas Rekayasa Sistem',
                ],
            ],
            'unit_manajemen' => [
                [
                    'nama' => 'Yudi Mulyanto, S.Kom., M.Kom',
                    'jabatan' => 'Ketua Unit Penjamin Mutu Fakultas (UPMF)',
                    'bidang' => 'Penjaminan Mutu & Akreditasi',
                ],
                [
                    'nama' => 'Shinta Esabella, S.T., M.TI',
                    'jabatan' => 'Manajer Penelitian dan Pengabdian',
                    'bidang' => 'Tridharma Riset & Pengabdian Masyarakat',
                ],
                [
                    'nama' => 'Yuliadi, S.Kom., M.Kom',
                    'jabatan' => 'Manajer Inovasi dan Kerjasama',
                    'bidang' => 'Kemitraan Industri & Hilirisasi Inovasi',
                ],
            ],
            'program_studi' => [
                [
                    'prodi' => 'Teknik Informatika',
                    'kode' => 'IF',
                    'kaprodi' => 'Rodianto, S.Kom., M.Kom',
                    'sekprodi' => 'M. Julkarnain, S.Si., M.Sc',
                    'deskripsi' => 'Pengembangan rekayasa perangkat lunak, kecerdasan buatan, dan komputasi awan.',
                ],
                [
                    'prodi' => 'Teknik Elektro',
                    'kode' => 'TE',
                    'kaprodi' => 'Indra Darmawan, S.T., M.Eng',
                    'sekprodi' => 'Desi Maulidyawati, S.Pd., M.Pd',
                    'deskripsi' => 'Sistem tenaga listrik, instrumentasi kendali cerdas, dan telekomunikasi.',
                ],
                [
                    'prodi' => 'Teknik Industri',
                    'kode' => 'TI',
                    'kaprodi' => 'Silvia Firda Utami, S.T., M.Sc',
                    'sekprodi' => 'Ulfaturrahmi, S.T., M.T',
                    'deskripsi' => 'Optimasi sistem manufaktur, manajemen rantai pasok, dan rekayasa ergonomi.',
                ],
                [
                    'prodi' => 'Teknik Mesin',
                    'kode' => 'TM',
                    'kaprodi' => 'Fadhli Dzil Ikram, S.ST., M.T',
                    'sekprodi' => 'Amri Hidayat, S.T., M.T',
                    'deskripsi' => 'Perancangan mekanik presisi, manufaktur otomotif, dan material teknik.',
                ],
            ],
            'laboratorium' => [
                'nama' => 'Kepala Laboratorium Fakultas Rekayasa Sistem',
                'jabatan' => 'Koordinator Praktikum & Fasilitas Riset Komputasi/Bengkel',
            ],
            'pelaksana' => [
                'Dosen Pengajar & Pembimbing Akademik',
                'Tata Usaha & Admin Fakultas FRS',
                'Mahasiswa Fakultas Rekayasa Sistem UTS',
            ],
        ];
    }

    /**
     * Data Tiga Ruangan & Jadwal Mingguan Tiruan
     */
    public static function ruangan(): array
    {
        return [
            [
                'id' => 'seminar-dekanat',
                'nama' => 'Seminar Fakultas',
                'kode' => 'RUANG-SEMINAR',
                'gedung' => 'Gedung FRS Lantai 2',
                'kapasitas' => '14 Orang',
                'fasilitas' => ['14 Kursi', '1 Meja', '1 LCD', '1 Cokrol'],
                'deskripsi' => 'Ruang seminar representatif untuk ujian proposal, sidang skripsi, rapat koordinasi pimpinan, dan kegiatan akademik fakultas.',
                'status' => 'Tersedia untuk dipesan',
            ],
            [
                'id' => 'lab-komputer-dasar',
                'nama' => 'Laboratorium Dasar',
                'kode' => 'LAB-DASAR',
                'gedung' => 'Gedung FRS Lantai 1',
                'kapasitas' => '20 Komputer (20 Praktikan)',
                'fasilitas' => ['20 Komputer', '20 PC', '18 Keyboard (2 Rusak)', '15 Mouse (2 Rusak)', '20 Meja Mahasiswa', '1 Meja Dosen', '1 Kursi Dosen', '18 Kursi Biru (2 Rusak)', '1 Kursi Plastik (5 Rusak)', '3 Cokrol', '1 LCD', '1 AC (1 Rusak)', '1 Papan Tulis', '1 Penghapus Papan', '1 Kipas Angin', '1 Rak Barang'],
                'deskripsi' => 'Fasilitas praktikum pemrograman dasar, algoritma, basis data, dan praktikum komputasi mahasiswa tingkat awal.',
                'status' => 'Tersedia untuk dipesan',
            ],
            [
                'id' => 'lab-komputer-lanjut',
                'nama' => 'Laboratorium Lanjut',
                'kode' => 'LAB-LANJUT',
                'gedung' => 'Gedung FRS Lantai 2',
                'kapasitas' => '25 Komputer (25 Praktikan)',
                'fasilitas' => ['20 Komputer (5 Rusak)', '25 PC', '20 Keyboard (5 Rusak)', '10 Mouse (7 Rusak)', '23 Meja Mahasiswa (2 Rusak)', '1 Meja Dosen', '1 Kursi Dosen', '2 Kursi Biru (2 Rusak)', '2 Kursi Plastik (10 Rusak)', '2 AC', '1 LCD', '1 Wifi', '1 Papan Tulis', '2 Penghapus Papan', '3 Kipas Angin', '1 Rak Barang'],
                'deskripsi' => 'Laboratorium komputasi tingkat lanjut, jaringan komputer, simulasi sistem, dan riset kecerdasan buatan.',
                'status' => 'Tersedia untuk dipesan',
            ],
        ];
    }

    /**
     * Jadwal Mingguan Tiruan Peminjaman Ruangan
     */
    public static function jadwalMingguanRuangan(): array
    {
        return [
            'Senin' => [
                ['waktu' => '08.00 - 10.00 WITA', 'ruangan' => 'LAB-KOM-01', 'kegiatan' => 'Praktikum Struktur Data IF-A', 'peminjam' => 'Prodi Informatika', 'status' => 'terpakai'],
                ['waktu' => '10.00 - 12.00 WITA', 'ruangan' => 'R-SEM-FRS', 'kegiatan' => 'Sidang Proposal Skripsi Gel. I', 'peminjam' => 'Admin Fakultas', 'status' => 'terpakai'],
                ['waktu' => '13.00 - 15.00 WITA', 'ruangan' => 'LAB-KOM-02', 'kegiatan' => 'Praktikum CAD Mesin TM-B', 'peminjam' => 'Prodi Teknik Mesin', 'status' => 'terpakai'],
                ['waktu' => '15.00 - 17.00 WITA', 'ruangan' => 'R-SEM-FRS', 'kegiatan' => 'Tersedia untuk pengajuan', 'peminjam' => '-', 'status' => 'tersedia'],
            ],
            'Selasa' => [
                ['waktu' => '08.00 - 10.00 WITA', 'ruangan' => 'R-SEM-FRS', 'kegiatan' => 'Rapat Pimpinan Fakultas & Kaprodi', 'peminjam' => 'Dekanat FRS', 'status' => 'terpakai'],
                ['waktu' => '10.00 - 12.00 WITA', 'ruangan' => 'LAB-KOM-02', 'kegiatan' => 'Simulasi Sistem Daya Listrik TE', 'peminjam' => 'Prodi Teknik Elektro', 'status' => 'terpakai'],
                ['waktu' => '13.00 - 15.00 WITA', 'ruangan' => 'LAB-KOM-01', 'kegiatan' => 'Tersedia untuk pengajuan', 'peminjam' => '-', 'status' => 'tersedia'],
                ['waktu' => '15.00 - 17.00 WITA', 'ruangan' => 'LAB-KOM-01', 'kegiatan' => 'Klub Robotika & IoT Mahasiswa', 'peminjam' => 'BEM FRS', 'status' => 'terpakai'],
            ],
            'Rabu' => [
                ['waktu' => '08.00 - 10.00 WITA', 'ruangan' => 'LAB-KOM-01', 'kegiatan' => 'Praktikum Pemrograman Web TI', 'peminjam' => 'Prodi Teknik Industri', 'status' => 'terpakai'],
                ['waktu' => '10.00 - 12.00 WITA', 'ruangan' => 'R-SEM-FRS', 'kegiatan' => 'Tersedia untuk pengajuan', 'peminjam' => '-', 'status' => 'tersedia'],
                ['waktu' => '13.00 - 15.00 WITA', 'ruangan' => 'LAB-KOM-02', 'kegiatan' => 'Pelatihan AI Machine Learning', 'peminjam' => 'Laboratorium Terpadu', 'status' => 'terpakai'],
                ['waktu' => '15.00 - 17.00 WITA', 'ruangan' => 'R-SEM-FRS', 'kegiatan' => 'Kuliah Tamu Industri Kendali Cerdas', 'peminjam' => 'Prodi Teknik Elektro', 'status' => 'terpakai'],
            ],
            'Kamis' => [
                ['waktu' => '08.00 - 10.00 WITA', 'ruangan' => 'LAB-KOM-02', 'kegiatan' => 'Tersedia untuk pengajuan', 'peminjam' => '-', 'status' => 'tersedia'],
                ['waktu' => '10.00 - 12.00 WITA', 'ruangan' => 'R-SEM-FRS', 'kegiatan' => 'Sidang Tugas Akhir Teknik Industri', 'peminjam' => 'Prodi Teknik Industri', 'status' => 'terpakai'],
                ['waktu' => '13.00 - 15.00 WITA', 'ruangan' => 'LAB-KOM-01', 'kegiatan' => 'Praktikum Jaringan Komputer IF', 'peminjam' => 'Prodi Informatika', 'status' => 'terpakai'],
                ['waktu' => '15.00 - 17.00 WITA', 'ruangan' => 'LAB-KOM-01', 'kegiatan' => 'Tersedia untuk pengajuan', 'peminjam' => '-', 'status' => 'tersedia'],
            ],
            'Jumat' => [
                ['waktu' => '08.00 - 10.00 WITA', 'ruangan' => 'R-SEM-FRS', 'kegiatan' => 'Kajian & Pertemuan Dosen FRS', 'peminjam' => 'Dekanat FRS', 'status' => 'terpakai'],
                ['waktu' => '10.00 - 11.30 WITA', 'ruangan' => 'LAB-KOM-01', 'kegiatan' => 'Maintenance Rutin & Update Software', 'peminjam' => 'Teknisi Lab', 'status' => 'terpakai'],
                ['waktu' => '14.00 - 16.30 WITA', 'ruangan' => 'LAB-KOM-02', 'kegiatan' => 'Tersedia untuk pengajuan', 'peminjam' => '-', 'status' => 'tersedia'],
            ],
            'Sabtu' => [
                ['waktu' => '08.00 - 12.00 WITA', 'ruangan' => 'R-SEM-FRS', 'kegiatan' => 'Workshop UI/UX & Coding Camp', 'peminjam' => 'Himpunan Mahasiswa IF', 'status' => 'terpakai'],
                ['waktu' => '13.00 - 17.00 WITA', 'ruangan' => 'LAB-KOM-01', 'kegiatan' => 'Tersedia untuk kegiatan ormawa', 'peminjam' => '-', 'status' => 'tersedia'],
            ],
        ];
    }

    /**
     * Informasi Kontak, Alamat, dan Media Sosial Resmi FRS UTS
     */
    public static function kontak(): array
    {
        return [
            'institusi' => 'Universitas Teknologi Sumbawa',
            'fakultas' => 'Fakultas Rekayasa Sistem',
            'alamat' => 'Jl. Raya Olat Maras Batu Alang, Pernek, Kec. Moyo Hulu, Kabupaten Sumbawa, Nusa Tenggara Barat 84371, Indonesia',
            'whatsapp' => '+6281353840363',
            'whatsapp_label' => '+62 813-5384-0363',
            'whatsapp_url' => 'https://wa.me/6281353840363?text=Halo%20Admin%20FRS%20UTS,%20saya%20ingin%20menanyakan%20administrasi',
            'email' => 'frs@uts.ac.id',
            'jam_layanan' => [
                'hari' => 'Senin - Jumat',
                'waktu' => '08.00 - 16.00 WITA',
                'istirahat' => '12.00 - 13.30 WITA (Jumat 11.30 - 13.30 WITA)',
            ],
            'media_sosial' => [
                [
                    'platform' => 'Instagram',
                    'akun' => '@info.rekayasasistem',
                    'url' => 'https://www.instagram.com/info.rekayasasistem/',
                    'ikon' => 'instagram',
                ],
                [
                    'platform' => 'Facebook',
                    'akun' => 'Fakultas Rekayasa Sistem UTS',
                    'url' => 'https://web.facebook.com/info.rekayasasistem/',
                    'ikon' => 'facebook',
                ],
                [
                    'platform' => 'YouTube',
                    'akun' => '@fakultasrekayasasistem-uts8078',
                    'url' => 'http://www.youtube.com/@fakultasrekayasasistem-uts8078',
                    'ikon' => 'youtube',
                ],
            ],
        ];
    }

    /**
     * Data Contoh Verifikasi Dokumen Publik
     * Parameter: ?contoh=sah, ?contoh=batal, ?contoh=tidak-ditemukan
     */
    public static function contohVerifikasi(?string $contoh = null, ?string $token = null): array
    {
        $contoh = $contoh ? strtolower(trim($contoh)) : null;

        if ($contoh === 'batal' || $token === 'batal-sample') {
            return [
                'status' => 'dibatalkan',
                'status_badge' => 'DOKUMEN DIBATALKAN',
                'status_badge_varian' => 'bahaya',
                'nomor_dokumen' => '012/UTS.FRS/BTL/I/2026',
                'jenis_dokumen' => 'Surat Pengantar Magang MBKM Mandiri',
                'tanggal_terbit' => '15/01/2026',
                'tanggal_batal' => '20/01/2026',
                'alasan_pembatalan' => 'Terdapat perubahan mitra industri tujuan magang atas permohonan tertulis mahasiswa bersangkutan. Surat ini telah ditarik dan digantikan oleh dokumen baru bernomor 018/UTS.FRS/MGM/I/2026.',
                'pejabat_pembatal' => 'Dekan Fakultas Rekayasa Sistem',
                'pemohon' => [
                    'nama' => 'Dian Permata S***',
                    'nim' => '2210***12',
                    'prodi' => 'Teknik Industri',
                ],
                'penandatangan' => 'Nora Dery Sofya, S.Kom., M.M.Inov',
                'jabatan' => 'Wakil Dekan Fakultas Rekayasa Sistem',
                'keterangan_penerbit' => 'Diterbitkan Admin FRS atas nama Wakil Dekan Fakultas Rekayasa Sistem',
                'hash_potongan' => '8a7f4b23c91d8e05fa7b6c31...',
                'hash_lengkap' => '8a7f4b23c91d8e05fa7b6c31e9a2b5d4c8f1e2a3b4c5d6e7f8a9b0c1d2e3f4a5',
                'waktu_verifikasi' => 'Senin, 09/11/2026 · 14.30 WITA',
            ];
        }

        if ($contoh === 'tidak-ditemukan' || $contoh === 'tidak_ditemukan' || $token === 'invalid-token') {
            return [
                'status' => 'tidak_ditemukan',
                'status_badge' => 'TIDAK DITEMUKAN',
                'status_badge_varian' => 'netral',
                'pesan_peringatan' => 'Kode token atau dokumen yang Anda cari tidak terdaftar dalam pangkalan data arsip digital resmi Fakultas Rekayasa Sistem UTS. Harap waspada terhadap indikasi pemalsuan atau verifikasi kembali nomor dokumen Anda kepada petugas Tata Usaha FRS.',
                'waktu_verifikasi' => 'Senin, 09/11/2026 · 14.30 WITA',
            ];
        }

        return [
            'status' => 'sah',
            'status_badge' => 'DOKUMEN RESMI & SAH',
            'status_badge_varian' => 'sukses',
            'token' => $token ?? 'FRS-2026-AKT-0459',
            'nomor_dokumen' => '045/UTS.FRS/SK.K/II/2026',
            'jenis_dokumen' => 'Surat Keterangan Aktif Kuliah',
            'perihal' => 'Keperluan Kelengkapan Berkas Beasiswa & Tunjangan Gaji Orang Tua',
            'tanggal_terbit' => '09/02/2026',
            'pemohon' => [
                'nama' => 'Ahmad Syahrul R***',
                'nim' => '2410***49',
                'prodi' => 'Teknik Informatika',
                'semester' => 'Semester 4 (Genap 2025/2026)',
            ],
            'penandatangan' => 'Mietra Anggara, S.T., M.T.',
            'jabatan' => 'Dekan Fakultas Rekayasa Sistem',
            'keterangan_penerbit' => 'Diterbitkan Admin FRS atas nama Dekan Fakultas Rekayasa Sistem',
            'hash_potongan' => 'e3b0c44298fc1c149afbf4c8...',
            'hash_lengkap' => 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855',
            'waktu_verifikasi' => 'Senin, 09/11/2026 · 14.30 WITA',
        ];
    }

    /**
     * Data Notifikasi Tiruan untuk Halaman /notifikasi
     */
    public static function daftarNotifikasi(): array
    {
        return [
            [
                'id' => 1,
                'judul' => 'Surat Keterangan Aktif Kuliah Diterbitkan',
                'pesan' => 'Surat Keterangan Aktif Kuliah Anda nomor 045/UTS.FRS/SK.K/II/2026 telah ditandatangani Dekan dan siap diunduh dengan validasi QR Code.',
                'waktu_relatif' => '15 menit yang lalu',
                'waktu_lengkap' => 'Senin, 09/11/2026 · 14.15 WITA',
                'tipe' => 'sukses',
                'dibaca' => false,
                'tautan' => route('verifikasi', ['token' => 'FRS-2026-AKT-0459']),
            ],
            [
                'id' => 2,
                'judul' => 'Perlu Revisi Dokumen Proposal Magang',
                'pesan' => 'Admin Fakultas meminta revisi pada lampiran proposal magang: mohon perjelas stempel dan tanda tangan pembimbing lapangan instansi.',
                'waktu_relatif' => '2 jam yang lalu',
                'waktu_lengkap' => 'Senin, 09/11/2026 · 12.30 WITA',
                'tipe' => 'peringatan',
                'dibaca' => false,
                'tautan' => route('notifikasi'),
            ],
            [
                'id' => 3,
                'judul' => 'Reservasi Laboratorium Komputer Disetujui',
                'pesan' => 'Peminjaman Laboratorium Komputer Dasar untuk Praktikum Jaringan Komputer hari Rabu, 11/11/2026 telah disetujui Kepala Laboratorium.',
                'waktu_relatif' => 'Kemarin',
                'waktu_lengkap' => 'Minggu, 08/11/2026 · 16.45 WITA',
                'tipe' => 'info',
                'dibaca' => false,
                'tautan' => route('peminjaman-ruangan'),
            ],
            [
                'id' => 4,
                'judul' => 'Pengingat Batas Akhir Unggah Nilai Remedial',
                'pesan' => 'Batas akhir penginputan nilai remedial semester genap akan ditutup pada Jumat, 13/11/2026 pukul 23.59 WITA.',
                'waktu_relatif' => '3 hari yang lalu',
                'waktu_lengkap' => 'Jumat, 06/11/2026 · 09.00 WITA',
                'tipe' => 'peringatan',
                'dibaca' => true,
                'tautan' => route('kalender-akademik'),
            ],
            [
                'id' => 5,
                'judul' => 'Verifikasi Akun Baru Berhasil',
                'pesan' => 'Selamat datang di Sistem Administrasi FRS UTS. Akun Anda telah diverifikasi oleh Super Admin dan kini berstatus aktif.',
                'waktu_relatif' => '5 hari yang lalu',
                'waktu_lengkap' => 'Rabu, 04/11/2026 · 10.15 WITA',
                'tipe' => 'sukses',
                'dibaca' => true,
                'tautan' => route('profil'),
            ],
        ];
    }

    /**
     * Data Profil Pengguna Berdasarkan Peran untuk Halaman /profil
     */
    public static function profilPengguna(?string $peranKode = 'super_admin'): array
    {
        $peranKode = str_replace('-', '_', strtolower($peranKode ?? 'super_admin'));

        $dataPeran = [
            'mahasiswa' => [
                'nama' => 'Ahmad Syahrul Ramadhan',
                'nomor_induk_label' => 'Nomor Induk Mahasiswa (NIM)',
                'nomor_induk' => '2410550049',
                'email' => 'ahmad.syahrul@uts.ac.id',
                'peran_label' => 'Mahasiswa',
                'prodi' => 'Teknik Informatika',
                'angkatan' => '2024',
                'nomor_wa' => '+62 812-3456-7890',
                'alamat' => 'Jl. Olat Maras Indah No. 12, Moyo Hulu, Sumbawa',
                'status_akun' => 'aktif',
                'tanggal_bergabung' => '02/09/2024',
            ],
            'dosen' => [
                'nama' => 'Rodianto, S.Kom., M.Kom',
                'nomor_induk_label' => 'Nomor Induk Dosen Nasional (NIDN)',
                'nomor_induk' => '0807039002',
                'email' => 'rodianto@uts.ac.id',
                'peran_label' => 'Dosen (Ketua Program Studi Informatika)',
                'prodi' => 'Teknik Informatika',
                'angkatan' => '-',
                'nomor_wa' => '+62 813-5384-0363',
                'alamat' => 'Kampus UTS Olat Maras, Sumbawa',
                'status_akun' => 'aktif',
                'tanggal_bergabung' => '15/01/2020',
            ],
            'admin_fakultas' => [
                'nama' => 'Staf Tata Usaha FRS',
                'nomor_induk_label' => 'Nomor Induk Pegawai (NIP)',
                'nomor_induk' => '198904122015031002',
                'email' => 'tu.rekayasasistem@uts.ac.id',
                'peran_label' => 'Admin Fakultas',
                'prodi' => 'Fakultas Rekayasa Sistem',
                'angkatan' => '-',
                'nomor_wa' => '+62 813-5384-0363',
                'alamat' => 'Gedung Rektorat Baru Lantai 2, Kampus UTS',
                'status_akun' => 'aktif',
                'tanggal_bergabung' => '01/02/2018',
            ],
            'dekan' => [
                'nama' => 'Mietra Anggara, S.T., M.T.',
                'nomor_induk_label' => 'Nomor Induk Dosen Nasional (NIDN)',
                'nomor_induk' => '0807039002',
                'email' => 'mietra.anggara@uts.ac.id',
                'peran_label' => 'Dekan Fakultas Rekayasa Sistem',
                'prodi' => 'Fakultas Rekayasa Sistem',
                'angkatan' => '-',
                'nomor_wa' => '+62 812-9876-5432',
                'alamat' => 'Dekanat FRS UTS, Moyo Hulu, Sumbawa',
                'status_akun' => 'aktif',
                'tanggal_bergabung' => '01/09/2019',
            ],
            'wakil_dekan' => [
                'nama' => 'Nora Dery Sofya, S.Kom., M.M.Inov',
                'nomor_induk_label' => 'Nomor Induk Dosen Nasional (NIDN)',
                'nomor_induk' => '0812058801',
                'email' => 'nora.dery@uts.ac.id',
                'peran_label' => 'Wakil Dekan Fakultas Rekayasa Sistem',
                'prodi' => 'Fakultas Rekayasa Sistem',
                'angkatan' => '-',
                'nomor_wa' => '+62 813-4567-8901',
                'alamat' => 'Dekanat FRS UTS, Moyo Hulu, Sumbawa',
                'status_akun' => 'aktif',
                'tanggal_bergabung' => '01/09/2020',
            ],
            'super_admin' => [
                'nama' => 'Super Admin FRS',
                'nomor_induk_label' => 'ID Administrator',
                'nomor_induk' => 'ADM-FRS-001',
                'email' => 'superadmin@frs.test',
                'peran_label' => 'Super Admin',
                'prodi' => 'Pusat Data & Sistem FRS UTS',
                'angkatan' => '-',
                'nomor_wa' => '+62 813-5384-0363',
                'alamat' => 'Gedung Laboratorium Terpadu UTS',
                'status_akun' => 'aktif',
                'tanggal_bergabung' => '09/11/2026',
            ],
        ];

        return $dataPeran[$peranKode] ?? $dataPeran['super_admin'];
    }

    /**
     * Data Dasbor Mahasiswa (Tahap 5)
     */
    public static function dasborMahasiswa(): array
    {
        return [
            'statistik' => [
                [
                    'judul' => 'Pengajuan Berjalan',
                    'nilai' => 2,
                    'satuan' => 'Berkas',
                    'keterangan' => 'Dalam antrean verifikasi fakultas',
                    'tren' => '2 Aktif',
                    'trenPositif' => true,
                ],
                [
                    'judul' => 'Perlu Revisi',
                    'nilai' => 1,
                    'satuan' => 'Berkas',
                    'keterangan' => 'Menunggu perbaikan dokumen pemohon',
                    'tren' => 'Tindakan Segera',
                    'trenPositif' => false,
                ],
                [
                    'judul' => 'Dokumen Terbit',
                    'nilai' => 5,
                    'satuan' => 'Dokumen',
                    'keterangan' => 'Surat keterangan sah bertanda tangan QR',
                    'tren' => '+1 Minggu ini',
                    'trenPositif' => true,
                ],
                [
                    'judul' => 'Peminjaman Aktif',
                    'nilai' => 1,
                    'satuan' => 'Ruangan',
                    'keterangan' => 'Lab Komputer Rekayasa Perangkat Lunak',
                    'tren' => 'Hari Ini',
                    'trenPositif' => true,
                ],
            ],
            'alert_revisi' => [
                'nomor_tiket' => 'FRS-TA-2026-11-0012',
                'layanan' => 'Permohonan Penelitian Tugas Akhir',
                'alasan' => 'Format surat pengantar instansi tujuan belum mencantumkan stempel basah atau tanda tangan basah Kaprodi. Harap perbarui lembar pengesahan dan unggah ulang berkas proposal.',
                'waktu' => 'Senin, 09/11/2026 · 08.45 WITA',
                'tenggat' => 'Rabu, 11/11/2026 · 16.00 WITA',
                'berkas_nama' => 'Proposal_Penelitian_v1.pdf',
            ],
            'layanan_saya' => [
                [
                    'nomor_tiket' => 'FRS-TA-2026-11-0012',
                    'layanan' => 'Permohonan Penelitian Tugas Akhir',
                    'tujuan' => 'Dinas Kominfo Kab. Sumbawa',
                    'tanggal' => '07/11/2026',
                    'status' => 'perlu_revisi',
                    'status_label' => 'Perlu Revisi',
                    'status_varian' => 'peringatan',
                    'tenggat' => '11/11/2026',
                ],
                [
                    'nomor_tiket' => 'FRS-MBKM-2026-11-0008',
                    'layanan' => 'Permohonan Magang / MBKM Mandiri',
                    'tujuan' => 'PT Telkom Regional V NTB',
                    'tanggal' => '05/11/2026',
                    'status' => 'dalam_verifikasi',
                    'status_label' => 'Dalam Verifikasi',
                    'status_varian' => 'info',
                    'tenggat' => '12/11/2026',
                ],
                [
                    'nomor_tiket' => 'FRS-KT-2026-10-0045',
                    'layanan' => 'Surat Keterangan Masih Kuliah Aktif',
                    'tujuan' => 'Bank NTB Syariah Sumbawa',
                    'tanggal' => '28/10/2026',
                    'status' => 'diterbitkan',
                    'status_label' => 'Diterbitkan',
                    'status_varian' => 'sukses',
                    'tenggat' => '-',
                ],
                [
                    'nomor_tiket' => 'FRS-CUTI-2026-09-0015',
                    'layanan' => 'Permohonan Cuti Studi Sementara',
                    'tujuan' => 'Dekanat FRS UTS',
                    'tanggal' => '14/09/2026',
                    'status' => 'selesai',
                    'status_label' => 'Selesai',
                    'status_varian' => 'sukses',
                    'tenggat' => '-',
                ],
            ],
            'ajukan_layanan' => [
                [
                    'id' => 'penelitian-ta',
                    'nama' => 'Permohonan Penelitian Tugas Akhir',
                    'kategori' => 'Tugas Akhir & Riset',
                    'deskripsi' => 'Surat izin pengambilan data lapangan pada instansi mitra untuk skripsi.',
                    'status' => 'buka',
                    'batas_periode' => 'Dibuka s.d. 30/11/2026',
                    'ikon' => 'dokumen',
                ],
                [
                    'id' => 'magang-mbkm',
                    'nama' => 'Permohonan Magang / MBKM Mandiri',
                    'kategori' => 'Kerja Praktik',
                    'deskripsi' => 'Pengantar magang industri dan validasi konversi SKS kurikulum.',
                    'status' => 'buka',
                    'batas_periode' => 'Dibuka s.d. 15/12/2026',
                    'ikon' => 'berkas',
                ],
                [
                    'id' => 'remedial',
                    'nama' => 'Pendaftaran Ujian Remedial',
                    'kategori' => 'Akademik',
                    'deskripsi' => 'Perbaikan nilai mata kuliah prasyarat dengan verifikasi dosen pengampu.',
                    'status' => 'buka',
                    'batas_periode' => 'Dibuka s.d. 25/11/2026',
                    'ikon' => 'audit',
                ],
                [
                    'id' => 'yudisium',
                    'nama' => 'Pendaftaran Sidang Yudisium',
                    'kategori' => 'Kelulusan',
                    'deskripsi' => 'Pendaftaran yudisium periode I setelah berkas teruji bebas pustaka & lab.',
                    'status' => 'buka',
                    'batas_periode' => 'Dibuka s.d. 30/11/2026',
                    'ikon' => 'prestasi',
                ],
                [
                    'id' => 'cuti-kuliah',
                    'nama' => 'Permohonan Cuti Kuliah',
                    'kategori' => 'Registrasi Studi',
                    'deskripsi' => 'Penghentian studi sementara maksimal 2 semester dengan persetujuan Dekan.',
                    'status' => 'buka',
                    'batas_periode' => 'Dibuka s.d. 15/12/2026',
                    'ikon' => 'kalender',
                ],
                [
                    'id' => 'turnitin',
                    'nama' => 'Pemeriksaan Bebas Plagiasi Turnitin',
                    'kategori' => 'Tugas Akhir',
                    'deskripsi' => 'Pengecekan kemiripan naskah skripsi dengan toleransi kesamaan maksimal 20%.',
                    'status' => 'tutup',
                    'batas_periode' => 'Ditutup (Buka kembali Semester Ganjil)',
                    'ikon' => 'verifikasi',
                ],
            ],
            'mini_kalender' => [
                'semester' => 'Semester Genap TA 2025/2026',
                'agenda' => [
                    ['tanggal' => '01/11 - 30/11/2026', 'nama' => 'Pendaftaran Sidang Yudisium Gelombang I', 'status' => 'Sedang Berjalan', 'penting' => true],
                    ['tanggal' => '10/11 - 25/11/2026', 'nama' => 'Masa Pendaftaran Ujian Remedial', 'status' => 'Akan Dibuka', 'penting' => false],
                    ['tanggal' => '01/12 - 15/12/2026', 'nama' => 'Batas Pengajuan Cuti Studi Semester Berjalan', 'status' => 'Akan Datang', 'penting' => false],
                    ['tanggal' => '19/12/2026', 'nama' => 'Pelaksanaan Sidang Yudisium Bersama', 'status' => 'Akan Datang', 'penting' => true],
                ],
            ],
            'dokumen_terbaru' => [
                [
                    'id' => 1,
                    'nomor_dokumen' => '045/UTS.FRS/SK.M/X/2026',
                    'judul' => 'Surat Keterangan Masih Kuliah Aktif',
                    'tanggal_terbit' => '28/10/2026',
                    'token' => 'frs-verif-mhs-045-2026',
                    'ukuran' => '245 KB',
                    'jenis' => 'Surat Keterangan',
                ],
                [
                    'id' => 2,
                    'nomor_dokumen' => '032/UTS.FRS/KM/IX/2026',
                    'judul' => 'Surat Pengantar Observasi Mata Kuliah',
                    'tanggal_terbit' => '18/09/2026',
                    'token' => 'frs-verif-obs-032-2026',
                    'ukuran' => '312 KB',
                    'jenis' => 'Surat Pengantar',
                ],
                [
                    'id' => 3,
                    'nomor_dokumen' => '018/UTS.FRS/SK.M/VII/2026',
                    'judul' => 'Surat Rekomendasi Beasiswa Prestasi',
                    'tanggal_terbit' => '15/07/2026',
                    'token' => 'frs-verif-rek-018-2026',
                    'ukuran' => '198 KB',
                    'jenis' => 'Rekomendasi',
                ],
            ],
        ];
    }

    /**
     * Data Dasbor Dosen (Tahap 5)
     */
    public static function dasborDosen(?string $filterJabatan = null): array
    {
        $tugasSemua = [
            [
                'id' => 'TGS-001',
                'jabatan' => 'Kaprodi Informatika',
                'jabatan_kode' => 'Kaprodi Informatika',
                'mahasiswa' => 'M. Fachri Pratama',
                'nim' => '2201010045',
                'prodi' => 'Teknik Informatika',
                'layanan' => 'Persetujuan Kelayakan Sidang Yudisium',
                'tenggat' => '10/11/2026 · 17.00 WITA',
                'prioritas' => 'tinggi',
                'catatan' => 'Transkrip nilai sudah memenuhi syarat kelulusan (144 SKS, IPK 3.65).',
            ],
            [
                'id' => 'TGS-002',
                'jabatan' => 'Kaprodi Informatika',
                'jabatan_kode' => 'Kaprodi Informatika',
                'mahasiswa' => 'Nurul Hidayati',
                'nim' => '2201010089',
                'prodi' => 'Teknik Informatika',
                'layanan' => 'Validasi Proposal Magang MBKM Mandiri',
                'tenggat' => '12/11/2026 · 15.00 WITA',
                'prioritas' => 'normal',
                'catatan' => 'Mitra Telkom Regional V NTB, konversi kurikulum 20 SKS sesuai.',
            ],
            [
                'id' => 'TGS-003',
                'jabatan' => 'Kaprodi Informatika',
                'jabatan_kode' => 'Kaprodi Informatika',
                'mahasiswa' => 'Budi Setiawan',
                'nim' => '2201010012',
                'prodi' => 'Teknik Informatika',
                'layanan' => 'Surat Pengantar Riset Skripsi ke Bappeda',
                'tenggat' => '13/11/2026 · 16.00 WITA',
                'prioritas' => 'normal',
                'catatan' => 'Riset implementasi GIS pemetaan daerah rawan kekeringan di Sumbawa.',
            ],
            [
                'id' => 'TGS-004',
                'jabatan' => 'Dosen PA',
                'jabatan_kode' => 'Dosen PA',
                'mahasiswa' => 'Dinda Lestari',
                'nim' => '2301010023',
                'prodi' => 'Teknik Informatika',
                'layanan' => 'Pengesahan Pendaftaran Remedial Algoritma',
                'tenggat' => '11/11/2026 · 14.00 WITA',
                'prioritas' => 'tinggi',
                'catatan' => 'Mahasiswa semester 5, mengulang nilai D untuk syarat Struktur Data.',
            ],
            [
                'id' => 'TGS-005',
                'jabatan' => 'Dosen PA',
                'jabatan_kode' => 'Dosen PA',
                'mahasiswa' => 'Rian Kurniawan',
                'nim' => '2401010077',
                'prodi' => 'Teknik Informatika',
                'layanan' => 'Persetujuan Rekomendasi Cuti Studi 1 Semester',
                'tenggat' => '15/11/2026 · 12.00 WITA',
                'prioritas' => 'normal',
                'catatan' => 'Alasan cuti keperluan medis keluarga disertai surat dokter.',
            ],
            [
                'id' => 'TGS-006',
                'jabatan' => 'Pembimbing',
                'jabatan_kode' => 'Pembimbing',
                'mahasiswa' => 'Ahmad Syahrul Ramadhan',
                'nim' => '2101010031',
                'prodi' => 'Teknik Informatika',
                'layanan' => 'Pengesahan Bab IV & Pengujian Tugas Akhir',
                'tenggat' => '12/11/2026 · 18.00 WITA',
                'prioritas' => 'tinggi',
                'catatan' => 'Naskah hasil uji akurasi model klasifikasi citra drone pertanian.',
            ],
            [
                'id' => 'TGS-007',
                'jabatan' => 'Pembimbing',
                'jabatan_kode' => 'Pembimbing',
                'mahasiswa' => 'Siti Fatimah',
                'nim' => '2101010019',
                'prodi' => 'Teknik Informatika',
                'layanan' => 'Persetujuan Maju Ujian Sidang Skripsi',
                'tenggat' => '14/11/2026 · 16.00 WITA',
                'prioritas' => 'normal',
                'catatan' => 'Laporan tuntas, hasil uji Turnitin 14% (syarat lulus <20%).',
            ],
        ];

        if ($filterJabatan && $filterJabatan !== 'Semua Jabatan' && $filterJabatan !== 'Dosen') {
            $tugas = array_values(array_filter($tugasSemua, function ($item) use ($filterJabatan) {
                return str_contains(strtolower($item['jabatan_kode']), strtolower($filterJabatan))
                    || str_contains(strtolower($item['jabatan']), strtolower($filterJabatan));
            }));
        } else {
            $tugas = $tugasSemua;
        }

        return [
            'statistik' => [
                [
                    'judul' => 'Pengajuan Saya',
                    'nilai' => 3,
                    'satuan' => 'Permohonan',
                    'keterangan' => 'Surat tugas riset & pengabdian',
                    'tren' => '1 Menunggu',
                    'trenPositif' => true,
                ],
                [
                    'judul' => 'Tugas Jabatan',
                    'nilai' => 7,
                    'satuan' => 'Tugas Menunggu',
                    'keterangan' => 'Memerlukan persetujuan atau pengesahan',
                    'tren' => '3 Tenggat Dekat',
                    'trenPositif' => false,
                ],
                [
                    'judul' => 'Dokumen Dosen',
                    'nilai' => 4,
                    'satuan' => 'Surat Tugas / SK',
                    'keterangan' => 'Dokumen resmi bertanda tangan digital QR',
                    'tren' => 'Semester Berjalan',
                    'trenPositif' => true,
                ],
            ],
            'chip_jabatan' => [
                ['jabatan' => 'Kaprodi Informatika', 'kode' => 'Kaprodi Informatika', 'jumlah' => 3, 'warna' => 'bg-[#BB080B]/10 text-[#BB080B] border-[#BB080B]/25'],
                ['jabatan' => 'Sekprodi', 'kode' => 'Sekprodi', 'jumlah' => 0, 'warna' => 'bg-neutral-100 text-neutral-600 border-neutral-200'],
                ['jabatan' => 'Dosen PA', 'kode' => 'Dosen PA', 'jumlah' => 2, 'warna' => 'bg-[#1B4D89]/10 text-[#1B4D89] border-[#1B4D89]/25'],
                ['jabatan' => 'Pembimbing', 'kode' => 'Pembimbing', 'jumlah' => 2, 'warna' => 'bg-[#945B00]/10 text-[#945B00] border-[#945B00]/25'],
                ['jabatan' => 'Kepala Lab', 'kode' => 'Kepala Lab', 'jumlah' => 0, 'warna' => 'bg-neutral-100 text-neutral-600 border-neutral-200'],
            ],
            'tugas_jabatan' => $tugas,
            'pengajuan_saya' => [
                [
                    'nomor_tiket' => 'FRS-ST-2026-11-0002',
                    'layanan' => 'Surat Tugas Penelitian Pengabdian Masyarakat',
                    'tujuan' => 'Desa Beraban, Moyo Hulu',
                    'tanggal' => '04/11/2026',
                    'status' => 'disetujui',
                    'status_label' => 'Disetujui',
                ],
                [
                    'nomor_tiket' => 'FRS-ST-2026-10-0019',
                    'layanan' => 'Surat Pengantar Pemateri Seminar Nasional',
                    'tujuan' => 'Universitas Mataram',
                    'tanggal' => '20/10/2026',
                    'status' => 'diterbitkan',
                    'status_label' => 'Diterbitkan',
                ],
            ],
        ];
    }

    /**
     * Data Dasbor Admin Fakultas (Tahap 5)
     */
    public static function dasborAdminFakultas(): array
    {
        return [
            'statistik' => [
                [
                    'judul' => 'Menunggu Verifikasi',
                    'nilai' => 8,
                    'satuan' => 'Berkas Masuk',
                    'keterangan' => 'Berkas persyaratan perlu diperiksa TU',
                    'tren' => '+3 Hari ini',
                    'trenPositif' => false,
                ],
                [
                    'judul' => 'Siap Diterbitkan',
                    'nilai' => 4,
                    'satuan' => 'Dokumen QR',
                    'keterangan' => 'Telah disetujui, siap cetak & penomoran',
                    'tren' => 'Siap Terbit',
                    'trenPositif' => true,
                ],
                [
                    'judul' => 'Pembayaran Menunggu',
                    'nilai' => 3,
                    'satuan' => 'Bukti Transfer',
                    'keterangan' => 'Verifikasi pembayaran remedial & denda',
                    'tren' => 'Rp 225.000',
                    'trenPositif' => true,
                ],
                [
                    'judul' => 'Peminjaman Terlambat',
                    'nilai' => 2,
                    'satuan' => 'Sarpras / Ruang',
                    'keterangan' => 'Belum dikembalikan melewati batas jadwal',
                    'tren' => 'Perhatian!',
                    'trenPositif' => false,
                    'peringatan' => true,
                ],
            ],
            'antrean_verifikasi' => [
                [
                    'nomor_tiket' => 'FRS-TA-2026-11-0015',
                    'pemohon' => 'Kurniawan Adi Putra',
                    'identitas' => 'NIM 2101010065',
                    'layanan' => 'Permohonan Penelitian Tugas Akhir',
                    'tanggal' => '09/11/2026 · 08.15 WITA',
                    'status' => 'dalam_verifikasi',
                    'status_label' => 'Menunggu Verifikasi',
                    'status_varian' => 'info',
                ],
                [
                    'nomor_tiket' => 'FRS-REM-2026-11-0003',
                    'pemohon' => 'Dinda Tri Anggraini',
                    'identitas' => 'NIM 2301030018',
                    'layanan' => 'Pendaftaran Ujian Remedial',
                    'tanggal' => '09/11/2026 · 07.45 WITA',
                    'status' => 'menunggu',
                    'status_label' => 'Pembayaran Menunggu',
                    'status_varian' => 'peringatan',
                ],
                [
                    'nomor_tiket' => 'FRS-CUTI-2026-11-0007',
                    'pemohon' => 'Muhammad Zulfikar',
                    'identitas' => 'NIM 2201020040',
                    'layanan' => 'Permohonan Cuti Kuliah',
                    'tanggal' => '08/11/2026 · 14.20 WITA',
                    'status' => 'disetujui',
                    'status_label' => 'Siap Diterbitkan',
                    'status_varian' => 'sukses',
                ],
                [
                    'nomor_tiket' => 'FRS-PINJAM-2026-11-0004',
                    'pemohon' => 'Himpunan Mahasiswa Informatika (HMTI)',
                    'identitas' => 'Ormawa FRS',
                    'layanan' => 'Peminjaman Ruang Seminar & Proyektor',
                    'tanggal' => '08/11/2026 · 11.10 WITA',
                    'status' => 'dalam_verifikasi',
                    'status_label' => 'Menunggu Verifikasi',
                    'status_varian' => 'info',
                ],
                [
                    'nomor_tiket' => 'FRS-TA-2026-11-0012',
                    'pemohon' => 'Ahmad Syahrul Ramadhan',
                    'identitas' => 'NIM 2101010031',
                    'layanan' => 'Permohonan Penelitian Tugas Akhir',
                    'tanggal' => '07/11/2026 · 15.30 WITA',
                    'status' => 'perlu_revisi',
                    'status_label' => 'Perlu Revisi',
                    'status_varian' => 'bahaya',
                ],
            ],
            'diagram_batang' => [
                ['layanan' => 'Surat Riset Tugas Akhir', 'jumlah' => 38, 'persentase' => 85],
                ['layanan' => 'Permohonan Magang MBKM', 'jumlah' => 29, 'persentase' => 65],
                ['layanan' => 'Surat Keterangan Aktif', 'jumlah' => 24, 'persentase' => 54],
                ['layanan' => 'Peminjaman Lab & Ruang', 'jumlah' => 19, 'persentase' => 42],
                ['layanan' => 'Pendaftaran Remedial', 'jumlah' => 15, 'persentase' => 33],
                ['layanan' => 'Pendaftaran Yudisium', 'jumlah' => 12, 'persentase' => 27],
                ['layanan' => 'Cuti Kuliah Sementara', 'jumlah' => 7, 'persentase' => 16],
            ],
            'aktivitas_terbaru' => [
                [
                    'judul' => 'Dokumen Diterbitkan Ber-QR',
                    'status' => 'diterbitkan',
                    'waktu' => '09/11/2026 · 08.40 WITA',
                    'aktor' => 'Admin TU (Siti Rahmawati, S.AP)',
                    'catatan' => 'Menerbitkan SK Dekan No. 045/UTS.FRS/SK.M/X/2026 Surat Keterangan Aktif Mahasiswa.',
                ],
                [
                    'judul' => 'Verifikasi Pembayaran Diterima',
                    'status' => 'disetujui',
                    'waktu' => '08/11/2026 · 16.15 WITA',
                    'aktor' => 'Bendahara TU (Agus Pratama)',
                    'catatan' => 'Bukti transfer pendaftaran remedial 2 mata kuliah (Rp 150.000) diverifikasi sah.',
                ],
                [
                    'judul' => 'Pengembalian Berkas Perlu Revisi',
                    'status' => 'perlu_revisi',
                    'waktu' => '08/11/2026 · 13.50 WITA',
                    'aktor' => 'Admin TU (Siti Rahmawati, S.AP)',
                    'catatan' => 'Permohonan izin riset dikembalikan: Tanda tangan basah pembimbing belum dilampirkan.',
                ],
                [
                    'judul' => 'Pengajuan Peminjaman Fasilitas Masuk',
                    'status' => 'diajukan',
                    'waktu' => '08/11/2026 · 10.30 WITA',
                    'aktor' => 'Himpunan Elektro (HME UTS)',
                    'catatan' => 'Peminjaman Laboratorium Otomasi dan Robotika untuk pelatihan microcontroller.',
                ],
            ],
        ];
    }

    /**
     * Data Dasbor Dekan (Tahap 5)
     */
    public static function dasborDekan(): array
    {
        return [
            'statistik' => [
                [
                    'judul' => 'Persetujuan Menunggu',
                    'nilai' => 5,
                    'satuan' => 'Berkas Dekanat',
                    'keterangan' => 'Memerlukan otorisasi & tanda tangan Dekan',
                    'tren' => '5 Penting',
                    'trenPositif' => false,
                ],
                [
                    'judul' => 'Dokumen Terbit Bulan Ini',
                    'nilai' => 42,
                    'satuan' => 'SK & Surat Resmi',
                    'keterangan' => 'Diterbitkan dengan tanda tangan QR sah',
                    'tren' => '+18% vs bln lalu',
                    'trenPositif' => true,
                ],
                [
                    'judul' => 'Pengajuan Bulan Ini',
                    'nilai' => 68,
                    'satuan' => 'Permohonan Masuk',
                    'keterangan' => 'Dari seluruh 4 program studi FRS UTS',
                    'tren' => 'Normal',
                    'trenPositif' => true,
                ],
                [
                    'judul' => 'Periode Akademik Aktif',
                    'nilai' => 'Genap 25/26',
                    'satuan' => 'TA 2025/2026',
                    'keterangan' => 'SK Dekan No: 005/UTS.FRS/SK.K/II/2026',
                    'tren' => 'Berjalan',
                    'trenPositif' => true,
                ],
            ],
            'periode_layanan' => [
                [
                    'id' => 1,
                    'nama' => 'Pendaftaran Sidang Yudisium Gelombang I',
                    'tanggal_buka' => '01/11/2026',
                    'tanggal_tutup' => '30/11/2026',
                    'status' => 'buka',
                    'keterangan' => 'Syarat minimal 144 SKS, bebas tanggungan perpus & lab',
                ],
                [
                    'id' => 2,
                    'nama' => 'Pendaftaran Ujian Remedial Semester Ganjil',
                    'tanggal_buka' => '10/11/2026',
                    'tanggal_tutup' => '25/11/2026',
                    'status' => 'akan_buka',
                    'keterangan' => 'Biaya Rp 75.000 per SKS mata kuliah perbaikan',
                ],
                [
                    'id' => 3,
                    'nama' => 'Permohonan Cuti Akademik Semester Berjalan',
                    'tanggal_buka' => '01/10/2026',
                    'tanggal_tutup' => '15/12/2026',
                    'status' => 'buka',
                    'keterangan' => 'Maksimal cuti studi 2 semester kumulatif',
                ],
                [
                    'id' => 4,
                    'nama' => 'Pemeriksaan Bebas Plagiasi Turnitin Periode Wisuda',
                    'tanggal_buka' => '01/08/2026',
                    'tanggal_tutup' => '30/09/2026',
                    'status' => 'tutup',
                    'keterangan' => 'Toleransi kemiripan naskah maksimal 20%',
                ],
            ],
            'dokumen_atas_nama_dekan' => [
                [
                    'id' => 'DOK-001',
                    'nomor_surat' => '052/UTS.FRS/SK.K/XI/2026',
                    'judul' => 'SK Penetapan Kelulusan Yudisium Mahasiswa Tahap I',
                    'penerbit_admin' => 'Siti Rahmawati, S.AP (Admin TU)',
                    'waktu' => '09/11/2026 · 10.15 WITA',
                    'token' => 'frs-sk-yud-052-2026',
                    'status' => 'sah',
                ],
                [
                    'id' => 'DOK-002',
                    'nomor_surat' => '048/UTS.FRS/ST/XI/2026',
                    'judul' => 'Surat Tugas Penelitian Dosen di Sumbawa Barat',
                    'penerbit_admin' => 'Ahmad Fauzi (Staf Dekanat)',
                    'waktu' => '08/11/2026 · 14.30 WITA',
                    'token' => 'frs-st-pen-048-2026',
                    'status' => 'sah',
                ],
                [
                    'id' => 'DOK-003',
                    'nomor_surat' => '041/UTS.FRS/SK.C/X/2026',
                    'judul' => 'SK Izin Cuti Akademik Mahasiswa Semester Genap',
                    'penerbit_admin' => 'Siti Rahmawati, S.AP (Admin TU)',
                    'waktu' => '05/11/2026 · 11.20 WITA',
                    'token' => 'frs-sk-cuti-041-2026',
                    'status' => 'sah',
                ],
                [
                    'id' => 'DOK-004',
                    'nomor_surat' => '039/UTS.FRS/KP/X/2026',
                    'judul' => 'Surat Pengantar Magang MBKM Industri Nasional',
                    'penerbit_admin' => 'Admin TU FRS',
                    'waktu' => '02/11/2026 · 09.00 WITA',
                    'token' => 'frs-sp-mbkm-039-2026',
                    'status' => 'sah',
                ],
            ],
            'statistik_prodi' => [
                [
                    'nama' => 'Teknik Informatika',
                    'jenjang' => 'S1',
                    'pengajuan' => 31,
                    'mahasiswa_aktif' => 184,
                    'dokumen_terbit' => 19,
                ],
                [
                    'nama' => 'Teknik Elektro',
                    'jenjang' => 'S1',
                    'pengajuan' => 14,
                    'mahasiswa_aktif' => 96,
                    'dokumen_terbit' => 9,
                ],
                [
                    'nama' => 'Teknik Industri',
                    'jenjang' => 'S1',
                    'pengajuan' => 11,
                    'mahasiswa_aktif' => 82,
                    'dokumen_terbit' => 7,
                ],
                [
                    'nama' => 'Teknik Mesin',
                    'jenjang' => 'S1',
                    'pengajuan' => 5,
                    'mahasiswa_aktif' => 38,
                    'dokumen_terbit' => 3,
                ],
            ],
        ];
    }

    /**
     * Data Dasbor Wakil Dekan (Tahap 5)
     */
    public static function dasborWakilDekan(): array
    {
        $dekanData = static::dasborDekan();
        $dekanData['statistik'][0]['nilai'] = 4;
        $dekanData['statistik'][0]['keterangan'] = 'Validasi bidang akademik & kemahasiswaan';
        $dekanData['statistik'][2]['nilai'] = 54;
        $dekanData['statistik'][2]['keterangan'] = 'Bidang akademik, kemahasiswaan & kerjasama';

        return $dekanData;
    }

    /**
     * Data Dasbor Super Admin (Tahap 5)
     */
    public static function dasborSuperAdmin(): array
    {
        return [
            'statistik' => [
                [
                    'judul' => 'Jumlah Pengguna',
                    'nilai' => 512,
                    'satuan' => 'Akun',
                    'tren' => 'Terdata',
                    'trenPositif' => true,
                ],
                [
                    'judul' => 'Antrean Verifikasi',
                    'nilai' => 3,
                    'satuan' => 'Pendaftar',
                    'tren' => '3 Perlu Diproses',
                    'trenPositif' => false,
                ],
                [
                    'judul' => 'Segera Kedaluwarsa',
                    'nilai' => 4,
                    'satuan' => 'Akun (≤ 60 Hari)',
                    'tren' => 'Perlu Perhatian',
                    'trenPositif' => false,
                ],
                [
                    'judul' => 'Aktivitas Audit Hari Ini',
                    'nilai' => 38,
                    'satuan' => 'Peristiwa',
                    'tren' => 'Tercatat',
                    'trenPositif' => true,
                ],
            ],
            'rincian_peran' => [
                ['kode' => 'super_admin', 'nama' => 'Super Admin', 'jumlah' => 2],
                ['kode' => 'admin_fakultas', 'nama' => 'Admin Fakultas', 'jumlah' => 5],
                ['kode' => 'dekan', 'nama' => 'Dekan', 'jumlah' => 1],
                ['kode' => 'wakil_dekan', 'nama' => 'Wakil Dekan', 'jumlah' => 1],
                ['kode' => 'dosen', 'nama' => 'Dosen', 'jumlah' => 72],
                ['kode' => 'mahasiswa', 'nama' => 'Mahasiswa', 'jumlah' => 431],
            ],
            'verifikasi_akun' => [
                [
                    'id' => 101,
                    'nama' => 'Baiq Nurul Aini',
                    'peran' => 'Mahasiswa',
                    'peran_kode' => 'mahasiswa',
                    'email' => 'baiq.nurul@uts.ac.id',
                    'identitas' => '2301010056',
                    'jenis_identitas' => 'KTM Mahasiswa Aktif',
                    'prodi' => 'Teknik Informatika',
                    'tanggal_daftar' => '09/11/2026 · 07.30 WITA',
                    'bukti_url' => 'ktm_2301010056_baiq.pdf',
                ],
                [
                    'id' => 102,
                    'nama' => 'Ir. Hendra Gunawan, S.T., M.T.',
                    'peran' => 'Dosen',
                    'peran_kode' => 'dosen',
                    'email' => 'hendra.gunawan@uts.ac.id',
                    'identitas' => '0812058501',
                    'jenis_identitas' => 'SK Pengangkatan Dosen Tetap',
                    'prodi' => 'Teknik Elektro',
                    'tanggal_daftar' => '08/11/2026 · 16.45 WITA',
                    'bukti_url' => 'sk_dosen_hendra_gunawan.pdf',
                ],
                [
                    'id' => 103,
                    'nama' => 'Fajar Shiddiq Pratama',
                    'peran' => 'Mahasiswa',
                    'peran_kode' => 'mahasiswa',
                    'email' => 'fajar.shiddiq@uts.ac.id',
                    'identitas' => '2401030012',
                    'jenis_identitas' => 'KTM Mahasiswa Baru',
                    'prodi' => 'Teknik Industri',
                    'tanggal_daftar' => '08/11/2026 · 14.10 WITA',
                    'bukti_url' => 'ktm_2401030012_fajar.pdf',
                ],
            ],
            'pintasan' => [],
            'audit_log' => [
                [
                    'pengguna' => 'Super Admin FRS',
                    'peran' => 'Super Admin',
                    'aksi' => 'Aktivasi akun pengguna baru: nurul.hidayati@uts.ac.id',
                    'ip' => '10.10.2.14',
                    'waktu' => '09/11/2026 · 08:50:12 WITA (GMT+8)',
                ],
                [
                    'pengguna' => 'Siti Rahmawati, S.AP',
                    'peran' => 'Admin Fakultas',
                    'aksi' => 'Menerbitkan dokumen SK Dekan No. 052/UTS.FRS/SK.K/XI/2026',
                    'ip' => '10.10.4.22',
                    'waktu' => '09/11/2026 · 08:40:05 WITA (GMT+8)',
                ],
                [
                    'pengguna' => 'Rodianto, S.Kom., M.Kom',
                    'peran' => 'Dosen (Kaprodi)',
                    'aksi' => 'Menyetujui permohonan riset tugas akhir tiket FRS-TA-2026-11-0012',
                    'ip' => '10.10.6.10',
                    'waktu' => '09/11/2026 · 08:15:44 WITA (GMT+8)',
                ],
                [
                    'pengguna' => 'Ahmad Syahrul Ramadhan',
                    'peran' => 'Mahasiswa',
                    'aksi' => 'Mengajukan permohonan riset skripsi ke Diskominfotik Sumbawa',
                    'ip' => '192.168.1.105',
                    'waktu' => '09/11/2026 · 07:25:19 WITA (GMT+8)',
                ],
                [
                    'pengguna' => 'Siti Rahmawati, S.AP',
                    'peran' => 'Admin Fakultas',
                    'aksi' => 'Mengubah status peminjaman lab komputer Lab RPL menjadi Terlambat',
                    'ip' => '10.10.4.22',
                    'waktu' => '08/11/2026 · 17:00:08 WITA (GMT+8)',
                ],
            ],
        ];
    }

    /**
     * Data Contoh untuk Templat 1: Templat Daftar (Tahap 5)
     */
    public static function dataTemplatDaftar(): array
    {
        return [
            'judul_halaman' => 'Daftar Pengajuan Layanan Administrasi',
            'deskripsi' => 'Pengelolaan dan pemantauan status seluruh berkas permohonan persuratan mahasiswa.',
            'filter_layanan' => [
                'Semua Layanan',
                'Permohonan Penelitian Tugas Akhir',
                'Permohonan Magang MBKM',
                'Pendaftaran Ujian Remedial',
                'Pendaftaran Sidang Yudisium',
                'Surat Keterangan Aktif Kuliah',
            ],
            'filter_status' => [
                'Semua Status',
                'Menunggu Verifikasi',
                'Dalam Verifikasi',
                'Perlu Revisi',
                'Disetujui',
                'Diterbitkan',
                'Ditolak',
            ],
            'items' => [
                [
                    'nomor_tiket' => 'FRS-TA-2026-11-0015',
                    'layanan' => 'Permohonan Penelitian Tugas Akhir',
                    'pemohon' => 'Kurniawan Adi Putra',
                    'identitas' => '2101010065 · Teknik Informatika',
                    'tanggal' => '09/11/2026 · 08.15 WITA',
                    'status' => 'dalam_verifikasi',
                    'status_label' => 'Dalam Verifikasi',
                    'status_varian' => 'info',
                ],
                [
                    'nomor_tiket' => 'FRS-REM-2026-11-0003',
                    'layanan' => 'Pendaftaran Ujian Remedial',
                    'pemohon' => 'Dinda Tri Anggraini',
                    'identitas' => '2301030018 · Teknik Industri',
                    'tanggal' => '09/11/2026 · 07.45 WITA',
                    'status' => 'menunggu',
                    'status_label' => 'Menunggu Pembayaran',
                    'status_varian' => 'peringatan',
                ],
                [
                    'nomor_tiket' => 'FRS-TA-2026-11-0012',
                    'layanan' => 'Permohonan Penelitian Tugas Akhir',
                    'pemohon' => 'Ahmad Syahrul Ramadhan',
                    'identitas' => '2101010031 · Teknik Informatika',
                    'tanggal' => '07/11/2026 · 15.30 WITA',
                    'status' => 'perlu_revisi',
                    'status_label' => 'Perlu Revisi',
                    'status_varian' => 'bahaya',
                ],
                [
                    'nomor_tiket' => 'FRS-CUTI-2026-11-0007',
                    'layanan' => 'Permohonan Cuti Kuliah',
                    'pemohon' => 'Muhammad Zulfikar',
                    'identitas' => '2201020040 · Teknik Elektro',
                    'tanggal' => '08/11/2026 · 14.20 WITA',
                    'status' => 'disetujui',
                    'status_label' => 'Disetujui Dekan',
                    'status_varian' => 'sukses',
                ],
                [
                    'nomor_tiket' => 'FRS-KT-2026-10-0045',
                    'layanan' => 'Surat Keterangan Masih Kuliah Aktif',
                    'pemohon' => 'Nurul Aulia Septiani',
                    'identitas' => '2301010088 · Teknik Informatika',
                    'tanggal' => '28/10/2026 · 10.00 WITA',
                    'status' => 'diterbitkan',
                    'status_label' => 'Diterbitkan Ber-QR',
                    'status_varian' => 'sukses',
                ],
            ],
            'paginasi' => [
                'total' => 45,
                'dari' => 1,
                'sampai' => 5,
                'halamanSekarang' => 1,
                'totalHalaman' => 9,
            ],
        ];
    }

    /**
     * Data Contoh untuk Templat 2: Detail Pengajuan (Tahap 5)
     */
    public static function dataTemplatDetailPengajuan(): array
    {
        return [
            'nomor_tiket' => 'FRS-TA-2026-11-0012',
            'layanan' => 'Permohonan Penelitian Tugas Akhir',
            'pemohon' => [
                'nama' => 'Ahmad Syahrul Ramadhan',
                'nim' => '2101010031',
                'prodi' => 'Teknik Informatika (S1)',
                'email' => 'ahmad.syahrul@uts.ac.id',
                'wa' => '+62 812-3456-7890',
                'dosen_pa' => 'Rodianto, S.Kom., M.Kom',
            ],
            'status' => 'perlu_revisi',
            'status_label' => 'Perlu Revisi Berkas',
            'status_varian' => 'bahaya',
            'tanggal_pengajuan' => 'Sabtu, 07/11/2026 · 15.30 WITA',
            'tenggat_revisi' => 'Rabu, 11/11/2026 · 16.00 WITA',
            'alasan_revisi_terbaru' => 'Format surat pengantar instansi tujuan belum mencantumkan stempel basah atau tanda tangan basah Kaprodi. Harap perbarui lembar pengesahan dan unggah ulang berkas proposal pada Tab Persyaratan atau Berkas.',
            'ringkasan' => [
                'Judul Penelitian / Skripsi' => 'Rancang Bangun Sistem Klasifikasi Mutu Jagung Sumbawa Berbasis Convolutional Neural Network Menggunakan Drone Multispektral',
                'Instansi / Mitra Tujuan' => 'Dinas Pertanian dan Perkebunan Kabupaten Sumbawa',
                'Nama Pejabat Tujuan' => 'Kepala Dinas Pertanian Kab. Sumbawa',
                'Alamat Instansi' => 'Jl. Garuda No. 102, Sumbawa Besar',
                'Rentang Waktu Riset' => '15/11/2026 s.d. 15/01/2027 (2 Bulan)',
                'Dosen Pembimbing I' => 'Rodianto, S.Kom., M.Kom',
                'Dosen Pembimbing II' => 'Ir. Hendra Gunawan, S.T., M.T.',
            ],
            'persyaratan' => [
                [
                    'nama' => 'Proposal Penelitian Tugas Akhir Disahkan',
                    'status' => 'ditolak',
                    'status_label' => 'Perlu Revisi',
                    'status_varian' => 'bahaya',
                    'alasan' => 'Lembar pengesahan belum memuat stempel resmi Program Studi Teknik Informatika.',
                    'file' => 'Proposal_TA_Ahmad_Syahrul_v1.pdf',
                    'ukuran' => '2.4 MB',
                    'wajib' => true,
                ],
                [
                    'nama' => 'Transkrip Nilai Sementara (Min. 120 SKS)',
                    'status' => 'sesuai',
                    'status_label' => 'Sesuai',
                    'status_varian' => 'sukses',
                    'alasan' => 'Telah diverifikasi mencapai 132 SKS, IPK 3.58.',
                    'file' => 'Transkrip_Sementara_2101010031.pdf',
                    'ukuran' => '650 KB',
                    'wajib' => true,
                ],
                [
                    'nama' => 'Kartu Rencana Studi (KRS) Semester Berjalan',
                    'status' => 'sesuai',
                    'status_label' => 'Sesuai',
                    'status_varian' => 'sukses',
                    'alasan' => 'Mata kuliah Skripsi/Tugas Akhir tercantum aktif.',
                    'file' => 'KRS_Genap_2025_2026.pdf',
                    'ukuran' => '320 KB',
                    'wajib' => true,
                ],
                [
                    'nama' => 'Surat Kesediaan Mitra Penelitian',
                    'status' => 'menunggu',
                    'status_label' => 'Menunggu Verifikasi',
                    'status_varian' => 'peringatan',
                    'alasan' => 'Surat pernyataan kesediaan tempat penelitian sedang dikonfirmasi ke TU Dinas.',
                    'file' => 'Surat_Izin_Dinas_Pertanian.pdf',
                    'ukuran' => '1.1 MB',
                    'wajib' => false,
                ],
            ],
            'berkas' => [
                [
                    'nama_dokumen' => 'Proposal Penelitian Tugas Akhir',
                    'versi_terbaru' => 'Versi 1 (Ditolak)',
                    'riwayat_versi' => [
                        ['versi' => 'v1', 'tanggal' => '07/11/2026 · 15.30 WITA', 'file' => 'Proposal_TA_Ahmad_Syahrul_v1.pdf', 'status' => 'Ditolak', 'catatan' => 'Perlu stempel basah'],
                    ],
                ],
                [
                    'nama_dokumen' => 'Transkrip Nilai Sementara',
                    'versi_terbaru' => 'Versi 1 (Disetujui)',
                    'riwayat_versi' => [
                        ['versi' => 'v1', 'tanggal' => '07/11/2026 · 15.30 WITA', 'file' => 'Transkrip_Sementara_2101010031.pdf', 'status' => 'Sesuai', 'catatan' => 'Memenuhi 132 SKS'],
                    ],
                ],
            ],
            'riwayat' => [
                [
                    'judul' => 'Permohonan Dikembalikan untuk Revisi',
                    'status' => 'perlu_revisi',
                    'waktu' => 'Senin, 09/11/2026 · 08.45 WITA',
                    'aktor' => 'Admin TU (Siti Rahmawati, S.AP)',
                    'catatan' => 'Format surat pengantar instansi tujuan belum mencantumkan stempel basah atau tanda tangan basah Kaprodi. Harap perbarui lembar pengesahan dan unggah ulang berkas proposal.',
                ],
                [
                    'judul' => 'Verifikasi Awal Berkas Masuk',
                    'status' => 'dalam_verifikasi',
                    'waktu' => 'Minggu, 08/11/2026 · 10.00 WITA',
                    'aktor' => 'Admin TU FRS',
                    'catatan' => 'Berkas masuk ke antrean verifikasi administrasi fakultas.',
                ],
                [
                    'judul' => 'Pengajuan Tiket Layanan Dibuat',
                    'status' => 'diajukan',
                    'waktu' => 'Sabtu, 07/11/2026 · 15.30 WITA',
                    'aktor' => 'Ahmad Syahrul Ramadhan (Mahasiswa)',
                    'catatan' => 'Permohonan diajukan melalui portal mandiri FRS UTS.',
                ],
            ],
            'dokumen' => [
                'status' => 'belum_terbit',
                'keterangan' => 'Dokumen resmi ber-QR Code akan otomatis terbit setelah seluruh persyaratan dinyatakan sesuai dan diverifikasi oleh pejabat Fakultas.',
            ],
        ];
    }

    /**
     * Data Contoh untuk Templat 3: Formulir Bertahap (Tahap 5)
     */
    public static function dataTemplatFormulir(): array
    {
        return [
            'judul_formulir' => 'Formulir Pengajuan Surat Permohonan Penelitian Tugas Akhir',
            'deskripsi' => 'Pengisian data riset skripsi, instansi tempat observasi/penelitian, dan berkas persyaratan.',
            'langkah' => [
                ['nomor' => 1, 'judul' => 'Data Pemohon', 'deskripsi' => 'Identitas mahasiswa & kontak'],
                ['nomor' => 2, 'judul' => 'Detail Penelitian', 'deskripsi' => 'Mitra riset & judul skripsi'],
                ['nomor' => 3, 'judul' => 'Unggah Berkas', 'deskripsi' => 'Persyaratan administratif'],
                ['nomor' => 4, 'judul' => 'Konfirmasi', 'deskripsi' => 'Tinjauan akhir sebelum kirim'],
            ],
            'data_awal' => [
                'nama' => 'Ahmad Syahrul Ramadhan',
                'nim' => '2101010031',
                'prodi' => 'Teknik Informatika',
                'email' => 'ahmad.syahrul@uts.ac.id',
                'telepon' => '+62 812-3456-7890',
                'semester' => '7 (Tujuh)',
                'ipk' => '3.58',
                'sks_lulus' => '132',
                'dosen_pa' => 'Rodianto, S.Kom., M.Kom',
                'dosen_pembimbing_1' => 'Rodianto, S.Kom., M.Kom',
                'dosen_pembimbing_2' => 'Ir. Hendra Gunawan, S.T., M.T.',
                'judul_riset' => 'Rancang Bangun Sistem Klasifikasi Mutu Jagung Sumbawa Berbasis CNN Menggunakan Drone Multispektral',
                'nama_instansi' => 'Dinas Pertanian dan Perkebunan Kabupaten Sumbawa',
                'tujuan_surat' => 'Kepala Dinas Pertanian Kab. Sumbawa',
                'alamat_instansi' => 'Jl. Garuda No. 102, Sumbawa Besar, NTB',
                'tanggal_mulai' => '15/11/2026',
                'tanggal_selesai' => '15/01/2027',
            ],
            'persyaratan_unggah' => [
                [
                    'id' => 'berkas_proposal',
                    'label' => '1. Naskah Proposal Penelitian Tugas Akhir Disahkan',
                    'bantuan' => 'Berkas PDF maksimal 10 MB, memuat lembar tanda tangan basah pembimbing dan Kaprodi.',
                    'wajib' => true,
                    'contoh' => ['nama' => 'Proposal_Penelitian_CNN_Jagung.pdf', 'ukuran' => '2.4 MB', 'jenis' => 'PDF'],
                ],
                [
                    'id' => 'berkas_transkrip',
                    'label' => '2. Transkrip Nilai Sementara (Min. 120 SKS)',
                    'bantuan' => 'Format PDF maksimal 5 MB diunduh dari akun resmi mahasiswa.',
                    'wajib' => true,
                    'contoh' => ['nama' => 'Transkrip_Nilai_2101010031.pdf', 'ukuran' => '540 KB', 'jenis' => 'PDF'],
                ],
                [
                    'id' => 'berkas_krs',
                    'label' => '3. Kartu Rencana Studi (KRS) Semester Berjalan',
                    'bantuan' => 'Format PDF maksimal 5 MB membuktikan mata kuliah Tugas Akhir telah diprogram.',
                    'wajib' => true,
                    'contoh' => ['nama' => 'KRS_Genap_2025_2026.pdf', 'ukuran' => '320 KB', 'jenis' => 'PDF'],
                ],
            ],
        ];
    }

    /**
     * Data Contoh untuk Templat 4: Detail Dokumen Terbit (Tahap 5)
     */
    public static function dataTemplatDokumenTerbit(): array
    {
        return [
            'nomor_dokumen' => '052/UTS.FRS/SK.K/XI/2026',
            'judul' => 'Surat Keputusan Dekan tentang Penetapan Izin Penelitian Tugas Akhir Mahasiswa',
            'jenis_dokumen' => 'Surat Keputusan Dekan',
            'tanggal_terbit' => 'Senin, 09/11/2026 · 10.15 WITA',
            'status' => 'sah',
            'status_label' => 'Sah & Terverifikasi',
            'status_varian' => 'sukses',
            'token_verifikasi' => 'frs-sk-yud-052-2026',
            'hash_keaslian' => 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855',
            'penandatangan' => [
                'nama' => 'Mietra Anggara, S.T., M.T.',
                'jabatan' => 'Dekan Fakultas Rekayasa Sistem',
                'instansi' => 'Universitas Teknologi Sumbawa',
                'nidn' => '0807039002',
                'metode_ttd' => 'Tanda Tangan Elektronik Bersertifikasi (QR Code Otentik)',
            ],
            'metadata' => [
                'Pemohon' => 'Ahmad Syahrul Ramadhan (NIM 2101010031)',
                'Program Studi' => 'Teknik Informatika (S1)',
                'Instansi Tujuan' => 'Dinas Pertanian dan Perkebunan Kab. Sumbawa',
                'Perihal Surat' => 'Izin Pengambilan Data Riset Tugas Akhir Lapangan',
                'Masa Berlaku' => '15/11/2026 s.d. 15/01/2027',
                'Diterbitkan Oleh' => 'Siti Rahmawati, S.AP (Admin TU Fakultas)',
            ],
            'riwayat_dokumen' => [
                ['waktu' => '09/11/2026 · 10.15 WITA', 'aksi' => 'Dokumen resmi diterbitkan dan tanda tangan elektronik QR Code disahkan Dekanat.'],
                ['waktu' => '09/11/2026 · 09.30 WITA', 'aksi' => 'Otorisasi penomoran surat 052/UTS.FRS/SK.K/XI/2026 oleh Admin Tata Usaha.'],
                ['waktu' => '08/11/2026 · 16.00 WITA', 'aksi' => 'Persetujuan kelayakan permohonan riset oleh Kaprodi Informatika.'],
            ],
        ];
    }
}
