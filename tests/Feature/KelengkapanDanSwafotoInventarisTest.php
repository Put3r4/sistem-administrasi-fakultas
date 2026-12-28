<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPeminjamanInventaris;
use App\Models\Berkas;
use App\Models\Inventaris;
use App\Models\KategoriInventaris;
use App\Models\KelengkapanInventaris;
use App\Models\KelengkapanPeminjamanInventaris;
use App\Models\PeminjamanInventaris;
use App\Models\PeriodeAkademik;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\PeminjamanInventarisService;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\MenyiapkanSwafotoInventaris;
use Tests\TestCase;

class KelengkapanDanSwafotoInventarisTest extends TestCase
{
    use MenyiapkanSwafotoInventaris;
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $mahasiswaLain;

    protected User $adminFakultas;

    protected User $dekan;

    protected Inventaris $lcd;

    protected PeminjamanInventarisService $service;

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

        $this->service = app(PeminjamanInventarisService::class);

        $this->mahasiswa = $this->buatPengguna(PeranKode::Mahasiswa, 'Mahasiswa Pemohon');
        $this->mahasiswaLain = $this->buatPengguna(PeranKode::Mahasiswa, 'Mahasiswa Lain');
        $this->adminFakultas = $this->buatPengguna(PeranKode::AdminFakultas, 'Admin Fakultas');
        $this->dekan = $this->buatPengguna(PeranKode::Dekan, 'Dekan');

        $kategori = KategoriInventaris::first() ?? KategoriInventaris::create(['nama' => 'Alat Presentasi']);

