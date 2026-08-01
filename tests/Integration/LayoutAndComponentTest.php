<?php

declare(strict_types=1);

namespace PtePhp\Tests\Integration;

use PHPUnit\Framework\TestCase;
use PtePhp\Engine\PteEngine;

final class LayoutAndComponentTest extends TestCase
{
    private string $tmpDir;
    private PteEngine $engine;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/pte_test_layout_' . uniqid();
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

    public function testLayoutAndSections(): void
    {
        file_put_contents($this->tmpDir . '/templates/layout.pte', '<title>|yield "title" "Default"|</title><body>|yield "main"|</body>');
        file_put_contents($this->tmpDir . '/templates/page.pte', '|layout "layout"||section "title"|My Page|/section||section "main"|<h1>Hello</h1>|/section|');

        $output = $this->engine->render('page');
        $this->assertEquals("<title>My Page</title><body><h1>Hello</h1></body>", $output);
    }

    public function testIncludeWithData(): void
    {
        file_put_contents($this->tmpDir . '/templates/header.pte', '<header>|title|</header>');
        file_put_contents($this->tmpDir . '/templates/main.pte', '|include "header" with {"title": "Included Header"}|');

        $output = $this->engine->render('main');
        $this->assertEquals("<header>Included Header</header>", $output);
    }

    public function testComponentAndSlots(): void
    {
        file_put_contents($this->tmpDir . '/templates/card.pte', '<div class="card"><div class="head">|slot "header"|Default Head|/slot|</div><div class="body">|slot "default"||/slot|</div></div>');
        file_put_contents($this->tmpDir . '/templates/use_card.pte', '|component "card"||slot "header"|Custom Head|/slot|<p>Body Text</p>|/component|');

        $output = $this->engine->render('use_card');
        $this->assertEquals('<div class="card"><div class="head">Custom Head</div><div class="body"><p>Body Text</p></div></div>', $output);
    }

    public function testMacroAndCall(): void
    {
        file_put_contents($this->tmpDir . '/templates/macro_test.pte', '|macro badge(label, type)|<span class="|type|">|label|</span>|/macro||call badge("Success", "btn-green")|');

        $output = $this->engine->render('macro_test');
        $this->assertEquals('<span class="btn-green">Success</span>', $output);
    }
}
