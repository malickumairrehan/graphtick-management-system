<?php
declare(strict_types=1);

// Workspace fields on organizations + department membership role.
ensureColumns($pdo, 'organizations', [
    'logo' => 'ADD COLUMN logo VARCHAR(255) NULL',
    'owner_id' => 'ADD COLUMN owner_id INT UNSIGNED NULL, ADD INDEX idx_organizations_owner (owner_id), ADD CONSTRAINT fk_organizations_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE SET NULL',
    'timezone' => "ADD COLUMN timezone VARCHAR(64) NOT NULL DEFAULT 'UTC'",
    'working_days' => 'ADD COLUMN working_days JSON NULL',
    'currency' => "ADD COLUMN currency VARCHAR(12) NOT NULL DEFAULT 'USD'",
]);

ensureColumn($pdo, 'user_departments', 'role', "ADD COLUMN role ENUM('manager','member') NOT NULL DEFAULT 'member'");
$pdo->exec("UPDATE user_departments SET role='manager'");
