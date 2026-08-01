<?php

declare(strict_types=1);

namespace PtePhp\Engine\Expression;

use PtePhp\Engine\Exception\ExpressionSyntaxException;
use PtePhp\Engine\Exception\UnsafeExpressionException;

final class ExpressionParser
{
    /**
     * Parse a PTE expression string into executable PHP code string.
     *
     * @param string $expr
     * @return string Valid PHP expression string
     */
    public function compileToPhp(string $expr): string
    {
        $expr = trim($expr);
        if ($expr === '') {
            return "''";
        }

        // Validate basic expression security (prevent explicit PHP tags, eval, system, shell_exec, etc.)
        $this->assertSafeExpression($expr);

        // Check for filters (separated by top-level pipe '|')
        $pipes = $this->splitTopLevelPipes($expr);
        if (count($pipes) > 1) {
            $baseExpr = array_shift($pipes);
            $compiledCode = $this->compileSingleExpression($baseExpr);

            foreach ($pipes as $filterClause) {
                $compiledCode = $this->compileFilterCall($compiledCode, trim($filterClause));
            }
            return $compiledCode;
        }

        return $this->compileSingleExpression($expr);
    }

    private function compileSingleExpression(string $expr): string
    {
        $expr = trim($expr);
        if ($expr === '') {
            return "''";
        }

        // String literals (check before operators so operators inside strings are not split)
        if ((str_starts_with($expr, '"') && str_ends_with($expr, '"')) || (str_starts_with($expr, "'") && str_ends_with($expr, "'"))) {
            return var_export(substr($expr, 1, -1), true);
        }

        // Boolean & Null literals
        if (strcasecmp($expr, 'true') === 0) {
            return 'true';
        }
        if (strcasecmp($expr, 'false') === 0) {
            return 'false';
        }
        if (strcasecmp($expr, 'null') === 0) {
            return 'null';
        }

        // Numeric literals
        if (is_numeric($expr)) {
            return $expr;
        }

        // Parentheses
        if (str_starts_with($expr, '(') && str_ends_with($expr, ')')) {
            $inner = trim(substr($expr, 1, -1));
            return "(" . $this->compileSingleExpression($inner) . ")";
        }

        // Handle ternary operator cond ? trueVal : falseVal
        $ternaryParts = $this->splitTopLevelTernary($expr);
        if ($ternaryParts !== null) {
            $condPhp = $this->compileSingleExpression($ternaryParts['condition']);
            $truePhp = $this->compileSingleExpression($ternaryParts['true']);
            $falsePhp = $this->compileSingleExpression($ternaryParts['false']);
            return "(({$condPhp}) ? ({$truePhp}) : ({$falsePhp}))";
        }

        // Handle null coalescing operator ??
        if (str_contains($expr, '??')) {
            $parts = explode('??', $expr, 2);
            $left = $this->compileSingleExpression(trim($parts[0]));
            $right = $this->compileSingleExpression(trim($parts[1]));
            return "(({$left}) ?? ({$right}))";
        }

        // Handle binary operators (&&, ||, and, or, ==, !=, ===, !==, <=, >=, <, >, +, -, *, /, %)
        $operatorMatch = $this->splitTopLevelOperator($expr);
        if ($operatorMatch !== null) {
            $leftPhp = $this->compileSingleExpression($operatorMatch['left']);
            $rightPhp = $this->compileSingleExpression($operatorMatch['right']);
            $op = $operatorMatch['op'];
            return "(({$leftPhp}) {$op} ({$rightPhp}))";
        }

        // Handle unary operator ! / not
        if (str_starts_with($expr, '!') || str_starts_with($expr, 'not ')) {
            $sub = str_starts_with($expr, '!') ? trim(substr($expr, 1)) : trim(substr($expr, 4));
            $subPhp = $this->compileSingleExpression($sub);
            return "(!({$subPhp}))";
        }

        // Array literal [a, b, c]
        if (str_starts_with($expr, '[') && str_ends_with($expr, ']')) {
            $elements = $this->splitTopLevelCommas(substr($expr, 1, -1));
            $compiledElements = array_map(fn($el) => $this->compileSingleExpression(trim($el)), array_filter($elements, fn($e) => trim($e) !== ''));
            return '[' . implode(', ', $compiledElements) . ']';
        }

        // Map literal {"a": 1, "b": 2}
        if (str_starts_with($expr, '{') && str_ends_with($expr, '}')) {
            $pairs = $this->splitTopLevelCommas(substr($expr, 1, -1));
            $compiledPairs = [];
            foreach ($pairs as $pair) {
                if (trim($pair) === '') continue;
                $kv = explode(':', $pair, 2);
                if (count($kv) === 2) {
                    $k = $this->compileSingleExpression(trim($kv[0]));
                    $v = $this->compileSingleExpression(trim($kv[1]));
                    $compiledPairs[] = "{$k} => {$v}";
                }
            }
            return '[' . implode(', ', $compiledPairs) . ']';
        }

        // Function call: funcName(arg1, arg2)
        if (preg_match('/^([a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*)\s*\((.*)\)$/s', $expr, $matches)) {
            $funcName = $matches[1];
            $argsRaw = $matches[2];
            $args = array_map(fn($a) => $this->compileSingleExpression(trim($a)), array_filter($this->splitTopLevelCommas($argsRaw), fn($a) => trim($a) !== ''));
            $argsStr = implode(', ', $args);
            return "\\PtePhp\\Engine\\Runtime\\RenderContext::callFunction('{$funcName}', [{$argsStr}], \$context)";
        }

        // Variable & Property Navigation (e.g. user.name, user?.name, user.address.city, item[0])
        return $this->compileVariableNavigation($expr);
    }

