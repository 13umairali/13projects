<?php
// Dahiinn P1.S1 ID-0022 LOCKED R1

namespace App\Models;

use App\Models\Concerns\IsPropertyRoot;

class Property extends DahiinnModel
{
    use IsPropertyRoot;

    protected function casts(): array
    {
        return [
            'activated_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'declared_rooms' => 'integer',
        ];
    }

    public function account()
    {
        return $this->belongsTo(HotelAccount::class, 'hotel_account_id')->withoutGlobalScopes();
    }

    public function region()
    {
        return $this->belongsTo(Region::class, 'region_id')->withoutGlobalScopes();
    }

    public function outlets()
    {
        return $this->hasMany(Outlet::class, 'property_id');
    }

    public function departments()
    {
        return $this->hasMany(Department::class, 'property_id');
    }

    public function stores()
    {
        return $this->hasMany(Store::class, 'property_id');
    }

    /** One line address for printed documents (standing rule: documents show the property address). */
    public function fullAddress(): string
    {
        return implode(', ', array_filter([
            $this->address_line1, $this->address_line2, $this->city, $this->state, $this->postal_code, $this->country_code,
        ]));
    }
}
