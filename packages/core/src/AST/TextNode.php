<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class TextNode extends ASTNode
{
    public function __construct(
        public readonly string $content
    ) {
    }

    public function getType(): string
    {
        return 'Text';
    }
}
