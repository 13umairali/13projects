<?php
// Dahiinn P1.S1 ID-0020 LOCKED R1

namespace App\Models;

use App\Models\Concerns\IsTenantRoot;

class HotelAccount extends DahiinnModel
{
    use IsTenantRoot;

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'trial_starts_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'discount_percent' => 'integer',
        ];
    }

    public function network()
    {
        return $this->belongsTo(PartnerNetwork::class, 'partner_network_id')->withoutGlobalScopes();
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function properties()
    {
        return $this->hasMany(Property::class, 'hotel_account_id');
    }

    public function regions()
    {
        return $this->hasMany(Region::class, 'hotel_account_id');
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'hotel_account_id');
    }
}
