<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class SeparatorNode extends ASTNode
{
    public function __construct(
        public readonly BlockNode $bodyBlock
    ) {
    }

    public function getType(): string
    {
        return 'Separator';
    }
}
