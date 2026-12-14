<?php

namespace Tests\Feature;

use Tests\TestCase;

class BerandaSprintHeroTest extends TestCase
{
    public function test_beranda_menampilkan_wordmark_sprint_tanpa_salinan_lama(): void
    {
        $response = $this->get(route('beranda'));

        $response->assertOk();
        $response->assertSee('SPRINT', false);
        $response->assertSee('sprint-wordmark', false);
        $response->assertSee('sprint-underline', false);
        $response->assertSee('sprint-trail', false);
        $response->assertDontSee('sprint-runner', false);
        $response->assertDontSee('sprint-runner-figure', false);
        $response->assertSee('Sistem administrasi fakultas yang cepat, terdokumentasi, dan praktis.', false);
        $response->assertDontSee('Satu pintu untuk seluruh', false);
        $response->assertDontSee('Ajukan surat pengantar, izin riset, persetujuan bimbingan', false);
    }

    public function test_beranda_tidak_menampilkan_badge_periode_agenda(): void
    {
        $response = $this->get(route('beranda'));

        $response->assertOk();
        $response->assertDontSee('>Sedang Berlangsung<', false);
        $response->assertDontSee('>Akan Datang<', false);
        $response->assertDontSee('Sistem Operasional Aktif', false);
    }
}
