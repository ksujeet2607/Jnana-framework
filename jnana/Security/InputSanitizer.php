<?php

namespace Jnana\Security;

use InvalidArgumentException;

class InputSanitizer
{
    public static function sanitizeString(string $input): string
    {
        return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    }

    public static function sanitizeArray(array $input): array
    {
        return array_map(
            static fn(mixed $value): mixed => is_array($value) ? self::sanitizeArray($value) : (is_string($value) ? self::sanitizeString($value) : $value),
            $input
        );
    }

    public static function validateInt($input): int
    {
        if (filter_var($input, FILTER_VALIDATE_INT) === false) {
            throw new InvalidArgumentException("Invalid integer input.");
        }
        return (int) $input;
    }

}