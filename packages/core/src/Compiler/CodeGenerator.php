<?php

declare(strict_types=1);

namespace PtePhp\Engine\Compiler;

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
use PtePhp\Engine\Expression\ExpressionParser;

final class CodeGenerator
{
    private ExpressionParser $expressionParser;
    private int $tempVarId = 0;
    private bool $inFragment = false;

    public function __construct()
    {
        $this->expressionParser = new ExpressionParser();
    }

    /**
     * Generate complete PHP executable template script code from root AST node.
     */
    public function generate(BlockNode $root, array $metadata = []): string
    {
        $this->tempVarId = 0;
        $this->inFragment = false;
        $bodyCode = $this->compileNode($root);
        $metadataExport = var_export($metadata, true);

        return <<<PHP
<?php
// Compiled PTE PHP Template
return function (\\PtePhp\\Engine\\Runtime\\RenderContext \$context, \\PtePhp\\Engine\\PteEngine \$engine): string {
    \$metadata = {$metadataExport};
    ob_start();
    {$bodyCode}
    return ob_get_clean();
};
PHP;
    }

    private function compileTemplateName(string $nameExpr): string
    {
        $trimmed = trim($nameExpr);
        if ((str_starts_with($trimmed, '"') && str_ends_with($trimmed, '"')) || (str_starts_with($trimmed, "'") && str_ends_with($trimmed, "'"))) {
            return var_export(substr($trimmed, 1, -1), true);
        }
        if (preg_match('/^[a-zA-Z0-9_\-\.\/]+$/', $trimmed)) {
            return var_export($trimmed, true);
        }
        return $this->expressionParser->compileToPhp($nameExpr);
    }

    private function compileNode(ASTNode $node): string
    {
        return match (get_class($node)) {
            BlockNode::class => $this->compileBlock($node),
            TextNode::class => $this->compileText($node),
            ExpressionNode::class => $this->compileExpression($node),
            IfNode::class => $this->compileIf($node),
            EachNode::class => $this->compileEach($node),
            ForNode::class => $this->compileFor($node),
            BreakNode::class => "break;\n",
            ContinueNode::class => "continue;\n",
            SeparatorNode::class => $this->compileNode($node->bodyBlock),
            SwitchNode::class => $this->compileSwitch($node),
            LayoutNode::class => $this->compileLayout($node),
            SectionNode::class => $this->compileSection($node),
            YieldNode::class => $this->compileYield($node),
            IncludeNode::class => $this->compileInclude($node),
            ComponentNode::class => $this->compileComponent($node),
            SlotNode::class => $this->compileSlot($node),
            MacroNode::class => $this->compileMacro($node),
            CallMacroNode::class => $this->compileCallMacro($node),
            FragmentNode::class => $this->compileFragment($node),
            MinifyNode::class => $this->compileMinify($node),
            AttemptNode::class => $this->compileAttempt($node),
            ModelNode::class => "<!-- Model: " . htmlspecialchars($node->modelName) . " -->\n",
            FieldNode::class => "<!-- Field: " . htmlspecialchars($node->fieldName) . " -->\n",
            DisplayNode::class => "echo " . $this->expressionParser->compileToPhp($node->expression) . ";\n",
            EditorNode::class => "echo " . $this->expressionParser->compileToPhp($node->expression) . ";\n",
            PWANode::class => $this->compilePWA($node),
            HTMXNode::class => $this->compileHTMX($node),
            HXAttrNode::class => $this->compileHXAttr($node),
            AlpineNode::class => $this->compileAlpine($node),
            StateNode::class => $this->compileState($node),
            AlpineAttrNode::class => $this->compileAlpineAttr($node),
            default => '',
        };
    }

    private function compileBlock(BlockNode $block): string
    {
        $code = '';
        foreach ($block->getChildren() as $child) {
            $code .= $this->compileNode($child);
        }
        return $code;
    }

    private function compileText(TextNode $node): string
    {
        if ($node->content === '') {
            return '';
        }
        $exported = var_export($node->content, true);
        if ($this->inFragment) {
            return "echo {$exported};\n";
        }
        return "if (\$context->getTargetFragment() === null) { echo {$exported}; }\n";
    }

