<?php

namespace Tests\Feature;

use App\Enums\TipeKolom;
use App\Models\KolomLayanan;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValidasiNomorWhatsappTest extends TestCase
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

    public function test_semua_kolom_whatsapp_menuntut_angka_maksimal_13_digit(): void
    {
        $kolomWhatsapp = KolomLayanan::where('nama_kolom', 'no_hp')
            ->with('layanan')
            ->get();

        $this->assertNotEmpty($kolomWhatsapp);
        $this->assertGreaterThanOrEqual(4, $kolomWhatsapp->count());

        $kolomOtomatisDariAkun = $kolomWhatsapp->where('tipe_kolom', TipeKolom::OtomatisDariAkun);
        $kolomIsianManual = $kolomWhatsapp->where('tipe_kolom', TipeKolom::Teks);

        $this->assertGreaterThanOrEqual(4, $kolomOtomatisDariAkun->count());
        $this->assertGreaterThanOrEqual(1, $kolomIsianManual->count());
        $this->assertSame($kolomWhatsapp->count(), $kolomOtomatisDariAkun->count() + $kolomIsianManual->count());

        foreach ($kolomOtomatisDariAkun as $kolom) {
            $this->assertContains($kolom->label, ['Nomor WhatsApp Aktif', 'Nomor WhatsApp Aktif Mahasiswa'], "Label kolom WhatsApp otomatis pada {$kolom->layanan->kode} berubah.");
            $this->assertContains('max:30', $kolom->daftarAturanValidasi());
            $this->assertNotContains('digits_between:1,13', $kolom->daftarAturanValidasi());
        }

        foreach ($kolomIsianManual as $kolom) {
            $this->assertSame('Nomor WhatsApp Aktif', $kolom->label, "Label kolom WhatsApp pada {$kolom->layanan->kode} berubah.");
            $this->assertContains('digits_between:1,13', $kolom->daftarAturanValidasi());
            $this->assertNull($kolom->pesanGalatAturan('081234567890'));
            $this->assertNull($kolom->pesanGalatAturan('0812345678901'));
            $this->assertNotNull($kolom->pesanGalatAturan('08123456789012'));
            $this->assertNotNull($kolom->pesanGalatAturan('0812-34568'));
            $this->assertNotNull($kolom->pesanGalatAturan('08 1234 5678'));
            $this->assertNotNull($kolom->pesanGalatAturan('abcdefghij'));
            $this->assertNotNull($kolom->pesanGalatAturan('0812345678901x'));
            $this->assertNotNull($kolom->pesanGalatAturan('+62812345678'));
        }
    }
}
