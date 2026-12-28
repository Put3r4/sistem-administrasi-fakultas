<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class KualitasPenulisanDanEntitasBladeTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_tagihan_admin_dan_mahasiswa_tidak_menampilkan_entitas_html_terescape_ganda(): void
    {
        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
        ]);

        $prodi = Prodi::query()->firstOrFail();

        $admin = User::factory()->adminFakultas()->create([
            'status_akun' => StatusAkun::Aktif->value,
        ]);

        $mahasiswa = User::factory()->create([
            'status_akun' => StatusAkun::Aktif->value,
        ]);
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $mahasiswa->id,
            'prodi_id' => $prodi->id,
        ]);

        $respAdmin = $this->actingAs($admin)->get(route('dasbor.tagihan.index'));
        $respAdmin->assertOk();
        $respAdmin->assertSee('Manajemen Tagihan &amp; Rekapan Pembayaran', false);
        $respAdmin->assertDontSee('&amp;amp;', false);

        $respMahasiswa = $this->actingAs($mahasiswa)->get(route('dasbor.mahasiswa.tagihan.index'));
        $respMahasiswa->assertOk();
        $respMahasiswa->assertSee('Tagihan &amp; Rekapan Pembayaran Mahasiswa', false);
        $respMahasiswa->assertDontSee('&amp;amp;', false);
    }

    public function test_komponen_judul_halaman_tidak_melakukan_escape_ganda_dan_tetap_aman_terhadap_xss(): void
    {
        $renderBiasa = Blade::render('<x-judul-halaman judul="Manajemen Tagihan & Rekapan Pembayaran" />');
        $renderEntitas = Blade::render('<x-judul-halaman judul="Manajemen Tagihan &amp; Rekapan Pembayaran" />');
        $renderXss = Blade::render('<x-judul-halaman :judul="$judul" />', [
            'judul' => '<script>alert("xss")</script>',
        ]);

        $this->assertStringContainsString('Manajemen Tagihan &amp; Rekapan Pembayaran', $renderBiasa);
        $this->assertStringNotContainsString('&amp;amp;', $renderBiasa);

        $this->assertStringContainsString('Manajemen Tagihan &amp; Rekapan Pembayaran', $renderEntitas);
        $this->assertStringNotContainsString('&amp;amp;', $renderEntitas);

        $this->assertStringContainsString('&lt;script&gt;', $renderXss);
        $this->assertStringNotContainsString('<script>', $renderXss);
    }

    public function test_seluruh_templat_blade_tidak_memuat_entitas_html_dalam_string_php_atau_utf8_rusak(): void
    {
        $compiler = app('blade.compiler');
        $polaEntitas = '/&(?:[a-zA-Z][a-zA-Z0-9]+|#\d+|#x[0-9a-fA-F]+);/';
        $temuan = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(resource_path('views'))
        );

        foreach ($iterator as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $jalurRelatif = str_replace('\\', '/', ltrim(str_replace(base_path(), '', $file->getPathname()), '\\/'));
            $konten = file_get_contents($file->getPathname());

            if ($konten === false) {
                $temuan[] = "Gagal membaca berkas: {$jalurRelatif}";

                continue;
            }

            if (! mb_check_encoding($konten, 'UTF-8')) {
                $temuan[] = "Encoding UTF-8 tidak valid pada {$jalurRelatif}";
            }

            if (str_contains($konten, "\xEF\xBF\xBD")) {
                $temuan[] = "Karakter pengganti rusak (U+FFFD) ditemukan pada {$jalurRelatif}";
            }

            if (preg_match_all('/<x-slot:title>(.*?)<\/x-slot:title>/is', $konten, $slotMatches, PREG_OFFSET_CAPTURE)) {
                foreach ($slotMatches[1] as [$isiJudul, $offset]) {
                    if (preg_match($polaEntitas, $isiJudul)) {
                        $baris = substr_count(substr($konten, 0, $offset), "\n") + 1;
                        $temuan[] = "Entitas HTML dalam <x-slot:title> pada {$jalurRelatif}:{$baris} -> ".trim($isiJudul);
                    }
                }
            }

            $terkompilasi = $compiler->compileString($konten);
            foreach (token_get_all($terkompilasi) as $token) {
                if (! is_array($token)) {
                    continue;
                }

                if ($token[0] !== T_CONSTANT_ENCAPSED_STRING && $token[0] !== T_ENCAPSED_AND_WHITESPACE) {
                    continue;
                }

                if (preg_match($polaEntitas, $token[1])) {
                    $temuan[] = "Entitas HTML dalam string PHP terkompilasi pada {$jalurRelatif} (baris kompilasi {$token[2]}): ".trim($token[1]);
                }
            }
        }

        $this->assertSame([], $temuan, "Ditemukan masalah entitas HTML atau encoding UTF-8 pada templat Blade:\n".implode("\n", $temuan));
    }
}
