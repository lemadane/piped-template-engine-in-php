<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class ContinueNode extends ASTNode
{
    public function getType(): string
    {
        return 'Continue';
    }
}
