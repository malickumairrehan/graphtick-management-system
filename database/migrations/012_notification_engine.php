<?php
declare(strict_types=1);

ensureColumns($pdo, 'notifications', [
    'category' => "ADD COLUMN category VARCHAR(60) NOT NULL DEFAULT 'general' AFTER type",
    'event_key' => 'ADD COLUMN event_key VARCHAR(190) NULL AFTER message',
    'entity_type' => 'ADD COLUMN entity_type VARCHAR(60) NULL AFTER url',
    'entity_id' => 'ADD COLUMN entity_id BIGINT NULL AFTER entity_type',
    'scheduled_for' => 'ADD COLUMN scheduled_for DATETIME NULL AFTER entity_id',
    'read_at' => 'ADD COLUMN read_at DATETIME NULL AFTER is_read',
]);
$idx = $pdo->query("SHOW INDEX FROM notifications WHERE Key_name='uq_notification_event_recipient'")->fetch();
if (!$idx) { $pdo->exec('ALTER TABLE notifications ADD UNIQUE KEY uq_notification_event_recipient (event_key, user_id)'); }

$pdo->exec("CREATE TABLE IF NOT EXISTS notification_deliveries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    notification_id BIGINT UNSIGNED NOT NULL,
    channel ENUM('in_app','browser','email') NOT NULL,
    status ENUM('pending','submitted','delivered','failed','skipped') NOT NULL DEFAULT 'pending',
    attempts INT UNSIGNED NOT NULL DEFAULT 0,
    last_error VARCHAR(500) NULL,
    sent_at DATETIME NULL,
    delivered_at DATETIME NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_notification_delivery (notification_id, channel),
    CONSTRAINT fk_notification_delivery_notification FOREIGN KEY (notification_id) REFERENCES notifications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS user_notification_preferences (
    user_id INT UNSIGNED NOT NULL,
    category VARCHAR(60) NOT NULL,
    in_app TINYINT(1) NOT NULL DEFAULT 1,
    browser TINYINT(1) NOT NULL DEFAULT 1,
    email TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (user_id, category),
    CONSTRAINT fk_notification_pref_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
