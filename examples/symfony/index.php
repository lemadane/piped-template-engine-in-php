<?php

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use PtePhp\BridgeSymfony\DependencyInjection\PteExtension;

$extension = new PteExtension();
$engine = $extension->createEngine([
    'template_path' => __DIR__ . '/../vanilla/templates',
    'cache_path' => __DIR__ . '/cache',
    'development' => true,
]);

$html = $engine->render('users/profile', [
    'user' => [
        'name' => 'Symfony User',
        'email' => 'symfony@example.com',
        'active' => true,
        'roles' => ['Symfony Contributor'],
    ],
]);

echo $html;
