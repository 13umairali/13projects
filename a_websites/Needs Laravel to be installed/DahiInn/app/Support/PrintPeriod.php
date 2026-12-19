<?php
// Dahiinn P8.S6 ID-0005 LOCKED R1

namespace App\Support;

use DateTimeImmutable;
use DateTimeZone;

/** The period chosen on a print: today, this month, this year, or a date range. All dates are plain Y-m-d texts. */
class PrintPeriod
{
    public const CHOICES = ['all' => 'All dates', 'today' => 'Today', 'month' => 'This month', 'year' => 'This year', 'range' => 'Date range'];

    /** @return array{0:string,1:string}|null  [from, to] inclusive, or null for "all dates" (or an unusable range). */
    public static function resolve(string $period, string $today, ?string $from = null, ?string $to = null): ?array
    {
        if (!self::isDate($today)) {
            return null;
        }
        $t = new DateTimeImmutable($today, new DateTimeZone('UTC'));
        switch ($period) {
            case 'today':
                return [$today, $today];
            case 'month':
                return [$t->format('Y-m-01'), $t->format('Y-m-t')];
            case 'year':
                return [$t->format('Y-01-01'), $t->format('Y-12-31')];
            case 'range':
                if (!self::isDate((string) $from) && !self::isDate((string) $to)) {
                    return null;
                }
                $a = self::isDate((string) $from) ? (string) $from : (string) $to;
                $b = self::isDate((string) $to) ? (string) $to : (string) $from;
                return $a <= $b ? [$a, $b] : [$b, $a];   // dates typed the wrong way round are put right
        }
        return null;
    }

    public static function isDate(string $v): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) !== 1) {
            return false;
        }
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    public static function label(?array $range, string $period): string
    {
        if ($range === null) {
            return 'All dates';
        }
        $names = ['today' => 'Today', 'month' => 'This month', 'year' => 'This year', 'range' => 'Date range'];
        return ($names[$period] ?? 'Period') . ': ' . ($range[0] === $range[1] ? $range[0] : $range[0] . ' to ' . $range[1]);
    }

    public static function content(string $c): string
    {
        return in_array($c, ['list', 'charts', 'both'], true) ? $c : 'list';
    }
}
