<?php

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use PtePhp\BridgeLaravel\PteViewEngine;
use PtePhp\Engine\PteEngine;

$engine = new PteEngine([
    'template_path' => __DIR__ . '/../vanilla/templates',
    'cache_path' => __DIR__ . '/cache',
    'development' => true,
]);

$laravelBridge = new PteViewEngine($engine);

$html = $laravelBridge->get(__DIR__ . '/../vanilla/templates/users/profile.pte', [
    'user' => [
        'name' => 'Laravel User',
        'email' => 'laravel@example.com',
        'active' => true,
        'roles' => ['Framework User'],
    ],
]);

echo $html;
