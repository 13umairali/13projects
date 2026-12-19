<?php
// Dahiinn P1.S4 ID-0048 LOCKED R2

namespace App\Support;

/**
 * What each role may do before anybody changes anything: [screen => [actions]].
 * The reach (property scope) of a default permission is the widest reach the role has.
 * An owner can change these per role and per person on the Roles & Permissions screen; those changes are
 * stored as grants (see PermissionService) and never edit this file.
 * Module tiles (sub-phase 1.3): each role gets the modules of its job, in one of four levels (full, manager, staff, read).
 */
class PermissionDefaults
{
    private const LEVELS = [
        'full' => ['view', 'add', 'edit', 'delete', 'approve', 'print', 'export', 'import'],
        'mgr' => ['view', 'add', 'edit', 'approve', 'print', 'export'],
        'staff' => ['view', 'add', 'edit', 'print'],
        'read' => ['view', 'print', 'export'],
    ];

    /** role => [module => level]. Chain owners hold everything and are not listed. */
    public static function moduleMap(): array
    {
        $operational = ['accounting', 'banquets', 'billing', 'channel', 'front_desk', 'guests', 'housekeeping', 'hr', 'inventory', 'kitchen', 'maintenance', 'marketing', 'messages', 'purchasing', 'reports', 'reservations', 'revenue', 'rooms', 'security', 'standards', 'spa', 'transport'];

        $gm = [];
        foreach ($operational as $m) {
            $gm[$m] = 'full';
        }
        $gm['profile'] = 'full';
        $gm['activity'] = 'read';

        $regional = [];
        foreach ($operational as $m) {
            $regional[$m] = 'read';
        }

        return [
            'property_gm' => $gm,
            'regional_manager' => $regional,
            'group_accountant' => ['accounting' => 'mgr', 'billing' => 'read', 'reports' => 'read', 'messages' => 'staff'],
            'group_purchasing_manager' => ['purchasing' => 'mgr', 'inventory' => 'read', 'reports' => 'read', 'messages' => 'staff'],
            'group_hr_manager' => ['hr' => 'mgr', 'messages' => 'staff'],
            'group_revenue_manager' => ['revenue' => 'mgr', 'rooms' => 'read', 'reservations' => 'read', 'channel' => 'read', 'reports' => 'read', 'messages' => 'staff'],

            'front_office_manager' => ['front_desk' => 'mgr', 'reservations' => 'mgr', 'guests' => 'mgr', 'billing' => 'mgr', 'rooms' => 'mgr', 'housekeeping' => 'read', 'reports' => 'read', 'messages' => 'staff'],
            'housekeeping_supervisor' => ['housekeeping' => 'mgr', 'messages' => 'staff'],
            'chef_fb_manager' => ['kitchen' => 'mgr', 'banquets' => 'mgr', 'inventory' => 'staff', 'purchasing' => 'staff', 'messages' => 'staff'],
            'chief_accountant' => ['accounting' => 'mgr', 'billing' => 'mgr', 'reports' => 'read', 'purchasing' => 'read', 'inventory' => 'read', 'messages' => 'staff'],
            'purchasing_officer' => ['purchasing' => 'mgr', 'inventory' => 'staff', 'messages' => 'staff'],
            'hr_manager' => ['hr' => 'mgr', 'messages' => 'staff'],
            'security_manager' => ['security' => 'mgr', 'messages' => 'staff'],
            'maintenance_manager' => ['maintenance' => 'mgr', 'messages' => 'staff'],
            'transport_manager' => ['transport' => 'mgr', 'messages' => 'staff'],
            'marketing_manager' => ['marketing' => 'mgr', 'guests' => 'read', 'messages' => 'staff'],

            'front_desk_agent' => ['front_desk' => 'staff', 'reservations' => 'staff', 'guests' => 'staff', 'billing' => 'staff', 'messages' => 'staff'],
            'cashier' => ['billing' => 'staff', 'messages' => 'staff'],
            'housekeeper' => ['housekeeping' => 'staff', 'messages' => 'staff'],
            'storekeeper' => ['inventory' => 'staff', 'messages' => 'staff'],
            'waiter' => ['kitchen' => 'staff', 'messages' => 'staff'],
            'cook' => ['kitchen' => 'staff', 'messages' => 'staff'],
            'accountant' => ['accounting' => 'staff', 'billing' => 'staff', 'messages' => 'staff'],
            'hr_officer' => ['hr' => 'staff', 'messages' => 'staff'],
            'security_officer' => ['security' => 'staff', 'messages' => 'staff'],
            'driver' => ['transport' => 'staff', 'messages' => 'staff'],
            'technician' => ['maintenance' => 'staff', 'messages' => 'staff'],
        ];
    }

    public static function forRole(string $role): array
    {
        $screens = Screens::all();
        $full = [];
        foreach ($screens as $key => $s) {
            $full[$key] = $s['actions'];
        }

        $base = match ($role) {
            'chain_owner' => $full,

            'regional_manager' => [
                'properties' => ['view'],
                'users' => ['view'],
                'settings' => ['view'],
            ],
            'group_accountant', 'group_purchasing_manager', 'group_revenue_manager' => [
                'properties' => ['view'],
                'users' => ['view'],
            ],
            'group_hr_manager' => [
                'properties' => ['view'],
                'users' => ['view', 'add', 'edit'],
            ],

            'property_gm' => [
                'properties' => ['view', 'edit'],
                'users' => ['view', 'add', 'edit', 'delete'],
                'roles' => ['view'],
                'login_history' => ['view'],
                'settings' => ['view', 'edit'],
                'audit_log' => ['view', 'print'],
                'approvals' => ['view'],
                'templates' => ['view', 'add', 'edit'],
            ],

            'hr_manager' => [
                'users' => ['view', 'add', 'edit'],
            ],

            default => [],
        };

        if ($role !== 'chain_owner') {
            foreach (self::moduleMap()[$role] ?? [] as $module => $level) {
                if (isset($screens['mod_' . $module])) {
                    $base['mod_' . $module] = self::LEVELS[$level];
                }
            }
        }
        return $base;
    }

    public static function allows(string $role, string $screen, string $action): bool
    {
        return in_array($action, self::forRole($role)[$screen] ?? [], true);
    }
}
