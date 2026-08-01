<?php
// Compiled PTE PHP Template
return function (\PtePhp\Engine\Runtime\RenderContext $context, \PtePhp\Engine\PteEngine $engine): string {
    $metadata = array (
);
    ob_start();
    if ($context->getTargetFragment() === null) { echo 'Hello '; }
if ($context->getTargetFragment() === null) { echo \PtePhp\Engine\Runtime\RenderContext::escape($context['name'] ?? null, false); }

    return ob_get_clean();
};