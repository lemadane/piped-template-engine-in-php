<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class MacroNode extends ASTNode
{
    /**
     * @param string $name
     * @param string[] $params
     * @param BlockNode $bodyBlock
     */
    public function __construct(
        public readonly string $name,
        public readonly array $params,
        public readonly BlockNode $bodyBlock
    ) {
    }

    public function getType(): string
    {
        return 'Macro';
    }
}
