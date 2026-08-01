<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class EachNode extends ASTNode
{
    public function __construct(
        public readonly string $itemName,
        public readonly ?string $keyName,
        public readonly string $collectionExpr,
        public readonly BlockNode $bodyBlock,
        public readonly ?BlockNode $elseBlock = null,
        public readonly ?SeparatorNode $separatorNode = null
    ) {
    }

    public function getType(): string
    {
        return 'Each';
    }
}
