<?php

declare(strict_types=1);

namespace PtePhp\Engine\Lexer;

final readonly class Token
{
    public function __construct(
        public TokenType $type,
        public string $value,
        public int $position = 0,
        public int $line = 1,
        public int $column = 1
    ) {
    }
}
