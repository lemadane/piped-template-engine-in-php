<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class FieldNode extends ASTNode
{
    public function __construct(
        public readonly string $fieldName
    ) {
    }

    public function getType(): string
    {
        return 'Field';
    }
}
