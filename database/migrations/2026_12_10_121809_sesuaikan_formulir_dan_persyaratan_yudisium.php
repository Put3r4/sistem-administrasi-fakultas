<?php

use App\Enums\TipeKolom;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Sesuaikan label/urutan berkas yudisium, WA dari akun, dan Turnitin opsional.
     */
    public function up(): void
    {
        $layananId = DB::table('layanan')->where('kode', '15_16')->value('id');
        if (! $layananId) {
            return;
        }

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'no_hp')
            ->update([
                'tipe_kolom' => TipeKolom::OtomatisDariAkun->value,
                'aturan_validasi' => json_encode(['required', 'string', 'max:30']),
                'updated_at' => now(),
            ]);

        $persyaratan = [
            'form_01_bebas_perpus_prodi' => [
                'nama_persyaratan' => 'Bebas Perpustakaan Program Studi',
                'deskripsi' => 'Pindaian surat bebas perpustakaan program studi yang telah disahkan pengelola',
                'wajib' => true,
                'urutan' => 1,
            ],
            'form_02_tanda_terima_buku_prodi' => [
                'nama_persyaratan' => 'Tanda Terima Sumbangan Buku Program Studi',
                'deskripsi' => 'Pindaian tanda terima penyerahan buku sumbangan ke program studi',
                'wajib' => true,
                'urutan' => 2,
            ],
            'bebas_perpus_universitas' => [
                'nama_persyaratan' => 'Surat Keterangan Bebas Perpustakaan Universitas',
                'deskripsi' => 'Pindaian fisik surat bebas pustaka dari UPT Perpustakaan UTS',
                'wajib' => true,
                'urutan' => 3,
            ],
            'bukti_sumbangan_buku_universitas' => [
                'nama_persyaratan' => 'Bukti Sumbangan Buku Perpustakaan Universitas',
                'deskripsi' => 'Pindaian bukti tanda terima sumbangan buku ke perpustakaan universitas',
                'wajib' => true,
                'urutan' => 4,
            ],
            'bukti_upload_repositori' => [
                'nama_persyaratan' => 'Bukti Unggah Mandiri Repositori Perpustakaan UTS',
                'deskripsi' => 'Nonaktif: tidak tercantum pada Daftar Persyaratan Yudisium resmi.',
                'wajib' => true,
                'urutan' => 5,
            ],
            'form_03_bebas_lab_prodi' => [
                'nama_persyaratan' => 'Bebas Laboratorium Program Studi',
                'deskripsi' => 'Pindaian surat bebas alat laboratorium dari Kepala Lab program studi',
                'wajib' => true,
                'urutan' => 6,
            ],
            'form_05_serah_terima_skripsi' => [
                'nama_persyaratan' => 'Serah Terima Berkas Skripsi',
                'deskripsi' => 'Pindaian bukti serah terima berkas naskah skripsi final',
                'wajib' => true,
                'urutan' => 7,
            ],
            'bukti_input_siakad' => [
                'nama_persyaratan' => 'Bukti Penginputan Tugas Akhir di SIAKAD',
                'deskripsi' => 'Tangkapan layar atau bukti penginputan data tugas akhir/skripsi di SIAKAD',
                'wajib' => true,
                'urutan' => 8,
            ],
            'bukti_turnitin' => [
                'nama_persyaratan' => 'Uji Plagiasi Turnitin (Pilih Pengajuan Layanan 13)',
                'deskripsi' => 'Opsional: pilih pengajuan Turnitin (Layanan 13) yang telah terbit dengan hasil lolos uji kemiripan. Tidak perlu mengunggah berkas.',
                'wajib' => false,
                'urutan' => 9,
            ],
            'bukti_loa_publikasi' => [
                'nama_persyaratan' => 'Bukti Publikasi LoA',
                'deskripsi' => 'Letter of Acceptance (LoA) publikasi yang telah disubmit',
                'wajib' => true,
                'urutan' => 10,
            ],
            'ijazah_terakhir_legalisir' => [
                'nama_persyaratan' => 'Ijazah Terakhir Legalisir',
                'deskripsi' => 'Pindaian ijazah pendidikan jenjang terakhir yang telah dilegalisir',
                'wajib' => true,
                'urutan' => 11,
            ],
            'transkrip_nilai_sementara' => [
                'nama_persyaratan' => 'Transkrip Nilai Sementara',
                'deskripsi' => 'Transkrip nilai akademik sementara resmi disahkan pimpinan program studi',
                'wajib' => true,
                'urutan' => 12,
            ],
            'pas_foto_wisuda' => [
                'nama_persyaratan' => 'Pas Foto Wisuda Standar Ijazah',
                'deskripsi' => 'Pas foto formal resmi wisuda latar belakang merah berstandar ijazah',
                'wajib' => true,
                'urutan' => 13,
            ],
            'sertifikat_toefl_kompetensi' => [
                'nama_persyaratan' => 'Sertifikat TOEFL / Public Speaking / Kompetensi',
                'deskripsi' => 'Sertifikat TOEFL, Public Speaking, atau sertifikat kompetensi program studi',
                'wajib' => true,
                'urutan' => 14,
            ],
            'bukti_bayar_yudisium' => [
                'nama_persyaratan' => 'Bukti Struk Bayar Yudisium Rp 500.000',
                'deskripsi' => 'Bukti struk pembayaran yudisium Rp 500.000 yang diverifikasi melalui Pencatatan & Verifikasi Pembayaran Layanan',
                'wajib' => true,
                'urutan' => 15,
            ],
            'surat_lunas_spp_bebas_beasiswa' => [
                'nama_persyaratan' => 'Surat Lunas SPP dan Bebas UPT Beasiswa',
                'deskripsi' => 'Surat keterangan lunas SPP dari Bagian Keuangan UTS dan surat bebas administrasi UPT Beasiswa (khusus mahasiswa berbeasiswa)',
                'wajib' => true,
                'urutan' => 16,
            ],
        ];

        foreach ($persyaratan as $kodeSlot => $data) {
            DB::table('persyaratan_layanan')
                ->where('layanan_id', $layananId)
                ->where('kode_slot', $kodeSlot)
                ->update([
                    'nama_persyaratan' => $data['nama_persyaratan'],
                    'deskripsi' => $data['deskripsi'],
                    'wajib' => $data['wajib'],
                    'urutan' => $data['urutan'],
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $layananId = DB::table('layanan')->where('kode', '15_16')->value('id');
        if (! $layananId) {
            return;
        }

        DB::table('kolom_layanan')
            ->where('layanan_id', $layananId)
            ->where('nama_kolom', 'no_hp')
            ->update([
                'tipe_kolom' => TipeKolom::Teks->value,
                'aturan_validasi' => json_encode(['required', 'string', 'digits_between:1,13']),
                'updated_at' => now(),
            ]);

        DB::table('persyaratan_layanan')
            ->where('layanan_id', $layananId)
            ->where('kode_slot', 'bukti_turnitin')
            ->update([
                'nama_persyaratan' => 'Bukti Turnitin (Pilih Pengajuan Layanan 13)',
                'deskripsi' => 'Pilih salah satu pengajuan Turnitin (Layanan 13) yang telah terbit dengan hasil lolos uji kemiripan. Tidak perlu mengunggah berkas.',
                'wajib' => true,
                'urutan' => 8,
                'updated_at' => now(),
            ]);
    }
};
