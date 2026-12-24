<?php

/**
 * Konfigurasi Menu Navigasi Per Peran & Publik FRS UTS
 *
 * Satu sumber konfigurasi menu untuk seluruh aplikasi FRS UTS.
 * Setiap item menu memiliki atribut:
 * - kunci: identifier unik menu
 * - label: label tampilan berbahasa Indonesia
 * - ikon: nama ikon visual
 * - rute: nama rute aplikasi Laravel
 * - lencana: lencana opsional (jumlah tugas/berkas baru)
 * - modul: penanda internal milestone (M2–M7); tidak ditampilkan ke pengguna
 * - gate: hak akses Gate otorisasi Laravel
 */
$menuMahasiswa = [
    [
        'grup' => 'Menu Utama',
        'item' => [
            ['kunci' => 'dasbor', 'label' => 'Dasbor', 'ikon' => 'dasbor', 'rute' => 'dasbor'],
            ['kunci' => 'layanan-saya', 'label' => 'Layanan Saya', 'ikon' => 'berkas', 'rute' => 'dasbor.mahasiswa.layanan-saya', 'modul' => 'M2 (Layanan Mahasiswa)'],
            ['kunci' => 'ajukan-layanan', 'label' => 'Ajukan Layanan', 'ikon' => 'tambah-dokumen', 'rute' => 'dasbor.mahasiswa.ajukan', 'modul' => 'M2 (Pengajuan Layanan Persuratan)'],
            ['kunci' => 'pendaftaran-yudisium', 'label' => 'Pendaftaran Yudisium', 'ikon' => 'verifikasi', 'rute' => 'dasbor.mahasiswa.yudisium', 'modul' => 'M6 (Verifikasi Yudisium Bersama PA & Kaprodi)'],
            ['kunci' => 'dokumen-saya', 'label' => 'Dokumen Saya', 'ikon' => 'dokumen', 'rute' => 'dasbor.mahasiswa.dokumen', 'modul' => 'M3 (Penerbitan Dokumen QR)'],
            ['kunci' => 'tagihan-mahasiswa', 'label' => 'Tagihan', 'ikon' => 'keuangan', 'rute' => 'dasbor.mahasiswa.tagihan.index', 'modul' => 'Tagihan Praktikum & Skripsi'],
        ],
    ],
    [
        'grup' => 'Fasilitas & Kemahasiswaan',
        'item' => [
            [
                'kunci' => 'peminjaman',
                'label' => 'Peminjaman',
                'ikon' => 'ruangan',
                'rute' => '#peminjaman-mahasiswa',
                'modul' => 'M4 (Peminjaman Ruangan & Inventaris)',
                'sub_items' => [
                    ['kunci' => 'peminjaman-ruangan', 'label' => 'Ruangan', 'rute' => 'dasbor.mahasiswa.peminjaman-ruangan', 'modul' => 'M4 (Peminjaman Ruangan)'],
                    ['kunci' => 'peminjaman-inventaris', 'label' => 'Inventaris', 'rute' => 'dasbor.mahasiswa.peminjaman-inventaris', 'modul' => 'M4 (Peminjaman Inventaris)'],
                ],
            ],
            ['kunci' => 'prestasi', 'label' => 'Prestasi', 'ikon' => 'prestasi', 'rute' => 'dasbor.mahasiswa.prestasi', 'modul' => 'M6 (Pencatatan Prestasi Mahasiswa)'],
        ],
    ],
    [
        'grup' => 'Akun & Komunikasi',
        'item' => [
            ['kunci' => 'pengumuman', 'label' => 'Pengumuman', 'ikon' => 'konten', 'rute' => 'dasbor.pengumuman.index', 'modul' => 'M7 (Pengumuman Resmi Fakultas)'],
            ['kunci' => 'notifikasi', 'label' => 'Notifikasi', 'ikon' => 'lonceng', 'rute' => 'notifikasi'],
            ['kunci' => 'profil', 'label' => 'Profil', 'ikon' => 'pengguna', 'rute' => 'profil'],
        ],
    ],
];

