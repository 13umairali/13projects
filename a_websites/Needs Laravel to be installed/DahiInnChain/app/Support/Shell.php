<?php
// Dahiinn P1.S1 ID-0040 LOCKED R1

namespace App\Support;

use App\Models\HotelAccount;
use App\Models\PartnerNetwork;
use App\Models\Property;
use Illuminate\Support\Facades\Auth;

/**
 * Everything the page header needs, computed once per request:
 * the hotel / chain name, the property switcher list and what the current view covers.
 * The queries go through the normal models, so the global scopes apply here too.
 */
class Shell
{
    private static ?array $memo = null;

    public static function data(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        $user = Auth::user();
        $ctx = app(TenantContext::class);

        $title = 'Dahiinn';
        $properties = [];

        if ($user) {
            if ($ctx->isPlatform()) {
                $title = 'Dahiinn Platform Console';
            } elseif ($ctx->accountId() !== null) {
                $account = HotelAccount::query()->find($ctx->accountId());
                $title = $account ? $account->name : 'Dahiinn';
                // The switcher must always list every allowed property, even while one of them is selected.
                $properties = $ctx->runCombined(fn () => Property::query()->orderBy('name')->get(['id', 'name', 'city', 'status'])->all());
            } elseif ($ctx->networkId() !== null) {
                $net = PartnerNetwork::query()->find($ctx->networkId());
                $title = $net ? 'Network: ' . $net->name : 'Dahiinn Network';
            }
        }

        $currentId = $ctx->propertyId() ?? 'all';
        $currentLabel = 'All properties (combined)';
        foreach ($properties as $p) {
            if ((string) $p->id === (string) $ctx->propertyId()) {
                $currentLabel = $p->name . ($p->city ? ' - ' . $p->city : '');
            }
        }
        if (count($properties) === 1) {
            $currentLabel = $properties[0]->name . ($properties[0]->city ? ' - ' . $properties[0]->city : '');
        }

        self::$memo = [
            'user' => $user,
            'title' => $title,
            'properties' => $properties,
            'showSwitcher' => count($properties) > 1,
            'currentId' => $currentId,
            'currentLabel' => $currentLabel,
            'workspace' => $ctx->isWorkspace(),
            'platform' => $ctx->isPlatform(),
        ];
        return self::$memo;
    }
}