    private function compileVariableNavigation(string $expr): string
    {
        // Handle dots / null-safe dots / array brackets
        // e.g. user.name or user?.name or users[i].name
        $tokens = $this->tokenizePath($expr);
        if (empty($tokens)) {
            return "''";
        }

        $baseVar = array_shift($tokens);
        $code = "\$context['" . addslashes($baseVar['name']) . "'] ?? null";

        foreach ($tokens as $t) {
            $prop = var_export($t['name'], true);
            if ($t['is_null_safe']) {
                $code = "(\\PtePhp\\Engine\\Expression\\PropertyReader::read({$code}, {$prop}))";
            } else {
                $code = "(\\PtePhp\\Engine\\Expression\\PropertyReader::read({$code}, {$prop}))";
            }
        }

        return $code;
    }

    private function tokenizePath(string $expr): array
    {
        $result = [];
        $length = strlen($expr);
        $i = 0;
        $buf = '';
        $isNullSafe = false;

        while ($i < $length) {
            $char = $expr[$i];

            if ($char === '?' && $i + 1 < $length && $expr[$i + 1] === '.') {
                if ($buf !== '') {
                    $result[] = ['name' => $buf, 'is_null_safe' => $isNullSafe];
                    $buf = '';
                }
                $isNullSafe = true;
                $i += 2;
                continue;
            }

            if ($char === '.') {
                if ($buf !== '') {
                    $result[] = ['name' => $buf, 'is_null_safe' => $isNullSafe];
                    $buf = '';
                }
                $isNullSafe = false;
                $i++;
                continue;
            }

            if ($char === '[') {
                if ($buf !== '') {
                    $result[] = ['name' => $buf, 'is_null_safe' => $isNullSafe];
                    $buf = '';
                }
                $closeIdx = strpos($expr, ']', $i);
                if ($closeIdx !== false) {
                    $keyInside = trim(substr($expr, $i + 1, $closeIdx - ($i + 1)));
                    if ((str_starts_with($keyInside, '"') && str_ends_with($keyInside, '"')) || (str_starts_with($keyInside, "'") && str_ends_with($keyInside, "'"))) {
                        $keyInside = substr($keyInside, 1, -1);
                    }
                    $result[] = ['name' => $keyInside, 'is_null_safe' => false];
                    $i = $closeIdx + 1;
                    continue;
                }
            }

            $buf .= $char;
            $i++;
        }

        if ($buf !== '') {
            $result[] = ['name' => $buf, 'is_null_safe' => $isNullSafe];
        }

        return $result;
    }

    private function compileFilterCall(string $valueCode, string $filterClause): string
    {
        // e.g. filterName: arg1, arg2
        $parts = explode(':', $filterClause, 2);
        $filterName = trim($parts[0]);
        $argsCode = '[]';

        if (count($parts) === 2 && trim($parts[1]) !== '') {
            $argExprs = array_map(fn($a) => $this->compileSingleExpression(trim($a)), $this->splitTopLevelCommas($parts[1]));
            $argsCode = '[' . implode(', ', $argExprs) . ']';
        }

        return "\\PtePhp\\Engine\\Runtime\\RenderContext::applyFilter('{$filterName}', {$valueCode}, {$argsCode}, \$context)";
    }

    private function splitTopLevelPipes(string $expr): array
    {
        $parts = [];
        $length = strlen($expr);
        $depth = 0;
        $inString = false;
        $stringChar = '';
        $buf = '';

        for ($i = 0; $i < $length; $i++) {
            $c = $expr[$i];

            if (($c === '"' || $c === "'")) {
                if (!$inString) {
                    $inString = true;
                    $stringChar = $c;
                } elseif ($stringChar === $c) {
                    $inString = false;
                }
            }

            if (!$inString) {
                if ($c === '(' || $c === '[' || $c === '{') {
                    $depth++;
                } elseif ($c === ')' || $c === ']' || $c === '}') {
                    $depth--;
                } elseif ($c === '|' && $depth === 0) {
                    $parts[] = trim($buf);
                    $buf = '';
                    continue;
                }
            }

            $buf .= $c;
        }

        if (trim($buf) !== '') {
            $parts[] = trim($buf);
        }

        return $parts;
    }