$menuDosen = [
    [
        'grup' => 'Menu Utama',
        'item' => [
            ['kunci' => 'dasbor', 'label' => 'Dasbor', 'ikon' => 'dasbor', 'rute' => 'dasbor'],
            ['kunci' => 'pengajuan-saya', 'label' => 'Pengajuan Saya', 'ikon' => 'berkas', 'rute' => 'dasbor.dosen.pengajuan', 'modul' => 'M2 (Layanan Persuratan Dosen)'],
        ],
    ],
    [
        'grup' => 'Tugas & Otorisasi Jabatan',
        'item' => [
            [
                'kunci' => 'tugas-jabatan',
                'label' => 'Tugas Jabatan',
                'ikon' => 'tugas',
                'rute' => 'dasbor.dosen.tugas-jabatan',
                'gate' => 'tugas-jabatan-dosen',
                'modul' => 'M2 (Persetujuan & Tugas Jabatan Dosen)',
                'sub_items' => [
                    ['kunci' => 'kaprodi', 'label' => 'Kaprodi', 'rute' => 'dasbor.dosen.tugas.kaprodi', 'gate' => 'tugas-kaprodi', 'modul' => 'M2 (Pantauan Kaprodi)'],
                    ['kunci' => 'sekprodi', 'label' => 'Sekprodi', 'rute' => 'dasbor.dosen.tugas.sekprodi', 'gate' => 'tugas-sekprodi', 'modul' => 'M2 (Pantauan Sekprodi)'],
                    ['kunci' => 'dosen-pa', 'label' => 'Dosen PA', 'rute' => 'dasbor.dosen.tugas.pa', 'gate' => 'tugas-dosen-pa', 'modul' => 'M2 (Verifikasi Yudisium & Bimbingan PA)'],
                    ['kunci' => 'verifikasi-yudisium', 'label' => 'Verifikasi Yudisium', 'rute' => 'dasbor.dosen.tugas.yudisium', 'gate' => 'tugas-verifikasi-yudisium', 'modul' => 'M6 (Verifikasi & Pengesahan Surat Persetujuan Yudisium PA & Kaprodi)'],
                    ['kunci' => 'pembimbing', 'label' => 'Pembimbing', 'rute' => 'dasbor.dosen.tugas.pembimbing', 'gate' => 'tugas-pembimbing', 'modul' => 'M2 (Bimbingan Tugas Akhir/Skripsi)'],
                    ['kunci' => 'kepala-lab', 'label' => 'Kepala Lab', 'rute' => 'dasbor.dosen.laboratorium', 'gate' => 'tugas-kepala-lab', 'modul' => 'M4 (Pengesahan Penggunaan Laboratorium)'],
                ],
            ],
            ['kunci' => 'konfirmasi-relasi', 'label' => 'Konfirmasi Relasi', 'ikon' => 'verifikasi', 'rute' => 'dasbor.dosen.konfirmasi-relasi', 'gate' => 'konfirmasi-relasi', 'modul' => 'M2 (Konfirmasi Relasi PA & Pembimbing)'],
            ['kunci' => 'mahasiswa-bimbingan', 'label' => 'Mahasiswa Bimbingan', 'ikon' => 'pengguna', 'rute' => 'dasbor.dosen.mahasiswa-bimbingan', 'gate' => 'akhiri-relasi', 'modul' => 'M2 (Daftar Mahasiswa Bimbingan)'],
            [
                'kunci' => 'peminjaman',
                'label' => 'Peminjaman',
                'ikon' => 'ruangan',
                'rute' => '#peminjaman-dosen',
                'modul' => 'M4 (Peminjaman Ruangan & Inventaris)',
                'sub_items' => [
                    ['kunci' => 'peminjaman-ruangan', 'label' => 'Ruangan', 'rute' => 'dasbor.dosen.peminjaman-ruangan', 'modul' => 'M4 (Peminjaman Ruangan)'],
                    ['kunci' => 'peminjaman-inventaris', 'label' => 'Inventaris', 'rute' => 'dasbor.dosen.peminjaman-inventaris', 'modul' => 'M4 (Peminjaman Inventaris)'],
                ],
            ],
            ['kunci' => 'dokumen-saya', 'label' => 'Dokumen Saya', 'ikon' => 'dokumen', 'rute' => 'dasbor.dosen.dokumen', 'modul' => 'M3 (Penerbitan Dokumen QR)'],
        ],
    ],
    [
        'grup' => 'Akun & Preferensi',
        'item' => [
            ['kunci' => 'pengumuman', 'label' => 'Pengumuman', 'ikon' => 'konten', 'rute' => 'dasbor.pengumuman.index', 'modul' => 'M7 (Pengumuman Resmi Fakultas)'],
            ['kunci' => 'notifikasi', 'label' => 'Notifikasi', 'ikon' => 'lonceng', 'rute' => 'notifikasi'],
            ['kunci' => 'profil', 'label' => 'Profil', 'ikon' => 'pengguna', 'rute' => 'profil'],
            ['kunci' => 'pengalih-peran', 'label' => 'Pengalih Peran', 'ikon' => 'pengalih', 'rute' => '#pengalih-peran', 'aksi' => 'pengalih-peran'],
        ],
    ],
];

