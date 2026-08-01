<?php

declare(strict_types=1);

namespace PtePhp\Engine\Compiler;

use PtePhp\Engine\Lexer\Lexer;
use PtePhp\Engine\Parser\Parser;

final class Compiler
{
    private Lexer $lexer;
    private Parser $parser;
    private CodeGenerator $codeGenerator;

    public function __construct()
    {
        $this->lexer = new Lexer();
        $this->parser = new Parser();
        $this->codeGenerator = new CodeGenerator();
    }

    /**
     * Compile template source string into executable native PHP code string.
     *
     * @param string $templateSource
     * @param string $templateName
     * @return array{code: string, metadata: array<string, mixed>}
     */
    public function compile(string $templateSource, string $templateName = 'template'): array
    {
        $tokens = $this->lexer->tokenize($templateSource, $templateName);
        $parseResult = $this->parser->parse($tokens, $templateName);

        $code = $this->codeGenerator->generate($parseResult['root'], $parseResult['metadata']);

        return [
            'code' => $code,
            'metadata' => $parseResult['metadata'],
        ];
    }
}
