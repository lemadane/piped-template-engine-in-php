<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class EditorNode extends ASTNode
{
    public function __construct(
        public readonly string $expression
    ) {
    }

    public function getType(): string
    {
        return 'Editor';
    }
}
