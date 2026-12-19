<?php
// Dahiinn P1.S1 ID-0024 LOCKED R1

namespace App\Models;

use App\Models\Concerns\BelongsToProperty;
use App\Models\Concerns\BelongsToTenant;

class Department extends DahiinnModel
{
    use BelongsToTenant, BelongsToProperty;

    public function property()
    {
        return $this->belongsTo(Property::class, 'property_id')->withoutGlobalScopes();
    }
}
