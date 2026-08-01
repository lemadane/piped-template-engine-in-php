<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class ModelNode extends ASTNode
{
    public function __construct(
        public readonly string $modelName
    ) {
    }

    public function getType(): string
    {
        return 'Model';
    }
}
