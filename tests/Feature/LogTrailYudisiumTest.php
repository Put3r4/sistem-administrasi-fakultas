<?php

namespace Tests\Feature;

use App\Enums\JenisRelasi;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Models\Layanan;
use App\Models\LinimasaPengajuan;
use App\Models\Pengajuan;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Services\YudisiumService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogTrailYudisiumTest extends TestCase
{
    use RefreshDatabase;

    private User $mahasiswa;

    private User $pa;

    private Layanan $layananYudisium;

    private Pengajuan $pengajuan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            PeranSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->layananYudisium = Layanan::where('kode', '15_16')->firstOrFail();
        $this->mahasiswa = User::factory()->mahasiswa()->create(['nama' => 'Mahasiswa Trail']);
        $this->pa = User::factory()->dosen()->create(['nama' => 'Dosen PA Trail']);

        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->pa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $this->mahasiswa->id,
        ]);

        $this->pengajuan = Pengajuan::factory()
            ->draf()
            ->create([
                'layanan_id' => $this->layananYudisium->id,
                'user_id' => $this->mahasiswa->id,
            ]);

        app(YudisiumService::class)->daftarkanYudisium($this->pengajuan, [
            'dosen_pa_id' => $this->pa->id,
            'judul_skripsi' => 'Judul Skripsi Untuk Jejak Kegiatan',
        ], $this->mahasiswa);
    }

    public function test_cuplikan_linimasa_hanya_mengambil_lima_kegiatan_terakhir(): void
    {
        for ($i = 1; $i <= 7; $i++) {
            LinimasaPengajuan::create([
                'pengajuan_id' => $this->pengajuan->id,
                'status_dari' => StatusPengajuan::Draf->value,
                'status_ke' => StatusPengajuan::Draf->value,
                'pelaku_id' => $this->mahasiswa->id,
                'peran_pelaku' => 'mahasiswa',
                'aksi' => "Kegiatan Yudisium {$i}",
                'catatan' => "Catatan {$i}",
                'created_at' => now()->addMinutes($i),
            ]);
        }

        $cuplikan = $this->pengajuan->fresh()->cuplikanLinimasa(5);

        $this->assertSame(7, $cuplikan['total']);
        $this->assertTrue($cuplikan['dipotong']);
        $this->assertCount(5, $cuplikan['items']);
        $this->assertSame('Kegiatan Yudisium 3', $cuplikan['items'][0]['judul']);
        $this->assertSame('Kegiatan Yudisium 7', $cuplikan['items'][4]['judul']);
        $this->assertSame('Mahasiswa Trail', $cuplikan['items'][0]['aktor']);
    }

    public function test_halaman_yudisium_mahasiswa_menampilkan_jejak_lima_terakhir(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            LinimasaPengajuan::create([
                'pengajuan_id' => $this->pengajuan->id,
                'status_dari' => StatusPengajuan::Draf->value,
                'status_ke' => StatusPengajuan::Draf->value,
                'pelaku_id' => $this->mahasiswa->id,
                'peran_pelaku' => 'mahasiswa',
                'aksi' => "Aktivitas Mahasiswa {$i}",
                'catatan' => null,
                'created_at' => now()->addMinutes($i),
            ]);
        }

        $respons = $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.yudisium'));

        $respons->assertOk();
        $respons->assertSee('Jejak Kegiatan');
        $respons->assertSee('Menampilkan 5 kegiatan terakhir dari 6 kegiatan');
        $respons->assertSee('Aktivitas Mahasiswa 2');
        $respons->assertSee('Aktivitas Mahasiswa 6');
        $respons->assertDontSee('Aktivitas Mahasiswa 1');
    }

    public function test_halaman_verifikasi_dosen_menampilkan_jejak_kegiatan(): void
    {
        $this->pengajuan->yudisium->update([
            'tahap' => TahapYudisium::VerifikasiPa->value,
            'status_pa' => 'Menunggu',
            'dosen_pa_id' => $this->pa->id,
        ]);

        LinimasaPengajuan::create([
            'pengajuan_id' => $this->pengajuan->id,
            'status_dari' => StatusPengajuan::Draf->value,
            'status_ke' => StatusPengajuan::Draf->value,
            'pelaku_id' => $this->mahasiswa->id,
            'peran_pelaku' => 'mahasiswa',
            'aksi' => 'Kirim Data Yudisium ke Dosen PA',
            'catatan' => 'Siap diverifikasi.',
            'created_at' => now(),
        ]);

        $respons = $this->actingAs($this->pa)
            ->withSession(['peran_aktif' => 'dosen'])
            ->get(route('dasbor.dosen.tugas.yudisium.verifikasi', $this->pengajuan));

        $respons->assertOk();
        $respons->assertSee('Jejak Kegiatan');
        $respons->assertSee('Kirim Data Yudisium ke Dosen PA');
        $respons->assertSee('Verifikasi PA');
        $respons->assertSee('Siap diverifikasi.');
        $respons->assertDontSee('>Draf<', false);
    }

    public function test_log_aktivitas_yudisium_tidak_menampilkan_lencana_draf_pada_keputusan_pa_dan_kaprodi(): void
    {
        $entries = [
            ['aksi' => 'Kirim Data Yudisium ke Dosen PA', 'label' => 'Verifikasi PA'],
            ['aksi' => 'Keputusan PA: Disetujui → menunggu verifikasi Kaprodi', 'label' => 'Disetujui PA'],
            ['aksi' => 'Keputusan Kaprodi: Disetujui → Surat Persetujuan Yudisium terbit otomatis', 'label' => 'Disetujui Kaprodi'],
            ['aksi' => 'Keputusan Kaprodi: Dikembalikan ke Mahasiswa (perlu revisi)', 'label' => 'Revisi Mahasiswa'],
            ['aksi' => 'Aktivitas Lainnya', 'label' => null],
        ];

        foreach ($entries as $idx => $item) {
            LinimasaPengajuan::create([
                'pengajuan_id' => $this->pengajuan->id,
                'status_dari' => StatusPengajuan::Draf->value,
                'status_ke' => StatusPengajuan::Draf->value,
                'pelaku_id' => $this->pa->id,
                'peran_pelaku' => 'dosen',
                'aksi' => $item['aksi'],
                'catatan' => null,
                'created_at' => now()->addMinutes($idx + 1),
            ]);
        }

        $cuplikan = $this->pengajuan->fresh(['layanan', 'linimasa.pelaku'])->cuplikanLinimasa(5);

        foreach ($entries as $idx => $expected) {
            $actual = $cuplikan['items'][$idx];
            $this->assertNotSame('Draf', $actual['status']);
            $this->assertSame($expected['label'], $actual['label']);
        }
    }
}
