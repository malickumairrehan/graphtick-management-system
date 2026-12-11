<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

$filters = ['workspace_id'=>0,'department_id'=>0,'project_id'=>0,'client_id'=>0,'employee_id'=>0,'priority'=>'','status'=>'','from'=>'','to'=>''];
$report = \App\Services\AnalyticsService::dashboard($filters);
foreach (['total_tasks','completed_tasks','overdue_tasks','in_progress','due_today','active_projects','active_clients','team_members'] as $key) {
    if (!array_key_exists($key, $report['summary'])) throw new RuntimeException('Missing analytics summary: '.$key);
}
foreach (['status','department','workload','projects','overdue','completed'] as $key) {
    if (!is_array($report[$key])) throw new RuntimeException('Missing analytics series: '.$key);
}
[$project, $tasks] = \App\Services\AnalyticsService::completedProject(0, $filters);
if ($project !== null || $tasks !== []) throw new RuntimeException('Unauthorized/nonexistent project export should be empty.');
echo 'Analytics checks passed: '.json_encode($report['summary']).PHP_EOL;
