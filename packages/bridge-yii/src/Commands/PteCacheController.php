<?php

declare(strict_types=1);

namespace PtePhp\BridgeYii\Commands;

use PtePhp\BridgeYii\ViewRenderer;

class PteCacheController
{
    public function actionCache(ViewRenderer $renderer): int
    {
        echo "Precompiling PTE templates for Yii...\n";
        $count = $renderer->getEngine()->precompileAll();
        echo "Precompiled {$count} template(s).\n";
        return 0;
    }

    public function actionClear(ViewRenderer $renderer): int
    {
        echo "Clearing PTE template cache for Yii...\n";
        $count = $renderer->getEngine()->clearCache();
        echo "Cleared {$count} compiled template cache file(s).\n";
        return 0;
    }
}
