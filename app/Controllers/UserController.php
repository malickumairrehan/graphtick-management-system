<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use RuntimeException;

final class UserController extends BaseController
{
    public function index(): void
    {
        $this->admin();
        [$uSql, $uVal] = tenant_where('u.organization_id');
        $users = Database::fetchAll(
            'SELECT u.*, r.name role_name, r.slug role_slug FROM users u JOIN roles r ON r.id=u.role_id'
            . ($uSql ? ' WHERE ' . $uSql : '') . ' ORDER BY u.created_at DESC',
            $uSql ? [$uVal] : []
        );
        $roles = Database::fetchAll('SELECT * FROM roles ORDER BY id');
        $departments = Database::fetchAll('SELECT * FROM departments WHERE status="Active" ORDER BY name');
        $deptAssign = [];
        foreach (Database::fetchAll('SELECT user_id, department_id FROM user_departments') as $row) {
            $deptAssign[$row['user_id']][] = (int) $row['department_id'];
        }
        foreach ($users as &$u) {
            $u['department_ids'] = $deptAssign[$u['id']] ?? [];
        }
        unset($u);
        view('users/index', compact('users', 'roles', 'departments') + ['title' => 'System Users']);
    }

    public function save(): void
    {
        $this->admin();
        $this->csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = (int) ($_POST['role_id'] ?? 0);
        $status = in_array($_POST['status'] ?? 'Active', ['Active', 'Inactive', 'Suspended'], true) ? $_POST['status'] : 'Active';
        $sendInvite = !empty($_POST['send_invite']);

        if ($name === '' || $username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !Database::fetch('SELECT id FROM roles WHERE id=?', [$role])) {
            flash('error', 'Complete all required user fields.');
            back();
        }
        if (Auth::role() !== 'super-administrator') {
            $targetRole = Database::fetch('SELECT slug FROM roles WHERE id=?', [$role]);
            if (($targetRole['slug'] ?? '') === 'super-administrator') {
                flash('error', 'Only a Super Administrator can assign that role.');
                back();
            }
        }
        $duplicate = Database::fetch('SELECT id FROM users WHERE (email=? OR username=?) AND id<>?', [$email, $username, $id]);
        if ($duplicate) {
            flash('error', 'Username or email already exists.');
            back();
        }

        try {
            $photo = upload_file('photo', 'uploads/photos', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp']);
            $orgId = tenant_id() ?? (int) (Database::fetch('SELECT id FROM organizations ORDER BY id LIMIT 1')['id'] ?? 1);

            if ($id) {
                $user = Database::fetch('SELECT * FROM users WHERE id=?', [$id]);
                if (!$user) {
                    throw new RuntimeException('User not found.');
                }
                if ($id === Auth::id() && $status !== 'Active') {
                    throw new RuntimeException('You cannot deactivate or suspend your own account.');
                }
                $photo = $photo ?: $user['photo'];
                $sql = 'UPDATE users SET role_id=?, full_name=?, username=?, email=?, phone=?, photo=?, status=?';
                $params = [$role, $name, $username, $email, trim($_POST['phone'] ?? ''), $photo, $status];
                if (!empty($_POST['password'])) {
                    if (strlen($_POST['password']) < 8) {
                        throw new RuntimeException('Password must contain at least 8 characters.');
                    }
                    $sql .= ', password=?';
                    $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
                }
                if ($sendInvite) {
                    $token = bin2hex(random_bytes(32));
                    $sql .= ', invite_token=?, invite_expires_at=DATE_ADD(NOW(), INTERVAL 7 DAY), activated_at=NULL';
                    array_push($params, $token);
                }
                $sql .= ' WHERE id=?';
                $params[] = $id;
                Database::execute($sql, $params);
                $this->syncDepartments($id, $role);
                if ($sendInvite) {
                    $this->sendInvite($id, $email, $token);
                }
                activity('User Updated', 'users', $id, $username);
            } else {
                if ($sendInvite) {
                    $token = bin2hex(random_bytes(32));
                    $id = Database::insert(
                        'INSERT INTO users (role_id, full_name, username, email, phone, photo, password, status, organization_id, invite_token, invite_expires_at)
                         VALUES (?,?,?,?,?,?,?,?,?,?,DATE_ADD(NOW(), INTERVAL 7 DAY))',
                        [$role, $name, $username, $email, trim($_POST['phone'] ?? ''), $photo, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), 'Inactive', $orgId, $token]
                    );
                    $this->syncDepartments($id, $role);
                    $this->sendInvite($id, $email, $token);
                } else {
                    if (strlen($_POST['password'] ?? '') < 8) {
                        throw new RuntimeException('A password of at least 8 characters is required.');
                    }
                    $id = Database::insert(
                        'INSERT INTO users (role_id, full_name, username, email, phone, photo, password, status, organization_id)
                         VALUES (?,?,?,?,?,?,?,?,?)',
                        [$role, $name, $username, $email, trim($_POST['phone'] ?? ''), $photo, password_hash($_POST['password'], PASSWORD_DEFAULT), $status, $orgId]
                    );
                    $this->syncDepartments($id, $role);
                }
                activity('User Created', 'users', $id, $username);
            }

            flash('success', $sendInvite ? 'Invitation sent.' : 'User account saved.');
            redirect('users');
        } catch (\Throwable $e) {
            set_old($_POST);
            flash('error', $e->getMessage());
            back();
        }
    }

