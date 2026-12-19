<?php
// Dahiinn P1.S1 ID-0025 LOCKED R1

namespace App\Models;

use App\Models\Concerns\BelongsToProperty;
use App\Models\Concerns\BelongsToTenant;

class Store extends DahiinnModel
{
    use BelongsToTenant, BelongsToProperty;

    public function property()
    {
        return $this->belongsTo(Property::class, 'property_id')->withoutGlobalScopes();
    }
}
