<?php

declare(strict_types=1);

namespace PtePhp\BridgeSymfony\DependencyInjection;

use PtePhp\Engine\PteEngine;

class PteExtension
{
    public function createEngine(array $config = []): PteEngine
    {
        return new PteEngine($config);
    }
}
