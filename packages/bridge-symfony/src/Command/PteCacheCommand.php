<?php

declare(strict_types=1);

namespace PtePhp\BridgeSymfony\Command;

use PtePhp\Engine\PteEngine;

class PteCacheCommand
{
    public function execute(PteEngine $engine): int
    {
        echo "Precompiling PTE templates for Symfony...\n";
        $count = $engine->precompileAll();
        echo "Precompiled {$count} template(s).\n";
        return 0;
    }
}