    private function splitTopLevelCommas(string $expr): array
    {
        $parts = [];
        $length = strlen($expr);
        $depth = 0;
        $inString = false;
        $stringChar = '';
        $buf = '';

        for ($i = 0; $i < $length; $i++) {
            $c = $expr[$i];

            if (($c === '"' || $c === "'")) {
                if (!$inString) {
                    $inString = true;
                    $stringChar = $c;
                } elseif ($stringChar === $c) {
                    $inString = false;
                }
            }

            if (!$inString) {
                if ($c === '(' || $c === '[' || $c === '{') {
                    $depth++;
                } elseif ($c === ')' || $c === ']' || $c === '}') {
                    $depth--;
                } elseif ($c === ',' && $depth === 0) {
                    $parts[] = trim($buf);
                    $buf = '';
                    continue;
                }
            }

            $buf .= $c;
        }

        if (trim($buf) !== '') {
            $parts[] = trim($buf);
        }

        return $parts;
    }

    private function splitTopLevelTernary(string $expr): ?array
    {
        $length = strlen($expr);
        $depth = 0;
        $inString = false;
        $stringChar = '';
        $qIdx = -1;
        $cIdx = -1;

        for ($i = 0; $i < $length; $i++) {
            $c = $expr[$i];

            if (($c === '"' || $c === "'")) {
                if (!$inString) {
                    $inString = true;
                    $stringChar = $c;
                } elseif ($stringChar === $c) {
                    $inString = false;
                }
            }

            if (!$inString) {
                if ($c === '(' || $c === '[' || $c === '{') {
                    $depth++;
                } elseif ($c === ')' || $c === ']' || $c === '}') {
                    $depth--;
                } elseif ($c === '?' && $depth === 0 && $qIdx === -1 && ($i + 1 < $length && $expr[$i + 1] !== '?') && ($i > 0 && $expr[$i - 1] !== '?')) {
                    $qIdx = $i;
                } elseif ($c === ':' && $depth === 0 && $qIdx !== -1 && $cIdx === -1) {
                    $cIdx = $i;
                }
            }
        }

        if ($qIdx !== -1 && $cIdx !== -1 && $cIdx > $qIdx) {
            return [
                'condition' => substr($expr, 0, $qIdx),
                'true' => substr($expr, $qIdx + 1, $cIdx - ($qIdx + 1)),
                'false' => substr($expr, $cIdx + 1),
            ];
        }

        return null;
    }

    private function splitTopLevelOperator(string $expr): ?array
    {
        $operators = ['==', '!=', '===', '!==', '<=', '>=', '<', '>', '&&', '||', ' and ', ' or ', '+', '-', '*', '/', '%'];
        $length = strlen($expr);
        $depth = 0;
        $inString = false;
        $stringChar = '';

        foreach ($operators as $op) {
            for ($i = 0; $i < $length; $i++) {
                $c = $expr[$i];

                if (($c === '"' || $c === "'")) {
                    if (!$inString) {
                        $inString = true;
                        $stringChar = $c;
                    } elseif ($stringChar === $c) {
                        $inString = false;
                    }
                }

                if (!$inString) {
                    if ($c === '(' || $c === '[' || $c === '{') {
                        $depth++;
                    } elseif ($c === ')' || $c === ']' || $c === '}') {
                        $depth--;
                    } elseif ($depth === 0) {
                        $opLen = strlen($op);
                        if (substr($expr, $i, $opLen) === $op) {
                            $normOp = match (trim($op)) {
                                'and' => '&&',
                                'or' => '||',
                                default => trim($op),
                            };
                            return [
                                'left' => substr($expr, 0, $i),
                                'op' => $normOp,
                                'right' => substr($expr, $i + $opLen),
                            ];
                        }
                    }
                }
            }
        }

        return null;
    }

    private function assertSafeExpression(string $expr): void
    {
        $forbiddenKeywords = ['eval', 'system', 'exec', 'shell_exec', 'passthru', 'popen', 'proc_open', '<?php', '<?', '?>'];
        $lower = strtolower($expr);

        foreach ($forbiddenKeywords as $kw) {
            if (str_contains($lower, $kw)) {
                throw new UnsafeExpressionException("Forbidden operation or keyword '{$kw}' detected in template expression.", $expr);
            }
        }
    }
}
