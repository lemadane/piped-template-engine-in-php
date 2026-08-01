<?php

declare(strict_types=1);

namespace PtePhp\Engine\Parser;

use PtePhp\Engine\AST\AlpineAttrNode;
use PtePhp\Engine\AST\AlpineNode;
use PtePhp\Engine\AST\ASTNode;
use PtePhp\Engine\AST\AttemptNode;
use PtePhp\Engine\AST\BlockNode;
use PtePhp\Engine\AST\BreakNode;
use PtePhp\Engine\AST\CallMacroNode;
use PtePhp\Engine\AST\ComponentNode;
use PtePhp\Engine\AST\ContinueNode;
use PtePhp\Engine\AST\DisplayNode;
use PtePhp\Engine\AST\EachNode;
use PtePhp\Engine\AST\EditorNode;
use PtePhp\Engine\AST\ExpressionNode;
use PtePhp\Engine\AST\FieldNode;
use PtePhp\Engine\AST\ForNode;
use PtePhp\Engine\AST\FragmentNode;
use PtePhp\Engine\AST\HTMXNode;
use PtePhp\Engine\AST\HXAttrNode;
use PtePhp\Engine\AST\IfNode;
use PtePhp\Engine\AST\IncludeNode;
use PtePhp\Engine\AST\LayoutNode;
use PtePhp\Engine\AST\MacroNode;
use PtePhp\Engine\AST\MinifyNode;
use PtePhp\Engine\AST\ModelNode;
use PtePhp\Engine\AST\PWANode;
use PtePhp\Engine\AST\SectionNode;
use PtePhp\Engine\AST\SeparatorNode;
use PtePhp\Engine\AST\SlotNode;
use PtePhp\Engine\AST\StateNode;
use PtePhp\Engine\AST\SwitchNode;
use PtePhp\Engine\AST\TextNode;
use PtePhp\Engine\AST\YieldNode;
use PtePhp\Engine\Exception\TemplateSyntaxException;
use PtePhp\Engine\Lexer\Token;
use PtePhp\Engine\Lexer\TokenType;

final class Parser
{
    private int $loopDepth = 0;
    private int $eachDepth = 0;
    private array $pageMetadata = [];

    /**
     * Parse tokens into a AST BlockNode root and extract page metadata.
     *
     * @param Token[] $tokens
     * @param string $templateName
     * @return array{root: BlockNode, metadata: array<string, mixed>}
     */
    public function parse(array $tokens, string $templateName = 'template'): array
    {
        $this->loopDepth = 0;
        $this->eachDepth = 0;
        $this->pageMetadata = [];

        $cursor = new Cursor($tokens);
        $root = $this->parseBlock($cursor, null, $templateName);

        if ($cursor->hasNext()) {
            $t = $cursor->peek();
            throw match ($t->type) {
                TokenType::ELSE => new TemplateSyntaxException("Unexpected |else| without matching block", $templateName, null, $t->line, $t->column),
                TokenType::END_IF => new TemplateSyntaxException("Unexpected |/if| without matching |if|", $templateName, null, $t->line, $t->column),
                TokenType::END_EACH => new TemplateSyntaxException("Unexpected |/each| without matching |each|", $templateName, null, $t->line, $t->column),
                TokenType::END_FOR => new TemplateSyntaxException("Unexpected |/for| without matching |for|", $templateName, null, $t->line, $t->column),
                default => new TemplateSyntaxException("Unexpected token '{$t->value}'", $templateName, null, $t->line, $t->column),
            };
        }

        return [
            'root' => $root,
            'metadata' => $this->pageMetadata,
        ];
    }

