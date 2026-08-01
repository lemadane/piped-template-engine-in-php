<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class LayoutNode extends ASTNode
{
    public function __construct(
        public readonly string $layoutNameExpr,
        public readonly ?string $dataExpr = null
    ) {
    }

    public function getType(): string
    {
        return 'Layout';
    }
}
