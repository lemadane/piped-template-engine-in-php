<?php

declare(strict_types=1);

namespace PtePhp\Engine\Runtime;

use ArrayAccess;

final class RenderContext implements ArrayAccess
{
    private array $data;
    private ?string $layoutName = null;
    private array $layoutData = [];
    private array $sections = [];
    private array $slots = [];
    private array $macros = [];
    private ?string $targetFragment = null;

    public function __construct(array $data = [], ?string $targetFragment = null)
    {
        $this->data = $data;
        $this->targetFragment = $targetFragment;
    }

    public function getData(): array
    {
        return $this->data;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function setLayout(string $layoutName, array $layoutData = []): void
    {
        $this->layoutName = $layoutName;
        $this->layoutData = array_merge($this->data, $layoutData);
    }

    public function getLayoutName(): ?string
    {
        return $this->layoutName;
    }

    public function getLayoutData(): array
    {
        return $this->layoutData;
    }

    public function getSections(): array
    {
        return $this->sections;
    }

    public function setSection(string $name, string $content): void
    {
        $this->sections[$name] = $content;
    }

    public function getSection(string $name, ?string $defaultContent = null): string
    {
        return $this->sections[$name] ?? ($defaultContent ?? '');
    }

    public function setSlots(array $slots): void
    {
        $this->slots = $slots;
    }

    public function setSlot(string $name, string $content): void
    {
        $this->slots[$name] = $content;
    }

    public function hasSlot(string $name): bool
    {
        return isset($this->slots[$name]);
    }

    public function getSlot(string $name, ?string $defaultContent = null): string
    {
        return $this->slots[$name] ?? ($defaultContent ?? '');
    }

    public function registerMacro(string $name, callable $macro): void
    {
        $this->macros[$name] = $macro;
    }

    public function callMacro(string $name, array $args = []): string
    {
        if (isset($this->macros[$name])) {
            return (string)($this->macros[$name])(...$args);
        }
        return '';
    }

    public function getTargetFragment(): ?string
    {
        return $this->targetFragment;
    }

    public static function applyFilter(string $filterName, mixed $value, array $args = [], ?RenderContext $context = null): mixed
    {
        return FilterRegistry::apply($filterName, $value, $args, $context);
    }

    public static function callFunction(string $funcName, array $args = [], ?RenderContext $context = null): mixed
    {
        return FunctionRegistry::call($funcName, $args, $context);
    }

    public static function escape(mixed $value, bool $isRaw = false): string
    {
        if ($isRaw) {
            return (string)($value ?? '');
        }
        return Escaper::escapeHtml($value);
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->data[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->data[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->data[$offset] = $value;
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->data[$offset]);
    }
}
