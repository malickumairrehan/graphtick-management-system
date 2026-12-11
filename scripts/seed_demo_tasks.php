<?php
// Development-only demo task seed. Never run in production.
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

if (config('env') === 'production' && !in_array('--force', $argv ?? [], true)) {
    fwrite(STDERR, "Refusing to seed demo tasks in production. Use --force only for a throwaway environment.\n");
    exit(1);
}

$orgId = (int) (Database::fetch('SELECT id FROM organizations ORDER BY id LIMIT 1')['id'] ?? 0);
$user = Database::fetch("SELECT id FROM users WHERE status='Active' ORDER BY id LIMIT 1");
if (!$orgId || !$user) {
    fwrite(STDERR, "Seed requires at least one organization and one user.\n");
    exit(1);
}

$samples = [
    ['Design homepage hero section', 'To Do', 'High', 'Private', null, 4.0],
    ['Write API documentation', 'In Progress', 'Medium', 'Public', date('Y-m-d'), 2.0],
    ['Review Q3 client reports', 'In Review', 'Medium', 'Project Members', date('Y-m-d', strtotime('+2 days')), 3.0],
    ['Fix login throttling bug', 'To Do', 'High', 'Private', date('Y-m-d', strtotime('-1 day')), 1.5],
    ['Publish launch announcement', 'Complete', 'Low', 'Public', null, 1.0],
];

$count = 0;
foreach ($samples as [$name, $status, $priority, $visibility, $due, $hours]) {
    Database::insert(
        'INSERT INTO tasks (organization_id, assignee_id, name, status, priority, visibility, due_date, estimated_hours, tags, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)',
        [$orgId, (int) $user['id'], $name, $status, $priority, $visibility, $due, $hours, 'demo', (int) $user['id']]
    );
    $count++;
}

echo "Seeded {$count} demo tasks (development only).\n";
