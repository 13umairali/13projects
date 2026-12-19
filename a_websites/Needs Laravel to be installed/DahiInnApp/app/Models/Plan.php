<?php
// Dahiinn P1.S1 ID-0018 LOCKED R1

namespace App\Models;

class Plan extends DahiinnModel
{
    protected function casts(): array
    {
        return [
            'features' => 'array',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'is_default_value' => 'boolean',
            'price_minor' => 'integer',
        ];
    }
}