$menuAdminFakultas = [
    [
        'grup' => 'Operasional Fakultas',
        'item' => [
            ['kunci' => 'dasbor', 'label' => 'Dasbor', 'ikon' => 'dasbor', 'rute' => 'dasbor'],
            ['kunci' => 'antrean-verifikasi', 'label' => 'Antrean Verifikasi', 'ikon' => 'verifikasi', 'rute' => 'dasbor.admin-fakultas.antrean', 'modul' => 'M3 (Verifikasi Berkas Masuk)'],
            ['kunci' => 'perubahan-data', 'label' => 'Perubahan Data', 'ikon' => 'verifikasi-pengguna', 'rute' => 'dasbor.perubahan-data', 'gate' => 'lihat-antrean-perubahan-data', 'modul' => 'M2 (Persetujuan Perubahan Data Identitas)'],
            ['kunci' => 'dokumen-terbit', 'label' => 'Dokumen Terbit', 'ikon' => 'dokumen', 'rute' => 'dasbor.admin-fakultas.dokumen-terbit', 'modul' => 'M3 (Penerbitan Dokumen QR)'],
            ['kunci' => 'cuti-akademik', 'label' => 'Cuti Akademik', 'ikon' => 'kalender', 'rute' => 'dasbor.cuti-akademik', 'gate' => 'lihat-cuti-akademik', 'modul' => 'Pencatatan Cuti & Aktif Akademik Kembali'],
            ['kunci' => 'pembayaran', 'label' => 'Pembayaran', 'ikon' => 'keuangan', 'rute' => 'dasbor.admin-fakultas.pembayaran', 'modul' => 'M3 (Pencatatan Pembayaran)'],
            ['kunci' => 'tagihan', 'label' => 'Tagihan', 'ikon' => 'keuangan', 'rute' => 'dasbor.tagihan.index', 'gate' => 'lihat-rekap-tagihan', 'modul' => 'Tagihan Praktikum & Skripsi'],
        ],
    ],
    [
        'grup' => 'Sarana & Prasarana',
        'item' => [
            ['kunci' => 'inventaris', 'label' => 'Inventaris', 'ikon' => 'inventaris', 'rute' => 'dasbor.admin-fakultas.inventaris', 'modul' => 'M4 (Inventaris Sarana & Prasarana)'],
            ['kunci' => 'ruangan', 'label' => 'Ruangan', 'ikon' => 'ruangan', 'rute' => 'dasbor.admin-fakultas.ruangan', 'modul' => 'M4 (Kelola Gedung, Ruang Kelas & Lab)'],
            ['kunci' => 'peminjaman', 'label' => 'Peminjaman', 'ikon' => 'kalender', 'rute' => 'dasbor.admin-fakultas.peminjaman', 'modul' => 'M4 (Persetujuan Peminjaman Ruang)'],
            ['kunci' => 'master-data', 'label' => 'Master Data (Hanya Lihat)', 'ikon' => 'database', 'rute' => 'dasbor.super-admin.master-data', 'gate' => 'lihat-master-data', 'modul' => 'M2 (Master Data Fakultas)'],
        ],
    ],
    [
        'grup' => 'Publikasi & Laporan',
        'item' => [
            ['kunci' => 'prestasi', 'label' => 'Prestasi', 'ikon' => 'prestasi', 'rute' => 'dasbor.admin-fakultas.prestasi', 'modul' => 'M6 (Verifikasi Prestasi Mahasiswa)'],
            ['kunci' => 'pengumuman', 'label' => 'Pengumuman', 'ikon' => 'konten', 'rute' => 'dasbor.pengumuman.index', 'modul' => 'M7 (Pengumuman & Siaran Informasi Fakultas)'],
            ['kunci' => 'periode-akademik', 'label' => 'Periode Akademik', 'ikon' => 'kalender', 'rute' => 'dasbor.admin-fakultas.periode-akademik', 'gate' => 'lihat-periode-akademik', 'modul' => 'M5 (Pengaturan & Buka Tutup Periode Akademik)'],
            ['kunci' => 'laporan', 'label' => 'Laporan dan Ekspor', 'ikon' => 'grafik', 'rute' => 'dasbor.admin-fakultas.laporan', 'modul' => 'M5 (Laporan & Ekspor Data Administrasi)'],
            ['kunci' => 'notifikasi', 'label' => 'Notifikasi', 'ikon' => 'lonceng', 'rute' => 'notifikasi'],
        ],
    ],
];

