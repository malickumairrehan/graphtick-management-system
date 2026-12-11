<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use RuntimeException;

final class WorkspaceController extends BaseController
{
    public function index(): void
    {
        $this->requireCapability('workspace.view');
        $isSuper = in_array(Auth::role(), ['super-administrator', 'developer'], true);
        if ($isSuper) {
            $workspaces = Database::fetchAll(
                'SELECT o.*, u.full_name owner_name,
                        (SELECT COUNT(*) FROM workspace_members wm WHERE wm.workspace_id=o.id) member_count
                 FROM organizations o LEFT JOIN users u ON u.id=o.owner_id ORDER BY o.name'
            );
        } else {
            $ids = Auth::workspaceIds();
            $workspaces = [];
            if ($ids) {
                $in = implode(',', array_map('intval', $ids));
                $workspaces = Database::fetchAll(
                    "SELECT o.*, u.full_name owner_name,
                            (SELECT COUNT(*) FROM workspace_members wm WHERE wm.workspace_id=o.id) member_count
                     FROM organizations o LEFT JOIN users u ON u.id=o.owner_id WHERE o.id IN ({$in}) ORDER BY o.name"
                );
            }
        }
        view('workspaces/index', compact('workspaces') + ['title' => 'Workspaces']);
    }

    public function create(): void
    {
        $this->superAdmin();
        $owners = Database::fetchAll('SELECT id, full_name, email FROM users WHERE status="Active" ORDER BY full_name');
        view('workspaces/form', ['title' => 'Create Workspace', 'workspace' => null, 'owners' => $owners, 'timezones' => $this->timezones()]);
    }

    public function store(): void
    {
        $this->superAdmin();
        $this->csrf();
        $data = $this->validated();
        try {
            $logo = upload_file('logo', 'uploads/logos', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'], 5242880);
            $id = Database::insert(
                'INSERT INTO organizations (name, code, description, status, logo, owner_id, timezone, working_days, currency) VALUES (?,?,?,?,?,?,?,?,?)',
                [$data['name'], $data['code'], $data['description'], $data['status'], $logo, $data['owner_id'], $data['timezone'], json_encode($data['working_days']), $data['currency']]
            );
            activity('Workspace Created', 'organizations', $id, $data['name']);
            flash('success', 'Workspace created.');
            redirect('workspaces');
        } catch (\Throwable $e) {
            set_old($_POST);
            flash('error', $e->getMessage());
            redirect('workspaces/create');
        }
    }

    public function edit(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $this->requireWorkspaceManage($id);
        $workspace = Database::fetch('SELECT * FROM organizations WHERE id=?', [$id]);
        if (!$workspace) {
            flash('error', 'Workspace not found.');
            redirect('workspaces');
        }
        $owners = Database::fetchAll('SELECT id, full_name, email FROM users WHERE status="Active" ORDER BY full_name');
        view('workspaces/form', ['title' => 'Edit Workspace', 'workspace' => $workspace, 'owners' => $owners, 'timezones' => $this->timezones()]);
    }

    public function update(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $this->requireWorkspaceManage($id);
        $this->csrf();
        $workspace = Database::fetch('SELECT * FROM organizations WHERE id=?', [$id]);
        if (!$workspace) {
            flash('error', 'Workspace not found.');
            redirect('workspaces');
        }
        $data = $this->validated();
        try {
            $logo = upload_file('logo', 'uploads/logos', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'], 5242880) ?: $workspace['logo'];
            Database::execute(
                'UPDATE organizations SET name=?, code=?, description=?, status=?, logo=?, owner_id=?, timezone=?, working_days=?, currency=? WHERE id=?',
                [$data['name'], $data['code'], $data['description'], $data['status'], $logo, $data['owner_id'], $data['timezone'], json_encode($data['working_days']), $data['currency'], $id]
            );
            activity('Workspace Updated', 'organizations', $id, $data['name']);
            flash('success', 'Workspace updated.');
            redirect('workspaces');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
            redirect('workspaces/edit', ['id' => $id]);
        }
    }

    public function archive(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $this->requireWorkspaceManage($id);
        $this->csrf();
        Database::execute('UPDATE organizations SET status="Inactive" WHERE id=?', [$id]);
        activity('Workspace Archived', 'organizations', $id);
        flash('success', 'Workspace archived.');
        back();
    }

    public function members(): void
    {
        $id = (int) ($_POST['workspace_id'] ?? 0);
        $this->requireWorkspaceManage($id);
        $this->csrf();
        $userId = (int) ($_POST['user_id'] ?? 0);
        $role = in_array($_POST['role'] ?? 'member', ['owner', 'admin', 'member'], true) ? $_POST['role'] : 'member';
        $action = $_POST['action'] ?? 'add';
        if ($userId <= 0 || !Database::fetch('SELECT id FROM users WHERE id=?', [$userId])) {
            flash('error', 'Select a valid user.');
            back();
        }
        if ($action === 'remove') {
            Database::execute('DELETE FROM workspace_members WHERE workspace_id=? AND user_id=?', [$id, $userId]);
            activity('Workspace Member Removed', 'organizations', $id);
            flash('success', 'Member removed.');
        } else {
            Database::execute('INSERT INTO workspace_members (workspace_id, user_id, role) VALUES (?,?,?) ON DUPLICATE KEY UPDATE role=VALUES(role)', [$id, $userId, $role]);
            activity('Workspace Member Added', 'organizations', $id);
            flash('success', 'Member added/updated.');
        }
        back();
    }

    private function requireWorkspaceManage(int $id): void
    {
        $this->requireCapability('workspace.manage');
        if (!in_array(Auth::role(), ['super-administrator', 'developer'], true)) {
            if ($id <= 0 || !in_array($id, Auth::workspaceIds(), true)) {
                http_response_code(403);
                view('errors/403', ['title' => 'Access Denied']);
                exit;
            }
        }
    }

    private function validated(): array
    {
        $name = trim($_POST['name'] ?? '');
        $code = strtoupper(trim($_POST['code'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('Workspace name is required.');
        }
        $status = in_array($_POST['status'] ?? 'Active', ['Active', 'Inactive'], true) ? $_POST['status'] : 'Active';
        $ownerId = ($_POST['owner_id'] ?? '') !== '' ? (int) $_POST['owner_id'] : null;
        $timezone = in_array($_POST['timezone'] ?? '', timezone_identifiers_list(), true) ? $_POST['timezone'] : 'UTC';
        $days = array_values(array_intersect($_POST['working_days'] ?? [], ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday']));
        $currency = strtoupper(trim($_POST['currency'] ?? 'USD'));
        return [
            'name' => $name,
            'code' => $code !== '' ? $code : null,
            'description' => trim($_POST['description'] ?? ''),
            'status' => $status,
            'owner_id' => $ownerId,
            'timezone' => $timezone,
            'working_days' => $days,
            'currency' => $currency !== '' ? $currency : 'USD',
        ];
    }

    private function timezones(): array
    {
        return [
            'UTC', 'Australia/Sydney', 'Asia/Karachi', 'Asia/Dubai', 'Asia/Riyadh', 'Asia/Kolkata',
            'Europe/London', 'Europe/Berlin', 'America/New_York', 'America/Chicago', 'America/Los_Angeles',
        ];
    }
}
