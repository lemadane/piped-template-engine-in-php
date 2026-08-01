<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

final class ExpressionNode extends ASTNode
{
    public readonly string $expression;
    public readonly bool $isRaw;

    public function __construct(string $rawExpression)
    {
        $trimmed = trim($rawExpression);
        if (str_starts_with($trimmed, 'html ')) {
            $this->expression = trim(substr($trimmed, 5));
            $this->isRaw = true;
        } elseif (str_starts_with($trimmed, 'raw ')) {
            $this->expression = trim(substr($trimmed, 4));
            $this->isRaw = true;
        } else {
            $this->expression = $trimmed;
            $this->isRaw = false;
        }
    }

    public function getType(): string
    {
        return 'Expression';
    }
}