$menuDekan = [
    [
        'grup' => 'Kebijakan & Otorisasi Dekan',
        'item' => [
            ['kunci' => 'dasbor', 'label' => 'Dasbor Ringkasan', 'ikon' => 'dasbor', 'rute' => 'dasbor'],
            ['kunci' => 'persetujuan', 'label' => 'Persetujuan', 'ikon' => 'stempel', 'rute' => 'dasbor.dekan.persetujuan', 'modul' => 'M3 (Otorisasi & Pengesahan SK Dekan)'],
            ['kunci' => 'dokumen-terbit', 'label' => 'Dokumen Terbit', 'ikon' => 'dokumen', 'rute' => 'dasbor.dekan.dokumen-terbit', 'modul' => 'M3 (Arsip Dokumen Terbit Dekanat)'],
            ['kunci' => 'jabatan-dosen', 'label' => 'Jabatan Dosen', 'ikon' => 'tugas', 'rute' => 'dasbor.dekan.jabatan-dosen', 'gate' => 'kelola-jabatan-dosen', 'modul' => 'M2 (Kelola Jabatan Dosen)'],
            [
                'kunci' => 'master-data',
                'label' => 'Master Data',
                'ikon' => 'database',
                'rute' => 'dasbor.super-admin.master-data',
                'gate' => 'lihat-master-data',
                'modul' => 'M2 (Master Data Fakultas)',
                'sub_items' => [
                    ['kunci' => 'master-prodi', 'label' => 'Program Studi', 'rute' => 'dasbor.super-admin.master-data.prodi', 'gate' => 'lihat-master-data'],
                    ['kunci' => 'master-ruangan', 'label' => 'Ruangan & Laboratorium', 'rute' => 'dasbor.super-admin.master-data.ruangan', 'gate' => 'lihat-master-data'],
                    ['kunci' => 'master-kategori', 'label' => 'Kategori Inventaris', 'rute' => 'dasbor.super-admin.master-data.kategori', 'gate' => 'lihat-master-data'],
                    ['kunci' => 'master-inventaris', 'label' => 'Inventaris Barang', 'rute' => 'dasbor.super-admin.master-data.inventaris', 'gate' => 'lihat-master-data'],
                    ['kunci' => 'master-ormawa', 'label' => 'Organisasi Mahasiswa (Ormawa)', 'rute' => 'dasbor.super-admin.master-data.ormawa', 'gate' => 'lihat-master-data'],
                    ['kunci' => 'master-tagihan', 'label' => 'Tagihan (Praktikum & Skripsi)', 'rute' => 'dasbor.super-admin.master-data.tagihan', 'gate' => 'lihat-master-data'],
                ],
            ],
            ['kunci' => 'periode-akademik', 'label' => 'Periode Akademik', 'ikon' => 'kalender', 'rute' => 'dasbor.dekan.periode-akademik', 'modul' => 'M5 (Pengaturan & Buka Tutup Periode Akademik)'],
            ['kunci' => 'cuti-akademik', 'label' => 'Cuti Akademik', 'ikon' => 'kalender', 'rute' => 'dasbor.cuti-akademik', 'gate' => 'lihat-cuti-akademik', 'modul' => 'Pencatatan Cuti & Aktif Akademik Kembali'],
            ['kunci' => 'tagihan', 'label' => 'Tagihan', 'ikon' => 'keuangan', 'rute' => 'dasbor.tagihan.index', 'gate' => 'lihat-rekap-tagihan', 'modul' => 'Rekap & Pengawasan Tagihan Fakultas'],
            ['kunci' => 'laporan', 'label' => 'Laporan', 'ikon' => 'grafik', 'rute' => 'dasbor.dekan.laporan', 'modul' => 'M5 (Laporan Eksekutif Dekanat)'],
            ['kunci' => 'audit-log', 'label' => 'Audit Log (Hanya Lihat)', 'ikon' => 'audit', 'rute' => 'dasbor.dekan.audit-log', 'gate' => 'lihat-audit-log', 'modul' => 'M2 (Audit Trail Dekanat)'],
        ],
    ],
    [
        'grup' => 'Akun & Preferensi',
        'item' => [
            ['kunci' => 'pengumuman', 'label' => 'Pengumuman', 'ikon' => 'konten', 'rute' => 'dasbor.pengumuman.index', 'modul' => 'M7 (Pengumuman & Siaran Informasi Fakultas)'],
            ['kunci' => 'notifikasi', 'label' => 'Notifikasi', 'ikon' => 'lonceng', 'rute' => 'notifikasi'],
            ['kunci' => 'pengalih-peran', 'label' => 'Pengalih Peran', 'ikon' => 'pengalih', 'rute' => '#pengalih-peran', 'aksi' => 'pengalih-peran'],
        ],
    ],
];

