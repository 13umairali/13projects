<?php
// Dahiinn P1.S1 ID-0026 LOCKED R1

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

class Subscription extends DahiinnModel
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return [
            'trial_starts_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'grace_ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'price_minor' => 'integer',
        ];
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }
}