    private function parseBlock(Cursor $cursor, ?TokenType $stopToken, string $templateName): BlockNode
    {
        $nodes = [];

        while ($cursor->hasNext()) {
            $token = $cursor->peek();

            if ($stopToken !== null && (
                $token->type === $stopToken ||
                ($stopToken === TokenType::SLOT && $token->type === TokenType::END_COMPONENT) ||
                ($stopToken === TokenType::CASE && ($token->type === TokenType::CASE || $token->type === TokenType::DEFAULT || $token->type === TokenType::FALLTHROUGH || $token->type === TokenType::END_SWITCH))
            )) {
                break;
            }

            if ($token->type === TokenType::ELSE || $token->type === TokenType::ELSE_IF || $token->type === TokenType::RECOVER) {
                break;
            }

            $cursor->next();

            switch ($token->type) {
                case TokenType::TEXT:
                    $nodes[] = new TextNode($token->value);
                    break;

                case TokenType::COMMENT:
                    // Ignore comments
                    break;

                case TokenType::EXPRESSION:
                    $nodes[] = new ExpressionNode($token->value);
                    break;

                case TokenType::IF:
                    $nodes[] = $this->parseIf($token, $cursor, $templateName);
                    break;

                case TokenType::EACH:
                    $nodes[] = $this->parseEach($token, $cursor, $templateName);
                    break;

                case TokenType::FOR:
                    $nodes[] = $this->parseFor($token, $cursor, $templateName);
                    break;

                case TokenType::BREAK:
                    if ($this->loopDepth === 0) {
                        throw new TemplateSyntaxException("|break| directive is only allowed inside a loop.", $templateName, null, $token->line, $token->column);
                    }
                    $nodes[] = new BreakNode();
                    break;

                case TokenType::CONTINUE:
                    if ($this->loopDepth === 0) {
                        throw new TemplateSyntaxException("|continue| directive is only allowed inside a loop.", $templateName, null, $token->line, $token->column);
                    }
                    $nodes[] = new ContinueNode();
                    break;

                case TokenType::SWITCH:
                    $nodes[] = $this->parseSwitch($token, $cursor, $templateName);
                    break;

                case TokenType::LAYOUT:
                    $nodes[] = $this->parseLayout($token);
                    break;

                case TokenType::SECTION:
                    $nodes[] = $this->parseSection($token, $cursor, $templateName);
                    break;

                case TokenType::YIELD:
                    $nodes[] = $this->parseYield($token);
                    break;

                case TokenType::INCLUDE:
                    $nodes[] = $this->parseInclude($token);
                    break;

                case TokenType::COMPONENT:
                    $nodes[] = $this->parseComponent($token, $cursor, $templateName);
                    break;

                case TokenType::MACRO:
                    $nodes[] = $this->parseMacro($token, $cursor, $templateName);
                    break;

                case TokenType::CALL:
                    $nodes[] = $this->parseCallMacro($token);
                    break;

                case TokenType::SEPARATOR:
                    if ($this->eachDepth === 0) {
                        throw new TemplateSyntaxException("|separator| is only allowed directly inside an |each| loop.", $templateName, null, $token->line, $token->column);
                    }
                    $sepBody = $this->parseBlock($cursor, TokenType::END_SEPARATOR, $templateName);
                    if ($cursor->hasNext() && $cursor->peek()->type === TokenType::END_SEPARATOR) {
                        $cursor->next();
                    }
                    $nodes[] = new SeparatorNode($sepBody);
                    break;

                case TokenType::FRAGMENT:
                    $nodes[] = $this->parseFragment($token, $cursor, $templateName);
                    break;

                case TokenType::MINIFY:
                    $nodes[] = $this->parseMinify($cursor, $templateName);
                    break;

                case TokenType::PAGE:
                    $this->parsePageMetadata($token);
                    break;

                case TokenType::ATTEMPT:
                    $nodes[] = $this->parseAttempt($cursor, $templateName);
                    break;

                case TokenType::MODEL:
                    $nodes[] = new ModelNode(trim(substr($token->value, 5)));
                    break;

                case TokenType::FIELD:
                    $nodes[] = new FieldNode(trim(substr($token->value, 5)));
                    break;

                case TokenType::DISPLAY:
                    $nodes[] = new DisplayNode(trim(substr($token->value, 7)));
                    break;

                case TokenType::EDITOR:
                    $nodes[] = new EditorNode(trim(substr($token->value, 6)));
                    break;

                case TokenType::PWA:
                    $nodes[] = $this->parsePWA($token);
                    break;

                case TokenType::HTMX:
                    $nodes[] = $this->parseHTMX($token);
                    break;

                case TokenType::HX_ATTR:
                    $nodes[] = $this->parseHXAttr($token);
                    break;

                case TokenType::ALPINE:
                    $nodes[] = $this->parseAlpine($token);
                    break;

                case TokenType::STATE:
                    $nodes[] = $this->parseState($token);
                    break;

                case TokenType::SLOT:
                    $nodes[] = $this->parseSlot($token, $cursor, $templateName);
                    break;

                case TokenType::ALPINE_ATTR:
                    $nodes[] = $this->parseAlpineAttr($token);
                    break;

                default:
                    $nodes[] = new ExpressionNode($token->value);
                    break;
            }
        }

        return new BlockNode($nodes);
    }

