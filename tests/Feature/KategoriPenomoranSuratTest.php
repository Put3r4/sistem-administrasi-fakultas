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

    public function test_kategori_permohonan_dan_peminjaman_memiliki_deret_terpisah_per_tahun_akademik(): void
    {
        $penomoran = app(PenomoranService::class);
        $tgl2026 = Carbon::create(2026, 12, 7, 10, 0, 0, 'Asia/Makassar');

        $this->assertSame('0001/UTS/FRS/SPP/XII/2026', $penomoran->alokasiNomor(KodeSurat::SPP, $tgl2026));
        $this->assertSame('0002/UTS/FRS/OB/XII/2026', $penomoran->alokasiNomor(KodeSurat::OB, $tgl2026));
        $this->assertSame('0001/UTS/FRS/PP/XII/2026', $penomoran->alokasiNomor(KodeSurat::PP, $tgl2026));
        $this->assertSame('0002/UTS/FRS/DISP/XII/2026', $penomoran->alokasiNomor(KodeSurat::DISP, $tgl2026));
        $this->assertSame('0003/UTS/FRS/PIK/XII/2026', $penomoran->alokasiNomor(KodeSurat::PIK, $tgl2026));

        $this->assertSame(
            3,
            (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Permohonan->value)->where('tahun', 2026)->value('nomor_terakhir')
        );
        $this->assertSame(
            2,
            (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Peminjaman->value)->where('tahun', 2026)->value('nomor_terakhir')
        );

        $periode2027 = PeriodeAkademik::factory()->create([
            'nama' => 'Ganjil 2027/2028',
            'tahun_mulai' => 2027,
            'tahun_selesai' => 2028,
            'semester' => 'ganjil',
            'tanggal_mulai' => '2027-09-01',
            'tanggal_selesai' => '2028-01-31',
        ]);
        $periode2027->aktifkan();

        $tgl2027 = Carbon::create(2027, 9, 15, 9, 0, 0, 'Asia/Makassar');
        $this->assertSame('0001/UTS/FRS/SPP/IX/2027', $penomoran->alokasiNomor(KodeSurat::SPP, $tgl2027));
        $this->assertSame('0001/UTS/FRS/PP/IX/2027', $penomoran->alokasiNomor(KodeSurat::PP, $tgl2027));
    }

    public function test_peminjaman_gedung_gabungan_menggunakan_kategori_terpisah_untuk_pp_dan_pik(): void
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
        $this->assertSame(KategoriNomorSurat::Peminjaman, $dokPP->kategori_nomor);
        $this->assertSame(1, $dokPP->nomor_urut);
        $this->assertStringStartsWith('0001/UTS/FRS/PP/', $dokPP->nomor_surat);

        $this->assertSame(KategoriNomorSurat::Permohonan, $dokPIK->kategori_nomor);
        $this->assertSame(2, $dokPIK->nomor_urut);
        $this->assertStringStartsWith('0002/UTS/FRS/PIK/', $dokPIK->nomor_surat);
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

    public function test_peminjaman_ruangan_inventaris_dan_gedung_berbagi_satu_deret_kategori_peminjaman(): void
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

        $this->assertSame(KategoriNomorSurat::Peminjaman, $gedung->dokumenPengantar->kategori_nomor);
        $this->assertSame(3, $gedung->dokumenPengantar->nomor_urut);
        $this->assertStringStartsWith('0003/UTS/FRS/PP/', $gedung->dokumenPengantar->nomor_surat);

        $this->assertSame(KategoriNomorSurat::Permohonan, $gedung->dokumenIzin->kategori_nomor);
        $this->assertSame(1, $gedung->dokumenIzin->nomor_urut);
        $this->assertStringStartsWith('0001/UTS/FRS/PIK/', $gedung->dokumenIzin->nomor_surat);
    }

    public function test_rollback_atomik_mengembalikan_kedua_counter_kategori(): void
    {
        $penomoran = app(PenomoranService::class);
        $tgl = Carbon::create(2026, 12, 7, 10, 0, 0, 'Asia/Makassar');

        try {
            DB::transaction(function () use ($penomoran, $tgl): void {
                $penomoran->alokasiNomor(KodeSurat::PP, $tgl, kategori: KategoriNomorSurat::Peminjaman);
                $penomoran->alokasiNomor(KodeSurat::PIK, $tgl, kategori: KategoriNomorSurat::Permohonan);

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

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.dokumen-terbit', ['kategori' => 'permohonan']))
            ->assertOk()
            ->assertSee($dokPermohonan->nomor_surat)
            ->assertDontSee($dokPeminjaman->nomor_surat);

        $this->actingAs($this->dekan)
            ->get(route('dasbor.dekan.dokumen-terbit', ['kategori' => 'peminjaman']))
            ->assertOk()
            ->assertSee($dokPeminjaman->nomor_surat)
            ->assertDontSee($dokPermohonan->nomor_surat);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.dokumen-terbit', ['cari' => $pRuangan->nomor_peminjaman]))
            ->assertOk()
            ->assertSee($dokPeminjaman->nomor_surat);

        $this->actingAs($this->adminFakultas)
            ->get(route('dokumen.show', $dokPeminjaman->id))
            ->assertOk()
            ->assertSee('Kategori Nomor Surat:')
            ->assertSee('Peminjaman (Inventaris, Gedung &amp; Lab)', false);
    }
}
