<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use RuntimeException;

final class ClientController extends BaseController
{
    public function index(): void
    {
        $this->requireCapability('clients.view');
        $q = trim($_GET['q'] ?? '');
        $where = ['c.organization_id=?'];
        $params = [tenant_id() ?? 0];
        if ($q !== '') {
            $where[] = '(c.name LIKE ? OR c.company LIKE ? OR c.email LIKE ?)';
            $like = "%{$q}%";
            array_push($params, $like, $like, $like);
        }
        $w = implode(' AND ', $where);
        $clients = Database::fetchAll("SELECT c.*, u.full_name manager_name FROM clients c LEFT JOIN users u ON u.id=c.account_manager_id WHERE {$w} ORDER BY c.created_at DESC", $params);
        view('clients/index', compact('clients', 'q') + ['title' => 'Clients']);
    }

    public function create(): void { $this->requireCapability('clients.manage'); $this->form(null); }

    public function store(): void
    {
        $this->requireCapability('clients.manage');
        $this->csrf();
        $d = $this->validated();
        try {
            $logo = upload_file('logo', 'uploads/logos', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'], 5242880);
            $id = Database::insert(
                'INSERT INTO clients (organization_id, client_id, name, company, email, phone, address, country, contact_person, logo, notes, status, account_manager_id, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$this->resolveOrgId(), $this->nextClientId(), $d['name'], $d['company'], $d['email'], $d['phone'], $d['address'], $d['country'], $d['contact_person'], $logo, $d['notes'], $d['status'], $d['account_manager_id'], Auth::id()]
            );
            activity('Client Created', 'clients', $id, $d['name']);
            flash('success', 'Client created.');
            redirect('clients/show', ['id' => $id]);
        } catch (\Throwable $e) {
            set_old($_POST);
            flash('error', $e->getMessage());
            redirect('clients/create');
        }
    }

    public function show(): void
    {
        $this->requireCapability('clients.view');
        $id = (int) ($_GET['id'] ?? 0);
        $client = $this->find($id);
        if (!$client) { flash('error', 'Client not found.'); redirect('clients'); }
        $projects = Database::fetchAll('SELECT * FROM projects WHERE client_id=? AND archived=0 ORDER BY created_at DESC', [$id]);
        $activity = Database::fetchAll('SELECT al.*, u.full_name FROM activity_logs al LEFT JOIN users u ON u.id=al.user_id WHERE al.entity_type="clients" AND al.entity_id=? ORDER BY al.created_at DESC LIMIT 20', [$id]);
        view('clients/show', compact('client', 'projects', 'activity') + ['title' => 'Client']);
    }

    public function edit(): void
    {
        $this->requireCapability('clients.manage');
        $client = $this->find((int) ($_GET['id'] ?? 0));
        if (!$client) { flash('error', 'Client not found.'); redirect('clients'); }
        $this->form($client);
    }

    public function update(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $this->requireCapability('clients.manage');
        $this->csrf();
        $client = $this->find($id);
        if (!$client) { flash('error', 'Client not found.'); redirect('clients'); }
        $d = $this->validated();
        try {
            $logo = upload_file('logo', 'uploads/logos', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'], 5242880) ?: $client['logo'];
            Database::execute(
                'UPDATE clients SET name=?, company=?, email=?, phone=?, address=?, country=?, contact_person=?, logo=?, notes=?, status=?, account_manager_id=? WHERE id=?',
                [$d['name'], $d['company'], $d['email'], $d['phone'], $d['address'], $d['country'], $d['contact_person'], $logo, $d['notes'], $d['status'], $d['account_manager_id'], $id]
            );
            activity('Client Updated', 'clients', $id, $d['name']);
            flash('success', 'Client updated.');
            redirect('clients/show', ['id' => $id]);
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
            redirect('clients/edit', ['id' => $id]);
        }
    }

    public function archive(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $this->requireCapability('clients.manage');
        $this->csrf();
        if (!$this->find($id)) { flash('error', 'Client not found.'); redirect('clients'); }
        Database::execute('UPDATE clients SET status="Archived" WHERE id=?', [$id]);
        activity('Client Archived', 'clients', $id);
        flash('success', 'Client archived.');
        back();
    }

    private function find(int $id): ?array
    {
        [$sql, $val] = tenant_where('c.organization_id');
        return Database::fetch('SELECT c.*, u.full_name manager_name FROM clients c LEFT JOIN users u ON u.id=c.account_manager_id WHERE c.id=?'.($sql ? ' AND '.$sql : ''), $sql ? [$id, $val] : [$id]);
    }

    private function form(?array $client): void
    {
        $managers = Database::fetchAll('SELECT id, full_name FROM users WHERE status="Active" ORDER BY full_name');
        $workspaces = tenant_id() === null ? Database::fetchAll('SELECT id, name FROM organizations WHERE status="Active" ORDER BY name') : [];
        view('clients/form', compact('client', 'managers', 'workspaces') + ['title' => $client ? 'Edit Client' : 'Add Client']);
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
        if ($name === '') throw new RuntimeException('Client name is required.');
        $email = trim($_POST['email'] ?? '');
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a valid email address.');
        $status = in_array($_POST['status'] ?? 'Active', ['Active', 'Inactive', 'Archived'], true) ? $_POST['status'] : 'Active';
        return [
            'name' => $name, 'company' => trim($_POST['company'] ?? ''), 'email' => $email, 'phone' => trim($_POST['phone'] ?? ''),
            'address' => trim($_POST['address'] ?? ''), 'country' => trim($_POST['country'] ?? ''), 'contact_person' => trim($_POST['contact_person'] ?? ''),
            'notes' => trim($_POST['notes'] ?? ''), 'status' => $status,
            'account_manager_id' => ($_POST['account_manager_id'] ?? '') !== '' ? (int) $_POST['account_manager_id'] : null,
        ];
    }

    private function nextClientId(): string
    {
        $row = Database::fetch('SELECT COUNT(*) c FROM clients');
        return 'CLI-' . str_pad((string) ((int) ($row['c'] ?? 0) + 1), 4, '0', STR_PAD_LEFT);
    }
}
