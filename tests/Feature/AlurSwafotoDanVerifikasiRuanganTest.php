<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\JabatanDosen;
use App\Models\PeminjamanRuangan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\Ruangan;
use App\Models\User;
use App\Notifications\PeminjamanDitolak;
use App\Services\PeminjamanRuanganService;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AlurSwafotoDanVerifikasiRuanganTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $mahasiswaLain;

    protected User $adminFakultas;

    protected User $kalabInformatika;

    protected User $kalabLuarCakupan;

    protected Ruangan $ruangSeminar;

    protected Ruangan $labDasar;

    protected PeminjamanRuanganService $ruanganService;

    protected string $tanggalUji;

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

        $this->ruanganService = app(PeminjamanRuanganService::class);
        $this->tanggalUji = now('Asia/Makassar')->addDays(2)->toDateString();

        $this->mahasiswa = User::factory()->create([
            'nama' => 'Mahasiswa Pemohon Ruangan',
            'email' => 'pemohon.ruangan@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        $this->mahasiswaLain = User::factory()->create([
            'nama' => 'Mahasiswa Lain',
            'email' => 'lain.ruangan@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswaLain->tetapkanPeran(PeranKode::Mahasiswa);

        $this->adminFakultas = User::factory()->create([
            'nama' => 'Admin Sarpras Ruangan',
            'email' => 'admin.ruangan@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $prodiIf = Prodi::where('kode', 'IF')->firstOrFail();
        $prodiLain = Prodi::create([
            'kode' => 'ARS',
            'nama' => 'Arsitektur',
            'jenjang' => 'S1',
            'is_active' => true,
        ]);

        $this->kalabInformatika = User::factory()->create([
            'nama' => 'Kalab IF',
            'email' => 'kalab.if.ruangan@uts.ac.id',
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

        $this->kalabLuarCakupan = User::factory()->create([
            'nama' => 'Kalab Luar',
            'email' => 'kalab.luar.ruangan@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->kalabLuarCakupan->tetapkanPeran(PeranKode::Dosen);
        JabatanDosen::create([
            'dosen_id' => $this->kalabLuarCakupan->id,
            'prodi_id' => $prodiLain->id,
            'jenis' => JenisJabatan::KepalaLab,
            'nama_lab' => 'Laboratorium Luar',
            'mulai' => now()->subYear()->toDateString(),
            'berakhir' => null,
        ]);

        $this->ruangSeminar = Ruangan::where('nama', 'Seminar Fakultas')->firstOrFail();
        $this->labDasar = Ruangan::where('nama', 'Laboratorium Dasar')->firstOrFail();
    }

    protected function buatPeminjamanDisetujui(?Ruangan $ruangan = null): PeminjamanRuangan
    {
        $peminjaman = $this->ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => ($ruangan ?? $this->ruangSeminar)->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Uji Alur Swafoto dan Verifikasi Ruangan',
        ]);

        return $this->ruanganService->setujui($peminjaman, $this->adminFakultas, 'Disetujui untuk pengujian.');
    }

    public function test_stepper_empat_langkah_tampil_sesuai_status_dan_status_dibatalkan_pada_halaman_pemohon_dan_petugas(): void
    {
        $peminjaman = $this->ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangSeminar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Uji Stepper 4 Langkah',
        ]);

        $this->assertSame(1, $peminjaman->status->langkahStepper());

        foreach ([
            route('dasbor.mahasiswa.peminjaman-ruangan.show', $peminjaman),
            route('dasbor.sarpras.pemantauan.ruangan', $peminjaman),
        ] as $url) {
            $actor = str_contains($url, 'pemantauan') ? $this->adminFakultas : $this->mahasiswa;
            $this->actingAs($actor)
                ->get($url)
                ->assertOk()
                ->assertSee('Diajukan')
                ->assertSee('Disetujui')
                ->assertSee('Verifikasi')
                ->assertSee('Selesai')
                ->assertDontSee('Swafoto mulai');
        }

        $peminjaman = $this->ruanganService->setujui($peminjaman, $this->adminFakultas);
        $this->assertSame(2, $peminjaman->status->langkahStepper());

        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai', $peminjaman), [
                'foto_selfie' => UploadedFile::fake()->image('selesai.jpg', 640, 480),
            ])
            ->assertRedirect();
        $peminjaman->refresh();
        $this->assertSame(3, $peminjaman->status->langkahStepper());

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.ruangan.verifikasi-selesai', $peminjaman), [
                'catatan_admin' => 'Kondisi ruangan baik.',
            ])
            ->assertRedirect();
        $peminjaman->refresh();
        $this->assertSame(4, $peminjaman->status->langkahStepper());

        // Cek status dibatalkan mengembalikan langkah null dan menampilkan banner status
        $pDibatalkan = $this->ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->labDasar->id,
            'tanggal_pinjam' => $this->tanggalUji,
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'keperluan' => 'Uji Stepper Dibatalkan',
        ]);
        $pDibatalkan = $this->ruanganService->batalkan($pDibatalkan, $this->mahasiswa, 'Acara ditunda.');
        $this->assertNull($pDibatalkan->status->langkahStepper());

        $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.peminjaman-ruangan.show', $pDibatalkan))
            ->assertOk()
            ->assertSee('Status Permohonan: Dibatalkan')
            ->assertSee('Acara ditunda.');
    }

    public function test_unggah_swafoto_selesai_menyimpan_metadata_lokasi_gps_dan_tampil_di_pemohon_serta_petugas(): void
    {
        $peminjaman = $this->buatPeminjamanDisetujui();

        // Pastikan kontrol kamera dan lokasi ringkas di kamera-swafoto hadir di halaman pemohon
        $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.peminjaman-ruangan.show', $peminjaman))
            ->assertOk()
            ->assertDontSee('Ambil / Perbarui Lokasi')
            ->assertDontSee('Swafoto Mulai Penggunaan')
            ->assertDontSee('kamera tidak dicerminkan')
            ->assertSee("facing === 'user' ? 'transform: scaleX(-1);' : 'transform: none;'", false)
            ->assertSee('izin kamera dan lokasi')
            ->assertSee('Coba Ulang Lokasi')
            ->assertSee('Batalkan Foto')
            ->assertSee('Tutup Kamera');

        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai', $peminjaman), [
                'foto_selfie' => UploadedFile::fake()->image('selesai-gps.jpg', 640, 480),
                'selfie_lat' => '-8.58400',
                'selfie_lng' => '116.11700',
                'selfie_akurasi' => '8',
                'selfie_waktu_lokal' => '06/12/2026 11:02:00 WITA',
            ])
            ->assertSessionHasNoErrors();

        $peminjaman->refresh();
        $berkasSelesai = $peminjaman->selfieSelesai;
        $this->assertNotNull($berkasSelesai);
        $this->assertTrue($berkasSelesai->metadata['lokasi_tersedia']);
        $this->assertSame(-8.584, $berkasSelesai->metadata['lat']);
        $this->assertSame(116.117, $berkasSelesai->metadata['lng']);
        $this->assertIsInt($berkasSelesai->metadata['jarak_kampus_m']);
        $this->assertGreaterThan(0, $berkasSelesai->metadata['jarak_kampus_m']);
        $this->assertSame('06/12/2026 11:02:00 WITA', $berkasSelesai->metadata['waktu_lokal']);

        $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.peminjaman-ruangan.show', $peminjaman))
            ->assertOk()
            ->assertSee('-8.58400, 116.11700')
            ->assertSee('dari kampus')
            ->assertSee('Lihat Peta')
            ->assertSee('06/12/2026 11:02:00 WITA');

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.sarpras.pemantauan.ruangan', $peminjaman))
            ->assertOk()
            ->assertDontSee('Swafoto Mulai Penggunaan')
            ->assertSee('-8.58400, 116.11700')
            ->assertSee('dari kampus')
            ->assertSee('Lihat Peta')
            ->assertSee('Verifikasi Penggunaan &amp; Swafoto Ruangan', false);
    }

    public function test_pemohon_dapat_mengganti_dan_membatalkan_swafoto_selesai(): void
    {
        $peminjaman = $this->buatPeminjamanDisetujui();

        // 1. Unggah swafoto selesai langsung dari status Disetujui -> MenungguVerifikasiSelesai
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai', $peminjaman), [
                'foto_selfie' => UploadedFile::fake()->image('selesai-1.jpg', 640, 480),
            ])
            ->assertSessionHasNoErrors();
        $peminjaman->refresh();
        $idSelesaiAwal = $peminjaman->selfie_selesai_berkas_id;
        $this->assertSame(StatusPeminjamanRuangan::MenungguVerifikasiSelesai, $peminjaman->status);

        // 2. Ganti swafoto selesai saat berstatus MenungguVerifikasiSelesai
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai', $peminjaman), [
                'foto_selfie' => UploadedFile::fake()->image('selesai-2.jpg', 640, 480),
            ])
            ->assertSessionHasNoErrors();
        $peminjaman->refresh();
        $this->assertSame(StatusPeminjamanRuangan::MenungguVerifikasiSelesai, $peminjaman->status);
        $this->assertNotSame($idSelesaiAwal, $peminjaman->selfie_selesai_berkas_id);

        // 3. Batalkan swafoto selesai -> status kembali ke Disetujui & selfie_selesai_berkas_id menjadi null
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai.batal', $peminjaman))
            ->assertSessionHasNoErrors();
        $peminjaman->refresh();
        $this->assertSame(StatusPeminjamanRuangan::Disetujui, $peminjaman->status);
        $this->assertNull($peminjaman->selfie_selesai_berkas_id);
        $this->assertNull($peminjaman->penilaian_berkas);
    }

    public function test_petugas_dapat_menolak_swafoto_selesai_untuk_perbaikan_pemohon(): void
    {
        $peminjaman = $this->buatPeminjamanDisetujui();

        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai', $peminjaman), [
                'foto_selfie' => UploadedFile::fake()->image('selesai-buram.jpg', 640, 480),
            ])
            ->assertSessionHasNoErrors();

        // Validasi catatan perbaikan minimal 5 karakter
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.ruangan.tolak-swafoto', $peminjaman), [
                'tahap' => 'selesai',
                'catatan_penolakan' => 'abc',
            ])
            ->assertSessionHasErrors('catatan_penolakan');

        // Tahap 'mulai' kini ditolak validasi
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.ruangan.tolak-swafoto', $peminjaman), [
                'tahap' => 'mulai',
                'catatan_penolakan' => 'Foto lama tidak valid.',
            ])
            ->assertSessionHasErrors('tahap');

        $alasanSelesai = 'Kursi ruangan belum dirapikan kembali saat foto diambil.';
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.ruangan.tolak-swafoto', $peminjaman), [
                'tahap' => 'selesai',
                'catatan_penolakan' => $alasanSelesai,
            ])
            ->assertSessionHasNoErrors();

        $peminjaman->refresh();
        $this->assertSame(StatusPeminjamanRuangan::Disetujui, $peminjaman->status);
        $this->assertNull($peminjaman->selfie_selesai_berkas_id);
        $this->assertSame('revisi', $peminjaman->penilaian_berkas['selfie_selesai']['status'] ?? null);
        $this->assertSame($alasanSelesai, $peminjaman->penilaian_berkas['selfie_selesai']['catatan'] ?? null);

        Notification::assertSentTo($this->mahasiswa, PeminjamanDitolak::class);

        $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.peminjaman-ruangan.show', $peminjaman))
            ->assertOk()
            ->assertSee('Swafoto Selesai Ditolak Petugas')
            ->assertSee($alasanSelesai);

        // Pemohon unggah ulang swafoto selesai -> tanda revisi selfie_selesai otomatis bersih
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai', $peminjaman), [
                'foto_selfie' => UploadedFile::fake()->image('selesai-rapi.jpg', 640, 480),
            ])
            ->assertSessionHasNoErrors();

        $peminjaman->refresh();
        $this->assertSame(StatusPeminjamanRuangan::MenungguVerifikasiSelesai, $peminjaman->status);
        $this->assertNull($peminjaman->penilaian_berkas);
    }

    public function test_verifikasi_selesai_oleh_admin_dan_kalab_mengakhiri_peminjaman_dan_mengosongkan_kalender(): void
    {
        $peminjaman = $this->buatPeminjamanDisetujui($this->labDasar);

        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai', $peminjaman), [
                'foto_selfie' => UploadedFile::fake()->image('lab-selesai.jpg', 640, 480),
            ])
            ->assertSessionHasNoErrors();

        // Antrean kalab menampilkan tombol Verifikasi Selesai
        $this->actingAs($this->kalabInformatika)
            ->withSession(['peran_aktif' => 'dosen'])
            ->get(route('dasbor.dosen.laboratorium'))
            ->assertOk()
            ->assertSee('Verifikasi Selesai');

        // Kalender masih terisi sebelum diverifikasi selesai
        $this->actingAs($this->mahasiswaLain)
            ->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->labDasar->id}&tanggal={$this->tanggalUji}")
            ->assertOk()
            ->assertJsonCount(1, 'data.blok_terisi');

        // Kalab dalam cakupan mengesahkan selesai
        $this->actingAs($this->kalabInformatika)
            ->post(route('dasbor.dosen.laboratorium.ruangan.verifikasi-selesai', $peminjaman), [
                'catatan_admin' => 'Lab Dasar bersih dan perangkat lengkap.',
            ])
            ->assertSessionHasNoErrors();

        $peminjaman->refresh();
        $this->assertSame(StatusPeminjamanRuangan::Selesai, $peminjaman->status);
        $this->assertSame('Lab Dasar bersih dan perangkat lengkap.', $peminjaman->catatan_admin);

        // Setelah Selesai, slot otomatis hilang dari kalender
        $this->actingAs($this->mahasiswaLain)
            ->getJson("/peminjaman-ruangan/ketersediaan?ruangan_id={$this->labDasar->id}&tanggal={$this->tanggalUji}")
            ->assertOk()
            ->assertJsonCount(0, 'data.blok_terisi');
    }

    public function test_batasan_otorisasi_batal_ganti_swafoto_dan_verifikasi_petugas(): void
    {
        $peminjaman = $this->buatPeminjamanDisetujui($this->labDasar);

        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai', $peminjaman), [
                'foto_selfie' => UploadedFile::fake()->image('selesai-auth.jpg', 640, 480),
            ])
            ->assertSessionHasNoErrors();

        // Pemohon lain dilarang membatalkan/mengganti swafoto milik orang lain -> 403
        $this->actingAs($this->mahasiswaLain)
            ->post(route('dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai.batal', $peminjaman))
            ->assertForbidden();

        $this->actingAs($this->mahasiswaLain)
            ->post(route('dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai', $peminjaman), [
                'foto_selfie' => UploadedFile::fake()->image('serobot.jpg', 640, 480),
            ])
            ->assertForbidden();

        // Mahasiswa dilarang memanggil rute verifikasi-selesai & tolak-swafoto -> 403
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.admin-fakultas.sarpras.ruangan.verifikasi-selesai', $peminjaman))
            ->assertForbidden();

        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.admin-fakultas.sarpras.ruangan.tolak-swafoto', $peminjaman), [
                'tahap' => 'selesai',
                'catatan_penolakan' => 'Mencoba akses petugas',
            ])
            ->assertForbidden();

        // Kepala Lab di luar cakupan dilarang memverifikasi atau menolak swafoto -> 403
        $this->actingAs($this->kalabLuarCakupan)
            ->post(route('dasbor.dosen.laboratorium.ruangan.verifikasi-selesai', $peminjaman))
            ->assertForbidden();

        $this->actingAs($this->kalabLuarCakupan)
            ->post(route('dasbor.dosen.laboratorium.ruangan.tolak-swafoto', $peminjaman), [
                'tahap' => 'selesai',
                'catatan_penolakan' => 'Di luar cakupan prodi',
            ])
            ->assertForbidden();
    }

    public function test_pembatalan_swafoto_selesai_setelah_penolakan_mereset_penilaian_dan_tampilan_petugas_jelas(): void
    {
        $peminjaman = $this->buatPeminjamanDisetujui();

        // Unggah swafoto selesai
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai', $peminjaman), [
                'foto_selfie' => UploadedFile::fake()->image('selesai.jpg', 640, 480),
            ])
            ->assertSessionHasNoErrors();

        // Petugas menolak swafoto selesai -> kembali Disetujui dengan penilaian revisi
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.ruangan.tolak-swafoto', $peminjaman), [
                'tahap' => 'selesai',
                'catatan_penolakan' => 'Foto tidak jelas, ulangi.',
            ])
            ->assertSessionHasNoErrors();

        $peminjaman->refresh();
        $this->assertSame(StatusPeminjamanRuangan::Disetujui, $peminjaman->status);
        $this->assertSame('revisi', $peminjaman->penilaian_berkas['selfie_selesai']['status'] ?? null);

        // Pemohon mengunggah ulang swafoto selesai -> penilaian lama bersih dan status MenungguVerifikasiSelesai
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai', $peminjaman), [
                'foto_selfie' => UploadedFile::fake()->image('selesai-ulang.jpg', 640, 480),
            ])
            ->assertSessionHasNoErrors();

        $peminjaman->refresh();
        $this->assertSame(StatusPeminjamanRuangan::MenungguVerifikasiSelesai, $peminjaman->status);
        $this->assertNull($peminjaman->penilaian_berkas);

        // Pemohon membatalkan swafoto selesai -> kembali ke Disetujui & penilaian_berkas tetap null
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai.batal', $peminjaman))
            ->assertSessionHasNoErrors();

        $peminjaman->refresh();
        $this->assertSame(StatusPeminjamanRuangan::Disetujui, $peminjaman->status);
        $this->assertNull($peminjaman->selfie_selesai_berkas_id);
        $this->assertNull($peminjaman->penilaian_berkas);

        // Halaman pemantauan petugas menampilkan panel Verifikasi Penggunaan tanpa kartu Penilaian Berkas kosong atau tombol Batalkan duplikat
        $halamanPetugas = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.sarpras.pemantauan.ruangan', $peminjaman))
            ->assertOk()
            ->assertDontSee('Tidak ada berkas yang diunggah pada permohonan ini.')
            ->assertSee('Verifikasi Penggunaan &amp; Swafoto Ruangan', false)
            ->assertSee('Menunggu pemohon mengunggah swafoto selesai penggunaan ruangan');

        $this->assertSame(1, substr_count($halamanPetugas->getContent(), 'Ya, Batalkan'));
    }
}
