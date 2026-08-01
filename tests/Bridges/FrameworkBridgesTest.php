<?php

declare(strict_types=1);

namespace PtePhp\Tests\Bridges;

use PHPUnit\Framework\TestCase;
use PtePhp\BridgeLaravel\PteViewEngine;
use PtePhp\BridgeSymfony\DependencyInjection\PteExtension;
use PtePhp\BridgeCodeIgniter\PteServices;
use PtePhp\BridgeYii\ViewRenderer;
use PtePhp\Engine\PteEngine;

final class FrameworkBridgesTest extends TestCase
{
    private string $tmpDir;
    private PteEngine $engine;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/pte_test_bridge_' . uniqid();
        @mkdir($this->tmpDir . '/templates', 0755, true);
        @mkdir($this->tmpDir . '/cache', 0755, true);

        file_put_contents($this->tmpDir . '/templates/test.pte', 'Hello |name|');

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

    public function testLaravelBridge(): void
    {
        $bridge = new PteViewEngine($this->engine);
        $output = $bridge->get($this->tmpDir . '/templates/test.pte', ['name' => 'Laravel']);
        $this->assertEquals('Hello Laravel', $output);
    }

    public function testSymfonyBridge(): void
    {
        $extension = new PteExtension();
        $engine = $extension->createEngine([
            'template_path' => $this->tmpDir . '/templates',
            'cache_path' => $this->tmpDir . '/cache',
        ]);
        $output = $engine->render('test', ['name' => 'Symfony']);
        $this->assertEquals('Hello Symfony', $output);
    }

    public function testCodeIgniterBridge(): void
    {
        $engine = PteServices::pte([
            'template_path' => $this->tmpDir . '/templates',
            'cache_path' => $this->tmpDir . '/cache',
        ]);
        $output = \pte_view('test', ['name' => 'CI4']);
        $this->assertEquals('Hello CI4', $output);
    }

    public function testYiiBridge(): void
    {
        $renderer = new ViewRenderer();
        $renderer->cachePath = $this->tmpDir . '/cache';
        $renderer->development = true;

        $dummyView = new \stdClass();
        $output = $renderer->render($dummyView, $this->tmpDir . '/templates/test.pte', ['name' => 'Yii']);
        $this->assertEquals('Hello Yii', $output);
    }
}
