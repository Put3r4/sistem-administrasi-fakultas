<?php

namespace Tests\Feature;

use App\Support\Vite as AppVite;
use Illuminate\Console\Command;
use Illuminate\Foundation\Vite as LaravelVite;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ViteHotFallbackTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = storage_path('framework/testing/vite-hot-'.uniqid('', true));
        File::ensureDirectoryExists($this->tempDir);
    }

    protected function tearDown(): void
    {
        app(LaravelVite::class)->resolveHotReachabilityUsing(null);
        app(LaravelVite::class)->useHotFile(public_path('/hot'));
        app(LaravelVite::class)->flush();
        File::deleteDirectory($this->tempDir);

        parent::tearDown();
    }

    public function test_container_binds_custom_vite_instance(): void
    {
        $vite = app(LaravelVite::class);

        $this->assertInstanceOf(AppVite::class, $vite);
    }

    public function test_stale_hot_file_is_cleaned_and_falls_back_to_build_manifest(): void
    {
        $hotFile = $this->tempDir.DIRECTORY_SEPARATOR.'hot';
        $devFonts = $this->tempDir.DIRECTORY_SEPARATOR.'fonts-manifest.dev.json';
        file_put_contents($hotFile, 'https://sistem-administrasi-fakultas.test:5173');
        file_put_contents($devFonts, '{}');

        $this->travel(10)->seconds();

        $vite = app(LaravelVite::class);
        $vite->useHotFile($hotFile);
        $vite->resolveHotReachabilityUsing(static fn (): bool => false);

        $runningHot = $vite->isRunningHot();
        $html = (string) $vite(['resources/css/app.css', 'resources/js/app.js']);

        $this->assertFalse($runningHot);
        $this->assertFileDoesNotExist($hotFile);
        $this->assertFileDoesNotExist($devFonts);
        $this->assertStringContainsString('/build/assets/', $html);
        $this->assertStringNotContainsString(':5173', $html);
    }

    public function test_fresh_unreachable_hot_file_falls_back_without_deleting_during_startup_grace_window(): void
    {
        $hotFile = $this->tempDir.DIRECTORY_SEPARATOR.'hot';
        file_put_contents($hotFile, 'https://sistem-administrasi-fakultas.test:5173');

        $vite = app(LaravelVite::class);
        $vite->useHotFile($hotFile);
        $vite->resolveHotReachabilityUsing(static fn (): bool => false);

        $runningHot = $vite->isRunningHot();
        $html = (string) $vite(['resources/css/app.css', 'resources/js/app.js']);

        $this->assertFalse($runningHot);
        $this->assertFileExists($hotFile);
        $this->assertStringContainsString('/build/assets/', $html);
        $this->assertStringNotContainsString(':5173', $html);
    }

    public function test_reachable_hot_file_uses_hmr_urls_and_preserves_hot_file(): void
    {
        $hotFile = $this->tempDir.DIRECTORY_SEPARATOR.'hot';
        file_put_contents($hotFile, 'https://sistem-administrasi-fakultas.test:5173');

        $this->travel(10)->seconds();

        $vite = app(LaravelVite::class);
        $vite->useHotFile($hotFile);
        $vite->resolveHotReachabilityUsing(static fn (string $url): bool => $url === 'https://sistem-administrasi-fakultas.test:5173');

        $runningHot = $vite->isRunningHot();
        $html = (string) $vite(['resources/css/app.css', 'resources/js/app.js']);

        $this->assertTrue($runningHot);
        $this->assertFileExists($hotFile);
        $this->assertStringContainsString('https://sistem-administrasi-fakultas.test:5173/@vite/client', $html);
        $this->assertStringContainsString('https://sistem-administrasi-fakultas.test:5173/resources/css/app.css', $html);
    }

    public function test_empty_stale_hot_file_is_deleted_and_falls_back_to_build_manifest(): void
    {
        $hotFile = $this->tempDir.DIRECTORY_SEPARATOR.'hot';
        file_put_contents($hotFile, "   \n");

        $this->travel(10)->seconds();

        $vite = app(LaravelVite::class);
        $vite->useHotFile($hotFile);
        $vite->resolveHotReachabilityUsing(static fn (): bool => true);

        $runningHot = $vite->isRunningHot();

        $this->assertFalse($runningHot);
        $this->assertFileDoesNotExist($hotFile);
    }

    public function test_missing_manifest_keeps_hot_file_behavior_when_hot_file_exists(): void
    {
        $hotFile = $this->tempDir.DIRECTORY_SEPARATOR.'hot';
        file_put_contents($hotFile, 'https://sistem-administrasi-fakultas.test:5173');

        $vite = app(LaravelVite::class);
        $vite->useHotFile($hotFile);
        $vite->useBuildDirectory('build-tidak-ada-'.uniqid('', true));
        $vite->resolveHotReachabilityUsing(static fn (): bool => false);

        try {
            $this->assertTrue($vite->isRunningHot());
            $this->assertFileExists($hotFile);
        } finally {
            $vite->useBuildDirectory('build');
        }
    }

    public function test_production_environment_ignores_hot_file_when_manifest_exists(): void
    {
        $hotFile = $this->tempDir.DIRECTORY_SEPARATOR.'hot';
        file_put_contents($hotFile, 'https://sistem-administrasi-fakultas.test:5173');

        $originalEnv = $this->app['env'];
        $this->app->detectEnvironment(static fn (): string => 'production');

        try {
            $vite = app(LaravelVite::class);
            $vite->useHotFile($hotFile);
            $vite->resolveHotReachabilityUsing(static fn (): bool => true);

            $runningHot = $vite->isRunningHot();
            $html = (string) $vite(['resources/css/app.css', 'resources/js/app.js']);

            $this->assertFalse($runningHot);
            $this->assertStringContainsString('/build/assets/', $html);
            $this->assertStringNotContainsString(':5173', $html);
        } finally {
            $this->app->detectEnvironment(static fn (): string => $originalEnv);
        }
    }

    public function test_public_pages_render_built_assets_when_hot_server_is_unreachable(): void
    {
        $hotFile = $this->tempDir.DIRECTORY_SEPARATOR.'hot';
        file_put_contents($hotFile, 'https://sistem-administrasi-fakultas.test:5173');

        $this->travel(10)->seconds();

        $vite = app(LaravelVite::class);
        $vite->useHotFile($hotFile);
        $vite->resolveHotReachabilityUsing(static fn (): bool => false);

        $homeResponse = $this->get('/');
        $loginResponse = $this->get('/login');

        $homeResponse->assertOk();
        $homeResponse->assertSee('/build/assets/', false);
        $homeResponse->assertDontSee(':5173', false);

        $loginResponse->assertOk();
        $loginResponse->assertSee('/build/assets/', false);
        $loginResponse->assertDontSee(':5173', false);
    }

    public function test_produksi_periksa_fails_when_public_hot_file_is_present(): void
    {
        $realHotFile = public_path('hot');
        $sudahAdaSebelumnya = is_file($realHotFile);
        $isiLama = $sudahAdaSebelumnya ? file_get_contents($realHotFile) : null;

        if (! $sudahAdaSebelumnya) {
            file_put_contents($realHotFile, 'https://sistem-administrasi-fakultas.test:5173');
        }

        try {
            $exitCode = Artisan::call('produksi:periksa');
            $output = Artisan::output();

            $this->assertSame(Command::FAILURE, $exitCode);
            $this->assertStringContainsString('Kebersihan Berkas Vite Hot (public/hot)', $output);
            $this->assertStringContainsString('Berkas public/hot ditemukan', $output);
        } finally {
            if (! $sudahAdaSebelumnya && is_file($realHotFile)) {
                @unlink($realHotFile);
            } elseif ($sudahAdaSebelumnya && $isiLama !== null) {
                file_put_contents($realHotFile, $isiLama);
            }
        }
    }
}