$menuWakilDekan = [
    [
        'grup' => 'Pimpinan Akademik & Kemahasiswaan',
        'item' => [
            ['kunci' => 'dasbor', 'label' => 'Dasbor Ringkasan', 'ikon' => 'dasbor', 'rute' => 'dasbor'],
            ['kunci' => 'persetujuan', 'label' => 'Persetujuan', 'ikon' => 'stempel', 'rute' => 'dasbor.wakil-dekan.persetujuan', 'modul' => 'M3 (Pengesahan Wakil Dekan)'],
            ['kunci' => 'dokumen-terbit', 'label' => 'Dokumen Terbit', 'ikon' => 'dokumen', 'rute' => 'dasbor.wakil-dekan.dokumen-terbit', 'modul' => 'M3 (Arsip Dokumen Terbit)'],
            ['kunci' => 'jabatan-dosen', 'label' => 'Jabatan Dosen (Hanya Lihat)', 'ikon' => 'tugas', 'rute' => 'dasbor.wakil-dekan.jabatan-dosen', 'gate' => 'lihat-jabatan-dosen', 'modul' => 'M2 (Pemantauan Jabatan Dosen)'],
            ['kunci' => 'master-data', 'label' => 'Master Data (Hanya Lihat)', 'ikon' => 'database', 'rute' => 'dasbor.super-admin.master-data', 'gate' => 'lihat-master-data', 'modul' => 'M2 (Master Data Fakultas)'],
            ['kunci' => 'periode-akademik', 'label' => 'Periode Akademik (hanya lihat)', 'ikon' => 'kalender', 'rute' => 'dasbor.wakil-dekan.periode-akademik', 'modul' => 'M5 (Pemantauan Periode Akademik Aktif)'],
            ['kunci' => 'cuti-akademik', 'label' => 'Cuti Akademik (Hanya Lihat)', 'ikon' => 'kalender', 'rute' => 'dasbor.cuti-akademik', 'gate' => 'lihat-cuti-akademik', 'modul' => 'Pemantauan Cuti & Aktif Akademik Kembali'],
            ['kunci' => 'tagihan', 'label' => 'Tagihan', 'ikon' => 'keuangan', 'rute' => 'dasbor.tagihan.index', 'gate' => 'lihat-rekap-tagihan', 'modul' => 'Rekap & Pengawasan Tagihan Fakultas'],
            ['kunci' => 'laporan', 'label' => 'Laporan', 'ikon' => 'grafik', 'rute' => 'dasbor.wakil-dekan.laporan', 'modul' => 'M5 (Laporan Layanan Akademik & Kemahasiswaan)'],
        ],
    ],
    [
        'grup' => 'Akun & Preferensi',
        'item' => [
            ['kunci' => 'pengumuman', 'label' => 'Pengumuman', 'ikon' => 'konten', 'rute' => 'dasbor.pengumuman.index', 'modul' => 'M7 (Pengumuman & Siaran Informasi Fakultas)'],
            ['kunci' => 'notifikasi', 'label' => 'Notifikasi', 'ikon' => 'lonceng', 'rute' => 'notifikasi'],
            ['kunci' => 'pengalih-peran', 'label' => 'Pengalih Peran', 'ikon' => 'pengalih', 'rute' => '#pengalih-peran', 'aksi' => 'pengalih-peran'],
        ],
    ],
];

