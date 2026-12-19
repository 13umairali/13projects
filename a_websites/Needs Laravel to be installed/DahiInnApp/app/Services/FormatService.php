<?php
// Dahiinn P1.S3 ID-0020 LOCKED R8

namespace App\Services;

use App\Models\User;
use App\Support\SettingsMerge;
use App\Support\T;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Illuminate\Support\Facades\DB;

/**
 * Dates, times and numbers as the person expects to see them.
 * Everything is stored in UTC; it is shown in the person's own time zone:
 * person's zone -> property zone -> chain default -> UTC. Date format, 12/24-hour clock and week start come from Settings.
 */
class FormatService
{
    /** The time zone for a person (IANA name). */
    public function zoneFor(?User $user): string
    {
        $candidates = [];
        if ($user && !empty($user->timezone)) {
            $candidates[] = (string) $user->timezone;
        }
        $c = SettingsMerge::contextIds();
        $pid = $c['property'] ?? ($user->home_property_id ?? null);
        if ($pid) {
            $candidates[] = (string) DB::table('properties')->where('id', $pid)->value('timezone');
        }
        $candidates[] = app(OptionService::class)->get('timezone');
        foreach ($candidates as $z) {
            if ($z !== '' && in_array($z, DateTimeZone::listIdentifiers(), true)) {
                return $z;
            }
        }
        return 'UTC';
    }

    /** Pure: formats a UTC moment. $clock is '24' or '12'. */
    public static function render($utc, string $zone, string $dateFormat, string $clock, bool $withTime = true, bool $withZone = true): string
    {
        if ($utc === null || $utc === '') {
            return '-';
        }
        $d = $utc instanceof DateTimeInterface
            ? DateTimeImmutable::createFromInterface($utc)
            : new DateTimeImmutable((string) $utc, new DateTimeZone('UTC'));
        $d = $d->setTimezone(new DateTimeZone($zone));
        $out = $d->format($dateFormat);
        if ($withTime) {
            $out .= ' ' . $d->format($clock === '12' ? 'g:i a' : 'H:i');
            if ($withZone) {
                $out .= ' ' . $d->format('T');
            }
        }
        return $out;
    }

    public function dateTime($utc, ?User $user = null, bool $withZone = true): string
    {
        $o = app(OptionService::class);
        return self::render($utc, $this->zoneFor($user), $o->get('date_format'), $o->get('clock'), true, $withZone);
    }

    public function date($utc, ?User $user = null): string
    {
        return self::render($utc, $this->zoneFor($user), app(OptionService::class)->get('date_format'), '24', false, false);
    }

    /** Number with the grouping and decimal marks of the person's language (needs the PHP intl extension; plain format otherwise). */
    public function number(float|int $n, int $decimals = 2): string
    {
        if (class_exists(\NumberFormatter::class)) {
            try {
                $f = new \NumberFormatter(str_replace('-', '_', T::locale()), \NumberFormatter::DECIMAL);
                $f->setAttribute(\NumberFormatter::FRACTION_DIGITS, $decimals);
                $s = $f->format($n);
                if ($s !== false) {
                    return $s;
                }
            } catch (\Throwable $e) {
                // fall through
            }
        }
        return number_format((float) $n, $decimals, '.', ',');
    }
}
