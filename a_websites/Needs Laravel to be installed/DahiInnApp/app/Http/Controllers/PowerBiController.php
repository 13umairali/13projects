<?php
// Dahiinn P8.S13 ID-0006 LOCKED R1

namespace App\Http\Controllers;

use App\Services\PowerBiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

/**
 * The keys page (for owners and managers) and the read-only data address that Power BI and Excel call with a key.
 */
class PowerBiController extends Controller
{
    /* ----------------------------------------------------------------- the page */

    public function index(PowerBiService $svc)
    {
        $u = Auth::user();
        abort_unless($svc->allowed($u), 403);
        return view('powerbi.index', $this->pageData($svc));
    }

    public function create(Request $r, PowerBiService $svc)
    {
        $u = Auth::user();
        abort_unless($svc->allowed($u), 403);
        $d = $r->validate([
            'label' => ['nullable', 'string', 'max:80'],
            'days' => ['required', 'integer', 'in:30,90,180,365'],
            'property_id' => ['nullable', 'string', 'max:36'],
            'tables' => ['nullable', 'array'],
            'tables.*' => ['string', 'max:40'],
        ]);
        try {
            $made = $svc->create($u, (string) ($d['label'] ?? ''), (int) $d['days'], (array) ($d['tables'] ?? []), $d['property_id'] ?? null);
        } catch (RuntimeException $e) {
            return redirect()->route('powerbi')->withInput()->with('warn', $e->getMessage());
        }
        $cat = $svc->catalogue();
        $links = [];
        foreach ($made['tables'] as $t) {
            $links[] = ['key' => $t, 'label' => $cat[$t] ?? $t, 'csv' => url('/api/powerbi/' . $t . '.csv') . '?key=' . $made['key'], 'json' => url('/api/powerbi/' . $t . '.json') . '?key=' . $made['key']];
        }
        return response()->view('powerbi.created', ['made' => $made, 'links' => $links, 'base' => url('/api/powerbi')])->header('Cache-Control', 'no-store, private');
    }

    public function revoke(string $id, PowerBiService $svc)
    {
        $u = Auth::user();
        abort_unless($svc->allowed($u), 403);
        $ok = $svc->revoke($u, $id);
        return redirect()->route('powerbi')->with($ok ? 'ok' : 'warn', $ok ? 'The key was revoked. Anything that used it stops at once.' : 'That key was not found.');
    }

    private function pageData(PowerBiService $svc): array
    {
        $u = Auth::user();
        return [
            'tables' => $svc->catalogue(),
            'keys' => $svc->listFor($u),
            'properties' => app(\App\Services\DemoImportService::class)->propertyChoices($u),
        ];
    }

    /* ----------------------------------------------------------------- the data address (no session, only the key) */

    private function authorize(Request $request, PowerBiService $svc): array
    {
        $key = (string) $request->bearerToken();
        if ($key === '') {
            $key = (string) $request->query('key', '');
        }
        $bucket = 'pbi:' . hash('sha256', $key !== '' ? $key : (string) $request->ip());
        if (RateLimiter::tooManyAttempts($bucket, 120)) {
            abort(429, 'Too many requests. Wait a minute.');
        }
        RateLimiter::hit($bucket, 60);
        $found = $svc->resolve($key);
        if (!$found) {
            abort(401, 'The key is missing, wrong, expired or revoked.');
        }
        $svc->touch($found[0]);
        return $found;
    }

    public function tables(Request $request, PowerBiService $svc)
    {
        [$row, $user] = $this->authorize($request, $svc);
        $out = [];
        foreach ($svc->tablesFor($row, $user) as $t => $label) {
            $out[] = ['table' => $t, 'label' => $label, 'columns' => $svc->header($t), 'csv' => url('/api/powerbi/' . $t . '.csv'), 'json' => url('/api/powerbi/' . $t . '.json')];
        }
        return response()->json(['tables' => $out, 'expires_at' => $row->expires_at], 200, ['Cache-Control' => 'no-store']);
    }

    public function table(Request $request, string $table, string $format, PowerBiService $svc)
    {
        [$row, $user] = $this->authorize($request, $svc);
        $allowed = $svc->tablesFor($row, $user);
        if (!isset($allowed[$table])) {
            abort(404, 'This key cannot read that table.');
        }
        $since = (string) $request->query('since', '');
        $since = preg_match('/^\d{4}-\d{2}-\d{2}$/', $since) === 1 ? $since : null;
        $limit = (int) $request->query('limit', PowerBiService::MAX_ROWS);
        $head = $svc->header($table);
        $headers = ['Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff'];

        if ($format === 'json') {
            return response()->stream(function () use ($svc, $row, $user, $table, $since, $limit, $head) {
                echo '[';
                $first = true;
                $svc->rows($row, $user, $table, $since, $limit, function (array $line) use (&$first, $head) {
                    echo ($first ? '' : ',') . json_encode(array_combine($head, $line), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    $first = false;
                });
                echo ']';
            }, 200, $headers + ['Content-Type' => 'application/json; charset=utf-8']);
        }

        return response()->stream(function () use ($svc, $row, $user, $table, $since, $limit, $head) {
            echo "\xEF\xBB\xBF" . $this->csvLine($head);
            $svc->rows($row, $user, $table, $since, $limit, function (array $line) {
                echo $this->csvLine($line);
            });
        }, 200, $headers + ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    private function csvLine(array $cells): string
    {
        $out = [];
        foreach ($cells as $c) {
            $c = (string) $c;
            if ($c !== '' && strpbrk($c[0], "=+-@\t\r") !== false && !is_numeric($c)) {
                $c = "'" . $c;
            }
            $out[] = '"' . str_replace('"', '""', $c) . '"';
        }
        return implode(',', $out) . "\r\n";
    }
}
