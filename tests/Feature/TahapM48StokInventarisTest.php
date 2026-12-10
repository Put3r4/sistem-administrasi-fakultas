<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusDokumen;
use App\Enums\StatusPeminjamanInventaris;
use App\Models\DetailPeminjamanInventaris;
use App\Models\Dokumen;
use App\Models\Inventaris;
use App\Models\KategoriInventaris;
use App\Models\PeminjamanInventaris;
use App\Models\PeriodeAkademik;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\PeminjamanInventarisService;
use App\Services\PenerbitanService;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MenyiapkanSwafotoInventaris;
use Tests\TestCase;

class TahapM48StokInventarisTest extends TestCase
{
    use MenyiapkanSwafotoInventaris;
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $adminFakultas;

    protected User $superAdmin;

    protected User $dekan;

    protected Ruangan $labDasar;

    protected Inventaris $proyektor;

    protected KategoriInventaris $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Notification::fake();

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(RuanganSeeder::class);

        PeriodeAkademik::factory()->aktif()->create([
            'nama' => 'Ganjil 2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'ganjil',
        ]);

        $this->mahasiswa = User::factory()->create([
            'nama' => 'Mahasiswa Pemohon M48',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        $this->adminFakultas = User::factory()->create([
            'nama' => 'Admin Sarpras M48',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->superAdmin = User::factory()->create([
            'nama' => 'Super Admin M48',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        $this->dekan = User::factory()->create([
            'nama' => 'Prof. Dr. Dekan M48',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);

        $this->labDasar = Ruangan::where('nama', 'Laboratorium Dasar')->firstOrFail();
        $this->kategori = KategoriInventaris::first() ?? KategoriInventaris::create(['nama' => 'Alat Presentasi']);

        $this->proyektor = Inventaris::create([
            'kode' => 'INV-TEST-PRJ-01',
            'nama' => 'Proyektor EPSON EB-X500',
            'kategori_id' => $this->kategori->id,
            'ruangan_id' => $this->labDasar->id,
            'total' => 3,
            'tersedia' => 3,
            'aktif' => true,
        ]);
    }

    /**
     * Uji 1: Dua permohonan yang sama-sama meminta lebih dari stok: yang kedua gagal bersih saat disetujui.
     */
    public function test_dua_permohonan_yang_meminta_melebihi_stok_yang_kedua_gagal_bersih_saat_disetujui(): void
    {
        $service = app(PeminjamanInventarisService::class);
        $tglPinjam = now('Asia/Makassar')->addDays(2)->toDateString();
        $tglKembali = now('Asia/Makassar')->addDays(3)->toDateString();

        // Stok proyektor adalah 3 unit.
        // Permohonan A meminta 2 unit.
        $pinjamA = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            ['tanggal_pinjam' => $tglPinjam, 'rencana_kembali' => $tglKembali, 'keperluan' => 'Seminar Proposal A'],
            [['inventaris_id' => $this->proyektor->id, 'jumlah' => 2]]
        );

        // Permohonan B meminta 2 unit (lolos pengajuan karena stok tercatat saat diajukan masih 3).
        $pinjamB = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            ['tanggal_pinjam' => $tglPinjam, 'rencana_kembali' => $tglKembali, 'keperluan' => 'Seminar Proposal B'],
            [['inventaris_id' => $this->proyektor->id, 'jumlah' => 2]]
        );

        $this->assertEquals(StatusPeminjamanInventaris::Diajukan, $pinjamA->status);
        $this->assertEquals(StatusPeminjamanInventaris::Diajukan, $pinjamB->status);
        $this->assertEquals(3, $this->proyektor->fresh()->tersedia);

        // 1. Admin menyetujui Permohonan A -> Berhasil, stok berkurang 2 menjadi 1 unit.
        $this->tandaiBerkasInventarisSiapDisetujui($pinjamA, $this->adminFakultas);
        $responseA = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.setujui', $pinjamA));

        $responseA->assertSessionHasNoErrors();
        $this->assertEquals(StatusPeminjamanInventaris::Dipinjam, $pinjamA->fresh()->status);
        $this->assertEquals(1, $this->proyektor->fresh()->tersedia);
        $this->assertNotNull($pinjamA->fresh()->dokumen_id);

        // 2. Admin mencoba menyetujui Permohonan B -> Gagal bersih karena stok sisa 1 (kurang dari 2 diminta).
        $this->tandaiBerkasInventarisSiapDisetujui($pinjamB, $this->adminFakultas);
        $responseB = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.setujui', $pinjamB));

        $responseB->assertSessionHasErrors('stok');
        // Tidak ada perubahan status, dokumen, maupun stok
        $this->assertEquals(StatusPeminjamanInventaris::Diajukan, $pinjamB->fresh()->status);
        $this->assertNull($pinjamB->fresh()->dokumen_id);
        $this->assertEquals(1, $this->proyektor->fresh()->tersedia);
    }

    /**
     * Uji 2: Stok berkurang tepat saat Setujui → Dipinjam (sekali, tanpa pengurangan ganda).
     */
    public function test_stok_berkurang_tepat_saat_setujui_menjadi_dipinjam(): void
    {
        $this->proyektor->update(['total' => 5, 'tersedia' => 5]);
        $tglPinjam = now('Asia/Makassar')->addDays(2)->toDateString();

        $pinjam = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            ['tanggal_pinjam' => $tglPinjam, 'rencana_kembali' => $tglPinjam, 'keperluan' => 'Workshop Jaringan'],
            [['inventaris_id' => $this->proyektor->id, 'jumlah' => 2]]
        );

        // Saat diajukan: stok tetap 5
        $this->assertEquals(5, $this->proyektor->fresh()->tersedia);

        // Saat disetujui: stok langsung berkurang tepat 2 unit menjadi 3, status Dipinjam
        $this->tandaiBerkasInventarisSiapDisetujui($pinjam, $this->adminFakultas);
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.setujui', $pinjam))
            ->assertSessionHasNoErrors();

        $this->assertEquals(StatusPeminjamanInventaris::Dipinjam, $pinjam->fresh()->status);
        $this->assertEquals(3, $this->proyektor->fresh()->tersedia);
        $this->assertNotNull($pinjam->fresh()->diserahkan_pada);
    }

    /**
     * Uji 3: Ditolak dan dibatalkan pemohon tidak mengubah stok.
     */
    public function test_ditolak_dan_dibatalkan_pemohon_tidak_mengubah_stok(): void
    {
        $this->proyektor->update(['total' => 5, 'tersedia' => 5]);
        $service = app(PeminjamanInventarisService::class);
        $tglPinjam = now('Asia/Makassar')->addDays(2)->toDateString();

        // 1. Kasus Ditolak oleh Admin
        $pinjam1 = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            ['tanggal_pinjam' => $tglPinjam, 'rencana_kembali' => $tglPinjam, 'keperluan' => 'Kegiatan 1'],
            [['inventaris_id' => $this->proyektor->id, 'jumlah' => 2]]
        );
        $this->assertEquals(5, $this->proyektor->fresh()->tersedia);

        $service->nilaiBerkas(
            $pinjam1->fresh(),
            $this->adminFakultas,
            'selfie_mulai',
            'revisi',
            'Jadwal bertepatan dengan akreditasi prodi.'
        );

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.tolak', $pinjam1), [
                'alasan_penolakan' => 'Jadwal bertepatan dengan akreditasi prodi.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertEquals(StatusPeminjamanInventaris::PerluRevisi, $pinjam1->fresh()->status);
        $this->assertEquals(5, $this->proyektor->fresh()->tersedia, 'Stok tetap utuh setelah dikembalikan untuk perbaikan');

        // 2. Kasus Dibatalkan oleh Pemohon
        $pinjam2 = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            ['tanggal_pinjam' => $tglPinjam, 'rencana_kembali' => $tglPinjam, 'keperluan' => 'Kegiatan 2'],
            [['inventaris_id' => $this->proyektor->id, 'jumlah' => 2]]
        );
        $this->assertEquals(5, $this->proyektor->fresh()->tersedia);

        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.peminjaman-inventaris.batalkan', $pinjam2), [
                'alasan_penolakan' => 'Acara ditunda oleh panitia.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertEquals(StatusPeminjamanInventaris::Dibatalkan, $pinjam2->fresh()->status);
        $this->assertEquals(5, $this->proyektor->fresh()->tersedia, 'Stok tetap utuh setelah dibatalkan pemohon');
    }

    /**
     * Uji 4: Pencabutan pada status legacy Disetujui memulihkan stok; pada Dipinjam tidak mengubah stok.
     */
    public function test_pencabutan_disposisi_legacy_disetujui_memulihkan_stok_saat_dipinjam_tidak_mengubah_stok(): void
    {
        $this->proyektor->update(['total' => 5, 'tersedia' => 5]);
        $service = app(PeminjamanInventarisService::class);
        $penerbitanService = app(PenerbitanService::class);
        $tglPinjam = now('Asia/Makassar')->addDays(3)->toDateString();

        // Kasus A: Status legacy Disetujui (belum Digabung serah terima) — pencabutan memulihkan stok
        $pinjamA = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            ['tanggal_pinjam' => $tglPinjam, 'rencana_kembali' => $tglPinjam, 'keperluan' => 'Kegiatan A'],
            [['inventaris_id' => $this->proyektor->id, 'jumlah' => 2]]
        );
        $this->tandaiBerkasInventarisSiapDisetujui($pinjamA, $this->adminFakultas);
        $service->setujui($pinjamA, $this->adminFakultas);
        $pinjamA->update([
            'status' => StatusPeminjamanInventaris::Disetujui,
            'petugas_serah_terima_id' => null,
            'diserahkan_pada' => null,
            'catatan_serah_terima' => null,
        ]);
        $this->assertEquals(3, $this->proyektor->fresh()->tersedia);

        $dokumenA = $pinjamA->fresh()->dokumen;
        $this->assertNotNull($dokumenA);

        $penerbitanService->batalkanDokumen($dokumenA, 'Agenda fakultas dibatalkan pimpinan.', $this->dekan);

        $this->assertEquals(StatusDokumen::Dibatalkan, $dokumenA->fresh()->status);
        $this->assertEquals(StatusPeminjamanInventaris::Diajukan, $pinjamA->fresh()->status);
        $this->assertEquals(5, $this->proyektor->fresh()->tersedia, 'Stok pulih kembali ke nilai semula (5)');

        // Kasus B: Dicabut saat Dipinjam (happy path baru) — stok tidak berubah
        $pinjamB = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            ['tanggal_pinjam' => $tglPinjam, 'rencana_kembali' => $tglPinjam, 'keperluan' => 'Kegiatan B'],
            [['inventaris_id' => $this->proyektor->id, 'jumlah' => 2]]
        );
        $this->tandaiBerkasInventarisSiapDisetujui($pinjamB, $this->adminFakultas);
        $service->setujui($pinjamB, $this->adminFakultas);
        $this->assertEquals(3, $this->proyektor->fresh()->tersedia);
        $this->assertEquals(StatusPeminjamanInventaris::Dipinjam, $pinjamB->fresh()->status);

