<?php

namespace App\Console\Commands;

use Base64Url\Base64Url;
use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;
use RuntimeException;

class GenerateVapidKeysCommand extends Command
{
    protected $signature = 'push:generate-vapid';

    protected $description = 'Buat pasangan kunci VAPID (public & private key) untuk Notifikasi Web Push.';

    public function handle(): int
    {
        $keys = $this->buatKunciVapid();

        $this->info('Salin variabel berikut ke berkas .env Anda:');
        $this->newLine();
        $this->line('VAPID_PUBLIC_KEY='.$keys['publicKey']);
        $this->line('VAPID_PRIVATE_KEY='.$keys['privateKey']);
        $this->line('VAPID_SUBJECT="mailto:admin@frs.uts.ac.id"');
        $this->newLine();
        $this->comment('Jangan pernah membagikan VAPID_PRIVATE_KEY atau menyimpannya ke repositori Git.');

        return self::SUCCESS;
    }

    /**
     * Buat pasangan kunci VAPID P-256 (RFC 8292) dengan fallback openssl.cnf untuk Windows tanpa OPENSSL_CONF.
     *
     * @return array{publicKey: string, privateKey: string}
     */
    protected function buatKunciVapid(): array
    {
        try {
            return VAPID::createVapidKeys();
        } catch (\Throwable) {
            return $this->buatKunciVapidOpenSslFallback();
        }
    }

    /**
     * @return array{publicKey: string, privateKey: string}
     */
    protected function buatKunciVapidOpenSslFallback(): array
    {
        $tempConfig = tempnam(sys_get_temp_dir(), 'sprint_openssl_');
        if ($tempConfig === false) {
            throw new RuntimeException('Gagal membuat berkas konfigurasi OpenSSL sementara.');
        }

        file_put_contents($tempConfig, "[req]\ndistinguished_name = dn\n[dn]\n");

        try {
            $key = openssl_pkey_new([
                'curve_name' => 'prime256v1',
                'private_key_type' => OPENSSL_KEYTYPE_EC,
                'config' => $tempConfig,
            ]);

            if ($key === false) {
                throw new RuntimeException('Gagal membangkitkan kunci EC prime256v1 melalui OpenSSL.');
            }

            $details = openssl_pkey_get_details($key);
            $ec = is_array($details) ? ($details['ec'] ?? null) : null;
            if (! is_array($ec) || ! isset($ec['x'], $ec['y'], $ec['d'])) {
                throw new RuntimeException('Rincian parameter kurva EC tidak tersedia dari OpenSSL.');
            }

            $x = str_pad((string) $ec['x'], 32, "\x00", STR_PAD_LEFT);
            $y = str_pad((string) $ec['y'], 32, "\x00", STR_PAD_LEFT);
            $d = str_pad((string) $ec['d'], 32, "\x00", STR_PAD_LEFT);

            return [
                'publicKey' => Base64Url::encode("\x04".$x.$y),
                'privateKey' => Base64Url::encode($d),
            ];
        } finally {
            @unlink($tempConfig);
        }
    }
}
