<?php

declare(strict_types=1);

namespace PtePhp\Engine\Exception;

class CircularTemplateDependencyException extends PteException
{
    private array $dependencyChain;

    public function __construct(array $dependencyChain, ?\Throwable $previous = null)
    {
        $this->dependencyChain = $dependencyChain;
        $chainStr = implode(' -> ', $dependencyChain);
        parent::__construct("Circular template dependency detected: {$chainStr}", 0, $previous);
    }

    public function getDependencyChain(): array
    {
        return $this->dependencyChain;
    }
}
