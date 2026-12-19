<?php
// Dahiinn P7.S3 ID-0006 LOCKED R2

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\FeatureService;
use App\Services\FrontDeskService;
use App\Services\PermissionService;
use App\Services\StandardsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Pages of Service Standards (sub-phase 7.3): do an inspection and the scoreboard. The registers are the normal register pages. */
class StandardsController extends Controller
{
    public function __construct(private StandardsService $svc)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'standards', 'standards.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_standards', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function today(): string
    {
        return app(FrontDeskService::class)->today(Auth::user());
    }

    public function inspect(Request $r)
    {
        $this->gate('scores', 'view');
        $lists = Record::query()->where('register', 'standard_checklists')->where('data->active', true)->orderBy('title')->get();
        $pick = (string) $r->query('checklist', '');
        $list = $pick !== '' ? $lists->firstWhere('id', $pick) : null;
        $items = $list ? StandardsService::items((string) ($list->data['items'] ?? '')) : [];
        return view('standards.inspect', ['lists' => $lists, 'list' => $list, 'items' => $items, 'day' => $this->today()]);
    }

    public function save(Request $r)
    {
        $this->gate('scores', 'edit');
        $in = $r->validate(['checklist' => 'required|string|max:40', 'area' => 'required|string|max:80', 'day' => 'required|string|max:10', 'notes' => 'nullable|string|max:500', 'ok' => 'nullable|array', 'ok.*' => 'nullable|string|max:4']);
        $back = redirect()->route('standards.inspect', ['checklist' => $in['checklist']]);
        try {
            $rec = $this->svc->inspect($in['checklist'], (array) ($in['ok'] ?? []), $in['area'], $in['day'], (string) ($in['notes'] ?? ''), Auth::user());
        } catch (\InvalidArgumentException $e) {
            return $back->withInput()->with('warn', $e->getMessage());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $back->withInput()->with('warn', (string) collect($e->errors())->flatten()->first());
        }
        return redirect()->route('records.show', ['register' => 'service_scores', 'id' => $rec->id])->with('ok', 'Inspection saved: ' . $rec->data['percent'] . '%.');
    }

    public function board(Request $r)
    {
        $this->gate('scores', 'view');
        $days = trim((string) $r->query('days', '30'));
        $days = ctype_digit($days) ? (int) $days : 0;
        $from = trim((string) $r->query('from', ''));
        if ($from === '') {
            $from = now()->utc()->modify('-29 days')->format('Y-m-d');
        }
        $data = null;
        $error = null;
        try {
            $data = $this->svc->board($from, $days);
        } catch (\InvalidArgumentException $e) {
            $error = $e->getMessage();
        }
        return view('standards.board', ['from' => $from, 'days' => $days, 'data' => $data, 'error' => $error]);
    }
}
