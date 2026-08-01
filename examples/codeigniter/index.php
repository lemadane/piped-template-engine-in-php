<?php

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use PtePhp\BridgeCodeIgniter\PteServices;

$engine = PteServices::pte([
    'template_path' => __DIR__ . '/../vanilla/templates',
    'cache_path' => __DIR__ . '/cache',
    'development' => true,
]);

$html = pte_view('users/profile', [
    'user' => [
        'name' => 'CodeIgniter User',
        'email' => 'ci4@example.com',
        'active' => true,
        'roles' => ['CI4 Developer'],
    ],
]);

echo $html;
