<?php
// Dahiinn P1.S1 ID-0013 LOCKED R1

namespace App\Models\Concerns;

use App\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

/** For properties: the property IS the row. Limited to the allowed (or selected) property ids. */
trait IsPropertyRoot
{
    public static function bootIsPropertyRoot(): void
    {
        static::addGlobalScope('dahiinn_property_root', function (Builder $q) {
            $ctx = app(TenantContext::class);
            if ($ctx->isUnrestricted()) {
                return;
            }
            if ($ctx->accountId() === null) {
                $q->whereRaw('1 = 0');
                return;
            }
            $m = $q->getModel();
            $q->where($m->qualifyColumn('hotel_account_id'), $ctx->accountId())
                ->whereIn($m->qualifyColumn('id'), $ctx->scopedPropertyIds());
        });

        static::creating(function ($model) {
            $ctx = app(TenantContext::class);
            if (empty($model->hotel_account_id) && $ctx->accountId() !== null) {
                $model->hotel_account_id = $ctx->accountId();
            }
            if (!$ctx->isUnrestricted() && (string) $model->hotel_account_id !== (string) $ctx->accountId()) {
                throw new AuthorizationException('Adding a property to another hotel account is blocked.');
            }
        });
    }
}
