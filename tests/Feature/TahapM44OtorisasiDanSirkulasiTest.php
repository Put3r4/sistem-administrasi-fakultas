<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\JenisRuangan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\DetailPeminjamanInventaris;
use App\Models\Inventaris;
use App\Models\JabatanDosen;
use App\Models\KategoriInventaris;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\Ruangan;
use App\Models\User;
use App\Notifications\PeminjamanDikembalikan;
use App\Notifications\PeminjamanDiserahkan;
use App\Notifications\PeminjamanDisetujui;
use App\Notifications\PeminjamanDitolak;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MenyiapkanSwafotoInventaris;
use Tests\TestCase;

class TahapM44OtorisasiDanSirkulasiTest extends TestCase
{
    use MenyiapkanSwafotoInventaris;
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $adminFakultas;

    protected User $kalabInformatika;

    protected User $dekan;

    protected User $wadek;

    protected Ruangan $ruangSeminar;

    protected Ruangan $labDasar;

    protected Ruangan $labMesin;

    protected Inventaris $proyektorLab;

    protected Inventaris $kabelKonverterSeminar;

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

        // Mahasiswa pemohon
        $this->mahasiswa = User::factory()->create([
            'nama' => 'Miftahul Huda',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        // Admin Fakultas
        $this->adminFakultas = User::factory()->create([
            'nama' => 'Admin Sarpras FRS',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        // Kepala Lab Informatika (fixture uji jabatan dosen)
        $prodiIf = Prodi::where('kode', 'IF')->firstOrFail();
        $this->kalabInformatika = User::factory()->create([
            'nama' => 'Yuliadi, M.Kom',
            'email' => 'kalab.informatika@frs.test',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->kalabInformatika->tetapkanPeran(PeranKode::Dosen);
        JabatanDosen::create([
            'dosen_id' => $this->kalabInformatika->id,
            'prodi_id' => $prodiIf->id,
            'jenis' => JenisJabatan::KepalaLab,
            'nama_lab' => 'Laboratorium Dasar',
            'mulai' => now()->subYear()->toDateString(),
            'berakhir' => null,
        ]);

        // Dekan & Wakil Dekan
        $this->dekan = User::factory()->create([
            'nama' => 'Prof. Dr. Ir. Dekan FRS',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);

        $this->wadek = User::factory()->create([
            'nama' => 'Dr. Ir. Wakil Dekan FRS',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->wadek->tetapkanPeran(PeranKode::WakilDekan);

        // Ruangan
        $this->ruangSeminar = Ruangan::where('nama', 'Seminar Fakultas')->firstOrFail();
        $this->labDasar = Ruangan::where('nama', 'Laboratorium Dasar')->firstOrFail();

        // Buat Lab Mesin khusus prodi Mesin (TM)
        $prodiTm = Prodi::where('kode', 'TM')->first() ?? Prodi::create(['kode' => 'TM', 'nama' => 'Teknik Mesin', 'jenjang' => 'S1']);
        $this->labMesin = Ruangan::create([
            'nama' => 'Laboratorium Manufaktur Mesin',
            'jenis' => JenisRuangan::Laboratorium,
            'keterangan' => 'Lab Mesin',
            'aktif' => true,
        ]);
        $this->labMesin->prodis()->sync([$prodiTm->id]);

        $kategori = KategoriInventaris::first() ?? KategoriInventaris::create(['nama' => 'Elektronik']);

        // Inventaris di Lab Dasar (dalam cakupan IF)
        $this->proyektorLab = Inventaris::create([
            'kode' => 'INV-LAB-PRJ-01',
            'nama' => 'Proyektor Lab Dasar',
            'kategori_id' => $kategori->id,
            'ruangan_id' => $this->labDasar->id,
            'total' => 5,
            'tersedia' => 5,
            'aktif' => true,
        ]);

        // Inventaris di Ruang Seminar (non-lab / tidak dinaungi prodi)
        $this->kabelKonverterSeminar = Inventaris::create([
            'kode' => 'INV-SEM-KBL-01',
            'nama' => 'Kabel Konverter HDMI Ruang Seminar',
            'kategori_id' => $kategori->id,
            'ruangan_id' => $this->ruangSeminar->id,
            'total' => 4,
            'tersedia' => 4,
            'aktif' => true,
        ]);
    }

    /**
     * Uji 1: Admin menyetujui ruangan dan inventaris.
     */
    public function test_admin_menyetujui_ruangan_dan_inventaris(): void
    {
        $tanggal = now('Asia/Makassar')->addDays(3)->toDateString();

        // Permohonan ruangan
        $pinjamRuangan = PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-202611-0001',
            'user_id' => $this->mahasiswa->id,
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $tanggal,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'durasi_menit' => 120,
            'keperluan' => 'Seminar Proposal Mahasiswa',
            'status' => StatusPeminjamanRuangan::Diajukan,
        ]);

        // Permohonan inventaris (+ selfie pengajuan)
        $pinjamInventaris = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINJAM-B-202611-0001',
            'user_id' => $this->mahasiswa->id,
            'tanggal_pinjam' => $tanggal,
            'rencana_kembali' => $tanggal,
            'keperluan' => 'Peralatan Seminar',
            'status' => StatusPeminjamanInventaris::Diajukan,
            'selfie_mulai_berkas_id' => $this->buatBerkasSwafoto($this->mahasiswa)->id,
        ]);
        DetailPeminjamanInventaris::create([
            'peminjaman_id' => $pinjamInventaris->id,
            'inventaris_id' => $this->proyektorLab->id,
            'jumlah_pinjam' => 2,
            'kondisi_awal' => 'Baik',
        ]);

        // Admin setujui ruangan
        $responseRuangan = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.ruangan.setujui', $pinjamRuangan), [
                'catatan_admin' => 'Disetujui untuk kegiatan akademik.',
            ]);

        $responseRuangan->assertSessionHasNoErrors();
        $this->assertEquals(StatusPeminjamanRuangan::Disetujui, $pinjamRuangan->fresh()->status);
        $this->assertEquals($this->adminFakultas->id, $pinjamRuangan->fresh()->disetujui_oleh);

        // Admin setujui inventaris → langsung Dipinjam
        $stokAwal = $this->proyektorLab->fresh()->tersedia;
        $this->tandaiBerkasInventarisSiapDisetujui($pinjamInventaris, $this->adminFakultas);
        $responseInventaris = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.setujui', $pinjamInventaris));

        $responseInventaris->assertSessionHasNoErrors();
        $this->assertEquals(StatusPeminjamanInventaris::Dipinjam, $pinjamInventaris->fresh()->status);
        $this->assertEquals($stokAwal - 2, $this->proyektorLab->fresh()->tersedia);

        Notification::assertSentTo($this->mahasiswa, PeminjamanDisetujui::class);
        Notification::assertSentTo($this->mahasiswa, PeminjamanDiserahkan::class);
    }

    /**
     * Uji 2: Kepala Lab dalam cakupan dapat menyetujui sedangkan di luar cakupan 403.
     */
    public function test_kepala_lab_dalam_cakupan_dapat_menyetujui_sedangkan_di_luar_cakupan_ditolak_403(): void
    {
        $tanggal = now('Asia/Makassar')->addDays(4)->toDateString();

        // 1. Peminjaman dalam cakupan Kalab IF (Lab Dasar)
        $pinjamLabDasar = PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-202611-0002',
            'user_id' => $this->mahasiswa->id,
            'ruangan_id' => $this->labDasar->id,
            'tanggal_pinjam' => $tanggal,
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
            'durasi_menit' => 120,
            'keperluan' => 'Praktikum Mandiri',
            'status' => StatusPeminjamanRuangan::Diajukan,
        ]);

        $responseDalamCakupan = $this->actingAs($this->kalabInformatika)
            ->post(route('dasbor.dosen.laboratorium.ruangan.setujui', $pinjamLabDasar));

        $responseDalamCakupan->assertSessionHasNoErrors();
        $this->assertEquals(StatusPeminjamanRuangan::Disetujui, $pinjamLabDasar->fresh()->status);

        // 2. Peminjaman di luar cakupan Kalab IF (Lab Mesin)
        $pinjamLabMesin = PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-202611-0003',
            'user_id' => $this->mahasiswa->id,
            'ruangan_id' => $this->labMesin->id,
            'tanggal_pinjam' => $tanggal,
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '15:00:00',
            'durasi_menit' => 120,
            'keperluan' => 'Praktikum Mesin Bubut',
            'status' => StatusPeminjamanRuangan::Diajukan,
        ]);

        $responseLuarCakupan = $this->actingAs($this->kalabInformatika)
            ->post(route('dasbor.dosen.laboratorium.ruangan.setujui', $pinjamLabMesin));

        $responseLuarCakupan->assertForbidden();
        $this->assertEquals(StatusPeminjamanRuangan::Diajukan, $pinjamLabMesin->fresh()->status);
    }

    /**
     * Uji 3: Kepala Lab tidak dapat memutuskan permohonan campuran ruangan lab dan non-lab.
     */
    public function test_kepala_lab_tidak_dapat_memutuskan_permohonan_campuran_ruangan_lab_dan_non_lab(): void
    {
        $tanggal = now('Asia/Makassar')->addDays(5)->toDateString();

        $pinjamCampuran = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINJAM-B-202611-0002',
            'user_id' => $this->mahasiswa->id,
            'tanggal_pinjam' => $tanggal,
            'rencana_kembali' => $tanggal,
            'keperluan' => 'Kegiatan FRS Campuran',
            'status' => StatusPeminjamanInventaris::Diajukan,
            'selfie_mulai_berkas_id' => $this->buatBerkasSwafoto($this->mahasiswa)->id,
        ]);

        // Item 1: Dari Lab Dasar (dalam cakupan Kalab IF)
        DetailPeminjamanInventaris::create([
            'peminjaman_id' => $pinjamCampuran->id,
            'inventaris_id' => $this->proyektorLab->id,
            'jumlah_pinjam' => 1,
            'kondisi_awal' => 'Baik',
        ]);

        // Item 2: Dari Ruang Seminar (non-lab / bukan naungan Kalab IF)
        DetailPeminjamanInventaris::create([
            'peminjaman_id' => $pinjamCampuran->id,
            'inventaris_id' => $this->kabelKonverterSeminar->id,
            'jumlah_pinjam' => 1,
            'kondisi_awal' => 'Baik',
        ]);

        // Kalab IF mencoba menyetujui -> harus ditolak 403 Forbidden!
        $response = $this->actingAs($this->kalabInformatika)
            ->post(route('dasbor.dosen.laboratorium.inventaris.setujui', $pinjamCampuran));

        $response->assertForbidden();
        $this->assertEquals(StatusPeminjamanInventaris::Diajukan, $pinjamCampuran->fresh()->status);

        // Namun Admin Fakultas berwenang menyetujui permohonan campuran ini
        $this->tandaiBerkasInventarisSiapDisetujui($pinjamCampuran, $this->adminFakultas);
        $responseAdmin = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.setujui', $pinjamCampuran));

        $responseAdmin->assertSessionHasNoErrors();
        $this->assertEquals(StatusPeminjamanInventaris::Dipinjam, $pinjamCampuran->fresh()->status);
    }

    /**
     * Uji 4: Tolak mengembalikan ke pemohon untuk perbaikan (bukan penolakan permanen).
     */
    public function test_penolakan_wajib_beralasan_pada_ruangan_dan_inventaris(): void
    {
        $tanggal = now('Asia/Makassar')->addDays(6)->toDateString();

        $pinjamTanpaCatatan = PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-202611-0004A',
            'user_id' => $this->mahasiswa->id,
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $tanggal,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'durasi_menit' => 120,
            'keperluan' => 'Kegiatan X',
            'status' => StatusPeminjamanRuangan::Diajukan,
        ]);

        // Tanpa catatan eksplisit: tetap dikembalikan, catatan default digabung otomatis
        $responseTanpaCatatan = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.ruangan.tolak', $pinjamTanpaCatatan), [
                'alasan_penolakan' => '',
            ]);
        $responseTanpaCatatan->assertSessionHasNoErrors();
        $this->assertEquals(StatusPeminjamanRuangan::PerluRevisi, $pinjamTanpaCatatan->fresh()->status);
        $this->assertNotEmpty($pinjamTanpaCatatan->fresh()->alasan_penolakan);

        $pinjamRuangan = PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-202611-0004',
            'user_id' => $this->mahasiswa->id,
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $tanggal,
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
            'durasi_menit' => 120,
            'keperluan' => 'Kegiatan Y',
            'status' => StatusPeminjamanRuangan::Diajukan,
        ]);

        // Dengan catatan eksplisit: disimpan dan status Perlu Revisi
        $responseBerhasil = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.ruangan.tolak', $pinjamRuangan), [
                'alasan_penolakan' => 'Ruangan telah dipesan untuk agenda pimpinan dekanat.',
            ]);
        $responseBerhasil->assertSessionHasNoErrors();
        $this->assertEquals(StatusPeminjamanRuangan::PerluRevisi, $pinjamRuangan->fresh()->status);
        $this->assertEquals('Ruangan telah dipesan untuk agenda pimpinan dekanat.', $pinjamRuangan->fresh()->alasan_penolakan);

        Notification::assertSentTo($this->mahasiswa, PeminjamanDitolak::class);
    }

    /**
     * Uji 5: Stok berkurang atomik saat disetujui dan persetujuan gagal bersih saat stok tidak cukup.
     */
    public function test_stok_berkurang_atomik_saat_disetujui_dan_persetujuan_gagal_bersih_saat_stok_tidak_cukup(): void
    {
        $tanggal = now('Asia/Makassar')->addDays(7)->toDateString();

        // Atur stok tersedia proyektor menjadi tepat 2 unit
        $this->proyektorLab->update(['total' => 2, 'tersedia' => 2]);

        // Permohonan 1 meminta 2 unit
        $pinjam1 = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINJAM-B-202611-0003',
            'user_id' => $this->mahasiswa->id,
            'tanggal_pinjam' => $tanggal,
            'rencana_kembali' => $tanggal,
            'keperluan' => 'Kuliah Tamu',
            'status' => StatusPeminjamanInventaris::Diajukan,
            'selfie_mulai_berkas_id' => $this->buatBerkasSwafoto($this->mahasiswa)->id,
        ]);
        DetailPeminjamanInventaris::create([
            'peminjaman_id' => $pinjam1->id,
            'inventaris_id' => $this->proyektorLab->id,
            'jumlah_pinjam' => 2,
            'kondisi_awal' => 'Baik',
        ]);

        // Permohonan 2 meminta 1 unit
        $pinjam2 = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINJAM-B-202611-0004',
            'user_id' => $this->mahasiswa->id,
            'tanggal_pinjam' => $tanggal,
            'rencana_kembali' => $tanggal,
            'keperluan' => 'Workshop Organisasi',
            'status' => StatusPeminjamanInventaris::Diajukan,
            'selfie_mulai_berkas_id' => $this->buatBerkasSwafoto($this->mahasiswa)->id,
        ]);
        DetailPeminjamanInventaris::create([
            'peminjaman_id' => $pinjam2->id,
            'inventaris_id' => $this->proyektorLab->id,
            'jumlah_pinjam' => 1,
            'kondisi_awal' => 'Baik',
        ]);

        // 1. Setujui Permohonan 1 -> stok berkurang menjadi 0, status Dipinjam
        $this->tandaiBerkasInventarisSiapDisetujui($pinjam1, $this->adminFakultas);
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.setujui', $pinjam1));

        $this->assertEquals(StatusPeminjamanInventaris::Dipinjam, $pinjam1->fresh()->status);
        $this->assertEquals(0, $this->proyektorLab->fresh()->tersedia);

        // 2. Coba setujui Permohonan 2 saat stok sudah 0 -> gagal bersih!
        $this->tandaiBerkasInventarisSiapDisetujui($pinjam2, $this->adminFakultas);
        $responseGagal = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.setujui', $pinjam2));

        $responseGagal->assertSessionHasErrors('stok');
        $this->assertEquals(StatusPeminjamanInventaris::Diajukan, $pinjam2->fresh()->status);
        $this->assertEquals(0, $this->proyektorLab->fresh()->tersedia);
    }

    /**
     * Uji 6: Setujui digabung serah terima — status langsung Dipinjam.
     */
    public function test_setujui_langsung_mengubah_status_menjadi_dipinjam(): void
    {
        $tanggal = now('Asia/Makassar')->addDays(8)->toDateString();

        $pinjam = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINJAM-B-202611-0005',
            'user_id' => $this->mahasiswa->id,
            'tanggal_pinjam' => $tanggal,
            'rencana_kembali' => $tanggal,
            'keperluan' => 'Praktikum Jaringan',
            'status' => StatusPeminjamanInventaris::Diajukan,
            'selfie_mulai_berkas_id' => $this->buatBerkasSwafoto($this->mahasiswa)->id,
        ]);
        DetailPeminjamanInventaris::create([
            'peminjaman_id' => $pinjam->id,
            'inventaris_id' => $this->proyektorLab->id,
            'jumlah_pinjam' => 1,
            'kondisi_awal' => 'Baik',
        ]);

        $this->tandaiBerkasInventarisSiapDisetujui($pinjam, $this->adminFakultas);
        $response = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.setujui', $pinjam));

        $response->assertSessionHasNoErrors();
        $this->assertEquals(StatusPeminjamanInventaris::Dipinjam, $pinjam->fresh()->status);
        $this->assertEquals($this->adminFakultas->id, $pinjam->fresh()->petugas_serah_terima_id);
        $this->assertNotNull($pinjam->fresh()->diserahkan_pada);

        Notification::assertSentTo($this->mahasiswa, PeminjamanDiserahkan::class);
    }

    /**
     * Uji 7: Pengembalian bertingkat (semua layak menjadi Selesai dengan stok pulih, ada rusak/hilang menjadi SelesaiCatatan).
     */
    public function test_pengembalian_bertingkat_layak_vs_rusak_hilang(): void
    {
        $tanggal = now('Asia/Makassar')->toDateString();

        // Kasus A: Semua layak -> Selesai dan stok pulih penuh
        $stokAwal = $this->proyektorLab->fresh()->tersedia;
        $pinjamA = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINJAM-B-202611-0006',
            'user_id' => $this->mahasiswa->id,
            'tanggal_pinjam' => $tanggal,
            'rencana_kembali' => $tanggal,
            'keperluan' => 'Presentasi A',
            'status' => StatusPeminjamanInventaris::Dipinjam,
            'diserahkan_pada' => now(),
        ]);
        $detailA = DetailPeminjamanInventaris::create([
            'peminjaman_id' => $pinjamA->id,
            'inventaris_id' => $this->proyektorLab->id,
            'jumlah_pinjam' => 2,
            'kondisi_awal' => 'Baik',
        ]);

        $this->unggahSwafotoPengembalian($pinjamA);

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.pengembalian', $pinjamA), [
                'items' => [
                    [
                        'detail_id' => $detailA->id,
                        'layak' => 2,
                        'rusak' => 0,
                        'hilang' => 0,
                        'catatan' => 'Kembali lengkap dan berfungsi normal.',
                    ],
                ],
                'catatan_pengembalian' => 'Selesai tanpa kendala.',
            ]);

        $this->assertEquals(StatusPeminjamanInventaris::Selesai, $pinjamA->fresh()->status);
        $this->assertEquals($stokAwal + 2, $this->proyektorLab->fresh()->tersedia);

        // Kasus B: Ada 1 rusak dan 1 layak dari 2 yang dipinjam -> SelesaiCatatan, stok hanya bertambah 1
        $stokSebelumB = $this->proyektorLab->fresh()->tersedia;
        $pinjamB = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINJAM-B-202611-0007',
            'user_id' => $this->mahasiswa->id,
            'tanggal_pinjam' => $tanggal,
            'rencana_kembali' => $tanggal,
            'keperluan' => 'Presentasi B',
            'status' => StatusPeminjamanInventaris::Dipinjam,
            'diserahkan_pada' => now(),
        ]);
        $detailB = DetailPeminjamanInventaris::create([
            'peminjaman_id' => $pinjamB->id,
            'inventaris_id' => $this->proyektorLab->id,
            'jumlah_pinjam' => 2,
            'kondisi_awal' => 'Baik',
        ]);

        $this->unggahSwafotoPengembalian($pinjamB);

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.pengembalian', $pinjamB), [
                'items' => [
                    [
                        'detail_id' => $detailB->id,
                        'layak' => 1,
                        'rusak' => 1,
                        'hilang' => 0,
                        'catatan' => 'Port HDMI rusak longgar.',
                    ],
                ],
                'catatan_pengembalian' => 'Peminjam menandatangani berita acara kerusakan.',
            ]);

        $this->assertEquals(StatusPeminjamanInventaris::SelesaiCatatan, $pinjamB->fresh()->status);
        // Hanya 1 unit layak yang memulihkan stok
        $this->assertEquals($stokSebelumB + 1, $this->proyektorLab->fresh()->tersedia);

        Notification::assertSentTo($this->mahasiswa, PeminjamanDikembalikan::class);
    }

    /**
     * Uji 8: Jumlah layak, rusak, dan hilang yang tidak sama dengan jumlah pinjam ditolak.
     */
    public function test_jumlah_layak_rusak_dan_hilang_yang_tidak_sama_dengan_jumlah_pinjam_ditolak(): void
    {
        $tanggal = now('Asia/Makassar')->toDateString();

        $pinjam = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINJAM-B-202611-0008',
            'user_id' => $this->mahasiswa->id,
            'tanggal_pinjam' => $tanggal,
            'rencana_kembali' => $tanggal,
            'keperluan' => 'Uji Validasi Kuantitas',
            'status' => StatusPeminjamanInventaris::Dipinjam,
            'diserahkan_pada' => now(),
        ]);
        $detail = DetailPeminjamanInventaris::create([
            'peminjaman_id' => $pinjam->id,
            'inventaris_id' => $this->proyektorLab->id,
            'jumlah_pinjam' => 3, // Dipinjam 3 unit
            'kondisi_awal' => 'Baik',
        ]);

        $this->unggahSwafotoPengembalian($pinjam);

        // Laporan hanya berjumlah 1 + 1 + 0 = 2 unit (tidak sama dengan 3)
        $response = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.pengembalian', $pinjam), [
                'items' => [
                    [
                        'detail_id' => $detail->id,
                        'layak' => 1,
                        'rusak' => 1,
                        'hilang' => 0,
                        'catatan' => 'Total kurang',
                    ],
                ],
            ]);

        $response->assertSessionHasErrors('items');
        $this->assertEquals(StatusPeminjamanInventaris::Dikembalikan, $pinjam->fresh()->status);
    }

    /**
     * Uji 9: Keputusan ganda dari Admin dan Kepala Lab tidak menghasilkan dua persetujuan (race condition tertutup).
     */
    public function test_keputusan_ganda_tidak_menghasilkan_dua_persetujuan(): void
    {
        $tanggal = now('Asia/Makassar')->addDays(10)->toDateString();

        $pinjam = PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-202611-0009',
            'user_id' => $this->mahasiswa->id,
            'ruangan_id' => $this->labDasar->id,
            'tanggal_pinjam' => $tanggal,
            'jam_mulai' => '14:00:00',
            'jam_selesai' => '16:00:00',
            'durasi_menit' => 120,
            'keperluan' => 'Uji Balapan Persetujuan',
            'status' => StatusPeminjamanRuangan::Diajukan,
        ]);

        // 1. Admin menyetujui terlebih dahulu
        $resAdmin = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.ruangan.setujui', $pinjam));
        $resAdmin->assertSessionHasNoErrors();
        $this->assertEquals(StatusPeminjamanRuangan::Disetujui, $pinjam->fresh()->status);

        // 2. Kepala Lab mencoba menyetujui ulang permohonan yang sama
        $resKalab = $this->actingAs($this->kalabInformatika)
            ->post(route('dasbor.dosen.laboratorium.ruangan.setujui', $pinjam));

        // Karena status sudah Disetujui, sistem menolak proses ulang
        $resKalab->assertSessionHasErrors('status');
        $this->assertEquals($this->adminFakultas->id, $pinjam->fresh()->disetujui_oleh);
    }

    /**
     * Uji 10: Dekan dan Wakil Dekan tidak dapat memutuskan (403), hanya dapat memantau / melihat.
     */
    public function test_dekan_dan_wakil_dekan_tidak_dapat_memutuskan_hanya_melihat(): void
    {
        $tanggal = now('Asia/Makassar')->addDays(11)->toDateString();

        $pinjamRuangan = PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-202611-0010',
            'user_id' => $this->mahasiswa->id,
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $tanggal,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'durasi_menit' => 120,
            'keperluan' => 'Uji Hak Dekanat',
            'status' => StatusPeminjamanRuangan::Diajukan,
        ]);

        $pinjamInventaris = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINJAM-B-202611-0010',
            'user_id' => $this->mahasiswa->id,
            'tanggal_pinjam' => $tanggal,
            'rencana_kembali' => $tanggal,
            'keperluan' => 'Uji Hak Dekanat Inv',
            'status' => StatusPeminjamanInventaris::Diajukan,
        ]);
        DetailPeminjamanInventaris::create([
            'peminjaman_id' => $pinjamInventaris->id,
            'inventaris_id' => $this->proyektorLab->id,
            'jumlah_pinjam' => 1,
            'kondisi_awal' => 'Baik',
        ]);

        // 1. Dekan dapat melihat halaman pemantauan dan detail
        $this->actingAs($this->dekan)
            ->get(route('dasbor.sarpras.pemantauan'))
            ->assertOk();

        $this->actingAs($this->dekan)
            ->get(route('dasbor.sarpras.pemantauan.ruangan', $pinjamRuangan))
            ->assertOk();

        $this->actingAs($this->dekan)
            ->get(route('dasbor.sarpras.pemantauan.inventaris', $pinjamInventaris))
            ->assertOk();

        // 2. Dekan mencoba menyetujui ruangan -> 403 Forbidden!
        $this->actingAs($this->dekan)
            ->post(route('dasbor.admin-fakultas.sarpras.ruangan.setujui', $pinjamRuangan))
            ->assertForbidden();

        // 3. Wakil Dekan mencoba menyetujui inventaris -> 403 Forbidden!
        $this->actingAs($this->wadek)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.setujui', $pinjamInventaris))
            ->assertForbidden();

        // Status permohonan tetap Diajukan
        $this->assertEquals(StatusPeminjamanRuangan::Diajukan, $pinjamRuangan->fresh()->status);
        $this->assertEquals(StatusPeminjamanInventaris::Diajukan, $pinjamInventaris->fresh()->status);
    }
}
