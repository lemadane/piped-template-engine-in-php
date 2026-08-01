<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class StateNode extends ASTNode
{
    /**
     * @param array<string, string> $attributes
     */
    public function __construct(
        public readonly array $attributes = []
    ) {
    }

    public function getType(): string
    {
        return 'State';
    }
}
