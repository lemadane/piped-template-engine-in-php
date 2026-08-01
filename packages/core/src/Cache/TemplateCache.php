<?php

declare(strict_types=1);

namespace PtePhp\Engine\Cache;

use PtePhp\Engine\Exception\PteException;

final class TemplateCache
{
    private string $cachePath;
    private bool $development;

    public function __construct(string $cachePath, bool $development = true)
    {
        $this->cachePath = rtrim($cachePath, '/\\');
        $this->development = $development;

        if (!is_dir($this->cachePath)) {
            if (!@mkdir($this->cachePath, 0755, true) && !is_dir($this->cachePath)) {
                throw new PteException("Failed to create cache directory at '{$this->cachePath}'.");
            }
        }
    }

    public function getCachePath(): string
    {
        return $this->cachePath;
    }

    /**
     * Generate deterministic, collision-resistant cache key filename for a template.
     */
    public function getCacheFilename(string $templateName): string
    {
        $hash = hash('sha256', $templateName);
        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $templateName);
        return "pte_{$safeName}_{$hash}.php";
    }

    public function getCacheFilePath(string $templateName): string
    {
        return $this->cachePath . DIRECTORY_SEPARATOR . $this->getCacheFilename($templateName);
    }

    /**
     * Check if cached compiled file exists and is fresh relative to source file and dependencies.
     */
    public function isFresh(string $templateName, string $sourceFilePath, array $dependencies = []): bool
    {
        if ($this->development === false) {
            return file_exists($this->getCacheFilePath($templateName));
        }

        $cacheFile = $this->getCacheFilePath($templateName);
        if (!file_exists($cacheFile)) {
            return false;
        }

        $cacheMtime = filemtime($cacheFile);
        if ($cacheMtime === false) {
            return false;
        }

        if (file_exists($sourceFilePath) && filemtime($sourceFilePath) > $cacheMtime) {
            return false;
        }

        foreach ($dependencies as $depPath) {
            if (file_exists($depPath) && filemtime($depPath) > $cacheMtime) {
                return false;
            }
        }

        return true;
    }

    /**
     * Write compiled PHP code atomically to cache path.
     */
    public function write(string $templateName, string $code): string
    {
        $cacheFile = $this->getCacheFilePath($templateName);
        $tempFile = $cacheFile . '.' . uniqid('tmp_', true) . '.tmp';

        if (file_put_contents($tempFile, $code, LOCK_EX) === false) {
            throw new PteException("Failed to write temporary cache file '{$tempFile}'.");
        }

        if (!rename($tempFile, $cacheFile)) {
            @unlink($tempFile);
            throw new PteException("Failed to atomically rename cache file to '{$cacheFile}'.");
        }

        // Invalidate OPcache if enabled
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($cacheFile, true);
        }

        return $cacheFile;
    }

    /**
     * Clear all compiled template cache files.
     */
    public function clear(): int
    {
        $cleared = 0;
        $files = glob($this->cachePath . DIRECTORY_SEPARATOR . 'pte_*.php');
        if ($files !== false) {
            foreach ($files as $file) {
                if (@unlink($file)) {
                    if (function_exists('opcache_invalidate')) {
                        @opcache_invalidate($file, true);
                    }
                    $cleared++;
                }
            }
        }
        return $cleared;
    }
}
