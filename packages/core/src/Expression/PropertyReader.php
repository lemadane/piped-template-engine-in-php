<?php

declare(strict_types=1);

namespace PtePhp\Engine\Expression;

use PtePhp\Engine\Exception\TemplateRuntimeException;

final class PropertyReader
{
    /**
     * Safely read a property, array key, or method from a target value.
     */
    public static function read(mixed $target, string $property): mixed
    {
        if (str_ends_with($property, '()')) {
            $methodName = substr($property, 0, -2);
            return self::callMethod($target, $methodName);
        }

        if ($target === null) {
            return null;
        }

        // Array lookup
        if (is_array($target)) {
            return $target[$property] ?? null;
        }

        // ArrayAccess
        if ($target instanceof \ArrayAccess) {
            return $target->offsetExists($property) ? $target[$property] : null;
        }

        // Object lookup
        if (is_object($target)) {
            // 1. Property check
            if (isset($target->$property) || property_exists($target, $property)) {
                return $target->$property;
            }

            // 2. Exact method match e.g. getName() or name()
            if (method_exists($target, $property)) {
                return $target->$property();
            }

            // 3. Getter method match e.g. getName()
            $getter = 'get' . ucfirst($property);
            if (method_exists($target, $getter)) {
                return $target->$getter();
            }

            // 4. Is check e.g. isActive()
            $isser = 'is' . ucfirst($property);
            if (method_exists($target, $isser)) {
                return $target->$isser();
            }

            // 5. Has check e.g. hasPermission()
            $haser = 'has' . ucfirst($property);
            if (method_exists($target, $haser)) {
                return $target->$haser();
            }
        }

        return null;
    }

    /**
     * Call a method on a target object with arguments.
     */
    public static function callMethod(mixed $target, string $method, array $args = []): mixed
    {
        if ($target === null || !is_object($target)) {
            throw new TemplateRuntimeException("Cannot call method '{$method}' on null or non-object.");
        }

        if (method_exists($target, $method)) {
            return $target->$method(...$args);
        }

        $getter = 'get' . ucfirst($method);
        if (method_exists($target, $getter)) {
            return $target->$getter(...$args);
        }

        throw new TemplateRuntimeException("Method '{$method}' does not exist on object " . get_class($target));
    }
}
