<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class HXAttrNode extends ASTNode
{
    public function __construct(
        public readonly string $method,
        public readonly string $urlPath,
        public readonly ?string $target = null,
        public readonly ?string $swap = null,
        public readonly ?string $indicator = null,
        public readonly ?string $trigger = null
    ) {
    }

    public function getType(): string
    {
        return 'HXAttr';
    }
}
