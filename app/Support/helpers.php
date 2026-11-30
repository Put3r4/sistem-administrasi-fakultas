<?php

use App\Services\PengaturanService;

if (! function_exists('setting')) {
    /**
     * Dapatkan nilai pengaturan sistem berdasarkan kunci.
     */
    function setting(string $kunci, mixed $default = null): mixed
    {
        return app(PengaturanService::class)->get($kunci, $default);
    }
}

if (! function_exists('pengaturan')) {
    /**
     * Dapatkan instans PengaturanService.
     */
    function pengaturan(): PengaturanService
    {
        return app(PengaturanService::class);
    }
}
