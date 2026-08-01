<?php

declare(strict_types=1);

namespace PtePhp\BridgeLaravel\Commands;

use PtePhp\Engine\PteEngine;

class PteClearCommand
{
    public function handle(PteEngine $engine): int
    {
        echo "Clearing PTE template cache for Laravel...\n";
        $count = $engine->clearCache();
        echo "Cleared {$count} compiled template(s).\n";
        return 0;
    }
}
