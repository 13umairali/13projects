<?php
// Dahiinn P8.S12 ID-0004 LOCKED R1

namespace App\Http\Controllers;

use App\Services\DemoCloneService;
use App\Support\Modules;
use App\Support\Registers;
use App\Support\Roles;
use Illuminate\Support\Facades\DB;

/**
 * The public operating guide (a page and a file to download) and the two demo lists (people with roles, staff register) as CSV.
 * Nothing here is private: the lists come from the demo hotel, which holds invented people, and no password is ever in them.
 */
class GuideController extends Controller
{
    public function page(DemoCloneService $demo)
    {
        return view('public.guide', $this->data($demo, false));
    }

    public function file(DemoCloneService $demo)
    {
        $html = view('public.guide_file', $this->data($demo, true))->render();
        return response($html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="Dahiinn-operating-guide.html"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function demoPeople(DemoCloneService $demo)
    {
        $T = $demo->templateAccountId();
        abort_unless($T, 404, 'The demo hotel has not been built yet.');
        $rows = [['Name', 'Role', 'Works at', 'Level', 'How to enter']];
        $users = DB::table('users')->where('hotel_account_id', $T)->whereNull('deleted_at')->where('status', 'active')->orderByDesc('rank')->orderBy('name')->get(['name', 'role_key', 'scope', 'rank']);
        foreach ($users as $u) {
            $rows[] = [
                (string) $u->name,
                Roles::label((string) $u->role_key),
                $u->scope === 'account' ? 'The whole hotel' : ($u->scope === 'properties' ? 'Chosen properties' : 'One property'),
                (string) $u->rank,
                'Open the Login page, press the Demo hotel tab and choose "Enter as ..." for this person. No password is needed.',
            ];
        }
        return $this->csv('Dahiinn-demo-people.csv', $rows);
    }

    public function demoStaff(DemoCloneService $demo)
    {
        $T = $demo->templateAccountId();
        abort_unless($T, 404, 'The demo hotel has not been built yet.');
        $def = Registers::get('staff_members');
        $want = ['code', 'name', 'department', 'designation', 'join_date', 'phone', 'email', 'status'];
        $fields = [];
        foreach ($def['parsed'] as $f) {
            if (in_array($f['name'], $want, true)) {
                $fields[$f['name']] = $f;
            }
        }
        $head = [];
        foreach ($want as $w) {
            if (isset($fields[$w])) {
                $head[] = $fields[$w]['label'];
            }
        }
        $rows = [$head];
        $q = DB::table('records')->where('hotel_account_id', $T)->where('register', 'staff_members')->whereNull('deleted_at')->orderBy('title')->limit(2000);
        foreach ($q->get(['data']) as $r) {
            $d = (array) json_decode((string) $r->data, true);
            $line = [];
            foreach ($want as $w) {
                if (!isset($fields[$w])) {
                    continue;
                }
                $v = $d[$w] ?? '';
                $v = is_scalar($v) ? (string) $v : '';
                if (!empty($fields[$w]['options']) && isset($fields[$w]['options'][$v])) {
                    $v = (string) $fields[$w]['options'][$v];
                }
                $line[] = $v;
            }
            $rows[] = $line;
        }
        return $this->csv('Dahiinn-demo-staff.csv', $rows);
    }

    private function csv(string $name, array $rows)
    {
        $out = "\xEF\xBB\xBF";
        foreach ($rows as $row) {
            $cells = [];
            foreach ($row as $c) {
                $c = (string) $c;
                if ($c !== '' && strpbrk($c[0], "=+-@\t\r") !== false) {
                    $c = "'" . $c;
                }
                $cells[] = '"' . str_replace('"', '""', $c) . '"';
            }
            $out .= implode(',', $cells) . "\r\n";
        }
        return response($out, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function data(DemoCloneService $demo, bool $standalone): array
    {
        $modules = [];
        foreach (Modules::all() as $key => $m) {
            $modules[$key] = ['label' => $m['label'], 'features' => $m['features'] ?? [], 'admin' => !empty($m['admin'])];
        }
        $roles = [];
        foreach (Roles::all() as $key => $r) {
            if (($r['scope'] ?? '') === 'platform') {
                continue;
            }
            $roles[] = ['label' => (string) $r['label'], 'rank' => (int) $r['rank'], 'scope' => (string) $r['scope']];
        }
        usort($roles, fn ($a, $b) => [$b['rank'], $a['label']] <=> [$a['rank'], $b['label']]);
        $built = false;
        try {
            $built = (bool) $demo->templateAccountId() && $demo->enabled();
        } catch (\Throwable $e) {
            $built = false;
        }
        return ['standalone' => $standalone, 'modules' => $modules, 'roles' => $roles, 'demoReady' => $built, 'hours' => $demo->resetHours()];
    }
}
