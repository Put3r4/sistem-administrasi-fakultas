<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\ResetKataSandi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class LupaKataSandiTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_lupa_kata_sandi_dapat_diakses(): void
    {
        $response = $this->get(route('password.request'));

        $response->assertOk();
        $response->assertSee('Lupa Kata Sandi');
        $response->assertSee('Kirim Tautan Reset');
    }

    public function test_permintaan_reset_mengirim_notifikasi_untuk_email_terdaftar(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'pemulihan@frs.test',
            'password' => Hash::make('PasswordLama1'),
        ]);

        $response = $this->from(route('password.request'))
            ->post(route('password.email'), [
                'email' => 'pemulihan@frs.test',
            ]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHas('status');

        Notification::assertSentTo($user, ResetKataSandi::class);

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'minta_reset_kata_sandi',
            'objek_id' => (string) $user->id,
        ]);
    }

    public function test_permintaan_reset_tetap_generik_jika_email_tidak_dikenal(): void
    {
        Notification::fake();

        $response = $this->from(route('password.request'))
            ->post(route('password.email'), [
                'email' => 'tidakada@frs.test',
            ]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHas('status');
        Notification::assertNothingSent();
    }

    public function test_halaman_reset_menampilkan_form_dengan_token(): void
    {
        $response = $this->get(route('password.reset', [
            'token' => 'token-uji',
            'email' => 'pemulihan@frs.test',
        ]));

        $response->assertOk();
        $response->assertSee('Atur Ulang Kata Sandi');
        $response->assertSee('pemulihan@frs.test');
    }

    public function test_reset_berhasil_dengan_token_valid(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'reset.sukses@frs.test',
            'password' => Hash::make('PasswordLama1'),
        ]);

        $token = Password::broker()->createToken($user);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'reset.sukses@frs.test',
            'password' => 'PasswordBaru1',
            'password_confirmation' => 'PasswordBaru1',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('PasswordBaru1', $user->password));

        $this->assertTrue(
            AuditLog::query()
                ->where('aksi', 'reset_kata_sandi')
                ->where('objek_id', (string) $user->id)
                ->exists()
        );
    }

    public function test_reset_gagal_dengan_token_tidak_valid(): void
    {
        $user = User::factory()->create([
            'email' => 'reset.gagal@frs.test',
            'password' => Hash::make('PasswordLama1'),
        ]);

        $response = $this->from(route('password.reset', ['token' => 'salah', 'email' => $user->email]))
            ->post(route('password.update'), [
                'token' => 'token-tidak-valid',
                'email' => $user->email,
                'password' => 'PasswordBaru1',
                'password_confirmation' => 'PasswordBaru1',
            ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('email');

        $user->refresh();
        $this->assertTrue(Hash::check('PasswordLama1', $user->password));
    }

    public function test_login_memuat_tautan_lupa_kata_sandi(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Lupa kata sandi?');
        $response->assertSee(route('password.request'), false);
        $response->assertSee('Hubungi Super Admin');
    }

    public function test_notifikasi_reset_memakai_subjek_tanpa_tanda_hubung_durasi_3_menit_dan_logo_fakultas(): void
    {
        $user = User::factory()->create([
            'email' => 'email.reset@frs.test',
        ]);

        $notifikasi = new ResetKataSandi('token-contoh');
        $mailMessage = $notifikasi->toMail($user);
        $html = (string) $mailMessage->render();

        $this->assertSame('Reset Kata Sandi Sistem Administrasi FRS', $mailMessage->subject);
        $this->assertStringNotContainsString('—', $mailMessage->subject);
        $this->assertStringNotContainsString('-', $mailMessage->subject);
        $this->assertStringContainsString('Tautan ini berlaku selama 3 menit.', $html);
        $this->assertStringContainsString(asset('images/logo.jpg'), $html);
        $this->assertStringNotContainsString('notification-logo-v2.1.png', $html);
    }

    public function test_reset_berhasil_sebelum_3_menit_dan_gagal_setelah_3_menit(): void
    {
        $userMasihBerlaku = User::factory()->create([
            'email' => 'masih.berlaku@frs.test',
            'password' => Hash::make('PasswordLama1'),
        ]);

        $tokenBerlaku = Password::broker()->createToken($userMasihBerlaku);

        $this->travel(2)->minutes();

        $this->post(route('password.update'), [
            'token' => $tokenBerlaku,
            'email' => $userMasihBerlaku->email,
            'password' => 'PasswordBaru1',
            'password_confirmation' => 'PasswordBaru1',
        ])->assertRedirect(route('login'));

        $userMasihBerlaku->refresh();
        $this->assertTrue(Hash::check('PasswordBaru1', $userMasihBerlaku->password));

        $userKedaluwarsa = User::factory()->create([
            'email' => 'kedaluwarsa@frs.test',
            'password' => Hash::make('PasswordLama1'),
        ]);

        $tokenKedaluwarsa = Password::broker()->createToken($userKedaluwarsa);

        $this->travel(4)->minutes();

        $this->from(route('password.reset', ['token' => $tokenKedaluwarsa, 'email' => $userKedaluwarsa->email]))
            ->post(route('password.update'), [
                'token' => $tokenKedaluwarsa,
                'email' => $userKedaluwarsa->email,
                'password' => 'PasswordBaru1',
                'password_confirmation' => 'PasswordBaru1',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        $userKedaluwarsa->refresh();
        $this->assertTrue(Hash::check('PasswordLama1', $userKedaluwarsa->password));
    }
}
