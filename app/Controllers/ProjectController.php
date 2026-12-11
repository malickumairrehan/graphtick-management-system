<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use RuntimeException;

final class ProjectController extends BaseController
{
    public function index(): void
    {
        $this->requireCapability('projects.view');
        $q = trim($_GET['q'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $priority = trim($_GET['priority'] ?? '');
        $where = ['p.organization_id=?', 'p.archived=0'];
        $params = [tenant_id() ?? 0];
        if ($q !== '') { $where[] = '(p.name LIKE ? OR p.project_id LIKE ?)'; $like = "%{$q}%"; array_push($params, $like, $like); }
        if (in_array($status, ['Not Started','On Track','At Risk','On Hold','Completed','Cancelled'], true)) { $where[] = 'p.status=?'; $params[] = $status; }
        if (in_array($priority, ['Low','Medium','High','Urgent'], true)) { $where[] = 'p.priority=?'; $params[] = $priority; }
        if (!in_array(Auth::role(), ['super-administrator','developer'], true) && !Auth::can('projects.manage')) {
            $where[] = "(p.visibility != 'Private' OR p.owner_id=" . (int) Auth::id() . " OR p.id IN (SELECT project_id FROM project_members WHERE user_id=" . (int) Auth::id() . "))";
        }
        $w = implode(' AND ', $where);
        $projects = Database::fetchAll(
            "SELECT p.*, u.full_name owner_name, c.name client_name, d.name department_name,
                    (SELECT COUNT(*) FROM milestones m WHERE m.project_id=p.id) milestone_count,
                    (SELECT COUNT(*) FROM tasks t WHERE t.project_id=p.id) task_count,
                    (SELECT COUNT(*) FROM tasks t WHERE t.project_id=p.id AND t.status='Done') task_done
             FROM projects p
             LEFT JOIN users u ON u.id=p.owner_id
             LEFT JOIN clients c ON c.id=p.client_id
             LEFT JOIN departments d ON d.id=p.department_id
             WHERE {$w} ORDER BY p.priority DESC, p.created_at DESC", $params);
        view('projects/index', compact('projects', 'q', 'status', 'priority') + ['title' => 'Projects']);
    }

    public function portfolio(): void
    {
        $this->requireCapability('projects.view');
        [$sql, $val] = tenant_where('p.organization_id');
        $where = $sql ? [$sql] : ['1=1'];
        $params = $sql ? [$val] : [];
        $projects = Database::fetchAll(
            "SELECT p.*, u.full_name owner_name,
                    (SELECT COUNT(*) FROM milestones m WHERE m.project_id=p.id) milestone_count
             FROM projects p LEFT JOIN users u ON u.id=p.owner_id
             WHERE p.archived=0 AND " . implode(' AND ', $where) . " ORDER BY p.due_date IS NULL, p.due_date, p.priority DESC", $params);
        view('projects/portfolio', compact('projects') + ['title' => 'Project Portfolio']);
    }

    public function create(): void { $this->requireCapability('projects.manage'); $this->form(null); }

    public function store(): void
    {
        $this->requireCapability('projects.manage');
        $this->csrf();
        $d = $this->validated();
        try {
            $id = Database::insert(
                'INSERT INTO projects (organization_id, project_id, name, description, department_id, client_id, owner_id, status, priority, progress, visibility, start_date, due_date, color, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$this->resolveOrgId(), $this->nextProjectId(), $d['name'], $d['description'], $d['department_id'], $d['client_id'], $d['owner_id'], $d['status'], $d['priority'], 0, $d['visibility'], $d['start_date'], $d['due_date'], $d['color'], Auth::id()]
            );
            $this->logActivity($id, 'Project Created', 'project', $id, $d['name']);
            activity('Project Created', 'projects', $id, $d['name']);
            flash('success', 'Project created.');
            redirect('projects/show', ['id' => $id]);
        } catch (\Throwable $e) {
            set_old($_POST);
            flash('error', $e->getMessage());
            redirect('projects/create');
        }
    }

    public function show(): void
    {
        $this->requireCapability('projects.view');
        $id = (int) ($_GET['id'] ?? 0);
        $project = $this->find($id);
        if (!$project) { flash('error', 'Project not found.'); redirect('projects'); }
        $this->requireProjectAccess($project);
        $team = Database::fetchAll('SELECT u.id,u.full_name,u.email,u.photo,pm.role FROM project_members pm JOIN users u ON u.id=pm.user_id WHERE pm.project_id=? ORDER BY u.full_name', [$id]);
        $milestones = Database::fetchAll('SELECT * FROM milestones WHERE project_id=? ORDER BY due_date IS NULL, due_date, `order`', [$id]);
        $recentActivity = Database::fetchAll('SELECT pa.*, u.full_name FROM project_activity pa LEFT JOIN users u ON u.id=pa.user_id WHERE pa.project_id=? ORDER BY pa.created_at DESC LIMIT 15', [$id]);
        $tasks = Database::fetchAll('SELECT t.*, u.full_name assignee_name FROM tasks t LEFT JOIN users u ON u.id=t.assignee_id WHERE t.project_id=? ORDER BY t.section, t.`order`, t.id', [$id]);
        $members = Database::fetchAll('SELECT id, full_name, email FROM users WHERE status="Active" ORDER BY full_name');
        $files = Database::fetchAll('SELECT f.*, u.full_name uploader_name FROM project_files f LEFT JOIN users u ON u.id=f.uploaded_by WHERE f.project_id=? ORDER BY f.created_at DESC', [$id]);
        view('projects/show', compact('project', 'team', 'milestones', 'recentActivity', 'tasks', 'members', 'files') + ['title' => 'Project']);
    }

    public function edit(): void
    {
        $this->requireCapability('projects.manage');
        $project = $this->find((int) ($_GET['id'] ?? 0));
        if (!$project) { flash('error', 'Project not found.'); redirect('projects'); }
        $this->form($project);
    }

    public function update(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $this->requireCapability('projects.manage');
        $this->csrf();
        $project = $this->find($id);
        if (!$project) { flash('error', 'Project not found.'); redirect('projects'); }
        $d = $this->validated();
        Database::execute(
            'UPDATE projects SET name=?, description=?, department_id=?, client_id=?, owner_id=?, status=?, priority=?, visibility=?, start_date=?, due_date=?, color=? WHERE id=?',
            [$d['name'], $d['description'], $d['department_id'], $d['client_id'], $d['owner_id'], $d['status'], $d['priority'], $d['visibility'], $d['start_date'], $d['due_date'], $d['color'], $id]
        );
        $this->logActivity($id, 'Project Updated', 'project', $id, $d['name']);
        activity('Project Updated', 'projects', $id, $d['name']);
        flash('success', 'Project updated.');
        redirect('projects/show', ['id' => $id]);
    }

    public function duplicate(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $this->requireCapability('projects.manage');
        $this->csrf();
        $project = $this->find($id);
        if (!$project) { flash('error', 'Project not found.'); redirect('projects'); }
        $newId = Database::insert(
            'INSERT INTO projects (organization_id, project_id, name, description, department_id, client_id, owner_id, status, priority, progress, visibility, start_date, due_date, color, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$project['organization_id'], $this->nextProjectId(), $project['name'] . ' (copy)', $project['description'], $project['department_id'], $project['client_id'], $project['owner_id'], 'Not Started', $project['priority'], 0, $project['visibility'], $project['start_date'], $project['due_date'], $project['color'], Auth::id()]
        );
        activity('Project Duplicated', 'projects', $newId, $project['name']);
        flash('success', 'Project duplicated.');
        redirect('projects/show', ['id' => $newId]);
    }

    public function archive(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $this->requireCapability('projects.manage');
        $this->csrf();
        if (!$this->find($id)) { flash('error', 'Project not found.'); redirect('projects'); }
        Database::execute('UPDATE projects SET archived=1 WHERE id=?', [$id]);
        activity('Project Archived', 'projects', $id);
        flash('success', 'Project archived.');
        back();
    }

    public function members(): void
    {
        $id = (int) ($_POST['project_id'] ?? 0);
        $this->requireCapability('projects.manage');
        $this->csrf();
        $project = $this->find($id);
        if (!$project) { flash('error', 'Project not found.'); redirect('projects'); }
        $userId = (int) ($_POST['user_id'] ?? 0);
        $role = in_array($_POST['role'] ?? 'member', ['owner', 'member', 'viewer'], true) ? $_POST['role'] : 'member';
        $action = $_POST['action'] ?? 'add';
        if ($userId <= 0 || !Database::fetch('SELECT id FROM users WHERE id=?', [$userId])) { flash('error', 'Select a valid user.'); back(); }
        if ($action === 'remove') {
            Database::execute('DELETE FROM project_members WHERE project_id=? AND user_id=?', [$id, $userId]);
            flash('success', 'Member removed.');
        } else {
            Database::execute('INSERT INTO project_members (project_id, user_id, role) VALUES (?,?,?) ON DUPLICATE KEY UPDATE role=VALUES(role)', [$id, $userId, $role]);
            notify_event($userId, 'project', 'info', 'Project assignment', 'You were added to project: '.$project['name'], 'projects/show?id='.$id, 'project-assigned|'.$id.'|'.$userId, 'project', $id);
            flash('success', 'Member assigned.');
        }
        $this->logActivity($id, 'Team Updated', 'project_member', $userId);
        back();
    }

    public function milestoneStore(): void
    {
        $id = (int) ($_POST['project_id'] ?? 0);
        $this->requireCapability('projects.manage');
        $this->csrf();
        $project = $this->find($id);
        if (!$project) { flash('error', 'Project not found.'); redirect('projects'); }
        $name = trim($_POST['name'] ?? '');
        if ($name === '') { flash('error', 'Milestone name is required.'); back(); }
        $milestoneId = Database::insert('INSERT INTO milestones (project_id, name, due_date) VALUES (?,?,?)', [$id, $name, ($_POST['due_date'] ?? '') ?: null]);
        $recipients = array_unique(array_merge([(int) $project['owner_id']], array_map('intval', array_column(Database::fetchAll('SELECT user_id FROM project_members WHERE project_id=?', [$id]), 'user_id'))));
        foreach ($recipients as $recipient) { if ($recipient && $recipient !== Auth::id()) notify_event($recipient, 'milestone', 'info', 'Project milestone', $name.' was added to '.$project['name'], 'projects/show?id='.$id, 'milestone-created|'.$milestoneId.'|'.$recipient, 'milestone', (int) $milestoneId); }
        $this->logActivity($id, 'Milestone Added', 'milestone', null, $name);
        flash('success', 'Milestone added.');
        back();
    }

    public function milestoneDelete(): void
    {
        $id = (int) ($_POST['project_id'] ?? 0);
        $this->requireCapability('projects.manage');
        $this->csrf();
        if (!$this->find($id)) { flash('error', 'Project not found.'); redirect('projects'); }
        Database::execute('DELETE FROM milestones WHERE id=? AND project_id=?', [(int) ($_POST['milestone_id'] ?? 0), $id]);
        flash('success', 'Milestone removed.');
        back();
    }

    public function fileStore(): void
    {
        $id = (int) ($_POST['project_id'] ?? 0);
        $this->requireCapability('projects.manage');
        $this->csrf();
        if (!$this->find($id)) { flash('error', 'Project not found.'); redirect('projects'); }
        try {
            $path = upload_file('file', 'uploads/projects', [
                'application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
                'application/zip' => 'zip', 'application/msword' => 'doc', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
                'application/vnd.ms-excel' => 'xls', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
                'text/plain' => 'txt', 'text/csv' => 'csv',
            ], 20971520);
            $name = $_FILES['file']['name'];
            Database::insert('INSERT INTO project_files (project_id, name, file_path, mime, size, client_visible, uploaded_by) VALUES (?,?,?,?,?,?,?)', [$id, $name, $path, $_FILES['file']['type'] ?? null, (int) ($_FILES['file']['size'] ?? 0), isset($_POST['client_visible']) ? 1 : 0, Auth::id()]);
            $this->logActivity($id, 'File Uploaded', 'project_file', null, $name);
            flash('success', 'File uploaded.');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
        }
        back();
    }

    public function clientUpdateStore(): void
    {
        $id = (int) ($_POST['project_id'] ?? 0); $this->requireCapability('projects.manage'); $this->csrf();
        if (!$this->find($id)) { flash('error', 'Project not found.'); back(); }
        $title = trim((string) ($_POST['title'] ?? '')); $body = trim((string) ($_POST['body'] ?? ''));
        if ($title === '' || $body === '') { flash('error', 'Update title and description are required.'); back(); }
        $status = in_array($_POST['status'] ?? 'On Track', ['On Track','At Risk','Blocked'], true) ? $_POST['status'] : 'On Track';
        $updateId = Database::insert('INSERT INTO client_project_updates (project_id,title,body,status,visible_to_client,created_by) VALUES (?,?,?,?,?,?)', [$id, $title, $body, $status, isset($_POST['visible_to_client']) ? 1 : 0, Auth::id()]);
        $this->logActivity($id, 'Client Update Published', 'client_project_update', $updateId, $title); flash('success', 'Project update saved.'); back();
    }

    public function checklistStore(): void
    {
        $id = (int) ($_POST['project_id'] ?? 0); $this->requireCapability('projects.manage'); $this->csrf();
        if (!$this->find($id)) { flash('error', 'Project not found.'); back(); }
        $title = trim((string) ($_POST['title'] ?? '')); if ($title === '') { flash('error', 'Checklist title is required.'); back(); }
        $itemId = Database::insert('INSERT INTO client_checklist_items (project_id,title,approved,created_by) VALUES (?,?,?,?)', [$id, $title, isset($_POST['approved']) ? 1 : 0, Auth::id()]);
        $this->logActivity($id, 'Client Checklist Item Added', 'client_checklist_item', $itemId, $title); flash('success', 'Checklist item saved.'); back();
    }

    public function fileVisibility(): void
    {
        $id = (int) ($_POST['project_id'] ?? 0); $fileId = (int) ($_POST['file_id'] ?? 0); $this->requireCapability('projects.manage'); $this->csrf();
        if (!$this->find($id)) { flash('error', 'Project not found.'); back(); }
        Database::execute('UPDATE project_files SET client_visible=? WHERE id=? AND project_id=?', [isset($_POST['client_visible']) ? 1 : 0, $fileId, $id]);
        flash('success', 'Client file visibility updated.'); back();
    }

    private function find(int $id): ?array
    {
        [$sql, $val] = tenant_where('p.organization_id');
        return Database::fetch(
            'SELECT p.*, u.full_name owner_name, c.name client_name, d.name department_name
             FROM projects p LEFT JOIN users u ON u.id=p.owner_id LEFT JOIN clients c ON c.id=p.client_id LEFT JOIN departments d ON d.id=p.department_id
             WHERE p.id=?'.($sql ? ' AND '.$sql : ''), $sql ? [$id, $val] : [$id]);
    }

    private function requireProjectAccess(array $project): void
    {
        if (in_array(Auth::role(), ['super-administrator', 'developer'], true)) return;
        if (Auth::can('projects.manage')) return;
        if ((int) $project['owner_id'] === Auth::id()) return;
        if (Database::fetch('SELECT 1 FROM project_members WHERE project_id=? AND user_id=?', [$project['id'], Auth::id()])) return;
        if ($project['visibility'] !== 'Private') return;
        http_response_code(403);
        view('errors/403', ['title' => 'Access Denied']);
        exit;
    }

    private function form(?array $project): void
    {
        $isSuper = in_array(Auth::role(), ['super-administrator', 'developer'], true);
        $workspaces = $isSuper ? Database::fetchAll('SELECT id, name FROM organizations WHERE status="Active" ORDER BY name') : [];
        [$depSql, $depVal] = tenant_where('organization_id');
        $departments = Database::fetchAll('SELECT id, name FROM departments WHERE status="Active"'.($depSql ? ' AND '.$depSql : '').' ORDER BY name', $depSql ? [$depVal] : []);
        [$cliSql, $cliVal] = tenant_where('organization_id');
        $clients = Database::fetchAll('SELECT id, name FROM clients WHERE status="Active"'.($cliSql ? ' AND '.$cliSql : '').' ORDER BY name', $cliSql ? [$cliVal] : []);
        $users = Database::fetchAll('SELECT id, full_name FROM users WHERE status="Active" ORDER BY full_name');
        view('projects/form', compact('project', 'workspaces', 'departments', 'clients', 'users') + ['title' => $project ? 'Edit Project' : 'Create Project']);
    }

    private function resolveOrgId(): int
    {
        $tid = tenant_id();
        if ($tid !== null) return $tid;
        $orgId = (int) ($_POST['organization_id'] ?? 0);
        if ($orgId <= 0) throw new RuntimeException('Select a workspace.');
        return $orgId;
    }

    private function validated(): array
    {
        $name = trim($_POST['name'] ?? '');
        if ($name === '') throw new RuntimeException('Project name is required.');
        $status = in_array($_POST['status'] ?? 'Not Started', ['Not Started','On Track','At Risk','On Hold','Completed','Cancelled'], true) ? $_POST['status'] : 'Not Started';
        $priority = in_array($_POST['priority'] ?? 'Medium', ['Low','Medium','High','Urgent'], true) ? $_POST['priority'] : 'Medium';
        $visibility = in_array($_POST['visibility'] ?? 'Public', ['Public','Private','Client'], true) ? $_POST['visibility'] : 'Public';
        return [
            'name' => $name, 'description' => trim($_POST['description'] ?? ''),
            'department_id' => ($_POST['department_id'] ?? '') !== '' ? (int) $_POST['department_id'] : null,
            'client_id' => ($_POST['client_id'] ?? '') !== '' ? (int) $_POST['client_id'] : null,
            'owner_id' => ($_POST['owner_id'] ?? '') !== '' ? (int) $_POST['owner_id'] : null,
            'status' => $status, 'priority' => $priority, 'visibility' => $visibility,
            'start_date' => ($_POST['start_date'] ?? '') ?: null, 'due_date' => ($_POST['due_date'] ?? '') ?: null,
            'color' => trim($_POST['color'] ?? '') ?: null,
        ];
    }

    private function nextProjectId(): string
    {
        $row = Database::fetch('SELECT COUNT(*) c FROM projects');
        return 'PRJ-' . str_pad((string) ((int) ($row['c'] ?? 0) + 1), 4, '0', STR_PAD_LEFT);
    }

    private function logActivity(int $projectId, string $action, string $entityType = '', ?int $entityId = null, string $details = ''): void
    {
        Database::insert('INSERT INTO project_activity (project_id, user_id, action, entity_type, entity_id, details) VALUES (?,?,?,?,?,?)', [$projectId, Auth::id(), $action, $entityType, $entityId, $details]);
    }
}