    public function invite(): void
    {
        $this->admin();
        $this->csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $user = Database::fetch('SELECT * FROM users WHERE id=?', [$id]);
        if (!$user) {
            flash('error', 'User not found.');
            back();
        }
        $token = bin2hex(random_bytes(32));
        Database::execute('UPDATE users SET invite_token=?, invite_expires_at=DATE_ADD(NOW(), INTERVAL 7 DAY), activated_at=NULL, status="Inactive" WHERE id=?', [$token, $id]);
        $this->sendInvite($id, $user['email'], $token);
        flash('success', 'Invitation sent.');
        back();
    }

    public function delete(): void
    {
        $this->superAdmin();
        $this->csrf();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === Auth::id()) {
            flash('error', 'You cannot delete your own account.');
            back();
        }
        $role = Database::fetch('SELECT r.slug FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?', [$id]);
        if (($role['slug'] ?? '') === 'super-administrator') {
            $count = Database::fetch('SELECT COUNT(*) c FROM users u JOIN roles r ON r.id=u.role_id WHERE r.slug="super-administrator"');
            if ((int) $count['c'] <= 1) {
                flash('error', 'At least one Super Administrator must remain.');
                back();
            }
        }
        Database::execute('DELETE FROM users WHERE id=?', [$id]);
        activity('User Deleted', 'users', $id);
        flash('success', 'User deleted.');
        back();
    }

    private function syncDepartments(int $userId, int $roleId): void
    {
        $role = Database::fetch('SELECT slug FROM roles WHERE id=?', [$roleId]);
        Database::execute('DELETE FROM user_departments WHERE user_id=?', [$userId]);
        if (($role['slug'] ?? '') === 'manager') {
            foreach (array_unique(array_map('intval', $_POST['department_ids'] ?? [])) as $deptId) {
                if ($deptId > 0) {
                    Database::execute("INSERT INTO user_departments (user_id, department_id, role) VALUES (?,?,'manager') ON DUPLICATE KEY UPDATE role='manager'", [$userId, $deptId]);
                }
            }
        }
    }

    private function sendInvite(int $userId, string $email, string $token): void
    {
        $link = url('activate', ['token' => $token]);
        $subject = 'You have been invited - ' . organization_name();
        $body = "You have been invited to join " . organization_name() . ".\n\n"
            . "Activate your account and set your password:\n{$link}\n\n"
            . 'This invitation expires in 7 days.';
        @mail($email, $subject, $body, 'Content-Type: text/plain; charset=UTF-8');
        activity('User Invited', 'users', $userId, $email);
    }
}
