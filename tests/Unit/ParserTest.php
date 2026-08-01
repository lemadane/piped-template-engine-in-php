<?php

declare(strict_types=1);

namespace PtePhp\Tests\Unit;

use PHPUnit\Framework\TestCase;
use PtePhp\Engine\Lexer\Lexer;
use PtePhp\Engine\Parser\Parser;
use PtePhp\Engine\AST\BlockNode;
use PtePhp\Engine\AST\IfNode;
use PtePhp\Engine\AST\EachNode;
use PtePhp\Engine\AST\ForNode;
use PtePhp\Engine\Exception\TemplateSyntaxException;

final class ParserTest extends TestCase
{
    private Lexer $lexer;
    private Parser $parser;

    protected function setUp(): void
    {
        $this->lexer = new Lexer();
        $this->parser = new Parser();
    }

    public function testParseIfElseIfElse(): void
    {
        $tokens = $this->lexer->tokenize("|if status == 'active'|Active|else if status == 'pending'|Pending|else|Inactive|/if|");
        $result = $this->parser->parse($tokens);

        $this->assertInstanceOf(BlockNode::class, $result['root']);
        $children = $result['root']->getChildren();
        $this->assertCount(1, $children);
        $this->assertInstanceOf(IfNode::class, $children[0]);

        /** @var IfNode $ifNode */
        $ifNode = $children[0];
        $this->assertEquals("status == 'active'", $ifNode->condition);
        $this->assertCount(1, $ifNode->elseIfBranches);
        $this->assertNotNull($ifNode->elseBlock);
    }

    public function testParseEachLoop(): void
    {
        $tokens = $this->lexer->tokenize("|each item in items|<span>|item|</span>|else|<p>Empty</p>|/each|");
        $result = $this->parser->parse($tokens);

        $children = $result['root']->getChildren();
        $this->assertInstanceOf(EachNode::class, $children[0]);

        /** @var EachNode $eachNode */
        $eachNode = $children[0];
        $this->assertEquals("item", $eachNode->itemName);
        $this->assertEquals("items", $eachNode->collectionExpr);
        $this->assertNotNull($eachNode->elseBlock);
    }

    public function testParseForLoop(): void
    {
        $tokens = $this->lexer->tokenize("|for i from 1 to 10 step 2||i||/for|");
        $result = $this->parser->parse($tokens);

        $children = $result['root']->getChildren();
        $this->assertInstanceOf(ForNode::class, $children[0]);

        /** @var ForNode $forNode */
        $forNode = $children[0];
        $this->assertEquals("i", $forNode->varName);
        $this->assertEquals("1", $forNode->startExpr);
        $this->assertEquals("10", $forNode->endExpr);
        $this->assertEquals("2", $forNode->stepExpr);
    }

    public function testBreakOutsideLoopThrowsException(): void
    {
        $tokens = $this->lexer->tokenize("|break|");
        $this->expectException(TemplateSyntaxException::class);
        $this->parser->parse($tokens);
    }
}
