<?php

declare(strict_types=1);

namespace PtePhp\Tests\Integration;

use PHPUnit\Framework\TestCase;
use PtePhp\Engine\PteEngine;

final class AbstractionsTest extends TestCase
{
    private string $tmpDir;
    private PteEngine $engine;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/pte_test_abstr_' . uniqid();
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

    public function testHTMXAndAlpineDirectives(): void
    {
        $src = '<button |htmx-get "\'/api/items\'" target="#res"| |alpine-click "open = true"|>Click</button>';
        file_put_contents($this->tmpDir . '/templates/abstr.pte', $src);

        $output = $this->engine->render('abstr');
        $this->assertStringContainsString('hx-get="/api/items"', $output);
        $this->assertStringContainsString('hx-target="#res"', $output);
        $this->assertStringContainsString('@click="open = true"', $output);
    }

    public function testFragmentRendering(): void
    {
        $src = 'Header|fragment "content"|Fragment Content|/fragment|Footer';
        file_put_contents($this->tmpDir . '/templates/frag.pte', $src);

        $full = $this->engine->render('frag');
        $this->assertEquals('HeaderFragment ContentFooter', $full);

        $fragOnly = $this->engine->render('frag', [], 'content');
        $this->assertEquals('Fragment Content', $fragOnly);
    }

    public function testMinifyBlock(): void
    {
        $src = '|minify| <div>   <span> Text </span>   </div> |/minify|';
        file_put_contents($this->tmpDir . '/templates/minify.pte', $src);

        $output = $this->engine->render('minify');
        $this->assertEquals('<div><span> Text </span></div>', $output);
    }

    public function testAttemptRecoverBlock(): void
    {
        $src = '|attempt|Value: |undefinedVar.missingMethod()||recover as err|Handled error: |err||/attempt|';
        file_put_contents($this->tmpDir . '/templates/attempt.pte', $src);

        $output = $this->engine->render('attempt');
        $this->assertStringContainsString('Handled error:', $output);
    }
}
