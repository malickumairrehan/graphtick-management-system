<?php
declare(strict_types=1);

namespace App\Core;

final class Permissions
{
    public const CAPABILITIES = [
        'payroll.view',
        'payroll.manage_settings',
        'payroll.manage_salaries',
        'payroll.generate',
        'payroll.approve',
        'payroll.pay',
        'payroll.manage_deductions',
        'payroll.manage_loans_advances',
        'payroll.manage_holidays',
        'payroll.manage_schedules',
        'payroll.reports',
        'payroll.view_self',
    ];

    private const ROLE_CAPABILITIES = [
        'super-administrator' => ['*'],
        'developer' => ['*'],
        'administrator' => [
            'payroll.view',
            'payroll.manage_salaries',
            'payroll.generate',
            'payroll.approve',
            'payroll.pay',
            'payroll.manage_deductions',
            'payroll.manage_loans_advances',
            'payroll.manage_holidays',
            'payroll.manage_schedules',
            'payroll.reports',
        ],
        'organization-admin' => [
            'payroll.view',
            'payroll.manage_salaries',
            'payroll.generate',
            'payroll.approve',
            'payroll.pay',
            'payroll.reports',
        ],
        'hr-manager' => [
            'payroll.view',
            'payroll.manage_salaries',
            'payroll.manage_holidays',
            'payroll.manage_schedules',
        ],
        'accountant' => [
            'payroll.view',
            'payroll.pay',
            'payroll.manage_deductions',
            'payroll.manage_loans_advances',
            'payroll.reports',
        ],
        'employee' => ['payroll.view_self'],
        'staff-operator' => [],
    ];

    private static ?array $roleCapabilities = null;
    private static bool $roleCapabilitiesLoaded = false;

    private static function capabilitiesForRole(string $role): ?array
    {
        if (!self::$roleCapabilitiesLoaded) {
            self::$roleCapabilitiesLoaded = true;
            try {
                $rows = Database::fetchAll(
                    'SELECT r.slug AS role, p.name AS capability
                     FROM role_permissions rp
                     JOIN roles r ON r.id = rp.role_id
                     JOIN permissions p ON p.id = rp.permission_id'
                );
                $map = [];
                foreach ($rows as $row) {
                    $map[$row['role']][] = $row['capability'];
                }
                self::$roleCapabilities = $map;
            } catch (\Throwable) {
                self::$roleCapabilities = null;
            }
        }

        if (self::$roleCapabilities === null) {
            return null;
        }
        return self::$roleCapabilities[$role] ?? [];
    }

    public static function can(string $capability, ?string $role = null): bool
    {
        if ($role === null || $role === '') {
            return false;
        }
        if (in_array($role, ['super-administrator', 'developer'], true)) {
            return true;
        }

        $capabilities = self::capabilitiesForRole($role);
        if ($capabilities === null) {
            $capabilities = self::ROLE_CAPABILITIES[$role] ?? [];
            if (in_array('*', $capabilities, true)) {
                return true;
            }
        }

        return in_array($capability, $capabilities, true);
    }
}
