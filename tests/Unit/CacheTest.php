<?php

declare(strict_types=1);

namespace PtePhp\Tests\Unit;

use PHPUnit\Framework\TestCase;
use PtePhp\Engine\Cache\TemplateCache;

final class CacheTest extends TestCase
{
    private string $cacheDir;
    private TemplateCache $cache;

    protected function setUp(): void
    {
        $this->cacheDir = sys_get_temp_dir() . '/pte_test_cache_unit_' . uniqid();
        $this->cache = new TemplateCache($this->cacheDir, true);
    }

    protected function tearDown(): void
    {
        $this->cache->clear();
        @rmdir($this->cacheDir);
    }

    public function testAtomicWriteAndClear(): void
    {
        $file = $this->cache->write("test_tpl", "<?php return function() { return 'ok'; };");
        $this->assertFileExists($file);

        $cleared = $this->cache->clear();
        $this->assertEquals(1, $cleared);
        $this->assertFileDoesNotExist($file);
    }
}
