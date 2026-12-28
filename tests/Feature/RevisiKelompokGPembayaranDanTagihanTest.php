<?php

namespace Tests\Feature;

use App\Enums\KategoriNomorSurat;
use App\Enums\KategoriTagihan;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\MasterItemTagihan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\RekeningTagihanProdi;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\TagihanMahasiswa;
use App\Models\User;
use App\Notifications\KwitansiLayananDiterbitkan;
use App\Services\PembayaranLayananService;
use App\Services\PenerbitanService;
use App\Services\PengaturanService;
use App\Services\TagihanService;
use Carbon\Carbon;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class RevisiKelompokGPembayaranDanTagihanTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $dekan;

    protected User $wakilDekan;

    protected User $dosen;

    protected User $mahasiswa1;

    protected User $mahasiswa2;

    protected Prodi $prodiIf;

    protected Prodi $prodiTe;

    protected PeriodeAkademik $periode2025;

    protected PeriodeAkademik $periode2026;

    protected Layanan $layananCuti;

    protected Layanan $layananRemedial;

    protected Layanan $layananYudisium;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Notification::fake();
        app(PengaturanService::class)->clearCache();

        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->prodiIf = Prodi::where('kode', 'IF')->firstOrFail();
        $this->prodiTe = Prodi::where('nama', 'Teknik Elektro')->firstOrFail();

        $this->superAdmin = User::factory()->superAdmin()->create(['nama' => 'Super Admin G']);
        $this->adminFakultas = User::factory()->adminFakultas()->create(['nama' => 'Admin Fakultas G']);
        $this->dekan = User::factory()->create(['nama' => 'Dekan G', 'status_akun' => StatusAkun::Aktif->value]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);
        $this->wakilDekan = User::factory()->create(['nama' => 'Wakil Dekan G', 'status_akun' => StatusAkun::Aktif->value]);
        $this->wakilDekan->tetapkanPeran(PeranKode::WakilDekan);
        $this->dosen = User::factory()->dosen()->create(['nama' => 'Dosen G']);

        $this->mahasiswa1 = $this->buatMahasiswa('231011010', 'Nadia Kusuma', '2023', $this->prodiIf);
        $this->mahasiswa2 = $this->buatMahasiswa('221011020', 'Farhan Mahendra', '2022', $this->prodiTe);

        $this->periode2025 = PeriodeAkademik::query()->updateOrCreate(
            ['nama' => 'Ganjil 2025/2026'],
            [
                'tahun_mulai' => 2025,
                'tahun_selesai' => 2026,
                'semester' => 'ganjil',
                'tanggal_mulai' => '2025-09-01',
                'tanggal_selesai' => '2026-01-31',
                'is_active' => false,
            ]
        );

        PeriodeAkademik::query()->where('is_active', true)->update(['is_active' => false]);

        $this->periode2026 = PeriodeAkademik::query()->updateOrCreate(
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

        $this->layananCuti = Layanan::where('kode', '10')->firstOrFail();
        $this->layananRemedial = Layanan::where('kode', '17_18')->firstOrFail();
        $this->layananYudisium = Layanan::where('kode', '15_16')->firstOrFail();
    }

    protected function tearDown(): void
    {
        app(PengaturanService::class)->clearCache();
        parent::tearDown();
    }

    public function test_g1_pengaturan_terpadu_di_menu_pembayaran_semua_kategori_tolak_aktif_kembali_dan_otorisasi(): void
    {
        // 1. Otorisasi: hanya Admin Fakultas dan Super Admin yang boleh mengakses & mengubah pengaturan pembayaran
        foreach ([$this->mahasiswa1, $this->dosen, $this->dekan, $this->wakilDekan] as $aktorDilarang) {
            $this->actingAs($aktorDilarang)
                ->put(route('dasbor.admin-fakultas.pembayaran.pengaturan.simpan'), [
                    'jenis_pengaturan' => 'yudisium',
                    'nominal' => 600000,
                    'nama_bank' => 'Bank Mandiri',
                    'nomor_rekening' => '161-00-0766375-5',
                    'atas_nama_rekening' => 'FRS UTS',
                ])
                ->assertForbidden();
        }

        // 2. Panel pengaturan tampil langsung di menu Pembayaran (tanpa opsi Aktif Kuliah Kembali)
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.pembayaran', ['sumber' => 'pengaturan']))
            ->assertOk()
            ->assertSee('Biaya &amp; Rekening Pembayaran', false)
            ->assertSee('Cuti Akademik')
            ->assertSee('Yudisium')
            ->assertSee('Ujian Remedial (per SKS)')
            ->assertSee('Tagihan Skripsi')
            ->assertSee('Tagihan Praktikum (per Prodi)');

        // 3. Aktif Kuliah Kembali ditolak server karena tidak dipungut biaya fakultas
        $this->actingAs($this->adminFakultas)
            ->put(route('dasbor.admin-fakultas.pembayaran.pengaturan.simpan'), [
                'jenis_pengaturan' => 'aktif_kembali',
                'nominal' => 500000,
                'nama_bank' => 'Bank Mandiri',
                'nomor_rekening' => '161-00-0766375-5',
                'atas_nama_rekening' => 'FRS UTS',
            ])
            ->assertSessionHasErrors('jenis_pengaturan');

        // 4. Perbarui Cuti, Yudisium, Remedial, Skripsi, dan Praktikum langsung dari menu Pembayaran
        $this->actingAs($this->adminFakultas)
            ->put(route('dasbor.admin-fakultas.pembayaran.pengaturan.simpan'), [
                'jenis_pengaturan' => 'cuti',
                'nominal' => '550.000',
                'nama_bank' => 'Bank Mandiri',
                'nomor_rekening' => '161-00-1111111-1',
                'atas_nama_rekening' => 'Cuti FRS UTS',
            ])
            ->assertRedirect();

        $this->actingAs($this->superAdmin)
            ->put(route('dasbor.admin-fakultas.pembayaran.pengaturan.simpan'), [
                'jenis_pengaturan' => 'yudisium',
                'nominal' => '625.000',
                'nama_bank' => 'Bank Mandiri',
                'nomor_rekening' => '161-00-2222222-2',
                'atas_nama_rekening' => 'Yudisium FRS UTS',
            ])
            ->assertRedirect();

        $this->actingAs($this->adminFakultas)
            ->put(route('dasbor.admin-fakultas.pembayaran.pengaturan.simpan'), [
                'jenis_pengaturan' => 'remedial',
                'nominal' => '85.000',
                'nama_bank' => 'Bank Mandiri',
                'nomor_rekening' => '161-00-0766375-5',
                'atas_nama_rekening' => 'Remedial FRS UTS',
            ])
            ->assertRedirect();

        $this->actingAs($this->superAdmin)
            ->put(route('dasbor.admin-fakultas.pembayaran.pengaturan.simpan'), [
                'jenis_pengaturan' => 'skripsi',
                'nominal' => '525.000',
                'nama_bank' => 'Bank Mandiri',
                'nomor_rekening' => '161-00-3333333-3',
                'atas_nama_rekening' => 'Skripsi FRS UTS',
            ])
            ->assertRedirect();

        $this->actingAs($this->adminFakultas)
            ->put(route('dasbor.admin-fakultas.pembayaran.pengaturan.simpan'), [
                'jenis_pengaturan' => 'praktikum',
                'prodi_id' => $this->prodiIf->id,
                'nama_bank' => 'BRI',
                'nomor_rekening' => '0099-1122-3344',
                'atas_nama_rekening' => 'Lab Informatika FRS',
            ])
            ->assertRedirect();

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.pembayaran.pengaturan.praktikum-item.simpan'), [
                'prodi_id' => $this->prodiIf->id,
                'nama_item' => 'Praktikum Basis Data',
                'nominal_default' => '65.000',
            ])
            ->assertRedirect();

        $pengaturan = app(PengaturanService::class);
        $this->assertSame(550000, $pengaturan->biayaCuti());
        $this->assertSame('161-00-1111111-1', $pengaturan->rekeningCuti()['nomor_rekening']);
        $this->assertSame(625000, $pengaturan->biayaYudisium());
        $this->assertSame('161-00-2222222-2', $pengaturan->rekeningYudisium()['nomor_rekening']);
        $this->assertSame(85000, $pengaturan->biayaRemedialPerSks());
        $this->assertSame(525000, $pengaturan->biayaSkripsiDefault());
        $this->assertSame('161-00-3333333-3', $pengaturan->rekeningFakultas()['nomor_rekening']);

        $rekProdi = RekeningTagihanProdi::where('prodi_id', $this->prodiIf->id)->firstOrFail();
        $this->assertSame('0099-1122-3344', $rekProdi->nomor_rekening);

        $itemPrak = MasterItemTagihan::where('prodi_id', $this->prodiIf->id)->where('nama_item', 'Praktikum Basis Data')->firstOrFail();
        $this->assertSame(65000, $itemPrak->nominal_default);

        // Hapus item praktikum melalui panel terpadu
        $this->actingAs($this->adminFakultas)
            ->delete(route('dasbor.admin-fakultas.pembayaran.pengaturan.praktikum-item.hapus', $itemPrak))
            ->assertRedirect();
        $this->assertDatabaseMissing('master_item_tagihan', ['id' => $itemPrak->id]);

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'ubah_pengaturan_pembayaran',
            'objek_id' => 'yudisium',
        ]);
    }

    public function test_g1_g2_backfill_nominal_historis_dan_imutabilitas_saat_tarif_berubah(): void
    {
        // Buat 2 pengajuan lama tanpa kolom nominal_pembayaran (mensimulasikan data produksi lama sebelum migrasi G2)
        $yudisiumLama = $this->buatPengajuanPembayaran(
            layanan: $this->layananYudisium,
            pemohon: $this->mahasiswa1,
            kodeSlotBayar: 'bukti_bayar_yudisium',
            nomorTiket: 'FRS-OLD-YUD-01',
            statusBayar: StatusPersyaratan::Sesuai,
            dataForm: [],
            nominalKolom: null
        );
        $remedialLama = $this->buatPengajuanPembayaran(
            layanan: $this->layananRemedial,
            pemohon: $this->mahasiswa2,
            kodeSlotBayar: 'remedial_bukti_bayar',
            nomorTiket: 'FRS-OLD-REM-01',
            statusBayar: StatusPersyaratan::Sesuai,
            dataForm: ['total_sks' => 4],
            nominalKolom: null
        );

        // Terbitkan pula 1 Tagihan Skripsi dengan nominal lama Rp 500.000
        $tagihanSkripsiLama = app(TagihanService::class)->buatTagihan([
            'kategori' => KategoriTagihan::Skripsi->value,
            'judul' => 'Skripsi Gelombang Lama',
            'periode_akademik_id' => $this->periode2026->id,
            'angkatan' => ['2022'],
            'prodi' => [
                $this->prodiTe->id => [
                    'prodi_id' => $this->prodiTe->id,
                    'items' => [['nama_item' => 'Pembayaran Skripsi', 'nominal' => 500000]],
                ],
            ],
        ], $this->adminFakultas);
        $tmLama = TagihanMahasiswa::where('tagihan_id', $tagihanSkripsiLama->id)->firstOrFail();

        // Jalankan ulang logika backfill migrasi aditif (idempoten pada kolom existing)
        $migration = require database_path('migrations/2026_12_25_191422_tambah_kwitansi_layanan_dan_bekukan_nominal_pembayaran.php');
        $migration->up();

        $yudisiumLama->refresh();
        $remedialLama->refresh();

        $this->assertSame(500000, $yudisiumLama->nominal_pembayaran);
        $this->assertSame(300000, $remedialLama->nominal_pembayaran);
        $this->assertTrue((bool) ($yudisiumLama->snapshot_data['pembayaran']['tarif_beku'] ?? false));
        $this->assertTrue((bool) ($remedialLama->snapshot_data['pembayaran']['tarif_beku'] ?? false));

        // Sekarang Admin mengubah seluruh tarif ke nilai jauh lebih tinggi
        $this->actingAs($this->adminFakultas)->put(route('dasbor.admin-fakultas.pembayaran.pengaturan.simpan'), [
            'jenis_pengaturan' => 'yudisium',
            'nominal' => 950000,
            'nama_bank' => 'BNI',
            'nomor_rekening' => '999-888-777',
            'atas_nama_rekening' => 'Rekening Baru',
        ]);
        $this->actingAs($this->adminFakultas)->put(route('dasbor.admin-fakultas.pembayaran.pengaturan.simpan'), [
            'jenis_pengaturan' => 'remedial',
            'nominal' => 150000,
            'nama_bank' => 'BNI',
            'nomor_rekening' => '999-888-777',
            'atas_nama_rekening' => 'Rekening Baru',
        ]);
        $this->actingAs($this->adminFakultas)->put(route('dasbor.admin-fakultas.pembayaran.pengaturan.simpan'), [
            'jenis_pengaturan' => 'skripsi',
            'nominal' => 800000,
            'nama_bank' => 'BNI',
            'nomor_rekening' => '999-888-777',
            'atas_nama_rekening' => 'Rekening Baru',
        ]);

        // Pastikan seluruh transaksi & tagihan historis TIDAK BERUBAH sedikit pun
        $pembayaranService = app(PembayaranLayananService::class);
        $this->assertSame(500000, $pembayaranService->nominalPembayaran($yudisiumLama->fresh()));
        $this->assertSame(300000, $pembayaranService->nominalPembayaran($remedialLama->fresh()));
        $this->assertSame(75000, $pembayaranService->tarifPerSksRemedial($remedialLama->fresh()));
        $this->assertSame(500000, $tmLama->fresh()->nominal_total);
        $this->assertSame('161-00-0766375-5', $tmLama->fresh('tagihanProdi')->tagihanProdi->nomor_rekening);
    }

    public function test_g3_info_piutang_dana_belum_dibayar_tampil_akurat_di_menu_pembayaran(): void
    {
        // Layanan: 1 Lunas (750k), 1 Menunggu Yudisium (500k), 1 Ditolak Remedial (300k) -> Piutang Layanan = 800k
        $this->buatPengajuanPembayaran(
            $this->layananCuti,
            $this->mahasiswa1,
            'cuti_bukti_bayar_25',
            'FRS-PIU-CUTI-LUNAS',
            StatusPersyaratan::Sesuai,
            [],
            750000
        );
        $this->buatPengajuanPembayaran(
            $this->layananYudisium,
            $this->mahasiswa1,
            'bukti_bayar_yudisium',
            'FRS-PIU-YUD-WAIT',
            StatusPersyaratan::Menunggu,
            ['nominal_bayar' => 500000],
            500000
        );
        $this->buatPengajuanPembayaran(
            $this->layananRemedial,
            $this->mahasiswa2,
            'remedial_bukti_bayar',
            'FRS-PIU-REM-TOLAK',
            StatusPersyaratan::Ditolak,
            ['total_sks' => 4, 'nominal_bayar' => 300000],
            300000
        );

        // Tagihan: 1 Praktikum Belum Lunas (150k) + 1 Skripsi Belum Lunas (500k) -> Piutang Tagihan = 650k
        $tagihanService = app(TagihanService::class);
        $tagihanService->buatTagihan([
            'kategori' => KategoriTagihan::Praktikum->value,
            'judul' => 'Praktikum Piutang',
            'periode_akademik_id' => $this->periode2026->id,
            'angkatan' => ['2023'],
            'prodi' => [
                $this->prodiIf->id => [
                    'prodi_id' => $this->prodiIf->id,
                    'nama_bank' => 'BRI',
                    'nomor_rekening' => '1122-3344',
                    'atas_nama_rekening' => 'Lab IF',
                    'items' => [['nama_item' => 'Praktikum Piutang', 'nominal' => 150000]],
                ],
            ],
        ], $this->adminFakultas);

        $tagihanService->buatTagihan([
            'kategori' => KategoriTagihan::Skripsi->value,
            'judul' => 'Skripsi Piutang',
            'periode_akademik_id' => $this->periode2026->id,
            'angkatan' => ['2022'],
            'prodi' => [
                $this->prodiTe->id => [
                    'prodi_id' => $this->prodiTe->id,
                    'items' => [['nama_item' => 'Skripsi Piutang', 'nominal' => 500000]],
                ],
            ],
        ], $this->adminFakultas);

        $resp = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.pembayaran'))
            ->assertOk();

        $resp->assertViewHas('nominalLunasTotal', 750000);
        $resp->assertViewHas('piutangLayananNominal', 800000);
        $resp->assertViewHas('piutangTagihanNominal', 650000);
        $resp->assertViewHas('piutangTotal', 1450000);
        $resp->assertViewHas('piutangCount', 4);

        $resp->assertSee('Piutang / Belum Dibayar');
        $resp->assertSee('Rp 1.450.000');
        $resp->assertDontSee('Layanan: Rp 800.000');
        $resp->assertDontSee('Tagihan: Rp 650.000');
    }

    public function test_g4_verifikasi_layanan_terbitkan_kwitansi_qr_otomatis_tampil_di_tagihan_tanpa_ganggu_surat_resmi(): void
    {
        $pengajuanRemedial = $this->buatPengajuanPembayaran(
            $this->layananRemedial,
            $this->mahasiswa1,
            'remedial_bukti_bayar',
            'FRS-KWT-REM-01',
            StatusPersyaratan::Menunggu,
            ['total_sks' => 6, 'nominal_bayar' => 450000],
            450000
        );
        $pengajuanYudisium = $this->buatPengajuanPembayaran(
            $this->layananYudisium,
            $this->mahasiswa1,
            'bukti_bayar_yudisium',
            'FRS-KWT-YUD-01',
            StatusPersyaratan::Menunggu,
            ['nominal_bayar' => 500000],
            500000
        );

        // 1. Verifikasi Lunas Remedial -> terbit Kwitansi REM (Kategori Keuangan) secara otomatis
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.pembayaran.verifikasi', $pengajuanRemedial->id), [
                'nominal_bayar' => 450000,
                'catatan_pembayaran' => 'Transfer Mandiri terkonfirmasi',
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $pengajuanRemedial->refresh()->load('dokumenKwitansi');
        $kwitansiRem = $pengajuanRemedial->dokumenKwitansi;
        $this->assertNotNull($kwitansiRem);
        $this->assertSame(Dokumen::JENIS_KWITANSI_LAYANAN, $kwitansiRem->jenis_dokumen);
        $this->assertSame(KategoriNomorSurat::Keuangan, $kwitansiRem->kategori_nomor);
        $this->assertSame(KodeSurat::REM, $kwitansiRem->kode_surat);
        $this->assertStringStartsWith('0001/UTS/FRS/REM/', $kwitansiRem->nomor_surat);
        Storage::disk('local')->assertExists($kwitansiRem->path_berkas);

        // 2. Kwitansi layanan TIDAK boleh dianggap sebagai surat dinas utama (dokumenSah tetap null)
        $this->assertNull($pengajuanRemedial->dokumenSah);

        // Verifikasi Lunas Yudisium -> nomor urut Keuangan lanjut ke 0002 (YUD)
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.pembayaran.verifikasi', $pengajuanYudisium->id), [
                'nominal_bayar' => 500000,
            ])
            ->assertRedirect();

        $pengajuanYudisium->refresh()->load('dokumenKwitansi');
        $kwitansiYud = $pengajuanYudisium->dokumenKwitansi;
        $this->assertNotNull($kwitansiYud);
        $this->assertSame(KodeSurat::YUD, $kwitansiYud->kode_surat);
        $this->assertStringStartsWith('0002/UTS/FRS/YUD/', $kwitansiYud->nomor_surat);
        $this->assertNull($pengajuanYudisium->dokumenSah);

        Notification::assertSentTo($this->mahasiswa1, KwitansiLayananDiterbitkan::class);

        // 3. Verifikasi QR publik pada token Kwitansi Layanan
        $this->get(route('verifikasi', ['token' => $kwitansiRem->token_qr]))
            ->assertOk()
            ->assertSee('KWITANSI RESMI &amp; SAH', false)
            ->assertSee($kwitansiRem->nomor_surat)
            ->assertSee('450.000');

        // 4. Mahasiswa pemilik dapat mengunduh PDF Kwitansi; mahasiswa lain ditolak (403)
        $respUnduh = $this->actingAs($this->mahasiswa1)
            ->get(route('dokumen.lihat', $kwitansiRem->id))
            ->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) file_get_contents($respUnduh->getFile()->getPathname()));

        $this->actingAs($this->mahasiswa2)
            ->get(route('dokumen.unduh', $kwitansiRem->id))
            ->assertForbidden();

        // 5. Koreksi nominal pembayaran pasca-lunas: ditolak bagi Admin Fakultas (403), hanya diizinkan Super Admin (Opsi B)
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.pembayaran.nominal', $pengajuanRemedial->id), [
                'nominal_bayar' => 525000,
                'alasan_koreksi' => 'Penyesuaian 7 SKS sesuai slip transfer bank',
            ])
            ->assertForbidden();

        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.admin-fakultas.pembayaran.nominal', $pengajuanRemedial->id), [
                'nominal_bayar' => 525000,
                'alasan_koreksi' => 'Penyesuaian 7 SKS sesuai slip transfer bank',
            ])
            ->assertRedirect();

        $kwitansiRem->refresh();
        $pengajuanRemedial->refresh()->load('dokumenKwitansi');
        $kwitansiBaru = $pengajuanRemedial->dokumenKwitansi;

        $this->assertSame(StatusDokumen::Dibatalkan, $kwitansiRem->status);
        $this->assertNotNull($kwitansiBaru);
        $this->assertNotSame($kwitansiRem->id, $kwitansiBaru->id);
        $this->assertSame($kwitansiRem->id, $kwitansiBaru->menggantikan_dokumen_id);
        $this->assertSame(525000, (int) ($kwitansiBaru->penandatangan_snapshot['nominal_total'] ?? 0));

        // 6. Tampil pada menu Tagihan Admin/Dekan (?tab=pembayaran & ?tab=ringkasan), Tagihan Mahasiswa, dan Dokumen Saya (?jenis=kwitansi)
        $this->actingAs($this->dekan)
            ->get(route('dasbor.tagihan.index', ['tab' => 'pembayaran']))
            ->assertOk()
            ->assertSee('FRS-KWT-REM-01')
            ->assertSee($kwitansiBaru->nomor_surat)
            ->assertSee('FRS-KWT-YUD-01')
            ->assertSee($kwitansiYud->nomor_surat);

        $this->actingAs($this->mahasiswa1)
            ->get(route('dasbor.mahasiswa.tagihan.index'))
            ->assertOk()
            ->assertSee('Rekapan Pembayaran &amp; Kwitansi Layanan', false)
            ->assertSee('FRS-KWT-REM-01')
            ->assertSee($kwitansiBaru->nomor_surat)
            ->assertSee('Unduh Kwitansi (PDF)');

        $this->actingAs($this->mahasiswa1)
            ->get(route('dasbor.mahasiswa.dokumen', ['jenis' => 'kwitansi']))
            ->assertOk()
            ->assertSee($kwitansiBaru->nomor_surat);

        // 7. Pembatalan kwitansi layanan setelah SKL terbit TIDAK membatalkan/mengembalikan SKL resmi
        $dokSkl = Dokumen::factory()->create([
            'pengajuan_id' => $pengajuanYudisium->id,
            'jenis_dokumen' => 'Surat Keterangan Lulus',
            'kode_surat' => KodeSurat::SKL,
            'kategori_nomor' => KategoriNomorSurat::Skl,
            'nomor_surat' => '0001/UTS/FRS/SKL/XII/2026',
            'status' => StatusDokumen::Sah,
        ]);
        $pengajuanYudisium->update(['status' => StatusPengajuan::Diterbitkan]);

        app(PenerbitanService::class)->batalkanDokumen($kwitansiYud->fresh(), 'Kesalahan cetak kwitansi yudisium.', $this->adminFakultas);

        $this->assertSame(StatusDokumen::Dibatalkan, $kwitansiYud->fresh()->status);
        $this->assertNull($pengajuanYudisium->fresh()->dokumen_kwitansi_id);
        $this->assertSame(StatusDokumen::Sah, $dokSkl->fresh()->status);
        $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuanYudisium->fresh()->status);
    }

    public function test_g5_ekspor_excel_pembayaran_filter_kategori_periode_tahun_ajaran_rentang_tanggal_dan_status(): void
    {
        // Transaksi 1: Cuti 2025 (Lunas Rp 500.000, tanggal 2025-10-15)
        $cuti2025 = $this->buatPengajuanPembayaran(
            $this->layananCuti,
            $this->mahasiswa1,
            'cuti_bukti_bayar_25',
            'FRS-EXP-CUTI-2025',
            StatusPersyaratan::Menunggu,
            [],
            null,
            $this->periode2025->id,
            Carbon::parse('2025-10-15 10:00:00', 'Asia/Makassar')
        );
        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.pembayaran.verifikasi', $cuti2025->id), [
            'nominal_bayar' => 500000,
        ]);
        // Pastikan created_at tetap pada Oktober 2025
        Pengajuan::where('id', $cuti2025->id)->update(['created_at' => Carbon::parse('2025-10-15 10:00:00', 'Asia/Makassar')->utc()]);

        // Transaksi 2: Remedial 2026 (Lunas Rp 450.000, tanggal 2026-11-10)
        $rem2026 = $this->buatPengajuanPembayaran(
            $this->layananRemedial,
            $this->mahasiswa1,
            'remedial_bukti_bayar',
            'FRS-EXP-REM-2026',
            StatusPersyaratan::Menunggu,
            ['total_sks' => 6, 'nominal_bayar' => 450000],
            450000,
            $this->periode2026->id,
            Carbon::parse('2026-11-10 09:00:00', 'Asia/Makassar')
        );
        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.pembayaran.verifikasi', $rem2026->id), [
            'nominal_bayar' => 450000,
        ]);
        Pengajuan::where('id', $rem2026->id)->update(['created_at' => Carbon::parse('2026-11-10 09:00:00', 'Asia/Makassar')->utc()]);

        // Transaksi 3: Yudisium 2026 (Menunggu / Piutang Rp 500.000, tanggal 2026-11-20)
        $yud2026 = $this->buatPengajuanPembayaran(
            $this->layananYudisium,
            $this->mahasiswa2,
            'bukti_bayar_yudisium',
            'FRS-EXP-YUD-2026',
            StatusPersyaratan::Menunggu,
            ['nominal_bayar' => 500000],
            500000,
            $this->periode2026->id,
            Carbon::parse('2026-11-20 11:00:00', 'Asia/Makassar')
        );
        Pengajuan::where('id', $yud2026->id)->update(['created_at' => Carbon::parse('2026-11-20 11:00:00', 'Asia/Makassar')->utc()]);

        // Transaksi 4: Tagihan Praktikum 2026 (Lunas Rp 150.000) & Skripsi 2026 (Belum Lunas / Piutang Rp 500.000)
        $tagihanService = app(TagihanService::class);
        $tagihanPraktikum = $tagihanService->buatTagihan([
            'kategori' => KategoriTagihan::Praktikum->value,
            'judul' => 'Praktikum Ekspor 2026',
            'periode_akademik_id' => $this->periode2026->id,
            'angkatan' => ['2023'],
            'prodi' => [
                $this->prodiIf->id => [
                    'prodi_id' => $this->prodiIf->id,
                    'nama_bank' => 'BRI',
                    'nomor_rekening' => '1122-3344',
                    'atas_nama_rekening' => 'Lab IF',
                    'items' => [['nama_item' => 'Praktikum AI', 'nominal' => 150000]],
                ],
            ],
        ], $this->adminFakultas);
        $tmPrak = TagihanMahasiswa::where('tagihan_id', $tagihanPraktikum->id)->firstOrFail();
        $tagihanService->kirimPembayaran(
            tm: $tmPrak,
            fileKrs: UploadedFile::fake()->create('krs.pdf', 100, 'application/pdf'),
            fileBukti: UploadedFile::fake()->image('bukti.png'),
            tanggalTransfer: '2026-11-12',
            mahasiswa: $this->mahasiswa1,
        );
        app(PenerbitanService::class)->terbitkanKwitansiTagihan($tmPrak->fresh(), $this->adminFakultas);

        $tagihanService->buatTagihan([
            'kategori' => KategoriTagihan::Skripsi->value,
            'judul' => 'Skripsi Piutang 2026',
            'periode_akademik_id' => $this->periode2026->id,
            'angkatan' => ['2022'],
            'prodi' => [
                $this->prodiTe->id => [
                    'prodi_id' => $this->prodiTe->id,
                    'items' => [['nama_item' => 'Skripsi S1', 'nominal' => 500000]],
                ],
            ],
        ], $this->adminFakultas);

        // A. Ekspor filter Tahun Ajaran 2025/2026 -> hanya memuat Cuti 2025
        $resp2025 = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.pembayaran.ekspor', [
                'scope' => 'semua',
                'tahun_akademik' => '2025/2026',
            ]))
            ->assertOk();
        $sheets2025 = $this->bacaXlsxSheets($resp2025->getContent());
        $this->assertStringContainsString('FRS-EXP-CUTI-2025', $sheets2025['Pembayaran Layanan']);
        $this->assertStringNotContainsString('FRS-EXP-REM-2026', $sheets2025['Pembayaran Layanan']);
        $this->assertStringNotContainsString('Praktikum Ekspor 2026', $sheets2025['Tagihan Praktikum & Skripsi']);

        // B. Ekspor filter Rentang Tanggal (2026-11-01 s.d. 2026-11-15) -> hanya Remedial 2026 (bukan Yudisium 20 Nov / Cuti 2025)
        $respRentang = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.pembayaran.ekspor', [
                'scope' => 'layanan',
                'tanggal_mulai' => '2026-11-01',
                'tanggal_selesai' => '2026-11-15',
            ]))
            ->assertOk();
        $sheetsRentang = $this->bacaXlsxSheets($respRentang->getContent());
        $this->assertStringContainsString('FRS-EXP-REM-2026', $sheetsRentang['Pembayaran Layanan']);
        $this->assertStringContainsString($rem2026->fresh('dokumenKwitansi')->dokumenKwitansi->nomor_surat, $sheetsRentang['Pembayaran Layanan']);
        $this->assertStringNotContainsString('FRS-EXP-YUD-2026', $sheetsRentang['Pembayaran Layanan']);
        $this->assertStringNotContainsString('FRS-EXP-CUTI-2025', $sheetsRentang['Pembayaran Layanan']);

        // C. Ekspor filter kategori Praktikum saja
        $respPrak = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.pembayaran.ekspor', ['scope' => 'praktikum']))
            ->assertOk();
        $sheetsPrak = $this->bacaXlsxSheets($respPrak->getContent());
        $this->assertSame(['Ringkasan Sumber Dana', 'Tagihan Praktikum'], array_keys($sheetsPrak));
        $this->assertStringContainsString('Praktikum Ekspor 2026', $sheetsPrak['Tagihan Praktikum']);
        $this->assertStringNotContainsString('Skripsi Piutang 2026', $sheetsPrak['Tagihan Praktikum']);

        // D. Ekspor filter Status Piutang (diakses oleh Dekan via rute Tagihan Terpadu) -> memuat Yudisium & Skripsi Piutang, tanpa Lunas
        $respPiutang = $this->actingAs($this->dekan)
            ->get(route('dasbor.tagihan.ekspor-pembayaran', [
                'scope' => 'semua',
                'periode_id' => $this->periode2026->id,
                'status' => 'piutang',
            ]))
            ->assertOk();
        $sheetsPiutang = $this->bacaXlsxSheets($respPiutang->getContent());
        $this->assertStringContainsString('Total Piutang / Belum Dibayar (Rp)', $sheetsPiutang['Ringkasan Sumber Dana']);
        $this->assertStringContainsString('<v>1000000</v>', $sheetsPiutang['Ringkasan Sumber Dana']);
        $this->assertStringContainsString('FRS-EXP-YUD-2026', $sheetsPiutang['Pembayaran Layanan']);
        $this->assertStringNotContainsString('FRS-EXP-REM-2026', $sheetsPiutang['Pembayaran Layanan']);
        $this->assertStringContainsString('Skripsi Piutang 2026', $sheetsPiutang['Tagihan Praktikum & Skripsi']);
        $this->assertStringNotContainsString('Praktikum Ekspor 2026', $sheetsPiutang['Tagihan Praktikum & Skripsi']);

        // E. Mahasiswa & Dosen ditolak mengakses ekspor pembayaran terpadu (403)
        $this->actingAs($this->mahasiswa1)->get(route('dasbor.tagihan.ekspor-pembayaran'))->assertForbidden();
        $this->actingAs($this->dosen)->get(route('dasbor.tagihan.ekspor-pembayaran'))->assertForbidden();
    }

    protected function buatMahasiswa(string $nim, string $nama, string $angkatan, Prodi $prodi): User
    {
        $user = User::factory()->mahasiswa()->create([
            'nama' => $nama,
            'status_akun' => StatusAkun::Aktif->value,
        ]);

        ProfilMahasiswa::factory()->create([
            'user_id' => $user->id,
            'prodi_id' => $prodi->id,
            'nim' => $nim,
            'angkatan' => $angkatan,
        ]);

        return $user->load('profilMahasiswa.prodi');
    }

    /**
     * @param  array<string, mixed>  $dataForm
     */
    protected function buatPengajuanPembayaran(
        Layanan $layanan,
        User $pemohon,
        string $kodeSlotBayar,
        string $nomorTiket,
        StatusPersyaratan $statusBayar = StatusPersyaratan::Menunggu,
        array $dataForm = [],
        ?int $nominalKolom = null,
        ?int $periodeId = null,
        ?Carbon $dibuatPada = null,
    ): Pengajuan {
        $syaratBayar = $layanan->persyaratan()->where('kode_slot', $kodeSlotBayar)->firstOrFail();

        $pengajuan = Pengajuan::create([
            'user_id' => $pemohon->id,
            'layanan_id' => $layanan->id,
            'periode_id' => $periodeId ?? $this->periode2026->id,
            'nomor_tiket' => $nomorTiket,
            'status' => StatusPengajuan::Diajukan,
            'nominal_pembayaran' => $nominalKolom,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $pemohon->nama,
                    'nim' => $pemohon->profilMahasiswa?->nim ?? '',
                    'prodi' => $pemohon->profilMahasiswa?->prodi?->nama ?? '',
                ],
                'data_form' => $dataForm,
            ],
        ]);

        if ($dibuatPada !== null) {
            Pengajuan::where('id', $pengajuan->id)->update(['created_at' => $dibuatPada->copy()->utc()]);
            $pengajuan->refresh();
        }

        Berkas::factory()->create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratBayar->id,
            'diunggah_oleh' => $pemohon->id,
            'nama_asli' => 'slip_transfer.jpg',
            'mime' => 'image/jpeg',
            'aktif' => true,
        ]);

        StatusPersyaratanPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratBayar->id,
            'status' => $statusBayar,
        ]);

        return $pengajuan;
    }

    /**
     * @return array<string, string>
     */
    protected function bacaXlsxSheets(string $binary): array
    {
        $temp = tempnam(sys_get_temp_dir(), 'test_g_xlsx_');
        file_put_contents($temp, $binary);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($temp) === true, 'Binary ekspor bukan arsip ZIP/XLSX yang valid.');

        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $wbRelsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        $this->assertIsString($workbookXml);
        $this->assertIsString($wbRelsXml);

        $workbook = simplexml_load_string($workbookXml);
        $wbRels = simplexml_load_string($wbRelsXml);
        $this->assertNotFalse($workbook);
        $this->assertNotFalse($wbRels);

        $targets = [];
        foreach ($wbRels->Relationship as $rel) {
            $targets[(string) $rel['Id']] = 'xl/'.ltrim((string) $rel['Target'], '/');
        }

        $sheets = [];
        foreach ($workbook->sheets->sheet as $sheet) {
            $nama = (string) $sheet['name'];
            $rid = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            $path = $targets[$rid] ?? '';
            $sheets[$nama] = (string) $zip->getFromName($path);
        }

        $zip->close();
        @unlink($temp);

        return $sheets;
    }
}
