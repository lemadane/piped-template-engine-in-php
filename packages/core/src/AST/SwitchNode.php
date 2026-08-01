<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class SwitchNode extends ASTNode
{
    /**
     * @param string $expression
     * @param array<array{value: string, body: BlockNode, fallthrough: bool}> $cases
     * @param BlockNode|null $defaultBlock
     */
    public function __construct(
        public readonly string $expression,
        public readonly array $cases = [],
        public readonly ?BlockNode $defaultBlock = null
    ) {
    }

    public function getType(): string
    {
        return 'Switch';
    }
}
