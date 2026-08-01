<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class ForNode extends ASTNode
{
    public function __construct(
        public readonly string $varName,
        public readonly string $startExpr,
        public readonly string $endExpr,
        public readonly ?string $stepExpr,
        public readonly BlockNode $bodyBlock,
        public readonly ?BlockNode $elseBlock = null
    ) {
    }

    public function getType(): string
    {
        return 'For';
    }
}
