<?php

declare(strict_types=1);

namespace PtePhp\Engine\Parser;

use PtePhp\Engine\Lexer\Token;

final class Cursor
{
    /**
     * @param Token[] $tokens
     */
    public function __construct(
        private readonly array $tokens,
        private int $index = 0
    ) {
    }

    public function hasNext(): bool
    {
        return $this->index < count($this->tokens);
    }

    public function peek(): Token
    {
        return $this->tokens[$this->index];
    }

    public function next(): Token
    {
        return $this->tokens[$this->index++];
    }

    public function getIndex(): int
    {
        return $this->index;
    }
}
