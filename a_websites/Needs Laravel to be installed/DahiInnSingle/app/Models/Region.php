<?php
// Dahiinn P1.S1 ID-0021 LOCKED R1

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

class Region extends DahiinnModel
{
    use BelongsToTenant;

    public function properties()
    {
        return $this->hasMany(Property::class, 'region_id');
    }
}
