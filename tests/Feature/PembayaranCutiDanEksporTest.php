<?php

namespace Tests\Feature;

use App\Enums\KategoriTagihan;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Models\Berkas;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\TagihanMahasiswa;
use App\Models\User;
use App\Services\PenerbitanService;
use App\Services\PengaturanService;
use App\Services\TagihanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class PembayaranCutiDanEksporTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $mahasiswaCuti;

    protected User $mahasiswaAktif;

    protected User $dosen;

    protected Prodi $prodiIf;

    protected Layanan $layananCuti;

    protected Layanan $layananAktif;

    protected Layanan $layananRemedial;

    protected Layanan $layananYudisium;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();

        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->prodiIf = Prodi::where('kode', 'IF')->firstOrFail();

        $this->superAdmin = User::factory()->superAdmin()->create(['nama' => 'Super Admin Keuangan']);
        $this->adminFakultas = User::factory()->adminFakultas()->create(['nama' => 'Admin Fakultas Keuangan']);
        $this->dosen = User::factory()->dosen()->create(['nama' => 'Dosen Biasa']);

        $this->mahasiswaCuti = $this->buatMahasiswa('231011001', 'Rina Hartati', '2023');
        $this->mahasiswaAktif = $this->buatMahasiswa('221011002', 'Bagas Pratama', '2022');

        $this->layananCuti = Layanan::where('kode', '10')->firstOrFail();
        $this->layananAktif = Layanan::where('kode', '11')->firstOrFail();
        $this->layananRemedial = Layanan::where('kode', '17_18')->firstOrFail();
        $this->layananYudisium = Layanan::where('kode', '15_16')->firstOrFail();
    }

    public function test_non_admin_ditolak_mengakses_input_nominal_dan_ekspor_pembayaran(): void
    {
        $pengajuanCuti = $this->buatPengajuanPembayaran(
            $this->layananCuti,
            $this->mahasiswaCuti,
            'cuti_bukti_bayar_25',
            'FRS-CUTI-403'
        );

        foreach ([$this->mahasiswaCuti, $this->dosen] as $aktor) {
            $this->actingAs($aktor)
                ->get(route('dasbor.admin-fakultas.pembayaran'))
                ->assertForbidden();

            $this->actingAs($aktor)
                ->post(route('dasbor.admin-fakultas.pembayaran.verifikasi', $pengajuanCuti->id), [
                    'nominal_bayar' => 750000,
                ])
                ->assertForbidden();

            $this->actingAs($aktor)
                ->post(route('dasbor.admin-fakultas.pembayaran.nominal', $pengajuanCuti->id), [
                    'nominal_bayar' => 750000,
                ])
                ->assertForbidden();

            $this->actingAs($aktor)
                ->get(route('dasbor.admin-fakultas.pembayaran.ekspor'))
                ->assertForbidden();
        }
    }

    public function test_cuti_dan_aktif_kembali_wajib_input_nominal_dan_menambah_total_dana_masuk(): void
    {
        $pengajuanCuti = $this->buatPengajuanPembayaran(
            $this->layananCuti,
            $this->mahasiswaCuti,
            'cuti_bukti_bayar_25',
            'FRS-CUTI-2026-01'
        );
        $pengajuanAktif = $this->buatPengajuanPembayaran(
            $this->layananAktif,
            $this->mahasiswaAktif,
            'aktif_bukti_bayar_spp',
            'FRS-AKTIF-2026-01'
        );

        // 1. Cuti memakai tarif baku per Prodi otomatis (Rp 500.000 bawaan); hanya transaksi historis Aktif Kembali tanpa tarif yang tampil "Belum diinput"
        $halaman = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.pembayaran'));

        $halaman->assertOk();
        $halaman->assertSee('FRS-CUTI-2026-01');
        $halaman->assertSee('FRS-AKTIF-2026-01');
        $halaman->assertSee('Cuti Akademik (25% SPP)');
        $halaman->assertSee('Aktif Kuliah Kembali (SPP Daftar Ulang)');
        $halaman->assertSee('Rp 500.000');
        $halaman->assertSee('Belum diinput');
        $halaman->assertSee('Unduh Excel (.xlsx)');
        $halaman->assertViewHas('menungguCount', 2);
        $halaman->assertViewHas('nominalLunasTotal', 0);

        // 2. Transaksi historis tanpa tarif baku (Aktif Kembali lama) tanpa nominal / 0 / negatif ditolak validasi
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.pembayaran.verifikasi', $pengajuanAktif->id), [])
            ->assertSessionHasErrors('nominal_bayar');

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.pembayaran.verifikasi', $pengajuanAktif->id), [
                'nominal_bayar' => 0,
            ])
            ->assertSessionHasErrors('nominal_bayar');

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.pembayaran.verifikasi', $pengajuanAktif->id), [
                'nominal_bayar' => -50000,
            ])
            ->assertSessionHasErrors('nominal_bayar');

        // 3. Verifikasi Cuti berjalan otomatis tanpa input nominal manual menggunakan tarif Prodi pemohon
        app(PengaturanService::class)->set('cuti_biaya_prodi_'.$this->prodiIf->id, '750000');
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.pembayaran.verifikasi', $pengajuanCuti->id), [
                'catatan_pembayaran' => 'Transfer Mandiri 25% SPP Ganjil',
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $pengajuanCuti->refresh();
        $this->assertSame(750000, $pengajuanCuti->nominal_pembayaran);
        $this->assertSame('Cuti Akademik (25% SPP)', $pengajuanCuti->snapshot_data['pembayaran']['sumber_dana'] ?? null);
        $this->assertSame('Transfer Mandiri 25% SPP Ganjil', $pengajuanCuti->snapshot_data['pembayaran']['catatan'] ?? null);

        $this->assertDatabaseHas('status_persyaratan_pengajuan', [
            'pengajuan_id' => $pengajuanCuti->id,
            'status' => StatusPersyaratan::Sesuai->value,
        ]);
        $this->assertDatabaseHas('linimasa_pengajuan', [
            'pengajuan_id' => $pengajuanCuti->id,
            'aksi' => 'Verifikasi Pembayaran',
        ]);
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'verifikasi_pembayaran_lunas',
            'objek_id' => (string) $pengajuanCuti->id,
        ]);

        // 4. Verifikasi Aktif Kembali historis oleh Super Admin dengan nominal 2.500.000
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.admin-fakultas.pembayaran.verifikasi', $pengajuanAktif->id), [
                'nominal_bayar' => 2500000,
                'catatan_pembayaran' => 'SPP Daftar Ulang Lunas',
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $pengajuanAktif->refresh();
        $this->assertSame(2500000, $pengajuanAktif->nominal_pembayaran);

        // 5. Total Dana Masuk pada statistik menjadi Rp 3.250.000 (750.000 + 2.500.000)
        $halamanSetelah = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.pembayaran'));

        $halamanSetelah->assertOk();
        $halamanSetelah->assertViewHas('lunasCount', 2);
        $halamanSetelah->assertViewHas('menungguCount', 0);
        $halamanSetelah->assertViewHas('nominalLunasTotal', 3250000);
        $halamanSetelah->assertSee('Rp 750.000');
        $halamanSetelah->assertSee('Rp 2.500.000');
        $halamanSetelah->assertSee('Rp 3.250.000');
    }

    public function test_input_dan_perubahan_nominal_untuk_pembayaran_lunas_tercatat_audit(): void
    {
        $pengajuanCuti = $this->buatPengajuanPembayaran(
            $this->layananCuti,
            $this->mahasiswaCuti,
            'cuti_bukti_bayar_25',
            'FRS-CUTI-EDIT-01',
            StatusPersyaratan::Sesuai
        );

        // Admin Fakultas tidak berwenang mengubah nominal pasca-lunas (Opsi B: khusus Super Admin)
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.pembayaran.nominal', $pengajuanCuti->id), [
                'nominal_bayar' => 800000,
                'alasan_koreksi' => 'Percobaan koreksi oleh Admin Fakultas',
            ])
            ->assertForbidden();

        // Tidak boleh mengubah nominal jika belum Lunas Sah (termasuk oleh Super Admin)
        $pengajuanMenunggu = $this->buatPengajuanPembayaran(
            $this->layananCuti,
            $this->mahasiswaAktif,
            'cuti_bukti_bayar_25',
            'FRS-CUTI-EDIT-02',
            StatusPersyaratan::Menunggu
        );
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.admin-fakultas.pembayaran.nominal', $pengajuanMenunggu->id), [
                'nominal_bayar' => 500000,
                'alasan_koreksi' => 'Menunggu belum boleh diubah',
            ])
            ->assertForbidden();

        // Kasus A: Transaksi historis tanpa tarif (Aktif Kembali lama) berstatus Lunas Sah dengan nominal 0 -> Super Admin melengkapi
        $pengajuanAktifLunas = $this->buatPengajuanPembayaran(
            $this->layananAktif,
            $this->mahasiswaAktif,
            'aktif_bukti_bayar_spp',
            'FRS-AKTIF-EDIT-01',
            StatusPersyaratan::Sesuai
        );
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.admin-fakultas.pembayaran.nominal', $pengajuanAktifLunas->id), [
                'nominal_bayar' => 800000,
                'catatan_pembayaran' => 'Input susulan sesuai bukti transfer',
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertSame(800000, $pengajuanAktifLunas->fresh()->nominal_pembayaran);

        // Kasus B: Mengubah nominal yang sudah terisi (> 0) oleh Super Admin wajib menyertakan alasan koreksi min 5 karakter
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.admin-fakultas.pembayaran.nominal', $pengajuanCuti->id), [
                'nominal_bayar' => 850000,
                'alasan_koreksi' => 'abc',
            ])
            ->assertSessionHasErrors('alasan_koreksi');

        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.admin-fakultas.pembayaran.nominal', $pengajuanCuti->id), [
                'nominal_bayar' => 850000,
                'alasan_koreksi' => 'Koreksi sesuai mutasi rekening koran BAUK',
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $pengajuanCuti->refresh();
        $this->assertSame(850000, $pengajuanCuti->nominal_pembayaran);
        $this->assertCount(1, $pengajuanCuti->snapshot_data['pembayaran']['riwayat_koreksi'] ?? []);
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'perbarui_nominal_pembayaran',
            'objek_id' => (string) $pengajuanCuti->id,
        ]);
    }

    public function test_filter_jenis_layanan_dan_status_menunggu_bekerja_akurat(): void
    {
        $this->buatPengajuanPembayaran($this->layananCuti, $this->mahasiswaCuti, 'cuti_bukti_bayar_25', 'FRS-FIL-CUTI');
        $this->buatPengajuanPembayaran($this->layananAktif, $this->mahasiswaAktif, 'aktif_bukti_bayar_spp', 'FRS-FIL-AKTIF');

        $respCuti = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.pembayaran', ['layanan' => 'cuti', 'status' => 'menunggu']));

        $respCuti->assertOk();
        $respCuti->assertSee('FRS-FIL-CUTI');
        $respCuti->assertDontSee('FRS-FIL-AKTIF');

        $respAktif = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.pembayaran', ['layanan' => 'aktif_kembali']));

        $respAktif->assertOk();
        $respAktif->assertSee('FRS-FIL-AKTIF');
        $respAktif->assertDontSee('FRS-FIL-CUTI');
    }

    public function test_ekspor_excel_pembayaran_memuat_pelabelan_sumber_dana_lengkap(): void
    {
        // Siapkan tarif Cuti Prodi IF sebesar Rp 750.000 lalu verifikasi otomatis tanpa input manual
        app(PengaturanService::class)->set('cuti_biaya_prodi_'.$this->prodiIf->id, '750000');
        $pengajuanCuti = $this->buatPengajuanPembayaran($this->layananCuti, $this->mahasiswaCuti, 'cuti_bukti_bayar_25', 'FRS-XLS-CUTI');
        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.pembayaran.verifikasi', $pengajuanCuti->id), [
            'catatan_pembayaran' => '25% SPP Cuti Ganjil',
        ]);

        $pengajuanAktif = $this->buatPengajuanPembayaran($this->layananAktif, $this->mahasiswaAktif, 'aktif_bukti_bayar_spp', 'FRS-XLS-AKTIF');
        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.pembayaran.verifikasi', $pengajuanAktif->id), [
            'nominal_bayar' => 2500000,
            'catatan_pembayaran' => 'SPP Daftar Ulang',
        ]);

        $pengajuanRemedial = $this->buatPengajuanPembayaran(
            $this->layananRemedial,
            $this->mahasiswaCuti,
            'remedial_bukti_bayar',
            'FRS-XLS-REM',
            StatusPersyaratan::Sesuai,
            ['total_sks' => 6, 'nominal_bayar' => 450000]
        );
        $pengajuanRemedial->update(['nominal_pembayaran' => 450000]);

        $this->buatPengajuanPembayaran(
            $this->layananYudisium,
            $this->mahasiswaAktif,
            'bukti_bayar_yudisium',
            'FRS-XLS-YUD',
            StatusPersyaratan::Menunggu,
            ['nominal_bayar' => 500000]
        );

        // Tambahkan 1 Tagihan Praktikum Lunas Rp 150.000 untuk memastikan sheet Ringkasan & Tagihan terlabel jelas
        $periode = PeriodeAkademik::aktif() ?? PeriodeAkademik::factory()->aktif()->create([
            'nama' => 'Ganjil 2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
        ]);
        $tagihanService = app(TagihanService::class);
        $tagihanPraktikum = $tagihanService->buatTagihan([
            'kategori' => KategoriTagihan::Praktikum->value,
            'judul' => 'Praktikum Pemrograman',
            'periode_akademik_id' => $periode->id,
            'angkatan' => ['2023'],
            'prodi' => [
                $this->prodiIf->id => [
                    'prodi_id' => $this->prodiIf->id,
                    'nama_bank' => 'BRI',
                    'nomor_rekening' => '1122-3344',
                    'atas_nama_rekening' => 'Lab Informatika',
                    'items' => [['nama_item' => 'Praktikum Pemrograman', 'nominal' => 150000]],
                ],
            ],
        ], $this->adminFakultas);

        $tm = TagihanMahasiswa::where('tagihan_id', $tagihanPraktikum->id)->where('user_id', $this->mahasiswaCuti->id)->firstOrFail();
        $tagihanService->kirimPembayaran(
            tm: $tm,
            fileKrs: UploadedFile::fake()->create('krs.pdf', 100, 'application/pdf'),
            fileBukti: UploadedFile::fake()->image('bukti.png'),
            tanggalTransfer: now('Asia/Makassar')->toDateString(),
            mahasiswa: $this->mahasiswaCuti,
        );
        app(PenerbitanService::class)->terbitkanKwitansiTagihan($tm->fresh(), $this->adminFakultas);

        // Ekspor keseluruhan sumber dana
        $respSemua = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.pembayaran.ekspor', ['scope' => 'semua']))
            ->assertOk();

        $sheets = $this->bacaXlsxSheets($respSemua->getContent());
        $this->assertSame(['Ringkasan Sumber Dana', 'Pembayaran Layanan', 'Tagihan Praktikum & Skripsi'], array_keys($sheets));

        // Sheet 1: Ringkasan memuat semua label sumber dana & total keseluruhan (750k + 2.5jt + 450k + 150k = 3.850.000)
        $ringkasanXml = $sheets['Ringkasan Sumber Dana'];
        $this->assertStringContainsString('Cuti Akademik (25% SPP)', $ringkasanXml);
        $this->assertStringContainsString('Aktif Kuliah Kembali (SPP Daftar Ulang)', $ringkasanXml);
        $this->assertStringContainsString('Ujian Remedial', $ringkasanXml);
        $this->assertStringContainsString('Yudisium', $ringkasanXml);
        $this->assertStringContainsString('Tagihan Praktikum', $ringkasanXml);
        $this->assertStringContainsString('Tagihan Skripsi', $ringkasanXml);
        $this->assertStringContainsString('TOTAL KESELURUHAN DANA MASUK', $ringkasanXml);
        $this->assertStringContainsString('<v>3850000</v>', $ringkasanXml);

        // Sheet 2: Detail layanan memuat label Sumber Dana & nominal numerik per transaksi
        $layananXml = $sheets['Pembayaran Layanan'];
        $this->assertStringContainsString('Sumber Dana', $layananXml);
        $this->assertStringContainsString('FRS-XLS-CUTI', $layananXml);
        $this->assertStringContainsString('Cuti Akademik (25% SPP)', $layananXml);
        $this->assertStringContainsString('<v>750000</v>', $layananXml);
        $this->assertStringContainsString('25% SPP Cuti Ganjil', $layananXml);
        $this->assertStringContainsString('FRS-XLS-AKTIF', $layananXml);
        $this->assertStringContainsString('<v>2500000</v>', $layananXml);

        // Sheet 3: Tagihan Praktikum & Skripsi memuat Sumber Dana 'Tagihan Praktikum'
        $tagihanXml = $sheets['Tagihan Praktikum & Skripsi'];
        $this->assertStringContainsString('Tagihan Praktikum', $tagihanXml);
        $this->assertStringContainsString('<v>150000</v>', $tagihanXml);

        // Ekspor khusus scope=cuti hanya berisi Cuti Akademik
        $respCuti = $this->actingAs($this->superAdmin)
            ->get(route('dasbor.admin-fakultas.pembayaran.ekspor', ['scope' => 'cuti']))
            ->assertOk();

        $sheetsCuti = $this->bacaXlsxSheets($respCuti->getContent());
        $this->assertSame(['Ringkasan Sumber Dana', 'Cuti Akademik (25% SPP)'], array_keys($sheetsCuti));
        $this->assertStringContainsString('FRS-XLS-CUTI', $sheetsCuti['Cuti Akademik (25% SPP)']);
        $this->assertStringNotContainsString('FRS-XLS-AKTIF', $sheetsCuti['Cuti Akademik (25% SPP)']);
    }

    protected function buatMahasiswa(string $nim, string $nama, string $angkatan): User
    {
        $user = User::factory()->mahasiswa()->create([
            'nama' => $nama,
            'status_akun' => StatusAkun::Aktif->value,
        ]);

        ProfilMahasiswa::factory()->create([
            'user_id' => $user->id,
            'prodi_id' => $this->prodiIf->id,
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
        array $dataForm = []
    ): Pengajuan {
        $syaratBayar = $layanan->persyaratan()->where('kode_slot', $kodeSlotBayar)->firstOrFail();

        $pengajuan = Pengajuan::create([
            'user_id' => $pemohon->id,
            'layanan_id' => $layanan->id,
            'nomor_tiket' => $nomorTiket,
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $pemohon->nama,
                    'nim' => $pemohon->profilMahasiswa?->nim ?? '',
                    'prodi' => $pemohon->profilMahasiswa?->prodi?->nama ?? '',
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
            'status' => $statusBayar,
        ]);

        return $pengajuan;
    }

    /**
     * @return array<string, string>
     */
    protected function bacaXlsxSheets(string $binary): array
    {
        $temp = tempnam(sys_get_temp_dir(), 'test_pembayaran_xlsx_');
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
