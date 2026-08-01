<?php

declare(strict_types=1);

namespace PtePhp\Engine\Runtime;

final class Escaper
{
    /**
     * Escape HTML content (default default interpolation strategy).
     */
    public static function escapeHtml(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (!is_string($value)) {
            $value = (string)$value;
        }

        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Escape attribute content.
     */
    public static function escapeAttr(mixed $value): string
    {
        return self::escapeHtml($value);
    }

    /**
     * Escape value for JSON.
     */
    public static function escapeJson(mixed $value): string
    {
        return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Escape value for URL encoding.
     */
    public static function escapeUrl(mixed $value): string
    {
        return rawurlencode((string)$value);
    }
}
