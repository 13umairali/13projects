<?php
// Dahiinn P8.S6 ID-0004 LOCKED R1

namespace App\Services;

use App\Models\User;
use App\Support\Nav;

/**
 * The row of sub-feature tabs shown under the top bar on every page of a section.
 * The section is found from the address of the page: the longest sub-feature address that the page starts with wins,
 * so list, add, edit and print pages of one list all show the tabs of their section, with their own tab marked.
 */
class SubTabService
{
    /** Addresses that belong to no single section (they are shared by several features). */
    private const SHARED = ['/', '/settings', '/account/password'];

    /** @return array{key:string,label:string,url:string,tabs:array<int,array{label:string,url:string,active:bool}>}|null */
    public function forPath(User $u, string $path): ?array
    {
        $path = '/' . trim($path, '/');
        $best = null;
        $bestLen = -1;
        foreach (Nav::tree($u) as $m) {
            $mp = $this->pathOf($m['url']);
            if ($mp !== '' && $this->within($path, $mp) && strlen($mp) > $bestLen) {
                $best = [$m, null];
                $bestLen = strlen($mp);
            }
            foreach ($m['features'] as $f) {
                $fp = $this->pathOf($f['url']);
                if ($fp === '' || in_array($fp, self::SHARED, true)) {
                    continue;
                }
                if ($this->within($path, $fp) && strlen($fp) > $bestLen) {
                    $best = [$m, $fp];
                    $bestLen = strlen($fp);
                }
            }
        }
        if ($best === null || count($best[0]['features']) === 0) {
            return null;
        }
        [$m, $active] = $best;
        $tabs = [['label' => $m['label'], 'url' => $m['url'], 'active' => $active === null]];
        foreach ($m['features'] as $f) {
            $tabs[] = ['label' => $f['label'], 'url' => $f['url'], 'active' => $active !== null && $this->pathOf($f['url']) === $active];
        }
        return ['key' => (string) $m['key'], 'label' => $m['label'], 'url' => $m['url'], 'tabs' => $tabs];
    }

    private function pathOf(string $url): string
    {
        $p = parse_url($url, PHP_URL_PATH);
        return is_string($p) ? '/' . trim($p, '/') : '';
    }

    private function within(string $path, string $base): bool
    {
        return $path === $base || str_starts_with($path, rtrim($base, '/') . '/');
    }
}
