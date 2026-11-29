<?php
/**
 * Date Helper Class
 */
class Date
{
    public static function now(string $format = 'Y-m-d H:i:s'): string
    {
        return date($format);
    }

    public static function today(string $format = 'Y-m-d'): string
    {
        return date($format);
    }

    public static function format(?string $date, string $format = 'd/m/Y'): string
    {
        if (empty($date)) {
            return '—';
        }
        $ts = strtotime($date);
        return $ts !== false ? date($format, $ts) : '—';
    }

    public static function toDbDate(?string $date): ?string
    {
        if (empty($date)) {
            return null;
        }
        $ts = strtotime($date);
        return $ts !== false ? date('Y-m-d', $ts) : null;
    }

    public static function toDbDateTime(?string $datetime): ?string
    {
        if (empty($datetime)) {
            return null;
        }
        $ts = strtotime($datetime);
        return $ts !== false ? date('Y-m-d H:i:s', $ts) : null;
    }

    public static function diff(string $from, string $to = 'now'): \DateInterval
    {
        return date_diff(date_create($from), date_create($to));
    }

    public static function age(string $dob): int
    {
        return (int) self::diff($dob)->y;
    }

    public static function addDays(int $days, string $from = 'today'): string
    {
        return date('Y-m-d', strtotime("{$from} +{$days} days"));
    }

    public static function subDays(int $days, string $from = 'today'): string
    {
        return date('Y-m-d', strtotime("{$from} -{$days} days"));
    }

    public static function isExpired(string $date): bool
    {
        return strtotime($date) < time();
    }

    public static function isPast(string $date): bool
    {
        return strtotime($date) < strtotime('today');
    }

    public static function isFuture(string $date): bool
    {
        return strtotime($date) > time();
    }

    public static function isToday(string $date): bool
    {
        return date('Y-m-d', strtotime($date)) === date('Y-m-d');
    }

    public static function monthsInYear(): array
    {
        return [
            1 => 'January', 2 => 'February', 3 => 'March',
            4 => 'April',   5 => 'May',       6 => 'June',
            7 => 'July',    8 => 'August',    9 => 'September',
            10 => 'October', 11 => 'November', 12 => 'December',
        ];
    }

    public static function daysInMonth(int $month, int $year): int
    {
        return cal_days_in_month(CAL_GREGORIAN, $month, $year);
    }

    public static function weekRange(string $date = 'today'): array
    {
        $ts    = strtotime($date);
        $dow   = (int) date('N', $ts); // 1=Mon, 7=Sun
        $start = date('Y-m-d', strtotime('-' . ($dow - 1) . ' days', $ts));
        $end   = date('Y-m-d', strtotime('+' . (7 - $dow) . ' days', $ts));
        return [$start, $end];
    }
}
