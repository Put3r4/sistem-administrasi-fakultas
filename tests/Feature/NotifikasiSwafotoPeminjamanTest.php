<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPeminjamanInventaris;
use App\Models\Berkas;
use App\Models\Inventaris;
use App\Models\KategoriInventaris;
use App\Models\PeminjamanInventaris;
use App\Models\PeriodeAkademik;
use App\Models\Ruangan;
use App\Models\User;
use App\Notifications\PeminjamanDiajukan;
use App\Notifications\PeminjamanPerluAksiVerifikator;
use App\Services\BerkasService;
use App\Services\PeminjamanInventarisService;
use App\Services\PeminjamanRuanganService;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MenyiapkanSwafotoInventaris;
use Tests\TestCase;

class NotifikasiSwafotoPeminjamanTest extends TestCase
{
    use MenyiapkanSwafotoInventaris;
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $adminFakultas;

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
        $this->adminFakultas = $this->buatPengguna(PeranKode::AdminFakultas, 'Admin Fakultas');

        $kategori = KategoriInventaris::first() ?? KategoriInventaris::create(['nama' => 'Alat Presentasi']);

        $this->lcd = Inventaris::create([
            'kode' => 'INV-LCD-NF',
            'nama' => 'LCD Proyektor Notif',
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

    protected function ajukanDanSetujui(int $jumlah = 1): PeminjamanInventaris
    {
        $tanggal = now('Asia/Makassar')->toDateString();

        return $this->ajukanNilaiDanSetujuiInventaris(
            $this->mahasiswa,
            $this->adminFakultas,
            [
                'tanggal_pinjam' => $tanggal,
                'rencana_kembali' => $tanggal,
                'keperluan' => 'Pengujian notifikasi swafoto',
            ],
            [['inventaris_id' => $this->lcd->id, 'jumlah' => $jumlah]]
        );
    }

    public function test_peminjaman_diajukan_admin_memiliki_tautan(): void
    {
        $tanggal = now('Asia/Makassar')->toDateString();

        $pinjam = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            [
                'tanggal_pinjam' => $tanggal,
                'rencana_kembali' => $tanggal,
                'keperluan' => 'Uji tautan notifikasi',
            ],
            [['inventaris_id' => $this->lcd->id, 'jumlah' => 1]]
        );

        $this->adminFakultas->notify(new PeminjamanDiajukan($pinjam, 'admin'));

        Notification::assertSentTo($this->adminFakultas, PeminjamanDiajukan::class, function (PeminjamanDiajukan $notif) {
            $data = $notif->toArray($this->adminFakultas);

            return isset($data['tautan'])
                && is_string($data['tautan'])
                && $data['tautan'] !== ''
                && str_contains($data['tautan'], '/pemantauan/');
        });
    }

    public function test_ajukan_dengan_swafoto_menyimpan_selfie_mulai(): void
    {
        $tanggal = now('Asia/Makassar')->toDateString();

        $pinjam = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            [
                'tanggal_pinjam' => $tanggal,
                'rencana_kembali' => $tanggal,
                'keperluan' => 'Uji selfie saat ajukan',
            ],
            [['inventaris_id' => $this->lcd->id, 'jumlah' => 1]]
        );

        $this->assertNotNull($pinjam->selfie_mulai_berkas_id);
        $this->assertSame(StatusPeminjamanInventaris::Diajukan, $pinjam->status);
    }

