<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class HTMXNode extends ASTNode
{
    /**
     * @param string|null $src
     * @param string[] $extensions
     * @param string|null $config
     * @param bool $indicator
     */
    public function __construct(
        public readonly ?string $src = null,
        public readonly array $extensions = [],
        public readonly ?string $config = null,
        public readonly bool $indicator = false
    ) {
    }

    public function getType(): string
    {
        return 'HTMX';
    }
}
