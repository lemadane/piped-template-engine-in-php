<?php

declare(strict_types=1);

namespace PtePhp\Engine\Exception;

class TemplateRuntimeException extends PteException
{
    private string $templateName;

    public function __construct(string $message, string $templateName = 'unknown', ?\Throwable $previous = null)
    {
        $this->templateName = $templateName;
        parent::__construct("Runtime error rendering '{$templateName}': {$message}", 0, $previous);
    }

    public function getTemplateName(): string
    {
        return $this->templateName;
    }
}