    public function test_unggah_swafoto_kembali_mengirim_notif_admin_dengan_tautan(): void
    {
        $pinjam = $this->ajukanDanSetujui(1);
        $this->assertSame(StatusPeminjamanInventaris::Dipinjam, $pinjam->fresh()->status);
        Notification::fake();

        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->post(route('dasbor.mahasiswa.peminjaman-inventaris.selfie-selesai', $pinjam), [
                'foto_selfie' => UploadedFile::fake()->image('kembali.jpg', 640, 480),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusPeminjamanInventaris::Dikembalikan, $pinjam->fresh()->status);

        Notification::assertSentTo($this->adminFakultas, PeminjamanPerluAksiVerifikator::class, function (PeminjamanPerluAksiVerifikator $notif) {
            $data = $notif->toArray($this->adminFakultas);

            return $notif->aksi === PeminjamanPerluAksiVerifikator::AKSI_KONFIRMASI_KEMBALI
                && isset($data['tautan'])
                && $data['tautan'] !== '';
        });
    }

    public function test_metadata_swafoto_tersimpan_saat_ajukan_via_http(): void
    {
        Storage::fake('local');

        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->post(route('dasbor.mahasiswa.peminjaman-inventaris.store'), [
                'tanggal_pinjam' => now('Asia/Makassar')->toDateString(),
                'rencana_kembali' => now('Asia/Makassar')->toDateString(),
                'keperluan' => 'Uji metadata selfie ajukan',
                'kategori' => 'pribadi',
                'items' => [['inventaris_id' => $this->lcd->id, 'jumlah' => 1]],
                'foto_selfie' => UploadedFile::fake()->image('swafoto.jpg', 640, 480),
                'selfie_lat' => '',
                'selfie_lng' => '',
                'selfie_waktu_lokal' => '05/12/2026 11:15:00 WITA',
            ])
            ->assertSessionHasNoErrors();

        $pinjam = PeminjamanInventaris::latest('id')->first();
        $this->assertNotNull($pinjam?->selfie_mulai_berkas_id);
        $berkas = $pinjam->selfieMulai;
        $this->assertNotNull($berkas);
        $this->assertIsArray($berkas->metadata);
        $this->assertFalse($berkas->metadata['lokasi_tersedia']);
        $this->assertSame('05/12/2026 11:15:00 WITA', $berkas->metadata['waktu_lokal']);
    }

    public function test_metadata_swafoto_dengan_koordinat_tersimpan(): void
    {
        $service = app(BerkasService::class);
        $bersih = $service->bersihkanMetadataSelfie([
            'lat' => '-8.58300',
            'lng' => '116.11600',
            'akurasi' => '12.5',
            'waktu_lokal' => '05/12/2026 12:00:00 WITA',
        ]);

        $this->assertTrue($bersih['lokasi_tersedia']);
        $this->assertSame(-8.583, $bersih['lat']);
        $this->assertSame(116.116, $bersih['lng']);
        $this->assertSame(12.5, $bersih['akurasi']);
    }

    public function test_antrean_sarpras_menampilkan_tombol_periksa_dan_detail_bukti(): void
    {
        $pinjam = $this->ajukanDanSetujui(1);

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('dasbor.admin-fakultas.peminjaman', ['tab' => 'inventaris']))
            ->assertOk()
            ->assertSee('Periksa')
            ->assertSee(route('dasbor.sarpras.pemantauan.inventaris', $pinjam), false);

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('dasbor.sarpras.pemantauan.inventaris', $pinjam))
            ->assertOk()
            ->assertSee('Bukti Swafoto Peminjam')
            ->assertSee('Swafoto Pengajuan');
    }

    public function test_dasbor_admin_menampilkan_metrik_verifikasi_pinjam_dan_pengembalian(): void
    {
        $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            [
                'tanggal_pinjam' => now('Asia/Makassar')->toDateString(),
                'rencana_kembali' => now('Asia/Makassar')->toDateString(),
                'keperluan' => 'Uji metrik',
            ],
            [['inventaris_id' => $this->lcd->id, 'jumlah' => 1]]
        );

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('dasbor.admin-fakultas'))
            ->assertOk()
            ->assertSee('Perlu Verifikasi Pinjam')
            ->assertSee('Perlu Verifikasi Pengembalian');
    }

    public function test_dasbor_admin_menampilkan_antrean_peminjaman_mirip_dokumen(): void
    {
        $pinjam = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            [
                'tanggal_pinjam' => now('Asia/Makassar')->toDateString(),
                'rencana_kembali' => now('Asia/Makassar')->toDateString(),
                'keperluan' => 'Uji antrean',
            ],
            [['inventaris_id' => $this->lcd->id, 'jumlah' => 1]]
        );

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('dasbor.admin-fakultas'))
            ->assertOk()
            ->assertSee('Antrean Peminjaman Masuk')
            ->assertSee($pinjam->nomor_peminjaman)
            ->assertSee('Peminjaman Inventaris')
            ->assertSee(route('dasbor.sarpras.pemantauan.inventaris', $pinjam), false);
    }

    public function test_halaman_periksa_menampilkan_setujui_tolak_dan_penilaian_berkas(): void
    {
        $tanggal = now('Asia/Makassar')->toDateString();
        $pinjam = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            [
                'tanggal_pinjam' => $tanggal,
                'rencana_kembali' => $tanggal,
                'keperluan' => 'Uji putusan periksa',
            ],
            [['inventaris_id' => $this->lcd->id, 'jumlah' => 1]]
        );

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('dasbor.sarpras.pemantauan.inventaris', $pinjam))
            ->assertOk()
            ->assertSee('Penilaian Berkas')
            ->assertSee('Setujui')
            ->assertSee('Kembalikan untuk Revisi')
            ->assertSee('Revisi Berkas')
            ->assertDontSee('Tolak Permohonan');
    }

    public function test_setujui_tanpa_penilaian_manual_menandai_semua_sesuai(): void
    {
        $tanggal = now('Asia/Makassar')->toDateString();
        $surat = Berkas::factory()->create([
            'jenis' => JenisBerkas::Pengajuan,
            'diunggah_oleh' => $this->mahasiswa->id,
        ]);

        $pinjam = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            [
                'tanggal_pinjam' => $tanggal,
                'rencana_kembali' => $tanggal,
                'keperluan' => 'Uji penilaian surat',
                'nama_organisasi' => 'HIMA FRS',
                'surat_pengantar_berkas_id' => $surat->id,
            ],
            [['inventaris_id' => $this->lcd->id, 'jumlah' => 1]]
        );

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.setujui', $pinjam))
            ->assertSessionHasNoErrors();

        $pinjam = $pinjam->fresh();
        $this->assertSame(StatusPeminjamanInventaris::Dipinjam, $pinjam->status);

        $penilaian = is_array($pinjam->penilaian_berkas) ? $pinjam->penilaian_berkas : [];
        $this->assertSame('sesuai', $penilaian['surat_pengantar']['status'] ?? null);
        $this->assertSame('sesuai', $penilaian['selfie_mulai']['status'] ?? null);
    }

    public function test_halaman_pemantauan_ormawa_tidak_menduplikasi_berkas_surat_pengantar(): void
    {
        $tanggal = now('Asia/Makassar')->addDays(2)->toDateString();
        $ruangan = Ruangan::where('nama', 'Seminar Fakultas')->firstOrFail();

        $suratRuangan = Berkas::factory()->create([
            'jenis' => JenisBerkas::Pengajuan,
            'diunggah_oleh' => $this->mahasiswa->id,
            'mime' => 'application/pdf',
            'nama_asli' => 'pengantar-ruangan.pdf',
        ]);

        $peminjamanRuangan = app(PeminjamanRuanganService::class)->ajukan($this->mahasiswa, [
            'ruangan_id' => $ruangan->id,
            'tanggal_pinjam' => $tanggal,
            'tanggal_selesai' => $tanggal,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Musyawarah Kerja Ormawa',
            'nama_organisasi' => 'Himpunan Mahasiswa Informatika (HMIT)',
            'surat_pengantar_berkas_id' => $suratRuangan->id,
        ]);

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('dasbor.sarpras.pemantauan.ruangan', $peminjamanRuangan))
            ->assertOk()
            ->assertSee('Peminjaman atas nama Ormawa / Lembaga:')
            ->assertSee('Himpunan Mahasiswa Informatika (HMIT)')
            ->assertSee('Penilaian Berkas')
            ->assertSee('Surat Pengantar Kegiatan')
            ->assertSee('font-semibold text-neutral-700 text-sm block', false)
            ->assertSee(route('berkas.lihat', $suratRuangan->id), false)
            ->assertSee(route('berkas.unduh', $suratRuangan->id), false)
            ->assertDontSee('Berkas Surat Pengantar Kegiatan:');

        $suratInventaris = Berkas::factory()->create([
            'jenis' => JenisBerkas::Pengajuan,
            'diunggah_oleh' => $this->mahasiswa->id,
            'mime' => 'application/pdf',
            'nama_asli' => 'pengantar-inventaris.pdf',
        ]);

        $peminjamanInventaris = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            [
                'tanggal_pinjam' => $tanggal,
                'rencana_kembali' => $tanggal,
                'keperluan' => 'Peminjaman Alat Ormawa',
                'nama_organisasi' => 'Himpunan Mahasiswa Informatika (HMIT)',
                'surat_pengantar_berkas_id' => $suratInventaris->id,
            ],
            [['inventaris_id' => $this->lcd->id, 'jumlah' => 1]]
        );

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('dasbor.sarpras.pemantauan.inventaris', $peminjamanInventaris))
            ->assertOk()
            ->assertSee('Peminjaman atas nama Ormawa / Lembaga:')
            ->assertSee('Himpunan Mahasiswa Informatika (HMIT)')
            ->assertSee('Penilaian Berkas')
            ->assertSee('Surat Pengantar Kegiatan')
            ->assertSee(route('berkas.lihat', $suratInventaris->id), false)
            ->assertSee(route('berkas.unduh', $suratInventaris->id), false)
            ->assertDontSee('Berkas Surat Pengantar Kegiatan:');
    }
}
