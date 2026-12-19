<?php
// Dahiinn P1.S1 ID-0014 LOCKED R1

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

/** Base class: UUID id, soft delete, created_by / updated_by filled automatically. */
abstract class DahiinnModel extends Model
{
    use HasUuids, SoftDeletes;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::creating(function ($m) {
            if (Auth::check()) {
                if (empty($m->created_by)) {
                    $m->created_by = Auth::id();
                }
                $m->updated_by = Auth::id();
            }
        });
        static::updating(function ($m) {
            if (Auth::check()) {
                $m->updated_by = Auth::id();
            }
        });
    }
}
