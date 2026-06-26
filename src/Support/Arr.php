<?php

namespace Gardi\DcbKit\Support;

final class Arr
{
    /**
     * Read a value by dot path, e.g. Arr::get($payload, 'data.transaction.id').
     * Returns $default if any segment is missing.
     *
     * @param  array<string, mixed>  $array
     */
    public static function get(array $array, string $path, mixed $default = null): mixed
    {
        $value = $array;

        foreach (explode('.', $path) as $segment) {
            if (! is_array($value) || ! array_key_exists($segment, $value)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }
}
