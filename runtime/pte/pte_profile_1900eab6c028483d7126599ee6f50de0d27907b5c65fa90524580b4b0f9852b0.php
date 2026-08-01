<?php
// Compiled PTE PHP Template
return function (\PtePhp\Engine\Runtime\RenderContext $context, \PtePhp\Engine\PteEngine $engine): string {
    $metadata = array (
);
    ob_start();
    if ($context->getTargetFragment() === null) { echo '<!DOCTYPE html>
<html>
<head>
    <title>Profile - '; }
if ($context->getTargetFragment() === null) { echo \PtePhp\Engine\Runtime\RenderContext::escape((\PtePhp\Engine\Expression\PropertyReader::read($context['user'] ?? null, 'name')), false); }
if ($context->getTargetFragment() === null) { echo '</title>
    '; }
echo '<script src="https://unpkg.com/htmx.org"></script>
<style>.htmx-indicator{display:none;}.htmx-request .htmx-indicator{display:inline-block;}</style>
';
if ($context->getTargetFragment() === null) { echo '
    '; }
echo '<script defer src="https://unpkg.com/alpinejs"></script>
<style>[x-cloak]{display:none !important;}</style>
';
if ($context->getTargetFragment() === null) { echo '
</head>
<body>
    <h1>'; }
if ($context->getTargetFragment() === null) { echo \PtePhp\Engine\Runtime\RenderContext::escape((\PtePhp\Engine\Expression\PropertyReader::read($context['user'] ?? null, 'name')), false); }
if ($context->getTargetFragment() === null) { echo '</h1>
    <p>Email: '; }
if ($context->getTargetFragment() === null) { echo \PtePhp\Engine\Runtime\RenderContext::escape((\PtePhp\Engine\Expression\PropertyReader::read($context['user'] ?? null, 'email')), false); }
if ($context->getTargetFragment() === null) { echo '</p>

    '; }
if ((\PtePhp\Engine\Expression\PropertyReader::read($context['user'] ?? null, 'active'))) {
if ($context->getTargetFragment() === null) { echo '
        <span class="badge badge-success">Active</span>
    '; }
}
else {
if ($context->getTargetFragment() === null) { echo '
        <span class="badge badge-danger">Inactive</span>
    '; }
}
if ($context->getTargetFragment() === null) { echo '

    <h3>Roles:</h3>
    <ul>
    '; }
$__items_1 = (\PtePhp\Engine\Expression\PropertyReader::read($context['user'] ?? null, 'roles'));
if (empty($__items_1) || (is_countable($__items_1) && count($__items_1) === 0)) {
if ($context->getTargetFragment() === null) { echo '
        <li>No roles assigned.</li>
    '; }
} else {
    $__count_1 = is_countable($__items_1) ? count($__items_1) : iterator_count($__items_1);
    $__index_1 = 0;
    foreach ($__items_1 as $__k_1 => $__v_1) {
        $context->set('role', $__v_1);
if ($context->getTargetFragment() === null) { echo '
        <li>'; }
if ($context->getTargetFragment() === null) { echo \PtePhp\Engine\Runtime\RenderContext::escape($context['role'] ?? null, false); }
if ($context->getTargetFragment() === null) { echo '</li>
    '; }
        $__index_1++;
    }
}
if ($context->getTargetFragment() === null) { echo '
    </ul>

    <button
        '; }
echo 'hx-get="/users/profile/edit" hx-target="#modal" hx-swap="outerHTML"';
if ($context->getTargetFragment() === null) { echo '
        '; }
echo '@click="modalOpen = true"';
if ($context->getTargetFragment() === null) { echo '>
        Edit Profile
    </button>
</body>
</html>
'; }

    return ob_get_clean();
};