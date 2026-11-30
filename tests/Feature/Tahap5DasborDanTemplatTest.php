<?php

namespace Tests\Feature;

use App\Models\Peran;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Tahap5DasborDanTemplatTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $mahasiswa;

    protected User $dosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);

        $peranSuperAdmin = Peran::where('kode', 'super_admin')->first();
        $this->superAdmin = User::create([
            'nama' => 'Super Admin FRS',
            'email' => 'superadmin@frs.test',
            'password' => bcrypt('FrsDemo#2026'),
            'status_akun' => 'aktif',
        ]);
        $this->superAdmin->perans()->attach($peranSuperAdmin);

        $peranMahasiswa = Peran::where('kode', 'mahasiswa')->first();
        $this->mahasiswa = User::create([
            'nama' => 'Ahmad Syahrul Ramadhan',
            'email' => 'ahmad.syahrul@uts.ac.id',
            'password' => bcrypt('FrsDemo#2026'),
            'status_akun' => 'aktif',
        ]);
        $this->mahasiswa->perans()->attach($peranMahasiswa);

        $peranDosen = Peran::where('kode', 'dosen')->first();
        $this->dosen = User::create([
            'nama' => 'Rodianto, S.Kom., M.Kom',
            'email' => 'rodianto@uts.ac.id',
            'password' => bcrypt('FrsDemo#2026'),
            'status_akun' => 'aktif',
        ]);
        $this->dosen->perans()->attach($peranDosen);
    }

    /**
     * Uji /dasbor memilih tampilan Super Admin untuk akun seeder
     */
    public function test_dasbor_menampilkan_tampilan_super_admin_untuk_akun_seeder(): void
    {
        $response = $this->actingAs($this->superAdmin)->get('/dasbor');

        $response->assertStatus(200);
        $response->assertSee('Dasbor Super Admin');
        $response->assertSee('Jumlah Pengguna');
        $response->assertSee('Antrean Verifikasi');
        $response->assertSee('Jumlah Pengguna per Peran');
        $response->assertSee('Aktivitas Audit Hari Ini');
        $response->assertSee('Antrean Verifikasi Pendaftaran Akun');
        $response->assertSee('Audit Log Trail Aktivitas Sistem');
        $response->assertDontSee('Hak Akses &amp; Peran', false);
    }

    /**
     * Uji pembatasan rute /pratinjau/{peran} hanya untuk Super Admin
     */
    public function test_pratinjau_peran_hanya_dapat_diakses_oleh_super_admin(): void
    {
        // 1. Pengguna anonim ditolak (403)
        $responseGuest = $this->get('/pratinjau/mahasiswa');
        $responseGuest->assertStatus(403);

        // 2. Pengguna Mahasiswa ditolak (403)
        $responseMhs = $this->actingAs($this->mahasiswa)->get('/pratinjau/dosen');
        $responseMhs->assertStatus(403);

        // 3. Super Admin diizinkan (200) dan melihat pita peringatan
        $responseSA = $this->actingAs($this->superAdmin)->get('/pratinjau/mahasiswa');
        $responseSA->assertStatus(200);
        $responseSA->assertSee('Mode pratinjau: data contoh');
    }

    /**
     * Uji keenam peran dapat dibuka lewat /pratinjau/{peran} dengan data dan menu berbeda
     */
    public function test_keenam_peran_memiliki_dasbor_lengkap_dan_berbeda_di_pratinjau(): void
    {
        $perans = [
            'mahasiswa' => ['Dasbor Mahasiswa', 'Pengajuan Berjalan', 'Layanan Saya', 'Kalender Periode Aktif'],
            'dosen' => ['Dasbor Dosen', 'Pengajuan Saya', 'Tugas Jabatan', 'Distribusi Tugas Jabatan Struktural'],
            'admin-fakultas' => ['Dasbor Admin Fakultas', 'Menunggu Verifikasi', 'Antrean Verifikasi Berkas', 'Pengajuan Per Layanan Bulan Ini'],
            'dekan' => ['Dasbor Dekan', 'Persetujuan Menunggu', 'Periode Akademik dan Jadwal Layanan', 'Dokumen Diterbitkan Atas Nama Dekan'],
            'wakil-dekan' => ['Dasbor Wakil Dekan', 'Memerlukan otorisasi Dekan', 'Statistik Per Program Studi'],
            'super-admin' => ['Dasbor Super Admin', 'Jumlah Pengguna', 'Antrean Verifikasi Pendaftaran Akun', 'Audit Log Trail'],
        ];

        foreach ($perans as $slug => $kataKunci) {
            $response = $this->actingAs($this->superAdmin)->get("/pratinjau/{$slug}");
            $response->assertStatus(200);
            $response->assertSee('Mode pratinjau: data contoh');

            foreach ($kataKunci as $kata) {
                $response->assertSee($kata);
            }
        }
    }

    /**
     * Uji elemen spesifik Dasbor Mahasiswa (statistik, alert revisi, tabel layanan, grid, kalender, dokumen)
     */
    public function test_dasbor_mahasiswa_memuat_seluruh_fitur_wajib(): void
    {
        $response = $this->actingAs($this->superAdmin)->get('/pratinjau/mahasiswa');

        $response->assertStatus(200);
        $response->assertSee('Pengajuan Berjalan');
        $response->assertSee('Perlu Revisi');
        $response->assertSee('Dokumen Terbit');
        $response->assertSee('Peminjaman Aktif');

        // Banner Alert Perlu Revisi & tombol Unggah Ulang
        $response->assertSee('Perhatian: Berkas Pengajuan Memerlukan Revisi!');
        $response->assertSee('Format surat pengantar instansi tujuan belum mencantumkan stempel basah');
        $response->assertSee('Unggah Ulang Berkas Revisi');

        // Tabel Layanan Saya
        $response->assertSee('Layanan Saya');
        $response->assertSee('FRS-TA-2026-11-0012');

        // Grid Ajukan Layanan dengan batas periode
        $response->assertSee('Katalog Ajukan Layanan Terpadu');
        $response->assertSee('Dibuka s.d. 30/11/2026');
        $response->assertSee('Ditutup (Buka kembali Semester Ganjil)');

        // Mini Kalender & Dokumen Terbaru dengan 3 tombol
        $response->assertSee('Kalender Periode Aktif');
        $response->assertSee('Dokumen Sah Terbaru');
        $response->assertSee('Lihat');
        $response->assertSee('Cetak');
        $response->assertSee('Unduh PDF');
    }

    /**
     * Uji elemen spesifik Dasbor Dosen (statistik, chip jabatan, tabel tugas jabatan dengan setujui/tolak)
     */
    public function test_dasbor_dosen_memuat_chip_jabatan_dan_tabel_tugas_dengan_modal(): void
    {
        $response = $this->actingAs($this->superAdmin)->get('/pratinjau/dosen');

        $response->assertStatus(200);
        $response->assertSee('Pengajuan Saya');
        $response->assertSee('Tugas Jabatan');
        $response->assertSee('Dokumen Dosen');

        // Chip Jabatan
        $response->assertSee('Kaprodi Informatika');
        $response->assertSee('Sekprodi');
        $response->assertSee('Dosen PA');
        $response->assertSee('Pembimbing');
        $response->assertSee('Kepala Lab');

        // Tabel Tugas Jabatan & Modal Aksi
        $response->assertSee('Persetujuan Kelayakan Sidang Yudisium');
        $response->assertSee('Tolak');
        $response->assertSee('Setujui');
        $response->assertSee('Alasan Penolakan / Catatan Perbaikan');
    }

    /**
     * Uji elemen spesifik Dasbor Admin Fakultas (peminjaman terlambat merah, filter antrean, chart CSS, linimasa)
     */
    public function test_dasbor_admin_fakultas_memuat_kartu_merah_chart_css_dan_linimasa(): void
    {
        $response = $this->actingAs($this->superAdmin)->get('/pratinjau/admin-fakultas');

        $response->assertStatus(200);
        $response->assertSee('Menunggu Verifikasi');
        $response->assertSee('Siap Diterbitkan');
        $response->assertSee('Pembayaran Menunggu');
        $response->assertSee('Peminjaman Terlambat');

        // Antrean Verifikasi dengan Filter
        $response->assertSee('Antrean Verifikasi Berkas');
        $response->assertSee('Semua Layanan');
        $response->assertSee('Semua Status');

        // Diagram Batang CSS & Linimasa
        $response->assertSee('Pengajuan Per Layanan Bulan Ini');
        $response->assertSee('Surat Riset Tugas Akhir');
        $response->assertSee('Aktivitas Terbaru');
    }

    /**
     * Uji elemen spesifik Dasbor Dekan & Wakil Dekan (otorisasi, jadwal periode, pembatalan dokumen)
     */
    public function test_dasbor_dekan_dan_wakil_dekan_memiliki_perbedaan_otorisasi(): void
    {
        // 1. Dasbor Dekan: tombol Ubah Periode dan Batalkan aktif
        $respDekan = $this->actingAs($this->superAdmin)->get('/pratinjau/dekan');
        $respDekan->assertStatus(200);
        $respDekan->assertSee('Periode Akademik dan Jadwal Layanan');
        $respDekan->assertSee('Ubah Periode');
        $respDekan->assertSee('Batalkan');
        $respDekan->assertSee('Statistik Per Program Studi');
        $respDekan->assertSee('Teknik Informatika');

        // 2. Dasbor Wakil Dekan: tombol dinonaktifkan dengan keterangan otorisasi Dekan
        $respWadek = $this->actingAs($this->superAdmin)->get('/pratinjau/wakil-dekan');
        $respWadek->assertStatus(200);
        $respWadek->assertSee('Memerlukan otorisasi Dekan');
        $respWadek->assertSee('Merangkap Dosen Pengajar?');
        $respWadek->assertSee('Buka Dasbor Dosen');
    }

    /**
     * Uji keempat templat halaman tampil di /_ui dan rute masing-masing dapat dibuka
     */
    public function test_keempat_templat_halaman_tampil_di_galeri_ui_dan_dapat_diakses(): void
    {
        // 1. Halaman Galeri UI (/_ui) memuat bagian 10 dengan keempat templat
        $respUi = $this->actingAs($this->superAdmin)->get('/_ui');
        $respUi->assertStatus(200);
        $respUi->assertSee('Templat Halaman Standar (Tahap 5: Modul M3 - M7)');
        $respUi->assertSee('Templat Daftar');
        $respUi->assertSee('Templat Detail Pengajuan');
        $respUi->assertSee('Templat Formulir Bertahap');
        $respUi->assertSee('Templat Detail Dokumen Terbit');

        // 2. Rute Templat 1: Daftar
        $respDaftar = $this->actingAs($this->superAdmin)->get(route('ui.templat.daftar'));
        $respDaftar->assertStatus(200);
        $respDaftar->assertSee('Daftar Pengajuan Layanan Administrasi');
        $respDaftar->assertSee('Reset Filter');
        $respDaftar->assertSee('Data Pengajuan Tidak Ditemukan');

        // 3. Rute Templat 2: Detail Pengajuan
        $respDetail = $this->actingAs($this->superAdmin)->get(route('ui.templat.detail-pengajuan'));
        $respDetail->assertStatus(200);
        $respDetail->assertSee('FRS-TA-2026-11-0012');
        $respDetail->assertSee('Status Pengajuan: Memerlukan Revisi Berkas!');
        $respDetail->assertSee('Ringkasan');
        $respDetail->assertSee('Persyaratan Berkas');
        $respDetail->assertSee('Riwayat Versi Berkas');
        $respDetail->assertSee('Linimasa Perjalanan Permohonan');
        $respDetail->assertSee('Dokumen Terbit');

        // 4. Rute Templat 3: Formulir Bertahap
        $respForm = $this->actingAs($this->superAdmin)->get(route('ui.templat.formulir-bertahap'));
        $respForm->assertStatus(200);
        $respForm->assertSee('Formulir Pengajuan Surat Permohonan Penelitian Tugas Akhir');
        $respForm->assertSee('Data Pemohon');
        $respForm->assertSee('Detail Penelitian');
        $respForm->assertSee('Unggah Berkas');
        $respForm->assertSee('Konfirmasi');
        $respForm->assertSee('Simpan Draf');
        $respForm->assertSee('Kirim Permohonan Sekarang');

        // 5. Rute Templat 4: Detail Dokumen Terbit
        $respDok = $this->actingAs($this->superAdmin)->get(route('ui.templat.detail-dokumen'));
        $respDok->assertStatus(200);
        $respDok->assertSee('052/UTS.FRS/SK.K/XI/2026');
        $respDok->assertSee('Uji Halaman QR');
        $respDok->assertSee('Cetak Lembar');
        $respDok->assertSee('Unduh PDF');
        $respDok->assertSee('Batalkan Dokumen');
        $respDok->assertSee('Mietra Anggara, S.T., M.T.');
    }

    /**
     * Uji kepatuhan format bahasa Indonesia, waktu WITA, dan ketiadaan tautan SIAKAD
     */
    public function test_kepatuhan_bahasa_indonesia_dan_larangan_siakad(): void
    {
        $halamans = [
            '/dasbor',
            '/pratinjau/mahasiswa',
            '/pratinjau/dosen',
            '/pratinjau/admin-fakultas',
            '/pratinjau/dekan',
            '/pratinjau/wakil-dekan',
            '/pratinjau/super-admin',
            '/_ui/templat/daftar',
            '/_ui/templat/detail-pengajuan',
            '/_ui/templat/formulir-bertahap',
            '/_ui/templat/detail-dokumen',
        ];

        foreach ($halamans as $url) {
            $response = $this->actingAs($this->superAdmin)->get($url);
            $response->assertStatus(200);
            $response->assertDontSee('siakad.uts.ac.id');
            $response->assertDontSee('Lorem ipsum');
            $response->assertSee('WITA');
        }
    }
}
