<?php
declare(strict_types=1);

// users: invitation + activation columns; extend status enum to include Suspended.
ensureColumns($pdo, 'users', [
    'invite_token' => 'ADD COLUMN invite_token VARCHAR(128) NULL, ADD UNIQUE KEY uq_users_invite_token (invite_token)',
    'invite_expires_at' => 'ADD COLUMN invite_expires_at DATETIME NULL',
    'activated_at' => 'ADD COLUMN activated_at DATETIME NULL',
]);

$statusCol = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'status'")->fetch();
if ($statusCol && !str_contains((string) $statusCol['Type'], 'Suspended')) {
    $pdo->exec("ALTER TABLE `users` MODIFY COLUMN status ENUM('Active','Inactive','Suspended') NOT NULL DEFAULT 'Active'");
}
