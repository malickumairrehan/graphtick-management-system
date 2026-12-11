<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Services\CapacityService;
use DateTimeImmutable;

final class CapacityController extends BaseController
{
    public function index(): void
    {
        $this->requireCapability('tasks.view');
        $start = $this->weekStart($_GET['week'] ?? date('Y-m-d'));
        $report = CapacityService::week($start);
        $suggestions = [];
        foreach ($report['members'] as $member) if ($member['overloaded']) {
            $suggestions[(int) $member['id']] = ['member' => $member, 'tasks' => Database::fetchAll('SELECT id,name,estimated_hours FROM tasks WHERE assignee_id=? AND status<>"Complete" AND due_date BETWEEN ? AND ? ORDER BY estimated_hours DESC', [$member['id'], $report['start'], $report['end']])];
        }
        view('capacity/index', compact('report', 'suggestions') + ['title' => 'Team Capacity']);
    }

    public function save(): void
    {
        $this->requireCapability('tasks.manage'); $this->csrf();
        $org = tenant_id() ?? 0; $default = max(0, (float) ($_POST['default_capacity'] ?? 40));
        $users = Database::fetchAll('SELECT id FROM users WHERE status="Active"');
        foreach ($users as $user) {
            $id = (int) $user['id']; $capacity = isset($_POST['apply_default']) ? $default : (isset($_POST['capacity'][$id]) && $_POST['capacity'][$id] !== '' ? (float) $_POST['capacity'][$id] : $default);
            $working = $_POST['working_days'][$id] ?? ['1','2','3','4','5'];
            $nonWorking = array_values(array_filter(array_map('trim', explode(',', (string) ($_POST['non_working_days'][$id] ?? '')))));
            $skills = array_values(array_filter(array_map('trim', preg_split('/[,\n]+/', (string) ($_POST['skills'][$id] ?? '')) ?: [])));
            CapacityService::save($org, $id, $capacity, $working, $nonWorking, $skills, Auth::id());
        }
        activity('Team Capacity Updated', 'team_capacities', null, 'Weekly capacity settings saved');
        flash('success', 'Capacity settings saved.'); redirect('capacity');
    }

    public function suggestions(): void
    {
        $this->requireCapability('tasks.view');
        $this->json(['success' => true, 'suggestions' => CapacityService::suggestions((int) ($_GET['task_id'] ?? 0), $this->weekStart($_GET['week'] ?? date('Y-m-d')))]);
    }

    public function reassign(): void
    {
        $this->requireCapability('tasks.manage'); $this->csrf();
        $taskId = (int) ($_POST['task_id'] ?? 0); $assignee = (int) ($_POST['assignee_id'] ?? 0);
        $task = Database::fetch('SELECT * FROM tasks WHERE id=?', [$taskId]);
        $user = Database::fetch('SELECT id FROM users WHERE id=? AND status="Active"', [$assignee]);
        if (!$task || !$user) { flash('error', 'Task or team member not found.'); back(); }
        if (!in_array($assignee, array_map(static fn($row) => (int) $row['id'], CapacityService::suggestions($taskId, $this->weekStart($_POST['week'] ?? date('Y-m-d')))), true)) { flash('error', 'That reassignment is no longer eligible.'); back(); }
        Database::execute('UPDATE tasks SET assignee_id=? WHERE id=?', [$assignee, $taskId]);
        activity('Task Reassigned From Capacity Suggestion', 'tasks', $taskId, (string) $assignee);
        flash('success', 'Task reassigned.'); back();
    }

    private function weekStart(string $value): string
    {
        try { $date = new DateTimeImmutable($value); } catch (\Throwable) { $date = new DateTimeImmutable(); }
        return $date->modify('monday this week')->format('Y-m-d');
    }
}
