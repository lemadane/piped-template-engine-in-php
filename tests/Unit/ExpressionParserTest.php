<?php

declare(strict_types=1);

namespace PtePhp\Tests\Unit;

use PHPUnit\Framework\TestCase;
use PtePhp\Engine\Expression\ExpressionParser;
use PtePhp\Engine\Exception\UnsafeExpressionException;

final class ExpressionParserTest extends TestCase
{
    private ExpressionParser $parser;

    protected function setUp(): void
    {
        $this->parser = new ExpressionParser();
    }

    public function testCompileVariableLookup(): void
    {
        $php = $this->parser->compileToPhp("user.name");
        $this->assertStringContainsString("PropertyReader::read", $php);
        $this->assertStringContainsString("'name'", $php);
    }

    public function testCompileFilters(): void
    {
        $php = $this->parser->compileToPhp("user.name | upper | default:'Guest'");
        $this->assertStringContainsString("RenderContext::applyFilter('upper'", $php);
        $this->assertStringContainsString("RenderContext::applyFilter('default'", $php);
    }

    public function testCompileOperators(): void
    {
        $php = $this->parser->compileToPhp("a + b == c");
        $this->assertStringContainsString("+", $php);
        $this->assertStringContainsString("==", $php);
    }

    public function testForbiddenEvalThrowsUnsafeException(): void
    {
        $this->expectException(UnsafeExpressionException::class);
        $this->parser->compileToPhp("eval('phpinfo()')");
    }
}
