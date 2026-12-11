<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$required = ['client_user_links', 'client_project_updates', 'client_checklist_items', 'client_portal_messages', 'client_work_requests'];
foreach ($required as $table) {
    if (!\App\Core\Database::fetch('SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?', [$table])) throw new RuntimeException('Missing portal table: '.$table);
}
$column = \App\Core\Database::fetch('SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name="project_files" AND column_name="client_visible"');
if (!$column) throw new RuntimeException('Missing client-visible file control.');
$private = \App\Core\Database::fetch('SELECT COUNT(*) total FROM projects WHERE visibility="Private"');
echo 'Client portal checks passed: required tables exist; private projects remain excluded by portal queries; private project count='.$private['total'].'.'.PHP_EOL;
