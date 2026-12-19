<?php
// Dahiinn P1.S3 ID-0021 LOCKED R8

namespace App\Services;

use App\Models\User;
use App\Support\HelpIndex;
use App\Support\Modules;
use App\Support\T;
use Illuminate\Support\Facades\Http;

/**
 * The help assistant (basic, sub-phase 1.3). It answers "where do I find ..." questions about the screens this person may use.
 * It sends the Claude API only the question and the NAMES of the person's allowed sections - never guest, reservation,
 * payment, HR or financial data - and falls back to a built-in keyword help when there is no key or the call fails.
 * Drafting replies, suggesting rates and reports come in sub-phase 7.2; anything with money or messages will need a confirm button.
 */
class AssistantService
{
    /** The question with e-mail addresses, long numbers and long strings of digits removed, cut to 300 characters. */
    public static function clean(string $q): string
    {
        $q = preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', '[e-mail removed]', $q) ?? $q;
        $q = preg_replace('/\+?\d[\d\s().\-]{4,}\d/', '[number removed]', $q) ?? $q;
        $q = trim(preg_replace('/\s+/u', ' ', $q) ?? $q);
        return mb_substr($q, 0, 300);
    }

    /** [module key => ['label' => translated name, 'url' => ..., 'features' => [[label, url|null, built]], 'phase' => x]] for this person. */
    public function structure(User $u): array
    {
        $features = app(FeatureService::class);
        $state = $features->forContext()['modules'];
        $out = [];
        foreach ($features->visibleModules($u) as $m) {
            $meta = Modules::all()[$m];
            $list = [];
            if (!empty($meta['admin'])) {
                $keys = Modules::featureKeys($m);
            } else {
                $keys = $state[$m]['keys'] ?? [];
            }
            foreach ($keys as $k) {
                $label = Modules::features($m)[$k] ?? $k;
                $built = isset(Modules::BUILT[$k]);
                $list[] = ['label' => $label, 'url' => $built ? route(Modules::BUILT[$k]) : route('module.feature', ['module' => $m, 'feature' => substr($k, strlen($m) + 1)]), 'built' => $built];
            }
            $out[$m] = [
                'label' => T::module($m),
                'url' => isset($meta['direct']) ? route($meta['direct']) : route('module.show', ['module' => $m]),
                'features' => $list,
                'phase' => $meta['phase'],
            ];
        }
        return $out;
    }

    /** Items for the keyword help: the fixed topics the person may use, then his modules and sub-features. */
    public function items(User $u, array $structure): array
    {
        $perm = app(PermissionService::class);
        $items = [];
        foreach (HelpIndex::topics() as [$words, $label, $route, $screen]) {
            if ($screen === null || $perm->can($u, $screen, 'view')) {
                $items[] = ['label' => $label, 'words' => implode(' ', $words), 'phrases' => implode('|', array_filter($words, fn ($w) => str_contains($w, ' '))), 'url' => route($route)];
            }
        }
        foreach ($structure as $m) {
            $items[] = ['label' => $m['label'], 'words' => implode(' ', array_column($m['features'], 'label')), 'url' => $m['url']];
            foreach ($m['features'] as $f) {
                $items[] = ['label' => $f['label'], 'words' => $m['label'], 'url' => $f['url']];
            }
        }
        return $items;
    }

    /** The system prompt: rules, language and the list of allowed sections. */
    public function systemPrompt(array $structure, string $languageName): string
    {
        $lines = [];
        foreach ($structure as $m) {
            $names = array_map(fn ($f) => $f['label'] . ($f['built'] ? '' : ' (not available yet, arrives in sub-phase ' . $m['phase'] . ')'), $m['features']);
            $lines[] = '- ' . $m['label'] . ($names ? ': ' . implode('; ', $names) : '');
        }
        return "You are the help assistant of Dahiinn, a hotel management system.\n"
            . "Answer only about the sections listed below. They are the only sections this person may use.\n"
            . "Answer in " . $languageName . ". Use 150 words or fewer. Do not invent features. If a section is marked not available yet, say so.\n"
            . "Do not give legal or tax advice. You cannot see guest, reservation, payment, staff or financial data; if asked for it, say so and name the screen where the person can look it up.\n"
            . "Sections:\n" . implode("\n", $lines);
    }

    /** @return array{answer:string,links:array,source:string} source is 'ai' or 'help' */
    public function ask(User $u, string $question, string $languageName): array
    {
        $q = self::clean($question);
        $structure = $this->structure($u);
        $links = HelpIndex::search($q, $this->items($u, $structure));

        $key = (string) config('dahiinn.anthropic.key', '');
        $plan = app(FeatureService::class)->accountInfo(app(\App\Support\TenantContext::class)->accountId());
        if ($key !== '' && $q !== '' && $plan['ai']) {
            try {
                $res = Http::withHeaders(['x-api-key' => $key, 'anthropic-version' => '2023-06-01'])
                    ->timeout(20)
                    ->post('https://api.anthropic.com/v1/messages', [
                        'model' => (string) config('dahiinn.anthropic.model', 'claude-sonnet-5-5'),
                        'max_tokens' => 500,
                        'system' => $this->systemPrompt($structure, $languageName),
                        'messages' => [['role' => 'user', 'content' => $q]],
                    ]);
                if ($res->successful()) {
                    $text = trim((string) ($res->json('content.0.text') ?? ''));
                    if ($text !== '') {
                        return ['answer' => $text, 'links' => $links, 'source' => 'ai'];
                    }
                }
            } catch (\Throwable $e) {
                // fall back to the built-in help below; the key is never written to a log
            }
        }

        $answer = $links
            ? 'These sections may help:'
            : 'I could not find that in your sections. Try the Settings page, My Account or the tiles on Home.';
        return ['answer' => $answer, 'links' => $links, 'source' => 'help'];
    }
}