    private function compileExpression(ExpressionNode $node): string
    {
        $compiled = $this->expressionParser->compileToPhp($node->expression);
        $isRaw = $node->isRaw ? 'true' : 'false';
        if ($this->inFragment) {
            return "echo \\PtePhp\\Engine\\Runtime\\RenderContext::escape({$compiled}, {$isRaw});\n";
        }
        return "if (\$context->getTargetFragment() === null) { echo \\PtePhp\\Engine\\Runtime\\RenderContext::escape({$compiled}, {$isRaw}); }\n";
    }

    private function compileIf(IfNode $node): string
    {
        $condPhp = $this->expressionParser->compileToPhp($node->condition);
        $code = "if ({$condPhp}) {\n" . $this->compileNode($node->thenBlock) . "}\n";

        foreach ($node->elseIfBranches as $branch) {
            $elseIfCondPhp = $this->expressionParser->compileToPhp($branch['condition']);
            $code .= "elseif ({$elseIfCondPhp}) {\n" . $this->compileNode($branch['body']) . "}\n";
        }

        if ($node->elseBlock !== null) {
            $code .= "else {\n" . $this->compileNode($node->elseBlock) . "}\n";
        }

        return $code;
    }

    private function compileEach(EachNode $node): string
    {
        $varId = ++$this->tempVarId;
        $colPhp = $this->expressionParser->compileToPhp($node->collectionExpr);

        $itemKey = var_export($node->itemName, true);
        $hasKey = $node->keyName !== null;
        $keyKey = $hasKey ? var_export($node->keyName, true) : 'null';

        $bodyCode = $this->compileNode($node->bodyBlock);
        $sepCode = $node->separatorNode !== null ? $this->compileNode($node->separatorNode->bodyBlock) : '';

        $code = "\$__items_{$varId} = {$colPhp};\n";
        $code .= "if (empty(\$__items_{$varId}) || (is_countable(\$__items_{$varId}) && count(\$__items_{$varId}) === 0)) {\n";
        if ($node->elseBlock !== null) {
            $code .= $this->compileNode($node->elseBlock);
        }
        $code .= "} else {\n";
        $code .= "    \$__count_{$varId} = is_countable(\$__items_{$varId}) ? count(\$__items_{$varId}) : iterator_count(\$__items_{$varId});\n";
        $code .= "    \$__index_{$varId} = 0;\n";
        $code .= "    foreach (\$__items_{$varId} as \$__k_{$varId} => \$__v_{$varId}) {\n";
        $code .= "        \$context->set({$itemKey}, \$__v_{$varId});\n";
        if ($hasKey) {
            $code .= "        \$context->set({$keyKey}, \$__k_{$varId});\n";
        }
        $code .= $bodyCode;
        if ($sepCode !== '') {
            $code .= "        if (\$__index_{$varId} < \$__count_{$varId} - 1) {\n";
            $code .= $sepCode;
            $code .= "        }\n";
        }
        $code .= "        \$__index_{$varId}++;\n";
        $code .= "    }\n";
        $code .= "}\n";

        return $code;
    }

