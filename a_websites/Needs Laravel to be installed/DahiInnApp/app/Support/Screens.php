<?php
// Dahiinn P1.S4 ID-0047 LOCKED R2

namespace App\Support;

/**
 * Catalogue of screens and the actions each one has. Permissions are given per screen and per action.
 * Since sub-phase 1.3 every Home tile (module) has a screen "mod_<module>" of its own, so owners can say
 * which role may open which module and do what in it. Later sub-phases add real screens inside the modules.
 * Actions: view, add, edit, delete, approve, print, export, import.
 */
class Screens
{
    public const ACTION_LABELS = [
        'view' => 'View',
        'add' => 'Add',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'approve' => 'Approve',
        'print' => 'Print',
        'export' => 'Export',
        'import' => 'Import',
    ];

    public const MODULE_ACTIONS = ['view', 'add', 'edit', 'delete', 'approve', 'print', 'export', 'import'];

    public static function all(): array
    {
        $screens = [
            'properties' => [
                'label' => 'Chain & Properties',
                'group' => 'Chain',
                'actions' => ['view', 'add', 'edit', 'delete', 'approve'],
                'note' => 'Add needs permission for all properties of the chain. Approve = activate, deactivate, suspend or block a property. Delete = remove and restore.',
            ],
            'users' => [
                'label' => 'Users & Access',
                'group' => 'Access',
                'actions' => ['view', 'add', 'edit', 'delete'],
                'note' => 'Edit includes status changes, password reset and personal permissions. You can only act on people ranked below you.',
            ],
            'roles' => [
                'label' => 'Roles & Permissions',
                'group' => 'Access',
                'actions' => ['view', 'edit'],
                'note' => 'Editing a role changes every person who has that role. It needs permission for all properties.',
            ],
            'login_history' => [
                'label' => 'Sign-in history',
                'group' => 'Access',
                'actions' => ['view', 'export'],
                'note' => 'Shows sign-ins of the people you manage, with address and device.',
            ],
            'settings' => [
                'label' => 'Settings',
                'group' => 'Settings',
                'actions' => ['view', 'edit', 'approve'],
                'note' => 'Edit = tick features and change options for the chain (reach: all) or for a property. Approve = lock settings so properties cannot change them.',
            ],
            'audit_log' => [
                'label' => 'Activity Log',
                'group' => 'Activity',
                'actions' => ['view', 'print', 'export', 'approve'],
                'note' => 'View = read the activity log of your hotel. Approve = run the check that the log is intact.',
            ],
            'sensitive_log' => [
                'label' => 'Sensitive Access Log',
                'group' => 'Activity',
                'actions' => ['view', 'export'],
                'note' => 'Shows who saw, printed or exported sensitive values such as ID numbers.',
            ],
            'approvals' => [
                'label' => 'Approvals',
                'group' => 'Activity',
                'actions' => ['view', 'approve'],
                'note' => 'View = open the approvals inbox. Approve = decide requests of other people (never your own).',
            ],
            'templates' => [
                'label' => 'Document Templates',
                'group' => 'Activity',
                'actions' => ['view', 'add', 'edit', 'delete'],
                'note' => 'Letters with merge fields, printed with the hotel header.',
            ],
        ];

        foreach (Modules::permissionModules() as $key => $m) {
            $screens['mod_' . $key] = [
                'label' => $m['label'],
                'group' => 'Modules',
                'actions' => self::MODULE_ACTIONS,
                'note' => 'Opens the "' . $m['label'] . '" tile on Home (when it is also ticked in Settings and in the plan). Its real screens arrive in sub-phase ' . $m['phase'] . ' (Hotel Profile and Activity: sub-phase 1.4).',
            ];
        }
        return $screens;
    }

    public static function has(string $screen, string $action): bool
    {
        $all = self::all();
        return isset($all[$screen]) && in_array($action, $all[$screen]['actions'], true);
    }

    public static function label(string $screen): string
    {
        return self::all()[$screen]['label'] ?? $screen;
    }
}
