<?php

namespace Tests\Feature;

use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Enums\StatusRelasi;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\RelasiAkademik;
use App\Models\User;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AksiDasborNyataTahap3Test extends TestCase
{
    use RefreshDatabase;

    protected Prodi $prodi;

    protected User $mahasiswa;

    protected User $dosen;

    protected User $dekan;

    protected Layanan $layanan09;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->prodi = Prodi::where('kode', 'IF')->firstOrFail();

        $this->mahasiswa = User::factory()->create([
            'nama' => 'Mahasiswa Uji Tahap 3',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodi->id,
            'nim' => '2410550333',
            'angkatan' => '2024',
            'no_wa' => '081234567890',
        ]);

        $this->dosen = User::factory()->create([
            'nama' => 'Dr. Dosen Uji Tahap 3',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->dosen->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->dosen->id,
            'nidn' => '0811223344',
            'prodi_id' => $this->prodi->id,
            'no_wa' => '081234567891',
        ]);

        $this->dekan = User::factory()->create([
            'nama' => 'Prof. Dekan Uji Tahap 3',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $this->dekan->id,
            'nip_nidn' => '197001012000011001',
            'jabatan_struktural' => 'Dekan',
            'no_wa' => '081234567892',
        ]);

        $this->layanan09 = Layanan::where('kode', '09')->firstOrFail();
    }

    public function test_dasbor_dosen_terhubung_ke_aksi_konfirmasi_dan_tolak_relasi_nyata(): void
    {
        $relasiTolak = RelasiAkademik::create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->dosen->id,
            'jenis' => JenisRelasi::Pa,
            'status' => StatusRelasi::MenungguKonfirmasi,
            'diajukan_oleh' => $this->mahasiswa->id,
            'mulai' => now()->toDateString(),
        ]);

        $resPage = $this->actingAs($this->dosen)->get('/dasbor/dosen');
        $resPage->assertStatus(200);
        $content = $resPage->getContent();

        $posWrapper = strpos($content, 'tugasTerpilih: null');
        $posModalTolak = strpos($content, "namaModal: 'tolak-tugas'");
        $posModalSetujui = strpos($content, "namaModal: 'setujui-tugas'");
        $this->assertNotFalse($posWrapper);
        $this->assertNotFalse($posModalTolak);
        $this->assertNotFalse($posModalSetujui);
        $this->assertGreaterThan($posWrapper, $posModalTolak);
        $this->assertGreaterThan($posWrapper, $posModalSetujui);

        $this->assertStringContainsString("'/relasi') }}/' + tugasTerpilih.id + '/tolak'", str_replace(url('/relasi'), "'/relasi') }}", $content));
        $this->assertStringContainsString('/relasi', $content);
        $this->assertStringContainsString('name="alasan_penolakan"', $content);
        $this->assertStringContainsString('minlength="5"', $content);
        $this->assertStringContainsString(':disabled="alasanTolak.trim().length < 5"', $content);

        // Submit nyata tolak dari /dasbor/dosen
        $alasan = 'Kuota bimbingan PA semester ini sudah penuh.';
        $resTolak = $this->actingAs($this->dosen)
            ->from('/dasbor/dosen')
            ->post("/relasi/{$relasiTolak->id}/tolak", [
                'alasan_penolakan' => $alasan,
            ]);
        $resTolak->assertRedirect('/dasbor/dosen');
        $resTolak->assertSessionHas('status');

        $relasiTolak->refresh();
        $this->assertSame(StatusRelasi::Ditolak, $relasiTolak->status);
        $this->assertSame($alasan, $relasiTolak->alasan_penolakan);

        // Submit nyata konfirmasi dari /dasbor/dosen
        $relasiSetujui = RelasiAkademik::create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->dosen->id,
            'jenis' => JenisRelasi::Pembimbing1,
            'status' => StatusRelasi::MenungguKonfirmasi,
            'diajukan_oleh' => $this->mahasiswa->id,
            'mulai' => now()->toDateString(),
        ]);

        $resSetujui = $this->actingAs($this->dosen)
            ->from('/dasbor/dosen')
            ->post("/relasi/{$relasiSetujui->id}/konfirmasi");
        $resSetujui->assertRedirect('/dasbor/dosen');
        $resSetujui->assertSessionHas('status');

        $relasiSetujui->refresh();
        $this->assertSame(StatusRelasi::Dikonfirmasi, $relasiSetujui->status);
    }

    public function test_dasbor_dekan_mengarah_ke_periode_akademik_dan_membatalkan_dokumen_nyata(): void
    {
        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'status' => StatusPengajuan::Diterbitkan,
            'nomor_tiket' => 'FRS-2026-000777',
        ]);

        $dokumen = Dokumen::factory()->create([
            'pengajuan_id' => $pengajuan->id,
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $this->dekan->id,
            'diterbitkan_pada' => now(),
        ]);

        $resPage = $this->actingAs($this->dekan)->get('/dasbor/dekan');
        $resPage->assertStatus(200);
        $content = $resPage->getContent();

        $this->assertStringNotContainsString("namaModal: 'ubah-periode'", $content);
        $this->assertStringContainsString(route('dasbor.dekan.periode-akademik'), $content);

        $posWrapper = strpos($content, 'dokumenBatal: null');
        $posModalBatal = strpos($content, "namaModal: 'batalkan-dokumen'");
        $this->assertNotFalse($posWrapper);
        $this->assertNotFalse($posModalBatal);
        $this->assertGreaterThan($posWrapper, $posModalBatal);

        $this->assertStringContainsString('name="alasan_pembatalan"', $content);
        $this->assertStringContainsString('minlength="5"', $content);
        $this->assertStringContainsString('maxlength="1000"', $content);
        $this->assertStringContainsString(':disabled="alasanBatal.trim().length < 5"', $content);

        // Submit nyata pembatalan dokumen dari /dasbor/dekan
        $alasanBatal = 'Terdapat kekeliruan data NIM pada naskah surat terbit.';
        $resBatal = $this->actingAs($this->dekan)
            ->from('/dasbor/dekan')
            ->post("/dokumen/{$dokumen->id}/batalkan", [
                'alasan_pembatalan' => $alasanBatal,
            ]);
        $resBatal->assertRedirect('/dasbor/dekan');
        $resBatal->assertSessionHas('status');

        $dokumen->refresh();
        $this->assertSame(StatusDokumen::Dibatalkan, $dokumen->status);
        $this->assertSame($alasanBatal, $dokumen->alasan_pembatalan);
    }

    public function test_dasbor_mahasiswa_mengarahkan_tombol_revisi_ke_halaman_detail_pengajuan_nyata(): void
    {
        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'status' => StatusPengajuan::PerluRevisi,
            'nomor_tiket' => 'FRS-2026-000888',
            'alasan_penolakan' => 'Lampiran KTM harus berwarna dan jelas.',
        ]);

        $resPage = $this->actingAs($this->mahasiswa)->get('/dasbor/mahasiswa');
        $resPage->assertStatus(200);

        $expectedHref = route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id);
        $resPage->assertSee($expectedHref, false);
        $resPage->assertSee('Unggah Ulang Berkas Revisi');
        $resPage->assertDontSee('buka-modal-unggah-ulang');
    }
}
