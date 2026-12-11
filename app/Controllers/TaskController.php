<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use RuntimeException;

final class TaskController extends BaseController
{
    private const STATUSES = ['To Do', 'In Progress', 'In Review', 'Approved', 'Complete'];
    private const PRIORITIES = ['Low', 'Medium', 'High'];
    private const VISIBILITIES = ['Private', 'Public', 'Project Members'];

    public function index(): void
    {
        $this->requireCapability('tasks.view');
        $me = Auth::id();
        $orgId = tenant_id();
        $q = trim($_GET['q'] ?? '');
        $filterStatus = $_GET['status'] ?? '';
        $filterPriority = $_GET['priority'] ?? '';
        $filterVisibility = $_GET['visibility'] ?? '';
        $dueFilter = in_array($_GET['due'] ?? '', ['today', 'overdue'], true) ? (string) $_GET['due'] : '';
        $unassigned = !empty($_GET['unassigned']);
        $requestedSort = (string) ($_GET['sort'] ?? 'due_date');
        $sortMap = ['name' => 't.name', 'due_date' => 't.due_date', 'priority' => 't.priority', 'status' => 't.status', 'visibility' => 't.visibility', 'created_at' => 't.created_at'];
        $sort = $sortMap[$requestedSort] ?? 't.due_date';
        $dir = ($_GET['dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';

        $where = ['(t.assignee_id=? OR t.created_by=? OR t.id IN (SELECT task_id FROM task_collaborators WHERE user_id=?))'];
        $params = [$me, $me, $me];
        [$orgSql, $orgVal] = tenant_where('t.organization_id');
        if ($orgSql) { $where[] = $orgSql; $params[] = $orgVal; }
        if ($q !== '') { $where[] = '(t.name LIKE ? OR t.tags LIKE ?)'; $like = "%{$q}%"; array_push($params, $like, $like); }
        if (in_array($filterStatus, self::STATUSES, true)) { $where[] = 't.status=?'; $params[] = $filterStatus; }
        if (in_array($filterPriority, self::PRIORITIES, true)) { $where[] = 't.priority=?'; $params[] = $filterPriority; }
        if (in_array($filterVisibility, self::VISIBILITIES, true)) { $where[] = 't.visibility=?'; $params[] = $filterVisibility; }
        if ($dueFilter === 'today') { $where[] = 't.due_date=?'; $params[] = date('Y-m-d'); }
        if ($dueFilter === 'overdue') { $where[] = 't.due_date < ? AND t.status != "Complete"'; $params[] = date('Y-m-d'); }
        if ($unassigned) { $where[] = 't.assignee_id IS NULL'; }

        $w = implode(' AND ', $where);
        $tasks = Database::fetchAll(
            "SELECT t.*, u.full_name assignee_name, p.name project_name
             FROM tasks t LEFT JOIN users u ON u.id=t.assignee_id LEFT JOIN projects p ON p.id=t.project_id
             WHERE {$w} ORDER BY {$sort} {$dir}, t.id DESC", $params);

        foreach ($tasks as &$t) {
            $t['collaborators'] = Database::fetchAll('SELECT u.id, u.full_name, u.photo FROM task_collaborators tc JOIN users u ON u.id=tc.user_id WHERE tc.task_id=? ORDER BY u.full_name', [$t['id']]);
        }
        unset($t);

        $requestedGroup = (string) ($_GET['group'] ?? 'smart');
        $group = in_array($requestedGroup, ['smart', 'status', 'project', 'assignee', 'priority', 'section'], true) ? $requestedGroup : 'smart';
        $sections = $this->buildSections($tasks, $group);
        [$projectScope, $projectOrg] = tenant_where('organization_id');
        $projects = Database::fetchAll('SELECT id, name FROM projects WHERE archived=0'.($projectScope ? ' AND '.$projectScope : '').' ORDER BY name', $projectScope ? [$projectOrg] : []);
        [$departmentScope, $departmentOrg] = tenant_where('organization_id');
        $departments = Database::fetchAll('SELECT id, name FROM departments WHERE status="Active"'.($departmentScope ? ' AND '.$departmentScope : '').' ORDER BY name', $departmentScope ? [$departmentOrg] : []);
        $users = Database::fetchAll('SELECT id, full_name FROM users WHERE status="Active" ORDER BY full_name');
        view('my-tasks/index', compact('sections', 'tasks', 'q', 'filterStatus', 'filterPriority', 'filterVisibility', 'dueFilter', 'unassigned', 'requestedSort', 'dir', 'projects', 'departments', 'users', 'group') + ['title' => 'My Tasks', 'sort' => $requestedSort]);
    }

    public function board(): void
    {
        $this->requireCapability('tasks.view');
        $filters = $this->taskFilters();
        $tasks = $this->myTaskRows($filters);
        usort($tasks, static fn($a, $b) => ((int) ($a['order'] ?? 0)) <=> ((int) ($b['order'] ?? 0)));
        view('my-tasks/board', compact('tasks', 'filters') + ['title' => 'Board']);
    }

    public function store(): void
    {
        $this->requireCapability('tasks.manage');
        $this->csrf();
        $d = $this->validated(null);
        $projectId = $d['project_id'];
        if ($projectId && !$this->accessibleProject($projectId)) { throw new RuntimeException('Project not accessible.'); }
        $organizationId = $this->resolveOrganizationId($projectId);
        $dup = Database::fetch('SELECT id FROM tasks WHERE name=? AND (project_id <=> ?) AND (assignee_id <=> ?) AND status != "Complete" AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)', [$d['name'], $projectId, $d['assignee_id']]);
        if ($dup) throw new RuntimeException('This task appears to be a duplicate submission.');
        $id = Database::insert(
            'INSERT INTO tasks (organization_id, project_id, department_id, section, assignee_id, name, description, status, priority, visibility, due_date, due_time, reminder_at, estimated_hours, tags, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$organizationId, $projectId, $d['department_id'], $d['section'], $d['assignee_id'], $d['name'], $d['description'], $d['status'], $d['priority'], $d['visibility'], $d['due_date'], $d['due_time'], $d['reminder_at'], $d['estimated_hours'], $d['tags'], Auth::id()]
        );
        $this->syncCollaborators($id, $d['collaborator_ids'] ?? []);
        $this->notifyAssignment($id, $d['assignee_id'], $d['collaborator_ids'] ?? []);
        $this->logTaskActivity($id, 'Task Created', null, null, null, $d['name']);
        $this->recalcProgress($projectId);
        flash('success', 'Task created.');
        redirect($projectId ? 'projects/show' : 'my-tasks', $projectId ? ['id' => $projectId] : []);
    }

    public function update(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $task = Database::fetch('SELECT * FROM tasks WHERE id=?', [$id]);
        if (!$task) { flash('error', 'Task not found.'); back(); }
        $this->requireTaskEdit($task);
        $this->csrf();
        $d = $this->validated($task);
        $projectId = $d['project_id'];
        if ($projectId && !$this->accessibleProject($projectId)) { throw new RuntimeException('Project not accessible.'); }
        $completedAt = $task['completed_at'];
        if ($d['status'] === 'Complete' && !$completedAt) $completedAt = date('Y-m-d H:i:s');
        if ($d['status'] !== 'Complete') $completedAt = null;
        Database::execute(
            'UPDATE tasks SET project_id=?, department_id=?, section=?, assignee_id=?, name=?, description=?, status=?, priority=?, visibility=?, due_date=?, due_time=?, reminder_at=?, estimated_hours=?, tags=?, completed_at=? WHERE id=?',
            [$projectId, $d['department_id'], $d['section'], $d['assignee_id'], $d['name'], $d['description'], $d['status'], $d['priority'], $d['visibility'], $d['due_date'], $d['due_time'], $d['reminder_at'], $d['estimated_hours'], $d['tags'], $completedAt, $id]
        );
        $this->syncCollaborators($id, $d['collaborator_ids'] ?? []);
        if ((int) $d['assignee_id'] !== (int) $task['assignee_id']) {
            $this->notifyAssignment($id, $d['assignee_id'], []);
        }
        foreach (['name','assignee_id','due_date','status','priority','visibility'] as $field) { if ((string) ($task[$field] ?? '') !== (string) ($d[$field] ?? '')) $this->logTaskActivity($id, ucfirst(str_replace('_',' ', $field)).' Changed', $field, $task[$field] ?? null, $d[$field] ?? null); }
        if ($task['status'] !== 'Complete' && $d['status'] === 'Complete') $this->notifyTaskCompleted($task);
        $this->recalcProgress((int) $task['project_id']);
        if ($projectId && (int) $projectId !== (int) $task['project_id']) $this->recalcProgress($projectId);
        flash('success', 'Task updated.');
        back();
    }

    public function complete(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $task = Database::fetch('SELECT * FROM tasks WHERE id=?', [$id]);
        if (!$task) { flash('error', 'Task not found.'); back(); }
        $this->requireTaskEdit($task);
        $this->csrf();
        $complete = $task['status'] === 'Complete';
        $status = $complete ? 'To Do' : 'Complete';
        $completedAt = $complete ? null : date('Y-m-d H:i:s');
        Database::execute('UPDATE tasks SET status=?, completed_at=? WHERE id=?', [$status, $completedAt, $id]);
        $this->logTaskActivity($id, $status === 'Complete' ? 'Task Completed' : 'Task Reopened', 'status', $task['status'], $status);
        foreach (array_unique(array_filter([(int) $task['assignee_id'], (int) $task['created_by']])) as $recipient) {
            if ($recipient && $recipient !== Auth::id() && $status === 'Complete') notify_event($recipient, 'task_completed', 'success', 'Task completed', $task['name'], 'my-tasks?task='.$id, 'task-completed|'.$id.'|'.$recipient, 'task', $id);
        }
        $this->recalcProgress((int) $task['project_id']);
        back();
    }

    public function inline(): void
    {
        $this->requireCapability('tasks.manage');
        $payload = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        if (!\App\Core\Csrf::verify($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['_token'] ?? null))) { $this->json(['success' => false, 'message' => 'CSRF token mismatch.'], 419); }
        $id = (int) ($payload['id'] ?? 0);
        $task = Database::fetch('SELECT * FROM tasks WHERE id=?', [$id]);
        if (!$task) { $this->json(['success' => false, 'message' => 'Task not found.'], 404); }
        $this->requireTaskEdit($task);
        $field = $payload['field'] ?? '';
        $value = $payload['value'] ?? null;
        $allowed = ['name' => 'name', 'status' => 'status', 'priority' => 'priority', 'visibility' => 'visibility', 'section' => 'section'];
        if (!isset($allowed[$field])) { $this->json(['success' => false, 'message' => 'Invalid field.'], 422); }
        $column = $allowed[$field];
        if ($field === 'name' && trim((string) $value) === '') { $this->json(['success' => false, 'message' => 'Task title cannot be empty.'], 422); }
        if ($field === 'status' && !in_array($value, self::STATUSES, true)) { $this->json(['success' => false, 'message' => 'Invalid status.'], 422); }
        if ($field === 'priority' && !in_array($value, self::PRIORITIES, true)) { $this->json(['success' => false, 'message' => 'Invalid priority.'], 422); }
        if ($field === 'visibility' && !in_array($value, self::VISIBILITIES, true)) { $this->json(['success' => false, 'message' => 'Invalid visibility.'], 422); }
        Database::execute("UPDATE tasks SET `{$column}`=? WHERE id=?", [$value, $id]);
        if ((string) ($task[$column] ?? '') !== (string) $value) $this->logTaskActivity($id, ucfirst(str_replace('_',' ', $column)).' Changed', $column, $task[$column] ?? null, $value);
        if ($field === 'status' && $task['status'] !== 'Complete' && $value === 'Complete') $this->notifyTaskCompleted($task);
        $this->json(['success' => true]);
    }

    public function destroy(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $task = Database::fetch('SELECT * FROM tasks WHERE id=?', [$id]);
        if (!$task) { flash('error', 'Task not found.'); back(); }
        $this->requireTaskEdit($task);
        $this->csrf();
        Database::execute('DELETE FROM tasks WHERE id=?', [$id]);
        $this->recalcProgress((int) $task['project_id']);
        flash('success', 'Task deleted.');
        back();
    }

    public function move(): void
    {
        $this->requireCapability('tasks.manage');
        $payload = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        if (!\App\Core\Csrf::verify($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['_token'] ?? null))) { $this->json(['success' => false, 'message' => 'CSRF token mismatch.'], 419); }
        $id = (int) ($payload['id'] ?? 0);
        $status = $payload['status'] ?? null;
        $order = isset($payload['order']) ? (int) $payload['order'] : null;
        $task = Database::fetch('SELECT * FROM tasks WHERE id=?', [$id]);
        if (!$task) { $this->json(['success' => false, 'message' => 'Task not found.'], 404); }
        [$sql, $val] = tenant_where('organization_id');
        if (!Database::fetch('SELECT id FROM tasks WHERE id=?'.($sql ? ' AND '.$sql : ''), $sql ? [$id, $val] : [$id])) { $this->json(['success' => false, 'message' => 'Access denied.'], 403); }
        if (!in_array($status, self::STATUSES, true)) { $this->json(['success' => false, 'message' => 'Invalid status.'], 422); }
        $completedAt = $task['completed_at'];
        if ($status === 'Complete' && !$completedAt) $completedAt = date('Y-m-d H:i:s');
        if ($status !== 'Complete') $completedAt = null;
        if ($order !== null) {
            Database::execute('UPDATE tasks SET status=?, completed_at=?, `order`=? WHERE id=?', [$status, $completedAt, $order, $id]);
        } else {
            Database::execute('UPDATE tasks SET status=?, completed_at=? WHERE id=?', [$status, $completedAt, $id]);
        }
        if ($task['status'] !== $status) $this->logTaskActivity($id, 'Status Changed', 'status', $task['status'], $status);
        if ($task['status'] !== 'Complete' && $status === 'Complete') $this->notifyTaskCompleted($task);
        $this->recalcProgress((int) $task['project_id']);
        $this->json(['success' => true]);
    }

    public function reschedule(): void
    {
        $this->requireCapability('tasks.manage');
        $payload = json_decode(file_get_contents('php://input'), true) ?: [];
        if (!\App\Core\Csrf::verify($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['_token'] ?? null))) { $this->json(['success' => false, 'message' => 'CSRF token mismatch.'], 419); }
        $id = (int) ($payload['id'] ?? 0);
        $task = Database::fetch('SELECT * FROM tasks WHERE id=?', [$id]);
        if (!$task) { $this->json(['success' => false, 'message' => 'Task not found.'], 404); }
        [$sql, $val] = tenant_where('organization_id');
        if (!Database::fetch('SELECT id FROM tasks WHERE id=?'.($sql ? ' AND '.$sql : ''), $sql ? [$id, $val] : [$id])) { $this->json(['success' => false, 'message' => 'Access denied.'], 403); }
        $fields = [];
        $params = [];
        if (array_key_exists('due_date', $payload)) {
            $due = $payload['due_date'];
            if ($due !== null && $due !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) { $this->json(['success' => false, 'message' => 'Invalid due date.'], 422); }
            $fields[] = 'due_date=?';
            $params[] = $due ?: null;
        }
        if (array_key_exists('start_date', $payload)) {
            $start = $payload['start_date'];
            if ($start !== null && $start !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) { $this->json(['success' => false, 'message' => 'Invalid start date.'], 422); }
            $fields[] = 'start_date=?';
            $params[] = $start ?: null;
        }
        $newDue = array_key_exists('due_date', $payload) ? (($payload['due_date'] ?? '') ?: null) : ($task['due_date'] ?? null);
        $newStart = array_key_exists('start_date', $payload) ? (($payload['start_date'] ?? '') ?: null) : ($task['start_date'] ?? null);
        if ($newStart && $newDue && $newStart > $newDue) { $this->json(['success' => false, 'message' => 'Start date cannot be after the due date.'], 422); }
        if ($fields) {
            $params[] = $id;
            Database::execute('UPDATE tasks SET '.implode(',', $fields).' WHERE id=?', $params);
            if (array_key_exists('due_date', $payload) && (string) ($task['due_date'] ?? '') !== (string) ($payload['due_date'] ?? '')) $this->logTaskActivity($id, 'Due Date Changed', 'due_date', $task['due_date'], $payload['due_date'] ?: null);
        }
        $this->json(['success' => true]);
    }

