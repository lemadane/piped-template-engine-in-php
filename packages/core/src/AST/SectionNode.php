<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class SectionNode extends ASTNode
{
    public function __construct(
        public readonly string $sectionName,
        public readonly BlockNode $bodyBlock
    ) {
    }

    public function getType(): string
    {
        return 'Section';
    }
}
