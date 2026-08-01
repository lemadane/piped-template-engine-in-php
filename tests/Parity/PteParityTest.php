<?php

declare(strict_types=1);

namespace PtePhp\Tests\Parity;

use PHPUnit\Framework\TestCase;
use PtePhp\Engine\PteEngine;

final class PteParityTest extends TestCase
{
    private string $tmpDir;
    private PteEngine $engine;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/pte_test_parity_' . uniqid();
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

    public function testPropertyAndMethodAccess(): void
    {
        $userObj = new class {
            public string $name = 'Alice';
            public function getEmail(): string {
                return 'alice@example.com';
            }
            public function isActive(): bool {
                return true;
            }
        };

        $src = '|user.name| - |user.email| - |if user.active|Active|/if|';
        file_put_contents($this->tmpDir . '/templates/prop.pte', $src);

        $output = $this->engine->render('prop', ['user' => $userObj]);
        $this->assertEquals('Alice - alice@example.com - Active', $output);
    }

    public function testPageMetadataExtraction(): void
    {
        $src = '|page title="My Custom Page"||page version=2.5|<h1>Title: |page.title|</h1>';
        file_put_contents($this->tmpDir . '/templates/meta.pte', $src);

        $compiler = new \PtePhp\Engine\Compiler\Compiler();
        $res = $compiler->compile($src, 'meta');

        $this->assertArrayHasKey('title', $res['metadata']);
        $this->assertEquals('My Custom Page', $res['metadata']['title']);
        $this->assertEquals(2.5, $res['metadata']['version']);
    }
}
