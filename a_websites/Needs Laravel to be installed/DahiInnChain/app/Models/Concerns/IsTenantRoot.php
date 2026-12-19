<?php
// Dahiinn P1.S1 ID-0012 LOCKED R1

namespace App\Models\Concerns;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;

/** For hotel_accounts: the tenant IS the row. A network admin sees only the accounts of his network. */
trait IsTenantRoot
{
    public static function bootIsTenantRoot(): void
    {
        static::addGlobalScope('dahiinn_tenant_root', function (Builder $q) {
            $ctx = app(TenantContext::class);
            if ($ctx->isUnrestricted()) {
                return;
            }
            $m = $q->getModel();
            if ($ctx->accountId() !== null) {
                $q->where($m->qualifyColumn('id'), $ctx->accountId());
            } elseif ($ctx->networkId() !== null) {
                $q->where($m->qualifyColumn('partner_network_id'), $ctx->networkId());
            } else {
                $q->whereRaw('1 = 0');
            }
        });
    }
}
