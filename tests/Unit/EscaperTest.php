<?php

declare(strict_types=1);

namespace PtePhp\Tests\Unit;

use PHPUnit\Framework\TestCase;
use PtePhp\Engine\Runtime\Escaper;

final class EscaperTest extends TestCase
{
    public function testEscapeHtml(): void
    {
        $this->assertEquals("&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;", Escaper::escapeHtml('<script>alert("xss")</script>'));
        $this->assertEquals("Jane &amp; John", Escaper::escapeHtml("Jane & John"));
    }

    public function testEscapeJson(): void
    {
        $json = Escaper::escapeJson(['name' => '<test>']);
        $this->assertStringContainsString('\u003Ctest\u003E', $json);
    }

    public function testEscapeUrl(): void
    {
        $this->assertEquals("hello%20world", Escaper::escapeUrl("hello world"));
    }
}
