<?php

declare(strict_types=1);

namespace Jnana\Template;

/** Used by {{{ value }}} in templates. */
final class Escaper
{
    public static function escape(mixed $value): string
    {
        if (is_array($value) || (is_object($value) && !$value instanceof \Stringable)) {
            throw new \InvalidArgumentException('Only text and numbers can be shown with {{{ }}}, ' . get_debug_type($value) . ' given.');
        }

        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
