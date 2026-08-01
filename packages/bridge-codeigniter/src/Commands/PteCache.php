<?php

declare(strict_types=1);

namespace PtePhp\BridgeCodeIgniter\Commands;

use PtePhp\BridgeCodeIgniter\PteServices;

class PteCache
{
    public function run(): void
    {
        echo "Precompiling PTE templates for CodeIgniter 4...\n";
        $count = PteServices::pte()->precompileAll();
        echo "Precompiled {$count} template(s).\n";
    }
}