    private function parseSlot(Token $slotToken, Cursor $cursor, string $templateName): SlotNode
    {
        $name = trim(substr($slotToken->value, 5));
        if ((str_starts_with($name, '"') && str_ends_with($name, '"')) || (str_starts_with($name, "'") && str_ends_with($name, "'"))) {
            $name = substr($name, 1, -1);
        }
        $defaultBody = $this->parseBlock($cursor, TokenType::END_SLOT, $templateName);
        if ($cursor->hasNext() && $cursor->peek()->type === TokenType::END_SLOT) {
            $cursor->next();
        }
        return new SlotNode($name, $defaultBody);
    }

    private function parseIf(Token $ifToken, Cursor $cursor, string $templateName): IfNode
    {
        $condition = trim(substr($ifToken->value, 3));
        $thenBlock = $this->parseBlock($cursor, TokenType::END_IF, $templateName);

        $elseIfBranches = [];
        $elseBlock = null;

        while ($cursor->hasNext() && $cursor->peek()->type !== TokenType::END_IF) {
            $current = $cursor->peek();
            if ($current->type === TokenType::ELSE_IF) {
                $cursor->next();
                $elseIfCondition = str_starts_with($current->value, 'else-if ')
                    ? trim(substr($current->value, 8))
                    : trim(substr($current->value, 7));
                $elseIfBody = $this->parseBlock($cursor, TokenType::END_IF, $templateName);
                $elseIfBranches[] = ['condition' => $elseIfCondition, 'body' => $elseIfBody];
            } elseif ($current->type === TokenType::ELSE) {
                $cursor->next();
                $elseBlock = $this->parseBlock($cursor, TokenType::END_IF, $templateName);
                break;
            } else {
                break;
            }
        }

        if ($cursor->hasNext() && $cursor->peek()->type === TokenType::END_IF) {
            $cursor->next();
        } else {
            throw new TemplateSyntaxException("Missing closing |/if| for |if {$condition}|.", $templateName, null, $ifToken->line, $ifToken->column);
        }

        return new IfNode($condition, $thenBlock, $elseIfBranches, $elseBlock);
    }

    private function parseEach(Token $eachToken, Cursor $cursor, string $templateName): EachNode
    {
        $this->eachDepth++;
        $this->loopDepth++;
        try {
            $statement = trim(substr($eachToken->value, 5));
            $itemName = '';
            $keyName = null;
            $collectionExpr = '';

            if (str_contains($statement, ' in ')) {
                // Java syntax: |each item in items|
                $inPos = strpos($statement, ' in ');
                $itemName = trim(substr($statement, 0, $inPos));
                $collectionExpr = trim(substr($statement, $inPos + 4));
            } elseif (str_contains($statement, ' as ')) {
                // PHP standard syntax: |each items as item| or |each items as key, item|
                $asPos = strpos($statement, ' as ');
                $collectionExpr = trim(substr($statement, 0, $asPos));
                $varPart = trim(substr($statement, $asPos + 4));
                if (str_contains($varPart, ',')) {
                    [$keyName, $itemName] = array_map('trim', explode(',', $varPart, 2));
                } else {
                    $itemName = $varPart;
                }
            } else {
                throw new TemplateSyntaxException("Invalid each statement format. Expected '|each item in items|' or '|each items as item|'", $templateName, null, $eachToken->line, $eachToken->column);
            }

            $bodyBlock = $this->parseBlock($cursor, TokenType::END_EACH, $templateName);
            $elseBlock = null;

            if ($cursor->hasNext() && $cursor->peek()->type === TokenType::ELSE) {
                $cursor->next();
                $elseBlock = $this->parseBlock($cursor, TokenType::END_EACH, $templateName);
            }

            if ($cursor->hasNext() && $cursor->peek()->type === TokenType::END_EACH) {
                $cursor->next();
            } else {
                throw new TemplateSyntaxException("Missing closing |/each|.", $templateName, null, $eachToken->line, $eachToken->column);
            }

            // Extract separator node if present inside body children
            $separatorNode = null;
            $bodyChildren = [];
            foreach ($bodyBlock->getChildren() as $child) {
                if ($child instanceof SeparatorNode) {
                    $separatorNode = $child;
                } else {
                    $bodyChildren[] = $child;
                }
            }

            return new EachNode(
                $itemName,
                $keyName,
                $collectionExpr,
                new BlockNode($bodyChildren),
                $elseBlock,
                $separatorNode
            );
        } finally {
            $this->eachDepth--;
            $this->loopDepth--;
        }
    }

