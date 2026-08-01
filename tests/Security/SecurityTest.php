<?php

declare(strict_types=1);

namespace PtePhp\Tests\Security;

use PHPUnit\Framework\TestCase;
use PtePhp\Engine\PteEngine;
use PtePhp\Engine\Exception\TemplateNotFoundException;
use PtePhp\Engine\Exception\UnsafeExpressionException;

final class SecurityTest extends TestCase
{
    private string $tmpDir;
    private PteEngine $engine;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/pte_test_sec_' . uniqid();
        @mkdir($this->tmpDir . '/templates', 0755, true);
        @mkdir($this->tmpDir . '/cache', 0755, true);

        $this->engine = new PteEngine([
            'template_path' => $this->tmpDir . '/templates',
            'cache_path' => $this->tmpDir . '/cache',
            'development' => true,
        ]);
    }

    protected function tearDown(): void
    {
        $this->engine->clearCache();
        array_map('unlink', glob($this->tmpDir . '/templates/*'));
        @rmdir($this->tmpDir . '/templates');
        @rmdir($this->tmpDir . '/cache');
        @rmdir($this->tmpDir);
    }

    public function testXssEscapedByDefault(): void
    {
        file_put_contents($this->tmpDir . '/templates/xss.pte', '|userInput|');
        $output = $this->engine->render('xss', ['userInput' => '<script>alert("xss")</script>']);

        $this->assertEquals('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', $output);
    }

    public function testExplicitRawOutput(): void
    {
        file_put_contents($this->tmpDir . '/templates/raw.pte', '|html userInput|');
        $output = $this->engine->render('raw', ['userInput' => '<b>bold</b>']);

        $this->assertEquals('<b>bold</b>', $output);
    }

    public function testDirectoryTraversalBlocked(): void
    {
        $this->expectException(TemplateNotFoundException::class);
        $this->engine->render('../../../etc/passwd');
    }

    public function testMaliciousExpressionBlocked(): void
    {
        file_put_contents($this->tmpDir . '/templates/malicious.pte', '|eval("echo 123;")|');
        $this->expectException(UnsafeExpressionException::class);
        $this->engine->render('malicious');
    }
}
