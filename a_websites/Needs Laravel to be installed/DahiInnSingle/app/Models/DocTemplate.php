<?php
// Dahiinn P1.S4 ID-0009 LOCKED R2

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

class DocTemplate extends DahiinnModel
{
    use BelongsToTenant;

    protected $table = 'doc_templates';
}