    private function compileFor(ForNode $node): string
    {
        $varId = ++$this->tempVarId;
        $startPhp = $this->expressionParser->compileToPhp($node->startExpr);
        $endPhp = $this->expressionParser->compileToPhp($node->endExpr);
        $stepPhp = $node->stepExpr !== null ? $this->expressionParser->compileToPhp($node->stepExpr) : 'null';

        $varKey = var_export($node->varName, true);
        $bodyCode = $this->compileNode($node->bodyBlock);

        $code = "\$__start_{$varId} = (int)({$startPhp});\n";
        $code .= "\$__end_{$varId} = (int)({$endPhp});\n";
        $code .= "\$__step_raw_{$varId} = {$stepPhp};\n";
        $code .= "\$__step_{$varId} = \$__step_raw_{$varId} !== null ? (int)\$__step_raw_{$varId} : (\$__start_{$varId} <= \$__end_{$varId} ? 1 : -1);\n";
        $code .= "if (\$__start_{$varId} > \$__end_{$varId} && \$__step_{$varId} > 0) \$__step_{$varId} = -\$__step_{$varId};\n";
        $code .= "if (\$__step_{$varId} === 0) \$__step_{$varId} = 1;\n";
        $code .= "\$__iterations_{$varId} = 0;\n";

        $code .= "if ((\$__step_{$varId} > 0 && \$__start_{$varId} > \$__end_{$varId}) || (\$__step_{$varId} < 0 && \$__start_{$varId} < \$__end_{$varId})) {\n";
        if ($node->elseBlock !== null) {
            $code .= $this->compileNode($node->elseBlock);
        }
        $code .= "} else {\n";
        $code .= "    for (\$__i_{$varId} = \$__start_{$varId}; (\$__step_{$varId} > 0 ? \$__i_{$varId} <= \$__end_{$varId} : \$__i_{$varId} >= \$__end_{$varId}); \$__i_{$varId} += \$__step_{$varId}) {\n";
        $code .= "        \$__iterations_{$varId}++;\n";
        $code .= "        \$context->set({$varKey}, \$__i_{$varId});\n";
        $code .= $bodyCode;
        $code .= "    }\n";
        $code .= "    if (\$__iterations_{$varId} === 0) {\n";
        if ($node->elseBlock !== null) {
            $code .= $this->compileNode($node->elseBlock);
        }
        $code .= "    }\n";
        $code .= "}\n";

        return $code;
    }

    private function compileSwitch(SwitchNode $node): string
    {
        $swPhp = $this->expressionParser->compileToPhp($node->expression);
        $code = "switch ({$swPhp}) {\n";

        foreach ($node->cases as $case) {
            $valPhp = $this->expressionParser->compileToPhp($case['value']);
            $code .= "    case {$valPhp}:\n";
            $code .= $this->compileNode($case['body']);
            if (!$case['fallthrough']) {
                $code .= "        break;\n";
            }
        }

        if ($node->defaultBlock !== null) {
            $code .= "    default:\n";
            $code .= $this->compileNode($node->defaultBlock);
            $code .= "        break;\n";
        }

        $code .= "}\n";
        return $code;
    }

    private function compileLayout(LayoutNode $node): string
    {
        $namePhp = $this->compileTemplateName($node->layoutNameExpr);
        $dataPhp = $node->dataExpr !== null ? $this->expressionParser->compileToPhp($node->dataExpr) : '[]';
        return "\$context->setLayout({$namePhp}, (array)({$dataPhp}));\n";
    }

    private function compileSection(SectionNode $node): string
    {
        $nameExport = var_export($node->sectionName, true);
        $bodyCode = $this->compileNode($node->bodyBlock);
        $code = "ob_start();\n";
        $code .= $bodyCode;
        $code .= "\$context->setSection({$nameExport}, ob_get_clean());\n";
        return $code;
    }

    private function compileYield(YieldNode $node): string
    {
        $nameExport = var_export($node->sectionName, true);
        $defaultExport = var_export($node->defaultContent ?? '', true);
        return "echo \$context->getSection({$nameExport}, {$defaultExport});\n";
    }

    private function compileInclude(IncludeNode $node): string
    {
        $tplPhp = $this->compileTemplateName($node->templateNameExpr);
        $dataPhp = $node->withDataExpr !== null ? $this->expressionParser->compileToPhp($node->withDataExpr) : '[]';
        return "echo \$engine->renderInclude({$tplPhp}, (array)({$dataPhp}), \$context);\n";
    }

    private function compileComponent(ComponentNode $node): string
    {
        $varId = ++$this->tempVarId;
        $namePhp = $this->compileTemplateName($node->componentName);
        $propsPhp = $node->propsExpr !== null ? $this->expressionParser->compileToPhp($node->propsExpr) : '[]';

        $code = "\$__slots_{$varId} = [];\n";
        if ($node->defaultSlotBody !== null) {
            $code .= "ob_start();\n";
            $code .= $this->compileNode($node->defaultSlotBody);
            $code .= "\$__slots_{$varId}['default'] = ob_get_clean();\n";
        }

        foreach ($node->namedSlots as $slotName => $slotBody) {
            $slotKey = var_export($slotName, true);
            $code .= "ob_start();\n";
            $code .= $this->compileNode($slotBody);
            $code .= "\$__slots_{$varId}[{$slotKey}] = ob_get_clean();\n";
        }

        $code .= "echo \$engine->renderComponent({$namePhp}, (array)({$propsPhp}), \$__slots_{$varId}, \$context);\n";
        return $code;
    }