    public function dependencyAdd(): void
    {
        $this->requireCapability('tasks.manage');
        $this->csrf();
        $taskId = (int) ($_POST['task_id'] ?? 0);
        $dependsOn = (int) ($_POST['depends_on_id'] ?? 0);
        $type = in_array($_POST['type'] ?? 'FS', ['FS', 'SS', 'FF', 'SF'], true) ? $_POST['type'] : 'FS';
        if ($taskId <= 0 || $dependsOn <= 0 || $taskId === $dependsOn) { flash('error', 'Select two different tasks.'); back(); }
        [$sql, $val] = tenant_where('t.organization_id');
        $both = Database::fetch('SELECT COUNT(*) c FROM tasks t WHERE t.id IN (?,?)'.($sql ? ' AND '.$sql : ''), $sql ? [$taskId, $dependsOn, $val] : [$taskId, $dependsOn]);
        if ((int) ($both['c'] ?? 0) < 2) { flash('error', 'One or both tasks not found.'); back(); }
        if ($this->createsCycle($taskId, $dependsOn)) { flash('error', 'Circular dependency is not allowed.'); back(); }
        Database::execute('INSERT INTO task_dependencies (task_id, depends_on_id, type) VALUES (?,?,?) ON DUPLICATE KEY UPDATE type=VALUES(type)', [$taskId, $dependsOn, $type]);
        flash('success', 'Dependency added.');
        back();
    }

