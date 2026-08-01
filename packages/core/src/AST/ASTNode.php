<?php

declare(strict_types=1);

namespace PtePhp\Engine\AST;

abstract class ASTNode
{
    /**
     * Accept a visitor or compiler node handler.
     */
    abstract public function getType(): string;
}
