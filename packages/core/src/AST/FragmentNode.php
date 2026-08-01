<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class FragmentNode extends ASTNode
{
    public function __construct(
        public readonly string $name,
        public readonly BlockNode $bodyBlock
    ) {
    }

    public function getType(): string
    {
        return 'Fragment';
    }
}
