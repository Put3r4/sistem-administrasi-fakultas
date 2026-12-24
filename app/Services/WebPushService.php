<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class WebPushService
{
    /**
     * Periksa apakah kunci VAPID server sudah dikonfigurasi untuk pengiriman Web Push.
     */
    public function dikonfigurasi(): bool
    {
        return filled($this->kunciPublik()) && filled($this->kunciPrivat());
    }

    /**
     * Ambil VAPID public key untuk pendaftaran PushManager di browser.
     */
    public function kunciPublik(): ?string
    {
        $key = trim((string) config('frs.web_push.public_key', ''));

        return $key !== '' ? $key : null;
    }

    /**
     * Ambil VAPID private key (khusus server, tidak pernah diekspos ke klien).
     */
    protected function kunciPrivat(): ?string
    {
        $key = trim((string) config('frs.web_push.private_key', ''));

        return $key !== '' ? $key : null;
    }

    /**
     * Simpan atau perbarui langganan Web Push milik pengguna aktif.
     * Bila endpoint yang sama sebelumnya terdaftar pada pengguna lain di perangkat sama,
     * kepemilikan dialihkan ke pengguna saat ini agar notifikasi tidak bocor lintas akun.
     *
     * @param  array{endpoint: string, public_key: string, auth_token: string, content_encoding?: string|null}  $data
     */
    public function simpanLangganan(User $user, array $data, ?string $userAgent = null): PushSubscription
    {
        $endpoint = trim($data['endpoint']);
        $hash = PushSubscription::hashEndpoint($endpoint);
        $encoding = trim((string) ($data['content_encoding'] ?? 'aes128gcm'));
        if (! in_array($encoding, ['aes128gcm', 'aesgcm'], true)) {
            $encoding = 'aes128gcm';
        }

        return PushSubscription::query()->updateOrCreate(
            ['endpoint_hash' => $hash],
            [
                'user_id' => $user->id,
                'endpoint' => $endpoint,
                'public_key' => trim($data['public_key']),
                'auth_token' => trim($data['auth_token']),
                'content_encoding' => $encoding,
                'user_agent' => $userAgent !== null ? mb_substr(trim($userAgent), 0, 255) : null,
                'last_used_at' => now(),
            ]
        );
    }

    /**
     * Hapus langganan Web Push (satu endpoint perangkat tertentu atau seluruh perangkat pengguna).
     */
    public function hapusLangganan(User $user, ?string $endpoint = null): int
    {
        $query = PushSubscription::query()->where('user_id', $user->id);

        if ($endpoint !== null && trim($endpoint) !== '') {
            $query->where('endpoint_hash', PushSubscription::hashEndpoint($endpoint));
        }

        return (int) $query->delete();
    }

    /**
     * Kirim notifikasi Web Push ke seluruh perangkat terdaftar milik pengguna.
     * Endpoint yang kedaluwarsa (HTTP 404/410) dihapus otomatis.
     *
     * @param  array{judul: string, pesan: string, tautan?: string|null, tag?: string|null}  $payload
     * @return array{terkirim: int, kedaluwarsa_dihapus: int, gagal: int}
     */
    public function kirimKePengguna(User $user, array $payload): array
    {
        $hasil = [
            'terkirim' => 0,
            'kedaluwarsa_dihapus' => 0,
            'gagal' => 0,
        ];

        if (! $this->dikonfigurasi() || ! Schema::hasTable('push_subscriptions')) {
            return $hasil;
        }

        $langganan = PushSubscription::query()
            ->where('user_id', $user->id)
            ->get();

        if ($langganan->isEmpty()) {
            return $hasil;
        }

        $isiJson = json_encode([
            'title' => trim((string) ($payload['judul'] ?? 'Pemberitahuan SPRINT FRS')),
            'body' => trim((string) ($payload['pesan'] ?? '')),
            'url' => (string) ($payload['tautan'] ?? route('notifikasi')),
            'tag' => (string) ($payload['tag'] ?? 'sprint-frs-notif'),
            'icon' => asset('images/logo.jpg'),
        ], JSON_UNESCAPED_UNICODE);

        if ($isiJson === false) {
            return $hasil;
        }

        $webPush = $this->buatKlienWebPush();
        $petaLangganan = [];

        foreach ($langganan as $sub) {
            $petaLangganan[$sub->endpoint] = $sub;
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'publicKey' => $sub->public_key,
                    'authToken' => $sub->auth_token,
                    'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                ]),
                $isiJson
            );
        }

        foreach ($webPush->flush() as $report) {
            $endpoint = $report->getRequest()->getUri()->__toString();
            $sub = $petaLangganan[$endpoint] ?? null;

            if ($report->isSuccess()) {
                $hasil['terkirim']++;
                if ($sub instanceof PushSubscription) {
                    $sub->forceFill(['last_used_at' => now()])->save();
                }

                continue;
            }

            if ($report->isSubscriptionExpired()) {
                $hasil['kedaluwarsa_dihapus']++;
                if ($sub instanceof PushSubscription) {
                    $sub->delete();
                }

                continue;
            }

            $hasil['gagal']++;
            Log::warning('Pengiriman Web Push gagal.', [
                'user_id' => $user->id,
                'reason' => $report->getReason(),
            ]);
        }

        return $hasil;
    }

    /**
     * Buat instans klien Minishlink WebPush dengan autentikasi VAPID.
     */
    protected function buatKlienWebPush(): WebPush
    {
        $subject = trim((string) config('frs.web_push.subject', config('app.url', 'mailto:admin@frs.uts.ac.id')));
        if ($subject === '') {
            $subject = 'mailto:admin@frs.uts.ac.id';
        }

        return new WebPush([
            'VAPID' => [
                'subject' => $subject,
                'publicKey' => (string) $this->kunciPublik(),
                'privateKey' => (string) $this->kunciPrivat(),
            ],
        ]);
    }
}