    private function parseFor(Token $forToken, Cursor $cursor, string $templateName): ForNode
    {
        $this->loopDepth++;
        try {
            $statement = trim(substr($forToken->value, 4));
            $fromPos = strpos($statement, ' from ');
            if ($fromPos === false) {
                throw new TemplateSyntaxException("Invalid for statement format. Missing 'from' keyword.", $templateName, null, $forToken->line, $forToken->column);
            }

            $varName = trim(substr($statement, 0, $fromPos));
            $fromRemainder = trim(substr($statement, $fromPos + 6));
            $toPos = strpos($fromRemainder, ' to ');
            if ($toPos === false) {
                throw new TemplateSyntaxException("Invalid for statement format. Missing 'to' keyword.", $templateName, null, $forToken->line, $forToken->column);
            }

            $startExpr = trim(substr($fromRemainder, 0, $toPos));
            $toRemainder = trim(substr($fromRemainder, $toPos + 4));

            $stepExpr = null;
            $stepPos = strpos($toRemainder, ' step ');
            if ($stepPos !== false) {
                $endExpr = trim(substr($toRemainder, 0, $stepPos));
                $stepExpr = trim(substr($toRemainder, $stepPos + 6));
            } else {
                $endExpr = trim($toRemainder);
            }

            $bodyBlock = $this->parseBlock($cursor, TokenType::END_FOR, $templateName);
            $elseBlock = null;

            if ($cursor->hasNext() && $cursor->peek()->type === TokenType::ELSE) {
                $cursor->next();
                $elseBlock = $this->parseBlock($cursor, TokenType::END_FOR, $templateName);
            }

            if ($cursor->hasNext() && $cursor->peek()->type === TokenType::END_FOR) {
                $cursor->next();
            } else {
                throw new TemplateSyntaxException("Missing closing |/for|.", $templateName, null, $forToken->line, $forToken->column);
            }

            return new ForNode($varName, $startExpr, $endExpr, $stepExpr, $bodyBlock, $elseBlock);
        } finally {
            $this->loopDepth--;
        }
    }

    private function parseSwitch(Token $switchToken, Cursor $cursor, string $templateName): SwitchNode
    {
        $this->loopDepth++;
        try {
            $expression = trim(substr($switchToken->value, 7));
            $cases = [];
            $defaultBlock = null;

            while ($cursor->hasNext() && $cursor->peek()->type !== TokenType::END_SWITCH) {
                $token = $cursor->peek();

                if ($token->type === TokenType::CASE) {
                    $cursor->next();
                    $caseVal = trim(substr($token->value, 5));
                    $caseBody = $this->parseBlock($cursor, TokenType::CASE, $templateName);
                    $fallthrough = false;

                    // Check if last node was FALLTHROUGH
                    if ($cursor->hasNext() && $cursor->peek()->type === TokenType::FALLTHROUGH) {
                        $fallthrough = true;
                        $cursor->next();
                    }

                    $cases[] = ['value' => $caseVal, 'body' => $caseBody, 'fallthrough' => $fallthrough];
                } elseif ($token->type === TokenType::DEFAULT) {
                    $cursor->next();
                    $defaultBlock = $this->parseBlock($cursor, TokenType::END_SWITCH, $templateName);
                } else {
                    break;
                }
            }

            if ($cursor->hasNext() && $cursor->peek()->type === TokenType::END_SWITCH) {
                $cursor->next();
            } else {
                throw new TemplateSyntaxException("Missing closing |/switch|.", $templateName, null, $switchToken->line, $switchToken->column);
            }

            return new SwitchNode($expression, $cases, $defaultBlock);
        } finally {
            $this->loopDepth--;
        }
    }

