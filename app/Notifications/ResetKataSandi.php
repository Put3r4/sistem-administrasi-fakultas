<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetKataSandi extends Notification
{
    /**
     * @param  string  $token  Token reset dari password broker.
     */
    public function __construct(public string $token) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        $menit = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return (new MailMessage)
            ->subject('Reset Kata Sandi — Sistem Administrasi FRS')
            ->greeting('Halo,')
            ->line('Anda menerima email ini karena ada permintaan reset kata sandi untuk akun Anda.')
            ->action('Atur Ulang Kata Sandi', $url)
            ->line("Tautan ini berlaku selama {$menit} menit.")
            ->line('Jika Anda tidak meminta reset kata sandi, abaikan email ini.')
            ->salutation('Hormat kami, Sistem Administrasi FRS UTS');
    }
}
