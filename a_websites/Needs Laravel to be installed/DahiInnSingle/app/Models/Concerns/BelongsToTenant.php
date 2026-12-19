<?php
// Dahiinn P1.S1 ID-0010 LOCKED R1

namespace App\Models\Concerns;

use App\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

/** Rows that carry hotel_account_id (the tenant id). Fail-closed outside a tenant. */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('dahiinn_tenant', function (Builder $q) {
            $ctx = app(TenantContext::class);
            if ($ctx->isUnrestricted()) {
                return;
            }
            if ($ctx->accountId() === null) {
                $q->whereRaw('1 = 0');
                return;
            }
            $q->where($q->getModel()->qualifyColumn('hotel_account_id'), $ctx->accountId());
        });

        static::creating(function ($model) {
            $ctx = app(TenantContext::class);
            if (empty($model->hotel_account_id) && $ctx->accountId() !== null) {
                $model->hotel_account_id = $ctx->accountId();
            }
            if (!$ctx->isUnrestricted() && (string) $model->hotel_account_id !== (string) $ctx->accountId()) {
                throw new AuthorizationException('Writing into another hotel account is blocked.');
            }
        });

        // An existing record can never be moved to another hotel account (only system code may do that).
        static::updating(function ($model) {
            $ctx = app(TenantContext::class);
            if (!$ctx->isUnrestricted() && $model->isDirty('hotel_account_id')) {
                throw new AuthorizationException('Moving a record to another hotel account is blocked.');
            }
        });
    }
}
