<?php

declare(strict_types=1);

namespace PtePhp\Engine\Exception;

class TemplateSyntaxException extends PteException
{
    private string $templateName;
    private ?string $sourceFile;
    private int $templateLine;
    private int $column;
    private ?string $sourceExcerpt;
    private array $includeChain;

    public function __construct(
        string $message,
        string $templateName = 'unknown',
        ?string $sourceFile = null,
        int $line = 1,
        int $column = 1,
        ?string $sourceExcerpt = null,
        array $includeChain = [],
        ?\Throwable $previous = null
    ) {
        $this->templateName = $templateName;
        $this->sourceFile = $sourceFile;
        $this->templateLine = $line;
        $this->column = $column;
        $this->sourceExcerpt = $sourceExcerpt;
        $this->includeChain = $includeChain;

        $location = "in template '{$templateName}' at line {$line}, column {$column}";
        $fullMsg = "Syntax error {$location}: {$message}";
        if ($sourceExcerpt !== null) {
            $fullMsg .= "\nExcerpt:\n{$sourceExcerpt}";
        }
        if (!empty($includeChain)) {
            $fullMsg .= "\nInclude chain: " . implode(' -> ', $includeChain);
        }

        parent::__construct($fullMsg, 0, $previous);
    }

    public function getTemplateName(): string
    {
        return $this->templateName;
    }

    public function getSourceFile(): ?string
    {
        return $this->sourceFile;
    }

    public function getLineNumber(): int
    {
        return $this->templateLine;
    }

    public function getColumnNumber(): int
    {
        return $this->column;
    }

    public function getSourceExcerpt(): ?string
    {
        return $this->sourceExcerpt;
    }

    public function getIncludeChain(): array
    {
        return $this->includeChain;
    }
}
