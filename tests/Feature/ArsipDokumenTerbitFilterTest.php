<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ArsipDokumenTerbitFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
    }

    /**
     * @return array<string, array{0: string, 1: PeranKode}>
     */
    public static function ruteArsipProvider(): array
    {
        return [
            'admin fakultas' => ['dasbor.admin-fakultas.dokumen-terbit', PeranKode::AdminFakultas],
            'dekan' => ['dasbor.dekan.dokumen-terbit', PeranKode::Dekan],
            'wakil dekan' => ['dasbor.wakil-dekan.dokumen-terbit', PeranKode::WakilDekan],
        ];
    }

    #[DataProvider('ruteArsipProvider')]
    public function test_urut_terlama_menampilkan_dokumen_paling_awal_di_atas(string $rute, PeranKode $peran): void
    {
        $this->buatDokumen([
            'nomor_surat' => '001/ARSIP/LAMA',
            'diterbitkan_pada' => '2026-01-15 08:00:00',
        ]);
        $this->buatDokumen([
            'nomor_surat' => '009/ARSIP/BARU',
            'diterbitkan_pada' => '2026-06-02 10:00:00',
        ]);
        $pengguna = User::factory()->denganPeran($peran)->create();

        $this->actingAs($pengguna)
            ->get(route($rute, ['urut' => 'terlama']))
            ->assertOk()
            ->assertSee('action="'.route($rute).'"', false)
            ->assertSee('value="terlama" selected', false)
            ->assertSeeInOrder(['001/ARSIP/LAMA', '009/ARSIP/BARU']);
    }

    public function test_arsip_bawaan_dan_urutan_tidak_dikenal_menampilkan_dokumen_terbaru_di_atas(): void
    {
        $this->buatDokumen([
            'nomor_surat' => '001/ARSIP/LAMA',
            'diterbitkan_pada' => '2026-01-15 08:00:00',
        ]);
        $this->buatDokumen([
            'nomor_surat' => '009/ARSIP/BARU',
            'diterbitkan_pada' => '2026-06-02 10:00:00',
        ]);
        $admin = User::factory()->denganPeran(PeranKode::AdminFakultas)->create();

        $this->actingAs($admin)
            ->get(route('dasbor.admin-fakultas.dokumen-terbit'))
            ->assertOk()
            ->assertSeeInOrder(['009/ARSIP/BARU', '001/ARSIP/LAMA']);

        $this->actingAs($admin)
            ->get(route('dasbor.admin-fakultas.dokumen-terbit', ['urut' => 'acak']))
            ->assertOk()
            ->assertSeeInOrder(['009/ARSIP/BARU', '001/ARSIP/LAMA']);
    }

    public function test_saringan_jenis_layanan_hanya_menampilkan_dokumen_layanan_itu(): void
    {
        $aktif = Layanan::factory()->create(['nama' => 'Surat Keterangan Aktif Kuliah']);
        $cuti = Layanan::factory()->create(['nama' => 'Surat Cuti Akademik Khusus']);
        $this->buatDokumen(
            ['nomor_surat' => '010/ARSIP/AKTIF'],
            ['layanan_id' => $aktif->id],
        );
        $this->buatDokumen(
            ['nomor_surat' => '011/ARSIP/CUTI'],
            ['layanan_id' => $cuti->id],
        );
        $admin = User::factory()->denganPeran(PeranKode::AdminFakultas)->create();

        $this->actingAs($admin)
            ->get(route('dasbor.admin-fakultas.dokumen-terbit', ['layanan' => $aktif->id]))
            ->assertOk()
            ->assertSee('010/ARSIP/AKTIF')
            ->assertDontSee('011/ARSIP/CUTI');
    }

    public function test_kata_kunci_nama_layanan_menemukan_dokumen_jenis_itu(): void
    {
        $aktif = Layanan::factory()->create(['nama' => 'Surat Keterangan Aktif Kuliah']);
        $cuti = Layanan::factory()->create(['nama' => 'Surat Cuti Akademik Khusus']);
        $this->buatDokumen(
            ['nomor_surat' => '010/ARSIP/AKTIF'],
            ['layanan_id' => $aktif->id],
        );
        $this->buatDokumen(
            ['nomor_surat' => '011/ARSIP/CUTI'],
            ['layanan_id' => $cuti->id],
        );
        $admin = User::factory()->denganPeran(PeranKode::AdminFakultas)->create();

        $this->actingAs($admin)
            ->get(route('dasbor.dekan.dokumen-terbit', ['cari' => 'Cuti Akademik Khusus']))
            ->assertOk()
            ->assertSee('011/ARSIP/CUTI')
            ->assertDontSee('010/ARSIP/AKTIF');
    }

    public function test_rentang_tanggal_terbit_menyaring_dokumen_di_luar_periode(): void
    {
        $this->buatDokumen([
            'nomor_surat' => '020/ARSIP/JANUARI',
            'diterbitkan_pada' => '2026-01-15 08:00:00',
        ]);
        $this->buatDokumen([
            'nomor_surat' => '021/ARSIP/MARET',
            'diterbitkan_pada' => '2026-03-20 09:00:00',
        ]);
        $admin = User::factory()->denganPeran(PeranKode::AdminFakultas)->create();

        $this->actingAs($admin)
            ->get(route('dasbor.admin-fakultas.dokumen-terbit', [
                'dari' => '2026-03-01',
                'sampai' => '2026-03-31',
            ]))
            ->assertOk()
            ->assertSee('021/ARSIP/MARET')
            ->assertDontSee('020/ARSIP/JANUARI');

        $this->actingAs($admin)
            ->get(route('dasbor.admin-fakultas.dokumen-terbit', [
                'dari' => '2026-03-31',
                'sampai' => '2026-03-01',
            ]))
            ->assertOk()
            ->assertSee('021/ARSIP/MARET')
            ->assertDontSee('020/ARSIP/JANUARI');
    }

    public function test_tanggal_tidak_sah_diabaikan_dan_arsip_tetap_tampil(): void
    {
        $this->buatDokumen(['nomor_surat' => '030/ARSIP/UTUH']);
        $admin = User::factory()->denganPeran(PeranKode::AdminFakultas)->create();

        $this->actingAs($admin)
            ->get(route('dasbor.admin-fakultas.dokumen-terbit', ['dari' => 'bukan-tanggal']))
            ->assertOk()
            ->assertSee('030/ARSIP/UTUH');
    }

    public function test_kata_kunci_nim_menemukan_dokumen_pemohon(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create(['nama' => 'Sari Pencarian']);
        ProfilMahasiswa::factory()->create([
            'user_id' => $mahasiswa->id,
            'nim' => '2301017788',
        ]);
        $this->buatDokumen(
            ['nomor_surat' => '040/ARSIP/SARI'],
            ['user_id' => $mahasiswa->id],
        );
        $this->buatDokumen(['nomor_surat' => '041/ARSIP/LAIN']);
        $admin = User::factory()->denganPeran(PeranKode::AdminFakultas)->create();

        $this->actingAs($admin)
            ->get(route('dasbor.admin-fakultas.dokumen-terbit', ['cari' => '2301017788']))
            ->assertOk()
            ->assertSee('040/ARSIP/SARI')
            ->assertDontSee('041/ARSIP/LAIN');
    }

    public function test_form_dan_aksi_pembatalan_dokumen_berfungsi_untuk_super_admin_admin_fakultas_dan_dekan(): void
    {
        $skenario = [
            'super admin' => ['rute' => 'dasbor.admin-fakultas.dokumen-terbit', 'peran' => PeranKode::SuperAdmin],
            'admin fakultas' => ['rute' => 'dasbor.admin-fakultas.dokumen-terbit', 'peran' => PeranKode::AdminFakultas],
            'dekan' => ['rute' => 'dasbor.dekan.dokumen-terbit', 'peran' => PeranKode::Dekan],
        ];

        foreach ($skenario as $label => $cfg) {
            $dokumen = $this->buatDokumen([
                'nomor_surat' => '050/ARSIP/'.strtoupper(str_replace(' ', '_', $label)),
                'status' => StatusDokumen::Sah,
            ]);
            $pengguna = User::factory()->denganPeran($cfg['peran'])->create();

            $this->actingAs($pengguna)
                ->get(route($cfg['rute']))
                ->assertOk()
                ->assertDontSee('/dasbor/dokumen')
                ->assertSee(url('/dokumen'), false);

            $this->actingAs($pengguna)
                ->from(route($cfg['rute']))
                ->post(route('dokumen.batalkan', $dokumen->id), [
                    'alasan_pembatalan' => "Pencabutan uji oleh {$label} karena kesalahan redaksi.",
                ])
                ->assertRedirect(route($cfg['rute']))
                ->assertSessionHas('status');

            $this->assertSame(StatusDokumen::Dibatalkan, $dokumen->fresh()->status);
        }
    }

    public function test_wakil_dekan_tidak_melihat_tombol_cabut_dan_ditolak_membatalkan_dokumen(): void
    {
        $dokumen = $this->buatDokumen([
            'nomor_surat' => '051/ARSIP/WADEK',
            'status' => StatusDokumen::Sah,
        ]);
        $wakilDekan = User::factory()->denganPeran(PeranKode::WakilDekan)->create();

        $this->actingAs($wakilDekan)
            ->get(route('dasbor.wakil-dekan.dokumen-terbit'))
            ->assertOk()
            ->assertSee('051/ARSIP/WADEK')
            ->assertDontSee('title="Batalkan / Cabut Dokumen"', false);

        $this->actingAs($wakilDekan)
            ->post(route('dokumen.batalkan', $dokumen->id), [
                'alasan_pembatalan' => 'Upaya pencabutan oleh wakil dekan.',
            ])
            ->assertForbidden();

        $this->assertSame(StatusDokumen::Sah, $dokumen->fresh()->status);
    }

    /**
     * @param  array<string, mixed>  $atributDokumen
     * @param  array<string, mixed>  $atributPengajuan
     */
    private function buatDokumen(array $atributDokumen = [], array $atributPengajuan = []): Dokumen
    {
        $pengajuan = Pengajuan::factory()->create($atributPengajuan);

        return Dokumen::factory()->create([
            'pengajuan_id' => $pengajuan->id,
            ...$atributDokumen,
        ]);
    }
}
