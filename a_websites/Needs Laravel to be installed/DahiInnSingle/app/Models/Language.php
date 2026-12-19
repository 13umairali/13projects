<?php
// Dahiinn P1.S1 ID-0016 LOCKED R1

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Language extends Model
{
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean', 'needs_review' => 'boolean'];
    }
}
