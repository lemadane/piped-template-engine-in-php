<?php

declare(strict_types=1);

namespace PtePhp\BridgeLaravel;

use PtePhp\Engine\PteEngine;

class PteViewEngine
{
    public function __construct(
        protected PteEngine $engine
    ) {
    }

    public function get(string $path, array $data = []): string
    {
        $dir = dirname($path);
        $file = basename($path);
        $templateName = pathinfo($file, PATHINFO_FILENAME);

        // Temporarily add directory to engine template paths if not registered
        $this->engine->addTemplatePath($dir);

        return $this->engine->render($templateName, $data);
    }
}
