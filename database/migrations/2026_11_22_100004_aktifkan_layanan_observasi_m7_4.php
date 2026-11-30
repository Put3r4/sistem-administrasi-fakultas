<?php

use App\Enums\KodeSurat;
use App\Enums\ModePenandatanganan;
use App\Enums\TipeKolom;
use App\Enums\TipeLangkah;
use App\Models\JadwalLayanan;
use App\Models\KolomLayanan;
use App\Models\LangkahLayanan;
use App\Models\Layanan;
use App\Models\PenghitungNomorSurat;
use App\Models\PeriodeAkademik;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Jalankan migrasi: aktifkan Layanan 07 Observasi Tugas Mata Kuliah,
     * daftarkan kolom formulir Mandiri/Kelompok, langkah alur, dan counter nomor OB.
     */
    public function up(): void
    {
        $layanan = Layanan::updateOrCreate(
            ['kode' => '07'],
            [
                'slug' => 'observasi-mata-kuliah',
                'nama' => 'Permohonan Observasi Tugas Mata Kuliah',
                'kelompok' => 'surat',
                'sub_kategori' => 'surat_mahasiswa',
                'deskripsi' => 'Surat izin melakukan observasi, wawancara, atau pengambilan data perorangan maupun kelompok untuk tugas mata kuliah ke instansi/perusahaan.',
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
            ]
        );

        $kolomList = [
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
                'nama_kolom' => 'no_wa',
                'label' => 'Nomor WhatsApp Pemohon',
                'tipe_kolom' => TipeKolom::OtomatisDariAkun,
                'aturan_validasi' => json_encode(['required', 'string', 'max:30']),
                'nilai_pilihan' => null,
                'urutan' => 5,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'jenis_pengajuan',
                'label' => 'Jenis Pengajuan',
                'tipe_kolom' => TipeKolom::Pilihan,
                'aturan_validasi' => json_encode(['required', 'in:Mandiri,Kelompok']),
                'nilai_pilihan' => ['Mandiri', 'Kelompok'],
                'urutan' => 6,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'jumlah_anggota',
                'label' => 'Jumlah Anggota Tim (Total)',
                'tipe_kolom' => TipeKolom::Angka,
                'aturan_validasi' => json_encode(['nullable', 'integer', 'min:2', 'max:6']),
                'nilai_pilihan' => null,
                'urutan' => 7,
                'wajib' => false,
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
                'urutan' => 8,
                'wajib' => false,
                'kondisi_kolom' => 'jenis_pengajuan',
                'kondisi_nilai' => 'Kelompok',
                'kondisi_operator' => '=',
            ],
            [
                'nama_kolom' => 'mata_kuliah',
                'label' => 'Nama Mata Kuliah',
                'tipe_kolom' => TipeKolom::Teks,
                'aturan_validasi' => json_encode(['required', 'string', 'max:150']),
                'nilai_pilihan' => null,
                'urutan' => 9,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'dosen_pengampu_id',
                'label' => 'Dosen Pengampu (Akun)',
                'tipe_kolom' => TipeKolom::PilihDosen,
                'aturan_validasi' => json_encode(['nullable']),
                'nilai_pilihan' => null,
                'urutan' => 10,
                'wajib' => false,
            ],
            [
                'nama_kolom' => 'dosen_pengampu',
                'label' => 'Nama Dosen Pengampu (Manual / Luar Sistem)',
                'tipe_kolom' => TipeKolom::Teks,
                'aturan_validasi' => json_encode(['nullable', 'string', 'max:150']),
                'nilai_pilihan' => null,
                'urutan' => 11,
                'wajib' => false,
            ],
            [
                'nama_kolom' => 'judul_tugas',
                'label' => 'Topik / Judul Tugas Observasi',
                'tipe_kolom' => TipeKolom::Teks,
                'aturan_validasi' => json_encode(['required', 'string', 'max:255']),
                'nilai_pilihan' => null,
                'urutan' => 12,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'nama_instansi',
                'label' => 'Instansi / Perusahaan Tujuan',
                'tipe_kolom' => TipeKolom::Teks,
                'aturan_validasi' => json_encode(['required', 'string', 'max:200']),
                'nilai_pilihan' => null,
                'urutan' => 13,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'alamat_instansi',
                'label' => 'Alamat Lengkap Instansi Tujuan',
                'tipe_kolom' => TipeKolom::AreaTeks,
                'aturan_validasi' => json_encode(['required', 'string', 'max:500']),
                'nilai_pilihan' => null,
                'urutan' => 14,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'tanggal_mulai',
                'label' => 'Tanggal Mulai Observasi',
                'tipe_kolom' => TipeKolom::Tanggal,
                'aturan_validasi' => json_encode(['required', 'date']),
                'nilai_pilihan' => null,
                'urutan' => 15,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'tanggal_selesai',
                'label' => 'Tanggal Selesai Observasi',
                'tipe_kolom' => TipeKolom::Tanggal,
                'aturan_validasi' => json_encode(['required', 'date']),
                'nilai_pilihan' => null,
                'urutan' => 16,
                'wajib' => true,
            ],
            [
                'nama_kolom' => 'data_yang_dihimpun',
                'label' => 'Uraian Data yang Dihimpun',
                'tipe_kolom' => TipeKolom::AreaTeks,
                'aturan_validasi' => json_encode(['required', 'string', 'max:1000']),
                'nilai_pilihan' => null,
                'urutan' => 17,
                'wajib' => true,
            ],
        ];

        foreach ($kolomList as $k) {
            KolomLayanan::updateOrCreate(
                [
                    'layanan_id' => $layanan->id,
                    'nama_kolom' => $k['nama_kolom'],
                ],
                $k
            );
        }

        $langkahList = [
            [
                'nama_langkah' => 'Pengisian Formulir Permohonan Observasi',
                'tipe_langkah' => TipeLangkah::IsiFormulir,
                'peran_pelaku' => 'mahasiswa',
                'urutan' => 1,
                'is_active' => true,
            ],
            [
                'nama_langkah' => 'Verifikasi Berkas & Data Admin FRS',
                'tipe_langkah' => TipeLangkah::VerifikasiAdmin,
                'peran_pelaku' => 'admin_fakultas',
                'urutan' => 2,
                'is_active' => true,
            ],
            [
                'nama_langkah' => 'Penerbitan Surat Izin Observasi',
                'tipe_langkah' => TipeLangkah::PenerbitanDokumen,
                'peran_pelaku' => 'admin_fakultas',
                'urutan' => 3,
                'is_active' => true,
            ],
        ];

        foreach ($langkahList as $l) {
            LangkahLayanan::updateOrCreate(
                [
                    'layanan_id' => $layanan->id,
                    'urutan' => $l['urutan'],
                ],
                $l
            );
        }

        // Pastikan counter penomoran surat OB ada
        $tahun = now()->year;
        PenghitungNomorSurat::firstOrCreate(
            [
                'kode_surat' => 'OB',
                'tahun' => $tahun,
            ],
            [
                'nomor_terakhir' => 0,
            ]
        );

        // Buka jadwal layanan observasi jika periode aktif tersedia
        $periode = PeriodeAkademik::aktif();
        if ($periode) {
            JadwalLayanan::updateOrCreate(
                [
                    'periode_id' => $periode->id,
                    'layanan_id' => $layanan->id,
                ],
                [
                    'tanggal_buka' => '2026-09-01 00:00:00',
                    'tanggal_tutup' => '2027-01-31 23:59:59',
                    'is_active' => true,
                ]
            );
        }
    }

    /**
     * Balikkan migrasi.
     */
    public function down(): void
    {
        $layanan = Layanan::where('kode', '07')->first();
        if ($layanan) {
            $layanan->kolom()->delete();
            $layanan->langkah()->delete();
            $layanan->jadwal()->delete();
            $layanan->update(['is_active' => false]);
        }
    }
};
