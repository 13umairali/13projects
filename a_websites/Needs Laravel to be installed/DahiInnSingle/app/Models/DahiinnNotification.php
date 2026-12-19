<?php
// Dahiinn P1.S4 ID-0010 LOCKED R2

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** A message for one person. Always read with an explicit user_id filter (see NotificationService). */
class DahiinnNotification extends Model
{
    use HasUuids;

    protected $table = 'dahiinn_notifications';
    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }
}
