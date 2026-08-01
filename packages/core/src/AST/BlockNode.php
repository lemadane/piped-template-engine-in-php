<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class BlockNode extends ASTNode
{
    /**
     * @param ASTNode[] $children
     */
    public function __construct(
        private array $children = []
    ) {
    }

    /**
     * @return ASTNode[]
     */
    public function getChildren(): array
    {
        return $this->children;
    }

    public function addChild(ASTNode $node): void
    {
        $this->children[] = $node;
    }

    public function getType(): string
    {
        return 'Block';
    }
}
