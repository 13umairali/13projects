<?php
// Dahiinn P1.S1 ID-0034 LOCKED R1

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Plan limits for properties, rooms and users. A NULL limit means unlimited. */
class PlanLimitService
{
    public function limits(string $accountId): array
    {
        $plan = DB::table('hotel_accounts as a')
            ->leftJoin('plans as p', 'p.id', '=', 'a.plan_id')
            ->where('a.id', $accountId)
            ->first(['p.name', 'p.max_properties', 'p.max_rooms', 'p.max_users']);

        return [
            'plan' => $plan->name ?? null,
            'properties' => $plan->max_properties ?? null,
            'rooms' => $plan->max_rooms ?? null,
            'users' => $plan->max_users ?? null,
        ];
    }

    public function usage(string $accountId): array
    {
        return [
            'properties' => DB::table('properties')->where('hotel_account_id', $accountId)->whereNull('deleted_at')->count(),
            'rooms' => (int) DB::table('properties')->where('hotel_account_id', $accountId)->whereNull('deleted_at')->sum('declared_rooms'),
            'users' => DB::table('users')->where('hotel_account_id', $accountId)->whereNull('deleted_at')->count(),
        ];
    }

    public function assertCanAddProperty(string $accountId): void
    {
        $limit = $this->limits($accountId)['properties'];
        $used = $this->usage($accountId)['properties'];
        if ($limit !== null && $used >= (int) $limit) {
            throw new RuntimeException('Your plan allows ' . $limit . ' propert' . ($limit == 1 ? 'y' : 'ies') . ' and you already have ' . $used . '. Upgrade the plan to add more.');
        }
    }

    public function assertCanAddUser(string $accountId): void
    {
        $limit = $this->limits($accountId)['users'];
        $used = $this->usage($accountId)['users'];
        if ($limit !== null && $used >= (int) $limit) {
            throw new RuntimeException('Your plan allows ' . $limit . ' users and you already have ' . $used . '. Upgrade the plan to add more.');
        }
    }
}
