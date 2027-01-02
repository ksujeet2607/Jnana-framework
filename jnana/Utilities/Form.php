<?php
namespace Jnana\Utilities;

class Form
{
    public static function input(string $name, string $type = 'text', array $attributes = [], mixed $model = null): string
    {
        $value = self::value($name, $model);

        $attrString = '';
        $name = self::escape($name);
        foreach ($attributes as $k => $v) {
            $attrString .= " $k=\"" . self::escape($v) . "\"";
        }

        $type = self::escape($type);
        return "<input type=\"$type\" name=\"$name\" value=\"$value\"$attrString>";
    }

    /** What was typed before, or the value of the model; safe to print. */
    private static function value(string $name, mixed $model): string
    {
        if (has_old($name)) {
            $old = old($name); // Already escaped.
            return is_scalar($old) ? (string) $old : '';
        }

        $value = $model ? self::getModelValue($model, $name) : '';
        if ($value instanceof \DateTimeInterface) {
            $value = $value->format('Y-m-d');
        }

        return is_scalar($value) || $value instanceof \Stringable ? self::escape($value) : '';
    }

    private static function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    protected static function getModelValue(mixed $model, string $field): mixed
    {
        $method = 'get' . str_replace(' ', '', ucwords(str_replace(['_', '-'], ' ', $field)));
        if (is_array($model)) {
            return $model[$field] ?? '';
        }
        return method_exists($model, $method) ? $model->$method() : ($model->$field ?? '');
    }

    public static function textarea(string $name, array $attributes = [], mixed $model = null): string
    {
        $value = self::value($name, $model);

        $attrString = '';
        $name = self::escape($name);
        foreach ($attributes as $k => $v) {
            $attrString .= " $k=\"" . self::escape($v) . "\"";
        }

        return "<textarea name=\"$name\"$attrString>$value</textarea>";
    }

}
