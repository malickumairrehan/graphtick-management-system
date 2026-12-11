<?php
declare(strict_types=1);

namespace App\Core;

final class Tenant
{
    private static ?int $id = null;
    private static bool $resolved = false;
    private static bool $crossTenant = false;

    public static function resolve(): void
    {
        if (self::$resolved) {
            return;
        }
        self::$resolved = true;

        if (!Auth::check()) {
            self::$id = null;
            self::$crossTenant = false;
            return;
        }

        $role = Auth::role();
        $isSuper = in_array($role, ['super-administrator', 'developer'], true);
        $accessible = $isSuper ? null : Auth::workspaceIds();

        $requested = isset($_GET['org_id']) ? (int) $_GET['org_id'] : 0;
        if ($requested > 0 && ($isSuper || ($accessible !== null && in_array($requested, $accessible, true)))) {
            self::$id = $requested;
            self::$crossTenant = false;
            $_SESSION['org_id'] = $requested;
            return;
        }

        if (!empty($_SESSION['org_id'])) {
            $sessionOrg = (int) $_SESSION['org_id'];
            if ($isSuper || ($accessible !== null && in_array($sessionOrg, $accessible, true))) {
                self::$id = $sessionOrg;
                self::$crossTenant = false;
                return;
            }
        }

        $orgId = Auth::organizationId();
        if ($orgId !== null) {
            self::$id = $orgId;
            self::$crossTenant = false;
            return;
        }

        // No organization: super/developer see everything; everyone else is
        // treated as scoped-to-nothing so no tenant data can leak.
        self::$id = null;
        self::$crossTenant = $isSuper;
    }

    public static function id(): ?int
    {
        self::resolve();
        return self::$id;
    }

    public static function isCrossTenant(): bool
    {
        self::resolve();
        return self::$crossTenant;
    }

    /**
     * Build a WHERE fragment for a tenant-owned column.
     * Returns [column => value] when scoped, or [] for cross-tenant (no filter).
     */
    public static function scope(string $column): array
    {
        self::resolve();
        if (self::$crossTenant) {
            return [];
        }
        return [$column => self::$id ?? 0];
    }
}
