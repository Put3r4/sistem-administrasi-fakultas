<?php

namespace Tests\Unit;

use App\Enums\KategoriNomorSurat;
use App\Enums\KodeSurat;
use App\Services\NormalisasiService;
use PHPUnit\Framework\TestCase;

class FormatTerbilangTagihanTest extends TestCase
{
    public function test_format_terbilang_menghasilkan_teks_rupiah_yang_benar(): void
    {
        $normalisasi = new NormalisasiService;

        $this->assertSame('Nol rupiah', $normalisasi->formatTerbilang(0));
        $this->assertSame('Dua puluh lima ribu rupiah', $normalisasi->formatTerbilang(25000));
        $this->assertSame('Seratus lima puluh ribu rupiah', $normalisasi->formatTerbilang(150000));
        $this->assertSame('Satu juta dua ratus lima puluh ribu rupiah', $normalisasi->formatTerbilang(1250000));
        $this->assertSame('Satu miliar rupiah', $normalisasi->formatTerbilang(1000000000));
    }

    public function test_kode_surat_pa_dan_sr_termasuk_kategori_keuangan(): void
    {
        $this->assertSame(KategoriNomorSurat::Keuangan, KodeSurat::PA->kategoriNomor());
        $this->assertSame(KategoriNomorSurat::Keuangan, KodeSurat::SR->kategoriNomor());
    }
}