    private function compileSlot(SlotNode $node): string
    {
        $slotExport = var_export($node->slotName, true);
        $defaultCode = $node->bodyBlock !== null ? $this->compileNode($node->bodyBlock) : '';
        $code = "if (\$context->getTargetFragment() === null) {\n";
        $code .= "    if (\$context->hasSlot({$slotExport})) {\n";
        $code .= "        echo \$context->getSlot({$slotExport});\n";
        $code .= "    } else {\n";
        $code .= $defaultCode;
        $code .= "    }\n";
        $code .= "}\n";
        return $code;
    }

    private function compileMacro(MacroNode $node): string
    {
        $nameExport = var_export($node->name, true);
        $paramsList = implode(', ', array_map(fn($p) => "\${$p}", $node->params));
        $bodyCode = $this->compileNode($node->bodyBlock);

        $code = "\$context->registerMacro({$nameExport}, function({$paramsList}) use (\$context, \$engine): string {\n";
        foreach ($node->params as $p) {
            $pExport = var_export($p, true);
            $code .= "    \$context->set({$pExport}, \${$p});\n";
        }
        $code .= "    ob_start();\n";
        $code .= $bodyCode;
        $code .= "    return ob_get_clean();\n";
        $code .= "});\n";

        return $code;
    }

    private function compileCallMacro(CallMacroNode $node): string
    {
        $nameExport = var_export($node->name, true);
        $compiledArgs = array_map(fn($a) => $this->expressionParser->compileToPhp($a), $node->arguments);
        $argsPhp = '[' . implode(', ', $compiledArgs) . ']';
        return "echo \$context->callMacro({$nameExport}, {$argsPhp});\n";
    }

    private function compileFragment(FragmentNode $node): string
    {
        $nameExport = var_export($node->name, true);
        $prevInFragment = $this->inFragment;
        $this->inFragment = true;
        $bodyCode = $this->compileNode($node->bodyBlock);
        $this->inFragment = $prevInFragment;

        $code = "if (\$context->getTargetFragment() === null || \$context->getTargetFragment() === {$nameExport}) {\n";
        $code .= $bodyCode;
        $code .= "}\n";
        return $code;
    }

    private function compileMinify(MinifyNode $node): string
    {
        $bodyCode = $this->compileNode($node->bodyBlock);
        $code = "ob_start();\n";
        $code .= $bodyCode;
        $code .= "echo preg_replace('/>\s+</', '><', trim(ob_get_clean()));\n";
        return $code;
    }

    private function compileAttempt(AttemptNode $node): string
    {
        $tryCode = $this->compileNode($node->tryBlock);
        $recoverCode = $this->compileNode($node->recoverBlock);
        $errKey = $node->errorVarName !== null ? var_export($node->errorVarName, true) : null;

        $code = "try {\n";
        $code .= $tryCode;
        $code .= "} catch (\\Throwable \$__err) {\n";
        if ($errKey !== null) {
            $code .= "    \$context->set({$errKey}, \$__err->getMessage());\n";
        }
        $code .= $recoverCode;
        $code .= "}\n";

        return $code;
    }

    private function compilePWA(PWANode $node): string
    {
        $html = '';
        if ($node->name !== null) {
            $html .= '<meta name="apple-mobile-web-app-title" content="' . htmlspecialchars($node->name) . "\">\n";
        }
        if ($node->manifest !== null) {
            $html .= '<link rel="manifest" href="' . htmlspecialchars($node->manifest) . "\">\n";
        }
        if ($node->theme !== null) {
            $html .= '<meta name="theme-color" content="' . htmlspecialchars($node->theme) . "\">\n";
        }
        if ($node->icon !== null) {
            $html .= '<link rel="apple-touch-icon" href="' . htmlspecialchars($node->icon) . "\">\n";
        }
        if ($node->sw !== null) {
            $html .= "<script>if('serviceWorker' in navigator){navigator.serviceWorker.register('" . htmlspecialchars($node->sw) . "');}</script>\n";
        }
        return "echo " . var_export($html, true) . ";\n";
    }

