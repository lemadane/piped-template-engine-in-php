<?php

declare(strict_types=1);

namespace PtePhp\BridgeCodeIgniter;

use PtePhp\Engine\PteEngine;

class PteServices
{
    private static ?PteEngine $engine = null;

    public static function pte(?array $config = null): PteEngine
    {
        if (self::$engine === null) {
            $defaultConfig = [
                'template_path' => defined('APPPATH') ? APPPATH . 'Views' : getcwd() . '/app/Views',
                'cache_path' => defined('WRITEPATH') ? WRITEPATH . 'cache/pte' : getcwd() . '/writable/cache/pte',
                'development' => defined('ENVIRONMENT') ? ENVIRONMENT === 'development' : true,
            ];
            self::$engine = new PteEngine(array_merge($defaultConfig, $config ?? []));
        }
        return self::$engine;
    }
}
