<?php
// Dahiinn P1.S3 ID-0017 LOCKED R8

namespace App\Support;

/**
 * The built-in keyword help (used when there is no API key, the assistant is off in AI mode, or the call fails).
 * It only ever points to screens the person may open.
 */
class HelpIndex
{
    /** Topics that exist from sub-phases 1.1 to 1.3: [keywords, label, route, screen needed (null = everybody)]. */
    public static function topics(): array
    {
        return [
            [['password', 'passwords', 'forgot', 'change password', 'sign in', 'login', 'log in'], 'Change Password', 'account.password', null],
            [['account', 'profile', 'name', 'email', 'phone', 'language', 'time zone', 'timezone', 'theme', 'dark', 'light'], 'My Account (language, time zone, theme)', 'account.show', null],
            [['settings', 'preset', 'tree', 'features', 'tick', 'lock', 'locked', 'option', 'options', 'default'], 'Settings (features, presets and options)', 'settings.index', 'settings'],
            [['user', 'users', 'staff', 'employee', 'person', 'people', 'add user', 'status', 'block', 'suspend'], 'Users & Access', 'access.users.index', 'users'],
            [['role', 'roles', 'permission', 'permissions', 'access', 'rights', 'who can'], 'Roles & Permissions', 'access.roles.index', 'roles'],
            [['history', 'sign-in', 'signin', 'logins', 'devices', 'ip'], 'Sign-in history', 'access.history.index', 'login_history'],
            [['property', 'properties', 'hotel', 'hotels', 'branch', 'chain', 'outlet', 'department', 'store'], 'Chain & Properties', 'properties.index', 'properties'],
        ];
    }

    /** @param array<int,array{label:string,words:string,url:string}> $items extra searchable items (modules and sub-features) */
    public static function search(string $question, array $items, int $limit = 3): array
    {
        $q = mb_strtolower($question);
        $tokens = array_values(array_unique(array_filter(preg_split('/[^\p{L}\p{N}\-]+/u', $q) ?: [], fn ($t) => mb_strlen($t) >= 3)));
        $scored = [];
        foreach ($items as $it) {
            $hay = mb_strtolower($it['label'] . ' ' . $it['words']);
            $score = 0;
            foreach ($tokens as $t) {
                if (mb_strpos($hay, $t) !== false) {
                    $score += mb_strpos(mb_strtolower($it['label']), $t) !== false ? 3 : 1;
                }
            }
            foreach (explode('|', (string) ($it['phrases'] ?? '')) as $ph) {
                if ($ph !== '' && mb_strpos($q, $ph) !== false) {
                    $score += 4;
                }
            }
            if ($score > 0) {
                $scored[] = [$score, $it];
            }
        }
        usort($scored, fn ($a, $b) => $b[0] <=> $a[0]);
        return array_map(fn ($s) => ['label' => $s[1]['label'], 'url' => $s[1]['url']], array_slice($scored, 0, $limit));
    }
}
