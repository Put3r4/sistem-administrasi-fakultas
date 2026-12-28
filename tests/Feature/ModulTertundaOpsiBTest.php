<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Models\Berkas;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\Peran;
use App\Models\PeriodeAkademik;
use App\Models\PersyaratanLayanan;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ModulTertundaOpsiBTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $dekan;

    protected User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Notification::fake();

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);

        PeriodeAkademik::factory()->aktif()->create([
            'nama' => 'Ganjil 2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'ganjil',
        ]);

        // Akun Super Admin
        $peranSuperAdmin = Peran::where('kode', 'super_admin')->first();
        $this->superAdmin = User::create([
            'nama' => 'Super Admin FRS',
            'email' => 'superadmin@frs.test',
            'password' => bcrypt('FrsDemo#2026'),
            'status_akun' => 'aktif',
        ]);
        $this->superAdmin->perans()->attach($peranSuperAdmin);

        // Akun Admin Fakultas
        $peranAdmin = Peran::where('kode', 'admin_fakultas')->first();
        $this->adminFakultas = User::create([
            'nama' => 'Staff Tata Usaha',
            'email' => 'tu@frs.test',
            'password' => bcrypt('FrsDemo#2026'),
            'status_akun' => 'aktif',
        ]);
        $this->adminFakultas->perans()->attach($peranAdmin);

        // Akun Dekan
        $peranDekan = Peran::where('kode', 'dekan')->first();
        $this->dekan = User::create([
            'nama' => 'Dekan FRS',
            'email' => 'dekan@frs.test',
            'password' => bcrypt('FrsDemo#2026'),
            'status_akun' => 'aktif',
        ]);
        $this->dekan->perans()->attach($peranDekan);

        // Akun Mahasiswa
        $peranMhs = Peran::where('kode', 'mahasiswa')->first();
        $this->mahasiswa = User::create([
            'nama' => 'Mahasiswa Penguji',
            'email' => 'mahasiswa@frs.test',
            'password' => bcrypt('FrsDemo#2026'),
            'status_akun' => 'aktif',
        ]);
        $this->mahasiswa->perans()->attach($peranMhs);
    }

    /**
     * Uji Langkah 1: Halaman penampung menggunakan pesan dinamis tanpa teks kadaluwarsa Milestone 1.
     */
    public function test_halaman_penampung_menampilkan_pesan_dinamis_tanpa_teks_milestone_1(): void
    {
        $urls = [
            route('dasbor.admin-fakultas.prestasi'),
            route('dasbor.pengumuman.index'),
            route('dasbor.super-admin.pengaturan-sistem'),
        ];

        foreach ($urls as $url) {
            $resp = $this->actingAs($this->superAdmin)->get($url);
            $resp->assertStatus(200);
            $resp->assertDontSee('Pada Tahap 4 & 5 (Milestone 1)');
            $resp->assertDontSee('TODO-M3');
            if (str_contains($resp->getContent(), 'RILIS-M7')) {
                $resp->assertSee('Milestone 7');
            } else {
                $resp->assertOk();
            }
        }
    }

    /**
     * Uji Langkah 2 & 3: Menu Hak Akses telah dihapus (tidak lagi tersedia sebagai rute terpisah).
     */
    public function test_modul_hak_akses_super_admin_telah_dihapus(): void
    {
        $this->assertFalse(Route::has('dasbor.super-admin.hak-akses'));
        $this->actingAs($this->superAdmin)->get('/dasbor/super-admin/hak-akses')->assertNotFound();
        $this->actingAs($this->mahasiswa)->get('/dasbor/super-admin/hak-akses')->assertNotFound();
    }

    /**
     * Uji Langkah 4: Modul Pencatatan & Verifikasi Pembayaran Admin Fakultas.
     */
    public function test_modul_verifikasi_pembayaran_admin_fakultas_berfungsi(): void
    {
        // 1. Mahasiswa dilarang membuka portal admin pembayaran
        $respMhs = $this->actingAs($this->mahasiswa)->get(route('dasbor.admin-fakultas.pembayaran'));
        $respMhs->assertStatus(403);

        // 2. Buat layanan dan pengajuan remedial uji coba
        $layanan = Layanan::create([
            'kode' => '17_18',
            'slug' => 'remedial',
            'nama' => 'Pendaftaran Ujian Remedial',
            'kelompok' => 'akademik',
            'is_active' => true,
        ]);

        $syaratBayar = PersyaratanLayanan::create([
            'layanan_id' => $layanan->id,
            'kode_slot' => 'remedial_bukti_bayar',
            'nama_persyaratan' => 'Bukti Transfer Remedial Bank Mandiri',
            'is_wajib' => true,
            'urutan' => 1,
        ]);

        $pengajuan = Pengajuan::create([
            'layanan_id' => $layanan->id,
            'user_id' => $this->mahasiswa->id,
            'nomor_tiket' => 'FRS-REM-2026-0001',
            'status' => StatusPengajuan::Diajukan,
            'nominal_pembayaran' => 450000,
            'snapshot_data' => [
                'data_form' => [
                    'total_sks' => 6,
                    'nominal_bayar' => 450000,
                ],
            ],
        ]);

        $berkas = Berkas::factory()->create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratBayar->id,
            'diunggah_oleh' => $this->mahasiswa->id,
            'nama_asli' => 'slip_transfer_remedial.jpg',
            'mime' => 'image/jpeg',
        ]);

        StatusPersyaratanPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratBayar->id,
            'status' => StatusPersyaratan::Menunggu,
        ]);

        // 3. Admin Fakultas membuka antrean pembayaran
        $respAdmin = $this->actingAs($this->adminFakultas)->get(route('dasbor.admin-fakultas.pembayaran'));
        $respAdmin->assertStatus(200);
        $respAdmin->assertSee('Verifikasi Pembayaran');
        $respAdmin->assertSee('FRS-REM-2026-0001');
        $respAdmin->assertSee('Rp 450.000');

        // 4. Verifikasi Lunas
        $respVerif = $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.pembayaran.verifikasi', $pengajuan->id));
        $respVerif->assertStatus(302);
        $respVerif->assertSessionHas('sukses');

        $this->assertDatabaseHas('status_persyaratan_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'status' => StatusPersyaratan::Sesuai->value,
        ]);

        // 5. Uji Tolak Pembayaran
        $respTolak = $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.pembayaran.tolak', $pengajuan->id), [
            'alasan_penolakan' => 'Nominal transfer tidak sesuai dengan tagihan 6 SKS.',
        ]);
        $respTolak->assertStatus(302);

        $this->assertDatabaseHas('status_persyaratan_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'status' => StatusPersyaratan::Ditolak->value,
            'catatan_revisi' => 'Nominal transfer tidak sesuai dengan tagihan 6 SKS.',
        ]);
    }

    /**
     * Uji Langkah 5: Modul Laporan dan Ekspor Data Administrasi.
     */
    public function test_modul_laporan_dan_ekspor_data_berfungsi(): void
    {
        // 1. Mahasiswa dilarang (403)
        $respMhs = $this->actingAs($this->mahasiswa)->get(route('dasbor.admin-fakultas.laporan'));
        $respMhs->assertStatus(403);

        // 2. Admin Fakultas dapat membuka laporan
        $respAdmin = $this->actingAs($this->adminFakultas)->get(route('dasbor.admin-fakultas.laporan'));
        $respAdmin->assertStatus(200);
        $respAdmin->assertSee('Laporan dan Ekspor Data');
        $respAdmin->assertSee('Distribusi Permohonan per Program Studi');

        // 3. Dekan dapat membuka laporan
        $respDekan = $this->actingAs($this->dekan)->get(route('dasbor.dekan.laporan'));
        $respDekan->assertStatus(200);
        $respDekan->assertSee('Laporan dan Ekspor Data');

        // 4. Ekspor Berkas Spreadsheet XLSX
        $respEkspor = $this->actingAs($this->adminFakultas)->get(route('dasbor.laporan.ekspor'));
        $respEkspor->assertStatus(200);
        $respEkspor->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
