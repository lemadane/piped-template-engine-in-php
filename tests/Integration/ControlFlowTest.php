<?php

declare(strict_types=1);

namespace PtePhp\Tests\Integration;

use PHPUnit\Framework\TestCase;
use PtePhp\Engine\PteEngine;

final class ControlFlowTest extends TestCase
{
    private string $tmpDir;
    private PteEngine $engine;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/pte_test_flow_' . uniqid();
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

    public function testIfElseIfElse(): void
    {
        $src = "|if status == 'active'|Active|else if status == 'pending'|Pending|else|Inactive|/if|";
        file_put_contents($this->tmpDir . '/templates/if.pte', $src);

        $this->assertEquals("Active", $this->engine->render('if', ['status' => 'active']));
        $this->assertEquals("Pending", $this->engine->render('if', ['status' => 'pending']));
        $this->assertEquals("Inactive", $this->engine->render('if', ['status' => 'other']));
    }

    public function testEachWithSeparatorAndElse(): void
    {
        $src = "|each items as item||item||separator|, |/separator||else|Empty|/each|";
        file_put_contents($this->tmpDir . '/templates/each.pte', $src);

        $this->assertEquals("A, B, C", $this->engine->render('each', ['items' => ['A', 'B', 'C']]));
        $this->assertEquals("Empty", $this->engine->render('each', ['items' => []]));
    }

    public function testForDescendingRange(): void
    {
        $src = "|for i from 10 to 1 step 2||i| |/for|";
        file_put_contents($this->tmpDir . '/templates/for_desc.pte', $src);

        $this->assertEquals("10 8 6 4 2 ", $this->engine->render('for_desc'));
    }

    public function testForWithBreakAndContinue(): void
    {
        $src = "|for i from 1 to 10||if i == 3||continue||/if||if i == 8||break||/if||i| |else|No iter|/for|";
        file_put_contents($this->tmpDir . '/templates/for_control.pte', $src);

        $this->assertEquals("1 2 4 5 6 7 ", $this->engine->render('for_control'));
    }

    public function testSwitchCaseFallthrough(): void
    {
        $src = "|switch val||case 1|ONE |fallthrough||case 2|TWO|break||default|DEF|/switch|";
        file_put_contents($this->tmpDir . '/templates/switch.pte', $src);

        $this->assertEquals("ONE TWO", $this->engine->render('switch', ['val' => 1]));
        $this->assertEquals("TWO", $this->engine->render('switch', ['val' => 2]));
        $this->assertEquals("DEF", $this->engine->render('switch', ['val' => 99]));
    }
}
