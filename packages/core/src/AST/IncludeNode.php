<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class IncludeNode extends ASTNode
{
    public function __construct(
        public readonly string $templateNameExpr,
        public readonly ?string $withDataExpr = null
    ) {
    }

    public function getType(): string
    {
        return 'Include';
    }
}
