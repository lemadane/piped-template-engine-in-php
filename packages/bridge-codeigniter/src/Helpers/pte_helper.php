<?php

declare(strict_types=1);

use PtePhp\BridgeCodeIgniter\PteServices;

if (!function_exists('pte_view')) {
    /**
     * Render a PTE template for CodeIgniter 4.
     */
    function pte_view(string $name, array $data = []): string
    {
        return PteServices::pte()->render($name, $data);
    }
}
