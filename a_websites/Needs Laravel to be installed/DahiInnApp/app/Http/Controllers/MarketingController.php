<?php
// Dahiinn P5.S6 ID-0006 LOCKED R1

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\FeatureService;
use App\Services\FrontDeskService;
use App\Services\MarketingService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Buttons and pages of Marketing (sub-phase 5.6). The registers are the normal register pages. */
class MarketingController extends Controller
{
    public function __construct(private MarketingService $svc)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'marketing', 'marketing.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_marketing', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function rec(string $register, string $id): Record
    {
        return Record::query()->where('register', $register)->findOrFail($id);
    }

    public function promo(Request $r)
    {
        $this->gate('promotions', 'view');
        $today = app(FrontDeskService::class)->today(Auth::user());
        $result = null;
        $code = trim((string) $r->query('code', ''));
        $nights = max(0, (int) $r->query('nights', 1));
        $date = (string) $r->query('date', '') !== '' ? (string) $r->query('date') : $today;
        if ($code !== '') {
            $ok = \DateTimeImmutable::createFromFormat('Y-m-d', $date);
            $result = $ok && $ok->format('Y-m-d') === $date
                ? $this->svc->promoCheck($code, $nights, $date)
                : ['ok' => false, 'message' => 'Write the date as year-month-day.', 'promo' => null];
        }
        return view('marketing.promo', ['code' => $code, 'nights' => $nights, 'date' => $date, 'result' => $result]);
    }

    public function widget()
    {
        $this->gate('website_widget', 'view');
        $w = Record::query()->where('register', 'widget_settings')->first();
        $promo = $w && !empty($w->data['promotion']) ? Record::query()->where('register', 'promotions')->find($w->data['promotion']) : null;
        return view('marketing.widget', ['w' => $w, 'promo' => $promo, 'svc' => $this->svc, 'today' => app(FrontDeskService::class)->today(Auth::user())]);
    }

    public function segment(string $id)
    {
        $this->gate('segments', 'view');
        $s = $this->rec('segments', $id);
        return view('marketing.segment', ['seg' => $s, 'members' => $this->svc->membersOf($s)]);
    }

    public function campaignDo(Request $r, string $id, string $do)
    {
        $this->gate('campaigns', 'edit');
        $in = $r->validate(['note' => 'nullable|string|max:500']);
        $c = $this->rec('campaigns', $id);
        $u = Auth::user();
        $go = redirect()->route('records.show', ['register' => 'campaigns', 'id' => $id]);
        try {
            match ($do) {
                'schedule' => $this->svc->campSchedule($c, $u),
                'send' => $this->svc->campSend($c, $u),
                default => $this->svc->campCancel($c, $in['note'] ?? null, $u),
            };
        } catch (\InvalidArgumentException $e) {
            return $go->with('warn', $e->getMessage());
        }
        return $go->with('ok', ['schedule' => 'The campaign is scheduled.', 'send' => 'The campaign is recorded as sent.', 'cancel' => 'The campaign is cancelled.'][$do]);
    }

    public function postDo(Request $r, string $id, string $do)
    {
        $this->gate('social_posts', 'edit');
        $in = $r->validate(['note' => 'nullable|string|max:500']);
        $p = $this->rec('social_posts', $id);
        $u = Auth::user();
        $go = redirect()->route('records.show', ['register' => 'social_posts', 'id' => $id]);
        try {
            match ($do) {
                'schedule' => $this->svc->postSchedule($p, $u),
                'posted' => $this->svc->postPosted($p, $u),
                default => $this->svc->postCancel($p, $in['note'] ?? null, $u),
            };
        } catch (\InvalidArgumentException $e) {
            return $go->with('warn', $e->getMessage());
        }
        return $go->with('ok', ['schedule' => 'The post is scheduled.', 'posted' => 'The post is marked as posted.', 'cancel' => 'The post is cancelled.'][$do]);
    }
}
