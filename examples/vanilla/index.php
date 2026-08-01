<?php

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use PtePhp\Engine\PteEngine;

$engine = new PteEngine([
    'template_path' => __DIR__ . '/templates',
    'cache_path' => __DIR__ . '/cache',
    'development' => true,
]);

$html = $engine->render('users/profile', [
    'user' => [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'active' => true,
        'roles' => ['Admin', 'Developer', 'Architect'],
    ],
]);

echo $html;
