<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class SlotNode extends ASTNode
{
    public function __construct(
        public readonly string $slotName,
        public readonly BlockNode $bodyBlock
    ) {
    }

    public function getType(): string
    {
        return 'Slot';
    }
}
