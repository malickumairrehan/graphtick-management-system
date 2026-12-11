<?php
declare(strict_types=1);

// Task start date (timeline) + task dependencies (additive).
ensureColumns($pdo, 'tasks', [
    'start_date' => 'ADD COLUMN start_date DATE NULL',
]);

$pdo->exec("CREATE TABLE IF NOT EXISTS task_dependencies (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    task_id BIGINT UNSIGNED NOT NULL,
    depends_on_id BIGINT UNSIGNED NOT NULL,
    type ENUM('FS','SS','FF','SF') NOT NULL DEFAULT 'FS',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_task_dependency (task_id, depends_on_id),
    INDEX idx_task_dependency_depends (depends_on_id),
    CONSTRAINT fk_task_dep_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    CONSTRAINT fk_task_dep_depends FOREIGN KEY (depends_on_id) REFERENCES tasks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