    public function dependencyRemove(): void
    {
        $this->requireCapability('tasks.manage');
        $this->csrf();
        $taskId = (int) ($_POST['task_id'] ?? 0);
        $dependsOn = (int) ($_POST['depends_on_id'] ?? 0);
        Database::execute('DELETE FROM task_dependencies WHERE task_id=? AND depends_on_id=?', [$taskId, $dependsOn]);
        flash('success', 'Dependency removed.');
        back();
    }

    public function calendar(): void
    {
        $this->requireCapability('tasks.view');
        $month = (int) ($_GET['month'] ?? date('n'));
        $year = (int) ($_GET['year'] ?? date('Y'));
        if ($month < 1 || $month > 12) { $month = (int) date('n'); }
        $anchor = (string) ($_GET['date'] ?? sprintf('%04d-%02d-01', $year, $month));
        $anchorDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $anchor);
        if (!$anchorDate || $anchorDate->format('Y-m-d') !== $anchor) $anchor = sprintf('%04d-%02d-01', $year, $month);
        $view = in_array($_GET['view'] ?? 'month', ['month', 'week', 'day'], true) ? $_GET['view'] : 'month';
        $filters = $this->taskFilters();
        $tasks = $this->myTaskRows($filters);
        [$milestoneScope, $milestoneOrg] = tenant_where('p.organization_id');
        $milestones = Database::fetchAll('SELECT m.*, p.name project_name FROM milestones m JOIN projects p ON p.id=m.project_id WHERE m.due_date IS NOT NULL'.($milestoneScope ? ' AND '.$milestoneScope : '').' ORDER BY m.due_date', $milestoneScope ? [$milestoneOrg] : []);
        [$deadlineScope, $deadlineOrg] = tenant_where('organization_id');
        $deadlines = Database::fetchAll('SELECT id, name, due_date, status FROM projects WHERE archived=0 AND due_date IS NOT NULL'.($deadlineScope ? ' AND '.$deadlineScope : '').' ORDER BY due_date', $deadlineScope ? [$deadlineOrg] : []);
        view('my-tasks/calendar', compact('tasks', 'milestones', 'deadlines', 'month', 'year', 'view', 'filters', 'anchor') + ['title' => 'Calendar']);
    }

    public function timeline(): void
    {
        $this->requireCapability('tasks.view');
        $filters = $this->taskFilters();
        $tasks = $this->myTaskRows($filters);
        [$taskScope, $taskOrg] = tenant_where('t.organization_id');
        $deps = Database::fetchAll('SELECT d.* FROM task_dependencies d JOIN tasks t ON t.id=d.task_id'.($taskScope ? ' WHERE '.$taskScope : ''), $taskScope ? [$taskOrg] : []);
        [$projectScope, $projectOrg] = tenant_where('p.organization_id');
        $projects = Database::fetchAll('SELECT p.*, (SELECT COUNT(*) FROM milestones m WHERE m.project_id=p.id) milestone_count FROM projects p WHERE p.archived=0'.($projectScope ? ' AND '.$projectScope : '').' ORDER BY p.name', $projectScope ? [$projectOrg] : []);
        view('my-tasks/timeline', compact('tasks', 'deps', 'projects', 'filters') + ['title' => 'Timeline']);
    }

    public function dashboard(): void
    {
        $this->requireCapability('tasks.view');
        // Keep this view as an unfiltered at-a-glance summary. Detailed
        // filtering remains available in List, Board, Calendar, and Timeline.
        $filters = ['q' => '', 'status' => '', 'priority' => '', 'visibility' => '', 'sort' => 'due_date', 'dir' => 'asc'];
        $tasks = $this->myTaskRows($filters);
        $today = date('Y-m-d');
        $stats = ['total' => count($tasks), 'complete' => 0, 'overdue' => 0, 'due_today' => 0, 'unassigned' => 0];
        $statusCounts = array_fill_keys(self::STATUSES, 0);
        $projectCounts = [];
        foreach ($tasks as $task) {
            $status = $task['status'] ?? 'To Do';
            if (isset($statusCounts[$status])) $statusCounts[$status]++;
            if ($status === 'Complete') $stats['complete']++;
            if ($status !== 'Complete' && !empty($task['due_date']) && $task['due_date'] < $today) $stats['overdue']++;
            if ($status !== 'Complete' && ($task['due_date'] ?? null) === $today) $stats['due_today']++;
            if (empty($task['assignee_id'])) $stats['unassigned']++;
            $project = $task['project_name'] ?: 'No project';
            $projectCounts[$project] = ($projectCounts[$project] ?? 0) + 1;
        }
        arsort($projectCounts);
        view('my-tasks/dashboard', compact('tasks', 'filters', 'stats', 'statusCounts', 'projectCounts') + ['title' => 'Task Dashboard']);
    }

    public function detail(): void
    {
        $this->requireCapability('tasks.view');
        $task = $this->accessibleTask((int) ($_GET['id'] ?? 0));
        if (!$task) { $this->json(['success' => false, 'message' => 'Task not found.'], 404); }
        $this->json(['success' => true, 'task' => $this->detailPayload($task)]);
    }

    public function like(): void
    {
        $this->requireCapability('tasks.view'); $this->csrf();
        $task = $this->accessibleTask((int) ($_POST['id'] ?? 0));
        if (!$task) { $this->json(['success' => false, 'message' => 'Task not found.'], 404); }
        $existing = Database::fetch('SELECT task_id FROM task_likes WHERE task_id=? AND user_id=?', [$task['id'], Auth::id()]);
        if ($existing) Database::execute('DELETE FROM task_likes WHERE task_id=? AND user_id=?', [$task['id'], Auth::id()]);
        else Database::execute('INSERT INTO task_likes (task_id,user_id) VALUES (?,?)', [$task['id'], Auth::id()]);
        $this->json(['success' => true, 'liked' => !$existing]);
    }

    public function collaborator(): void
    {
        $this->requireCapability('tasks.manage'); $this->csrf();
        $task = $this->accessibleTask((int) ($_POST['task_id'] ?? 0));
        if (!$task) { $this->json(['success' => false, 'message' => 'Task not found.'], 404); }
        $uid = (int) ($_POST['user_id'] ?? 0);
        if (!$uid || !Database::fetch('SELECT id FROM users WHERE id=? AND status="Active"', [$uid])) { $this->json(['success' => false, 'message' => 'Select an active teammate.'], 422); }
        Database::execute('INSERT IGNORE INTO task_collaborators (task_id,user_id) VALUES (?,?)', [$task['id'], $uid]);
        $this->logTaskActivity((int) $task['id'], 'Collaborator Added', 'collaborator', null, (string) $uid);
        $this->json(['success' => true]);
    }

    public function comment(): void
    {
        $this->requireCapability('tasks.manage'); $this->csrf();
        $task = $this->accessibleTask((int) ($_POST['task_id'] ?? 0));
        if (!$task) { $this->json(['success' => false, 'message' => 'Task not found.'], 404); }
        $body = trim((string) ($_POST['body'] ?? ''));
        if ($body === '') { $this->json(['success' => false, 'message' => 'Comment cannot be empty.'], 422); }
        $id = Database::insert('INSERT INTO task_comments (task_id,user_id,parent_id,body) VALUES (?,?,?,?)', [$task['id'], Auth::id(), ($_POST['parent_id'] ?? '') ?: null, $this->cleanRichText($body)]);
        $this->logTaskActivity((int) $task['id'], 'Comment Added', 'comment', $id, mb_substr(strip_tags($body), 0, 450));
        $recipients = Database::fetchAll('SELECT user_id FROM task_collaborators WHERE task_id=? UNION SELECT assignee_id FROM tasks WHERE id=? UNION SELECT created_by FROM tasks WHERE id=?', [$task['id'], $task['id'], $task['id']]);
        foreach ($recipients as $recipient) { $uid = (int) ($recipient['user_id'] ?? 0); if ($uid && $uid !== Auth::id()) notify_event($uid, 'comment', 'info', 'New task comment', Auth::user()['full_name'].' commented on '.$task['name'], 'my-tasks?task='.$task['id'], 'task-comment|'.$id.'|'.$uid, 'task', (int) $task['id']); }
        preg_match_all('/@([A-Za-z0-9_.-]+)/', strip_tags($body), $mentions);
        foreach (array_unique($mentions[1] ?? []) as $handle) { $mentioned = Database::fetch('SELECT id FROM users WHERE (username=? OR email LIKE ?) AND status="Active"', [$handle, $handle.'@%']); if ($mentioned && (int) $mentioned['id'] !== Auth::id()) notify_event((int) $mentioned['id'], 'mention', 'info', 'You were mentioned', Auth::user()['full_name'].' mentioned you in '.$task['name'], 'my-tasks?task='.$task['id'], 'task-mention|'.$id.'|'.$mentioned['id'], 'task', (int) $task['id']); }
        $this->json(['success' => true, 'id' => $id]);
    }

    public function commentEdit(): void
    {
        $this->requireCapability('tasks.manage'); $this->csrf();
        $comment = Database::fetch('SELECT c.*, t.organization_id FROM task_comments c JOIN tasks t ON t.id=c.task_id WHERE c.id=?', [(int) ($_POST['id'] ?? 0)]);
        if (!$comment || (int) $comment['user_id'] !== Auth::id() || !$this->accessibleTask((int) $comment['task_id'])) { $this->json(['success' => false, 'message' => 'Comment not found or not editable.'], 403); }
        $body = trim((string) ($_POST['body'] ?? '')); if ($body === '') { $this->json(['success' => false, 'message' => 'Comment cannot be empty.'], 422); }
        Database::execute('UPDATE task_comments SET body=? WHERE id=?', [$this->cleanRichText($body), $comment['id']]);
        $this->json(['success' => true]);
    }

    public function commentDelete(): void
    {
        $this->requireCapability('tasks.manage'); $this->csrf();
        $comment = Database::fetch('SELECT c.* FROM task_comments c WHERE c.id=?', [(int) ($_POST['id'] ?? 0)]);
        if (!$comment || (int) $comment['user_id'] !== Auth::id() || !$this->accessibleTask((int) $comment['task_id'])) { $this->json(['success' => false, 'message' => 'Comment not found or not deletable.'], 403); }
        Database::execute('DELETE FROM task_comments WHERE id=?', [$comment['id']]); $this->json(['success' => true]);
    }

    public function reaction(): void
    {
        $this->requireCapability('tasks.manage'); $this->csrf();
        $commentId = (int) ($_POST['comment_id'] ?? 0); $reaction = preg_replace('/[^a-z0-9_-]/i', '', (string) ($_POST['reaction'] ?? 'like')) ?: 'like';
        $comment = Database::fetch('SELECT c.id FROM task_comments c JOIN tasks t ON t.id=c.task_id WHERE c.id=? AND t.organization_id=?', [$commentId, tenant_id() ?? 0]);
        if (!$comment) { $this->json(['success' => false, 'message' => 'Comment not found.'], 404); }
        $has = Database::fetch('SELECT comment_id FROM task_comment_reactions WHERE comment_id=? AND user_id=? AND reaction=?', [$commentId, Auth::id(), $reaction]);
        if ($has) Database::execute('DELETE FROM task_comment_reactions WHERE comment_id=? AND user_id=? AND reaction=?', [$commentId, Auth::id(), $reaction]); else Database::execute('INSERT INTO task_comment_reactions (comment_id,user_id,reaction) VALUES (?,?,?)', [$commentId, Auth::id(), $reaction]);
        $this->json(['success' => true, 'active' => !$has]);
    }

    public function attachment(): void
    {
        $this->requireCapability('tasks.manage'); $this->csrf();
        $task = $this->accessibleTask((int) ($_POST['task_id'] ?? 0));
        if (!$task) { $this->json(['success' => false, 'message' => 'Task not found.'], 404); }
        try {
            $path = upload_file('file', 'uploads/tasks', ['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','text/plain'=>'txt','text/csv'=>'csv','application/zip'=>'zip','application/vnd.openxmlformats-officedocument.wordprocessingml.document'=>'docx','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'=>'xlsx'], 20971520);
            if (!$path) { $this->json(['success' => false, 'message' => 'Choose a file.'], 422); }
            $id = Database::insert('INSERT INTO task_attachments (task_id,comment_id,name,file_path,mime,size,uploaded_by) VALUES (?,?,?,?,?,?,?)', [$task['id'], ($_POST['comment_id'] ?? '') ?: null, $_FILES['file']['name'], $path, $_FILES['file']['type'] ?? null, (int) $_FILES['file']['size'], Auth::id()]);
            $this->logTaskActivity((int) $task['id'], 'Attachment Uploaded', 'attachment', $id, $_FILES['file']['name']);
            flash('success', 'Attachment uploaded.'); back();
        } catch (\Throwable $e) { flash('error', $e->getMessage()); back(); }
    }

    public function attachmentDownload(): void
    {
        $this->requireCapability('tasks.view');
        $row = Database::fetch('SELECT a.* FROM task_attachments a WHERE a.id=?', [(int) ($_GET['id'] ?? 0)]);
        if (!$row || !$this->accessibleTask((int) $row['task_id']) || !is_file(PUBLIC_PATH . '/' . ltrim($row['file_path'], '/'))) { http_response_code(404); exit('File not found.'); }
        header('Content-Type: '.($row['mime'] ?: 'application/octet-stream')); header('Content-Length: '.(int) $row['size']); header('Content-Disposition: attachment; filename="'.str_replace('"', '', basename($row['name'])).'"'); readfile(PUBLIC_PATH . '/' . ltrim($row['file_path'], '/')); exit;
    }

    public function attachmentDelete(): void
    {
        $this->requireCapability('tasks.manage'); $this->csrf();
        $row = Database::fetch('SELECT a.* FROM task_attachments a JOIN tasks t ON t.id=a.task_id WHERE a.id=? AND t.organization_id=?', [(int) ($_POST['id'] ?? 0), tenant_id() ?? 0]);
        if (!$row) { $this->json(['success' => false, 'message' => 'Attachment not found.'], 404); }
        if (!in_array(Auth::role(), ['super-administrator','developer'], true) && (int) $row['uploaded_by'] !== Auth::id()) { $this->json(['success' => false, 'message' => 'Not authorized.'], 403); }
        Database::execute('DELETE FROM task_attachments WHERE id=?', [$row['id']]); $file = PUBLIC_PATH . '/' . ltrim($row['file_path'], '/'); if (is_file($file)) @unlink($file); $this->json(['success' => true]);
    }

    public function subtaskStore(): void
    {
        $this->requireCapability('tasks.manage'); $this->csrf();
        $parent = $this->accessibleTask((int) ($_POST['parent_id'] ?? 0)); $name = trim((string) ($_POST['name'] ?? ''));
        if (!$parent || $name === '') { $this->json(['success' => false, 'message' => 'Parent task and title are required.'], 422); }
        $id = Database::insert('INSERT INTO tasks (organization_id,project_id,parent_id,section,assignee_id,name,status,priority,visibility,due_date,due_time,estimated_hours,tags,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [$parent['organization_id'], $parent['project_id'], $parent['id'], $parent['section'], ($_POST['assignee_id'] ?? '') ?: null, $name, 'To Do', $_POST['priority'] ?? 'Medium', $parent['visibility'], ($_POST['due_date'] ?? '') ?: null, ($_POST['due_time'] ?? '') ?: null, ($_POST['estimated_hours'] ?? '') ?: null, '', Auth::id()]);
        $this->logTaskActivity((int) $parent['id'], 'Subtask Added', 'subtask', $id, $name); $this->json(['success' => true, 'id' => $id]);
    }

    public function subtaskUpdate(): void
    {
        $this->requireCapability('tasks.manage'); $this->csrf();
        $task = $this->accessibleTask((int) ($_POST['id'] ?? 0)); if (!$task) { $this->json(['success' => false, 'message' => 'Subtask not found.'], 404); }
        $fields=[];$params=[]; foreach (['name','status','priority','due_date','due_time','estimated_hours','assignee_id'] as $f) if (array_key_exists($f,$_POST)) {$fields[]="`$f`=?";$params[]=$_POST[$f] === '' ? null : $_POST[$f];} if (!$fields) $this->json(['success'=>true]); $params[]=$task['id']; Database::execute('UPDATE tasks SET '.implode(',',$fields).' WHERE id=?',$params); $this->json(['success'=>true]);
    }

    public function subtaskDelete(): void
    {
        $this->requireCapability('tasks.manage'); $this->csrf(); $task=$this->accessibleTask((int)($_POST['id']??0)); if(!$task){$this->json(['success'=>false,'message'=>'Subtask not found.'],404);} Database::execute('DELETE FROM tasks WHERE id=?',[$task['id']]); $this->json(['success'=>true]);
    }

    public function subtaskConvert(): void
    {
        $this->requireCapability('tasks.manage'); $this->csrf(); $task=$this->accessibleTask((int)($_POST['id']??0)); if(!$task){$this->json(['success'=>false,'message'=>'Subtask not found.'],404);} Database::execute('UPDATE tasks SET parent_id=NULL WHERE id=?',[$task['id']]); $this->json(['success'=>true]);
    }

    private function taskFilters(): array
    {
        $sorts = ['name', 'due_date', 'priority', 'status', 'visibility', 'created_at'];
        $requestedSort = (string) ($_GET['sort'] ?? 'due_date');
        return [
            'q' => trim((string) ($_GET['q'] ?? '')),
            'status' => in_array($_GET['status'] ?? '', self::STATUSES, true) ? $_GET['status'] : '',
            'priority' => in_array($_GET['priority'] ?? '', self::PRIORITIES, true) ? $_GET['priority'] : '',
            'visibility' => in_array($_GET['visibility'] ?? '', self::VISIBILITIES, true) ? $_GET['visibility'] : '',
            'sort' => in_array($requestedSort, $sorts, true) ? $requestedSort : 'due_date',
            'dir' => ($_GET['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc',
        ];
    }

    private function myTaskRows(array $filters = []): array
    {
        $me = Auth::id();
        $filters += ['q' => '', 'status' => '', 'priority' => '', 'visibility' => '', 'sort' => 'due_date', 'dir' => 'asc'];
        $where = ['(t.assignee_id=? OR t.created_by=? OR t.id IN (SELECT task_id FROM task_collaborators WHERE user_id=?))'];
        $params = [$me, $me, $me];
        [$orgSql, $orgVal] = tenant_where('t.organization_id');
        if ($orgSql) { $where[] = $orgSql; $params[] = $orgVal; }
        if ($filters['q'] !== '') { $where[] = '(t.name LIKE ? OR t.tags LIKE ? OR p.name LIKE ?)'; $like = '%'.$filters['q'].'%'; array_push($params, $like, $like, $like); }
        if ($filters['status'] !== '') { $where[] = 't.status=?'; $params[] = $filters['status']; }
        if ($filters['priority'] !== '') { $where[] = 't.priority=?'; $params[] = $filters['priority']; }
        if ($filters['visibility'] !== '') { $where[] = 't.visibility=?'; $params[] = $filters['visibility']; }
        $sortMap = ['name' => 't.name', 'due_date' => 't.due_date', 'priority' => 't.priority', 'status' => 't.status', 'visibility' => 't.visibility', 'created_at' => 't.created_at'];
        $sort = $sortMap[$filters['sort']] ?? 't.due_date';
        $dir = strtoupper($filters['dir']) === 'DESC' ? 'DESC' : 'ASC';
        $rows = Database::fetchAll(
            "SELECT t.*, u.full_name assignee_name, p.name project_name
             FROM tasks t LEFT JOIN users u ON u.id=t.assignee_id LEFT JOIN projects p ON p.id=t.project_id
             WHERE ".implode(' AND ', $where)." ORDER BY ".$sort." ".$dir.", t.`order`, t.id", $params);
        foreach ($rows as &$r) {
            $r['collaborators'] = Database::fetchAll('SELECT u.id, u.full_name, u.photo FROM task_collaborators tc JOIN users u ON u.id=tc.user_id WHERE tc.task_id=? ORDER BY u.full_name', [$r['id']]);
            $r['subtasks'] = Database::fetch('SELECT COUNT(*) total, SUM(status="Complete") done FROM tasks WHERE parent_id=?', [$r['id']]);
        }
        unset($r);
        return $rows;
    }

    private function createsCycle(int $taskId, int $dependsOnId): bool
    {
        $visited = [];
        $queue = [$dependsOnId];
        while ($queue) {
            $current = array_shift($queue);
            if ($current === $taskId) return true;
            if (isset($visited[$current])) continue;
            $visited[$current] = true;
            foreach (Database::fetchAll('SELECT depends_on_id FROM task_dependencies WHERE task_id=?', [$current]) as $r) {
                $queue[] = (int) $r['depends_on_id'];
            }
        }
        return false;
    }

    private function requireTaskEdit(array $task): void
    {
        $this->requireCapability('tasks.manage');
        [$sql, $val] = tenant_where('t.organization_id');
        $row = Database::fetch('SELECT id FROM tasks t WHERE t.id=?'.($sql ? ' AND '.$sql : ''), $sql ? [$task['id'], $val] : [$task['id']]);
        if (!$row) { http_response_code(403); view('errors/403', ['title' => 'Access Denied']); exit; }
    }

    private function accessibleTask(int $id): ?array
    {
        if ($id <= 0) return null;
        [$sql, $val] = tenant_where('t.organization_id');
        $task = Database::fetch('SELECT t.*, u.full_name assignee_name, p.name project_name, d.name department_name FROM tasks t LEFT JOIN users u ON u.id=t.assignee_id LEFT JOIN projects p ON p.id=t.project_id LEFT JOIN departments d ON d.id=t.department_id WHERE t.id=?'.($sql ? ' AND '.$sql : ''), $sql ? [$id, $val] : [$id]);
        if (!$task) return null;
        if (Auth::can('tasks.manage') || (int) $task['created_by'] === Auth::id() || (int) $task['assignee_id'] === Auth::id() || $task['visibility'] === 'Public') return $task;
        if (Database::fetch('SELECT 1 FROM task_collaborators WHERE task_id=? AND user_id=?', [$id, Auth::id()])) return $task;
        if ($task['visibility'] === 'Project Members' && $task['project_id'] && Database::fetch('SELECT 1 FROM project_members WHERE project_id=? AND user_id=?', [$task['project_id'], Auth::id()])) return $task;
        return null;
    }

    private function detailPayload(array $task): array
    {
        $task['collaborators'] = Database::fetchAll('SELECT u.id,u.full_name,u.photo FROM task_collaborators tc JOIN users u ON u.id=tc.user_id WHERE tc.task_id=? ORDER BY u.full_name', [$task['id']]);
        $task['subtasks'] = Database::fetchAll('SELECT t.*,u.full_name assignee_name FROM tasks t LEFT JOIN users u ON u.id=t.assignee_id WHERE t.parent_id=? ORDER BY t.`order`,t.id', [$task['id']]);
        $task['subtask_progress'] = ['done' => count(array_filter($task['subtasks'], static fn($s) => $s['status'] === 'Complete')), 'total' => count($task['subtasks'])];
        $task['comments'] = Database::fetchAll('SELECT c.*,u.full_name,u.photo FROM task_comments c JOIN users u ON u.id=c.user_id WHERE c.task_id=? ORDER BY c.created_at ASC', [$task['id']]);
        $task['attachments'] = Database::fetchAll('SELECT a.*,u.full_name uploaded_by_name FROM task_attachments a LEFT JOIN users u ON u.id=a.uploaded_by WHERE a.task_id=? ORDER BY a.created_at DESC', [$task['id']]);
        $task['activity'] = Database::fetchAll('SELECT a.*,u.full_name FROM task_activity a LEFT JOIN users u ON u.id=a.user_id WHERE a.task_id=? ORDER BY a.created_at DESC LIMIT 50', [$task['id']]);
        $task['users'] = Database::fetchAll('SELECT id,full_name FROM users WHERE status="Active" ORDER BY full_name');
        $task['current_user_id'] = Auth::id();
        $like = Database::fetch('SELECT task_id FROM task_likes WHERE task_id=? AND user_id=?', [$task['id'], Auth::id()]);
        $task['liked'] = (bool) $like;
        return $task;
    }

    private function logTaskActivity(int $taskId, string $action, ?string $field = null, mixed $old = null, mixed $new = null, ?string $details = null): void
    {
        try { Database::execute('INSERT INTO task_activity (task_id,user_id,action,field_name,old_value,new_value,details) VALUES (?,?,?,?,?,?,?)', [$taskId, Auth::id(), $action, $field, $old === null ? null : (string) $old, $new === null ? null : (string) $new, $details]); } catch (\Throwable) {}
    }

    private function cleanRichText(string $value): string
    {
        $clean = strip_tags($value, '<b><strong><i><em><u><ul><ol><li><p><br><h1><h2><h3><h4><a>');
        return preg_replace_callback('/\s(href\s*=\s*["\'])([^"\']+)(["\'])/i', static function ($m) {
            return in_array(strtolower(parse_url(html_entity_decode($m[2]), PHP_URL_SCHEME) ?: ''), ['http', 'https', 'mailto'], true) ? $m[0] : ' href="#"';
        }, $clean) ?? '';
    }

    private function accessibleProject(int $projectId): bool
    {
        [$sql, $val] = tenant_where('p.organization_id');
        return (bool) Database::fetch('SELECT id FROM projects p WHERE p.id=? AND p.archived=0'.($sql ? ' AND '.$sql : ''), $sql ? [$projectId, $val] : [$projectId]);
    }

    private function resolveOrganizationId(?int $projectId): int
    {
        if ($projectId) {
            $project = Database::fetch('SELECT organization_id FROM projects WHERE id=? AND archived=0 LIMIT 1', [$projectId]);
            if (!$project || !(int) $project['organization_id']) throw new RuntimeException('The selected project does not have a valid workspace.');
            return (int) $project['organization_id'];
        }
        $organizationId = tenant_id();
        if ($organizationId !== null && $organizationId > 0) return $organizationId;
        if (in_array(Auth::role(), ['super-administrator', 'developer'], true)) {
            $organization = Database::fetch('SELECT id FROM organizations WHERE status="Active" ORDER BY id LIMIT 1');
            if ($organization && (int) $organization['id'] > 0) return (int) $organization['id'];
        }
        throw new RuntimeException('Select an active workspace before creating a task.');
    }

    private function validated(?array $task): array
    {
        $name = trim($_POST['name'] ?? '');
        if ($name === '') throw new RuntimeException('Task title cannot be empty.');
        $defaultStatus = $task['status'] ?? 'To Do';
        $defaultPriority = $task['priority'] ?? 'Medium';
        $defaultVisibility = $task['visibility'] ?? 'Private';
        $requestedStatus = (string) ($_POST['status'] ?? $defaultStatus);
        $requestedPriority = (string) ($_POST['priority'] ?? $defaultPriority);
        $requestedVisibility = (string) ($_POST['visibility'] ?? $defaultVisibility);
        $status = in_array($requestedStatus, self::STATUSES, true) ? $requestedStatus : 'To Do';
        $priority = in_array($requestedPriority, self::PRIORITIES, true) ? $requestedPriority : 'Medium';
        $visibility = in_array($requestedVisibility, self::VISIBILITIES, true) ? $requestedVisibility : 'Private';
        $assigneeId = ($_POST['assignee_id'] ?? '') !== '' ? (int) $_POST['assignee_id'] : null;
        if ($assigneeId && !Database::fetch('SELECT id FROM users WHERE id=? AND status="Active"', [$assigneeId])) throw new RuntimeException('Assignee is invalid or inactive.');
        $dueDate = ($_POST['due_date'] ?? '') ?: null;
        $dueTime = ($_POST['due_time'] ?? '') ?: null;
        if ($dueDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) throw new RuntimeException('Invalid due date.');
        $requestedReminder = (string) ($_POST['reminder_option'] ?? 'custom');
        $reminderOption = in_array($requestedReminder, ['due', 'one_hour', 'one_day', 'custom'], true) ? $requestedReminder : 'custom';
        $reminderAt = ($_POST['reminder_at'] ?? '') ?: null;
        if ($dueDate && $reminderOption !== 'custom') {
            $base = new \DateTimeImmutable($dueDate.' '.(($_POST['due_time'] ?? '') ?: '23:59:00'));
            $reminderAt = match ($reminderOption) { 'due' => $base->format('Y-m-d H:i:s'), 'one_hour' => $base->modify('-1 hour')->format('Y-m-d H:i:s'), 'one_day' => $base->modify('-1 day')->format('Y-m-d H:i:s'), default => $reminderAt };
        }
        return [
            'project_id' => ($_POST['project_id'] ?? '') !== '' ? (int) $_POST['project_id'] : null,
            'department_id' => ($_POST['department_id'] ?? '') !== '' ? (int) $_POST['department_id'] : null,
            'section' => ($_POST['section'] ?? '') !== '' ? trim($_POST['section']) : null,
            'assignee_id' => $assigneeId,
            'name' => $name,
            'description' => trim($_POST['description'] ?? ''),
            'status' => $status,
            'priority' => $priority,
            'visibility' => $visibility,
            'due_date' => $dueDate,
            'due_time' => $dueTime,
            'reminder_at' => $reminderAt,
            'estimated_hours' => ($_POST['estimated_hours'] ?? '') !== '' ? (float) $_POST['estimated_hours'] : null,
            'tags' => trim($_POST['tags'] ?? ''),
            'collaborator_ids' => array_map('intval', $_POST['collaborator_ids'] ?? []),
        ];
    }

    private function syncCollaborators(int $taskId, array $userIds): void
    {
        Database::execute('DELETE FROM task_collaborators WHERE task_id=?', [$taskId]);
        foreach (array_unique(array_filter($userIds)) as $uid) {
            Database::execute('INSERT IGNORE INTO task_collaborators (task_id, user_id) VALUES (?,?)', [$taskId, $uid]);
        }
    }

    private function notifyAssignment(int $taskId, ?int $assigneeId, array $collaboratorIds): void
    {
        $task = Database::fetch('SELECT name FROM tasks WHERE id=?', [$taskId]);
        if ($assigneeId && $assigneeId !== Auth::id()) {
            notify_user($assigneeId, 'task', 'Task Assigned', 'You were assigned: ' . $task['name'], 'my-tasks');
        }
        foreach ($collaboratorIds as $uid) {
            if ($uid !== Auth::id() && $uid !== $assigneeId) {
                notify_user($uid, 'task', 'Task Collaboration', 'You were added to: ' . $task['name'], 'my-tasks');
            }
        }
    }

    private function notifyTaskCompleted(array $task): void
    {
        foreach (array_unique(array_filter([(int) ($task['assignee_id'] ?? 0), (int) ($task['created_by'] ?? 0)])) as $recipient) {
            if ($recipient !== Auth::id()) notify_event($recipient, 'task_completed', 'success', 'Task completed', $task['name'], 'my-tasks?task='.$task['id'], 'task-completed|'.$task['id'].'|'.$recipient, 'task', (int) $task['id']);
        }
    }

    private function buildSections(array $tasks, string $group = 'smart'): array
    {
        if ($group === 'status') {
            $sections = array_fill_keys(self::STATUSES, []);
            foreach ($tasks as $task) $sections[$task['status'] ?? 'To Do'][] = $task;
            return $sections;
        }
        if (in_array($group, ['project', 'assignee', 'priority', 'section'], true)) {
            $sections = [];
            foreach ($tasks as $task) {
                $key = match ($group) {
                    'project' => $task['project_name'] ?: 'No project',
                    'assignee' => $task['assignee_name'] ?: 'Unassigned',
                    'priority' => $task['priority'] ?: 'Medium',
                    default => $task['section'] ?: 'No section',
                };
                $sections[$key][] = $task;
            }
            return $sections;
        }
        $sections = ['Recently Assigned' => [], 'Today' => [], 'Upcoming' => [], 'Overdue' => [], 'Completed' => [], 'Other' => []];
        $today = date('Y-m-d');
        foreach ($tasks as $t) {
            if ($t['section']) {
                $sections[$t['section']][] = $t;
                continue;
            }
            if ($t['status'] === 'Complete') { $sections['Completed'][] = $t; continue; }
            if ($t['due_date'] && $t['due_date'] < $today) { $sections['Overdue'][] = $t; continue; }
            if ($t['due_date'] === $today) { $sections['Today'][] = $t; continue; }
            if ($t['due_date'] && $t['due_date'] > $today) { $sections['Upcoming'][] = $t; continue; }
            if (strtotime($t['created_at']) > strtotime('-7 days')) { $sections['Recently Assigned'][] = $t; continue; }
            $sections['Other'][] = $t;
        }
        // also collect any custom sections referenced by tasks
        foreach ($tasks as $t) {
            if ($t['section'] && !isset($sections[$t['section']])) $sections[$t['section']] = [];
        }
        return $sections;
    }

    private function recalcProgress(?int $projectId): void
    {
        if (!$projectId) return;
        $row = Database::fetch('SELECT COUNT(*) total, SUM(status="Complete") done FROM tasks WHERE project_id=?', [$projectId]);
        $total = (int) ($row['total'] ?? 0);
        $done = (int) ($row['done'] ?? 0);
        $progress = $total > 0 ? (int) round($done / $total * 100) : 0;
        Database::execute('UPDATE projects SET progress=? WHERE id=?', [$progress, $projectId]);
    }
}