    private function parseLayout(Token $token): LayoutNode
    {
        $val = trim(substr($token->value, 7));
        $withPos = strpos($val, ' with ');
        $layoutName = $val;
        $dataExpr = null;

        if ($withPos !== false) {
            $layoutName = trim(substr($val, 0, $withPos));
            $dataExpr = trim(substr($val, $withPos + 6));
        }

        if ((str_starts_with($layoutName, '"') && str_ends_with($layoutName, '"')) || (str_starts_with($layoutName, "'") && str_ends_with($layoutName, "'"))) {
            $layoutName = substr($layoutName, 1, -1);
        }

        return new LayoutNode($layoutName, $dataExpr);
    }

    private function parseSection(Token $sectionToken, Cursor $cursor, string $templateName): SectionNode
    {
        $name = trim(substr($sectionToken->value, 8));
        if ((str_starts_with($name, '"') && str_ends_with($name, '"')) || (str_starts_with($name, "'") && str_ends_with($name, "'"))) {
            $name = substr($name, 1, -1);
        }
        $body = $this->parseBlock($cursor, TokenType::END_SECTION, $templateName);
        if ($cursor->hasNext() && $cursor->peek()->type === TokenType::END_SECTION) {
            $cursor->next();
        } else {
            throw new TemplateSyntaxException("Missing closing |/section|.", $templateName, null, $sectionToken->line, $sectionToken->column);
        }
        return new SectionNode($name, $body);
    }

    private function parseYield(Token $token): YieldNode
    {
        $val = trim(substr($token->value, 6));
        $parts = explode(' ', $val, 2);
        $name = trim($parts[0]);
        if ((str_starts_with($name, '"') && str_ends_with($name, '"')) || (str_starts_with($name, "'") && str_ends_with($name, "'"))) {
            $name = substr($name, 1, -1);
        }
        $defaultContent = isset($parts[1]) ? trim($parts[1]) : null;
        if ($defaultContent !== null && ((str_starts_with($defaultContent, '"') && str_ends_with($defaultContent, '"')) || (str_starts_with($defaultContent, "'") && str_ends_with($defaultContent, "'")))) {
            $defaultContent = substr($defaultContent, 1, -1);
        }
        return new YieldNode($name, $defaultContent);
    }

    private function parseInclude(Token $token): IncludeNode
    {
        $val = trim(substr($token->value, 8));
        $withPos = strpos($val, ' with ');
        $tplName = $val;
        $dataExpr = null;

        if ($withPos !== false) {
            $tplName = trim(substr($val, 0, $withPos));
            $dataExpr = trim(substr($val, $withPos + 6));
        }

        if ((str_starts_with($tplName, '"') && str_ends_with($tplName, '"')) || (str_starts_with($tplName, "'") && str_ends_with($tplName, "'"))) {
            $tplName = substr($tplName, 1, -1);
        }

        return new IncludeNode($tplName, $dataExpr);
    }

    private function parseComponent(Token $componentToken, Cursor $cursor, string $templateName): ComponentNode
    {
        $val = trim(substr($componentToken->value, 10));
        $withPos = strpos($val, ' with ');
        $componentName = $val;
        $propsExpr = null;

        if ($withPos !== false) {
            $componentName = trim(substr($val, 0, $withPos));
            $propsExpr = trim(substr($val, $withPos + 6));
        }

        if ((str_starts_with($componentName, '"') && str_ends_with($componentName, '"')) || (str_starts_with($componentName, "'") && str_ends_with($componentName, "'"))) {
            $componentName = substr($componentName, 1, -1);
        }

        $defaultSlotChildren = [];
        $namedSlots = [];

        while ($cursor->hasNext() && $cursor->peek()->type !== TokenType::END_COMPONENT) {
            $token = $cursor->peek();
            if ($token->type === TokenType::SLOT) {
                $cursor->next();
                $slotName = trim(substr($token->value, 5));
                if ((str_starts_with($slotName, '"') && str_ends_with($slotName, '"')) || (str_starts_with($slotName, "'") && str_ends_with($slotName, "'"))) {
                    $slotName = substr($slotName, 1, -1);
                }
                $slotBody = $this->parseBlock($cursor, TokenType::END_SLOT, $templateName);
                if ($cursor->hasNext() && $cursor->peek()->type === TokenType::END_SLOT) {
                    $cursor->next();
                }
                $namedSlots[$slotName] = $slotBody;
            } else {
                $defaultSlotChildren[] = $this->parseBlock($cursor, TokenType::SLOT, $templateName);
            }
        }

        if ($cursor->hasNext() && $cursor->peek()->type === TokenType::END_COMPONENT) {
            $cursor->next();
        } else {
            throw new TemplateSyntaxException("Missing closing |/component|.", $templateName, null, $componentToken->line, $componentToken->column);
        }

        $allDefaultNodes = [];
        foreach ($defaultSlotChildren as $blk) {
            foreach ($blk->getChildren() as $c) {
                $allDefaultNodes[] = $c;
            }
        }

        return new ComponentNode($componentName, $propsExpr, new BlockNode($allDefaultNodes), $namedSlots);
    }

