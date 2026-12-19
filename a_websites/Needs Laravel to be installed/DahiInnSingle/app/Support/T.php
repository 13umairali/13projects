<?php
// Dahiinn P1.S3 ID-0014 LOCKED R8

namespace App\Support;

use App\Models\Language;
use Illuminate\Support\Facades\DB;

/**
 * Screen text in the person's language. English is the default. Fallback chain: person -> language saved in Settings -> English.
 * Texts live in the translations table (editable, with a "needs human review" flag); English is built in as the last resort.
 * Use  T::get('home')  in pages. Unknown keys return the English text or the key itself.
 */
class T
{
    private static array $chain = ['en'];
    private static ?array $db = null;
    private static array $dir = [];

    /** Sets the language chain for this request (first entry = the person's language). */
    public static function setChain(array $codes): void
    {
        $clean = [];
        foreach ($codes as $c) {
            $c = is_string($c) ? trim($c) : '';
            if ($c !== '' && !in_array($c, $clean, true)) {
                $clean[] = $c;
            }
        }
        if (!in_array('en', $clean, true)) {
            $clean[] = 'en';
        }
        self::$chain = $clean;
        self::$db = null;
    }

    public static function chain(): array
    {
        return self::$chain;
    }

    public static function locale(): string
    {
        return self::$chain[0];
    }

    public static function flush(): void
    {
        self::$chain = ['en'];
        self::$db = null;
        self::$dir = [];
    }

    /** ltr or rtl for the person's language. */
    public static function direction(?string $code = null): string
    {
        $code = $code ?? self::locale();
        if (!isset(self::$dir[$code])) {
            try {
                self::$dir[$code] = (string) (Language::query()->where('code', $code)->value('direction') ?: 'ltr');
            } catch (\Throwable $e) {
                self::$dir[$code] = in_array($code, ['ar', 'ur', 'fa', 'ps', 'pa-Arab', 'he'], true) ? 'rtl' : 'ltr';
            }
        }
        return self::$dir[$code];
    }

    private static function load(): void
    {
        if (self::$db !== null) {
            return;
        }
        self::$db = [];
        try {
            foreach (DB::table('translations')->whereIn('locale', self::$chain)->get(['locale', 'text_key', 'text_value']) as $r) {
                self::$db[$r->locale][$r->text_key] = (string) $r->text_value;
            }
        } catch (\Throwable $e) {
            self::$db = [];
        }
    }

    public static function english(): array
    {
        static $en = null;
        if ($en === null) {
            $en = SeedTranslations::all()['en'] ?? [];
        }
        return $en;
    }

    public static function get(string $key, ?string $fallback = null): string
    {
        self::load();
        foreach (self::$chain as $code) {
            $v = self::$db[$code][$key] ?? null;
            if ($v !== null && $v !== '') {
                return $v;
            }
        }
        return self::english()[$key] ?? $fallback ?? $key;
    }

    /** Name of a Home tile. */
    public static function module(string $module): string
    {
        return self::get('mod.' . $module, Modules::label($module));
    }
}
