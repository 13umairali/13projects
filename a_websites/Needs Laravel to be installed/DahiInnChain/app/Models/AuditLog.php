<?php
// Dahiinn P1.S1 ID-0028 LOCKED R1

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Append-only. Updates and deletes are refused. */
class AuditLog extends Model
{
    use HasUuids;

    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new \LogicException('The audit log is append-only: rows cannot be changed.');
        });
        static::deleting(function () {
            throw new \LogicException('The audit log is append-only: rows cannot be deleted.');
        });
    }
}
