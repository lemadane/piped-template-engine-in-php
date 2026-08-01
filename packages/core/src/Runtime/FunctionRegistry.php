<?php

declare(strict_types=1);

namespace PtePhp\Engine\Runtime;

final class FunctionRegistry
{
    /**
     * @var array<string, callable>
     */
    private static array $functions = [];

    public static function register(string $name, callable $callable): void
    {
        self::$functions[strtolower($name)] = $callable;
    }

    public static function call(string $name, array $args = [], ?RenderContext $context = null): mixed
    {
        $key = strtolower($name);

        if (isset(self::$functions[$key])) {
            return (self::$functions[$key])(...$args);
        }

        return match ($key) {
            'range' => range((int)($args[0] ?? 0), (int)($args[1] ?? 0), (int)($args[2] ?? 1)),
            'count', 'length', 'size' => is_countable($args[0] ?? null) ? count($args[0]) : 0,
            'now' => date($args[0] ?? 'Y-m-d H:i:s'),
            'env' => getenv((string)($args[0] ?? '')) ?: ($args[1] ?? null),
            'dump', 'var_dump' => var_export($args[0] ?? null, true),
            default => null,
        };
    }
}
