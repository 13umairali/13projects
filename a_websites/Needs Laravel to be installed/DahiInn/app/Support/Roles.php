<?php
// Dahiinn P1.S1 ID-0039 LOCKED R1

namespace App\Support;

/**
 * Role catalogue (section 6 of the master prompt).
 * Rank rule: a person may manage only people ranked below them, inside their own scope.
 * Scopes: platform | network | account | properties | property
 */
class Roles
{
    public static function all(): array
    {
        return [
            'platform_owner'           => ['label' => 'Platform Owner (Original)', 'rank' => 100, 'scope' => 'platform'],
            'platform_staff'           => ['label' => 'Platform Owner (Staff)', 'rank' => 90, 'scope' => 'platform'],
            'network_admin'            => ['label' => 'Network Admin', 'rank' => 80, 'scope' => 'network'],
            'chain_owner'              => ['label' => 'Chain Owner / Group Owner / Hotel Owner', 'rank' => 70, 'scope' => 'account'],

            'regional_manager'         => ['label' => 'Regional Manager', 'rank' => 60, 'scope' => 'properties'],
            'group_accountant'         => ['label' => 'Group Accountant', 'rank' => 60, 'scope' => 'account'],
            'group_purchasing_manager' => ['label' => 'Group Purchasing Manager', 'rank' => 60, 'scope' => 'account'],
            'group_hr_manager'         => ['label' => 'Group HR Manager', 'rank' => 60, 'scope' => 'account'],
            'group_revenue_manager'    => ['label' => 'Group Revenue Manager', 'rank' => 60, 'scope' => 'account'],

            'property_gm'              => ['label' => 'Property General Manager', 'rank' => 50, 'scope' => 'property'],

            'front_office_manager'     => ['label' => 'Front Office Manager', 'rank' => 40, 'scope' => 'property'],
            'housekeeping_supervisor'  => ['label' => 'Housekeeping Supervisor', 'rank' => 40, 'scope' => 'property'],
            'chef_fb_manager'          => ['label' => 'Chef / F&B Manager', 'rank' => 40, 'scope' => 'property'],
            'chief_accountant'         => ['label' => 'Chief Accountant', 'rank' => 40, 'scope' => 'property'],
            'purchasing_officer'       => ['label' => 'Purchasing Officer', 'rank' => 40, 'scope' => 'property'],
            'hr_manager'               => ['label' => 'HR Manager', 'rank' => 40, 'scope' => 'property'],
            'security_manager'         => ['label' => 'Security Manager', 'rank' => 40, 'scope' => 'property'],
            'maintenance_manager'      => ['label' => 'Maintenance Manager', 'rank' => 40, 'scope' => 'property'],
            'transport_manager'        => ['label' => 'Transport Manager', 'rank' => 40, 'scope' => 'property'],
            'marketing_manager'        => ['label' => 'Marketing Manager', 'rank' => 40, 'scope' => 'property'],

            'front_desk_agent'         => ['label' => 'Front Desk Agent', 'rank' => 30, 'scope' => 'property'],
            'cashier'                  => ['label' => 'Cashier', 'rank' => 30, 'scope' => 'property'],
            'housekeeper'              => ['label' => 'Housekeeper', 'rank' => 30, 'scope' => 'property'],
            'storekeeper'              => ['label' => 'Storekeeper', 'rank' => 30, 'scope' => 'property'],
            'waiter'                   => ['label' => 'Waiter', 'rank' => 30, 'scope' => 'property'],
            'cook'                     => ['label' => 'Cook', 'rank' => 30, 'scope' => 'property'],
            'accountant'               => ['label' => 'Accountant', 'rank' => 30, 'scope' => 'property'],
            'hr_officer'               => ['label' => 'HR Officer', 'rank' => 30, 'scope' => 'property'],
            'security_officer'         => ['label' => 'Security Officer', 'rank' => 30, 'scope' => 'property'],
            'driver'                   => ['label' => 'Driver', 'rank' => 30, 'scope' => 'property'],
            'technician'               => ['label' => 'Technician', 'rank' => 30, 'scope' => 'property'],

            'supplier'                 => ['label' => 'Supplier', 'rank' => 20, 'scope' => 'account'],
            'guest'                    => ['label' => 'Guest', 'rank' => 10, 'scope' => 'account'],
        ];
    }

    public static function label(string $key): string
    {
        return self::all()[$key]['label'] ?? $key;
    }

    public static function rankOf(string $key): int
    {
        return (int) (self::all()[$key]['rank'] ?? 0);
    }

    public static function scopeOf(string $key): string
    {
        return self::all()[$key]['scope'] ?? 'property';
    }
}
