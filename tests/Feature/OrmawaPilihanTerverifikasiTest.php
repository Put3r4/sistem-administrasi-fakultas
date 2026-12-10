<?php

namespace Tests\Feature;

use App\Enums\StatusOrmawa;
use App\Models\Ormawa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrmawaPilihanTerverifikasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_hanya_ormawa_aktif_dengan_sk_yang_muncul_sebagai_opsi(): void
    {
        $terverifikasi = Ormawa::create([
            'nama' => 'BEM FRS Terverifikasi',
            'jenis' => 'BEM',
            'status' => StatusOrmawa::Aktif,
            'nomor_sk' => 'SK/001/2026',
        ]);

        Ormawa::create([
            'nama' => 'Himpunan Belum SK',
            'jenis' => 'Himpunan',
            'status' => StatusOrmawa::Aktif,
            'nomor_sk' => null,
            'pengajuan_terakhir_id' => null,
        ]);

        Ormawa::create([
            'nama' => 'DPM Nonaktif',
            'jenis' => 'DPM',
            'status' => StatusOrmawa::Nonaktif,
            'nomor_sk' => 'SK/002/2026',
        ]);

        $opsi = Ormawa::opsiTerverifikasi();

        $this->assertArrayHasKey($terverifikasi->id, $opsi);
        $this->assertCount(1, $opsi);
        $this->assertSame('BEM FRS Terverifikasi', $opsi[$terverifikasi->id]);
    }
}
