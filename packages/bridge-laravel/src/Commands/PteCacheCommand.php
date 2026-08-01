<?php

declare(strict_types=1);

namespace PtePhp\BridgeLaravel\Commands;

use PtePhp\Engine\PteEngine;

class PteCacheCommand
{
    public function handle(PteEngine $engine): int
    {
        echo "Precompiling PTE templates for Laravel...\n";
        $count = $engine->precompileAll();
        echo "Precompiled {$count} template(s).\n";
        return 0;
    }
}
