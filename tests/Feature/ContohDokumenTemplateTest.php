<?php

namespace Tests\Feature;

use App\Models\Layanan;
use App\Services\ContohDokumenRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContohDokumenTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_setiap_berkas_terdaftar_tersedia_di_folder_dokumen_template(): void
    {
        $registry = app(ContohDokumenRegistry::class);

        foreach ($registry->semua() as $kode => $varian) {
            $this->assertArrayHasKey(ContohDokumenRegistry::VARIAN_UTAMA, $varian, "Layanan {$kode} wajib punya varian utama.");

            foreach ($varian as $nama => $berkas) {
                $this->assertFileExists(
                    $registry->folder().DIRECTORY_SEPARATOR.$berkas.'.pdf',
                    "PDF contoh untuk layanan {$kode} (varian {$nama}) tidak ditemukan."
                );
            }
        }
    }

    public function test_tamu_dapat_melihat_contoh_dokumen_tanpa_watermark_dari_pdf_template(): void
    {
        $layanan = $this->buatLayanan('09');

        $response = $this->get(route('layanan.pratinjau-template', $layanan->slug));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertSame(
            file_get_contents(app(ContohDokumenRegistry::class)->pathUntuk($layanan)),
            file_get_contents($response->baseResponse->getFile()->getPathname())
        );
    }

    public function test_varian_kelompok_menyajikan_berkas_yang_berbeda_dari_varian_utama(): void
    {
        $layanan = $this->buatLayanan('07');
        $registry = app(ContohDokumenRegistry::class);

        $response = $this->get(route('layanan.pratinjau-template', [$layanan->slug, 'varian' => 'kelompok']));

        $response->assertOk();
        $this->assertSame(
            $registry->pathUntuk($layanan, 'kelompok'),
            $response->baseResponse->getFile()->getPathname()
        );
        $this->assertNotSame(
            $registry->pathUntuk($layanan),
            $registry->pathUntuk($layanan, 'kelompok')
        );
    }

    public function test_pratinjau_peminjaman_gedung_menyajikan_izin_kegiatan_sebagai_lembar_kedua(): void
    {
        $layanan = $this->buatLayanan('05_peminjaman_gedung');
        $registry = app(ContohDokumenRegistry::class);

        $response = $this->get(route('layanan.pratinjau-template', $layanan->slug));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $isi = file_get_contents($response->baseResponse->getFile()->getPathname());
        $this->assertSame(file_get_contents($registry->pathUntuk($layanan)), $isi);
        preg_match_all('/\/Type\s*\/Page(?!s)/', $isi, $halaman);
        $this->assertCount(2, $halaman[0]);
        $this->assertNotSame(file_get_contents($registry->pathUntuk($layanan, 'permohonan')), $isi);
        $this->assertNotSame(file_get_contents($registry->pathUntuk($layanan, 'izin-kegiatan')), $isi);
    }

    public function test_pratinjau_template_cuti_akademik_muat_satu_halaman(): void
    {
        $layanan = $this->buatLayanan('10');

        $response = $this->get(route('layanan.pratinjau-template', $layanan->slug));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $isi = file_get_contents($response->baseResponse->getFile()->getPathname());
        $this->assertNotFalse($isi);
        $this->assertStringStartsWith('%PDF-', $isi);
        preg_match_all('/\/Type\s*\/Page(?!s)/', $isi, $halaman);
        $this->assertCount(1, $halaman[0]);
    }

    public function test_pratinjau_template_aktif_kembali_muat_satu_halaman(): void
    {
        $layanan = $this->buatLayanan('11');

        $response = $this->get(route('layanan.pratinjau-template', $layanan->slug));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $isi = file_get_contents($response->baseResponse->getFile()->getPathname());
        $this->assertNotFalse($isi);
        $this->assertStringStartsWith('%PDF-', $isi);
        preg_match_all('/\/Type\s*\/Page(?!s)/', $isi, $halaman);
        $this->assertCount(1, $halaman[0]);
    }

    public function test_tiga_layanan_05_dapat_diperiksa_pratinjau_template_oleh_tamu(): void
    {
        $registry = app(ContohDokumenRegistry::class);

        foreach (['05_data_penelitian', '05_kunjungan_industri', '05_rekomendasi_prodi'] as $kode) {
            $layanan = $this->buatLayanan($kode);

            $this->assertTrue($registry->punya($layanan), "Layanan {$kode} harus terdaftar di ContohDokumenRegistry.");

            $response = $this->get(route('layanan.pratinjau-template', $layanan->slug));

            $response->assertOk();
            $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
            $isi = file_get_contents($response->baseResponse->getFile()->getPathname());
            $this->assertNotFalse($isi);
            $this->assertStringStartsWith('%PDF-', $isi, "Template {$kode} bukan PDF valid.");
            $this->assertSame(
                file_get_contents($registry->pathUntuk($layanan)),
                $isi
            );
        }
    }

    public function test_semua_contoh_dokumen_terdaftar_menghasilkan_pdf_valid_via_http(): void
    {
        $registry = app(ContohDokumenRegistry::class);
        $this->assertNotEmpty($registry->semua());
        $this->assertArrayHasKey('05_kunjungan_industri', $registry->semua());

        foreach ($registry->semua() as $kode => $varian) {
            $layanan = $this->buatLayanan($kode);

            foreach (array_keys($varian) as $namaVarian) {
                $params = [$layanan->slug];
                if ($namaVarian !== ContohDokumenRegistry::VARIAN_UTAMA) {
                    $params['varian'] = $namaVarian;
                }

                $response = $this->get(route('layanan.pratinjau-template', $params));

                $response->assertOk();
                $this->assertSame(
                    'application/pdf',
                    $response->headers->get('Content-Type'),
                    "Content-Type salah untuk {$kode}/{$namaVarian}"
                );
                $this->assertStringNotContainsString(
                    'no-store',
                    (string) $response->headers->get('Cache-Control'),
                    "Template {$kode}/{$namaVarian} tidak boleh no-store agar penampil PDF Chrome bisa memuatnya."
                );
                $isi = file_get_contents($response->baseResponse->getFile()->getPathname());
                $this->assertNotFalse($isi);
                $this->assertStringStartsWith(
                    '%PDF-',
                    $isi,
                    "Template {$kode}/{$namaVarian} bukan PDF valid."
                );
            }
        }
    }

    public function test_layanan_tanpa_contoh_dokumen_atau_varian_tak_dikenal_mengembalikan_404(): void
    {
        $tanpaContoh = $this->buatLayanan('19');
        $denganContoh = $this->buatLayanan('09');

        $this->get(route('layanan.pratinjau-template', $tanpaContoh->slug))->assertNotFound();
        $this->get(route('layanan.pratinjau-template', [$denganContoh->slug, 'varian' => 'tidak-ada']))->assertNotFound();
        $this->get(route('layanan.pratinjau-template', [$denganContoh->slug, 'varian' => ['x']]))->assertNotFound();
    }

    public function test_registri_hanya_menganggap_layanan_dengan_berkas_sebagai_punya_contoh(): void
    {
        $registry = app(ContohDokumenRegistry::class);

        $this->assertTrue($registry->punya(Layanan::factory()->make(['kode' => '13'])));
        $this->assertFalse($registry->punya(Layanan::factory()->make(['kode' => '19'])));
    }

    private function buatLayanan(string $kode): Layanan
    {
        return Layanan::query()->updateOrCreate(
            ['kode' => $kode],
            Layanan::factory()->raw(['kode' => $kode, 'slug' => 'contoh-'.$kode])
        );
    }
}
