<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Models\Berkas;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class UnggahBerkasSebelumAjukanTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected Layanan $layanan;

    protected PersyaratanLayanan $syaratWajib;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(LayananKatalogSeeder::class);

        $this->mahasiswa = User::factory()->create([
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '220101001',
        ]);

        $this->layanan = Layanan::where('kode', '08')->firstOrFail();
        $this->syaratWajib = PersyaratanLayanan::where('layanan_id', $this->layanan->id)
            ->where('kode_slot', 'izin_prodi')
            ->firstOrFail();
    }

    public function test_formulir_pengajuan_menautkan_unggahan_berkas_ke_server(): void
    {
        $respons = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layanan->slug));

        $respons->assertOk();
        $respons->assertSee('berkas\\/unggah\\/'.$this->syaratWajib->id, false);
        $respons->assertDontSee('name="berkas"', false);
    }

    public function test_berkas_yang_diunggah_sebelum_draf_ikut_terkirim_saat_verifikasi(): void
    {
        $unggah = $this->actingAs($this->mahasiswa)->postJson(
            route('berkas.unggah', ['persyaratan' => $this->syaratWajib->id]),
            ['berkas' => UploadedFile::fake()->create('izin-prodi.pdf', 120, 'application/pdf')],
        );

        $unggah->assertOk();
        $pengajuanId = $unggah->json('pengajuan_id');
        $this->assertNotEmpty($pengajuanId);

        $pengajuan = Pengajuan::findOrFail($pengajuanId);
        $this->assertSame($this->mahasiswa->id, $pengajuan->user_id);
        $this->assertSame(StatusPengajuan::Draf, $pengajuan->status);
        $this->assertTrue(
            Berkas::where('pengajuan_id', $pengajuan->id)
                ->where('persyaratan_id', $this->syaratWajib->id)
                ->where('aktif', true)
                ->exists()
        );
        $unggah->assertJsonPath(
            'kirim_url',
            route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan->slug, 'pengajuan' => $pengajuan->id])
        );

        $kirim = $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan->slug, 'pengajuan' => $pengajuan->id]),
            $this->isianMagang(),
        );

        $kirim->assertSessionDoesntHaveErrors();
        $kirim->assertRedirect(route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id));
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuan->refresh()->status);
    }

    public function test_pengajuan_tanpa_berkas_kembali_ke_formulir_draf_yang_sama(): void
    {
        $kirim = $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan->slug]),
            $this->isianMagang(),
        );

        $pengajuan = Pengajuan::where('user_id', $this->mahasiswa->id)->firstOrFail();

        $kirim->assertSessionHasErrors('berkas_izin_prodi');
        $kirim->assertRedirect(route('dasbor.mahasiswa.ajukan.edit', [
            'layanan' => $this->layanan->slug,
            'pengajuan' => $pengajuan->id,
        ]));
        $this->assertSame(StatusPengajuan::Draf, $pengajuan->status);
    }

    public function test_pemohon_tidak_dapat_mengunggah_berkas_ke_pengajuan_orang_lain(): void
    {
        $pemilik = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $pemilik->tetapkanPeran(PeranKode::Mahasiswa);
        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $pemilik->id,
            'layanan_id' => $this->layanan->id,
            'status' => StatusPengajuan::Draf,
            'nomor_tiket' => null,
        ]);

        $this->actingAs($this->mahasiswa)->postJson(
            route('berkas.unggah', ['persyaratan' => $this->syaratWajib->id, 'pengajuan' => $pengajuan->id]),
            ['berkas' => UploadedFile::fake()->create('izin-prodi.pdf', 80, 'application/pdf')],
        )->assertForbidden();

        $this->assertSame(0, Berkas::where('pengajuan_id', $pengajuan->id)->count());
    }

    /**
     * @return array<string, string>
     */
    protected function isianMagang(): array
    {
        return [
            'jenis_pengajuan' => 'Personal',
            'jabatan_tujuan' => 'Pimpinan',
            'nama_instansi' => 'Kantor Pajak Pratama',
            'alamat_instansi' => 'Sumbawa',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
        ];
    }
}
