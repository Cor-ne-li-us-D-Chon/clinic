<?php
/**
 * Array Helper Class
 */
class Arr
{
    public static function get(array $array, string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $array)) {
            return $array[$key];
        }
        // Dot notation
        foreach (explode('.', $key) as $segment) {
            if (!is_array($array) || !array_key_exists($segment, $array)) {
                return $default;
            }
            $array = $array[$segment];
        }
        return $array;
    }

    public static function set(array &$array, string $key, mixed $value): array
    {
        $keys = explode('.', $key);
        $ref  = &$array;
        foreach ($keys as $k) {
            if (!isset($ref[$k]) || !is_array($ref[$k])) {
                $ref[$k] = [];
            }
            $ref = &$ref[$k];
        }
        $ref = $value;
        return $array;
    }

    public static function has(array $array, string $key): bool
    {
        return self::get($array, $key) !== null;
    }

    public static function only(array $array, array $keys): array
    {
        return array_intersect_key($array, array_flip($keys));
    }

    public static function except(array $array, array $keys): array
    {
        return array_diff_key($array, array_flip($keys));
    }

    public static function pluck(array $array, string $key): array
    {
        return array_column($array, $key);
    }

    public static function keyBy(array $array, string $key): array
    {
        $result = [];
        foreach ($array as $item) {
            if (isset($item[$key])) {
                $result[$item[$key]] = $item;
            }
        }
        return $result;
    }

    public static function flatten(array $array, int $depth = PHP_INT_MAX): array
    {
        $result = [];
        array_walk_recursive($array, function ($v) use (&$result) {
            $result[] = $v;
        });
        return $result;
    }

    public static function first(array $array, callable $callback = null): mixed
    {
        if ($callback === null) {
            return !empty($array) ? reset($array) : null;
        }
        foreach ($array as $key => $value) {
            if ($callback($value, $key)) {
                return $value;
            }
        }
        return null;
    }

    public static function groupBy(array $array, string $key): array
    {
        $result = [];
        foreach ($array as $item) {
            $groupKey          = $item[$key] ?? 'unknown';
            $result[$groupKey][] = $item;
        }
        return $result;
    }

    public static function sum(array $array, string $key): float
    {
        return array_sum(array_column($array, $key));
    }

    public static function unique(array $array, string $key): array
    {
        $seen   = [];
        $result = [];
        foreach ($array as $item) {
            $val = $item[$key] ?? null;
            if (!in_array($val, $seen, true)) {
                $seen[]   = $val;
                $result[] = $item;
            }
        }
        return $result;
    }
}
