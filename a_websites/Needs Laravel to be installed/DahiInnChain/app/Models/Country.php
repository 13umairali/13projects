<?php
// Dahiinn P1.S1 ID-0017 LOCKED R1

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'timezones' => 'array',
            'languages' => 'array',
            'tax_defaults' => 'array',
            'emergency_numbers' => 'array',
            'payment_defaults' => 'array',
            'verify_required' => 'boolean',
            'last_reviewed_on' => 'date',
        ];
    }
}
