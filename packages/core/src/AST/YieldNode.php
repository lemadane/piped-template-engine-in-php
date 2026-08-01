<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class YieldNode extends ASTNode
{
    public function __construct(
        public readonly string $sectionName,
        public readonly ?string $defaultContent = null,
        public readonly ?BlockNode $defaultBlock = null
    ) {
    }

    public function getType(): string
    {
        return 'Yield';
    }
}
