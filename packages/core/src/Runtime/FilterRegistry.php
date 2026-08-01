<?php

declare(strict_types=1);

namespace PtePhp\Engine\Runtime;

final class FilterRegistry
{
    /**
     * @var array<string, callable>
     */
    private static array $filters = [];

    public static function register(string $name, callable $callable): void
    {
        self::$filters[strtolower($name)] = $callable;
    }

    public static function apply(string $name, mixed $value, array $args = [], ?RenderContext $context = null): mixed
    {
        $key = strtolower($name);

        if (isset(self::$filters[$key])) {
            return (self::$filters[$key])($value, ...$args);
        }

        return match ($key) {
            'upper', 'uppercase' => is_string($value) ? mb_strtoupper($value, 'UTF-8') : $value,
            'lower', 'lowercase' => is_string($value) ? mb_strtolower($value, 'UTF-8') : $value,
            'capitalize', 'ucfirst' => is_string($value) ? ucfirst($value) : $value,
            'trim' => is_string($value) ? trim($value) : $value,
            'default' => ($value === null || $value === '' || $value === false || (is_array($value) && empty($value))) ? ($args[0] ?? '') : $value,
            'join' => is_array($value) ? implode($args[0] ?? ', ', $value) : $value,
            'length', 'count', 'size' => is_countable($value) ? count($value) : (is_string($value) ? mb_strlen($value, 'UTF-8') : 0),
            'first' => is_array($value) ? ($value[array_key_first($value)] ?? null) : (is_string($value) ? mb_substr($value, 0, 1, 'UTF-8') : null),
            'last' => is_array($value) ? ($value[array_key_last($value)] ?? null) : (is_string($value) ? mb_substr($value, -1, 1, 'UTF-8') : null),
            'keys' => is_array($value) ? array_keys($value) : [],
            'values' => is_array($value) ? array_values($value) : [],
            'json', 'json_encode' => json_encode($value, JSON_UNESCAPED_UNICODE),
            'date', 'format_date' => self::formatDate($value, $args[0] ?? 'Y-m-d H:i:s'),
            'escape', 'e' => Escaper::escapeHtml($value),
            'raw' => $value,
            default => $value,
        };
    }

    private static function formatDate(mixed $value, string $format): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format($format);
        }
        if (is_numeric($value)) {
            return date($format, (int)$value);
        }
        if (is_string($value) && $value !== '') {
            $ts = strtotime($value);
            return $ts !== false ? date($format, $ts) : $value;
        }
        return '';
    }
}
