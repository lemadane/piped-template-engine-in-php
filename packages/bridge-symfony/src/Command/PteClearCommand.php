<?php

declare(strict_types=1);

namespace PtePhp\BridgeSymfony\Command;

use PtePhp\Engine\PteEngine;

class PteClearCommand
{
    public function execute(PteEngine $engine): int
    {
        echo "Clearing PTE template cache for Symfony...\n";
        $count = $engine->clearCache();
        echo "Cleared {$count} template cache file(s).\n";
        return 0;
    }
}
