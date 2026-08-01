<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class IfNode extends ASTNode
{
    /**
     * @param string $condition
     * @param BlockNode $thenBlock
     * @param array<array{condition: string, body: BlockNode}> $elseIfBranches
     * @param BlockNode|null $elseBlock
     */
    public function __construct(
        public readonly string $condition,
        public readonly BlockNode $thenBlock,
        public readonly array $elseIfBranches = [],
        public readonly ?BlockNode $elseBlock = null
    ) {
    }

    public function getType(): string
    {
        return 'If';
    }
}
