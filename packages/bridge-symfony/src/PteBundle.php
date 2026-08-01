<?php

declare(strict_types=1);

namespace PtePhp\BridgeSymfony;

class PteBundle
{
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }
}
