<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Services\NotificationService;
use RuntimeException;

final class ClientPortalController extends BaseController
{
    public function index(): void
    {
        $this->can('client.portal');
        $projects = $this->projects();
        $project = $this->project((int) ($_GET['project_id'] ?? ($projects[0]['id'] ?? 0)));
        if (!$project) { view('portal/client', ['title' => 'Client Portal', 'projects' => $projects, 'project' => null]); return; }
        $data = $this->projectData($project);
        view('portal/client', compact('projects', 'project') + $data + ['title' => $project['name'].' · Client Portal']);
    }

    public function requestStore(): void
    {
        $this->can('client.portal'); $this->csrf();
        $project = $this->project((int) ($_POST['project_id'] ?? 0));
        $title = trim((string) ($_POST['title'] ?? '')); $description = trim((string) ($_POST['description'] ?? ''));
        $priority = in_array($_POST['priority'] ?? 'Medium', ['Low','Medium','High','Urgent'], true) ? $_POST['priority'] : 'Medium';
        if (!$project || $title === '') { flash('error', 'Choose an assigned project and enter a request title.'); back(); }
        $path = $name = $mime = null; $size = null;
        if (!empty($_FILES['attachment']['name'])) {
            try { $path = upload_file('attachment', 'uploads/client-requests', ['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','text/plain'=>'txt','application/zip'=>'zip'], 10485760); $name = $_FILES['attachment']['name']; $mime = $_FILES['attachment']['type'] ?? null; $size = (int) ($_FILES['attachment']['size'] ?? 0); } catch (RuntimeException $e) { flash('error', $e->getMessage()); back(); }
        }
        $client = $this->clientForUser();
        $id = Database::insert('INSERT INTO client_work_requests (organization_id,client_id,project_id,requested_by,title,description,priority,required_date,attachment_name,attachment_path,attachment_mime,attachment_size) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', [$project['organization_id'], $client['id'], $project['id'], Auth::id(), $title, $description, $priority, ($_POST['required_date'] ?? '') ?: null, $name, $path, $mime, $size]);
        activity('Client Work Request Submitted', 'client_work_requests', $id, $title);
        $recipients = array_unique(array_merge([(int) $project['owner_id']], array_map('intval', array_column(Database::fetchAll('SELECT user_id FROM project_members WHERE project_id=?', [$project['id']]), 'user_id'))));
        foreach ($recipients as $recipient) if ($recipient) notify_event($recipient, 'client_work_request', 'info', 'New client work request', $title, 'client-requests', 'client-work-request|'.$id.'|'.$recipient, 'client_work_request', $id);
        flash('success', 'Your work request was submitted.'); redirect('client/portal', ['project_id' => $project['id']]);
    }

    public function reply(): void
    {
        $this->can('client.portal'); $this->csrf(); $project = $this->project((int) ($_POST['project_id'] ?? 0)); $body = trim((string) ($_POST['body'] ?? ''));
        $update = Database::fetch('SELECT id FROM client_project_updates WHERE id=? AND project_id=? AND visible_to_client=1', [(int) ($_POST['update_id'] ?? 0), $project['id'] ?? 0]);
        if (!$project || !$update || $body === '') { flash('error', 'That discussion is not available.'); back(); }
        Database::insert('INSERT INTO client_portal_messages (project_id,update_id,user_id,body) VALUES (?,?,?,?)', [$project['id'], $update['id'], Auth::id(), $body]);
        activity('Client Portal Reply Added', 'client_project_updates', (int) $update['id'], 'Client reply');
        flash('success', 'Reply posted.'); redirect('client/portal', ['project_id' => $project['id']]);
    }

    public function requests(): void
    {
        $this->requireCapability('projects.manage');
        $org = tenant_id() ?? 0;
        $requests = Database::fetchAll('SELECT r.*,c.name client_name,p.name project_name,u.full_name requester_name FROM client_work_requests r JOIN clients c ON c.id=r.client_id LEFT JOIN projects p ON p.id=r.project_id JOIN users u ON u.id=r.requested_by WHERE r.organization_id=? ORDER BY r.created_at DESC', [$org]);
        view('client-requests/index', compact('requests') + ['title' => 'Client Work Requests']);
    }

