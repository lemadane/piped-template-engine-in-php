<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class ComponentNode extends ASTNode
{
    /**
     * @param string $componentName
     * @param ?string $propsExpr
     * @param BlockNode $defaultSlotBody
     * @param array<string, BlockNode> $namedSlots
     */
    public function __construct(
        public readonly string $componentName,
        public readonly ?string $propsExpr = null,
        public readonly ?BlockNode $defaultSlotBody = null,
        public readonly array $namedSlots = []
    ) {
    }

    public function getType(): string
    {
        return 'Component';
    }
}
