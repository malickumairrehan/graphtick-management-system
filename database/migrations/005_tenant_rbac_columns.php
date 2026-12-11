<?php
declare(strict_types=1);

// Tenant isolation columns for users + audit log (idempotent).
// Super-admin/developer stay cross-tenant (NULL); other roles are scoped.

ensureColumns($pdo, 'users', [
    'organization_id' => 'ADD COLUMN organization_id INT UNSIGNED NULL, '
        . 'ADD INDEX idx_users_org (organization_id), '
        . 'ADD CONSTRAINT fk_users_org FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE SET NULL',
]);

ensureColumns($pdo, 'activity_logs', [
    'organization_id' => 'ADD COLUMN organization_id INT UNSIGNED NULL, '
        . 'ADD INDEX idx_activity_org (organization_id), '
        . 'ADD CONSTRAINT fk_activity_org FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE SET NULL',
]);

// Backfill non-super/developer users to the first organization so they are
// always scoped to a tenant.
$pdo->exec(
    "UPDATE users SET organization_id = (SELECT id FROM organizations ORDER BY id LIMIT 1) "
    . "WHERE organization_id IS NULL AND role_id IN (SELECT id FROM roles WHERE slug NOT IN ('super-administrator','developer'))"
);
