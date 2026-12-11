<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private static ?array $user = null;
    private static ?string $lastError = null;

    private const LOGIN_MAX_ATTEMPTS = 5;
    private const LOGIN_WINDOW_MINUTES = 15;

    public static function lastError(): ?string
    {
        return self::$lastError;
    }

    public static function boot(): void
    {
        if (!empty($_SESSION['user_id'])) {
            self::$user = Database::fetch(
                'SELECT u.*, r.name AS role_name, r.slug AS role_slug FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? AND u.status="Active" LIMIT 1',
                [(int) $_SESSION['user_id']]
            );
            if (!self::$user) {
                unset($_SESSION['user_id']);
                return;
            }
            self::validateSession();
        }
    }

    public static function attempt(string $login, string $password): bool
    {
        self::$lastError = null;
        $login = trim($login);

        if (self::isThrottled($login)) {
            self::$lastError = 'Too many login attempts. Please wait and try again.';
            return false;
        }

        $user = Database::fetch(
            'SELECT u.*, r.name AS role_name, r.slug AS role_slug FROM users u JOIN roles r ON r.id=u.role_id WHERE (u.email=? OR u.username=?) LIMIT 1',
            [$login, $login]
        );

        if (!$user || !password_verify($password, $user['password'])) {
            self::recordLoginFailure($login);
            self::$lastError = 'Invalid credentials or inactive account.';
            return false;
        }

        if ($user['status'] === 'Suspended') {
            self::recordLoginFailure($login);
            self::$lastError = 'This account has been suspended. Contact an administrator.';
            return false;
        }
        if ($user['status'] !== 'Active') {
            self::recordLoginFailure($login);
            self::$lastError = 'This account is inactive. Contact an administrator.';
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        self::$user = $user;
        self::clearLoginFailures($login);
        Database::execute('UPDATE users SET last_login=NOW() WHERE id=?', [$user['id']]);
        self::registerSession();
        activity('Login', 'users', (int) $user['id'], 'Successful login');
        return true;
    }

    public static function logout(): void
    {
        if (self::$user) {
            activity('Logout', 'users', (int) self::$user['id'], 'User logged out');
            self::deactivateSession();
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        self::$user = null;
    }

    public static function check(): bool { return self::$user !== null; }
    public static function user(): ?array { return self::$user; }
    public static function id(): ?int { return self::$user ? (int) self::$user['id'] : null; }
    public static function role(): ?string { return self::$user['role_slug'] ?? null; }

    public static function organizationId(): ?int
    {
        if (!self::$user) {
            return null;
        }
        $orgId = self::$user['organization_id'] ?? null;
        return $orgId !== null ? (int) $orgId : null;
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            flash('error', 'Please sign in to continue.');
            redirect('login');
        }
    }

    public static function requireRoles(array $roles): void
    {
        self::requireLogin();
        if (!in_array(self::role(), $roles, true)) {
            http_response_code(403);
            view('errors/403', ['title' => 'Access Denied']);
            exit;
        }
    }

    public static function isAdmin(): bool
    {
        return in_array(self::role(), ['super-administrator', 'administrator', 'developer'], true);
    }

    public static function can(string $capability): bool
    {
        return Permissions::can($capability, self::role());
    }

    /** Workspace ids the current user may access ([] for cross-tenant super/developer). */
    public static function workspaceIds(): array
    {
        if (!self::$user) {
            return [];
        }
        $ids = [];
        $primary = self::organizationId();
        if ($primary !== null) {
            $ids[] = $primary;
        }
        try {
            $rows = Database::fetchAll('SELECT workspace_id FROM workspace_members WHERE user_id=?', [self::id()]);
            foreach ($rows as $row) {
                $ids[] = (int) $row['workspace_id'];
            }
        } catch (\Throwable) {
        }
        return array_values(array_unique($ids));
    }

    // ---- Session management ----

    public static function registerSession(): void
    {
        if (!self::$user) {
            return;
        }
        try {
            Database::execute(
                'INSERT INTO user_sessions (user_id, session_id, ip_address, user_agent, is_active)
                 VALUES (?,?,?,?,1)
                 ON DUPLICATE KEY UPDATE user_id=VALUES(user_id), is_active=1, last_active_at=NOW()',
                [self::id(), session_id(), $_SERVER['REMOTE_ADDR'] ?? null, substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)]
            );
        } catch (\Throwable) {
        }
    }

    private static function validateSession(): void
    {
        try {
            $row = Database::fetch(
                'SELECT is_active FROM user_sessions WHERE session_id=? AND user_id=? LIMIT 1',
                [session_id(), self::id()]
            );
            if ($row && (int) $row['is_active'] !== 1) {
                unset($_SESSION['user_id']);
                self::$user = null;
                return;
            }
            if ($row) {
                Database::execute('UPDATE user_sessions SET last_active_at=NOW() WHERE session_id=?', [session_id()]);
            }
        } catch (\Throwable) {
        }
    }

    private static function deactivateSession(): void
    {
        try {
            Database::execute('UPDATE user_sessions SET is_active=0 WHERE session_id=?', [session_id()]);
        } catch (\Throwable) {
        }
    }

    public static function sessions(): array
    {
        if (!self::$user) {
            return [];
        }
        try {
            return Database::fetchAll(
                'SELECT * FROM user_sessions WHERE user_id=? AND is_active=1 ORDER BY last_active_at DESC',
                [self::id()]
            );
        } catch (\Throwable) {
            return [];
        }
    }

    public static function revokeOtherSessions(): void
    {
        if (!self::$user) {
            return;
        }
        try {
            Database::execute('UPDATE user_sessions SET is_active=0 WHERE user_id=? AND session_id<>?', [self::id(), session_id()]);
        } catch (\Throwable) {
        }
    }

    public static function revokeSession(int $id): void
    {
        if (!self::$user) {
            return;
        }
        try {
            Database::execute('UPDATE user_sessions SET is_active=0 WHERE id=? AND user_id=? AND session_id<>?', [$id, self::id(), session_id()]);
        } catch (\Throwable) {
        }
    }

    // ---- Login throttling ----

    public static function isThrottled(string $identifier): bool
    {
        try {
            $count = (int) (Database::fetch(
                'SELECT COUNT(*) c FROM login_throttle WHERE identifier=? AND attempted_at > DATE_SUB(NOW(), INTERVAL ' . self::LOGIN_WINDOW_MINUTES . ' MINUTE)',
                [mb_strtolower($identifier)]
            )['c'] ?? 0);
            return $count >= self::LOGIN_MAX_ATTEMPTS;
        } catch (\Throwable) {
            return false;
        }
    }

    public static function recordLoginFailure(string $identifier): void
    {
        try {
            Database::execute('INSERT INTO login_throttle (identifier, attempted_at) VALUES (?, NOW())', [mb_strtolower($identifier)]);
        } catch (\Throwable) {
        }
    }

    public static function clearLoginFailures(string $identifier): void
    {
        try {
            Database::execute('DELETE FROM login_throttle WHERE identifier=?', [mb_strtolower($identifier)]);
        } catch (\Throwable) {
        }
    }
}
