<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\JenisRuangan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPrestasi;
use App\Models\AuditLog;
use App\Models\Dokumen;
use App\Models\FasilitasRuangan;
use App\Models\Inventaris;
use App\Models\JabatanDosen;
use App\Models\KategoriInventaris;
use App\Models\Layanan;
use App\Models\PeminjamanRuangan;
use App\Models\Pengajuan;
use App\Models\Peran;
use App\Models\PrestasiMahasiswa;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\Ruangan;
use App\Models\User;
use App\Support\MenuHelper;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RevisiSuperAdminTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $dekan;

    protected User $wadek;

    protected User $dosen1;

    protected User $dosen2;

    protected User $mahasiswa;

    protected Prodi $prodiIf;

    protected Prodi $prodiTe;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);

        $this->prodiIf = Prodi::where('kode', 'IF')->firstOrFail();
        $this->prodiTe = Prodi::where('kode', 'TE')->firstOrFail();

        $this->superAdmin = User::factory()->create(['status_akun' => StatusAkun::Aktif->value, 'diverifikasi_pada' => now()]);
        $this->superAdmin->perans()->attach(Peran::where('kode', PeranKode::SuperAdmin->value)->firstOrFail());

        $this->adminFakultas = User::factory()->create(['status_akun' => StatusAkun::Aktif->value, 'diverifikasi_pada' => now()]);
        $this->adminFakultas->perans()->attach(Peran::where('kode', PeranKode::AdminFakultas->value)->firstOrFail());

        $this->dekan = User::factory()->create(['status_akun' => StatusAkun::Aktif->value, 'diverifikasi_pada' => now()]);
        $this->dekan->perans()->attach(Peran::where('kode', PeranKode::Dekan->value)->firstOrFail());

        $this->wadek = User::factory()->create(['status_akun' => StatusAkun::Aktif->value, 'diverifikasi_pada' => now()]);
        $this->wadek->perans()->attach(Peran::where('kode', PeranKode::WakilDekan->value)->firstOrFail());

        $this->dosen1 = User::factory()->create(['nama' => 'Dr. Andi Dosen', 'status_akun' => StatusAkun::Aktif->value, 'diverifikasi_pada' => now()]);
        $this->dosen1->perans()->attach(Peran::where('kode', PeranKode::Dosen->value)->firstOrFail());
        ProfilDosen::create(['user_id' => $this->dosen1->id, 'prodi_id' => $this->prodiIf->id, 'nidn' => '0801112201']);

        $this->dosen2 = User::factory()->create(['nama' => 'Dr. Budi Dosen', 'status_akun' => StatusAkun::Aktif->value, 'diverifikasi_pada' => now()]);
        $this->dosen2->perans()->attach(Peran::where('kode', PeranKode::Dosen->value)->firstOrFail());
        ProfilDosen::create(['user_id' => $this->dosen2->id, 'prodi_id' => $this->prodiTe->id, 'nidn' => '0801112202']);

        $this->mahasiswa = User::factory()->create(['status_akun' => StatusAkun::Aktif->value, 'diverifikasi_pada' => now()]);
        $this->mahasiswa->perans()->attach(Peran::where('kode', PeranKode::Mahasiswa->value)->firstOrFail());
    }

    public function test_header_beranda_peran_ringkas_dasbor_utama_super_admin_dan_footer(): void
    {
        $respBeranda = $this->actingAs($this->superAdmin)->get('/');
        $respBeranda->assertOk();
        $respBeranda->assertSee('Superadmin');
        $respBeranda->assertSee('Dasbor');
        $respBeranda->assertDontSee('Buka Dasbor');

        // Buat 12 akun menunggu untuk menguji pagination antrean verifikasi dasbor utama Super Admin
        User::factory()->count(12)->create(['status_akun' => StatusAkun::Menunggu->value]);

        $respDasbor = $this->actingAs($this->superAdmin)->get(route('dasbor'));
        $respDasbor->assertOk();
        $respDasbor->assertSee('Jumlah Pengguna');
        $respDasbor->assertSee('Jumlah Pengguna per Peran');
        $respDasbor->assertSee('Antrean Verifikasi');
        $respDasbor->assertSee('Aktivitas Audit Hari Ini');
        $respDasbor->assertDontSee('Pusat Kendali Sistem: Super Admin');
        $respDasbor->assertDontSee('Manajemen global Fakultas Rekayasa Sistem');
        $respDasbor->assertDontSee('Segera Kedaluwarsa');
        $respDasbor->assertSee('Tanggal & Jam (WITA GMT+8)', false);
        $respDasbor->assertSee('Alamat IP');
        $respDasbor->assertSee('WITA (GMT+8)');
        $respDasbor->assertDontSee('Master Data Fakultas');
        $respDasbor->assertDontSee('Hak Akses &amp; Peran', false);
        $respDasbor->assertDontSee('Versi 1.0 (Demo Lokal)');
    }

    public function test_visibilitas_menu_master_data_hanya_lihat_dan_menu_pengumuman(): void
    {
        // Super Admin & Dekan TIDAK punya menu 'Master Data (Hanya Lihat)', namun punya CRUD 'Master Data' & 'Pengumuman'
        foreach (['super_admin', 'dekan'] as $peranKelola) {
            $labelsKelola = collect(MenuHelper::menuUntukPeran($peranKelola))
                ->flatMap(fn ($g) => collect($g['item'])->pluck('label'))
                ->all();
            $this->assertNotContains('Master Data (Hanya Lihat)', $labelsKelola);
            $this->assertContains('Master Data', $labelsKelola);
            $this->assertNotContains('Hak Akses', $labelsKelola);
            $this->assertContains('Pengumuman', $labelsKelola);
        }

        // Admin Fakultas & Wakil Dekan punya 'Master Data (Hanya Lihat)' & 'Pengumuman'
        foreach (['admin_fakultas', 'wakil_dekan'] as $peran) {
            $labels = collect(MenuHelper::menuUntukPeran($peran))
                ->flatMap(fn ($g) => collect($g['item'])->pluck('label'))
                ->all();
            $this->assertContains('Master Data (Hanya Lihat)', $labels);
            $this->assertContains('Pengumuman', $labels);
        }

        // Dosen & Mahasiswa TIDAK punya 'Master Data (Hanya Lihat)' namun tetap punya 'Pengumuman'
        foreach (['dosen', 'mahasiswa'] as $peran) {
            $labels = collect(MenuHelper::menuUntukPeran($peran))
                ->flatMap(fn ($g) => collect($g['item'])->pluck('label'))
                ->all();
            $this->assertNotContains('Master Data (Hanya Lihat)', $labels);
            $this->assertContains('Pengumuman', $labels);
        }
    }

    public function test_pemisahan_inventaris_mandiri_dan_fasilitas_ruangan(): void
    {
        $kategori = KategoriInventaris::firstOrCreate(['nama' => 'Audio & Multimedia']);
        $ruangan = Ruangan::create([
            'nama' => 'Ruang Riset Lanjut',
            'jenis' => JenisRuangan::Laboratorium,
            'aktif' => true,
        ]);

        // Tambah barang inventaris fakultas tanpa ruangan_id; kode dibuat otomatis
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.master-data.inventaris.store'), [
                'nama' => 'Kamera Mirrorless Fakultas',
                'kategori_id' => $kategori->id,
                'total' => 3,
            ])->assertRedirect();

        $inventaris = Inventaris::where('nama', 'Kamera Mirrorless Fakultas')->firstOrFail();
        $this->assertNull($inventaris->ruangan_id);
        $this->assertNotEmpty($inventaris->kode);
        $this->assertStringStartsWith('INV-', $inventaris->kode);

        // Tambah/ubah fasilitas tetap DI DALAM ruangan lewat Ubah Ruangan
        $this->actingAs($this->superAdmin)
            ->put(route('dasbor.super-admin.master-data.ruangan.update', $ruangan), [
                'nama' => 'Ruang Riset Lanjut',
                'jenis' => JenisRuangan::Laboratorium->value,
                'aktif' => 1,
                'kelola_fasilitas' => 1,
                'fasilitas' => [
                    ['nama' => 'Smart TV 65 Inch', 'jumlah' => 1, 'kondisi' => 'Baik', 'keterangan' => 'Terpasang di dinding'],
                    ['nama' => 'Meja Diskusi', 'jumlah' => 4, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 4, Rusak: 0'],
                    ['nama' => 'Spidol', 'jumlah' => 0, 'kondisi' => 'Tidak Ada', 'keterangan' => 'Tidak Ada'],
                ],
            ])->assertRedirect();

        $this->assertSame(3, FasilitasRuangan::where('ruangan_id', $ruangan->id)->count());
        $this->assertSame(0, (int) FasilitasRuangan::where('ruangan_id', $ruangan->id)->where('nama', 'Spidol')->value('jumlah'));
        $this->assertSame('Tidak Ada', FasilitasRuangan::where('ruangan_id', $ruangan->id)->where('nama', 'Spidol')->value('kondisi'));
        // Inventaris fakultas tidak tercampur dengan fasilitas ruangan
        $this->assertDatabaseMissing('inventaris', ['nama' => 'Smart TV 65 Inch']);

        // Saat mahasiswa meminjam ruangan, seluruh fasilitas ruangan otomatis terlampir di snapshot aset_terlampir
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.peminjaman-ruangan.store'), [
                'ruangan_id' => $ruangan->id,
                'tanggal_pinjam' => now()->addDays(2)->format('Y-m-d'),
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
                'keperluan' => 'Seminar Proposal Riset',
                'kategori' => 'pribadi',
            ])->assertRedirect();

        $peminjaman = PeminjamanRuangan::where('ruangan_id', $ruangan->id)->latest('id')->firstOrFail();
        $this->assertIsArray($peminjaman->aset_terlampir);
        $this->assertCount(2, $peminjaman->aset_terlampir);
        $this->assertEqualsCanonicalizing(
            ['Meja Diskusi', 'Smart TV 65 Inch'],
            collect($peminjaman->aset_terlampir)->pluck('nama')->all()
        );
    }

    public function test_kelola_akun_multi_peran_batasan_dekan_kaprodi_dan_switch_role_tombol_vs_dropdown(): void
    {
        // 1. Aturan Dekan maks 1 orang: penetapan dosen1 sebagai Dekan saat dekan sudah ada -> gagal bila tidak mencentang ganti_dekan_lama
        $respBentrokDekan = $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.kelola-akun.peran', $this->dosen1), [
                'peran_kodes' => ['dosen', 'dekan'],
            ]);
        $respBentrokDekan->assertSessionHasErrors('peran_kodes');

        // 2. Tetapkan dosen1 dengan multi-jabatan sekaligus: Pembimbing Akademik + Kaprodi IF + Kepala Lab TE
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.kelola-akun.peran', $this->dosen1), [
                'peran_kodes' => ['dosen'],
                'dosen_prodi_id' => $this->prodiIf->id,
                'is_pembimbing_akademik' => 1,
                'kaprodi_prodi_id' => $this->prodiIf->id,
                'kepala_lab_prodi_id' => $this->prodiTe->id,
                'nama_lab' => 'Lab Sistem Tertanam',
            ])->assertSessionHas('status');

        $this->assertTrue((bool) $this->dosen1->fresh()->profilDosen->is_pembimbing_akademik);
        $this->assertDatabaseHas('jabatan_dosen', [
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisJabatan::Kaprodi->value,
            'prodi_id' => $this->prodiIf->id,
        ]);
        $this->assertDatabaseHas('jabatan_dosen', [
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisJabatan::KepalaLab->value,
            'prodi_id' => $this->prodiTe->id,
        ]);

        // 3. Aturan 1 Kaprodi per Prodi: dosen2 ditolak menjadi Kaprodi IF karena IF sudah ditempati dosen1
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.kelola-akun.peran', $this->dosen2), [
                'peran_kodes' => ['dosen'],
                'dosen_prodi_id' => $this->prodiTe->id,
                'kaprodi_prodi_id' => $this->prodiIf->id,
            ])->assertSessionHasErrors('peran_kodes');

        // 4. >= 3 entri peran pada dosen1 -> topbar menampilkan dropdown tanpa deskripsi header / UI Saja
        $this->actingAs($this->dosen1)
            ->get(route('dasbor'))
            ->assertOk()
            ->assertDontSee('Pengalih Peran & Jabatan')
            ->assertDontSee('Aktif Riil')
            ->assertDontSee('UI Saja');

        // 5. Tepat 2 peran pada dosen2 (Dosen + Wakil Dekan) -> topbar menampilkan tombol langsung "Ganti Akun"
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.kelola-akun.peran', $this->dosen2), [
                'peran_kodes' => ['dosen', 'wakil_dekan'],
                'dosen_prodi_id' => $this->prodiTe->id,
            ])->assertSessionHas('status');

        $this->actingAs($this->dosen2)
            ->get(route('dasbor'))
            ->assertOk()
            ->assertSee('Ganti Akun')
            ->assertDontSee('Hanya mengubah tampilan');
    }

    public function test_jabatan_dosen_waktu_diakhiri_dan_paginasi_riwayat(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            JabatanDosen::create([
                'dosen_id' => $this->dosen1->id,
                'jenis' => JenisJabatan::Sekprodi,
                'prodi_id' => $this->prodiIf->id,
                'mulai' => now()->subMonths($i + 1)->toDateString(),
                'berakhir' => now()->subDays($i)->toDateString(),
                'diakhiri_pada' => now()->subDays($i),
                'diakhiri_oleh' => $this->superAdmin->id,
                'alasan_pengakhiran' => "Rotasi periode {$i}",
                'ditetapkan_oleh' => $this->superAdmin->id,
            ]);
        }

        $resp = $this->actingAs($this->superAdmin)->get(route('dasbor.super-admin.jabatan-dosen'));
        $resp->assertOk();
        $resp->assertSee('4 program studi');
        $resp->assertSee('Waktu Diganti / Diakhiri');
        $resp->assertDontSee('Catatan historis mantan pemegang jabatan struktural');
        $resp->assertSee('page_riwayat=2');
    }

    public function test_dokumen_terbit_admin_fakultas_dapat_dibatalkan(): void
    {
        $dok = Dokumen::factory()->create([
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $this->adminFakultas->id,
        ]);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.dokumen-terbit'))
            ->assertOk()
            ->assertSee('Batalkan');

        $this->actingAs($this->adminFakultas)
            ->post(route('dokumen.batalkan', $dok->id), [
                'alasan_pembatalan' => 'Terdapat kesalahan penulisan NIM pemohon pada lampiran.',
            ])->assertRedirect();

        $this->assertSame(StatusDokumen::Dibatalkan, $dok->fresh()->status);
    }

    public function test_prestasi_bawaan_hanya_tampil_disetujui_sah(): void
    {
        PrestasiMahasiswa::factory()->disetujui()->create([
            'nama_kompetisi' => 'Hackathon Juara Disetujui',
            'prodi_id' => $this->prodiIf->id,
            'user_id' => $this->mahasiswa->id,
        ]);
        PrestasiMahasiswa::factory()->create([
            'nama_kompetisi' => 'Lomba Masih Menunggu',
            'status' => StatusPrestasi::Menunggu,
            'prodi_id' => $this->prodiIf->id,
            'user_id' => $this->mahasiswa->id,
        ]);
        PrestasiMahasiswa::factory()->ditolak()->create([
            'nama_kompetisi' => 'Lomba Sudah Ditolak',
            'prodi_id' => $this->prodiIf->id,
            'user_id' => $this->mahasiswa->id,
        ]);

        // Default (tanpa query status): hanya tampil yang Disetujui Sah
        $respDefault = $this->actingAs($this->superAdmin)->get(route('dasbor.admin-fakultas.prestasi'));
        $respDefault->assertOk();
        $respDefault->assertSee('Hackathon Juara Disetujui');
        $respDefault->assertDontSee('Lomba Masih Menunggu');
        $respDefault->assertDontSee('Lomba Sudah Ditolak');

        // Tab Menunggu Verifikasi
        $this->actingAs($this->superAdmin)
            ->get(route('dasbor.admin-fakultas.prestasi', ['status' => 'menunggu']))
            ->assertOk()
            ->assertSee('Lomba Masih Menunggu')
            ->assertDontSee('Hackathon Juara Disetujui');
    }

    public function test_laporan_periode_akademik_dan_audit_log_paginasi(): void
    {
        $layanan = Layanan::factory()->create();
        Pengajuan::factory()->count(12)->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Selesai,
        ]);

        $respLaporan = $this->actingAs($this->superAdmin)->get(route('dasbor.admin-fakultas.laporan'));
        $respLaporan->assertOk();
        $respLaporan->assertSee('4 program studi');
        $respLaporan->assertDontSee('Tinjauan cepat 10 pengajuan terbaru');
        $respLaporan->assertSee('page=2');

        $respPeriode = $this->actingAs($this->superAdmin)->get(route('dasbor.super-admin.periode-akademik'));
        $respPeriode->assertOk();
        $respPeriode->assertSee('Pengaturan Periode Akademik &amp; Jadwal Layanan', false);
        $respPeriode->assertDontSee('&amp;amp;', false);
        $respPeriode->assertSee('Daftar Periode Akademik');
        $respPeriode->assertDontSee('1. Daftar Periode Akademik');

        for ($i = 1; $i <= 15; $i++) {
            AuditLog::catat('uji_audit_'.$i, 'User', (string) $this->superAdmin->id, [], $this->superAdmin);
        }

        $respAudit = $this->actingAs($this->superAdmin)->get(route('dasbor.super-admin.audit-log'));
        $respAudit->assertOk();
        $respAudit->assertSee('10 baris');
        $respAudit->assertSee('Halaman');
        $respAudit->assertSee('page=2');
    }

    public function test_revisi_antrean_pembayaran_inventaris_sarpras_pengumuman_kelola_akun_dan_tse(): void
    {
        $layananDataPenelitian = Layanan::firstOrCreate(
            ['kode' => '05_data_penelitian'],
            [
                'slug' => 'surat-permohonan-data-penelitian',
                'nama' => 'Surat Permohonan Data Penelitian',
                'kelompok' => 'kemahasiswaan',
                'is_active' => true,
            ]
        );
        Layanan::firstOrCreate(
            ['kode' => '07'],
            [
                'slug' => 'observasi-mata-kuliah',
                'nama' => 'Permohonan Observasi Tugas Mata Kuliah',
                'kelompok' => 'surat',
                'is_active' => true,
            ]
        );
        Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layananDataPenelitian->id,
            'status' => StatusPengajuan::Diajukan,
        ]);

        // 1. Antrean Verifikasi: tanpa 'Administrasi & Verifikasi Terpadu', tanpa kode 05_data_penelitian pada dropdown/tabel
        $respAntrean = $this->actingAs($this->superAdmin)->get(route('dasbor.admin-fakultas.antrean'));
        $respAntrean->assertOk();
        $respAntrean->assertDontSee('Administrasi &amp; Verifikasi Terpadu', false);
        $respAntrean->assertSee('Permohonan Observasi Tugas Mata Kuliah');
        $respAntrean->assertSee('Surat Permohonan Data Penelitian');
        $respAntrean->assertDontSee('05_data_penelitian - Surat Permohonan Data Penelitian');
        $respAntrean->assertDontSee('Kode 05_data_penelitian');

        // 2. Pembayaran: tanpa satuan WITA di Total Dana Masuk + skrip global menjaga posisi scroll
        $respPembayaran = $this->actingAs($this->superAdmin)->get(route('dasbor.admin-fakultas.pembayaran'));
        $respPembayaran->assertOk();
        $respPembayaran->assertDontSee('<span class="text-xs font-semibold text-[#66625C]">WITA</span>', false);
        $respPembayaran->assertSee('FrsPageScroll', false);
        $respPembayaran->assertDontSee('frs_pembayaran_scroll_y');

        // 3. Inventaris: judul tanpa (N) & tanpa deskripsi bawah judul
        $respInventaris = $this->actingAs($this->superAdmin)->get(route('dasbor.super-admin.master-data.inventaris'));
        $respInventaris->assertOk();
        $respInventaris->assertSee('Daftar Inventaris Fakultas');
        $respInventaris->assertDontSee('Daftar Inventaris Fakultas (');
        $respInventaris->assertDontSee('Barang peminjaman mandiri milik fakultas (kamera, proyektor portable');

        // 4. Sarpras Peminjaman: Kalender Ketersediaan tanpa kata Induk
        $respSarpras = $this->actingAs($this->superAdmin)->get(route('dasbor.admin-fakultas.peminjaman'));
        $respSarpras->assertOk();
        $respSarpras->assertSee('Kalender Ketersediaan');
        $respSarpras->assertDontSee('Kalender Ketersediaan Induk');

        // 5. Pengumuman Create: tidak lagi memakai max-w-4xl agar memanfaatkan lebar halaman penuh
        $respPengumumanCreate = $this->actingAs($this->superAdmin)->get(route('dasbor.pengumuman.create'));
        $respPengumumanCreate->assertOk();
        $respPengumumanCreate->assertDontSee('<div class="max-w-4xl space-y-6">', false);

        // 6. Kelola Akun: tanpa 'Manajemen Pengguna Sistem' dan menampilkan panel paginasi
        $respKelolaAkun = $this->actingAs($this->superAdmin)->get(route('dasbor.super-admin.kelola-akun'));
        $respKelolaAkun->assertOk();
        $respKelolaAkun->assertDontSee('Manajemen Pengguna Sistem');
        $respKelolaAkun->assertSee('10 baris');
        $respKelolaAkun->assertSee('Halaman');

        // 7. Pengaturan Sistem: tidak mencantumkan sisa 'Energi'
        $respPengaturan = $this->actingAs($this->superAdmin)->get(route('dasbor.super-admin.pengaturan-sistem'));
        $respPengaturan->assertOk();
        $respPengaturan->assertDontSee('Informatika, Elektro, Mesin, Industri, Energi');

        // 8. Config menu tidak memiliki lencana angka dummy statis (lencana dinamis dari LencanaMenu diizinkan)
        foreach (['super_admin', 'admin_fakultas', 'mahasiswa', 'dosen', 'dekan', 'wakil_dekan'] as $peran) {
            $config = config('menu.'.$peran) ?? config('menu.'.str_replace('_', '-', $peran)) ?? [];
            foreach ($config as $grup) {
                foreach ($grup['item'] ?? [] as $item) {
                    $this->assertArrayNotHasKey('lencana', $item, "Config menu {$peran} tidak boleh punya lencana statis");
                }
            }
        }
    }

    public function test_dasbor_super_admin_menampilkan_antrean_verifikasi_berkas_yang_masuk(): void
    {
        $layanan = Layanan::where('is_active', true)->firstOrFail();
        $pengajuanMasuk = Pengajuan::factory()->create([
            'user_id' => $this->dosen1->id,
            'layanan_id' => $layanan->id,
            'nomor_tiket' => 'FRS-2026-9901',
            'status' => StatusPengajuan::Diajukan,
        ]);
        Pengajuan::factory()->create([
            'user_id' => $this->dosen2->id,
            'layanan_id' => $layanan->id,
            'nomor_tiket' => 'FRS-2026-9902',
            'status' => StatusPengajuan::Draf,
        ]);

        $resp = $this->actingAs($this->superAdmin)->get(route('dasbor'));
        $resp->assertOk()
            ->assertSee('Antrean Berkas Masuk')
            ->assertSee('Antrean Verifikasi Berkas')
            ->assertSee('FRS-2026-9901')
            ->assertSee(route('dasbor.admin-fakultas.antrean.show', $pengajuanMasuk->id), false)
            ->assertDontSee('FRS-2026-9902');
    }
}
