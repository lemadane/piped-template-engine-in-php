<?php

declare(strict_types=1);

namespace PtePhp\Engine\Exception;

class UnsafeExpressionException extends PteException
{
    private string $expression;

    public function __construct(string $reason, string $expression = '', ?\Throwable $previous = null)
    {
        $this->expression = $expression;
        parent::__construct("Security violation in expression '{$expression}': {$reason}", 0, $previous);
    }

    public function getExpression(): string
    {
        return $this->expression;
    }
}
