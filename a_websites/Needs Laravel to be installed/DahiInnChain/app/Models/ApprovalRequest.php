<?php
// Dahiinn P1.S4 ID-0008 LOCKED R2

namespace App\Models;

use App\Models\Concerns\BelongsToProperty;
use App\Models\Concerns\BelongsToTenant;

class ApprovalRequest extends DahiinnModel
{
    use BelongsToTenant, BelongsToProperty;

    protected $table = 'approval_requests';

    protected function casts(): array
    {
        return ['payload' => 'array', 'decided_at' => 'datetime'];
    }
}