    private function parseMacro(Token $macroToken, Cursor $cursor, string $templateName): MacroNode
    {
        $val = trim(substr($macroToken->value, 6));
        $openParen = strpos($val, '(');
        $closeParen = strpos($val, ')');

        $name = $val;
        $params = [];

        if ($openParen !== false && $closeParen !== false && $closeParen > $openParen) {
            $name = trim(substr($val, 0, $openParen));
            $paramsStr = trim(substr($val, $openParen + 1, $closeParen - ($openParen + 1)));
            if ($paramsStr !== '') {
                $params = array_map('trim', explode(',', $paramsStr));
            }
        }

        $body = $this->parseBlock($cursor, TokenType::END_MACRO, $templateName);
        if ($cursor->hasNext() && $cursor->peek()->type === TokenType::END_MACRO) {
            $cursor->next();
        } else {
            throw new TemplateSyntaxException("Missing closing |/macro|.", $templateName, null, $macroToken->line, $macroToken->column);
        }

        return new MacroNode($name, $params, $body);
    }

    private function parseCallMacro(Token $callToken): CallMacroNode
    {
        $val = trim(substr($callToken->value, 5));
        $openParen = strpos($val, '(');
        $closeParen = strrpos($val, ')');

        $name = $val;
        $args = [];

        if ($openParen !== false && $closeParen !== false && $closeParen > $openParen) {
            $name = trim(substr($val, 0, $openParen));
            $argsStr = trim(substr($val, $openParen + 1, $closeParen - ($openParen + 1)));
            if ($argsStr !== '') {
                $args = array_map('trim', explode(',', $argsStr));
            }
        }

        return new CallMacroNode($name, $args);
    }

    private function parseFragment(Token $fragmentToken, Cursor $cursor, string $templateName): FragmentNode
    {
        $name = trim(substr($fragmentToken->value, 9));
        if ((str_starts_with($name, '"') && str_ends_with($name, '"')) || (str_starts_with($name, "'") && str_ends_with($name, "'"))) {
            $name = substr($name, 1, -1);
        }

        $body = $this->parseBlock($cursor, TokenType::END_FRAGMENT, $templateName);
        if ($cursor->hasNext() && $cursor->peek()->type === TokenType::END_FRAGMENT) {
            $cursor->next();
        } else {
            throw new TemplateSyntaxException("Missing closing |/fragment|.", $templateName, null, $fragmentToken->line, $fragmentToken->column);
        }

        return new FragmentNode($name, $body);
    }

    private function parseMinify(Cursor $cursor, string $templateName): MinifyNode
    {
        $body = $this->parseBlock($cursor, TokenType::END_MINIFY, $templateName);
        if ($cursor->hasNext() && $cursor->peek()->type === TokenType::END_MINIFY) {
            $cursor->next();
        } else {
            throw new TemplateSyntaxException("Missing closing |/minify|.", $templateName, null);
        }

        return new MinifyNode($body);
    }

