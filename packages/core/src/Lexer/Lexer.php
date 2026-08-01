<?php

declare(strict_types=1);

namespace PtePhp\Engine\Lexer;

use PtePhp\Engine\Exception\TemplateSyntaxException;

final class Lexer
{
    /**
     * Tokenize a PTE template source string into a list of Tokens.
     *
     * @param string $template
     * @param string $templateName
     * @return Token[]
     */
    public function tokenize(string $template, string $templateName = 'template'): array
    {
        $tokens = [];
        if ($template === '') {
            return $tokens;
        }

        $length = strlen($template);
        $cursor = 0;
        $line = 1;
        $column = 1;

        while ($cursor < $length) {
            $pipeIndex = strpos($template, '|', $cursor);

            if ($pipeIndex === false) {
                $textVal = substr($template, $cursor);
                $tokens[] = new Token(TokenType::TEXT, $textVal, $cursor, $line, $column);
                break;
            }

            if ($pipeIndex > $cursor) {
                $textVal = substr($template, $cursor, $pipeIndex - $cursor);
                $tokens[] = new Token(TokenType::TEXT, $textVal, $cursor, $line, $column);
                // Update line & column for the text skipped
                [$line, $column] = $this->updateLineColumn($textVal, $line, $column);
            }

            // Check for comment |-- ... --|
            if (str_starts_with(substr($template, $pipeIndex), '|--')) {
                $commentEnd = strpos($template, '--|', $pipeIndex + 3);
                if ($commentEnd === false) {
                    throw new TemplateSyntaxException(
                        "Unclosed comment starting at index {$pipeIndex}",
                        $templateName,
                        null,
                        $line,
                        $column,
                        $this->getExcerpt($template, $pipeIndex)
                    );
                }

                $commentVal = substr($template, $pipeIndex + 3, $commentEnd - ($pipeIndex + 3));
                $tokens[] = new Token(TokenType::COMMENT, $commentVal, $pipeIndex, $line, $column);

                $fullComment = substr($template, $pipeIndex, ($commentEnd + 3) - $pipeIndex);
                [$line, $column] = $this->updateLineColumn($fullComment, $line, $column);
                $cursor = $commentEnd + 3;
                continue;
            }

            // Find closing pipe
            $closingPipe = strpos($template, '|', $pipeIndex + 1);
            if ($closingPipe === false) {
                throw new TemplateSyntaxException(
                    "Missing closing pipe '|' for expression starting at index {$pipeIndex}",
                    $templateName,
                    null,
                    $line,
                    $column,
                    $this->getExcerpt($template, $pipeIndex)
                );
            }

            $content = trim(substr($template, $pipeIndex + 1, $closingPipe - ($pipeIndex + 1)));
            $type = $this->classifyToken($content);

            $tokens[] = new Token($type, $content, $pipeIndex, $line, $column);

            $fullPipeStr = substr($template, $pipeIndex, ($closingPipe + 1) - $pipeIndex);
            [$line, $column] = $this->updateLineColumn($fullPipeStr, $line, $column);
            $cursor = $closingPipe + 1;
        }

        return $tokens;
    }