// Super Admin: seluruh menu Admin Fakultas (tanpa Master Data Hanya Lihat karena memiliki CRUD Master Data)
$menuSuperAdmin = [
    [
        'grup' => 'Operasional Fakultas',
        'item' => [
            ['kunci' => 'dasbor', 'label' => 'Dasbor', 'ikon' => 'dasbor', 'rute' => 'dasbor'],
            ['kunci' => 'antrean-verifikasi', 'label' => 'Antrean Verifikasi', 'ikon' => 'verifikasi', 'rute' => 'dasbor.admin-fakultas.antrean', 'modul' => 'M3 (Verifikasi Berkas Masuk)'],
            ['kunci' => 'dokumen-terbit', 'label' => 'Dokumen Terbit', 'ikon' => 'dokumen', 'rute' => 'dasbor.admin-fakultas.dokumen-terbit', 'modul' => 'M3 (Penerbitan Dokumen QR)'],
            ['kunci' => 'cuti-akademik', 'label' => 'Cuti Akademik', 'ikon' => 'kalender', 'rute' => 'dasbor.cuti-akademik', 'gate' => 'lihat-cuti-akademik', 'modul' => 'Pencatatan Cuti & Aktif Akademik Kembali'],
            ['kunci' => 'pembayaran', 'label' => 'Pembayaran', 'ikon' => 'keuangan', 'rute' => 'dasbor.admin-fakultas.pembayaran', 'modul' => 'M3 (Pencatatan Pembayaran)'],
            ['kunci' => 'tagihan', 'label' => 'Tagihan', 'ikon' => 'keuangan', 'rute' => 'dasbor.tagihan.index', 'gate' => 'lihat-rekap-tagihan', 'modul' => 'Tagihan Praktikum & Skripsi'],
        ],
    ],
    [
        'grup' => 'Sarana & Prasarana',
        'item' => [
            ['kunci' => 'inventaris', 'label' => 'Inventaris', 'ikon' => 'inventaris', 'rute' => 'dasbor.super-admin.master-data.inventaris', 'modul' => 'M4 (Inventaris Sarana & Prasarana)'],
            ['kunci' => 'ruangan', 'label' => 'Ruangan', 'ikon' => 'ruangan', 'rute' => 'dasbor.super-admin.master-data.ruangan', 'modul' => 'M4 (Jadwal Penggunaan Ruangan & Lab)'],
            ['kunci' => 'peminjaman', 'label' => 'Peminjaman', 'ikon' => 'kalender', 'rute' => 'dasbor.admin-fakultas.peminjaman', 'modul' => 'M4 (Persetujuan Peminjaman Ruang)'],
        ],
    ],
    [
        'grup' => 'Publikasi & Laporan',
        'item' => [
            ['kunci' => 'prestasi', 'label' => 'Prestasi', 'ikon' => 'prestasi', 'rute' => 'dasbor.admin-fakultas.prestasi', 'modul' => 'M6 (Verifikasi Prestasi Mahasiswa)'],
            ['kunci' => 'pengumuman', 'label' => 'Pengumuman', 'ikon' => 'konten', 'rute' => 'dasbor.pengumuman.index', 'modul' => 'M7 (Pengumuman & Siaran Informasi Fakultas)'],
            ['kunci' => 'laporan', 'label' => 'Laporan dan Ekspor', 'ikon' => 'grafik', 'rute' => 'dasbor.admin-fakultas.laporan', 'modul' => 'M5 (Laporan & Ekspor Data Administrasi)'],
            ['kunci' => 'notifikasi', 'label' => 'Notifikasi', 'ikon' => 'lonceng', 'rute' => 'notifikasi'],
        ],
    ],
    [
        'grup' => 'Administrasi Sistem & Akses Super Admin',
        'item' => [
            ['kunci' => 'verifikasi-akun', 'label' => 'Verifikasi Akun', 'ikon' => 'verifikasi-pengguna', 'rute' => 'dasbor.super-admin.verifikasi-akun', 'gate' => 'verifikasi-akun', 'modul' => 'M2 (Verifikasi Akun Mahasiswa & Dosen Baru)'],
            ['kunci' => 'kelola-akun', 'label' => 'Kelola Akun', 'ikon' => 'peran', 'rute' => 'dasbor.super-admin.kelola-akun', 'gate' => 'kelola-akun', 'modul' => 'M2 (Kelola Akun, Status & Perpanjangan)'],
            ['kunci' => 'perubahan-data', 'label' => 'Perubahan Data', 'ikon' => 'verifikasi-pengguna', 'rute' => 'dasbor.perubahan-data', 'gate' => 'lihat-antrean-perubahan-data', 'modul' => 'M2 (Persetujuan Perubahan Data Identitas)'],
            ['kunci' => 'periode-akademik', 'label' => 'Periode Akademik', 'ikon' => 'kalender', 'rute' => 'dasbor.super-admin.periode-akademik', 'gate' => 'lihat-periode-akademik', 'modul' => 'M5 (Pengaturan & Buka Tutup Periode Akademik)'],
            ['kunci' => 'jabatan-dosen', 'label' => 'Jabatan Dosen', 'ikon' => 'tugas', 'rute' => 'dasbor.super-admin.jabatan-dosen', 'gate' => 'kelola-jabatan-dosen', 'modul' => 'M2 (Manajemen Jabatan Dosen Per Prodi)'],
            [
                'kunci' => 'master-data',
                'label' => 'Master Data',
                'ikon' => 'database',
                'rute' => 'dasbor.super-admin.master-data',
                'gate' => 'lihat-master-data',
                'modul' => 'M2 (Master Data Fakultas Rekayasa Sistem)',
                'sub_items' => [
                    ['kunci' => 'master-prodi', 'label' => 'Program Studi', 'rute' => 'dasbor.super-admin.master-data.prodi', 'gate' => 'lihat-master-data'],
                    ['kunci' => 'master-ruangan', 'label' => 'Ruangan & Laboratorium', 'rute' => 'dasbor.super-admin.master-data.ruangan', 'gate' => 'lihat-master-data'],
                    ['kunci' => 'master-kategori', 'label' => 'Kategori Inventaris', 'rute' => 'dasbor.super-admin.master-data.kategori', 'gate' => 'lihat-master-data'],
                    ['kunci' => 'master-inventaris', 'label' => 'Inventaris Barang', 'rute' => 'dasbor.super-admin.master-data.inventaris', 'gate' => 'lihat-master-data'],
                    ['kunci' => 'master-ormawa', 'label' => 'Organisasi Mahasiswa (Ormawa)', 'rute' => 'dasbor.super-admin.master-data.ormawa', 'gate' => 'lihat-master-data'],
                    ['kunci' => 'master-tagihan', 'label' => 'Tagihan (Praktikum & Skripsi)', 'rute' => 'dasbor.super-admin.master-data.tagihan', 'gate' => 'lihat-master-data'],
                ],
            ],
            ['kunci' => 'pengaturan-sistem', 'label' => 'Pengaturan Sistem', 'ikon' => 'pengaturan', 'rute' => 'dasbor.super-admin.pengaturan-sistem', 'gate' => 'akses-super-admin', 'modul' => 'M7 (Konfigurasi Global Sistem FRS UTS)'],
            ['kunci' => 'audit-log', 'label' => 'Audit Log', 'ikon' => 'audit', 'rute' => 'dasbor.super-admin.audit-log', 'gate' => 'lihat-audit-log', 'modul' => 'M2 (Pencatatan Audit Trail Log Aktivitas)'],
        ],
    ],
];

