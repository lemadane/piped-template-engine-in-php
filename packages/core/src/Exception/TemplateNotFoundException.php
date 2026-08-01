<?php

declare(strict_types=1);

namespace PtePhp\Engine\Exception;

class TemplateNotFoundException extends PteException
{
    public function __construct(string $templateName, array $searchedPaths = [], ?\Throwable $previous = null)
    {
        $pathsStr = !empty($searchedPaths) ? ' (searched in: ' . implode(', ', $searchedPaths) . ')' : '';
        parent::__construct("Template '{$templateName}' not found{$pathsStr}.", 0, $previous);
    }
}