    private function parseAttempt(Cursor $cursor, string $templateName): AttemptNode
    {
        $tryBlock = $this->parseBlock($cursor, TokenType::RECOVER, $templateName);

        if (!$cursor->hasNext() || $cursor->peek()->type !== TokenType::RECOVER) {
            throw new TemplateSyntaxException("Missing matching |recover| block inside |attempt|.", $templateName, null);
        }

        $recoverToken = $cursor->next();
        $errorVarName = null;
        $val = trim(substr($recoverToken->value, 7));
        if (str_starts_with($val, 'as ')) {
            $errorVarName = trim(substr($val, 3));
        }

        $recoverBlock = $this->parseBlock($cursor, TokenType::END_ATTEMPT, $templateName);
        if ($cursor->hasNext() && $cursor->peek()->type === TokenType::END_ATTEMPT) {
            $cursor->next();
        } else {
            throw new TemplateSyntaxException("Missing closing |/attempt|.", $templateName, null);
        }

        return new AttemptNode($tryBlock, $recoverBlock, $errorVarName);
    }

    private function parsePageMetadata(Token $token): void
    {
        $val = trim(substr($token->value, 5));
        $eqIndex = strpos($val, '=');
        if ($eqIndex !== false) {
            $key = trim(substr($val, 0, $eqIndex));
            $valueStr = trim(substr($val, $eqIndex + 1));
            $this->pageMetadata[$key] = $this->parseMetadataValue($valueStr);
        }
    }

    private function parseMetadataValue(string $str): mixed
    {
        if ((str_starts_with($str, '"') && str_ends_with($str, '"')) || (str_starts_with($str, "'") && str_ends_with($str, "'"))) {
            return substr($str, 1, -1);
        }
        if (strcasecmp($str, 'true') === 0) {
            return true;
        }
        if (strcasecmp($str, 'false') === 0) {
            return false;
        }
        if (str_starts_with($str, '[') && str_ends_with($str, ']')) {
            $inner = trim(substr($str, 1, -1));
            if ($inner === '') {
                return [];
            }
            $items = [];
            foreach (explode(',', $inner) as $item) {
                $trimmed = trim($item);
                if ((str_starts_with($trimmed, '"') && str_ends_with($trimmed, '"')) || (str_starts_with($trimmed, "'") && str_ends_with($trimmed, "'"))) {
                    $trimmed = substr($trimmed, 1, -1);
                }
                $items[] = $trimmed;
            }
            return $items;
        }
        if (is_numeric($str)) {
            return str_contains($str, '.') ? (float)$str : (int)$str;
        }
        return $str;
    }

    private function parsePWA(Token $token): PWANode
    {
        $val = trim($token->value);
        if (str_starts_with($val, 'pwa')) {
            $val = trim(substr($val, 3));
        }
        $attrs = $this->parseKeyValuePairs($val);
        return new PWANode(
            $attrs['name'] ?? $attrs['title'] ?? null,
            $attrs['manifest'] ?? null,
            $attrs['theme'] ?? null,
            $attrs['icon'] ?? null,
            $attrs['sw'] ?? null,
            $attrs['statusColor'] ?? null
        );
    }

    private function parseHTMX(Token $token): HTMXNode
    {
        $val = trim($token->value);
        if (str_starts_with($val, 'htmx')) {
            $val = trim(substr($val, 4));
        }
        $attrs = $this->parseKeyValuePairs($val);
        $extensions = [];
        if (!empty($attrs['ext'])) {
            foreach (explode(',', $attrs['ext']) as $e) {
                $trimmed = trim($e);
                if ($trimmed !== '') {
                    $extensions[] = $trimmed;
                }
            }
        }
        $indicator = false;
        if (isset($attrs['indicator'])) {
            $indicator = $attrs['indicator'] === 'true' || $attrs['indicator'] === '1' || $attrs['indicator'] === '';
        }
        return new HTMXNode(
            $attrs['src'] ?? null,
            $extensions,
            $attrs['config'] ?? null,
            $indicator
        );
    }

