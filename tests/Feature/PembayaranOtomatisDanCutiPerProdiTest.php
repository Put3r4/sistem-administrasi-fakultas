<?php

namespace Tests\Feature;

use App\Enums\KategoriNomorSurat;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Models\Berkas;
use App\Models\CutiMahasiswa;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\TagihanMahasiswa;
use App\Models\User;
use App\Notifications\KwitansiLayananDiterbitkan;
use App\Services\CutiMahasiswaService;
use App\Services\PembayaranLayananService;
use App\Services\PengajuanService;
use App\Services\PengaturanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PembayaranOtomatisDanCutiPerProdiTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $dekan;

    protected User $mahasiswaIf;

    protected User $mahasiswaTe;

    protected Prodi $prodiIf;

    protected Prodi $prodiTe;

    protected Prodi $prodiTm;

    protected Layanan $layananCuti;

    protected Layanan $layananRemedial;

    protected Layanan $layananYudisium;

    protected Layanan $layananTurnitin;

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
        $this->prodiTe = Prodi::where('kode', 'TE')->firstOrFail();
        $this->prodiTm = Prodi::where('kode', 'TM')->firstOrFail();

        $this->superAdmin = User::factory()->superAdmin()->create(['nama' => 'Super Admin Otomatis']);
        $this->adminFakultas = User::factory()->adminFakultas()->create(['nama' => 'Admin Fakultas Otomatis']);
        $this->dekan = User::factory()->create(['nama' => 'Dekan Otomatis', 'status_akun' => StatusAkun::Aktif->value]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);

        $this->mahasiswaIf = $this->buatMahasiswa('231011101', 'Alya Rahmawati', '2023', $this->prodiIf);
        $this->mahasiswaTe = $this->buatMahasiswa('231011202', 'Bima Santoso', '2023', $this->prodiTe);

        PeriodeAkademik::query()->updateOrCreate(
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
        $this->layananTurnitin = Layanan::where('kode', '13')->firstOrFail();
    }

    protected function tearDown(): void
    {
        app(PengaturanService::class)->clearCache();
        parent::tearDown();
    }

    public function test_pengaturan_biaya_cuti_per_prodi_satu_rekening_bersama_dan_beku_saat_pengajuan(): void
    {
        // 1. Admin Fakultas mengatur nominal Cuti berbeda per Prodi dengan 1 rekening bersama
        $this->actingAs($this->adminFakultas)
            ->put(route('dasbor.admin-fakultas.pembayaran.pengaturan.simpan'), [
                'jenis_pengaturan' => 'cuti',
                'biaya_cuti_prodi' => [
                    $this->prodiIf->id => '750.000',
                    $this->prodiTe->id => '625.000',
                ],
                'nama_bank' => 'Bank Mandiri',
                'nomor_rekening' => '161-00-8888888-8',
                'atas_nama_rekening' => 'BAUK Universitas Teknologi Sumbawa',
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $pengaturan = app(PengaturanService::class);
        $this->assertSame(750000, $pengaturan->biayaCutiUntukProdi($this->prodiIf->id));
        $this->assertSame(625000, $pengaturan->biayaCutiUntukProdi($this->prodiTe->id));
        $this->assertSame(500000, $pengaturan->biayaCutiUntukProdi($this->prodiTm->id));
        $this->assertSame('161-00-8888888-8', $pengaturan->rekeningCuti()['nomor_rekening']);

        // 2. Formulir mahasiswa IF menampilkan tarif Cuti Prodi IF (Rp 750.000), mahasiswa TE menampilkan Rp 625.000
        $this->actingAs($this->mahasiswaIf)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layananCuti->slug))
            ->assertOk()
            ->assertSee('Rp 750.000')
            ->assertSee('161-00-8888888-8');

        $this->actingAs($this->mahasiswaTe)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layananCuti->slug))
            ->assertOk()
            ->assertSee('Rp 625.000')
            ->assertSee('161-00-8888888-8');

        // 3. Mahasiswa IF mengajukan Cuti Mandiri (Layanan 10) -> nominal dibekukan Rp 750.000 otomatis
        $pengajuanService = app(PengajuanService::class);
        $drafCuti = $pengajuanService->simpanDraf($this->mahasiswaIf, $this->layananCuti, [
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
            'durasi_semester' => '1 Semester',
            'sks_lulus' => 60,
            'ipk' => '3.45',
            'alasan_cuti' => 'Mengurus kebutuhan keluarga',
        ]);

        foreach ($this->layananCuti->persyaratan()->where('wajib', true)->get() as $syarat) {
            Berkas::factory()->create([
                'pengajuan_id' => $drafCuti->id,
                'persyaratan_id' => $syarat->id,
                'diunggah_oleh' => $this->mahasiswaIf->id,
                'aktif' => true,
            ]);
        }

        $diajukan = $pengajuanService->ajukan($drafCuti->fresh());

        $this->assertSame(750000, $diajukan->nominal_pembayaran);
        $this->assertSame(750000, (int) ($diajukan->snapshot_data['pembayaran']['tarif_per_semester'] ?? 0));
        $this->assertTrue((bool) ($diajukan->snapshot_data['pembayaran']['tarif_beku'] ?? false));

        // 3. Tarif Prodi IF diubah menjadi Rp 900.000 -> pengajuan lama tetap beku Rp 750.000
        $pengaturan->set($pengaturan->kunciBiayaCutiProdi($this->prodiIf->id), '900000', $this->adminFakultas->id);
        $this->assertSame(750000, app(PembayaranLayananService::class)->nominalPembayaran($diajukan->fresh()));

        // 4. Dicutikan Kampus untuk mahasiswa TE (2 semester, tanpa override nominal) -> otomatis Rp 625.000 x 2 = Rp 1.250.000
        $catatanDicutikan = app(CutiMahasiswaService::class)->catatManual([
            'user_id' => $this->mahasiswaTe->id,
            'jenis' => CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS,
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
            'durasi_semester' => 2,
            'alasan' => 'Tidak herregistrasi',
        ], $this->adminFakultas);

        $tmCuti = TagihanMahasiswa::with('tagihanProdi')->findOrFail($catatanDicutikan->tagihan_mahasiswa_id);
        $this->assertSame(1250000, (int) $tmCuti->nominal_total);
        $this->assertSame('161-00-8888888-8', $tmCuti->tagihanProdi->nomor_rekening);
    }

    public function test_verifikasi_dokumen_di_antrean_otomatis_catat_dana_dan_terbitkan_kwitansi_idempoten(): void
    {
        app(PengaturanService::class)->set('cuti_biaya_prodi_'.$this->prodiIf->id, '750000');

        // 1. Cuti Akademik disetujui dari Antrean Verifikasi oleh Admin Fakultas -> dana & kwitansi CT otomatis terbit
        $pengajuanCuti = $this->buatPengajuanSiapAntrean(
            layanan: $this->layananCuti,
            pemohon: $this->mahasiswaIf,
            kodeSlotBayar: 'cuti_bukti_bayar_25',
            nomorTiket: 'FRS-AUTO-CUTI-01',
            dataForm: [
                'semester_mulai' => 'Ganjil',
                'tahun_akademik_mulai' => '2026/2027',
                'durasi_semester' => '1 Semester',
                'alasan_cuti' => 'Keperluan keluarga',
            ]
        );

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuanCuti->id))
            ->assertRedirect(route('dasbor.admin-fakultas.antrean.show', $pengajuanCuti->id).'#seksi-ttd-luar');

        $pengajuanCuti->refresh()->load(['dokumenKwitansi', 'dokumenTerbitAktif']);
        $this->assertSame(750000, $pengajuanCuti->nominal_pembayaran);
        $this->assertSame('lunas', app(PembayaranLayananService::class)->statusBayar($pengajuanCuti));
        $this->assertNotNull($pengajuanCuti->dokumenKwitansi);
        $this->assertSame(Dokumen::JENIS_KWITANSI_LAYANAN, $pengajuanCuti->dokumenKwitansi->jenis_dokumen);
        $this->assertSame(KategoriNomorSurat::Keuangan, $pengajuanCuti->dokumenKwitansi->kategori_nomor);
        $this->assertSame(KodeSurat::CT, $pengajuanCuti->dokumenKwitansi->kode_surat);
        $this->assertNotNull($pengajuanCuti->dokumenTerbitAktif);
        $this->assertNotSame($pengajuanCuti->dokumenTerbitAktif->id, $pengajuanCuti->dokumenKwitansi->id);
        Notification::assertSentTo($this->mahasiswaIf, KwitansiLayananDiterbitkan::class);

        // 2. Remedial (4 SKS = Rp 300.000) diverifikasi dulu di Menu Pembayaran (tanpa nominal_bayar), lalu disetujui di Antrean -> idempoten (1 kwitansi saja)
        $pengajuanRemedial = $this->buatPengajuanSiapAntrean(
            layanan: $this->layananRemedial,
            pemohon: $this->mahasiswaTe,
            kodeSlotBayar: 'remedial_bukti_bayar',
            nomorTiket: 'FRS-AUTO-REM-01',
            dataForm: ['total_sks' => 4, 'nominal_bayar' => 300000],
            nominalKolom: 300000
        );

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.pembayaran.verifikasi', $pengajuanRemedial->id), [
                'catatan_pembayaran' => 'Verifikasi 1 klik otomatis',
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $kwitansiAwalId = $pengajuanRemedial->fresh()->dokumen_kwitansi_id;
        $this->assertNotNull($kwitansiAwalId);

        // Setujui di Antrean Verifikasi oleh Dekan -> tidak menerbitkan kwitansi ganda dan tidak 403
        $this->actingAs($this->dekan)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuanRemedial->id))
            ->assertRedirect();

        $pengajuanRemedial->refresh();
        $this->assertSame($kwitansiAwalId, $pengajuanRemedial->dokumen_kwitansi_id);
        $this->assertSame(
            1,
            Dokumen::where('pengajuan_id', $pengajuanRemedial->id)
                ->where('jenis_dokumen', Dokumen::JENIS_KWITANSI_LAYANAN)
                ->count()
        );

        // 3. Total Dana Masuk pada menu Pembayaran otomatis = 750.000 + 300.000 = 1.050.000
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.pembayaran'))
            ->assertOk()
            ->assertViewHas('nominalLunasTotal', 1050000)
            ->assertViewHas('lunasCount', 2)
            ->assertViewHas('menungguCount', 0);
    }

    public function test_verifikasi_menu_pembayaran_abaikan_nominal_manipulasi_dan_koreksi_pasca_lunas_khusus_super_admin(): void
    {
        $pengajuanYudisium = $this->buatPengajuanSiapAntrean(
            layanan: $this->layananYudisium,
            pemohon: $this->mahasiswaIf,
            kodeSlotBayar: 'bukti_bayar_yudisium',
            nomorTiket: 'FRS-AUTO-YUD-01',
            dataForm: ['nominal_bayar' => 500000],
            nominalKolom: 500000
        );

        // Walau nominal_bayar berbeda disisipkan pada request verifikasi rutin, sistem tetap mencatat tarif baku Rp 500.000
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.pembayaran.verifikasi', $pengajuanYudisium->id), [
                'nominal_bayar' => 123456,
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertSame(500000, $pengajuanYudisium->fresh()->nominal_pembayaran);

        // Admin Fakultas tidak melihat tombol Koreksi Nominal dan ditolak (403) saat mencoba endpoint koreksi
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.pembayaran'))
            ->assertOk()
            ->assertDontSee('Koreksi Nominal')
            ->assertDontSee('Ubah Nominal');

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.pembayaran.nominal', $pengajuanYudisium->id), [
                'nominal_bayar' => 250000,
                'alasan_koreksi' => 'Percobaan koreksi oleh Admin Fakultas',
            ])
            ->assertForbidden();

        // Super Admin melihat tombol Koreksi Nominal dan dapat melakukan koreksi audit (mengganti kwitansi lama)
        $kwitansiLamaId = $pengajuanYudisium->fresh()->dokumen_kwitansi_id;

        $this->actingAs($this->superAdmin)
            ->get(route('dasbor.admin-fakultas.pembayaran'))
            ->assertOk()
            ->assertSee('Koreksi Nominal');

        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.admin-fakultas.pembayaran.nominal', $pengajuanYudisium->id), [
                'nominal_bayar' => 250000,
                'alasan_koreksi' => 'Dispensasi Dekan 50% sesuai SK khusus',
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $pengajuanYudisium->refresh()->load('dokumenKwitansi');
        $this->assertSame(250000, $pengajuanYudisium->nominal_pembayaran);
        $this->assertSame(StatusDokumen::Dibatalkan, Dokumen::findOrFail($kwitansiLamaId)->status);
        $this->assertNotNull($pengajuanYudisium->dokumenKwitansi);
        $this->assertNotSame($kwitansiLamaId, $pengajuanYudisium->dokumenKwitansi->id);
    }

    public function test_layanan_turnitin_tidak_masuk_antrean_pembayaran_maupun_lencana(): void
    {
        $pengajuanTurnitin = $this->buatPengajuanSiapAntrean(
            layanan: $this->layananTurnitin,
            pemohon: $this->mahasiswaIf,
            kodeSlotBayar: 'turnitin_bayar_ta',
            nomorTiket: 'FRS-TURNITIN-NO-PAY'
        );

        $pembayaranService = app(PembayaranLayananService::class);
        $this->assertFalse($pembayaranService->apakahLayananBerbayar($pengajuanTurnitin));
        $this->assertSame(0, $pembayaranService->hitungMenungguVerifikasi());

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.pembayaran'))
            ->assertOk()
            ->assertDontSee('FRS-TURNITIN-NO-PAY')
            ->assertViewHas('menungguCount', 0);

        // Persetujuan berkas Turnitin di Antrean tidak menerbitkan Kwitansi Layanan
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuanTurnitin->id))
            ->assertRedirect();

        $this->assertNull($pengajuanTurnitin->fresh()->dokumen_kwitansi_id);
    }

    public function test_migrasi_backfill_membekukan_nominal_cuti_historis_berdasarkan_tarif_prodi(): void
    {
        app(PengaturanService::class)->set('cuti_biaya_prodi_'.$this->prodiIf->id, '750000');

        $cutiKosong = $this->buatPengajuanSiapAntrean(
            layanan: $this->layananCuti,
            pemohon: $this->mahasiswaIf,
            kodeSlotBayar: 'cuti_bukti_bayar_25',
            nomorTiket: 'FRS-BACKFILL-CUTI-01',
            dataForm: ['durasi_semester' => '1 Semester'],
            nominalKolom: null
        );
        $cutiSudahAda = $this->buatPengajuanSiapAntrean(
            layanan: $this->layananCuti,
            pemohon: $this->mahasiswaTe,
            kodeSlotBayar: 'cuti_bukti_bayar_25',
            nomorTiket: 'FRS-BACKFILL-CUTI-02',
            dataForm: ['durasi_semester' => '1 Semester'],
            nominalKolom: 600000
        );

        $migration = require database_path('migrations/2026_12_27_230133_bekukan_nominal_pembayaran_cuti_akademik.php');
        $migration->up();

        $cutiKosong->refresh();
        $cutiSudahAda->refresh();

        $this->assertSame(750000, $cutiKosong->nominal_pembayaran);
        $this->assertTrue((bool) ($cutiKosong->snapshot_data['pembayaran']['tarif_beku'] ?? false));
        $this->assertSame(600000, $cutiSudahAda->nominal_pembayaran);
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
    protected function buatPengajuanSiapAntrean(
        Layanan $layanan,
        User $pemohon,
        string $kodeSlotBayar,
        string $nomorTiket,
        array $dataForm = [],
        ?int $nominalKolom = null,
    ): Pengajuan {
        $syaratBayar = $layanan->persyaratan()->where('kode_slot', $kodeSlotBayar)->firstOrFail();

        $pengajuan = Pengajuan::create([
            'user_id' => $pemohon->id,
            'layanan_id' => $layanan->id,
            'nomor_tiket' => $nomorTiket,
            'status' => StatusPengajuan::Diajukan,
            'nominal_pembayaran' => $nominalKolom,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $pemohon->nama,
                    'nim' => $pemohon->profilMahasiswa?->nim ?? '',
                    'prodi' => $pemohon->profilMahasiswa?->prodi?->nama ?? '',
                    'prodi_id' => $pemohon->profilMahasiswa?->prodi_id,
                ],
                'data_form' => $dataForm,
            ],
        ]);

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
            'status' => StatusPersyaratan::Menunggu,
        ]);

        return $pengajuan;
    }
}
