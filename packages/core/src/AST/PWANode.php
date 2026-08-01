<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class PWANode extends ASTNode
{
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $manifest = null,
        public readonly ?string $theme = null,
        public readonly ?string $icon = null,
        public readonly ?string $sw = null,
        public readonly ?string $statusColor = null
    ) {
    }

    public function getType(): string
    {
        return 'PWA';
    }
}
