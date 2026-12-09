<?php

namespace Tests\Feature;

use App\Enums\PerihalKontak;
use App\Mail\PesanKontakFakultasMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class PesanKontakFakultasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        pengaturan()->clearCache();
    }

    protected function tearDown(): void
    {
        pengaturan()->clearCache();

        parent::tearDown();
    }

    /**
     * Pengiriman pengajuan kerja sama meneruskan email ke alamat resmi fakultas dengan reply-to pengirim.
     */
    public function test_pengiriman_pesan_kerja_sama_meneruskan_email_ke_alamat_resmi_fakultas(): void
    {
        Mail::fake();

        $response = $this->post(route('kontak.kirim'), [
            'nama' => 'Budi Santoso',
            'instansi' => 'PT Teknologi Nusantara',
            'surel' => 'budi@nusantara.co.id',
            'perihal' => PerihalKontak::PengajuanKerjasama->value,
            'pesan' => 'Kami bermaksud mengajukan kerja sama program magang dan riset bersama untuk semester depan.',
        ]);

        $response->assertRedirect(route('kontak').'#formulir-pesan');
        $response->assertSessionHas('kontak_terkirim', [
            'nama' => 'Budi Santoso',
            'instansi' => 'PT Teknologi Nusantara',
            'tujuan' => 'frs@uts.ac.id',
        ]);

        Mail::assertSent(PesanKontakFakultasMail::class, function (PesanKontakFakultasMail $mail): bool {
            return $mail->hasTo('frs@uts.ac.id')
                && $mail->hasReplyTo('budi@nusantara.co.id', 'Budi Santoso')
                && $mail->instansi === 'PT Teknologi Nusantara'
                && $mail->perihal === PerihalKontak::PengajuanKerjasama;
        });
    }

    /**
     * Alamat email tujuan mengikuti pengaturan kontak_email_tu dan instansi opsional untuk perihal non-kerja sama.
     */
    public function test_pengiriman_pesan_mengikuti_pengaturan_kontak_email_tu(): void
    {
        Mail::fake();
        pengaturan()->set('kontak_email_tu', 'kerjasama.frs@uts.ac.id');

        $response = $this->post(route('kontak.kirim'), [
            'nama' => 'Ahmad Syahrul',
            'instansi' => '',
            'surel' => 'ahmad@uts.ac.id',
            'perihal' => PerihalKontak::PertanyaanLayanan->value,
            'pesan' => 'Mohon informasi mengenai jadwal layanan verifikasi dokumen akademik di fakultas.',
        ]);

        $response->assertRedirect(route('kontak').'#formulir-pesan');
        $response->assertSessionHas('kontak_terkirim', [
            'nama' => 'Ahmad Syahrul',
            'instansi' => null,
            'tujuan' => 'kerjasama.frs@uts.ac.id',
        ]);

        Mail::assertSent(PesanKontakFakultasMail::class, function (PesanKontakFakultasMail $mail): bool {
            return $mail->hasTo('kerjasama.frs@uts.ac.id')
                && $mail->hasReplyTo('ahmad@uts.ac.id', 'Ahmad Syahrul')
                && $mail->instansi === null;
        });
    }

    /**
     * Validasi menolak isian kosong, format surel tidak sah, perihal tidak dikenal, dan kerja sama tanpa instansi.
     */
    public function test_validasi_formulir_kontak_menolak_input_tidak_lengkap_dan_wajib_instansi_untuk_kerja_sama(): void
    {
        Mail::fake();

        $this->from(route('kontak'))
            ->post(route('kontak.kirim'), [])
            ->assertRedirect(route('kontak'))
            ->assertSessionHasErrors(['nama', 'surel', 'perihal', 'pesan']);

        $this->from(route('kontak'))
            ->post(route('kontak.kirim'), [
                'nama' => 'Mitra Industri',
                'instansi' => '',
                'surel' => 'bukan-email',
                'perihal' => PerihalKontak::PengajuanKerjasama->value,
                'pesan' => 'Singkat',
            ])
            ->assertRedirect(route('kontak'))
            ->assertSessionHasErrors(['instansi', 'surel', 'pesan']);

        $this->from(route('kontak'))
            ->post(route('kontak.kirim'), [
                'nama' => 'Pengirim',
                'surel' => 'pengirim@contoh.id',
                'perihal' => 'perihal_tidak_valid',
                'pesan' => 'Pesan uji coba dengan panjang yang memadai untuk validasi.',
            ])
            ->assertRedirect(route('kontak'))
            ->assertSessionHasErrors(['perihal']);

        Mail::assertNothingSent();
    }

    /**
     * Kegagalan server email ditangani dengan aman tanpa 500 dan mempertahankan isian pengirim.
     */
    public function test_kegagalan_pengiriman_email_ditangani_dengan_pesan_galat_dan_input_tetap_tersimpan(): void
    {
        Mail::shouldReceive('to')
            ->once()
            ->with('frs@uts.ac.id')
            ->andThrow(new RuntimeException('SMTP tidak tersedia'));

        $response = $this->post(route('kontak.kirim'), [
            'nama' => 'Rina Kartika',
            'instansi' => 'Dinas Kominfo Sumbawa',
            'surel' => 'rina@sumbawakab.go.id',
            'perihal' => PerihalKontak::KunjunganNarasumber->value,
            'pesan' => 'Permohonan narasumber seminar transformasi digital daerah pada bulan depan.',
        ]);

        $response->assertRedirect(route('kontak').'#formulir-pesan');
        $response->assertSessionHas('kontak_galat');
        $response->assertSessionHasInput('nama', 'Rina Kartika');
        $response->assertSessionHasInput('surel', 'rina@sumbawakab.go.id');
    }

    /**
     * Konten mailable memuat subjek, reply-to, instansi, dan isi pesan secara utuh.
     */
    public function test_konten_mailable_pesan_kontak_memuat_rincian_lengkap(): void
    {
        $mailable = new PesanKontakFakultasMail(
            nama: 'Sari Dewi',
            instansi: 'PT Sinar Inovasi',
            surel: 'sari@industri.co.id',
            perihal: PerihalKontak::PengajuanKerjasama,
            pesan: 'Kami ingin menjalin kerja sama MoU magang mahasiswa Teknik Informatika.',
        );

        $mailable->assertHasSubject('[Kontak FRS] Pengajuan Kerja Sama & Kemitraan (MoU / Magang / Riset) - Sari Dewi');
        $mailable->assertHasReplyTo('sari@industri.co.id', 'Sari Dewi');
        $mailable->assertSeeInHtml('PT Sinar Inovasi');
        $mailable->assertSeeInHtml('sari@industri.co.id');
        $mailable->assertSeeInHtml('Kami ingin menjalin kerja sama MoU magang mahasiswa Teknik Informatika.');
        $mailable->assertSeeInText('PT Sinar Inovasi');
        $mailable->assertSeeInText('Kami ingin menjalin kerja sama MoU magang mahasiswa Teknik Informatika.');
    }
}