        $this->lcd = Inventaris::create([
            'kode' => 'INV-LCD-01',
            'nama' => 'LCD Proyektor',
            'kategori_id' => $kategori->id,
            'ruangan_id' => Ruangan::where('nama', 'Laboratorium Dasar')->value('id'),
            'total' => 5,
            'tersedia' => 5,
            'aktif' => true,
        ]);
    }

    protected function buatPengguna(PeranKode $peran, string $nama): User
    {
        $user = User::factory()->create(['nama' => $nama, 'status_akun' => StatusAkun::Aktif]);
        $user->tetapkanPeran($peran);

        return $user;
    }

    protected function tambahKelengkapanLcd(): void
    {
        KelengkapanInventaris::create(['inventaris_id' => $this->lcd->id, 'nama' => 'Kabel HDMI', 'jumlah' => 1, 'urutan' => 1]);
        KelengkapanInventaris::create(['inventaris_id' => $this->lcd->id, 'nama' => 'Remote', 'jumlah' => 1, 'urutan' => 2]);
        KelengkapanInventaris::create(['inventaris_id' => $this->lcd->id, 'nama' => 'Kabel Power', 'kode' => 'KP-01', 'jumlah' => 1, 'urutan' => 3]);
    }

    protected function ajukanDanSetujui(int $jumlah = 2): PeminjamanInventaris
    {
        $tanggal = now('Asia/Makassar')->toDateString();

        return $this->ajukanNilaiDanSetujuiInventaris(
            $this->mahasiswa,
            $this->adminFakultas,
            ['tanggal_pinjam' => $tanggal, 'rencana_kembali' => $tanggal, 'keperluan' => 'Seminar'],
            [['inventaris_id' => $this->lcd->id, 'jumlah' => $jumlah]]
        );
    }

    protected function ajukanSaja(int $jumlah = 1): PeminjamanInventaris
    {
        $tanggal = now('Asia/Makassar')->toDateString();

        return $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            ['tanggal_pinjam' => $tanggal, 'rencana_kembali' => $tanggal, 'keperluan' => 'Seminar'],
            [['inventaris_id' => $this->lcd->id, 'jumlah' => $jumlah]]
        );
    }

    public function test_admin_fakultas_dapat_menambah_mengubah_dan_menghapus_kelengkapan_barang(): void
    {
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.super-admin.master-data.inventaris.kelengkapan.store', $this->lcd), [
                'nama' => 'Kabel HDMI',
                'jumlah' => 1,
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('buka_kelengkapan', $this->lcd->id);

        $kelengkapan = KelengkapanInventaris::firstOrFail();
        $this->assertSame($this->lcd->id, $kelengkapan->inventaris_id);
        $this->assertNotEmpty($kelengkapan->kode);
        $this->assertStringStartsWith('KLK-', $kelengkapan->kode);
        $kodeAwal = $kelengkapan->kode;

        $this->actingAs($this->adminFakultas)
            ->put(route('dasbor.super-admin.master-data.inventaris.kelengkapan.update', [$this->lcd, $kelengkapan]), [
                'nama' => 'Kabel HDMI 5 Meter',
                'jumlah' => 2,
            ])
            ->assertSessionHasNoErrors();

        $kelengkapan->refresh();
        $this->assertSame('Kabel HDMI 5 Meter', $kelengkapan->nama);
        $this->assertSame(2, $kelengkapan->jumlah);
        $this->assertSame($kodeAwal, $kelengkapan->kode);

        $this->actingAs($this->adminFakultas)
            ->delete(route('dasbor.super-admin.master-data.inventaris.kelengkapan.destroy', [$this->lcd, $kelengkapan]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('kelengkapan_inventaris', ['id' => $kelengkapan->id]);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'tambah_kelengkapan_inventaris']);
    }

    public function test_kode_kelengkapan_dibuat_otomatis_dan_unik_per_barang(): void
    {
        $payload = ['nama' => 'Kabel HDMI', 'jumlah' => 1];

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.super-admin.master-data.inventaris.kelengkapan.store', $this->lcd), $payload)
            ->assertSessionHasNoErrors();

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.super-admin.master-data.inventaris.kelengkapan.store', $this->lcd), $payload)
            ->assertSessionHasNoErrors();

        $kodeList = KelengkapanInventaris::where('inventaris_id', $this->lcd->id)->pluck('kode');
        $this->assertCount(2, $kodeList);
        $this->assertTrue($kodeList->every(fn (?string $kode) => filled($kode) && str_starts_with((string) $kode, 'KLK-')));
        $this->assertCount(2, $kodeList->unique());
    }

    public function test_peminjam_dan_wakil_dekan_tidak_dapat_mengelola_kelengkapan_maupun_inventaris(): void
    {
        $payload = ['nama' => 'Remote', 'jumlah' => 1];
        $wakilDekan = $this->buatPengguna(PeranKode::WakilDekan, 'Wakil Dekan');

        foreach ([$this->mahasiswa, $wakilDekan] as $pengguna) {
            $this->actingAs($pengguna)
                ->post(route('dasbor.super-admin.master-data.inventaris.kelengkapan.store', $this->lcd), $payload)
                ->assertForbidden();

            $this->actingAs($pengguna)
                ->post(route('dasbor.super-admin.master-data.inventaris.store'), [
                    'nama' => 'Barang Uji',
                    'kategori_id' => $this->lcd->kategori_id,
                    'total' => 1,
                ])
                ->assertForbidden();
        }

        $this->assertSame(0, KelengkapanInventaris::count());

        // Dekan diizinkan mengelola kelengkapan & inventaris (otorisasi Dekan)
        $this->actingAs($this->dekan)
            ->post(route('dasbor.super-admin.master-data.inventaris.kelengkapan.store', $this->lcd), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(1, KelengkapanInventaris::count());
    }

    public function test_admin_fakultas_dapat_menambah_dan_mengelola_inventaris_tanpa_pembatasan(): void
    {
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.super-admin.master-data.inventaris'))
            ->assertOk()
            ->assertSee('Tambah Barang Baru');

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.super-admin.master-data.inventaris.store'), [
                'nama' => 'Mikrofon Wireless Fakultas',
                'kategori_id' => $this->lcd->kategori_id,
                'total' => 4,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $barang = Inventaris::where('nama', 'Mikrofon Wireless Fakultas')->firstOrFail();
        $this->assertSame(4, $barang->total);
        $this->assertSame(4, $barang->tersedia);
        $this->assertStringStartsWith('INV-', $barang->kode);

        $this->actingAs($this->adminFakultas)
            ->patch(route('dasbor.super-admin.master-data.inventaris.jumlah', $barang), ['total' => 6])
            ->assertSessionHasNoErrors();

        $this->assertSame(6, $barang->fresh()->total);

        $this->actingAs($this->adminFakultas)
            ->put(route('dasbor.super-admin.master-data.inventaris.update', $barang), [
                'nama' => 'Mikrofon Wireless FRS',
                'kategori_id' => $this->lcd->kategori_id,
                'total' => 6,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('Mikrofon Wireless FRS', $barang->fresh()->nama);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'tambah_inventaris']);
    }

    public function test_kelengkapan_disalin_sebagai_snapshot_tanpa_dikali_jumlah_dan_tanpa_mengubah_stok(): void
    {
        $this->tambahKelengkapanLcd();

        $pinjam = $this->ajukanDanSetujui(2);
        $detail = $pinjam->details()->firstOrFail();

        $this->assertSame(3, $detail->kelengkapan()->count(), 'Jumlah baris kelengkapan sama dengan master, tidak dikali jumlah pinjam');
        $this->assertSame(1, (int) $detail->kelengkapan()->where('nama', 'Remote')->value('jumlah'));
        $this->assertSame(3, $this->lcd->fresh()->tersedia, 'Hanya barang induk yang mengurangi stok (5 - 2)');
        $this->assertSame(1, Inventaris::where('kode', 'INV-LCD-01')->count());
    }

    public function test_perubahan_master_kelengkapan_setelah_diajukan_tidak_mengubah_snapshot_peminjaman(): void
    {
        $this->tambahKelengkapanLcd();
        $pinjam = $this->ajukanDanSetujui(1);

        KelengkapanInventaris::where('nama', 'Remote')->delete();
        KelengkapanInventaris::where('nama', 'Kabel HDMI')->update(['nama' => 'HDMI Baru']);

        $namaSnapshot = $pinjam->details()->firstOrFail()->kelengkapan()->pluck('nama')->all();

        $this->assertContains('Remote', $namaSnapshot);
        $this->assertContains('Kabel HDMI', $namaSnapshot);
        $this->assertNotContains('HDMI Baru', $namaSnapshot);
    }

    public function test_setujui_ditolak_tanpa_swafoto_pengajuan(): void
    {
        $tanggal = now('Asia/Makassar')->toDateString();
        $pinjam = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINJAM-B-TEST-NOSLFI',
            'user_id' => $this->mahasiswa->id,
            'tanggal_pinjam' => $tanggal,
            'rencana_kembali' => $tanggal,
            'keperluan' => 'Tanpa selfie',
            'status' => StatusPeminjamanInventaris::Diajukan,
        ]);
        $pinjam->details()->create([
            'inventaris_id' => $this->lcd->id,
            'jumlah_pinjam' => 1,
            'kondisi_awal' => 'Baik',
        ]);

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.setujui', $pinjam))
            ->assertSessionHasErrors('selfie');

        $this->assertSame(StatusPeminjamanInventaris::Diajukan, $pinjam->fresh()->status);
    }

    public function test_setujui_langsung_menjadi_dipinjam_jika_selfie_pengajuan_ada(): void
    {
        $pinjam = $this->ajukanSaja(1);
        $this->tandaiBerkasInventarisSiapDisetujui($pinjam, $this->adminFakultas);

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.setujui', $pinjam))
            ->assertSessionHasNoErrors();

        $pinjam->refresh();
        $this->assertSame(StatusPeminjamanInventaris::Dipinjam, $pinjam->status);
        $this->assertNotNull($pinjam->diserahkan_pada);
        $this->assertSame($this->adminFakultas->id, $pinjam->petugas_serah_terima_id);
    }

    public function test_rute_selfie_mulai_legacy_ditolak(): void
    {
        $pinjam = $this->ajukanSaja(1);

        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->post(route('dasbor.mahasiswa.peminjaman-inventaris.selfie-mulai', $pinjam), [
                'foto_selfie' => UploadedFile::fake()->image('swafoto.jpg', 640, 480),
            ])
            ->assertForbidden();
    }

    public function test_swafoto_pengembalian_mengubah_status_menjadi_dikembalikan_dan_stok_tetap_keluar(): void
    {
        $pinjam = $this->ajukanDanSetujui(2);

        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->post(route('dasbor.mahasiswa.peminjaman-inventaris.selfie-selesai', $pinjam), [
                'foto_selfie' => UploadedFile::fake()->image('kembali.jpg', 640, 480),
            ])
            ->assertSessionHasNoErrors();

        $pinjam->refresh();
        $this->assertSame(StatusPeminjamanInventaris::Dikembalikan, $pinjam->status);
        $this->assertNotNull($pinjam->selfie_selesai_berkas_id);
        $this->assertSame(3, $this->lcd->fresh()->tersedia);
        $this->assertSame(2, $this->lcd->fresh()->jumlahSedangDipinjam());
    }

    public function test_swafoto_pengembalian_tidak_dapat_diunggah_sebelum_barang_dipinjam(): void
    {
        $pinjam = $this->ajukanSaja(1);

        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->post(route('dasbor.mahasiswa.peminjaman-inventaris.selfie-selesai', $pinjam), [
                'foto_selfie' => UploadedFile::fake()->image('kembali.jpg'),
            ])
            ->assertForbidden();
    }

    public function test_pengembalian_tidak_dapat_disahkan_sebelum_peminjam_unggah_swafoto_pengembalian(): void
    {
        $pinjam = $this->ajukanDanSetujui(1);

        $detail = $pinjam->details()->firstOrFail();

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.pengembalian', $pinjam), [
                'items' => [['detail_id' => $detail->id, 'layak' => 1, 'rusak' => 0, 'hilang' => 0]],
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(StatusPeminjamanInventaris::Dipinjam, $pinjam->fresh()->status);
        $this->assertSame(4, $this->lcd->fresh()->tersedia);
    }

    public function test_pengembalian_dengan_semua_kelengkapan_kembali_menjadi_selesai_dan_mencatat_kondisi(): void
    {
        $this->tambahKelengkapanLcd();
        $pinjam = $this->ajukanDanSetujui(1);
        $this->unggahSwafotoPengembalian($pinjam);

        $detail = $pinjam->details()->firstOrFail();

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.pengembalian', $pinjam), [
                'items' => [['detail_id' => $detail->id, 'layak' => 1, 'rusak' => 0, 'hilang' => 0]],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusPeminjamanInventaris::Selesai, $pinjam->fresh()->status);
        $this->assertSame(5, $this->lcd->fresh()->tersedia);
        $this->assertSame(3, KelengkapanPeminjamanInventaris::where('kondisi_kembali', 'kembali')->count());
    }

    public function test_kelengkapan_hilang_mewajibkan_catatan_dan_menghasilkan_selesai_dengan_catatan_tanpa_mengubah_stok_induk(): void
    {
        $this->tambahKelengkapanLcd();
        $pinjam = $this->ajukanDanSetujui(1);
        $this->unggahSwafotoPengembalian($pinjam);

        $detail = $pinjam->details()->firstOrFail();
        $remote = $detail->kelengkapan()->where('nama', 'Remote')->firstOrFail();
        $payload = [
            'items' => [['detail_id' => $detail->id, 'layak' => 1, 'rusak' => 0, 'hilang' => 0]],
            'kelengkapan' => [$remote->id => 'hilang'],
        ];

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.pengembalian', $pinjam), $payload)
            ->assertSessionHasErrors('catatan');

        $this->assertSame(StatusPeminjamanInventaris::Dikembalikan, $pinjam->fresh()->status);
        $this->assertNull($remote->fresh()->kondisi_kembali);

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.pengembalian', $pinjam), $payload + [
                'catatan_pengembalian' => 'Remote tidak dikembalikan.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusPeminjamanInventaris::SelesaiCatatan, $pinjam->fresh()->status);
        $this->assertSame('hilang', $remote->fresh()->kondisi_kembali);
        $this->assertSame(5, $this->lcd->fresh()->tersedia, 'Kelengkapan hilang tidak mengurangi stok barang induk');
    }

    public function test_kondisi_kelengkapan_yang_tidak_valid_ditolak(): void
    {
        $this->tambahKelengkapanLcd();
        $pinjam = $this->ajukanDanSetujui(1);
        $this->unggahSwafotoPengembalian($pinjam);

        $detail = $pinjam->details()->firstOrFail();
        $baris = $detail->kelengkapan()->firstOrFail();

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.pengembalian', $pinjam), [
                'items' => [['detail_id' => $detail->id, 'layak' => 1, 'rusak' => 0, 'hilang' => 0]],
                'kelengkapan' => [$baris->id => 'dicuri'],
            ])
            ->assertSessionHasErrors('kelengkapan.'.$baris->id);
    }

    public function test_ajukan_tanpa_selfie_ditolak_oleh_service(): void
    {
        $tanggal = now('Asia/Makassar')->toDateString();

        $this->expectException(ValidationException::class);

        $this->service->ajukan(
            $this->mahasiswa,
            ['tanggal_pinjam' => $tanggal, 'rencana_kembali' => $tanggal, 'keperluan' => 'Tanpa selfie'],
            [['inventaris_id' => $this->lcd->id, 'jumlah' => 1]]
        );
    }

    public function test_petugas_dan_pimpinan_dapat_melihat_swafoto_sedangkan_mahasiswa_lain_tidak(): void
    {
        $pinjam = $this->ajukanDanSetujui(1);
        $berkasId = $pinjam->selfie_mulai_berkas_id;

        $berkas = Berkas::findOrFail($berkasId);
        Storage::disk('local')->put($berkas->path_privat, 'isi-foto');

        $this->actingAs($this->mahasiswa)->get(route('berkas.lihat', $berkasId))->assertOk();
        $this->actingAs($this->adminFakultas)->get(route('berkas.lihat', $berkasId))->assertOk();
        $this->actingAs($this->dekan)->get(route('berkas.lihat', $berkasId))->assertOk();
        $this->actingAs($this->mahasiswaLain)->get(route('berkas.lihat', $berkasId))->assertForbidden();
    }

    public function test_admin_dapat_melihat_dan_mengunduh_surat_pengantar_peminjaman_inventaris(): void
    {
        $surat = Berkas::factory()->create([
            'jenis' => JenisBerkas::Pengajuan,
            'pengajuan_id' => null,
            'diunggah_oleh' => $this->mahasiswa->id,
            'mime' => 'application/pdf',
            'nama_asli' => 'surat-pengantar.pdf',
        ]);
        Storage::disk('local')->put($surat->path_privat, '%PDF-1.4 surat');

        $tanggal = now('Asia/Makassar')->toDateString();
        $pinjam = $this->ajukanNilaiDanSetujuiInventaris(
            $this->mahasiswa,
            $this->adminFakultas,
            [
                'tanggal_pinjam' => $tanggal,
                'rencana_kembali' => $tanggal,
                'keperluan' => 'Kegiatan HIMA',
                'nama_organisasi' => 'HIMA FRS',
                'surat_pengantar_berkas_id' => $surat->id,
            ],
            [['inventaris_id' => $this->lcd->id, 'jumlah' => 1]]
        );

        $this->assertSame($surat->id, $pinjam->surat_pengantar_berkas_id);

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('berkas.lihat', $surat))
            ->assertOk();
        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('berkas.unduh', $surat))
            ->assertOk();
        $this->actingAs($this->mahasiswaLain)
            ->get(route('berkas.lihat', $surat))
            ->assertForbidden();
    }

    public function test_katalog_pemohon_menampilkan_tombol_lihat_kelengkapan(): void
    {
        $this->tambahKelengkapanLcd();

        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.peminjaman-inventaris'))
            ->assertOk()
            ->assertSee('Lihat Kelengkapan (3)')
            ->assertSee('Kabel HDMI')
            ->assertSee('Remote');
    }

    public function test_detail_peminjaman_menampilkan_kelengkapan_dan_formulir_pengembalian_sesuai_tahap(): void
    {
        $this->tambahKelengkapanLcd();
        $pinjam = $this->ajukanSaja(1);

        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.peminjaman-inventaris.show', $pinjam))
            ->assertOk()
            ->assertSee('Lihat Kelengkapan (3)')
            ->assertSee('Swafoto Pengajuan')
            ->assertDontSee('Kirim Pengembalian + Swafoto');

        $this->tandaiBerkasInventarisSiapDisetujui($pinjam, $this->adminFakultas);
        $pinjam = $this->service->setujui($pinjam->fresh(), $this->adminFakultas);

        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.peminjaman-inventaris.show', $pinjam))
            ->assertOk()
            ->assertSee('Kirim Pengembalian + Swafoto')
            ->assertSee('Swafoto Terunggah');
    }

    public function test_antrean_sarpras_menampilkan_aksi_sesuai_status_baru(): void
    {
        $this->tambahKelengkapanLcd();
        $pinjam = $this->ajukanSaja(1);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.peminjaman'))
            ->assertOk()
            ->assertSee('Setujui')
            ->assertSee('Periksa')
            ->assertSee('Lihat Peta')
            ->assertSee('akurasi')
            ->assertSee('Termasuk: Kabel HDMI, Remote, Kabel Power');

        $this->tandaiBerkasInventarisSiapDisetujui($pinjam, $this->adminFakultas);
        $this->service->setujui($pinjam->fresh(), $this->adminFakultas);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.peminjaman'))
            ->assertOk()
            ->assertSee('Menunggu pengembalian + swafoto dari peminjam')
            ->assertSee('Periksa');
    }

    public function test_detail_sirkulasi_menampilkan_card_verifikasi_pengembalian(): void
    {
        $this->tambahKelengkapanLcd();
        $pinjam = $this->ajukanDanSetujui(1);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.sarpras.pemantauan.inventaris', $pinjam))
            ->assertOk()
            ->assertDontSee('Verifikasi Pengembalian', false);

        $this->unggahSwafotoPengembalian($pinjam);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.sarpras.pemantauan.inventaris', $pinjam))
            ->assertOk()
            ->assertSee('Verifikasi Pengembalian')
            ->assertSee('Konfirmasi Selesai')
            ->assertSee('Layak')
            ->assertSee('Kabel HDMI')
            ->assertSee(route('dasbor.admin-fakultas.sarpras.inventaris.pengembalian', $pinjam), false);
    }

    public function test_disposisi_pdf_menyertakan_kelengkapan_pada_data_item(): void
    {
        $this->tambahKelengkapanLcd();
        $pinjam = $this->ajukanDanSetujui(1);

        $html = view('pdf.disposisi-inventaris', [
            'nomor_surat' => 'TEST/1',
            'pemohon' => ['nama' => 'A', 'identitas' => '1', 'prodi' => '-'],
            'tanggal_pinjam' => '01 Januari 2027',
            'rencana_kembali' => '02 Januari 2027',
            'keperluan' => 'Uji',
            'items' => $pinjam->details()->with(['inventaris', 'kelengkapan'])->get()->map(fn ($d) => [
                'kode_barang' => $d->inventaris->kode,
                'nama_barang' => $d->inventaris->nama,
                'ruangan' => '-',
                'jumlah' => $d->jumlah_pinjam,
                'kondisi_awal' => 'Baik',
                'kelengkapan' => $d->kelengkapan->pluck('nama')->all(),
            ])->all(),
            'penandatangan' => ['nama' => 'Admin'],
        ])->render();

        $this->assertStringContainsString('Termasuk: Kabel HDMI, Remote, Kabel Power', $html);
    }

    public function test_pengembalian_menandai_kelengkapan_rusak_dan_hilang_terpisah_dari_stok_unit_utama(): void
    {
        $this->tambahKelengkapanLcd();
        $pinjam = $this->ajukanDanSetujui(1);
        $this->unggahSwafotoPengembalian($pinjam);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.sarpras.pemantauan.inventaris', $pinjam))
            ->assertOk()
            ->assertSee('Kondisi Unit Utama')
            ->assertSee('Isi dari daftar rusak/hilang');

        $detail = $pinjam->details()->firstOrFail();
        $hdmi = $detail->kelengkapan()->where('nama', 'Kabel HDMI')->firstOrFail();
        $remote = $detail->kelengkapan()->where('nama', 'Remote')->firstOrFail();

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.pengembalian', $pinjam), [
                'items' => [['detail_id' => $detail->id, 'layak' => 1, 'rusak' => 0, 'hilang' => 0]],
                'kelengkapan' => [
                    $hdmi->id => 'rusak',
                    $remote->id => 'hilang',
                ],
                'catatan_pengembalian' => 'LCD Proyektor — Rusak: Kabel HDMI (x1); Hilang: Remote (x1).',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusPeminjamanInventaris::SelesaiCatatan, $pinjam->fresh()->status);
        $this->assertSame(5, $this->lcd->fresh()->tersedia);
        $this->assertSame('Unit utama layak (ada catatan kelengkapan)', $detail->fresh()->kondisi_akhir);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.sarpras.pemantauan.inventaris', $pinjam))
            ->assertOk()
            ->assertSee('Kelengkapan rusak: Kabel HDMI (x1)')
            ->assertSee('Kelengkapan hilang: Remote (x1)');

        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.peminjaman-inventaris.show', $pinjam))
            ->assertOk()
            ->assertSee('Kelengkapan rusak: Kabel HDMI (x1)')
            ->assertSee('Kelengkapan hilang: Remote (x1)');
    }
}
