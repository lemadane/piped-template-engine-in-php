<?php

declare(strict_types=1);

namespace PtePhp\Engine;

use PtePhp\Engine\Cache\TemplateCache;
use PtePhp\Engine\Compiler\Compiler;
use PtePhp\Engine\Exception\CircularTemplateDependencyException;
use PtePhp\Engine\Exception\PteException;
use PtePhp\Engine\Exception\TemplateNotFoundException;
use PtePhp\Engine\Runtime\FilterRegistry;
use PtePhp\Engine\Runtime\FunctionRegistry;
use PtePhp\Engine\Runtime\RenderContext;

final class PteEngine
{
    /** @var string[] */
    private array $templatePaths = [];
    private string $cachePath;
    private bool $development;
    private string $defaultExtension;
    private array $globals = [];

    private Compiler $compiler;
    private TemplateCache $cache;

    /** @var array<string, string> */
    private array $resolvedPathCache = [];
    /** @var string[] */
    private array $renderStack = [];

    public function __construct(array $config = [])
    {
        $paths = $config['template_path'] ?? $config['template_paths'] ?? [getcwd() . '/templates'];
        if (is_string($paths)) {
            $paths = [$paths];
        }
        foreach ($paths as $path) {
            $this->addTemplatePath($path);
        }

        $this->cachePath = $config['cache_path'] ?? sys_get_temp_dir() . '/pte_cache';
        $this->development = (bool)($config['development'] ?? true);
        $this->defaultExtension = ltrim($config['default_extension'] ?? '.pte', '.');

        if (isset($config['globals']) && is_array($config['globals'])) {
            $this->globals = $config['globals'];
        }

        $this->compiler = new Compiler();
        $this->cache = new TemplateCache($this->cachePath, $this->development);
    }

    public function addTemplatePath(string $path): self
    {
        $realPath = realpath($path);
        if ($realPath !== false && is_dir($realPath)) {
            $this->templatePaths[] = rtrim($realPath, '/\\');
        } else {
            $this->templatePaths[] = rtrim($path, '/\\');
        }
        $this->resolvedPathCache = [];
        return $this;
    }

    public function getTemplatePaths(): array
    {
        return $this->templatePaths;
    }

    public function addGlobal(string $name, mixed $value): self
    {
        $this->globals[$name] = $value;
        return $this;
    }

    public function registerFilter(string $name, callable $callable): self
    {
        FilterRegistry::register($name, $callable);
        return $this;
    }

    public function registerFunction(string $name, callable $callable): self
    {
        FunctionRegistry::register($name, $callable);
        return $this;
    }

    public function clearCache(): int
    {
        return $this->cache->clear();
    }

