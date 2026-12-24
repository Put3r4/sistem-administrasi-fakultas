<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\WebPushService;
use Illuminate\Notifications\Events\NotificationSent;

class KirimNotifikasiWebPush
{
    public function __construct(
        protected WebPushService $webPushService
    ) {}

    /**
     * Teruskan notifikasi database ke perangkat yang mengaktifkan Web Push (opt-in).
     */
    public function handle(NotificationSent $event): void
    {
        if ($event->channel !== 'database' || ! $event->notifiable instanceof User) {
            return;
        }

        if (! $this->webPushService->dikonfigurasi()) {
            return;
        }

        try {
            $data = [];
            if (method_exists($event->notification, 'toDatabase')) {
                $data = (array) $event->notification->toDatabase($event->notifiable);
            } elseif (method_exists($event->notification, 'toArray')) {
                $data = (array) $event->notification->toArray($event->notifiable);
            }

            $judul = trim((string) ($data['judul'] ?? $data['title'] ?? 'Pemberitahuan SPRINT FRS'));
            $pesan = trim((string) ($data['pesan'] ?? $data['message'] ?? 'Anda memiliki pemberitahuan baru di sistem administrasi fakultas.'));
            $tautan = $data['tautan'] ?? $data['url'] ?? route('notifikasi');

            $this->webPushService->kirimKePengguna($event->notifiable, [
                'judul' => $judul !== '' ? $judul : 'Pemberitahuan SPRINT FRS',
                'pesan' => $pesan,
                'tautan' => is_string($tautan) && $tautan !== '' ? $tautan : route('notifikasi'),
                'tag' => 'sprint-'.($event->notification->id ?? 'notif'),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
