<?php

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use PtePhp\BridgeYii\ViewRenderer;

$renderer = new ViewRenderer();
$renderer->cachePath = __DIR__ . '/cache';
$renderer->development = true;

$dummyView = new stdClass();
$html = $renderer->render($dummyView, __DIR__ . '/../vanilla/templates/users/profile.pte', [
    'user' => [
        'name' => 'Yii User',
        'email' => 'yii@example.com',
        'active' => true,
        'roles' => ['Yii Framework User'],
    ],
]);

echo $html;
