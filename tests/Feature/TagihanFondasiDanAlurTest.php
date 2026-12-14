<?php

namespace Tests\Feature;

use App\Enums\KategoriNomorSurat;
use App\Enums\KategoriTagihan;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusTagihanMahasiswa;
use App\Models\Berkas;
use App\Models\MasterItemTagihan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\RekeningTagihanProdi;
use App\Models\Tagihan;
use App\Models\TagihanMahasiswa;
use App\Models\User;
use App\Notifications\AksesTagihanDibukaKembali;
use App\Notifications\PembayaranTagihanDikirim;
use App\Services\BerkasService;
use App\Services\PenomoranService;
use App\Services\TagihanService;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TagihanFondasiDanAlurTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $dekan;

    protected User $wadek;

    protected Prodi $prodiElektro;

    protected Prodi $prodiInformatika;

    protected PeriodeAkademik $periodeAktif;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
        ]);

        $this->superAdmin = $this->buatPengguna(PeranKode::SuperAdmin, 'Super Admin Tagihan');
        $this->adminFakultas = $this->buatPengguna(PeranKode::AdminFakultas, 'Admin Fakultas Tagihan');
        $this->dekan = $this->buatPengguna(PeranKode::Dekan, 'Dekan Tagihan');
        $this->wadek = $this->buatPengguna(PeranKode::WakilDekan, 'Wakil Dekan Tagihan');

        $this->prodiElektro = Prodi::where('nama', 'Teknik Elektro')->firstOrFail();
        $this->prodiInformatika = Prodi::where('nama', 'Informatika')->firstOrFail();

        $this->periodeAktif = PeriodeAkademik::factory()->aktif()->create([
            'nama' => 'Ganjil 2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
        ]);
    }

    public function test_crud_master_data_tagihan_dan_otorisasi_peran(): void
    {
        $mahasiswa = $this->buatMahasiswa($this->prodiElektro, '2024', '241013001', 'Mahasiswa Uji');

        // Mahasiswa ditolak akses Master Data Tagihan
        $this->actingAs($mahasiswa)
            ->get(route('dasbor.super-admin.master-data.tagihan'))
            ->assertForbidden();

        // Dekan & Wakil Dekan boleh melihat (200), namun ditolak saat mutasi (403)
        $this->actingAs($this->dekan)
            ->get(route('dasbor.super-admin.master-data.tagihan'))
            ->assertOk();

        $this->actingAs($this->wadek)
            ->post(route('dasbor.super-admin.master-data.tagihan.rekening-prodi.store'), [
                'prodi_id' => $this->prodiElektro->id,
                'nama_bank' => 'BRI',
                'nomor_rekening' => '123456',
                'atas_nama_rekening' => 'Lab Elektro',
            ])
            ->assertForbidden();

        // Admin Fakultas sukses CRUD rekening prodi dan master item tarif
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.super-admin.master-data.tagihan.rekening-prodi.store'), [
                'prodi_id' => $this->prodiElektro->id,
                'nama_bank' => 'BRI',
                'nomor_rekening' => '0011-2233-4455',
                'atas_nama_rekening' => 'Laboratorium Teknik Elektro',
                'aktif' => '1',
            ])
            ->assertRedirect();

        $rekening = RekeningTagihanProdi::where('prodi_id', $this->prodiElektro->id)->firstOrFail();
        $this->assertSame('0011-2233-4455', $rekening->nomor_rekening);

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.super-admin.master-data.tagihan.item.store'), [
                'prodi_id' => $this->prodiElektro->id,
                'kategori' => KategoriTagihan::Praktikum->value,
                'nama_item' => 'Praktikum Rangkaian Listrik',
                'nominal_default' => 25000,
                'urutan' => 1,
                'aktif' => '1',
            ])
            ->assertRedirect();

        $item = MasterItemTagihan::firstOrFail();

        $this->actingAs($this->superAdmin)
            ->put(route('dasbor.super-admin.master-data.tagihan.item.update', $item), [
                'prodi_id' => $this->prodiElektro->id,
                'kategori' => KategoriTagihan::Praktikum->value,
                'nama_item' => 'Praktikum Rangkaian Listrik II',
                'nominal_default' => 30000,
                'urutan' => 2,
                'aktif' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('master_item_tagihan', [
            'id' => $item->id,
            'nama_item' => 'Praktikum Rangkaian Listrik II',
            'nominal_default' => 30000,
        ]);

        $this->actingAs($this->adminFakultas)
            ->delete(route('dasbor.super-admin.master-data.tagihan.item.destroy', $item))
            ->assertRedirect();

        $this->assertDatabaseMissing('master_item_tagihan', ['id' => $item->id]);
    }

    public function test_buat_tagihan_praktikum_filter_prodi_angkatan_aktif_tambahan_kecuali_dan_snapshot(): void
    {
        $mhsAktif1 = $this->buatMahasiswa($this->prodiElektro, '2024', '241013001', 'Rani Erlangga');
        $mhsAktif2Dikecualikan = $this->buatMahasiswa($this->prodiElektro, '2024', '241013002', 'Budi Dikecualikan');
        $mhsMenunggu = $this->buatMahasiswa($this->prodiElektro, '2024', '241013003', 'Calon Menunggu', StatusAkun::Menunggu);
        $mhsNonaktif = $this->buatMahasiswa($this->prodiElektro, '2024', '241013004', 'Akun Nonaktif', StatusAkun::Nonaktif);
        $mhsLintasAngkatan = $this->buatMahasiswa($this->prodiElektro, '2022', '221013010', 'Senior Susulan');
        $mhsProdiLain = $this->buatMahasiswa($this->prodiInformatika, '2024', '241014001', 'Mahasiswa Informatika');

        $masterItem = MasterItemTagihan::create([
            'prodi_id' => $this->prodiElektro->id,
            'kategori' => KategoriTagihan::Praktikum,
            'nama_item' => 'Praktikum Elektronika Dasar',
            'nominal_default' => 75000,
            'urutan' => 1,
            'aktif' => true,
        ]);

        // Kirim tambahan lintas angkatan 2x dan kecualikan mhsAktif2 untuk uji deduplikasi & pengecualian
        $response = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.tagihan.store'), [
                'kategori' => KategoriTagihan::Praktikum->value,
                'judul' => 'Praktikum Elektro Ganjil 2026',
                'periode_akademik_id' => $this->periodeAktif->id,
                'batas_bayar' => now('Asia/Makassar')->addDays(7)->toDateString(),
                'prodi_ids' => [$this->prodiElektro->id],
                'angkatan' => ['2024'],
                'tambahan_user_ids' => [$mhsLintasAngkatan->id, $mhsLintasAngkatan->id],
                'dikecualikan_user_ids' => [$mhsAktif2Dikecualikan->id],
                'prodi' => [
                    $this->prodiElektro->id => [
                        'prodi_id' => $this->prodiElektro->id,
                        'nama_bank' => 'BRI',
                        'nomor_rekening' => '1122-3344-5566',
                        'atas_nama_rekening' => 'Lab Teknik Elektro',
                        'items' => [
                            ['nama_item' => $masterItem->nama_item, 'nominal' => 75000],
                            ['nama_item' => 'Praktikum Rangkaian Listrik', 'nominal' => 25000],
                        ],
                    ],
                ],
            ]);

        $tagihan = Tagihan::firstOrFail();
        $response->assertRedirect(route('dasbor.tagihan.show', $tagihan));

        $penerimaIds = TagihanMahasiswa::where('tagihan_id', $tagihan->id)->pluck('user_id')->all();
        $this->assertEqualsCanonicalizing([$mhsAktif1->id, $mhsLintasAngkatan->id], $penerimaIds);
        $this->assertNotContains($mhsAktif2Dikecualikan->id, $penerimaIds);
        $this->assertNotContains($mhsMenunggu->id, $penerimaIds);
        $this->assertNotContains($mhsNonaktif->id, $penerimaIds);
        $this->assertNotContains($mhsProdiLain->id, $penerimaIds);

        // Ubah harga di master item: snapshot tagihan mahasiswa yang sudah terbit tidak boleh ikut berubah
        $masterItem->update(['nominal_default' => 999000]);

        $tm = TagihanMahasiswa::where('tagihan_id', $tagihan->id)
            ->where('user_id', $mhsAktif1->id)
            ->firstOrFail();

        $this->assertSame(100000, $tm->nominal_total);
        $this->assertCount(2, $tm->rincian_snapshot);
    }

    public function test_buat_tagihan_skripsi_selalu_mengunci_rekening_fakultas_mandiri(): void
    {
        $mhs = $this->buatMahasiswa($this->prodiElektro, '2022', '221013001', 'Mahasiswa Skripsi');

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.tagihan.store'), [
                'kategori' => KategoriTagihan::Skripsi->value,
                'judul' => 'Tagihan Skripsi Ganjil 2026',
                'periode_akademik_id' => $this->periodeAktif->id,
                'batas_bayar' => now('Asia/Makassar')->addDays(10)->toDateString(),
                'prodi_ids' => [$this->prodiElektro->id],
                'angkatan' => ['2022'],
                'prodi' => [
                    $this->prodiElektro->id => [
                        'prodi_id' => $this->prodiElektro->id,
                        // Kirim rekening palsu untuk memastikan server tetap mengunci ke rekening Fakultas
                        'nama_bank' => 'Bank Palsu',
                        'nomor_rekening' => '999-999-999',
                        'atas_nama_rekening' => 'Rekening Palsu',
                        'items' => [
                            ['nama_item' => 'Pembayaran Skripsi', 'nominal' => 500000],
                        ],
                    ],
                ],
            ])
            ->assertRedirect();

        $tagihan = Tagihan::where('kategori', KategoriTagihan::Skripsi->value)->firstOrFail();
        $tp = $tagihan->tagihanProdi()->firstOrFail();

        $this->assertSame('Bank Mandiri', $tp->nama_bank);
        $this->assertSame('161-00-0766375-5', $tp->nomor_rekening);
        $this->assertSame('Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa', $tp->atas_nama_rekening);

        // Pastikan halaman mahasiswa menampilkan rekening terkunci beserta nilai salin angka saja
        $tm = TagihanMahasiswa::where('tagihan_id', $tagihan->id)->firstOrFail();
        $this->actingAs($mhs)
            ->get(route('dasbor.mahasiswa.tagihan.show', $tm))
            ->assertOk()
            ->assertSee('161-00-0766375-5')
            ->assertSee('data-nilai-salin="1610007663755"', false);
    }

    public function test_mahasiswa_skripsi_wajib_tiga_berkas_revisi_terjaga_dan_akses_lintas_mahasiswa_ditolak(): void
    {
        Notification::fake();

        $mhs = $this->buatMahasiswa($this->prodiElektro, '2024', '241013009', 'Mahasiswa Pembayar');
        $mhsLain = $this->buatMahasiswa($this->prodiElektro, '2024', '241013010', 'Mahasiswa Lain');

        $tagihan = app(TagihanService::class)->buatTagihan([
            'kategori' => KategoriTagihan::Skripsi->value,
            'judul' => 'Skripsi Gelombang 1',
            'periode_akademik_id' => $this->periodeAktif->id,
            'batas_bayar' => now('Asia/Makassar')->addDays(7)->toDateString(),
            'angkatan' => ['2024'],
            'prodi' => [
                $this->prodiElektro->id => [
                    'prodi_id' => $this->prodiElektro->id,
                    'items' => [['nama_item' => 'Pembayaran Skripsi', 'nominal' => 500000]],
                ],
            ],
        ], $this->adminFakultas);

        $tm = TagihanMahasiswa::where('tagihan_id', $tagihan->id)
            ->where('user_id', $mhs->id)
            ->firstOrFail();

        // Skripsi tanpa Bukti Screenshot SIAKAD harus ditolak validasi
        $this->actingAs($mhs)
            ->post(route('dasbor.mahasiswa.tagihan.bayar', $tm), [
                'tanggal_transfer' => now('Asia/Makassar')->toDateString(),
                'berkas_krs' => UploadedFile::fake()->create('krs_skripsi.pdf', 150, 'application/pdf'),
                'berkas_bukti_transfer' => UploadedFile::fake()->image('bukti_mandiri.png'),
            ])
            ->assertSessionHasErrors('berkas_bukti_siakad');

        // Unggah lengkap 3 berkas untuk Skripsi
        $this->actingAs($mhs)
            ->post(route('dasbor.mahasiswa.tagihan.bayar', $tm), [
                'tanggal_transfer' => now('Asia/Makassar')->toDateString(),
                'berkas_krs' => UploadedFile::fake()->create('krs_skripsi.pdf', 150, 'application/pdf'),
                'berkas_bukti_transfer' => UploadedFile::fake()->image('bukti_mandiri.png'),
                'berkas_bukti_siakad' => UploadedFile::fake()->image('bukti_siakad_ta.png'),
            ])
            ->assertRedirect(route('dasbor.mahasiswa.tagihan.show', $tm));

        $tm->refresh();
        $this->assertSame(StatusTagihanMahasiswa::MenungguVerifikasi, $tm->status);
        $this->assertNotNull($tm->berkas_krs_id);
        $this->assertNotNull($tm->berkas_bukti_transfer_id);
        $this->assertNotNull($tm->berkas_bukti_siakad_id);

        $krsLamaId = $tm->berkas_krs_id;
        $buktiLamaId = $tm->berkas_bukti_transfer_id;
        $siakadLamaId = $tm->berkas_bukti_siakad_id;

        Notification::assertSentTo($this->adminFakultas, PembayaranTagihanDikirim::class);

        // Mahasiswa lain ditolak melihat tagihan maupun ketiga berkas milik $mhs (403)
        $this->actingAs($mhsLain)
            ->get(route('dasbor.mahasiswa.tagihan.show', $tm))
            ->assertForbidden();

        $this->actingAs($mhsLain)
            ->get(route('berkas.lihat', $krsLamaId))
            ->assertForbidden();

        $this->actingAs($mhsLain)
            ->get(route('berkas.lihat', $siakadLamaId))
            ->assertForbidden();

        // Cron pembersih berkas yatim tidak boleh menghapus berkas tagihan (termasuk bukti SIAKAD)
        $this->assertSame(0, app(BerkasService::class)->bersihkanBerkasYatim(0));
        $this->assertNotNull(Berkas::find($krsLamaId));
        $this->assertNotNull(Berkas::find($siakadLamaId));

        // Admin mengembalikan revisi -> mahasiswa unggah ulang -> berkas baru dibuat & berkas lama tetap tersimpan
        app(TagihanService::class)->kembalikanRevisi($tm, 'Bukti transfer buram, mohon unggah ulang.', $this->adminFakultas);

        $this->actingAs($mhs)
            ->post(route('dasbor.mahasiswa.tagihan.bayar', $tm), [
                'tanggal_transfer' => now('Asia/Makassar')->toDateString(),
                'berkas_krs' => UploadedFile::fake()->create('krs_skripsi_v2.pdf', 160, 'application/pdf'),
                'berkas_bukti_transfer' => UploadedFile::fake()->image('bukti_mandiri_v2.png'),
                'berkas_bukti_siakad' => UploadedFile::fake()->image('bukti_siakad_ta_v2.png'),
            ])
            ->assertRedirect();

        $tm->refresh();
        $this->assertSame(StatusTagihanMahasiswa::MenungguVerifikasi, $tm->status);
        $this->assertNotSame($krsLamaId, $tm->berkas_krs_id);
        $this->assertNotSame($buktiLamaId, $tm->berkas_bukti_transfer_id);
        $this->assertNotSame($siakadLamaId, $tm->berkas_bukti_siakad_id);
        $this->assertNotNull(Berkas::find($krsLamaId));
        $this->assertNotNull(Berkas::find($buktiLamaId));
        $this->assertNotNull(Berkas::find($siakadLamaId));
    }

    public function test_penutupan_otomatis_tidak_bayar_dan_buka_kembali_akses_satuan_serta_batch(): void
    {
        Notification::fake();

        $mhsBelumLunas = $this->buatMahasiswa($this->prodiElektro, '2024', '241013011', 'Mhs Lewat Batas 1');
        $mhsRevisi = $this->buatMahasiswa($this->prodiElektro, '2024', '241013012', 'Mhs Lewat Batas 2');
        $mhsMenunggu = $this->buatMahasiswa($this->prodiElektro, '2024', '241013013', 'Mhs Sudah Kirim');

        $tagihan = app(TagihanService::class)->buatTagihan([
            'kategori' => KategoriTagihan::Praktikum->value,
            'judul' => 'Praktikum Tenggat Ketat',
            'periode_akademik_id' => $this->periodeAktif->id,
            'batas_bayar' => now('Asia/Makassar')->subDay()->toDateString(),
            'angkatan' => ['2024'],
            'prodi' => [
                $this->prodiElektro->id => [
                    'prodi_id' => $this->prodiElektro->id,
                    'nama_bank' => 'BNI',
                    'nomor_rekening' => '7788-9900',
                    'atas_nama_rekening' => 'Lab Elektro',
                    'items' => [['nama_item' => 'Praktikum Mikroprosesor', 'nominal' => 45000]],
                ],
            ],
        ], $this->adminFakultas);

        $tmBelum = TagihanMahasiswa::where('tagihan_id', $tagihan->id)->where('user_id', $mhsBelumLunas->id)->firstOrFail();
        $tmRevisi = TagihanMahasiswa::where('tagihan_id', $tagihan->id)->where('user_id', $mhsRevisi->id)->firstOrFail();
        $tmMenunggu = TagihanMahasiswa::where('tagihan_id', $tagihan->id)->where('user_id', $mhsMenunggu->id)->firstOrFail();

        $tmRevisi->update(['status' => StatusTagihanMahasiswa::PerluRevisi]);
        $tmMenunggu->update(['status' => StatusTagihanMahasiswa::MenungguVerifikasi]);

        // Jalankan command penutupan otomatis
        $this->artisan('frs:tutup-tagihan-kedaluwarsa')->assertSuccessful();

        $tmBelum->refresh();
        $tmRevisi->refresh();
        $tmMenunggu->refresh();

        $this->assertSame(StatusTagihanMahasiswa::TidakBayar, $tmBelum->status);
        $this->assertSame(StatusTagihanMahasiswa::TidakBayar, $tmRevisi->status);
        $this->assertSame(StatusTagihanMahasiswa::MenungguVerifikasi, $tmMenunggu->status);

        // Mahasiswa berstatus Tidak Bayar ditolak mengirim pembayaran
        $this->actingAs($mhsBelumLunas)
            ->post(route('dasbor.mahasiswa.tagihan.bayar', $tmBelum), [
                'tanggal_transfer' => now('Asia/Makassar')->toDateString(),
                'berkas_krs' => UploadedFile::fake()->create('krs.pdf', 100, 'application/pdf'),
                'berkas_bukti_transfer' => UploadedFile::fake()->image('bukti.png'),
            ])
            ->assertSessionHasErrors('tagihan');

        // Admin membuka akses bayar secara batch dengan batas bayar khusus baru
        $batasKhusus = now('Asia/Makassar')->addDays(5)->toDateString();
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.tagihan.buka-akses', $tagihan), [
                'penerima_ids' => [$tmBelum->uuid, $tmRevisi->uuid],
                'batas_bayar_khusus' => $batasKhusus,
                'alasan' => 'Dispensasi perpanjangan waktu pembayaran',
            ])
            ->assertRedirect();

        $tmBelum->refresh();
        $tmRevisi->refresh();
        $this->assertSame(StatusTagihanMahasiswa::BelumLunas, $tmBelum->status);
        $this->assertSame(StatusTagihanMahasiswa::BelumLunas, $tmRevisi->status);
        $this->assertSame($batasKhusus, $tmBelum->batas_bayar_khusus?->toDateString());

        Notification::assertSentTo($mhsBelumLunas, AksesTagihanDibukaKembali::class);
        Notification::assertSentTo($mhsRevisi, AksesTagihanDibukaKembali::class);

        // Setelah dibuka kembali, mahasiswa berhasil mengirim bukti pembayaran
        $this->actingAs($mhsBelumLunas)
            ->post(route('dasbor.mahasiswa.tagihan.bayar', $tmBelum), [
                'tanggal_transfer' => now('Asia/Makassar')->toDateString(),
                'berkas_krs' => UploadedFile::fake()->create('krs.pdf', 100, 'application/pdf'),
                'berkas_bukti_transfer' => UploadedFile::fake()->image('bukti.png'),
            ])
            ->assertRedirect(route('dasbor.mahasiswa.tagihan.show', $tmBelum));

        $this->assertSame(StatusTagihanMahasiswa::MenungguVerifikasi, $tmBelum->fresh()->status);
    }

    public function test_penomoran_kwitansi_pa_dan_sr_berbagi_satu_deret_kategori_keuangan_terpisah(): void
    {
        $penomoran = app(PenomoranService::class);

        $nomorSuratPermohonan = $penomoran->alokasiNomor(KodeSurat::SPP);
        $nomorDisposisiPeminjaman = $penomoran->alokasiNomor(KodeSurat::DISP);
        $nomorPa1 = $penomoran->alokasiNomor(KodeSurat::PA);
        $nomorSr2 = $penomoran->alokasiNomor(KodeSurat::SR);
        $nomorPa3 = $penomoran->alokasiNomor(KodeSurat::PA);

        $this->assertStringStartsWith('0001/UTS/FRS/SPP/', $nomorSuratPermohonan);
        $this->assertStringStartsWith('0001/UTS/FRS/DISP/', $nomorDisposisiPeminjaman);
        $this->assertStringStartsWith('0001/UTS/FRS/PA/', $nomorPa1);
        $this->assertStringStartsWith('0002/UTS/FRS/SR/', $nomorSr2);
        $this->assertStringStartsWith('0003/UTS/FRS/PA/', $nomorPa3);
        $this->assertSame(KategoriNomorSurat::Keuangan, $penomoran->kategoriUntuk(KodeSurat::PA));
        $this->assertSame(KategoriNomorSurat::Keuangan, $penomoran->kategoriUntuk(KodeSurat::SR));
    }

    public function test_tampilan_halaman_dan_endpoint_json_tagihan_berfungsi_dengan_benar(): void
    {
        $mhs = $this->buatMahasiswa($this->prodiElektro, '2024', '241013099', 'Rani Tampilan');

        $tagihan = app(TagihanService::class)->buatTagihan([
            'kategori' => KategoriTagihan::Praktikum->value,
            'judul' => 'Praktikum Tampilan UI',
            'periode_akademik_id' => $this->periodeAktif->id,
            'angkatan' => ['2024'],
            'prodi' => [
                $this->prodiElektro->id => [
                    'prodi_id' => $this->prodiElektro->id,
                    'nama_bank' => 'Bank Mandiri',
                    'nomor_rekening' => '111-222-333',
                    'atas_nama_rekening' => 'Lab Elektro',
                    'items' => [['nama_item' => 'Praktikum UI', 'nominal' => 25000]],
                ],
            ],
        ], $this->adminFakultas);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.super-admin.master-data'))
            ->assertOk()
            ->assertSee('Master Data Tagihan');

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.tagihan.index'))
            ->assertOk()
            ->assertSee('Praktikum Tampilan UI');

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.tagihan.index', ['tab' => 'daftar']))
            ->assertOk()
            ->assertSee('Praktikum Tampilan UI');

        $responBuat = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.tagihan.create'))
            ->assertOk()
            ->assertSee('Buat Tagihan Baru')
            ->assertSee('x-data="formBuatTagihan(', false)
            ->assertDontSee('[data-field-error=\"true\"]', false)
            ->assertSee('Info &amp; Prodi', false)
            ->assertSee('Angkatan &amp; Penerima', false)
            ->assertSee('Tarif &amp; Rekening', false)
            ->assertSee('Tinjau &amp; Terbitkan', false)
            ->assertSee('(Opsional)')
            ->assertSee('Mahasiswa Dikecualikan')
            ->assertSee('Masukkan kembali')
            ->assertSee('masukkanKembali(', false)
            ->assertDontSee('Jika lewat tanggal ini, mahasiswa yang belum membayar otomatis ditutup (Tidak Bayar).');

        $this->assertMatchesRegularExpression('/<div\s+class="space-y-6"\s+x-data="formBuatTagihan\([^"]*\)"\s*>/', $responBuat->getContent());

        // Saat validasi gagal di langkah 3, form kembali langsung ke langkah 3 dengan pesan galat & nilai lama terjaga
        $this->actingAs($this->adminFakultas)
            ->from(route('dasbor.tagihan.create'))
            ->followingRedirects()
            ->post(route('dasbor.tagihan.store'), [
                'kategori' => KategoriTagihan::Praktikum->value,
                'judul' => 'Uji Stepper Gagal',
                'periode_akademik_id' => $this->periodeAktif->id,
                'prodi_ids' => [$this->prodiElektro->id],
                'angkatan' => ['2024'],
                'prodi' => [
                    $this->prodiElektro->id => [
                        'prodi_id' => $this->prodiElektro->id,
                        'nama_bank' => 'Bank Mandiri',
                        'nomor_rekening' => '111-222-333',
                        'atas_nama_rekening' => 'Lab Elektro',
                        'items' => [['nama_item' => 'Praktikum UI', 'nominal' => 0]],
                    ],
                ],
            ])
            ->assertOk()
            ->assertSee('Nominal item minimal Rp 1.')
            ->assertSee('\u0022langkahAwal\u0022:3', false)
            ->assertSee('Uji Stepper Gagal')
            ->assertDontSee('[data-field-error=\"true\"]', false);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.tagihan.show', $tagihan))
            ->assertOk()
            ->assertSee('Rani Tampilan');

        $this->actingAs($this->adminFakultas)
            ->getJson(route('dasbor.tagihan.pratinjau-penerima', [
                'prodi_ids' => [$this->prodiElektro->id],
                'angkatan' => ['2024'],
            ]))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('dikecualikan', []);

        $this->actingAs($this->adminFakultas)
            ->getJson(route('dasbor.tagihan.pratinjau-penerima', [
                'prodi_ids' => [$this->prodiElektro->id],
                'angkatan' => ['2024'],
                'dikecualikan_user_ids' => [$mhs->id],
            ]))
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonCount(1, 'dikecualikan')
            ->assertJsonPath('dikecualikan.0.id', $mhs->id)
            ->assertJsonPath('dikecualikan.0.nim', '241013099')
            ->assertJsonPath('dikecualikan.0.sumber', 'batch');

        $this->actingAs($this->adminFakultas)
            ->getJson(route('dasbor.tagihan.cari-mahasiswa', [
                'prodi_ids' => [$this->prodiElektro->id],
                'q' => '241013099',
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($mhs)
            ->get(route('dasbor.mahasiswa.tagihan.index'))
            ->assertOk()
            ->assertSee('Praktikum Tampilan UI')
            ->assertSee('data-nilai-salin="111222333"', false);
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
