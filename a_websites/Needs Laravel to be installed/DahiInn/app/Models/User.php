<?php
// Dahiinn P1.S2 ID-0017 LOCKED R1

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Auth;

class User extends Authenticatable
{
    use HasUuids, SoftDeletes;

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'rank' => 'integer',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'locked_until' => 'datetime',
            'failed_login_count' => 'integer',
            'email_verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function ($m) {
            if (Auth::check() && empty($m->created_by)) {
                $m->created_by = Auth::id();
            }
        });
        static::updating(function ($m) {
            if (Auth::check()) {
                $m->updated_by = Auth::id();
            }
        });
    }

    public function isPlatformOwner(): bool
    {
        return $this->scope === 'platform' && $this->rank >= 90;
    }

    public function isOriginalOwner(): bool
    {
        return $this->scope === 'platform' && $this->rank >= 100;
    }

    public function outranks(User $other): bool
    {
        return $this->rank > $other->rank;
    }

    public function account()
    {
        return $this->belongsTo(HotelAccount::class, 'hotel_account_id')->withoutGlobalScopes();
    }

    /** The home property, read without the tenant scope (the caller has already decided that this person may be shown). */
    public function homeProperty()
    {
        return $this->belongsTo(Property::class, 'home_property_id')->withoutGlobalScopes();
    }

    /** Assigned properties (several-property roles), read without the tenant scope. */
    public function accessProperties()
    {
        return $this->belongsToMany(Property::class, 'user_property_access', 'user_id', 'property_id')->withoutGlobalScopes();
    }
}