        $dokumenB = $pinjamB->fresh()->dokumen;
        $penerbitanService->batalkanDokumen($dokumenB, 'Disposisi dicabut karena alasan ketertiban.', $this->dekan);

        $this->assertEquals(StatusDokumen::Dibatalkan, $dokumenB->fresh()->status);
        $this->assertEquals(StatusPeminjamanInventaris::Dipinjam, $pinjamB->fresh()->status);
        $this->assertEquals(3, $this->proyektor->fresh()->tersedia, 'Stok fisik tidak berubah karena barang belum dikembalikan');
    }

    /**
     * Uji 5: Pengembalian semua layak memulihkan stok penuh; ada rusak atau hilang hanya menambah sejumlah yang layak.
     */
    public function test_pengembalian_semua_layak_memulihkan_penuh_dan_ada_rusak_hilang_hanya_menambah_sejumlah_layak(): void
    {
        $this->proyektor->update(['total' => 10, 'tersedia' => 10]);
        $service = app(PeminjamanInventarisService::class);
        $tglPinjam = now('Asia/Makassar')->toDateString();

        // 1. Pengembalian semua layak (pinjam 3, kembali layak 3)
        $pinjam1 = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            ['tanggal_pinjam' => $tglPinjam, 'rencana_kembali' => $tglPinjam, 'keperluan' => 'Uji Semua Layak'],
            [['inventaris_id' => $this->proyektor->id, 'jumlah' => 3]]
        );
        $this->tandaiBerkasInventarisSiapDisetujui($pinjam1, $this->adminFakultas);
        $service->setujui($pinjam1, $this->adminFakultas);
        $this->assertEquals(7, $this->proyektor->fresh()->tersedia);

        $detail1 = $pinjam1->details->first();
        $this->unggahSwafotoPengembalian($pinjam1);
        $service->prosesPengembalian($pinjam1, $this->adminFakultas, [
            [
                'detail_id' => $detail1->id,
                'layak' => 3,
                'rusak' => 0,
                'hilang' => 0,
                'catatan' => 'Semua unit baik.',
            ],
        ]);

        $this->assertEquals(StatusPeminjamanInventaris::Selesai, $pinjam1->fresh()->status);
        $this->assertEquals(10, $this->proyektor->fresh()->tersedia, 'Stok pulih penuh menjadi 10');

        // 2. Pengembalian dengan rusak dan hilang (pinjam 3: 1 layak, 1 rusak, 1 hilang)
        $pinjam2 = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            ['tanggal_pinjam' => $tglPinjam, 'rencana_kembali' => $tglPinjam, 'keperluan' => 'Uji Rusak & Hilang'],
            [['inventaris_id' => $this->proyektor->id, 'jumlah' => 3]]
        );
        $this->tandaiBerkasInventarisSiapDisetujui($pinjam2, $this->adminFakultas);
        $service->setujui($pinjam2, $this->adminFakultas);
        $this->assertEquals(7, $this->proyektor->fresh()->tersedia);

        $detail2 = $pinjam2->details->first();
        $this->unggahSwafotoPengembalian($pinjam2);
        $service->prosesPengembalian($pinjam2, $this->adminFakultas, [
            [
                'detail_id' => $detail2->id,
                'layak' => 1,
                'rusak' => 1,
                'hilang' => 1,
                'catatan' => '1 unit retak, 1 unit hilang tertinggal di lokasi seminar.',
            ],
        ]);

        $this->assertEquals(StatusPeminjamanInventaris::SelesaiCatatan, $pinjam2->fresh()->status);
        // Dari 7, hanya bertambah 1 unit layak -> menjadi 8 (unit rusak dan hilang tidak menambah stok)
        $this->assertEquals(8, $this->proyektor->fresh()->tersedia);
    }

    /**
     * Uji 6: Jumlah layak, rusak, hilang yang tidak sama dengan jumlah pinjam ditolak.
     */
    public function test_jumlah_layak_rusak_hilang_yang_tidak_sama_dengan_jumlah_pinjam_ditolak(): void
    {
        $this->proyektor->update(['total' => 5, 'tersedia' => 5]);
        $service = app(PeminjamanInventarisService::class);
        $tglPinjam = now('Asia/Makassar')->toDateString();

        $pinjam = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            ['tanggal_pinjam' => $tglPinjam, 'rencana_kembali' => $tglPinjam, 'keperluan' => 'Uji Validasi'],
            [['inventaris_id' => $this->proyektor->id, 'jumlah' => 3]]
        );
        $this->tandaiBerkasInventarisSiapDisetujui($pinjam, $this->adminFakultas);
        $service->setujui($pinjam, $this->adminFakultas);
        $this->unggahSwafotoPengembalian($pinjam);

        $detail = $pinjam->details->first();

        // Total lapor = 1 + 1 + 0 = 2 (kurang dari 3)
        $responseKurang = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.pengembalian', $pinjam), [
                'items' => [
                    [
                        'detail_id' => $detail->id,
                        'layak' => 1,
                        'rusak' => 1,
                        'hilang' => 0,
                    ],
                ],
            ]);
        $responseKurang->assertSessionHasErrors('items');

        // Total lapor = 2 + 1 + 1 = 4 (lebih dari 3)
        $responseLebih = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.pengembalian', $pinjam), [
                'items' => [
                    [
                        'detail_id' => $detail->id,
                        'layak' => 2,
                        'rusak' => 1,
                        'hilang' => 1,
                    ],
                ],
            ]);
        $responseLebih->assertSessionHasErrors('items');

        $this->assertEquals(StatusPeminjamanInventaris::Dikembalikan, $pinjam->fresh()->status);
    }

    /**
     * Uji 7: Total tidak dapat diturunkan di bawah jumlah yang sedang dipinjam (dihitung dari detail peminjaman aktif).
     */
    public function test_total_tidak_dapat_diturunkan_di_bawah_jumlah_yang_sedang_dipinjam(): void
    {
        $this->proyektor->update(['total' => 10, 'tersedia' => 10]);
        $service = app(PeminjamanInventarisService::class);
        $tglPinjam = now('Asia/Makassar')->toDateString();

        // Permohonan 1: 2 unit disetujui (aktif)
        $pinjam1 = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            ['tanggal_pinjam' => $tglPinjam, 'rencana_kembali' => $tglPinjam, 'keperluan' => 'Peminjaman 1'],
            [['inventaris_id' => $this->proyektor->id, 'jumlah' => 2]]
        );
        $this->tandaiBerkasInventarisSiapDisetujui($pinjam1, $this->adminFakultas);
        $service->setujui($pinjam1, $this->adminFakultas);

        // Permohonan 2: 2 unit sedang dipinjam (aktif)
        $pinjam2 = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            ['tanggal_pinjam' => $tglPinjam, 'rencana_kembali' => $tglPinjam, 'keperluan' => 'Peminjaman 2'],
            [['inventaris_id' => $this->proyektor->id, 'jumlah' => 2]]
        );
        $this->tandaiBerkasInventarisSiapDisetujui($pinjam2, $this->adminFakultas);
        $service->setujui($pinjam2, $this->adminFakultas);

        // Total sedang dipinjam aktif = 2 + 2 = 4 unit
        $this->assertEquals(4, $this->proyektor->jumlahSedangDipinjam());

        // 1. Coba ubah total menjadi 3 (di bawah 4 yang sedang dipinjam) via update modal -> Harus Ditolak!
        $responseUpdate = $this->actingAs($this->superAdmin)
            ->put(route('dasbor.super-admin.master-data.inventaris.update', $this->proyektor), [
                'nama' => $this->proyektor->nama,
                'kategori_id' => $this->kategori->id,
                'ruangan_id' => $this->labDasar->id,
                'total' => 3,
            ]);

        $responseUpdate->assertSessionHasErrors('total');
        $this->assertEquals(10, $this->proyektor->fresh()->total);

        // 2. Coba ubah total menjadi 3 via updateJumlahInline -> Harus Ditolak!
        $responseInline = $this->actingAs($this->superAdmin)
            ->patch(route('dasbor.super-admin.master-data.inventaris.jumlah', $this->proyektor), [
                'total' => 3,
            ]);

        $responseInline->assertSessionHasErrors('total');
        $this->assertEquals(10, $this->proyektor->fresh()->total);

        // 3. Ubah total menjadi 5 (di atas 4 yang sedang dipinjam) -> Berhasil!
        $responseBerhasil = $this->actingAs($this->superAdmin)
            ->patch(route('dasbor.super-admin.master-data.inventaris.jumlah', $this->proyektor), [
                'total' => 5,
            ]);

        $responseBerhasil->assertSessionHasNoErrors();
        $this->assertEquals(5, $this->proyektor->fresh()->total);
        $this->assertEquals(1, $this->proyektor->fresh()->tersedia); // 5 total - 4 dipinjam = 1 tersedia
    }

    /**
     * Uji 8: Perintah rekonsiliasi dalam mode dry-run tidak mengubah data, dan dengan --terapkan memperbaiki selisih dan mencatat audit.
     */
    public function test_perintah_rekonsiliasi_dry_run_tidak_ubah_data_dan_opsi_terapkan_memperbaiki_selisih_serta_catat_audit(): void
    {
        // Kondisikan selisih: total 10, ada peminjaman aktif 2 unit, sehingga seharusnya tersedia 8, namun tersimpan 10
        $this->proyektor->update(['total' => 10, 'tersedia' => 10]);

        $pinjam = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINJAM-B-TEST-REKON',
            'user_id' => $this->mahasiswa->id,
            'tanggal_pinjam' => now()->toDateString(),
            'rencana_kembali' => now()->addDay()->toDateString(),
            'keperluan' => 'Uji Rekonsiliasi',
            'status' => StatusPeminjamanInventaris::Dipinjam,
        ]);
        DetailPeminjamanInventaris::create([
            'peminjaman_id' => $pinjam->id,
            'inventaris_id' => $this->proyektor->id,
            'jumlah_pinjam' => 2,
            'kondisi_awal' => 'Baik',
        ]);

        // Simulasikan anomali stok: tersedia masih tercatat 10 padahal seharusnya 8
        $this->proyektor->update(['tersedia' => 10]);
        $this->assertEquals(10, $this->proyektor->fresh()->tersedia);

        // 1. Eksekusi Mode DRY-RUN bawaan -> melaporkan selisih dan TIDAK mengubah basis data
        $this->artisan('peminjaman:rekonsiliasi-stok')
            ->expectsOutputToContain('DRY-RUN')
            ->assertExitCode(0);

        $this->assertEquals(10, $this->proyektor->fresh()->tersedia, 'Mode dry-run tidak boleh mengubah basis data');
        $this->assertDatabaseMissing('audit_log', [
            'aksi' => 'rekonsiliasi_stok_inventaris',
            'objek_id' => (string) $this->proyektor->id,
        ]);

        // 2. Eksekusi dengan opsi --terapkan -> memperbaiki selisih menjadi 8 dan mencatat audit log
        $this->artisan('peminjaman:rekonsiliasi-stok', ['--terapkan' => true])
            ->expectsOutputToContain('Perbaikan berhasil diterapkan')
            ->assertExitCode(0);

        $this->assertEquals(8, $this->proyektor->fresh()->tersedia, 'Stok diperbaiki ke nilai seharusnya (8)');

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'rekonsiliasi_stok_inventaris',
            'objek_tipe' => 'inventaris',
            'objek_id' => (string) $this->proyektor->id,
        ]);
    }
}
