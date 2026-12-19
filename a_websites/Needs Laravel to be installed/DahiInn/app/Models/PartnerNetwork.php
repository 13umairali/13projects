<?php
// Dahiinn P1.S1 ID-0019 LOCKED R1

namespace App\Models;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;

class PartnerNetwork extends DahiinnModel
{
    protected static function booted(): void
    {
        parent::booted();

        // A network admin sees only his own network. Other tenant users see no networks at all.
        static::addGlobalScope('dahiinn_network', function (Builder $q) {
            $ctx = app(TenantContext::class);
            if ($ctx->isUnrestricted()) {
                return;
            }
            if ($ctx->networkId() !== null) {
                $q->where($q->getModel()->qualifyColumn('id'), $ctx->networkId());
            } else {
                $q->whereRaw('1 = 0');
            }
        });
    }

    public function hotels()
    {
        return $this->hasMany(HotelAccount::class, 'partner_network_id');
    }
}
