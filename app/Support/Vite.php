<?php

namespace App\Support;

use Closure;
use Illuminate\Foundation\Vite as BaseVite;

class Vite extends BaseVite
{
    /**
     * Cache status keterjangkauan server HMR pada permintaan saat ini.
     *
     * @var array<string, bool>
     */
    protected array $hotReachabilityCache = [];

    /**
     * Pemeriksa keterjangkauan kustom untuk pengujian deterministik.
     *
     * @var (Closure(string): bool)|null
     */
    protected ?Closure $hotReachabilityResolver = null;

    /**
     * Setel callback pemeriksa keterjangkauan server HMR (digunakan dalam pengujian).
     */
    public function resolveHotReachabilityUsing(?Closure $resolver): static
    {
        $this->hotReachabilityResolver = $resolver;
        $this->hotReachabilityCache = [];

        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function useHotFile($path)
    {
        $this->hotReachabilityCache = [];

        return parent::useHotFile($path);
    }

    /**
     * {@inheritDoc}
     */
    public function flush()
    {
        parent::flush();
        $this->hotReachabilityCache = [];
    }

    /**
     * Tentukan apakah server HMR Vite benar-benar aktif, dengan fallback aman ke manifest build.
     */
    public function isRunningHot()
    {
        $hotFile = $this->hotFile();

        if (! is_file($hotFile)) {
            return false;
        }

        $manifestTersedia = is_file($this->manifestPath($this->buildDirectory));

        // Jangan pernah memuat aset dari server dev HMR di lingkungan produksi bila manifest build tersedia.
        if ($manifestTersedia && app()->isProduction()) {
            return false;
        }

        // Pertahankan perilaku standar Laravel di test kecuali pemeriksa keterjangkauan disetel eksplisit.
        if ($this->hotReachabilityResolver === null && app()->runningUnitTests()) {
            return true;
        }

        if (! $manifestTersedia) {
            return true;
        }

        $mtime = @filemtime($hotFile) ?: 0;
        $cacheKey = $hotFile.':'.$mtime;

        if (array_key_exists($cacheKey, $this->hotReachabilityCache)) {
            return $this->hotReachabilityCache[$cacheKey];
        }

        $urlHot = trim((string) @file_get_contents($hotFile));
        if ($urlHot === '') {
            $this->hapusBerkasHotUsang($hotFile, $mtime);

            return $this->hotReachabilityCache[$cacheKey] = false;
        }

        $aktif = $this->hotReachabilityResolver !== null
            ? (bool) ($this->hotReachabilityResolver)($urlHot)
            : $this->apakahServerHotTerjangkau($urlHot);

        if (! $aktif) {
            $this->hapusBerkasHotUsang($hotFile, $mtime);
        }

        return $this->hotReachabilityCache[$cacheKey] = $aktif;
    }

    /**
     * Periksa apakah host dan port pada berkas hot benar-benar mendengarkan koneksi TCP.
     */
    protected function apakahServerHotTerjangkau(string $urlHot): bool
    {
        $bagian = @parse_url($urlHot);
        if (! is_array($bagian) || empty($bagian['host'])) {
            return false;
        }

        $hostRaw = strtolower((string) $bagian['host']);
        $kandidatHost = match ($hostRaw) {
            '0.0.0.0' => ['127.0.0.1'],
            '[::]', '::' => ['[::1]'],
            'localhost' => ['127.0.0.1', '[::1]'],
            default => [(string) $bagian['host']],
        };

        $scheme = strtolower((string) ($bagian['scheme'] ?? 'http'));
        $port = isset($bagian['port']) ? (int) $bagian['port'] : ($scheme === 'https' ? 443 : 80);

        if ($port <= 0 || $port > 65535) {
            return false;
        }

        foreach ($kandidatHost as $host) {
            $errno = 0;
            $errstr = '';
            $socket = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 0.05);

            if (is_resource($socket)) {
                @fclose($socket);

                return true;
            }
        }

        return false;
    }

    /**
     * Hapus berkas hot yatim bila sudah berumur minimal 5 detik agar tidak mengganggu startup server dev.
     */
    protected function hapusBerkasHotUsang(string $hotFile, int $mtime): void
    {
        if ($mtime <= 0 || (now()->getTimestamp() - $mtime) < 5) {
            return;
        }

        @unlink($hotFile);

        $devFontsManifest = dirname($hotFile).DIRECTORY_SEPARATOR.'fonts-manifest.dev.json';
        if (is_file($devFontsManifest)) {
            @unlink($devFontsManifest);
        }
    }
}
