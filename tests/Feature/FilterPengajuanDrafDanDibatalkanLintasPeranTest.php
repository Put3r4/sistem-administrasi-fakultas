<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\JenisRuangan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\StatusRelasi;
use App\Models\DetailPeminjamanInventaris;
use App\Models\Inventaris;
use App\Models\JabatanDosen;
use App\Models\KategoriInventaris;
use App\Models\Layanan;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\RelasiAkademik;
use App\Models\Ruangan;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\User;
use App\Policies\PengajuanPolicy;
use App\Services\LaporanEksporService;
use App\Services\TransisiStatusService;
use App\Services\YudisiumService;
use App\Support\DataDasborNyata;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use ZipArchive;

class FilterPengajuanDrafDanDibatalkanLintasPeranTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $dekan;

    protected User $wakilDekan;

    protected User $dosenPa;

    protected User $dosenKaprodi;

    protected User $dosenKalab;

    protected User $mahasiswa;

    protected Prodi $prodiIf;

    protected Layanan $layanan09;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->prodiIf = Prodi::where('kode', 'IF')->firstOrFail();
        $this->layanan09 = Layanan::where('kode', '09')->firstOrFail();

        $this->superAdmin = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        $this->adminFakultas = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->dekan = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);

        $this->wakilDekan = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->wakilDekan->tetapkanPeran(PeranKode::WakilDekan);

        $this->dosenPa = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->dosenPa->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create(['user_id' => $this->dosenPa->id, 'prodi_id' => $this->prodiIf->id, 'nidn' => '0811110001']);

        $this->dosenKaprodi = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->dosenKaprodi->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create(['user_id' => $this->dosenKaprodi->id, 'prodi_id' => $this->prodiIf->id, 'nidn' => '0811110002']);
        JabatanDosen::create([
            'dosen_id' => $this->dosenKaprodi->id,
            'jenis' => JenisJabatan::Kaprodi,
            'prodi_id' => $this->prodiIf->id,
            'mulai' => now()->subMonth()->toDateString(),
            'ditetapkan_oleh' => $this->superAdmin->id,
        ]);

        $this->dosenKalab = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->dosenKalab->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create(['user_id' => $this->dosenKalab->id, 'prodi_id' => $this->prodiIf->id, 'nidn' => '0811110003']);
        JabatanDosen::create([
            'dosen_id' => $this->dosenKalab->id,
            'jenis' => JenisJabatan::KepalaLab,
            'prodi_id' => $this->prodiIf->id,
            'nama_lab' => 'Lab Komputasi IF',
            'mulai' => now()->subMonth()->toDateString(),
            'ditetapkan_oleh' => $this->superAdmin->id,
        ]);

        $this->mahasiswa = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010555',
            'prodi_id' => $this->prodiIf->id,
            'angkatan' => '2022',
        ]);

        RelasiAkademik::create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'status' => StatusRelasi::Dikonfirmasi,
            'dikonfirmasi_oleh' => $this->dosenPa->id,
            'dikonfirmasi_pada' => now(),
        ]);
    }

    public function test_antrean_verifikasi_tidak_menampilkan_draf_dan_dibatalkan_untuk_semua_peran_verifikator(): void
    {
        $diajukan = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'nomor_tiket' => 'FRS-2026-800001',
            'status' => StatusPengajuan::Diajukan,
        ]);

        $draf = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'nomor_tiket' => 'FRS-2026-800002',
            'status' => StatusPengajuan::Draf,
        ]);

        $dibatalkan = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'nomor_tiket' => 'FRS-2026-800003',
            'status' => StatusPengajuan::Dibatalkan,
        ]);

        $matriks = [
            ['user' => $this->superAdmin, 'route' => 'dasbor.admin-fakultas.antrean'],
            ['user' => $this->adminFakultas, 'route' => 'dasbor.admin-fakultas.antrean'],
            ['user' => $this->dekan, 'route' => 'dasbor.dekan.persetujuan'],
            ['user' => $this->wakilDekan, 'route' => 'dasbor.wakil-dekan.persetujuan'],
        ];

        foreach ($matriks as $kasus) {
            $resp = $this->actingAs($kasus['user'])->get(route($kasus['route']));
            $resp->assertOk();
            $resp->assertSee($diajukan->nomor_tiket);
            $resp->assertDontSee($draf->nomor_tiket);
            $resp->assertDontSee($dibatalkan->nomor_tiket);

            // Sekalipun query status=Dibatalkan atau status=Draf dimasukkan manual di URL, tetap tidak tampil
            $this->actingAs($kasus['user'])
                ->get(route($kasus['route'], ['status' => StatusPengajuan::Dibatalkan->value]))
                ->assertOk()
                ->assertDontSee($dibatalkan->nomor_tiket);

            $this->actingAs($kasus['user'])
                ->get(route($kasus['route'], ['status' => StatusPengajuan::Draf->value]))
                ->assertOk()
                ->assertDontSee($draf->nomor_tiket);
        }
    }

    public function test_akses_langsung_detail_dan_aksi_verifikasi_ditolak_untuk_draf_dan_dibatalkan(): void
    {
        $syarat = PersyaratanLayanan::create([
            'layanan_id' => $this->layanan09->id,
            'kode_slot' => 'ktm_guard_test',
            'nama_persyaratan' => 'KTM Uji Guard',
            'wajib' => true,
            'format_diizinkan' => 'PDF',
            'kelas_berkas' => 'bukti',
            'ukuran_maks_mb' => 2,
            'urutan' => 1,
        ]);

        foreach ([StatusPengajuan::Draf, StatusPengajuan::Dibatalkan] as $statusTerlarang) {
            $pengajuan = Pengajuan::factory()->create([
                'user_id' => $this->mahasiswa->id,
                'layanan_id' => $this->layanan09->id,
                'status' => $statusTerlarang,
            ]);

            foreach ([$this->superAdmin, $this->adminFakultas, $this->dekan, $this->wakilDekan] as $verifikator) {
                $this->actingAs($verifikator)
                    ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
                    ->assertForbidden();
            }

            $this->actingAs($this->superAdmin)
                ->post(route('dasbor.admin-fakultas.antrean.nilai', ['pengajuan' => $pengajuan->id, 'persyaratan' => $syarat->id]), ['status' => 'Sesuai'])
                ->assertForbidden();

            $this->actingAs($this->superAdmin)
                ->post(route('dasbor.admin-fakultas.antrean.revisi', $pengajuan->id), ['alasan_revisi' => 'Perbaiki berkas'])
                ->assertForbidden();

            $this->actingAs($this->superAdmin)
                ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id))
                ->assertForbidden();

            $this->actingAs($this->superAdmin)
                ->post(route('dasbor.admin-fakultas.antrean.tolak', $pengajuan->id), ['alasan_penolakan' => 'Ditolak uji'])
                ->assertForbidden();

            $this->actingAs($this->superAdmin)
                ->post(route('dasbor.admin-fakultas.antrean.catatan', $pengajuan->id), ['catatan' => 'Catatan uji'])
                ->assertForbidden();

            $this->actingAs($this->superAdmin)
                ->post(route('dasbor.admin-fakultas.antrean.lepas-kunci', $pengajuan->id))
                ->assertForbidden();

            $this->actingAs($this->superAdmin)
                ->get(route('dasbor.admin-fakultas.antrean.pratinjau', $pengajuan->id))
                ->assertForbidden();

            $this->actingAs($this->superAdmin)
                ->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan->id))
                ->assertForbidden();

            $this->actingAs($this->superAdmin)
                ->post(route('dasbor.admin-fakultas.antrean.koreksi-semester', $pengajuan->id), [
                    'semester' => '6',
                    'alasan_koreksi' => 'Salah input',
                ])
                ->assertForbidden();

            $this->actingAs($this->superAdmin)
                ->post(route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id), [
                    'persentase_similaritas' => 15,
                    'tanggal_pemeriksaan' => now()->format('Y-m-d'),
                ])
                ->assertForbidden();

            // Pastikan lapisan service juga menolak transisi secara langsung
            $transisi = app(TransisiStatusService::class);
            foreach (['nilaiPersyaratan', 'mintaRevisi', 'tolak', 'tambahCatatanInternal'] as $aksi) {
                $tertangkap = false;
                try {
                    match ($aksi) {
                        'nilaiPersyaratan' => $transisi->nilaiPersyaratan($pengajuan, $syarat, StatusPersyaratan::Sesuai, null, $this->adminFakultas),
                        'mintaRevisi' => $transisi->mintaRevisi($pengajuan, 'Revisi uji', $this->adminFakultas),
                        'tolak' => $transisi->tolak($pengajuan, 'Tolak uji', $this->adminFakultas),
                        'tambahCatatanInternal' => $transisi->tambahCatatanInternal($pengajuan, $this->adminFakultas, 'Catatan uji'),
                    };
                } catch (ValidationException) {
                    $tertangkap = true;
                }
                $this->assertTrue($tertangkap, "TransisiStatusService::{$aksi} harus menolak status {$statusTerlarang->value}");
            }
        }
    }

    public function test_pembayaran_admin_tidak_menampilkan_atau_memproses_draf_dan_dibatalkan(): void
    {
        $layananRemedial = Layanan::firstOrCreate(
            ['kode' => '17_18'],
            ['slug' => 'remedial', 'nama' => 'Pendaftaran Ujian Remedial', 'kelompok' => 'akademik', 'is_active' => true]
        );

        $syaratBayar = PersyaratanLayanan::firstOrCreate(
            ['layanan_id' => $layananRemedial->id, 'kode_slot' => 'remedial_bukti_bayar'],
            ['nama_persyaratan' => 'Bukti Pembayaran Remedial', 'wajib' => true, 'urutan' => 1]
        );

        $diajukan = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layananRemedial->id,
            'nomor_tiket' => 'FRS-PAY-0001',
            'status' => StatusPengajuan::Diajukan,
        ]);
        $draf = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layananRemedial->id,
            'nomor_tiket' => 'FRS-PAY-0002',
            'status' => StatusPengajuan::Draf,
        ]);
        $dibatalkan = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layananRemedial->id,
            'nomor_tiket' => 'FRS-PAY-0003',
            'status' => StatusPengajuan::Dibatalkan,
        ]);

        foreach ([$diajukan, $draf, $dibatalkan] as $p) {
            StatusPersyaratanPengajuan::create([
                'pengajuan_id' => $p->id,
                'persyaratan_id' => $syaratBayar->id,
                'status' => StatusPersyaratan::Menunggu,
            ]);
        }

        foreach ([$this->superAdmin, $this->adminFakultas] as $actor) {
            $resp = $this->actingAs($actor)->get(route('dasbor.admin-fakultas.pembayaran'));
            $resp->assertOk();
            $resp->assertSee('FRS-PAY-0001');
            $resp->assertDontSee('FRS-PAY-0002');
            $resp->assertDontSee('FRS-PAY-0003');
            $resp->assertViewHas('menungguCount', 1);

            $this->actingAs($actor)
                ->post(route('dasbor.admin-fakultas.pembayaran.verifikasi', $draf->id))
                ->assertForbidden();

            $this->actingAs($actor)
                ->post(route('dasbor.admin-fakultas.pembayaran.tolak', $dibatalkan->id), [
                    'alasan_penolakan' => 'Bukti tidak valid',
                ])
                ->assertForbidden();
        }
    }

    public function test_laporan_ekspor_dan_dasbor_statistik_mengecualikan_draf_dan_dibatalkan(): void
    {
        $diajukan = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'nomor_tiket' => 'FRS-LAP-0001',
            'status' => StatusPengajuan::Diajukan,
        ]);
        $draf = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'nomor_tiket' => 'FRS-LAP-0002',
            'status' => StatusPengajuan::Draf,
        ]);
        $dibatalkan = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'nomor_tiket' => 'FRS-LAP-0003',
            'status' => StatusPengajuan::Dibatalkan,
        ]);

        // 1. Halaman Laporan (Super Admin, Admin Fakultas, Dekan, Wakil Dekan)
        foreach ([
            ['user' => $this->superAdmin, 'route' => 'dasbor.admin-fakultas.laporan'],
            ['user' => $this->adminFakultas, 'route' => 'dasbor.admin-fakultas.laporan'],
            ['user' => $this->dekan, 'route' => 'dasbor.dekan.laporan'],
            ['user' => $this->wakilDekan, 'route' => 'dasbor.wakil-dekan.laporan'],
        ] as $kasus) {
            $resp = $this->actingAs($kasus['user'])->get(route($kasus['route']));
            $resp->assertOk();
            $resp->assertSee($diajukan->nomor_tiket);
            $resp->assertDontSee($draf->nomor_tiket);
            $resp->assertDontSee($dibatalkan->nomor_tiket);
            $resp->assertViewHas('totalPengajuan', 1);
        }

        // 2. Ekspor Spreadsheet XLSX
        $binary = app(LaporanEksporService::class)->eksporPengajuanXlsx($this->superAdmin);
        $tmpPath = tempnam(sys_get_temp_dir(), 'test_lap_');
        file_put_contents($tmpPath, $binary);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tmpPath) === true);
        $sheetXml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmpPath);

        $this->assertStringContainsString('FRS-LAP-0001', $sheetXml);
        $this->assertStringNotContainsString('FRS-LAP-0002', $sheetXml);
        $this->assertStringNotContainsString('FRS-LAP-0003', $sheetXml);

        // 3. Statistik DataDasborNyata untuk Admin Fakultas & Pimpinan (Dekan/Wadek)
        $dataAdmin = DataDasborNyata::adminFakultas();
        $this->assertSame(1, $dataAdmin['diagram_batang'][0]['jumlah']);

        $dataPimpinan = DataDasborNyata::pimpinan();
        $pengajuanBulanIni = collect($dataPimpinan['statistik'])->firstWhere('judul', 'Pengajuan Bulan Ini');
        $this->assertSame(1, $pengajuanBulanIni['nilai']);

        $statIf = collect($dataPimpinan['statistik_prodi'])->firstWhere('nama', $this->prodiIf->nama);
        $this->assertSame(1, $statIf['pengajuan']);
    }

    public function test_dosen_verifikator_dan_policy_tidak_dapat_mengakses_atau_verifikasi_draf_dan_dibatalkan(): void
    {
        $policy = app(PengajuanPolicy::class);
        $yudisiumService = app(YudisiumService::class);

        foreach ([StatusPengajuan::Draf, StatusPengajuan::Dibatalkan] as $statusTerlarang) {
            $pengajuan = Pengajuan::factory()->create([
                'user_id' => $this->mahasiswa->id,
                'layanan_id' => $this->layanan09->id,
                'status' => $statusTerlarang,
            ]);

            // Pemilik tetap boleh melihat pengajuannya sendiri
            $this->assertTrue($policy->view($this->mahasiswa, $pengajuan));

            // Semua peran selain pemilik tidak boleh melihat, memverifikasi, atau menerbitkan
            foreach ([$this->superAdmin, $this->adminFakultas, $this->dekan, $this->wakilDekan, $this->dosenKaprodi, $this->dosenPa] as $pihakLain) {
                $this->assertFalse($policy->view($pihakLain, $pengajuan));
                $this->assertFalse($policy->verifikasi($pihakLain, $pengajuan));
                $this->assertFalse($policy->terbitkan($pihakLain, $pengajuan));
            }

            // Verifikasi yudisium oleh Dosen PA juga menolak Draf & Dibatalkan
            PendaftaranYudisium::create([
                'pengajuan_id' => $pengajuan->id,
                'dosen_pa_id' => $this->dosenPa->id,
                'status_pa' => 'Menunggu',
            ]);

            $tertangkapPa = false;
            try {
                $yudisiumService->verifikasiForm06($pengajuan, $this->dosenPa, [
                    'syarat_sks_lengkap' => true,
                    'syarat_bebas_tunggakan' => true,
                    'syarat_nilai_lengkap' => true,
                    'syarat_naskah_skripsi' => true,
                    'syarat_rekomendasi_kelulusan' => true,
                ], true);
            } catch (ValidationException) {
                $tertangkapPa = true;
            }
            $this->assertTrue($tertangkapPa);
        }
    }

    public function test_pemohon_mahasiswa_tetap_dapat_melihat_draf_dan_riwayat_dibatalkan_miliknya(): void
    {
        $draf = Pengajuan::factory()->draf()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
        ]);

        $dibatalkan = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'nomor_tiket' => 'FRS-MHS-BATAL-01',
            'status' => StatusPengajuan::Dibatalkan,
        ]);

        $respList = $this->actingAs($this->mahasiswa)->get(route('dasbor.mahasiswa.layanan-saya'));
        $respList->assertOk();
        $respList->assertSee('DRAF');
        $respList->assertSee('Lanjutkan');
        $respList->assertDontSee('FRS-MHS-BATAL-01');

        $respArsip = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.layanan-saya', ['status' => StatusPengajuan::Dibatalkan->value]));
        $respArsip->assertOk();
        $respArsip->assertSee('FRS-MHS-BATAL-01');
        $respArsip->assertSee('Arsip');

        $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.pengajuan.show', $draf->id))
            ->assertOk();

        $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.pengajuan.show', $dibatalkan->id))
            ->assertOk();
    }

    public function test_antrean_sarpras_dan_laboratorium_mengecualikan_peminjaman_dibatalkan_tetapi_pemantauan_tetap_menampilkan(): void
    {
        $ruanganLab = Ruangan::create([
            'nama' => 'Lab Komputasi IF',
            'jenis' => JenisRuangan::Laboratorium,
            'aktif' => true,
        ]);
        $ruanganLab->prodis()->attach($this->prodiIf->id);

        $kategori = KategoriInventaris::create(['nama' => 'Perangkat Lab']);
        $inventaris = Inventaris::create([
            'kode' => 'INV-LAB-01',
            'nama' => 'Oscilloscope Digital',
            'kategori_id' => $kategori->id,
            'ruangan_id' => $ruanganLab->id,
            'total' => 5,
            'tersedia' => 5,
            'aktif' => true,
        ]);

        $ruangAktif = PeminjamanRuangan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'ruangan_id' => $ruanganLab->id,
            'nomor_peminjaman' => 'PRM-AKTIF-001',
            'status' => StatusPeminjamanRuangan::Diajukan,
        ]);
        $ruangBatal = PeminjamanRuangan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'ruangan_id' => $ruanganLab->id,
            'nomor_peminjaman' => 'PRM-BATAL-002',
            'status' => StatusPeminjamanRuangan::Dibatalkan,
        ]);

        $invAktif = PeminjamanInventaris::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nomor_peminjaman' => 'PIN-AKTIF-001',
            'status' => StatusPeminjamanInventaris::Diajukan,
        ]);
        DetailPeminjamanInventaris::create([
            'peminjaman_id' => $invAktif->id,
            'inventaris_id' => $inventaris->id,
            'jumlah_pinjam' => 1,
        ]);

        $invBatal = PeminjamanInventaris::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nomor_peminjaman' => 'PIN-BATAL-002',
            'status' => StatusPeminjamanInventaris::Dibatalkan,
        ]);
        DetailPeminjamanInventaris::create([
            'peminjaman_id' => $invBatal->id,
            'inventaris_id' => $inventaris->id,
            'jumlah_pinjam' => 1,
        ]);

        // 1. Antrean Sarpras (Super Admin & Admin Fakultas): sembunyikan dibatalkan
        foreach ([$this->superAdmin, $this->adminFakultas] as $actor) {
            $respSarpras = $this->actingAs($actor)->get(route('dasbor.admin-fakultas.sarpras'));
            $respSarpras->assertOk();
            $respSarpras->assertSee($ruangAktif->nomor_peminjaman);
            $respSarpras->assertSee($invAktif->nomor_peminjaman);
            $respSarpras->assertDontSee($ruangBatal->nomor_peminjaman);
            $respSarpras->assertDontSee($invBatal->nomor_peminjaman);
        }

        // 2. Antrean Kepala Lab (Dosen): sembunyikan dibatalkan
        $respKalab = $this->actingAs($this->dosenKalab)->get(route('dasbor.dosen.laboratorium'));
        $respKalab->assertOk();
        $respKalab->assertSee($ruangAktif->nomor_peminjaman);
        $respKalab->assertSee($invAktif->nomor_peminjaman);
        $respKalab->assertDontSee($ruangBatal->nomor_peminjaman);
        $respKalab->assertDontSee($invBatal->nomor_peminjaman);

        // 3. Pemantauan & Audit Trail tetap menampilkan riwayat dibatalkan
        $respPemantauan = $this->actingAs($this->superAdmin)->get(route('dasbor.sarpras.pemantauan'));
        $respPemantauan->assertOk();
        $respPemantauan->assertSee($ruangBatal->nomor_peminjaman);
        $respPemantauan->assertSee($invBatal->nomor_peminjaman);
    }
}
