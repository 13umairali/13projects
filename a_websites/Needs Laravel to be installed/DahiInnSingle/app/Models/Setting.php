<?php
// Dahiinn P1.S1 ID-0027 LOCKED R1

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_locked' => 'boolean',
            'effective_from' => 'date',
            'last_reviewed_on' => 'date',
        ];
    }
}
