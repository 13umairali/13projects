<?php
// Dahiinn P1.S1 ID-0011 LOCKED R1

namespace App\Models\Concerns;

use App\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

/** Rows that carry property_id. A property_id of NULL means a chain-wide row (visible inside the tenant). */
trait BelongsToProperty
{
    public static function bootBelongsToProperty(): void
    {
        static::addGlobalScope('dahiinn_property', function (Builder $q) {
            $ctx = app(TenantContext::class);
            if ($ctx->isUnrestricted()) {
                return;
            }
            if ($ctx->accountId() === null) {
                $q->whereRaw('1 = 0');
                return;
            }
            $col = $q->getModel()->qualifyColumn('property_id');
            $ids = $ctx->scopedPropertyIds();
            $q->where(function (Builder $w) use ($col, $ids) {
                $w->whereIn($col, $ids)->orWhereNull($col);
            });
        });

        static::creating(function ($model) {
            $ctx = app(TenantContext::class);
            if (empty($model->property_id) && $ctx->propertyId() !== null) {
                $model->property_id = $ctx->propertyId();
            }
            if (!empty($model->property_id) && !$ctx->canAccessProperty((string) $model->property_id)) {
                throw new AuthorizationException('Writing into a property you cannot access is blocked.');
            }
        });

        // Moving an existing record to a property the user cannot access is blocked as well.
        static::updating(function ($model) {
            $ctx = app(TenantContext::class);
            if ($ctx->isUnrestricted() || !$model->isDirty('property_id')) {
                return;
            }
            $new = $model->property_id;
            if (!empty($new) && !$ctx->canAccessProperty((string) $new)) {
                throw new AuthorizationException('Moving a record into a property you cannot access is blocked.');
            }
        });
    }
}