    public function convertRequest(): void
    {
        $this->requireCapability('tasks.manage'); $this->csrf(); $id = (int) ($_POST['id'] ?? 0); $org = tenant_id() ?? 0;
        $request = Database::fetch('SELECT * FROM client_work_requests WHERE id=? AND organization_id=?', [$id, $org]);
        if (!$request || $request['status'] === 'Converted') { flash('error', 'Request not found or already converted.'); back(); }
        $project = $request['project_id'] ? Database::fetch('SELECT * FROM projects WHERE id=? AND organization_id=?', [$request['project_id'], $org]) : null;
        $taskId = Database::insert('INSERT INTO tasks (organization_id,project_id,department_id,assignee_id,name,description,status,priority,due_date,created_by) VALUES (?,?,?,?,?,?,?,?,?,?)', [$org, $request['project_id'], $project['department_id'] ?? null, $project['owner_id'] ?? null, $request['title'], "Client request #{$id}\n\n".$request['description'], 'To Do', $request['priority'], $request['required_date'], Auth::id()]);
        Database::execute('UPDATE client_work_requests SET status="Converted",converted_task_id=? WHERE id=?', [$taskId, $id]);
        notify_event((int) $request['requested_by'], 'client_work_request', 'success', 'Work request converted', $request['title'], 'my-tasks?task='.$taskId, 'client-request-converted|'.$id.'|'.$request['requested_by'], 'task', $taskId);
        activity('Client Work Request Converted', 'client_work_requests', $id, (string) $taskId);
        flash('success', 'Request converted into a task.'); back();
    }

    private function projectData(array $project): array
    {
        $updates = Database::fetchAll('SELECT u.*,a.full_name author_name FROM client_project_updates u LEFT JOIN users a ON a.id=u.created_by WHERE u.project_id=? AND u.visible_to_client=1 ORDER BY u.created_at DESC LIMIT 20', [$project['id']]);
        foreach ($updates as &$update) $update['replies'] = Database::fetchAll('SELECT m.*,u.full_name FROM client_portal_messages m JOIN users u ON u.id=m.user_id WHERE m.update_id=? ORDER BY m.created_at', [$update['id']]);
        unset($update);
        return ['latestUpdate' => $updates[0] ?? null, 'updates' => $updates, 'milestones' => Database::fetchAll('SELECT * FROM milestones WHERE project_id=? ORDER BY due_date IS NULL,due_date,`order`', [$project['id']]), 'checklist' => Database::fetchAll('SELECT * FROM client_checklist_items WHERE project_id=? AND approved=1 ORDER BY sort_order,id', [$project['id']]), 'files' => Database::fetchAll('SELECT f.*,u.full_name uploader_name FROM project_files f LEFT JOIN users u ON u.id=f.uploaded_by WHERE f.project_id=? AND f.client_visible=1 ORDER BY f.created_at DESC', [$project['id']])];
    }

    private function projects(): array
    {
        $client = $this->clientForUser(); if (!$client) return [];
        return Database::fetchAll('SELECT p.*,c.name client_name FROM projects p JOIN clients c ON c.id=p.client_id WHERE p.client_id=? AND p.organization_id=? AND p.archived=0 AND p.visibility<>"Private" ORDER BY p.updated_at DESC', [$client['id'], $client['organization_id']]);
    }

    private function project(int $id): ?array
    {
        $client = $this->clientForUser(); if (!$client || $id <= 0) return null;
        return Database::fetch('SELECT p.*,c.name client_name FROM projects p JOIN clients c ON c.id=p.client_id WHERE p.id=? AND p.client_id=? AND p.organization_id=? AND p.archived=0 AND p.visibility<>"Private"', [$id, $client['id'], $client['organization_id']]);
    }

    private function clientForUser(): ?array
    {
        return Database::fetch('SELECT c.* FROM clients c JOIN users u ON u.organization_id=c.organization_id WHERE c.status="Active" AND u.id=? AND (c.id IN (SELECT client_id FROM client_user_links WHERE user_id=?) OR LOWER(c.email)=LOWER(u.email)) ORDER BY c.id LIMIT 1', [Auth::id(), Auth::id()]);
    }
}
