<?php
// Dahiinn P1.S4 ID-0007 LOCKED R2

namespace App\Models;

use App\Models\Concerns\BelongsToProperty;
use App\Models\Concerns\BelongsToTenant;

/** One row of any register. Plain fields in "data", sensitive fields encrypted in "secure". */
class Record extends DahiinnModel
{
    use BelongsToTenant, BelongsToProperty;

    protected $table = 'records';

    protected function casts(): array
    {
        return ['data' => 'array'];
    }
}
