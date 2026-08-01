<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class AlpineNode extends ASTNode
{
    /**
     * @param string|null $src
     * @param string[] $plugins
     * @param bool $cloak
     */
    public function __construct(
        public readonly ?string $src = null,
        public readonly array $plugins = [],
        public readonly bool $cloak = true
    ) {
    }

    public function getType(): string
    {
        return 'Alpine';
    }
}
