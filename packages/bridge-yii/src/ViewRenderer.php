<?php

declare(strict_types=1);

namespace PtePhp\BridgeYii;

use PtePhp\Engine\PteEngine;

class ViewRenderer
{
    public string $cachePath = '@runtime/pte';
    public bool $development = true;
    private ?PteEngine $engine = null;

    public function init(): void
    {
        if ($this->engine === null) {
            $realCachePath = function_exists('Yii') && method_exists('Yii', 'getAlias')
                ? \Yii::getAlias($this->cachePath)
                : getcwd() . '/runtime/pte';

            $this->engine = new PteEngine([
                'template_path' => getcwd() . '/views',
                'cache_path' => $realCachePath,
                'development' => $this->development,
            ]);
        }
    }

    public function getEngine(): PteEngine
    {
        if ($this->engine === null) {
            $this->init();
        }
        return $this->engine;
    }

    public function render(object $view, string $file, array $params): string
    {
        $engine = $this->getEngine();
        $dir = dirname($file);
        $fileName = basename($file);
        $templateName = pathinfo($fileName, PATHINFO_FILENAME);

        $engine->addTemplatePath($dir);
        return $engine->render($templateName, $params);
    }
}
