<?php

namespace Tests\Feature;

use Tests\TestCase;

class Tahap1GaleriUiTest extends TestCase
{
    public function test_galeri_ui_bisa_diakses_pada_lingkungan_lokal(): void
    {
        $response = $this->get('/_ui');

        $response->assertStatus(200);
        $response->assertSee('Katalog Komponen Antarmuka');
        $response->assertSee('1. Tombol (x-tombol)');
        $response->assertSee('2. Kontrol Formulir');
        $response->assertSee('3. Pemilih Tanggal');
        $response->assertSee('4. Komponen Unggah Berkas');
        $response->assertSee('5. Lencana Status');
        $response->assertSee('6. Tampilan Data');
        $response->assertSee('7. Navigasi');
        $response->assertSee('8. Dialog');
        $response->assertSee('9. Keadaan Khusus');
    }

    public function test_galeri_ui_dibatasi_pada_lingkungan_production(): void
    {
        $this->app['env'] = 'production';

        $response = $this->get('/_ui');

        $response->assertStatus(403);
    }
}