    /**
     * Precompile all templates found in configured template paths into cache.
     */
    public function precompileAll(): int
    {
        $count = 0;
        foreach ($this->templatePaths as $basePath) {
            if (!is_dir($basePath)) continue;
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($basePath));
            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getExtension() === $this->defaultExtension) {
                    $relPath = substr($file->getPathname(), strlen($basePath) + 1);
                    $templateName = str_replace(['\\', '.' . $this->defaultExtension], ['/', ''], $relPath);
                    $this->loadCompiledExecutable($templateName);
                    $count++;
                }
            }
        }
        return $count;
    }

    /**
     * Primary render method.
     */
    public function render(string $templateName, array $data = [], ?string $fragment = null): string
    {
        if (in_array($templateName, $this->renderStack, true)) {
            $this->renderStack[] = $templateName;
            throw new CircularTemplateDependencyException($this->renderStack);
        }

        $this->renderStack[] = $templateName;

        try {
            $executable = $this->loadCompiledExecutable($templateName);
            $mergedData = array_merge($this->globals, $data);
            $context = new RenderContext($mergedData, $fragment);

            $output = $executable($context, $this);

            // Handle Layout inheritance if template requested a layout
            if ($context->getLayoutName() !== null) {
                $layoutName = $context->getLayoutName();
                $layoutData = array_merge($context->getData(), $context->getLayoutData());

                // Reset renderStack to avoid false circular check when layout is rendered
                array_pop($this->renderStack);
                return $this->renderLayoutInternal($layoutName, $layoutData, $context);
            }

            return $output;
        } finally {
            if (!empty($this->renderStack) && end($this->renderStack) === $templateName) {
                array_pop($this->renderStack);
            }
        }
    }

    private function renderLayoutInternal(string $layoutName, array $data, RenderContext $parentContext): string
    {
        $executable = $this->loadCompiledExecutable($layoutName);
        $context = new RenderContext($data, $parentContext->getTargetFragment());
        foreach ($parentContext->getSections() as $secName => $secContent) {
            $context->setSection($secName, $secContent);
        }
        return $executable($context, $this);
    }

    /**
     * Helper to render an included template partial.
     */
    public function renderInclude(string $templateName, array $data, RenderContext $parentContext): string
    {
        $mergedData = array_merge($parentContext->getData(), $data);
        return $this->render($templateName, $mergedData, $parentContext->getTargetFragment());
    }

    /**
     * Helper to render a component with slots.
     */
    public function renderComponent(string $componentName, array $props, array $slots, RenderContext $parentContext): string
    {
        $mergedData = array_merge($parentContext->getData(), $props);
        $componentContext = new RenderContext($mergedData, $parentContext->getTargetFragment());

        foreach ($slots as $slotName => $content) {
            $componentContext->setSlot($slotName, $content);
        }

        $executable = $this->loadCompiledExecutable($componentName);
        return $executable($componentContext, $this);
    }

    /**
     * Resolve template name to source file path and compile executable closure.
     */
    private function loadCompiledExecutable(string $templateName): callable
    {
        $sourceFilePath = $this->resolveTemplatePath($templateName);
        $cacheFilePath = $this->cache->getCacheFilePath($templateName);

        if (!$this->cache->isFresh($templateName, $sourceFilePath)) {
            $sourceContent = file_get_contents($sourceFilePath);
            if ($sourceContent === false) {
                throw new PteException("Failed to read template source file at '{$sourceFilePath}'.");
            }

            $compileResult = $this->compiler->compile($sourceContent, $templateName);
            $cacheFilePath = $this->cache->write($templateName, $compileResult['code']);
        }

        $executable = require $cacheFilePath;
        if (!is_callable($executable)) {
            throw new PteException("Compiled cache file '{$cacheFilePath}' did not return a callable execution closure.");
        }

        return $executable;
    }

    /**
     * Resolve a template name to a file path across configured template roots.
     */
    public function resolveTemplatePath(string $templateName): string
    {
        if (isset($this->resolvedPathCache[$templateName])) {
            return $this->resolvedPathCache[$templateName];
        }

        $normalizedName = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $templateName);
        if (!str_ends_with($normalizedName, '.' . $this->defaultExtension)) {
            $normalizedName .= '.' . $this->defaultExtension;
        }

        $searched = [];

        foreach ($this->templatePaths as $basePath) {
            $fullPath = $basePath . DIRECTORY_SEPARATOR . $normalizedName;
            $searched[] = $fullPath;

            $realPath = realpath($fullPath);
            if ($realPath !== false && file_exists($realPath)) {
                // Prevent directory traversal outside configured template paths
                $allowed = false;
                foreach ($this->templatePaths as $validRoot) {
                    $realRoot = realpath($validRoot);
                    if ($realRoot !== false && str_starts_with($realPath, $realRoot)) {
                        $allowed = true;
                        break;
                    }
                }

                if ($allowed) {
                    $this->resolvedPathCache[$templateName] = $realPath;
                    return $realPath;
                }
            }
        }

        throw new TemplateNotFoundException($templateName, $searched);
    }
}
