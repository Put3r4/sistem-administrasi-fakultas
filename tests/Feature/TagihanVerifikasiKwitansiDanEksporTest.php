<?php

namespace Tests\Feature;

use App\Enums\KategoriNomorSurat;
use App\Enums\KategoriTagihan;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusDokumen;
use App\Enums\StatusTagihanMahasiswa;
use App\Models\Dokumen;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\TagihanMahasiswa;
use App\Models\User;
use App\Notifications\KwitansiTagihanDiterbitkan;
use App\Services\PenerbitanService;
use App\Services\PenomoranService;
use App\Services\PenomoranUlangService;
use App\Services\TagihanService;
use App\Support\LencanaMenu;
use App\Support\MenuHelper;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class TagihanVerifikasiKwitansiDanEksporTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $dekan;

    protected User $wadek;

    protected User $dosen;

    protected Prodi $prodiElektro;

    protected Prodi $prodiInformatika;

    protected PeriodeAkademik $periodeAktif;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Cache::flush();

        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
        ]);

        $this->superAdmin = $this->buatPengguna(PeranKode::SuperAdmin, 'Super Admin Wave2');
        $this->adminFakultas = $this->buatPengguna(PeranKode::AdminFakultas, 'Admin Fakultas Wave2');
        $this->dekan = $this->buatPengguna(PeranKode::Dekan, 'Dekan Wave2');
        $this->wadek = $this->buatPengguna(PeranKode::WakilDekan, 'Wadek Wave2');
        $this->dosen = $this->buatPengguna(PeranKode::Dosen, 'Dosen Biasa');

        $this->prodiElektro = Prodi::where('nama', 'Teknik Elektro')->firstOrFail();
        $this->prodiInformatika = Prodi::where('nama', 'Informatika')->firstOrFail();

        $this->periodeAktif = PeriodeAkademik::factory()->aktif()->create([
            'nama' => 'Ganjil 2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
        ]);
    }

    public function test_verifikasi_setujui_terbitkan_kwitansi_a5_qr_penomoran_keuangan_terpisah_dan_unduh_pdf(): void
    {
        Notification::fake();

        // Alokasikan nomor Permohonan & Peminjaman terlebih dahulu untuk membuktikan Keuangan terpisah
        $penomoran = app(PenomoranService::class);
        $this->assertStringStartsWith('0001/UTS/FRS/SPP/', $penomoran->alokasiNomor(KodeSurat::SPP));
        $this->assertStringStartsWith('0001/UTS/FRS/DISP/', $penomoran->alokasiNomor(KodeSurat::DISP));

        $mhsPraktikum = $this->buatMahasiswa($this->prodiElektro, '2024', '261013005', 'Raki Erlangga Rosandi');
        $mhsSkripsi = $this->buatMahasiswa($this->prodiInformatika, '2022', '221014011', 'Siti Aminah');
        $mhsLain = $this->buatMahasiswa($this->prodiElektro, '2024', '241013999', 'Pihak Lain');

        $service = app(TagihanService::class);
        $tagihanPraktikum = $service->buatTagihan([
            'kategori' => KategoriTagihan::Praktikum->value,
            'judul' => 'Praktikum Teknik Elektro',
            'periode_akademik_id' => $this->periodeAktif->id,
            'angkatan' => ['2024'],
            'prodi' => [
                $this->prodiElektro->id => [
                    'prodi_id' => $this->prodiElektro->id,
                    'nama_bank' => 'BRI',
                    'nomor_rekening' => '1122-3344-55',
                    'atas_nama_rekening' => 'Lab Teknik Elektro',
                    'items' => [['nama_item' => 'Praktikum Teknik Elektro', 'nominal' => 25000]],
                ],
            ],
        ], $this->adminFakultas);

        $tagihanSkripsi = $service->buatTagihan([
            'kategori' => KategoriTagihan::Skripsi->value,
            'judul' => 'Pembayaran Skripsi Informatika',
            'periode_akademik_id' => $this->periodeAktif->id,
            'angkatan' => ['2022'],
            'prodi' => [
                $this->prodiInformatika->id => [
                    'prodi_id' => $this->prodiInformatika->id,
                    'items' => [['nama_item' => 'Biaya Skripsi', 'nominal' => 500000]],
                ],
            ],
        ], $this->adminFakultas);

        $tmPraktikum = TagihanMahasiswa::where('tagihan_id', $tagihanPraktikum->id)->where('user_id', $mhsPraktikum->id)->firstOrFail();
        $tmSkripsi = TagihanMahasiswa::where('tagihan_id', $tagihanSkripsi->id)->where('user_id', $mhsSkripsi->id)->firstOrFail();

        // Praktikum cukup 2 berkas; Skripsi wajib 3 berkas
        $this->actingAs($mhsPraktikum)
            ->post(route('dasbor.mahasiswa.tagihan.bayar', $tmPraktikum), [
                'tanggal_transfer' => now('Asia/Makassar')->toDateString(),
                'berkas_krs' => UploadedFile::fake()->create('krs_elektro.pdf', 120, 'application/pdf'),
                'berkas_bukti_transfer' => UploadedFile::fake()->image('struk_bri.png'),
            ])
            ->assertRedirect();

        $this->actingAs($mhsSkripsi)
            ->post(route('dasbor.mahasiswa.tagihan.bayar', $tmSkripsi), [
                'tanggal_transfer' => now('Asia/Makassar')->toDateString(),
                'berkas_krs' => UploadedFile::fake()->create('krs_skripsi.pdf', 120, 'application/pdf'),
                'berkas_bukti_transfer' => UploadedFile::fake()->image('bukti_mandiri.png'),
                'berkas_bukti_siakad' => UploadedFile::fake()->image('siakad_ta.png'),
            ])
            ->assertRedirect();

        // Admin membuka antrean verifikasi dan melihat 3 berkas Skripsi
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.tagihan.verifikasi.index'))
            ->assertOk()
            ->assertSee('Raki Erlangga Rosandi')
            ->assertSee('Siti Aminah');

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.tagihan.verifikasi.show', $tmSkripsi))
            ->assertOk()
            ->assertSee('Bukti Screenshot Pendaftaran Tugas Akhir di SIAKAD');

        // Setujui Praktikum -> 0001/UTS/FRS/PA/...
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.tagihan.verifikasi.setujui', $tmPraktikum))
            ->assertRedirect(route('dasbor.tagihan.verifikasi.show', $tmPraktikum));

        $tmPraktikum->refresh();
        $dokPraktikum = $tmPraktikum->dokumen;

        $this->assertSame(StatusTagihanMahasiswa::Lunas, $tmPraktikum->status);
        $this->assertNotNull($dokPraktikum);
        $this->assertSame(KategoriNomorSurat::Keuangan, $dokPraktikum->kategori_nomor);
        $this->assertSame(KodeSurat::PA, $dokPraktikum->kode_surat);
        $this->assertStringStartsWith('0001/UTS/FRS/PA/', $dokPraktikum->nomor_surat);
        $this->assertSame(64, strlen((string) $dokPraktikum->hash_sha256));
        Storage::disk('local')->assertExists($dokPraktikum->path_berkas);

        Notification::assertSentTo($mhsPraktikum, KwitansiTagihanDiterbitkan::class);

        // Pastikan pemanggilan ulang terbitkanKwitansiTagihan saat sudah Lunas bersifat idempoten (tidak menggandakan dokumen)
        $dokIdempoten = app(PenerbitanService::class)->terbitkanKwitansiTagihan($tmPraktikum->fresh(), $this->adminFakultas);
        $this->assertSame($dokPraktikum->id, $dokIdempoten->id);

        // Setujui Skripsi -> 0002/UTS/FRS/SR/... (berbagi 1 deret Keuangan)
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.tagihan.verifikasi.setujui', $tmSkripsi))
            ->assertRedirect();

        $tmSkripsi->refresh();
        $dokSkripsi = $tmSkripsi->dokumen;
        $this->assertNotNull($dokSkripsi);
        $this->assertSame(KodeSurat::SR, $dokSkripsi->kode_surat);
        $this->assertStringStartsWith('0002/UTS/FRS/SR/', $dokSkripsi->nomor_surat);

        // Pemilik sah dapat melihat/mengunduh PDF; mahasiswa lain ditolak (403)
        $this->actingAs($mhsPraktikum)
            ->get(route('dasbor.mahasiswa.tagihan.show', $tmPraktikum))
            ->assertOk()
            ->assertSee($dokPraktikum->nomor_surat);

        $lihatPdf = $this->actingAs($mhsPraktikum)
            ->get(route('dokumen.lihat', $dokPraktikum))
            ->assertOk();
        $pdfBytes = (string) file_get_contents($lihatPdf->getFile()->getPathname());
        $this->assertStringStartsWith('%PDF-', $pdfBytes);

        $this->actingAs($mhsPraktikum)
            ->get(route('dokumen.unduh', $dokPraktikum))
            ->assertOk();

        $this->actingAs($mhsLain)
            ->get(route('dokumen.lihat', $dokPraktikum))
            ->assertForbidden();

        // Verifikasi struktur HTML template PDF A5 kwitansi
        $penerbitan = app(PenerbitanService::class);
        $ref = new \ReflectionMethod(PenerbitanService::class, 'bangunDataViewKwitansiTagihan');
        $viewData = $ref->invoke(
            $penerbitan,
            $tmPraktikum->fresh(),
            $this->adminFakultas,
            $dokPraktikum->nomor_surat,
            $dokPraktikum->token_qr,
            '',
            $dokPraktikum->diterbitkan_pada,
        );
        $html = view('pdf.kwitansi-tagihan', $viewData)->render();
        $this->assertStringContainsString('261013005', $html);
        $this->assertStringContainsString('Raki Erlangga Rosandi', $html);
        $this->assertStringContainsString('Teknik Elektro', $html);
        $this->assertStringContainsString('25.000', $html);
        $this->assertStringContainsString('Dua puluh lima ribu rupiah', $html);
        $this->assertSame(1, substr_count($html, '>Fakultas Rekayasa Sistem<'));
    }

    public function test_verifikasi_qr_publik_pembatalan_kwitansi_terbit_ulang_dan_penomoran_ulang(): void
    {
        Notification::fake();

        $mhs = $this->buatMahasiswa($this->prodiElektro, '2024', '241013050', 'Bayu Pratama');
        $service = app(TagihanService::class);
        $tagihan = $service->buatTagihan([
            'kategori' => KategoriTagihan::Praktikum->value,
            'judul' => 'Praktikum Fisika',
            'periode_akademik_id' => $this->periodeAktif->id,
            'angkatan' => ['2024'],
            'prodi' => [
                $this->prodiElektro->id => [
                    'prodi_id' => $this->prodiElektro->id,
                    'nama_bank' => 'BNI',
                    'nomor_rekening' => '5566-7788',
                    'atas_nama_rekening' => 'Lab Fisika',
                    'items' => [['nama_item' => 'Praktikum Fisika Dasar', 'nominal' => 50000]],
                ],
            ],
        ], $this->adminFakultas);

        $tm = TagihanMahasiswa::where('tagihan_id', $tagihan->id)->firstOrFail();

        $service->kirimPembayaran(
            tm: $tm,
            fileKrs: UploadedFile::fake()->create('krs.pdf', 100, 'application/pdf'),
            fileBukti: UploadedFile::fake()->image('bukti.png'),
            tanggalTransfer: now('Asia/Makassar')->toDateString(),
            mahasiswa: $mhs,
        );

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.tagihan.verifikasi.setujui', $tm))
            ->assertRedirect();

        $tm->refresh();
        $dokumenPertama = $tm->dokumen;
        $this->assertNotNull($dokumenPertama);

        // QR Publik verifikasi sah
        $this->get(route('verifikasi', ['token' => $dokumenPertama->token_qr]))
            ->assertOk()
            ->assertSee($dokumenPertama->nomor_surat)
            ->assertSee('50.000');

        // Admin membatalkan kwitansi -> status kembali MenungguVerifikasi & dokumen menjadi Dibatalkan
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.tagihan.verifikasi.batalkan-kwitansi', $tm), [
                'alasan_pembatalan' => 'Nominal transfer pada nota bank perlu diverifikasi ulang.',
            ])
            ->assertRedirect(route('dasbor.tagihan.verifikasi.show', $tm));

        $dokumenPertama->refresh();
        $tm->refresh();

        $this->assertSame(StatusDokumen::Dibatalkan, $dokumenPertama->status);
        $this->assertSame(StatusTagihanMahasiswa::MenungguVerifikasi, $tm->status);
        $this->assertNull($tm->dokumen_id);

        // Mahasiswa tidak dapat mengunduh dokumen yang sudah dibatalkan (403)
        $this->actingAs($mhs)
            ->get(route('dokumen.unduh', $dokumenPertama))
            ->assertForbidden();

        // Verifikasi QR publik pada token lama menampilkan status dibatalkan
        $this->get(route('verifikasi', ['token' => $dokumenPertama->token_qr]))
            ->assertOk()
            ->assertSee('Dibatalkan');

        // Admin menerbitkan ulang kwitansi -> dapat nomor urut 0002
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.tagihan.verifikasi.setujui', $tm))
            ->assertRedirect();

        $tm->refresh();
        $dokumenKedua = $tm->dokumen;
        $this->assertNotNull($dokumenKedua);
        $this->assertNotSame($dokumenPertama->id, $dokumenKedua->id);
        $this->assertStringStartsWith('0002/UTS/FRS/PA/', $dokumenKedua->nomor_surat);

        // Arsip dokumen Admin & Mahasiswa + filter kategori Keuangan
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.dokumen-terbit', ['kategori' => 'keuangan']))
            ->assertOk()
            ->assertSee($dokumenKedua->nomor_surat);

        $this->actingAs($mhs)
            ->get(route('dasbor.mahasiswa.dokumen'))
            ->assertOk()
            ->assertSee($dokumenKedua->nomor_surat);

        $this->actingAs($this->adminFakultas)
            ->get(route('dokumen.show', $dokumenKedua))
            ->assertOk()
            ->assertSee('Kwitansi Pembayaran');

        // Buat celah nomor agar PenomoranUlangService benar-benar menomori ulang & merender ulang PDF A5 kwitansi
        $dokumenKedua->update([
            'nomor_surat' => '0099/UTS/FRS/PA/XII/2026',
            'nomor_urut' => 99,
        ]);

        // Penomoran ulang berjalan mulus termasuk merender ulang PDF A5 kwitansi
        $hasil = app(PenomoranUlangService::class)->jalankan(true, $this->adminFakultas);
        $this->assertSame([], $hasil['pdf_gagal']);
        $this->assertGreaterThanOrEqual(1, $hasil['diubah']);
        $this->assertGreaterThanOrEqual(1, $hasil['pdf_berhasil']);
        $this->assertStringStartsWith('0002/UTS/FRS/PA/', $dokumenKedua->fresh()->nomor_surat);
    }

    public function test_statistik_dan_ekspor_excel_xlsx_serta_otorisasi_dekan_wadek(): void
    {
        Notification::fake();

        $mhsLunas = $this->buatMahasiswa($this->prodiElektro, '2024', '241013001', 'Mhs Lunas');
        $mhsBelum = $this->buatMahasiswa($this->prodiElektro, '2024', '241013002', 'Mhs Belum Bayar');
        $mhsMenunggu = $this->buatMahasiswa($this->prodiInformatika, '2022', '221014003', 'Mhs Antrean Skripsi');
        $mhsTidakBayar = $this->buatMahasiswa($this->prodiElektro, '2024', '241013004', 'Mhs Tidak Bayar');

        $service = app(TagihanService::class);
        $tagihanPraktikum = $service->buatTagihan([
            'kategori' => KategoriTagihan::Praktikum->value,
            'judul' => 'Praktikum Terpadu',
            'periode_akademik_id' => $this->periodeAktif->id,
            'angkatan' => ['2024'],
            'prodi' => [
                $this->prodiElektro->id => [
                    'prodi_id' => $this->prodiElektro->id,
                    'nama_bank' => 'BRI',
                    'nomor_rekening' => '0099-8877-66',
                    'atas_nama_rekening' => 'Lab Elektro',
                    'items' => [['nama_item' => 'Praktikum Utama', 'nominal' => 100000]],
                ],
            ],
        ], $this->adminFakultas);

        $tagihanSkripsi = $service->buatTagihan([
            'kategori' => KategoriTagihan::Skripsi->value,
            'judul' => 'Skripsi Semester Ganjil',
            'periode_akademik_id' => $this->periodeAktif->id,
            'angkatan' => ['2022'],
            'prodi' => [
                $this->prodiInformatika->id => [
                    'prodi_id' => $this->prodiInformatika->id,
                    'items' => [['nama_item' => 'Skripsi S1', 'nominal' => 500000]],
                ],
            ],
        ], $this->adminFakultas);

        $tmLunas = TagihanMahasiswa::where('tagihan_id', $tagihanPraktikum->id)->where('user_id', $mhsLunas->id)->firstOrFail();
        $tmTidakBayar = TagihanMahasiswa::where('tagihan_id', $tagihanPraktikum->id)->where('user_id', $mhsTidakBayar->id)->firstOrFail();
        $tmSkripsiMenunggu = TagihanMahasiswa::where('tagihan_id', $tagihanSkripsi->id)->where('user_id', $mhsMenunggu->id)->firstOrFail();

        $service->kirimPembayaran(
            tm: $tmLunas,
            fileKrs: UploadedFile::fake()->create('krs1.pdf', 100, 'application/pdf'),
            fileBukti: UploadedFile::fake()->image('bukti1.png'),
            tanggalTransfer: now('Asia/Makassar')->toDateString(),
            mahasiswa: $mhsLunas,
        );
        app(PenerbitanService::class)->terbitkanKwitansiTagihan($tmLunas->fresh(), $this->adminFakultas);

        $service->kirimPembayaran(
            tm: $tmSkripsiMenunggu,
            fileKrs: UploadedFile::fake()->create('krs_s.pdf', 100, 'application/pdf'),
            fileBukti: UploadedFile::fake()->image('bukti_s.png'),
            tanggalTransfer: now('Asia/Makassar')->toDateString(),
            mahasiswa: $mhsMenunggu,
            fileSiakad: UploadedFile::fake()->image('siakad_s.png'),
        );

        $tmTidakBayar->update(['status' => StatusTagihanMahasiswa::TidakBayar]);

        // Pastikan hitungStatistik akurat:
        // Total = 4, Lunas = 1 (Rp 100.000), Belum Lunas (termasuk MenungguVerifikasi) = 2, Antrean = 1 ($mhsMenunggu Rp 500k), TidakBayar = 1 ($mhsTidakBayar Rp 100k)
        // Dana belum dibayar = 100k (belum) + 500k (antrean) + 100k (tidak bayar) = 700.000
        $stat = $service->hitungStatistik();
        $this->assertSame(4, $stat['total_penerima']);
        $this->assertSame(1, $stat['lunas_count']);
        $this->assertSame(2, $stat['belum_lunas_count']);
        $this->assertSame(1, $stat['antrean_count']);
        $this->assertSame(1, $stat['tidak_bayar_count']);
        $this->assertSame(100000, $stat['dana_masuk']);
        $this->assertSame(700000, $stat['dana_belum_dibayar']);

        // Dekan & Wakil Dekan boleh lihat ringkasan & ekspor Excel, tapi ditolak buat/verifikasi (403)
        $this->actingAs($this->dekan)
            ->get(route('dasbor.tagihan.index'))
            ->assertOk()
            ->assertSee('Rp 100.000')
            ->assertSee('Rp 700.000');

        $this->actingAs($this->wadek)
            ->get(route('dasbor.tagihan.create'))
            ->assertForbidden();

        $this->actingAs($this->dekan)
            ->get(route('dasbor.tagihan.verifikasi.index'))
            ->assertForbidden();

        // Mahasiswa & Dosen ditolak ekspor (403)
        $this->actingAs($mhsLunas)
            ->get(route('dasbor.tagihan.ekspor'))
            ->assertForbidden();

        $this->actingAs($this->dosen)
            ->get(route('dasbor.tagihan.ekspor'))
            ->assertForbidden();

        // Ekspor Keduanya via HTTP (sebagai Wakil Dekan) dengan filter periode
        $respKeduanya = $this->actingAs($this->wadek)
            ->get(route('dasbor.tagihan.ekspor', ['kategori' => 'keduanya', 'periode_id' => $this->periodeAktif->id]))
            ->assertOk();

        $sheetsKeduanya = $this->bacaXlsxSheets($respKeduanya->getContent());
        $this->assertSame(['Ringkasan', 'Semua Tagihan', 'Praktikum', 'Skripsi'], array_keys($sheetsKeduanya));
        $this->assertStringContainsString('<v>100000</v>', $sheetsKeduanya['Semua Tagihan']);
        $this->assertStringContainsString('t="inlineStr"><is><t>241013001</t></is>', $sheetsKeduanya['Semua Tagihan']);
        $this->assertStringContainsString('161-00-0766375-5', $sheetsKeduanya['Skripsi']);
        $this->assertStringContainsString('0001/UTS/FRS/PA/', $sheetsKeduanya['Praktikum']);

        // Pastikan Content-Type .rels sesuai spesifikasi OPC dan xl/styles.xml tersedia agar tidak memicu recovery Excel
        $tempValidasi = tempnam(sys_get_temp_dir(), 'test_xlsx_opc_');
        file_put_contents($tempValidasi, $respKeduanya->getContent());
        $zipValidasi = new ZipArchive;
        $this->assertTrue($zipValidasi->open($tempValidasi) === true);
        $contentTypes = (string) $zipValidasi->getFromName('[Content_Types].xml');
        $this->assertStringContainsString('ContentType="application/vnd.openxmlformats-package.relationships+xml"', $contentTypes);
        $this->assertStringNotContainsString('spreadsheetml.relationships+xml', $contentTypes);
        $this->assertIsString($zipValidasi->getFromName('xl/styles.xml'));
        $zipValidasi->close();
        @unlink($tempValidasi);

        // Ekspor Praktikum Saja & Skripsi Saja
        $sheetsPraktikum = $this->bacaXlsxSheets(
            $this->actingAs($this->adminFakultas)->get(route('dasbor.tagihan.ekspor', ['kategori' => 'praktikum']))->assertOk()->getContent()
        );
        $this->assertSame(['Ringkasan', 'Praktikum'], array_keys($sheetsPraktikum));

        $sheetsSkripsi = $this->bacaXlsxSheets(
            $this->actingAs($this->superAdmin)->get(route('dasbor.tagihan.ekspor', ['kategori' => 'skripsi']))->assertOk()->getContent()
        );
        $this->assertSame(['Ringkasan', 'Skripsi'], array_keys($sheetsSkripsi));
    }

    public function test_menu_sidebar_lencana_dan_widget_dasbor_mahasiswa(): void
    {
        Notification::fake();

        $mhs = $this->buatMahasiswa($this->prodiElektro, '2024', '241013088', 'Mahasiswa Lencana');
        $service = app(TagihanService::class);
        $tagihan = $service->buatTagihan([
            'kategori' => KategoriTagihan::Praktikum->value,
            'judul' => 'Praktikum Widget Dasbor',
            'periode_akademik_id' => $this->periodeAktif->id,
            'angkatan' => ['2024'],
            'prodi' => [
                $this->prodiElektro->id => [
                    'prodi_id' => $this->prodiElektro->id,
                    'nama_bank' => 'BRI',
                    'nomor_rekening' => '1234-5678',
                    'atas_nama_rekening' => 'Lab Elektro',
                    'items' => [['nama_item' => 'Praktikum Widget', 'nominal' => 35000]],
                ],
            ],
        ], $this->adminFakultas);

        $tm = TagihanMahasiswa::where('tagihan_id', $tagihan->id)->firstOrFail();

        // Lencana Mahasiswa = 1 tagihan belum lunas & tampil di Dasbor Mahasiswa
        $this->actingAs($mhs);
        session(['peran_aktif' => 'mahasiswa']);

        $hitungMhs = LencanaMenu::hitungSemua($mhs, 'mahasiswa');
        $this->assertSame(1, $hitungMhs['tagihan-mahasiswa']);

        $menuMhs = MenuHelper::menuUntukPeran('mahasiswa');
        $itemMhs = collect($menuMhs)->flatMap(fn ($g) => $g['item'])->firstWhere('kunci', 'tagihan-mahasiswa');
        $this->assertNotNull($itemMhs);
        $this->assertSame(1, $itemMhs['lencana']);

        $this->get(route('dasbor'))
            ->assertOk()
            ->assertSee('Praktikum Widget Dasbor')
            ->assertSee('Bayar Sekarang');

        // Setelah kirim bukti bayar -> lencana Mahasiswa turun ke 0, lencana Admin Fakultas naik ke 1
        $service->kirimPembayaran(
            tm: $tm,
            fileKrs: UploadedFile::fake()->create('krs.pdf', 100, 'application/pdf'),
            fileBukti: UploadedFile::fake()->image('bukti.png'),
            tanggalTransfer: now('Asia/Makassar')->toDateString(),
            mahasiswa: $mhs,
        );

        Cache::flush();
        $this->actingAs($this->adminFakultas);
        session(['peran_aktif' => 'admin_fakultas']);

        $hitungAdmin = LencanaMenu::hitungSemua($this->adminFakultas, 'admin_fakultas');
        $this->assertSame(1, $hitungAdmin['tagihan']);

        $menuAdmin = MenuHelper::menuUntukPeran('admin_fakultas');
        $itemAdmin = collect($menuAdmin)->flatMap(fn ($g) => $g['item'])->firstWhere('kunci', 'tagihan');
        $this->assertNotNull($itemAdmin);
        $this->assertSame(1, $itemAdmin['lencana']);

        // Dekan, Wadek & Super Admin juga memiliki menu Tagihan
        $this->actingAs($this->dekan);
        $this->assertNotNull(
            collect(MenuHelper::menuUntukPeran('dekan'))->flatMap(fn ($g) => $g['item'])->firstWhere('kunci', 'tagihan')
        );

        $this->actingAs($this->superAdmin);
        $menuSuperAdminItems = collect(MenuHelper::menuUntukPeran('super_admin'))->flatMap(fn ($g) => $g['item']);
        $this->assertNotNull($menuSuperAdminItems->firstWhere('kunci', 'tagihan'));
        $masterDataItem = $menuSuperAdminItems->firstWhere('kunci', 'master-data');
        $this->assertNotNull(collect($masterDataItem['sub_items'] ?? [])->firstWhere('kunci', 'master-tagihan'));
    }

    /**
     * Ekstrak seluruh sheet XML dari binary file .xlsx menggunakan ZipArchive.
     *
     * @return array<string, string>
     */
    protected function bacaXlsxSheets(string $binary): array
    {
        $temp = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        file_put_contents($temp, $binary);

        $zip = new ZipArchive;
        $hasil = $zip->open($temp);
        $this->assertTrue($hasil === true, 'Binary ekspor bukan arsip ZIP/XLSX yang valid.');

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

    protected function buatPengguna(PeranKode $peran, string $nama, StatusAkun $status = StatusAkun::Aktif): User
    {
        $user = User::factory()->create([
            'nama' => $nama,
            'status_akun' => $status->value,
        ]);
        $user->tetapkanPeran($peran);

        return $user;
    }

    protected function buatMahasiswa(
        Prodi $prodi,
        string $angkatan,
        string $nim,
        string $nama,
        StatusAkun $status = StatusAkun::Aktif,
    ): User {
        $user = $this->buatPengguna(PeranKode::Mahasiswa, $nama, $status);

        ProfilMahasiswa::factory()->create([
            'user_id' => $user->id,
            'prodi_id' => $prodi->id,
            'angkatan' => $angkatan,
            'nim' => $nim,
        ]);

        return $user->load('profilMahasiswa');
    }
}
