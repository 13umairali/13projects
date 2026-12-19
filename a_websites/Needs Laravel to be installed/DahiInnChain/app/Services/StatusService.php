<?php
// Dahiinn P1.S1 ID-0033 LOCKED R1

namespace App\Services;

use App\Models\Property;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * One place for status actions on users, networks, hotel accounts and properties:
 * activate, deactivate, suspend, block, remove (soft delete) and restore.
 * Users: you may only act on people ranked below you, never on yourself.
 */
class StatusService
{
    public const STATUSES = ['active', 'inactive', 'suspended', 'blocked'];
    public const ACTIONS = ['activate' => 'active', 'deactivate' => 'inactive', 'suspend' => 'suspended', 'block' => 'blocked'];

    private const PREFIX = ['hotel_accounts' => 'hotel', 'properties' => 'property', 'users' => 'user', 'partner_networks' => 'network'];
    private const VERB = ['active' => 'activated', 'inactive' => 'deactivated', 'suspended' => 'suspended', 'blocked' => 'blocked'];

    public function __construct(private AuditService $audit, private EventService $events)
    {
    }

    private function guardUser(Model $m, ?User $actor): void
    {
        if ($m instanceof User && $actor) {
            if ((string) $actor->id === (string) $m->id) {
                throw new AuthorizationException('Nobody changes their own status.');
            }
            if ($actor->rank <= $m->rank) {
                throw new AuthorizationException('You can only manage people ranked below you.');
            }
        }
    }

    private function accountIdOf(Model $m): ?string
    {
        return $m->getTable() === 'hotel_accounts' ? (string) $m->getKey() : ($m->hotel_account_id ?? null);
    }

    private function propertyIdOf(Model $m): ?string
    {
        return $m instanceof Property ? (string) $m->getKey() : ($m->property_id ?? null);
    }

    public function change(Model $m, string $status, ?string $reason = null, ?User $actor = null): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Unknown status "' . $status . '".');
        }
        $this->guardUser($m, $actor);

        $old = $m->status;
        $m->status = $status;
        $m->status_reason = $status === 'active' ? null : $reason;
        if ($m instanceof Property) {
            if ($status === 'active') {
                $m->activated_at = now()->utc();
                $m->deactivated_at = null;
            } else {
                $m->deactivated_at = now()->utc();
            }
        }
        $m->save();

        $name = (self::PREFIX[$m->getTable()] ?? $m->getTable()) . '.' . self::VERB[$status];
        $this->audit->log($name, $m, ['from' => $old, 'to' => $status, 'reason' => $reason], $this->accountIdOf($m), $this->propertyIdOf($m));
        $this->events->record($name, ['id' => (string) $m->getKey(), 'from' => $old, 'to' => $status], $this->accountIdOf($m), $this->propertyIdOf($m));
    }

    public function remove(Model $m, ?User $actor = null): void
    {
        $this->guardUser($m, $actor);
        $m->delete();
        $this->audit->log((self::PREFIX[$m->getTable()] ?? $m->getTable()) . '.removed', $m, [], $this->accountIdOf($m), $this->propertyIdOf($m));
    }

    public function restore(Model $m, ?User $actor = null): void
    {
        $this->guardUser($m, $actor);
        $m->restore();
        $this->audit->log((self::PREFIX[$m->getTable()] ?? $m->getTable()) . '.restored', $m, [], $this->accountIdOf($m), $this->propertyIdOf($m));
    }

    /** Returns a clear reason text when this user may not sign in, or null when everything is fine. Platform users: own status only. */
    public function loginBlockReason(User $u): ?string
    {
        if ($u->status !== 'active') {
            return 'Your account is ' . $u->status . ($u->status_reason ? ': ' . $u->status_reason : '.');
        }
        if ($u->scope === 'platform') {
            return null;
        }

        if ($u->scope === 'network' && $u->partner_network_id) {
            $n = DB::table('partner_networks')->where('id', $u->partner_network_id)->first();
            if (!$n || $n->deleted_at !== null) {
                return 'Your partner network was removed.';
            }
            if ($n->status !== 'active') {
                return 'Your partner network is ' . $n->status . ($n->status_reason ? ': ' . $n->status_reason : '.');
            }
        }

        if ($u->hotel_account_id) {
            $a = DB::table('hotel_accounts')->where('id', $u->hotel_account_id)->first();
            if (!$a || $a->deleted_at !== null) {
                return 'Your hotel account was removed.';
            }
            if ($a->status !== 'active') {
                return 'Your hotel account is ' . $a->status . ($a->status_reason ? ': ' . $a->status_reason : '.');
            }
        }

        if ($u->scope === 'property' && $u->home_property_id) {
            $p = DB::table('properties')->where('id', $u->home_property_id)->first();
            if (!$p || $p->deleted_at !== null) {
                return 'Your property was removed.';
            }
            if ($p->status !== 'active') {
                return 'Your property is ' . $p->status . ($p->status_reason ? ': ' . $p->status_reason : '.');
            }
        }
        return null;
    }
}