    private function parseHXAttr(Token $token): HXAttrNode
    {
        $val = trim($token->value);
        $method = 'get';
        if (str_starts_with($val, 'htmx-post ')) {
            $method = 'post';
            $val = trim(substr($val, 10));
        } elseif (str_starts_with($val, 'htmx-put ')) {
            $method = 'put';
            $val = trim(substr($val, 9));
        } elseif (str_starts_with($val, 'htmx-delete ')) {
            $method = 'delete';
            $val = trim(substr($val, 12));
        } elseif (str_starts_with($val, 'htmx-patch ')) {
            $method = 'patch';
            $val = trim(substr($val, 11));
        } elseif (str_starts_with($val, 'htmx-get ')) {
            $val = trim(substr($val, 9));
        }

        $urlPath = '';
        $attrsStr = $val;

        if (!empty($val) && ($val[0] === "'" || $val[0] === '"')) {
            $quote = $val[0];
            $end = strpos($val, $quote, 1);
            if ($end !== false) {
                $urlPath = substr($val, 1, $end - 1);
                $attrsStr = trim(substr($val, $end + 1));
            }
        } else {
            $parts = preg_split('/\s+/', $val, 2);
            $urlPath = $parts[0] ?? '';
            $attrsStr = $parts[1] ?? '';
        }

        $attrs = $this->parseKeyValuePairs($attrsStr);
        return new HXAttrNode(
            $method,
            $urlPath,
            $attrs['target'] ?? null,
            $attrs['swap'] ?? null,
            $attrs['indicator'] ?? null,
            $attrs['trigger'] ?? null
        );
    }

    private function parseAlpine(Token $token): AlpineNode
    {
        $val = trim($token->value);
        if (str_starts_with($val, 'alpine')) {
            $val = trim(substr($val, 6));
        }
        $attrs = $this->parseKeyValuePairs($val);
        $plugins = [];
        if (!empty($attrs['plugins'])) {
            foreach (explode(',', $attrs['plugins']) as $pl) {
                $trimmed = trim($pl);
                if ($trimmed !== '') {
                    $plugins[] = $trimmed;
                }
            }
        }
        $cloak = true;
        if (isset($attrs['cloak'])) {
            $cloak = $attrs['cloak'] === 'true' || $attrs['cloak'] === '1' || $attrs['cloak'] === '';
        }
        return new AlpineNode(
            $attrs['src'] ?? null,
            $plugins,
            $cloak
        );
    }

    private function parseState(Token $token): StateNode
    {
        $val = trim($token->value);
        if (str_starts_with($val, 'alpine-data')) {
            $val = trim(substr($val, 11));
        }
        $attrs = $this->parseKeyValuePairs($val);
        return new StateNode($attrs);
    }

    private function parseAlpineAttr(Token $token): AlpineAttrNode
    {
        $val = trim($token->value);
        $parts = preg_split('/\s+/', $val, 2);
        $directive = $parts[0];
        $expr = $parts[1] ?? '';
        if (strlen($expr) > 1 && (($expr[0] === "'" && str_ends_with($expr, "'")) || ($expr[0] === '"' && str_ends_with($expr, '"')))) {
            $expr = substr($expr, 1, -1);
        }
        return new AlpineAttrNode($directive, $expr);
    }

    private function parseKeyValuePairs(string $input): array
    {
        $result = [];
        $length = strlen($input);
        $i = 0;

        while ($i < $length) {
            while ($i < $length && ctype_space($input[$i])) {
                $i++;
            }
            if ($i >= $length) {
                break;
            }

            $eqIdx = strpos($input, '=', $i);
            if ($eqIdx === false) {
                // Key without value
                $key = trim(substr($input, $i));
                if ($key !== '') {
                    $result[$key] = 'true';
                }
                break;
            }

            $key = trim(substr($input, $i, $eqIdx - $i));
            $i = $eqIdx + 1;

            while ($i < $length && ctype_space($input[$i])) {
                $i++;
            }
            if ($i >= $length) {
                $result[$key] = '';
                break;
            }

            if ($input[$i] === "'" || $input[$i] === '"') {
                $quote = $input[$i];
                $i++;
                $end = strpos($input, $quote, $i);
                if ($end === false) {
                    $val = substr($input, $i);
                    $i = $length;
                } else {
                    $val = substr($input, $i, $end - $i);
                    $i = $end + 1;
                }
            } else {
                $start = $i;
                while ($i < $length && !ctype_space($input[$i])) {
                    $i++;
                }
                $val = substr($input, $start, $i - $start);
            }

            if ($key !== '') {
                $result[$key] = $val;
            }
        }

        return $result;
    }
}
