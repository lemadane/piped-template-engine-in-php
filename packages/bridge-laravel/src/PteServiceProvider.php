<?php

declare(strict_types=1);

namespace PtePhp\BridgeLaravel;

use PtePhp\Engine\PteEngine;

class PteServiceProvider
{
    public function register(): void
    {
        // Framework-independent registration fallback
    }

    public function boot(): void
    {
        // Registers .pte view extension in Laravel if View factory is bound
        if (function_exists('app') && app()->bound('view')) {
            $view = app('view');
            $view->addExtension('pte', 'pte', function () {
                $config = config('view.pte', [
                    'template_path' => resource_path('views'),
                    'cache_path' => storage_path('framework/views/pte'),
                    'development' => config('app.debug', true),
                ]);
                $engine = new PteEngine($config);
                return new PteViewEngine($engine);
            });
        }
    }
}
