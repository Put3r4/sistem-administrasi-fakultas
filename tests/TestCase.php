<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\WithCachedConfig;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Buat instance aplikasi pengujian dan pastikan target basis data aman sebelum migrasi berjalan.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        if ($app->configurationIsCached() && ! isset($this->traitsUsedByTest[WithCachedConfig::class])) {
            throw new RuntimeException(
                'Konfigurasi Laravel sedang di-cache (bootstrap/cache/config.php). Jalankan `php artisan config:clear` terlebih dahulu agar pengujian tidak menyentuh basis data lokal.'
            );
        }

        $connection = (string) $app->make('config')->get('database.default');
        $database = (string) $app->make('config')->get("database.connections.{$connection}.database");

        if (! self::apakahTargetBasisDataPengujianAman($connection, $database)) {
            throw new RuntimeException(
                "Target basis data pengujian tidak aman: koneksi [{$connection}], database [{$database}]. Gunakan sqlite :memory: atau basis data khusus uji (*_test / *_testing)."
            );
        }

        return $app;
    }

    /**
     * Periksa apakah kombinasi koneksi dan nama basis data aman dipakai untuk pengujian otomatis.
     */
    public static function apakahTargetBasisDataPengujianAman(string $connection, string $database): bool
    {
        if ($connection === 'sqlite') {
            return $database === ':memory:' || str_contains(strtolower($database), 'test');
        }

        $nama = strtolower($database);

        return str_ends_with($nama, '_test') || str_ends_with($nama, '_testing');
    }
}
