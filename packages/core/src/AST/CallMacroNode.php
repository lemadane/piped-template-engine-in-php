<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class CallMacroNode extends ASTNode
{
    /**
     * @param string $name
     * @param string[] $arguments
     */
    public function __construct(
        public readonly string $name,
        public readonly array $arguments = []
    ) {
    }

    public function getType(): string
    {
        return 'CallMacro';
    }
}
