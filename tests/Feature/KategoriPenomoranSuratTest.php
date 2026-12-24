<?php

namespace Tests\Feature;

use App\Enums\KategoriNomorSurat;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Models\Dokumen;
use App\Models\Inventaris;
use App\Models\KategoriInventaris;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PenghitungNomorSurat;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\PeminjamanInventarisService;
use App\Services\PeminjamanRuanganService;
use App\Services\PenerbitanService;
use App\Services\PenomoranService;
use Carbon\Carbon;
use Database\Seeders\KategoriInventarisSeeder;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\MenyiapkanSwafotoInventaris;
use Tests\TestCase;

class KategoriPenomoranSuratTest extends TestCase
{
    use MenyiapkanSwafotoInventaris;
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $adminFakultas;

    protected User $dekan;

    protected Layanan $layananAktifKuliah;

    protected Layanan $layananGedung;

    protected Ruangan $ruangSeminar;

    protected Inventaris $proyektor;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
            RuanganSeeder::class,
            KategoriInventarisSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $prodi = Prodi::firstOrFail();

        $this->adminFakultas = User::factory()->create(['name' => 'Admin Fakultas Uji']);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->dekan = User::factory()->create(['name' => 'Muhamad Hidayat, Ph.D']);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $this->dekan->id,
            'nip_nidn' => '0803097102',
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
        ]);

        $this->mahasiswa = User::factory()->create(['name' => 'Mahasiswa Uji Penomoran']);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '241001099',
            'prodi_id' => $prodi->id,
            'angkatan' => '2024',
            'no_wa' => '081234567890',
        ]);

        $this->layananAktifKuliah = Layanan::where('kode', '09')->firstOrFail();
        $this->layananGedung = Layanan::where('kode', '05_peminjaman_gedung')->firstOrFail();
        $this->ruangSeminar = Ruangan::where('nama', 'Seminar Fakultas')->firstOrFail();

        $kategori = KategoriInventaris::firstOrFail();
        $this->proyektor = Inventaris::create([
            'kode' => 'INV-KAT-001',
            'nama' => 'Proyektor Uji Kategori',
            'kategori_id' => $kategori->id,
            'ruangan_id' => $this->ruangSeminar->id,
            'total' => 5,
            'tersedia' => 5,
            'aktif' => true,
        ]);
    }

    public function test_empat_kategori_surat_memiliki_deret_terpisah_dan_reset_per_tahun_kalender(): void
    {
        $penomoran = app(PenomoranService::class);
        $tglDes2026 = Carbon::create(2026, 12, 7, 10, 0, 0, 'Asia/Makassar');

        // Permohonan mencakup SPP, OB, PP (gedung luar), dan PIK (izin kegiatan)
        $this->assertSame('0001/UTS/FRS/SPP/XII/2026', $penomoran->alokasiNomor(KodeSurat::SPP, $tglDes2026));
        $this->assertSame('0002/UTS/FRS/OB/XII/2026', $penomoran->alokasiNomor(KodeSurat::OB, $tglDes2026));
        $this->assertSame('0003/UTS/FRS/PP/XII/2026', $penomoran->alokasiNomor(KodeSurat::PP, $tglDes2026));
        $this->assertSame('0004/UTS/FRS/PIK/XII/2026', $penomoran->alokasiNomor(KodeSurat::PIK, $tglDes2026));

        // Peminjaman khusus disposisi ruangan & inventaris fakultas (DISP)
        $this->assertSame('0001/UTS/FRS/DISP/XII/2026', $penomoran->alokasiNomor(KodeSurat::DISP, $tglDes2026));

        // SKL memiliki deret tersendiri dengan format SKL baku
        $this->assertSame(
            '0001/UTS/FRS/SKL.Ganjil.2026-2027/XII/2026',
            $penomoran->alokasiNomor(KodeSurat::SKL, $tglDes2026, '{nomor}/UTS/FRS/SKL.Ganjil.2026-2027/{bulan_romawi}/{tahun}')
        );

        // Keuangan khusus kwitansi pembayaran (PA & SR)
        $this->assertSame('0001/UTS/FRS/PA/XII/2026', $penomoran->alokasiNomor(KodeSurat::PA, $tglDes2026));
        $this->assertSame('0002/UTS/FRS/SR/XII/2026', $penomoran->alokasiNomor(KodeSurat::SR, $tglDes2026));

        $this->assertSame(
            4,
            (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Permohonan->value)->where('tahun', 2026)->value('nomor_terakhir')
        );
        $this->assertSame(
            1,
            (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Peminjaman->value)->where('tahun', 2026)->value('nomor_terakhir')
        );
        $this->assertSame(
            1,
            (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Skl->value)->where('tahun', 2026)->value('nomor_terakhir')
        );
        $this->assertSame(
            2,
            (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Keuangan->value)->where('tahun', 2026)->value('nomor_terakhir')
        );

        // Pergantian tahun kalender ke Januari 2027 (meski masih TA Ganjil 2026/2027) mereset semua deret ke 0001
        $tglJan2027 = Carbon::create(2027, 1, 5, 9, 0, 0, 'Asia/Makassar');
        $this->assertSame('0001/UTS/FRS/SPP/I/2027', $penomoran->alokasiNomor(KodeSurat::SPP, $tglJan2027));
        $this->assertSame('0001/UTS/FRS/DISP/I/2027', $penomoran->alokasiNomor(KodeSurat::DISP, $tglJan2027));
        $this->assertSame(
            '0001/UTS/FRS/SKL.Ganjil.2026-2027/I/2027',
            $penomoran->alokasiNomor(KodeSurat::SKL, $tglJan2027, '{nomor}/UTS/FRS/SKL.Ganjil.2026-2027/{bulan_romawi}/{tahun}')
        );
        $this->assertSame('0001/UTS/FRS/PA/I/2027', $penomoran->alokasiNomor(KodeSurat::PA, $tglJan2027));

        // Pergantian periode akademik di tahun kalender 2027 yang sama TIDAK mereset deret 2027
        $periode2027 = PeriodeAkademik::factory()->create([
            'nama' => 'Ganjil 2027/2028',
            'tahun_mulai' => 2027,
            'tahun_selesai' => 2028,
            'semester' => 'ganjil',
            'tanggal_mulai' => '2027-09-01',
            'tanggal_selesai' => '2028-01-31',
        ]);
        $periode2027->aktifkan();

        $tglSep2027 = Carbon::create(2027, 9, 15, 9, 0, 0, 'Asia/Makassar');
        $this->assertSame('0002/UTS/FRS/PP/IX/2027', $penomoran->alokasiNomor(KodeSurat::PP, $tglSep2027));
        $this->assertSame('0002/UTS/FRS/DISP/IX/2027', $penomoran->alokasiNomor(KodeSurat::DISP, $tglSep2027));
    }

    public function test_peminjaman_gedung_gabungan_menyatukan_pp_dan_pik_pada_kategori_permohonan(): void
    {
        $penerbitan = app(PenerbitanService::class);

        $pengajuanPermohonan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananAktifKuliah->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '241001099',
                    'prodi' => 'Teknik Informatika',
                    'semester' => 'V (Lima)',
                    'angkatan' => '2024',
                    'tahun_akademik' => '2026/2027 Ganjil',
                ],
            ],
        ]);
        $dokPermohonan = $penerbitan->terbitkan($pengajuanPermohonan, $this->adminFakultas);
        $this->assertSame(1, $dokPermohonan->nomor_urut);
        $this->assertSame(KategoriNomorSurat::Permohonan, $dokPermohonan->kategori_nomor);

        $pengajuanGedung = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananGedung->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '241001099',
                    'prodi' => 'Teknik Informatika',
                ],
                'data_form' => [
                    'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
                    'jenis_pemohon' => 'Ormawa',
                    'nama_ormawa' => 'HIMATIF',
                    'nomor_surat_ormawa' => '010/HIMATIF/XII/2026',
                    'no_hp' => '081234567890',
                    'nama_gedung' => 'Gedung Rektorat',
                    'ruangan_digunakan' => 'Aula Utama',
                    'agenda_kegiatan' => 'Seminar Fakultas',
                    'tanggal_mulai' => '2026-12-20',
                    'tanggal_selesai' => '2026-12-20',
                    'waktu_mulai' => '08.00',
                    'waktu_selesai' => '12.00',
                    'jenis_tujuan_gedung' => PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
                ],
            ],
        ]);

        $hasilGedung = $penerbitan->terbitkanPeminjamanGedungAtomik($pengajuanGedung, $this->adminFakultas);
        $dokPP = $hasilGedung->dokumenPengantar;
        $dokPIK = $hasilGedung->dokumenIzin;

        $this->assertNotNull($dokPP);
        $this->assertNotNull($dokPIK);
        $this->assertSame(KategoriNomorSurat::Permohonan, $dokPP->kategori_nomor);
        $this->assertSame(2, $dokPP->nomor_urut);
        $this->assertStringStartsWith('0002/UTS/FRS/PP/', $dokPP->nomor_surat);

        $this->assertSame(KategoriNomorSurat::Permohonan, $dokPIK->kategori_nomor);
        $this->assertSame(3, $dokPIK->nomor_urut);
        $this->assertStringStartsWith('0003/UTS/FRS/PIK/', $dokPIK->nomor_surat);

        $tahunAktif = (int) now('Asia/Makassar')->year;
        $this->assertSame(
            0,
            (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Peminjaman->value)->where('tahun', $tahunAktif)->value('nomor_terakhir')
        );
    }

    public function test_peminjaman_gedung_izin_saja_hanya_menaikkan_kategori_permohonan(): void
    {
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananGedung->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '241001099',
                    'prodi' => 'Teknik Informatika',
                ],
                'data_form' => [
                    'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_IZIN_SAJA,
                    'jenis_pemohon' => 'Perorangan',
                    'tempat_kegiatan' => 'Lapangan Kampus',
                    'agenda_kegiatan' => 'Bazar Mahasiswa',
                    'tanggal_mulai' => '2026-12-21',
                    'tanggal_selesai' => '2026-12-21',
                    'waktu_mulai' => '08.00',
                    'waktu_selesai' => '16.00',
                ],
            ],
        ]);

        $hasil = app(PenerbitanService::class)->terbitkanPeminjamanGedungAtomik($pengajuan, $this->adminFakultas);

        $this->assertNull($hasil->dokumen_pengantar_id);
        $this->assertNotNull($hasil->dokumenIzin);
        $this->assertSame(KategoriNomorSurat::Permohonan, $hasil->dokumenIzin->kategori_nomor);
        $this->assertSame(1, $hasil->dokumenIzin->nomor_urut);
        $this->assertSame(
            0,
            (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Peminjaman->value)->where('tahun', 2026)->value('nomor_terakhir')
        );
    }

    public function test_peminjaman_ruangan_dan_inventaris_fakultas_terpisah_dari_gedung_luar_pp_dan_pik(): void
    {
        $ruanganService = app(PeminjamanRuanganService::class);
        $inventarisService = app(PeminjamanInventarisService::class);
        $penerbitan = app(PenerbitanService::class);

        $pRuangan = $ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => now('Asia/Makassar')->addDays(2)->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Rapat Proyek',
            'kategori' => 'pribadi',
        ]);
        $ruanganService->setujui($pRuangan, $this->adminFakultas);
        $dokRuangan = $pRuangan->fresh()->dokumen;

        $pInv = $inventarisService->ajukan(
            $this->mahasiswa,
            [
                'tanggal_pinjam' => now('Asia/Makassar')->addDays(2)->toDateString(),
                'rencana_kembali' => now('Asia/Makassar')->addDays(3)->toDateString(),
                'keperluan' => 'Presentasi Proyek',
                'selfie_mulai_berkas_id' => $this->buatBerkasSwafoto($this->mahasiswa)->id,
            ],
            [
                ['inventaris_id' => $this->proyektor->id, 'jumlah' => 1],
            ]
        );
        $inventarisService->setujui($pInv, $this->adminFakultas);
        $dokInv = $pInv->fresh()->dokumen;

        $pengajuanGedung = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananGedung->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '241001099',
                    'prodi' => 'Teknik Informatika',
                ],
                'data_form' => [
                    'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
                    'jenis_pemohon' => 'Perorangan',
                    'nama_gedung' => 'Gedung Rektorat',
                    'ruangan_digunakan' => 'Aula Utama',
                    'agenda_kegiatan' => 'Workshop',
                    'tanggal_mulai' => '2026-12-22',
                    'tanggal_selesai' => '2026-12-22',
                    'jenis_tujuan_gedung' => PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
                ],
            ],
        ]);
        $gedung = $penerbitan->terbitkanPeminjamanGedungAtomik($pengajuanGedung, $this->adminFakultas);

        $this->assertSame(KategoriNomorSurat::Peminjaman, $dokRuangan->kategori_nomor);
        $this->assertSame(1, $dokRuangan->nomor_urut);
        $this->assertStringStartsWith('0001/UTS/FRS/DISP/', $dokRuangan->nomor_surat);

        $this->assertSame(KategoriNomorSurat::Peminjaman, $dokInv->kategori_nomor);
        $this->assertSame(2, $dokInv->nomor_urut);
        $this->assertStringStartsWith('0002/UTS/FRS/DISP/', $dokInv->nomor_surat);

        $this->assertSame(KategoriNomorSurat::Permohonan, $gedung->dokumenPengantar->kategori_nomor);
        $this->assertSame(1, $gedung->dokumenPengantar->nomor_urut);
        $this->assertStringStartsWith('0001/UTS/FRS/PP/', $gedung->dokumenPengantar->nomor_surat);

        $this->assertSame(KategoriNomorSurat::Permohonan, $gedung->dokumenIzin->kategori_nomor);
        $this->assertSame(2, $gedung->dokumenIzin->nomor_urut);
        $this->assertStringStartsWith('0002/UTS/FRS/PIK/', $gedung->dokumenIzin->nomor_surat);
    }

    public function test_rollback_atomik_mengembalikan_counter_semua_kategori(): void
    {
        $penomoran = app(PenomoranService::class);
        $tgl = Carbon::create(2026, 12, 7, 10, 0, 0, 'Asia/Makassar');

        try {
            DB::transaction(function () use ($penomoran, $tgl): void {
                $penomoran->alokasiNomor(KodeSurat::DISP, $tgl, kategori: KategoriNomorSurat::Peminjaman);
                $penomoran->alokasiNomor(KodeSurat::PP, $tgl, kategori: KategoriNomorSurat::Permohonan);
                $penomoran->alokasiNomor(KodeSurat::SKL, $tgl, kategori: KategoriNomorSurat::Skl);

                throw new Exception('Simulasi kegagalan di tengah transaksi.');
            });
        } catch (Exception) {
            // Diabaikan: menguji rollback atomik
        }

        $this->assertSame(
            0,
            (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Peminjaman->value)->where('tahun', 2026)->value('nomor_terakhir')
        );
        $this->assertSame(
            0,
            (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Permohonan->value)->where('tahun', 2026)->value('nomor_terakhir')
        );
        $this->assertSame(
            0,
            (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Skl->value)->where('tahun', 2026)->value('nomor_terakhir')
        );
    }

    public function test_pembatalan_disposisi_lalu_persetujuan_ulang_mengambil_nomor_berikutnya_tanpa_akhiran_revisi(): void
    {
        $ruanganService = app(PeminjamanRuanganService::class);
        $peminjaman = $ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => now('Asia/Makassar')->addDays(3)->toDateString(),
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'keperluan' => 'Sidang Proposal',
            'kategori' => 'pribadi',
        ]);

        $ruanganService->setujui($peminjaman, $this->adminFakultas);
        $dok1 = Dokumen::findOrFail($peminjaman->fresh()->dokumen_id);
        $this->assertSame(1, $dok1->nomor_urut);
        $this->assertStringStartsWith('0001/UTS/FRS/DISP/', $dok1->nomor_surat);

        app(PenerbitanService::class)->batalkanDokumen($dok1, 'Perubahan jadwal ruangan.', $this->adminFakultas);
        $this->assertSame(StatusDokumen::Dibatalkan, $dok1->fresh()->status);

        $ruanganService->setujui($peminjaman->fresh(), $this->adminFakultas);
        $dok2 = Dokumen::findOrFail($peminjaman->fresh()->dokumen_id);

        $this->assertSame(2, $dok2->nomor_urut);
        $this->assertStringStartsWith('0002/UTS/FRS/DISP/', $dok2->nomor_surat);
        $this->assertStringNotContainsString('-R2', $dok2->nomor_surat);
    }

    public function test_filter_arsip_dokumen_admin_dan_dekan_berdasarkan_kategori_dan_kode_tiket(): void
    {
        $penerbitan = app(PenerbitanService::class);
        $ruanganService = app(PeminjamanRuanganService::class);

        $pengajuanPermohonan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananAktifKuliah->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '241001099',
                    'prodi' => 'Teknik Informatika',
                    'semester' => 'V (Lima)',
                    'angkatan' => '2024',
                    'tahun_akademik' => '2026/2027 Ganjil',
                ],
            ],
        ]);
        $dokPermohonan = $penerbitan->terbitkan($pengajuanPermohonan, $this->adminFakultas);

        $pRuangan = $ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => now('Asia/Makassar')->addDays(4)->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Pelatihan Lab',
            'kategori' => 'pribadi',
        ]);
        $ruanganService->setujui($pRuangan, $this->adminFakultas);
        $dokPeminjaman = $pRuangan->fresh()->dokumen;

        $dokSkl = Dokumen::create([
            'uuid' => (string) Str::uuid(),
            'pengajuan_id' => $pengajuanPermohonan->id,
            'jenis_dokumen' => 'Surat Keterangan Lulus',
            'nomor_surat' => '0001/UTS/FRS/SKL.Ganjil.2026-2027/XII/2026',
            'kode_surat' => KodeSurat::SKL,
            'kategori_nomor' => KategoriNomorSurat::Skl,
            'nomor_urut' => 1,
            'tahun' => (int) now('Asia/Makassar')->year,
            'tahun_akademik' => 2026,
            'token_qr' => Str::random(32),
            'hash_sha256' => hash('sha256', 'skl-uji'),
            'path_berkas' => 'dokumen/uji/skl.pdf',
            'ukuran_bita' => 128,
            'penandatangan_snapshot' => ['nama' => 'Dekan'],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $this->adminFakultas->id,
            'diterbitkan_pada' => now('Asia/Makassar'),
        ]);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.dokumen-terbit', ['kategori' => 'permohonan']))
            ->assertOk()
            ->assertSee($dokPermohonan->nomor_surat)
            ->assertDontSee($dokPeminjaman->nomor_surat)
            ->assertDontSee($dokSkl->nomor_surat);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.dokumen-terbit', ['kategori' => 'skl']))
            ->assertOk()
            ->assertSee($dokSkl->nomor_surat)
            ->assertDontSee($dokPermohonan->nomor_surat)
            ->assertDontSee($dokPeminjaman->nomor_surat);

        $this->actingAs($this->dekan)
            ->get(route('dasbor.dekan.dokumen-terbit', ['kategori' => 'peminjaman']))
            ->assertOk()
            ->assertSee($dokPeminjaman->nomor_surat)
            ->assertDontSee($dokPermohonan->nomor_surat)
            ->assertDontSee($dokSkl->nomor_surat);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.dokumen-terbit', ['cari' => $pRuangan->nomor_peminjaman]))
            ->assertOk()
            ->assertSee($dokPeminjaman->nomor_surat);

        $this->actingAs($this->adminFakultas)
            ->get(route('dokumen.show', $dokPeminjaman->id))
            ->assertOk()
            ->assertSee('Kategori Nomor Surat:')
            ->assertSee('Peminjaman (Ruangan &amp; Inventaris Fakultas)', false);

        $this->actingAs($this->adminFakultas)
            ->get(route('dokumen.show', $dokSkl->id))
            ->assertOk()
            ->assertSee('Kategori Nomor Surat:')
            ->assertSee('Surat Keterangan Lulus (SKL)');
    }

    public function test_surat_persetujuan_yudisium_direset_per_tahun_kalender(): void
    {
        $penomoran = app(PenomoranService::class);
        $des2026 = Carbon::create(2026, 12, 20, 10, 0, 0, 'Asia/Makassar');
        $jan2027 = Carbon::create(2027, 1, 5, 10, 0, 0, 'Asia/Makassar');

        $spy1 = $penomoran->alokasiNomorSuratPersetujuanYudisium($des2026);
        $this->assertSame('0001/UTS/FRS/SPY/XII/2026', $spy1);

        Dokumen::create([
            'uuid' => (string) Str::uuid(),
            'pengajuan_id' => null,
            'jenis_dokumen' => Dokumen::JENIS_SURAT_PERSETUJUAN_YUDISIUM,
            'nomor_surat' => $spy1,
            'kode_surat' => KodeSurat::SPY,
            'kategori_nomor' => null,
            'nomor_urut' => 1,
            'tahun' => 2026,
            'tahun_akademik' => 2026,
            'token_qr' => Str::random(32),
            'hash_sha256' => hash('sha256', $spy1),
            'path_berkas' => 'dokumen/uji/spy1.pdf',
            'ukuran_bita' => 128,
            'penandatangan_snapshot' => ['pa_nama' => 'Dosen PA'],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $this->adminFakultas->id,
            'diterbitkan_pada' => $des2026,
        ]);

        $spy2 = $penomoran->alokasiNomorSuratPersetujuanYudisium($des2026);
        $this->assertSame('0002/UTS/FRS/SPY/XII/2026', $spy2);

        // Masuk Januari 2027 (masih TA Ganjil 2026/2027): reset ke 0001
        $spy2027 = $penomoran->alokasiNomorSuratPersetujuanYudisium($jan2027);
        $this->assertSame('0001/UTS/FRS/SPY/I/2027', $spy2027);
    }

    public function test_migrasi_pemisahan_skl_menjaga_nomor_surat_lama_dan_tidak_menurunkan_penghitung(): void
    {
        // Simulasikan data legacy sebelum migrasi: SKL lama sempat memakai kategori permohonan (#15)
        $nomorLamaSkl = '0015/UTS/FRS/SKL.Ganjil.2026-2027/XI/2026';
        $dokSklLama = Dokumen::create([
            'uuid' => (string) Str::uuid(),
            'pengajuan_id' => null,
            'jenis_dokumen' => 'Surat Keterangan Lulus',
            'nomor_surat' => $nomorLamaSkl,
            'kode_surat' => KodeSurat::SKL,
            'kategori_nomor' => KategoriNomorSurat::Permohonan,
            'nomor_urut' => 15,
            'tahun' => 2026,
            'tahun_akademik' => 2026,
            'token_qr' => Str::random(32),
            'hash_sha256' => hash('sha256', $nomorLamaSkl),
            'path_berkas' => 'dokumen/uji/skl-lama.pdf',
            'ukuran_bita' => 128,
            'penandatangan_snapshot' => ['nama' => 'Dekan'],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $this->adminFakultas->id,
            'diterbitkan_pada' => '2026-11-10 10:00:00',
        ]);

        PenghitungNomorSurat::query()->delete();
        PenghitungNomorSurat::create([
            'kode_surat' => '',
            'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
            'tahun' => 2026,
            'nomor_terakhir' => 12,
            'nomor_awal' => 1,
        ]);

        $migrasi = require database_path('migrations/2026_12_24_130536_pisah_kategori_skl_dan_selaraskan_penghitung_tahun_kalender.php');
        $migrasi->down();
        $migrasi->up();

        // Nomor surat lama TIDAK boleh berubah; kategori SKL tersinkronisasi
        $dokSegar = $dokSklLama->fresh();
        $this->assertSame($nomorLamaSkl, $dokSegar->nomor_surat);
        $this->assertSame(KategoriNomorSurat::Skl, $dokSegar->kategori_nomor);

        // Counter permohonan tetap >= 15 (tidak pernah turun), dan counter SKL terinisialisasi ke 15
        $this->assertSame(
            15,
            (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Permohonan->value)->where('tahun', 2026)->value('nomor_terakhir')
        );
        $this->assertSame(
            15,
            (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Skl->value)->where('tahun', 2026)->value('nomor_terakhir')
        );

        // Surat berikutnya di kedua kategori aman tanpa bentrok
        $penomoran = app(PenomoranService::class);
        $tgl = Carbon::create(2026, 12, 24, 10, 0, 0, 'Asia/Makassar');
        $this->assertSame('0016/UTS/FRS/SPP/XII/2026', $penomoran->alokasiNomor(KodeSurat::SPP, $tgl));
        $this->assertSame(
            '0016/UTS/FRS/SKL.Ganjil.2026-2027/XII/2026',
            $penomoran->alokasiNomor(KodeSurat::SKL, $tgl, '{nomor}/UTS/FRS/SKL.Ganjil.2026-2027/{bulan_romawi}/{tahun}')
        );
    }
}
