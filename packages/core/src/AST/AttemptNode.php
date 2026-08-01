<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class AttemptNode extends ASTNode
{
    public function __construct(
        public readonly BlockNode $tryBlock,
        public readonly BlockNode $recoverBlock,
        public readonly ?string $errorVarName = null
    ) {
    }

    public function getType(): string
    {
        return 'Attempt';
    }
}
