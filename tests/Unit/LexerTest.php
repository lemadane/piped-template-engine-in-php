<?php

declare(strict_types=1);

namespace PtePhp\Tests\Unit;

use PHPUnit\Framework\TestCase;
use PtePhp\Engine\Lexer\Lexer;
use PtePhp\Engine\Lexer\TokenType;
use PtePhp\Engine\Exception\TemplateSyntaxException;

final class LexerTest extends TestCase
{
    private Lexer $lexer;

    protected function setUp(): void
    {
        $this->lexer = new Lexer();
    }

    public function testTokenizeTextAndExpressions(): void
    {
        $template = "<h1>|user.name|</h1>";
        $tokens = $this->lexer->tokenize($template);

        $this->assertCount(3, $tokens);
        $this->assertEquals(TokenType::TEXT, $tokens[0]->type);
        $this->assertEquals("<h1>", $tokens[0]->value);

        $this->assertEquals(TokenType::EXPRESSION, $tokens[1]->type);
        $this->assertEquals("user.name", $tokens[1]->value);

        $this->assertEquals(TokenType::TEXT, $tokens[2]->type);
        $this->assertEquals("</h1>", $tokens[2]->value);
    }

    public function testTokenizeDirectives(): void
    {
        $template = "|if active|Yes|else if pending|Wait|else|No|/if|";
        $tokens = $this->lexer->tokenize($template);

        $this->assertEquals(TokenType::IF, $tokens[0]->type);
        $this->assertEquals(TokenType::TEXT, $tokens[1]->type);
        $this->assertEquals(TokenType::ELSE_IF, $tokens[2]->type);
        $this->assertEquals(TokenType::TEXT, $tokens[3]->type);
        $this->assertEquals(TokenType::ELSE, $tokens[4]->type);
        $this->assertEquals(TokenType::TEXT, $tokens[5]->type);
        $this->assertEquals(TokenType::END_IF, $tokens[6]->type);
    }

    public function testTokenizeComment(): void
    {
        $template = "A|-- This is a comment --|B";
        $tokens = $this->lexer->tokenize($template);

        $this->assertCount(3, $tokens);
        $this->assertEquals(TokenType::TEXT, $tokens[0]->type);
        $this->assertEquals("A", $tokens[0]->value);
        $this->assertEquals(TokenType::COMMENT, $tokens[1]->type);
        $this->assertEquals(" This is a comment ", $tokens[1]->value);
        $this->assertEquals(TokenType::TEXT, $tokens[2]->type);
        $this->assertEquals("B", $tokens[2]->value);
    }

    public function testUnclosedCommentThrowsException(): void
    {
        $this->expectException(TemplateSyntaxException::class);
        $this->lexer->tokenize("A|-- Unclosed comment");
    }

    public function testUnclosedPipeThrowsException(): void
    {
        $this->expectException(TemplateSyntaxException::class);
        $this->lexer->tokenize("<h1>|unclosed");
    }
}
