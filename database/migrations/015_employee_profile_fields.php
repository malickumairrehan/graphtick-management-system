<?php
declare(strict_types=1);

ensureColumns($pdo, 'people', [
    'joining_date' => 'ADD COLUMN joining_date DATE NULL AFTER birthdate',
    'manager_id' => 'ADD COLUMN manager_id INT UNSIGNED NULL AFTER user_id, ADD INDEX idx_people_manager (manager_id), ADD CONSTRAINT fk_people_manager FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE SET NULL',
]);
