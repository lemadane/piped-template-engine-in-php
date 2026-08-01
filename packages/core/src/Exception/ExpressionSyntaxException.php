<?php

declare(strict_types=1);

namespace PtePhp\Engine\Exception;

class ExpressionSyntaxException extends PteException
{
    private string $expression;

    public function __construct(string $message, string $expression = '', ?\Throwable $previous = null)
    {
        $this->expression = $expression;
        $msg = "Expression syntax error" . ($expression !== '' ? " in '{$expression}'" : '') . ": {$message}";
        parent::__construct($msg, 0, $previous);
    }

    public function getExpression(): string
    {
        return $this->expression;
    }
}
