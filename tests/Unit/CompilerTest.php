<?php

declare(strict_types=1);

namespace PtePhp\Tests\Unit;

use PHPUnit\Framework\TestCase;
use PtePhp\Engine\Compiler\Compiler;

final class CompilerTest extends TestCase
{
    private Compiler $compiler;

    protected function setUp(): void
    {
        $this->compiler = new Compiler();
    }

    public function testCompileProducesValidClosureCode(): void
    {
        $res = $this->compiler->compile("<h1>|title|</h1>", "test");
        $this->assertStringContainsString("return function (\\PtePhp\\Engine\\Runtime\\RenderContext \$context", $res['code']);
        $this->assertStringContainsString("ob_start();", $res['code']);
        $this->assertStringContainsString("return ob_get_clean();", $res['code']);
    }
}
