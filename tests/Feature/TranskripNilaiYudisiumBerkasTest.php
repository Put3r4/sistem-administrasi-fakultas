<?php

namespace Tests\Feature;

use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\TahapYudisium;
use App\Models\Berkas;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Services\YudisiumService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TranskripNilaiYudisiumBerkasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            PeranSeeder::class,
            LayananKatalogSeeder::class,
        ]);
    }

    public function test_halaman_isi_data_yudisium_menampilkan_slot_unggah_transkrip(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $syarat = app(YudisiumService::class)->persyaratanTranskripPa();
        $this->assertNotNull($syarat);

        $halaman = $this->actingAs($mahasiswa)
            ->get(route('dasbor.mahasiswa.yudisium'));

        $halaman->assertOk();
        $halaman->assertSee('Transkrip Nilai', false);
        $halaman->assertSee('berkas\/unggah\/'.$syarat->id, false);
        $halaman->assertSee('Klik untuk pilih berkas', false);
        $halaman->assertSee('Pilih Berkas', false);
        $halaman->assertSee('accept=".pdf,.jpg,.png,.jpeg"', false);
    }

    public function test_mahasiswa_dapat_unggah_lihat_ganti_dan_hapus_transkrip_pada_isi_data(): void
    {
        Storage::fake('local');

        $mahasiswa = $this->buatMahasiswa();
        $layanan = Layanan::query()->where('kode', YudisiumService::KODE_LAYANAN_YUDISIUM)->firstOrFail();
        $syarat = app(YudisiumService::class)->persyaratanTranskripPa($layanan);
        $this->assertNotNull($syarat);

        $unggah = $this->actingAs($mahasiswa)->postJson(
            route('berkas.unggah', ['persyaratan' => $syarat->id]),
            ['berkas' => UploadedFile::fake()->create('Transkrip_Nilai.pdf', 180, 'application/pdf')],
        );

        $unggah->assertOk()
            ->assertJsonPath('sukses', true);
        $berkasId = (int) $unggah->json('berkas.id');
        $this->assertGreaterThan(0, $berkasId);
        $unggah->assertJsonPath('berkas.lihat_url', route('berkas.lihat', $berkasId));
        $unggah->assertJsonPath('berkas.unduh_url', route('berkas.unduh', $berkasId));
        $unggah->assertJsonPath('berkas.hapus_url', route('berkas.hapus', $berkasId));

        $berkas = Berkas::query()->findOrFail($berkasId);
        Storage::disk('local')->assertExists($berkas->path_privat);

        $halaman = $this->actingAs($mahasiswa)->get(route('dasbor.mahasiswa.yudisium'));
        $halaman->assertOk();
        $halaman->assertSee('Transkrip_Nilai.pdf', false);
        $halaman->assertSee('lihat_url', false);
        $halaman->assertSee('unduh_url', false);
        $halaman->assertSee('Ganti', false);
        $halaman->assertSee('aria-label="Hapus Berkas"', false);
        $halaman->assertSee('Hapus', false);
        $halaman->assertSee('Unduh', false);
        $this->assertStringContainsString(
            (string) $berkas->id,
            $halaman->getContent()
        );

        $lihat = $this->actingAs($mahasiswa)->get(route('berkas.lihat', $berkas));
        $lihat->assertOk();

        $unduh = $this->actingAs($mahasiswa)->get(route('berkas.unduh', $berkas));
        $unduh->assertOk();

        $ganti = $this->actingAs($mahasiswa)->postJson(
            route('berkas.unggah', [
                'persyaratan' => $syarat->id,
                'pengajuan' => $berkas->pengajuan_id,
            ]),
            ['berkas' => UploadedFile::fake()->create('Transkrip_Revisi.pdf', 200, 'application/pdf')],
        );
        $ganti->assertOk()->assertJsonPath('sukses', true);
        $berkasBaruId = (int) $ganti->json('berkas.id');
        $this->assertNotSame($berkasId, $berkasBaruId);
        $this->assertDatabaseMissing('berkas', ['id' => $berkasId]);
        Storage::disk('local')->assertMissing($berkas->path_privat);
        $berkasBaru = Berkas::query()->findOrFail($berkasBaruId);
        $this->assertTrue($berkasBaru->aktif);
        $this->assertSame(1, (int) $berkasBaru->versi);

        $hapus = $this->actingAs($mahasiswa)->deleteJson(route('berkas.hapus', $berkasBaruId));
        $hapus->assertOk()->assertJsonPath('sukses', true);
        $this->assertDatabaseMissing('berkas', ['id' => $berkasBaruId]);
    }

    public function test_dosen_pa_dapat_lihat_dan_unduh_transkrip_saat_verifikasi(): void
    {
        Storage::fake('local');

        $mahasiswa = $this->buatMahasiswa();
        $dosenPa = $this->buatDosenAktif();
        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $layanan = Layanan::query()->where('kode', YudisiumService::KODE_LAYANAN_YUDISIUM)->firstOrFail();
        $syarat = app(YudisiumService::class)->persyaratanTranskripPa($layanan);
        $this->assertNotNull($syarat);

        $unggah = $this->actingAs($mahasiswa)->postJson(
            route('berkas.unggah', ['persyaratan' => $syarat->id]),
            ['berkas' => UploadedFile::fake()->create('Transkrip_PA.pdf', 150, 'application/pdf')],
        );
        $unggah->assertOk();

        $pengajuanId = (string) $unggah->json('pengajuan_id');
        $pengajuan = Pengajuan::query()->findOrFail($pengajuanId);
        $berkas = Berkas::query()->findOrFail((int) $unggah->json('berkas.id'));

        app(YudisiumService::class)->daftarkanYudisium($pengajuan, [
            'judul_skripsi' => 'Judul Skripsi Untuk Verifikasi Transkrip Nilai',
        ], $mahasiswa);
        app(YudisiumService::class)->kirimKePa($pengajuan->fresh(['yudisium', 'layanan', 'berkas']), $mahasiswa);

        $this->assertSame(
            TahapYudisium::VerifikasiPa,
            $pengajuan->fresh()->yudisium?->tahap
        );

        $lihat = $this->actingAs($dosenPa)->get(route('berkas.lihat', $berkas));
        $lihat->assertOk();

        $unduh = $this->actingAs($dosenPa)->get(route('berkas.unduh', $berkas));
        $unduh->assertOk();

        $halaman = $this->actingAs($dosenPa)
            ->get(route('dasbor.dosen.tugas.yudisium.verifikasi', $pengajuan));
        $halaman->assertOk();
        $halaman->assertSee('Transkrip_PA.pdf', false);
        $halaman->assertSee(route('berkas.lihat', $berkas), false);
        $halaman->assertSee(route('berkas.unduh', $berkas), false);
    }

    public function test_mahasiswa_dapat_lihat_dan_unduh_transkrip_terkunci_saat_verifikasi_pa_tetapi_tidak_dapat_ubah_atau_hapus(): void
    {
        Storage::fake('local');

        $mahasiswa = $this->buatMahasiswa();
        $dosenPa = $this->buatDosenAktif();
        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $layanan = Layanan::query()->where('kode', YudisiumService::KODE_LAYANAN_YUDISIUM)->firstOrFail();
        $syarat = app(YudisiumService::class)->persyaratanTranskripPa($layanan);
        $this->assertNotNull($syarat);

        $unggah = $this->actingAs($mahasiswa)->postJson(
            route('berkas.unggah', ['persyaratan' => $syarat->id]),
            ['berkas' => UploadedFile::fake()->create('Transkrip_Terkirim.pdf', 160, 'application/pdf')],
        );
        $unggah->assertOk();

        $pengajuan = Pengajuan::query()->findOrFail((string) $unggah->json('pengajuan_id'));
        $berkas = Berkas::query()->findOrFail((int) $unggah->json('berkas.id'));

        app(YudisiumService::class)->daftarkanYudisium($pengajuan, [
            'judul_skripsi' => 'Judul Skripsi Untuk Uji Ringkasan Transkrip Terkunci',
        ], $mahasiswa);
        app(YudisiumService::class)->kirimKePa($pengajuan->fresh(['yudisium', 'layanan', 'berkas']), $mahasiswa);

        $halaman = $this->actingAs($mahasiswa)->get(route('dasbor.mahasiswa.yudisium'));
        $halaman->assertOk();
        $halaman->assertSee('data-ringkasan-berkas-transkrip', false);
        $halaman->assertSee('Transkrip_Terkirim.pdf', false);
        $halaman->assertSee('dapatDiedit: false', false);
        $halaman->assertSee('lihat_url', false);
        $halaman->assertSee('unduh_url', false);

        $unggahUlang = $this->actingAs($mahasiswa)->postJson(
            route('berkas.unggah', ['persyaratan' => $syarat->id, 'pengajuan' => $pengajuan->id]),
            ['berkas' => UploadedFile::fake()->create('Transkrip_Baru.pdf', 140, 'application/pdf')],
        );
        $unggahUlang->assertStatus(422)->assertJsonValidationErrors(['berkas']);

        $hapus = $this->actingAs($mahasiswa)->deleteJson(route('berkas.hapus', $berkas));
        $hapus->assertForbidden();
        $this->assertDatabaseHas('berkas', ['id' => $berkas->id]);
    }

    public function test_halaman_buat_tagihan_tanpa_subjudul_mahasiswa_aktif_dikecualikan(): void
    {
        $admin = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $admin->tetapkanPeran(PeranKode::AdminFakultas);

        $halaman = $this->actingAs($admin)->get(route('dasbor.tagihan.create'));
        $halaman->assertOk();
        $halaman->assertDontSee('Hanya mahasiswa berstatus Aktif pada prodi terpilih yang masuk ke daftar penerima.', false);
        $halaman->assertDontSee('Mahasiswa yang dikecualikan dapat dimasukkan kembali kapan saja.', false);
        $halaman->assertSee('Langkah 2: Angkatan', false);
    }

    /**
     * @param  array<string, mixed>  $profil
     */
    private function buatMahasiswa(array $profil = []): User
    {
        $mahasiswa = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create(array_merge([
            'user_id' => $mahasiswa->id,
        ], $profil));

        return $mahasiswa;
    }

    private function buatDosenAktif(): User
    {
        $dosen = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $dosen->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::factory()->create(['user_id' => $dosen->id]);

        return $dosen;
    }
}