    private function compileHTMX(HTMXNode $node): string
    {
        $src = $node->src ?? 'https://unpkg.com/htmx.org';
        $html = '<script src="' . htmlspecialchars($src) . "\"></script>\n";

        foreach ($node->extensions as $ext) {
            $html .= '<script src="https://unpkg.com/htmx.org/dist/ext/' . htmlspecialchars($ext) . ".js\"></script>\n";
        }

        if ($node->config !== null) {
            $html .= '<meta name="htmx-config" content="' . htmlspecialchars($node->config) . "\">\n";
        }

        if ($node->indicator) {
            $html .= "<style>.htmx-indicator{display:none;}.htmx-request .htmx-indicator{display:inline-block;}</style>\n";
        }

        return "echo " . var_export($html, true) . ";\n";
    }

    private function compileHXAttr(HXAttrNode $node): string
    {
        $urlPath = $node->urlPath;
        if (strlen($urlPath) >= 2 && (($urlPath[0] === "'" && str_ends_with($urlPath, "'")) || ($urlPath[0] === '"' && str_ends_with($urlPath, '"')))) {
            $urlPath = substr($urlPath, 1, -1);
        }
        $attrs = 'hx-' . htmlspecialchars($node->method) . '="' . htmlspecialchars($urlPath) . '"';
        if ($node->target !== null) {
            $attrs .= ' hx-target="' . htmlspecialchars($node->target) . '"';
        }
        if ($node->swap !== null) {
            $attrs .= ' hx-swap="' . htmlspecialchars($node->swap) . '"';
        }
        if ($node->indicator !== null) {
            $attrs .= ' hx-indicator="' . htmlspecialchars($node->indicator) . '"';
        }
        if ($node->trigger !== null) {
            $attrs .= ' hx-trigger="' . htmlspecialchars($node->trigger) . '"';
        }
        return "echo " . var_export($attrs, true) . ";\n";
    }

    private function compileAlpine(AlpineNode $node): string
    {
        $src = $node->src ?? 'https://unpkg.com/alpinejs';
        $html = '';

        foreach ($node->plugins as $plugin) {
            $html .= '<script defer src="https://unpkg.com/@alpinejs/' . htmlspecialchars($plugin) . "@latest/dist/cdn.min.js\"></script>\n";
        }

        $html .= '<script defer src="' . htmlspecialchars($src) . "\"></script>\n";

        if ($node->cloak) {
            $html .= "<style>[x-cloak]{display:none !important;}</style>\n";
        }

        return "echo " . var_export($html, true) . ";\n";
    }

    private function compileState(StateNode $node): string
    {
        $json = json_encode($node->attributes, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $attrStr = 'x-data=\'' . $json . '\'';
        return "echo " . var_export($attrStr, true) . ";\n";
    }

    private function compileAlpineAttr(AlpineAttrNode $node): string
    {
        $dir = $node->directive;
        if (str_starts_with($dir, 'alpine-')) {
            $sub = substr($dir, 7);
            if (in_array($sub, ['click', 'submit', 'change', 'keyup', 'keydown', 'input', 'mouseenter', 'mouseleave'], true)) {
                $dir = '@' . $sub;
            } else {
                $dir = 'x-' . $sub;
            }
        } elseif (!str_starts_with($dir, 'x-') && !str_starts_with($dir, '@') && !str_starts_with($dir, ':')) {
            $dir = 'x-' . $dir;
        }
        $expr = htmlspecialchars($node->expression);
        $attrStr = $expr !== '' ? "{$dir}=\"{$expr}\"" : $dir;
        return "echo " . var_export($attrStr, true) . ";\n";
    }
}