    private function classifyToken(string $content): TokenType
    {
        if (str_starts_with($content, 'if ')) {
            return TokenType::IF;
        }
        if (str_starts_with($content, 'else if ') || str_starts_with($content, 'else-if ')) {
            return TokenType::ELSE_IF;
        }
        if ($content === 'else') {
            return TokenType::ELSE;
        }
        if ($content === '/if') {
            return TokenType::END_IF;
        }
        if (str_starts_with($content, 'each ')) {
            return TokenType::EACH;
        }
        if ($content === '/each') {
            return TokenType::END_EACH;
        }
        if (str_starts_with($content, 'for ')) {
            return TokenType::FOR;
        }
        if ($content === '/for') {
            return TokenType::END_FOR;
        }
        if ($content === 'continue') {
            return TokenType::CONTINUE;
        }
        if ($content === 'break') {
            return TokenType::BREAK;
        }
        if (str_starts_with($content, 'switch ')) {
            return TokenType::SWITCH;
        }
        if (str_starts_with($content, 'case ')) {
            return TokenType::CASE;
        }
        if ($content === 'default') {
            return TokenType::DEFAULT;
        }
        if ($content === 'fallthrough') {
            return TokenType::FALLTHROUGH;
        }
        if ($content === '/switch') {
            return TokenType::END_SWITCH;
        }
        if (str_starts_with($content, 'include ')) {
            return TokenType::INCLUDE;
        }
        if (str_starts_with($content, 'layout ')) {
            return TokenType::LAYOUT;
        }
        if (str_starts_with($content, 'section ')) {
            return TokenType::SECTION;
        }
        if ($content === '/section') {
            return TokenType::END_SECTION;
        }
        if (str_starts_with($content, 'yield ')) {
            return TokenType::YIELD;
        }
        if (str_starts_with($content, 'component ')) {
            return TokenType::COMPONENT;
        }
        if ($content === '/component') {
            return TokenType::END_COMPONENT;
        }
        if (str_starts_with($content, 'slot ')) {
            return TokenType::SLOT;
        }
        if ($content === '/slot') {
            return TokenType::END_SLOT;
        }
        if (str_starts_with($content, 'model ')) {
            return TokenType::MODEL;
        }
        if (str_starts_with($content, 'field ')) {
            return TokenType::FIELD;
        }
        if (str_starts_with($content, 'display ')) {
            return TokenType::DISPLAY;
        }
        if (str_starts_with($content, 'editor ')) {
            return TokenType::EDITOR;
        }
        if (str_starts_with($content, 'macro ')) {
            return TokenType::MACRO;
        }
        if ($content === '/macro') {
            return TokenType::END_MACRO;
        }
        if (str_starts_with($content, 'call ')) {
            return TokenType::CALL;
        }
        if ($content === 'separator') {
            return TokenType::SEPARATOR;
        }
        if ($content === '/separator') {
            return TokenType::END_SEPARATOR;
        }
        if (str_starts_with($content, 'fragment ')) {
            return TokenType::FRAGMENT;
        }
        if ($content === '/fragment') {
            return TokenType::END_FRAGMENT;
        }
        if ($content === 'minify') {
            return TokenType::MINIFY;
        }
        if ($content === '/minify') {
            return TokenType::END_MINIFY;
        }
        if (str_starts_with($content, 'page ')) {
            return TokenType::PAGE;
        }
        if ($content === 'attempt') {
            return TokenType::ATTEMPT;
        }
        if (str_starts_with($content, 'recover')) {
            return TokenType::RECOVER;
        }
        if ($content === '/attempt') {
            return TokenType::END_ATTEMPT;
        }
        if ($content === 'pwa' || str_starts_with($content, 'pwa ')) {
            return TokenType::PWA;
        }
        if ($content === 'htmx' || str_starts_with($content, 'htmx ')) {
            return TokenType::HTMX;
        }
        if (
            str_starts_with($content, 'htmx-get ') ||
            str_starts_with($content, 'htmx-post ') ||
            str_starts_with($content, 'htmx-put ') ||
            str_starts_with($content, 'htmx-delete ') ||
            str_starts_with($content, 'htmx-patch ')
        ) {
            return TokenType::HX_ATTR;
        }
        if ($content === 'alpine' || str_starts_with($content, 'alpine ')) {
            return TokenType::ALPINE;
        }
        if ($content === 'alpine-data' || str_starts_with($content, 'alpine-data ')) {
            return TokenType::STATE;
        }
        if (str_starts_with($content, 'alpine-')) {
            return TokenType::ALPINE_ATTR;
        }

        return TokenType::EXPRESSION;
    }

    private function updateLineColumn(string $text, int $line, int $column): array
    {
        $lines = explode("\n", $text);
        if (count($lines) > 1) {
            $line += count($lines) - 1;
            $column = strlen($lines[count($lines) - 1]) + 1;
        } else {
            $column += strlen($text);
        }
        return [$line, $column];
    }

    private function getExcerpt(string $template, int $position, int $radius = 40): string
    {
        $start = max(0, $position - $radius);
        $length = min(strlen($template) - $start, $radius * 2);
        return substr($template, $start, $length);
    }
}
