<?php
// Dahiinn P1.S3 ID-0016 LOCKED R8

namespace App\Support;

use App\Models\User;
use App\Services\AssistantService;

/**
 * The sections a person may open, with their sub-features, sorted A-Z in the person's language.
 * One list feeds both looks: the Home tiles (tile view) and the left menu (web view).
 */
class Nav
{
    /** @return array<int,array{key:string,label:string,url:string,features:array,phase:string,svg:string,hue:int,count:int}> */
    public static function tree(User $u): array
    {
        $out = [];
        foreach (app(AssistantService::class)->structure($u) as $key => $m) {
            $out[] = [
                'key' => (string) $key,
                'label' => $m['label'],
                'url' => $m['url'],
                'features' => $m['features'],
                'phase' => (string) $m['phase'],
                'svg' => Modules::svg((string) $key),
                'hue' => Modules::hue((string) $key),
                'count' => count($m['features']),
            ];
        }
        return self::sort($out);
    }

    /** Alphabetical order in the person's language (PHP intl collation when it is installed, plain order otherwise). */
    public static function sort(array $items): array
    {
        $coll = null;
        if (class_exists(\Collator::class)) {
            try {
                $coll = new \Collator(str_replace('-', '_', T::locale()));
            } catch (\Throwable $e) {
                $coll = null;
            }
        }
        usort($items, function ($a, $b) use ($coll) {
            return $coll ? (int) $coll->compare($a['label'], $b['label']) : strcmp(mb_strtolower($a['label']), mb_strtolower($b['label']));
        });
        return $items;
    }

    /** Small icons of the look switch and the menu. */
    public static function icon(string $name): string
    {
        $p = [
            'tiles' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
            'web' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16M5.5 8h1.5M5.5 11h1.5M5.5 14h1.5"/>',
            'home' => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/>',
            'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
            'console' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
        ];
        return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
    }
}
