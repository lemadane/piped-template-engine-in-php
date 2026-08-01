<?php

declare(strict_types=1);

namespace PtePhp\BridgeCodeIgniter\Commands;

use PtePhp\BridgeCodeIgniter\PteServices;

class PteClear
{
    public function run(): void
    {
        echo "Clearing PTE template cache for CodeIgniter 4...\n";
        $count = PteServices::pte()->clearCache();
        echo "Cleared {$count} compiled template cache file(s).\n";
    }
}
