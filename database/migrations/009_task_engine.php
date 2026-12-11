<?php
declare(strict_types=1);

// Canonical task statuses/priorities + new task fields (tasks table is new; no production data).

$statusCol = $pdo->query("SHOW COLUMNS FROM `tasks` LIKE 'status'")->fetch();
if ($statusCol && !str_contains((string) $statusCol['Type'], 'In Review')) {
    $pdo->exec("ALTER TABLE `tasks` MODIFY COLUMN status ENUM('To Do','In Progress','In Review','Approved','Complete') NOT NULL DEFAULT 'To Do'");
}

$prioCol = $pdo->query("SHOW COLUMNS FROM `tasks` LIKE 'priority'")->fetch();
if ($prioCol && str_contains((string) $prioCol['Type'], 'Urgent')) {
    $pdo->exec("ALTER TABLE `tasks` MODIFY COLUMN priority ENUM('Low','Medium','High') NOT NULL DEFAULT 'Medium'");
}

$secNullable = $pdo->query("SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tasks' AND COLUMN_NAME='section'")->fetchColumn();
if ($secNullable !== 'YES') {
    $pdo->exec("ALTER TABLE `tasks` MODIFY COLUMN section VARCHAR(60) NULL DEFAULT NULL");
}

ensureColumns($pdo, 'tasks', [
    'department_id' => 'ADD COLUMN department_id INT UNSIGNED NULL, ADD INDEX idx_tasks_dept (department_id), ADD CONSTRAINT fk_tasks_dept FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL',
    'due_time' => 'ADD COLUMN due_time TIME NULL',
    'reminder_at' => 'ADD COLUMN reminder_at DATETIME NULL',
    'estimated_hours' => 'ADD COLUMN estimated_hours DECIMAL(6,2) NULL',
    'tags' => 'ADD COLUMN tags VARCHAR(255) NULL',
    'visibility' => "ADD COLUMN visibility ENUM('Private','Public','Project Members') NOT NULL DEFAULT 'Private'",
]);

$pdo->exec("CREATE TABLE IF NOT EXISTS task_collaborators (
    task_id BIGINT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (task_id, user_id),
    CONSTRAINT fk_task_collab_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    CONSTRAINT fk_task_collab_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