return [
    /*
    |--------------------------------------------------------------------------
    | Navigasi Publik (Navbar Utama)
    |--------------------------------------------------------------------------
    */
    'publik' => [
        ['label' => 'Beranda', 'route' => 'beranda', 'active_pattern' => 'beranda'],
        ['label' => 'Tentang', 'route' => 'tentang', 'active_pattern' => 'tentang*'],
        ['label' => 'Layanan', 'route' => 'layanan', 'active_pattern' => 'layanan*'],
        ['label' => 'Kalender', 'route' => 'kalender-akademik', 'active_pattern' => 'kalender-akademik*'],
        ['label' => 'Pinjam Ruangan', 'route' => 'peminjaman-ruangan', 'active_pattern' => 'peminjaman-ruangan*'],
        ['label' => 'Kontak', 'route' => 'kontak', 'active_pattern' => 'kontak*'],
        ['label' => 'Verifikasi Dokumen', 'label_ringkas' => 'Verifikasi', 'route' => 'verifikasi', 'active_pattern' => 'verifikasi*'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Navigasi Dasbor Berdasarkan 6 Peran Utama (Satu Sumber untuk Seluruh Aplikasi)
    |--------------------------------------------------------------------------
    */
    'mahasiswa' => $menuMahasiswa,
    'dosen' => $menuDosen,
    'admin_fakultas' => $menuAdminFakultas,
    'admin-fakultas' => $menuAdminFakultas,
    'dekan' => $menuDekan,
    'wakil_dekan' => $menuWakilDekan,
    'wakil-dekan' => $menuWakilDekan,
    'super_admin' => $menuSuperAdmin,
    'super-admin' => $menuSuperAdmin,
];
