<?php
/**
 * String Helper Class
 */
class Str
{
    public static function slug(string $text, string $separator = '-'): string
    {
        $text = preg_replace('~[^\pL\d]+~u', $separator, $text);
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
        $text = preg_replace('~[^-\w]+~', '', $text);
        $text = trim($text, $separator);
        $text = preg_replace('~-+~', $separator, $text);
        return strtolower($text ?: 'n-a');
    }

    public static function ucwords(string $text): string
    {
        return mb_convert_case($text, MB_CASE_TITLE, 'UTF-8');
    }

    public static function upper(string $text): string
    {
        return mb_strtoupper($text, 'UTF-8');
    }

    public static function lower(string $text): string
    {
        return mb_strtolower($text, 'UTF-8');
    }

    public static function contains(string $haystack, string $needle): bool
    {
        return str_contains($haystack, $needle);
    }

    public static function startsWith(string $haystack, string $needle): bool
    {
        return str_starts_with($haystack, $needle);
    }

    public static function endsWith(string $haystack, string $needle): bool
    {
        return str_ends_with($haystack, $needle);
    }

    public static function limit(string $text, int $limit = 100, string $end = '...'): string
    {
        if (mb_strlen($text) <= $limit) {
            return $text;
        }
        return rtrim(mb_substr($text, 0, $limit)) . $end;
    }

    public static function random(int $length = 16): string
    {
        return substr(bin2hex(random_bytes($length)), 0, $length);
    }

    public static function mask(string $str, int $start = 0, int $length = 4, string $char = '*'): string
    {
        $masked = str_repeat($char, $length);
        return substr_replace($str, $masked, $start, $length);
    }

    public static function camel(string $text): string
    {
        return lcfirst(str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $text))));
    }

    public static function snake(string $text): string
    {
        return strtolower(preg_replace('/[A-Z]/', '_$0', lcfirst($text)));
    }

    public static function studly(string $text): string
    {
        return str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $text)));
    }

    public static function wordCount(string $text): int
    {
        return str_word_count(strip_tags($text));
    }

    public static function excerpt(string $text, int $words = 30): string
    {
        $wordArr = explode(' ', strip_tags($text));
        if (count($wordArr) <= $words) {
            return $text;
        }
        return implode(' ', array_slice($wordArr, 0, $words)) . '...';
    }
}
