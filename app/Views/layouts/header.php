<?php
use App\Core\Auth;
use App\Core\Database;

$user = Auth::user() ?: ['full_name' => 'Guest', 'photo' => '', 'role_name' => ''];
$isEmployee = Auth::role() === 'employee';
$isClient = Auth::role() === 'client';
$isStaff = !$isEmployee && !$isClient;
$current = trim($_GET['route'] ?? 'dashboard', '/');
$unread = (int) (Database::fetch('SELECT COUNT(*) c FROM notifications WHERE is_read=0 AND (user_id IS NULL OR user_id=?)', [Auth::id()])['c'] ?? 0);
$notices = Database::fetchAll('SELECT * FROM notifications WHERE is_read=0 AND (user_id IS NULL OR user_id=?) ORDER BY created_at DESC LIMIT 6', [Auth::id()]);
$org = organization_name();
$logo = brand_logo_path();
$isSuper = in_array(Auth::role(), ['super-administrator', 'developer'], true);
$workspaceIds = $isSuper ? null : Auth::workspaceIds();
$workspaces = $isSuper
    ? Database::fetchAll('SELECT id, name FROM organizations WHERE status="Active" ORDER BY name')
    : ($workspaceIds ? Database::fetchAll('SELECT id, name FROM organizations WHERE id IN (' . implode(',', array_map('intval', $workspaceIds)) . ') AND status="Active" ORDER BY name') : []);
$canSwitchWorkspace = $isSuper || count($workspaces) > 1;
$sidebarDepartments = [];
if ($isStaff && tenant_id() !== null) {
    $sidebarDepartments = Database::fetchAll('SELECT id, name FROM departments WHERE organization_id=? AND status="Active" ORDER BY name', [tenant_id()]);
}

function nav_active(string|array $route, string $current): string
{
    $routes = (array) $route;
    foreach ($routes as $r) {
        if ($current === $r || str_starts_with($current, $r . '/')) {
            return 'active';
        }
    }
    return '';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
    <title><?= e($title ?? 'Dashboard') ?> | GraphTick Management System</title>
    <link rel="icon" type="image/png" href="<?= e(public_url('assets/graphtick-icon.png')) ?>">
    <link rel="manifest" href="<?= e(public_url('manifest.webmanifest')) ?>">
    <link rel="stylesheet" href="assets/vendor/fontawesome.min.css">
    <link rel="stylesheet" href="assets/vendor/adminlte.min.css">
    <link rel="stylesheet" href="assets/css/graphtick.css">
</head>
<body class="gt-body" data-theme="light" data-user-id="<?= (int) \App\Core\Auth::id() ?>">
<div class="gt-shell">

    <header class="gt-topbar">
        <div class="gt-topbar-section">
            <button type="button" class="gt-icon-btn gt-nav-toggle" data-gt-nav-open aria-label="Open menu"><i class="fas fa-bars"></i></button>
            <a class="gt-topbar-link" href="<?= url('attendance/scanner') ?>"><i class="fas fa-qrcode mr-2"></i>Scanner</a>
            <a class="gt-topbar-link" href="<?= url('kiosk') ?>"><i class="fas fa-desktop mr-2"></i>Public Kiosk</a>
            <?php component('search-input', ['placeholder' => 'Search people…', 'action' => url('people'), 'name' => 'q', 'class' => 'gt-topbar-search']); ?>
        </div>
        <div class="gt-topbar-section gt-right">
            <?php component('icon-button', ['icon' => 'share-alt', 'label' => 'Share', 'attrs' => 'data-gt-share']); ?>
            <?php component('icon-button', ['icon' => 'moon', 'label' => 'Toggle theme', 'attrs' => 'data-gt-theme-toggle']); ?>
            <div class="dropdown">
                <button class="gt-icon-btn dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Notifications"><i class="far fa-bell"></i><?php if ($unread): ?><span class="gt-topbar-dot"></span><?php endif; ?></button>
                <div class="dropdown-menu dropdown-menu-right" style="width:320px">
                    <span class="dropdown-header"><?= $unread ?> unread notification(s)</span>
                    <div class="dropdown-divider"></div>
                    <?php foreach ($notices as $n): ?>
                        <form method="post" action="<?= url('notifications/read') ?>"><?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $n['id'] ?>">
                            <input type="hidden" name="target" value="<?= e($n['url']) ?>">
                            <button class="dropdown-item text-left"><i class="fas fa-info-circle mr-2"></i><?= e($n['title']) ?><span class="float-right text-muted small"><?= e(date('d M', strtotime($n['created_at']))) ?></span></button>
                        </form>
                        <div class="dropdown-divider"></div>
                    <?php endforeach; ?>
                    <a href="<?= url('notifications') ?>" class="dropdown-item dropdown-footer">View all notifications</a>
                </div>
            </div>
            <div class="dropdown">
                <button class="gt-user-trigger dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <?php component('avatar', ['name' => $user['full_name'], 'src' => $user['photo'] ? upload_url($user['photo']) : null, 'size' => 32]); ?>
                </button>
                <div class="dropdown-menu dropdown-menu-right">
                    <div class="px-3 py-2">
                        <div class="font-weight-bold text-truncate" style="max-width:220px"><?= e($user['full_name']) ?></div>
                        <div class="text-muted small"><?= e($user['role_name']) ?></div>
                    </div>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="<?= url('profile') ?>"><i class="fas fa-id-card mr-2"></i>Profile</a>
                    <div class="dropdown-divider"></div>
                    <form method="post" action="<?= url('logout') ?>"><?= csrf_field() ?><button class="dropdown-item text-danger"><i class="fas fa-sign-out-alt mr-2"></i>Sign out</button></form>
                </div>
            </div>
        </div>
    </header>

    <aside class="gt-sidebar" id="gt-sidebar">
        <a class="gt-brand" href="<?= url('public-dashboard') ?>">
            <img src="<?= e(public_url('assets/graphtick-icon.png')) ?>" alt="GraphTick">
            <span class="gt-brand-wordmark">GraphTick Management System</span>
        </a>

        <div class="gt-sidebar-profile">
            <?php component('avatar', ['name' => $user['full_name'], 'src' => $user['photo'] ? upload_url($user['photo']) : null, 'size' => 48]); ?>
            <div class="gt-sidebar-profile-meta"><strong><?= e($user['full_name']) ?></strong><span><?= e($user['role_name'] ?: 'Team member') ?></span></div>
        </div>

        <?php if ($canSwitchWorkspace): ?>
        <div class="dropdown">
            <button class="gt-workspace dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <span class="gt-ws-mark"><?= e(strtoupper(substr($org, 0, 1) ?: 'G')) ?></span>
                <span class="gt-ws-meta">
                    <span class="gt-ws-name"><?= e($org) ?></span>
                    <span class="gt-ws-sub">Workspace</span>
                </span>
            </button>
            <div class="dropdown-menu" style="width:240px">
                <?php foreach ($workspaces as $w): ?>
                    <a class="dropdown-item" href="<?= url($current, ['org_id' => $w['id']]) ?>"><?= e($w['name']) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php else: ?>
        <div class="gt-workspace">
            <span class="gt-ws-mark"><?= e(strtoupper(substr($org, 0, 1) ?: 'G')) ?></span>
            <span class="gt-ws-meta">
                <span class="gt-ws-name"><?= e($org) ?></span>
                <span class="gt-ws-sub">Workspace</span>
            </span>
        </div>
        <?php endif; ?>

        <nav class="gt-nav">
            <div class="gt-nav-group">Workspace</div>
            <?php if ($isClient): ?><a class="gt-nav-item <?= nav_active('client/portal', $current) ?>" href="<?= url('client/portal') ?>"><span class="gt-nav-icon"><i class="fas fa-briefcase"></i></span>Client Portal</a><?php endif; ?>
            <?php if (Auth::can('tasks.view')): ?>
            <a class="gt-nav-item <?= nav_active('my-tasks/dashboard', $current) ?>" href="<?= url('my-tasks/dashboard') ?>"><span class="gt-nav-icon"><i class="fas fa-chart-pie"></i></span>Task Dashboard</a>
            <a class="gt-nav-item <?= ($current === 'my-tasks' || (str_starts_with($current, 'my-tasks/') && $current !== 'my-tasks/dashboard')) ? 'active' : '' ?>" href="<?= url('my-tasks') ?>"><span class="gt-nav-icon"><i class="fas fa-check-square"></i></span>My Tasks</a>
            <a class="gt-nav-item <?= nav_active('capacity', $current) ?>" href="<?= url('capacity') ?>"><span class="gt-nav-icon"><i class="fas fa-chart-area"></i></span>Capacity</a>
            <?php endif; ?>
            <?php if (Auth::can('projects.view')): ?>
            <a class="gt-nav-item <?= nav_active('ai-teammates', $current) ?>" href="<?= url('ai-teammates') ?>"><span class="gt-nav-icon"><i class="fas fa-robot"></i></span>AI Teammates</a>
            <?php endif; ?>
            <a class="gt-nav-item <?= nav_active('notifications', $current) ?>" href="<?= url('notifications') ?>"><span class="gt-nav-icon"><i class="fas fa-inbox"></i></span>Inbox<?php if ($unread): ?><span class="gt-nav-badge"><span class="gt-badge gt-badge-blue"><?= $unread ?></span></span><?php endif; ?></a>
            <?php if (Auth::can('projects.view')): ?>
            <a class="gt-nav-item <?= nav_active('projects', $current) ?>" href="<?= url('projects') ?>"><span class="gt-nav-icon"><i class="fas fa-briefcase"></i></span>Projects</a>
            <?php endif; ?>
            <?php if (Auth::can('clients.view')): ?>
            <a class="gt-nav-item <?= nav_active('clients', $current) ?>" href="<?= url('clients') ?>"><span class="gt-nav-icon"><i class="fas fa-building"></i></span>Clients</a>
            <?php endif; ?>
            <?php if ($isStaff): ?>
            <a class="gt-nav-item <?= nav_active('departments', $current) ?>" href="#gt-dept-subnav" data-gt-subnav-toggle><span class="gt-nav-icon"><i class="fas fa-sitemap"></i></span>Departments <i class="fas fa-chevron-down ml-auto"></i></a>
            <div class="gt-subnav" id="gt-dept-subnav">
                <?php foreach ($sidebarDepartments as $sd): ?>
                    <a class="gt-nav-item gt-nav-sub" href="<?= url('departments/show', ['id' => $sd['id']]) ?>"><span class="gt-nav-icon"><i class="fas fa-minus" style="font-size:.4rem"></i></span><?= e($sd['name']) ?></a>
                <?php endforeach; ?>
                <a class="gt-nav-item gt-nav-sub" href="<?= url('departments') ?>"><span class="gt-nav-icon"><i class="fas fa-th-list"></i></span>All Departments</a>
            </div>
            <a class="gt-nav-item <?= nav_active('people', $current) ?>" href="<?= url('people') ?>"><span class="gt-nav-icon"><i class="fas fa-users"></i></span>Team</a>
            <a class="gt-nav-item <?= nav_active('reports', $current) ?>" href="<?= url('reports') ?>"><span class="gt-nav-icon"><i class="fas fa-chart-bar"></i></span>Reports</a>
            <a class="gt-nav-item <?= nav_active('analytics', $current) ?>" href="<?= url('analytics') ?>"><span class="gt-nav-icon"><i class="fas fa-chart-pie"></i></span>Analytics</a>
            <?php endif; ?>

            <?php if ($isStaff): ?>
            <div class="gt-nav-group">Operations</div>
            <a class="gt-nav-item <?= nav_active('dashboard', $current) ?>" href="<?= url('dashboard') ?>"><span class="gt-nav-icon"><i class="fas fa-tachometer-alt"></i></span>Dashboard</a>
            <a class="gt-nav-item <?= nav_active('attendance/scanner', $current) ?>" href="<?= url('attendance/scanner') ?>"><span class="gt-nav-icon"><i class="fas fa-qrcode"></i></span>QR Scanner</a>
            <a class="gt-nav-item <?= nav_active('attendance', $current) ?>" href="<?= url('attendance') ?>"><span class="gt-nav-icon"><i class="fas fa-clipboard-check"></i></span>Attendance Logs</a>
            <a class="gt-nav-item <?= nav_active('categories', $current) ?>" href="<?= url('categories') ?>"><span class="gt-nav-icon"><i class="fas fa-tags"></i></span>Categories</a>
            <a class="gt-nav-item <?= nav_active('schedules', $current) ?>" href="<?= url('schedules') ?>"><span class="gt-nav-icon"><i class="fas fa-calendar-alt"></i></span>Schedules</a>
            <a class="gt-nav-item <?= nav_active('holidays', $current) ?>" href="<?= url('holidays') ?>"><span class="gt-nav-icon"><i class="fas fa-umbrella-beach"></i></span>Holidays</a>
            <a class="gt-nav-item <?= nav_active('announcements', $current) ?>" href="<?= url('announcements') ?>"><span class="gt-nav-icon"><i class="fas fa-bullhorn"></i></span>Announcements</a>
            <?php endif; ?>

            <?php if (Auth::can('payroll.view')): ?>
            <div class="gt-nav-group">Payroll</div>
            <a class="gt-nav-item <?= $current === 'payroll' ? 'active' : '' ?>" href="<?= url('payroll') ?>"><span class="gt-nav-icon"><i class="fas fa-tachometer-alt"></i></span>Payroll Dashboard</a>
            <?php if (Auth::can('payroll.manage_salaries')): ?>
            <a class="gt-nav-item <?= nav_active('payroll/salaries', $current) ?>" href="<?= url('payroll/salaries') ?>"><span class="gt-nav-icon"><i class="fas fa-user-tag"></i></span>Employee Salaries</a>
            <?php endif; ?>
            <a class="gt-nav-item <?= nav_active('payroll/periods', $current) ?>" href="<?= url('payroll/periods') ?>"><span class="gt-nav-icon"><i class="fas fa-calendar-check"></i></span>Monthly Payroll</a>
            <a class="gt-nav-item <?= nav_active('payroll/payments', $current) ?>" href="<?= url('payroll/payments') ?>"><span class="gt-nav-icon"><i class="fas fa-hand-holding-usd"></i></span>Salary Payments</a>
            <?php if (Auth::can('payroll.manage_settings')): ?>
            <a class="gt-nav-item <?= nav_active('payroll/settings', $current) ?>" href="<?= url('payroll/settings') ?>"><span class="gt-nav-icon"><i class="fas fa-cogs"></i></span>Payroll Settings</a>
            <?php endif; ?>
            <?php endif; ?>

            <?php if (Auth::can('payroll.view_self') && !Auth::can('payroll.view')): ?>
            <div class="gt-nav-group">My Payroll</div>
            <a class="gt-nav-item <?= nav_active('my/payroll', $current) ?>" href="<?= url('my/payroll') ?>"><span class="gt-nav-icon"><i class="fas fa-wallet"></i></span>My Payroll</a>
            <?php endif; ?>

            <?php if (Auth::isAdmin()): ?>
            <div class="gt-nav-group">Administration</div>
            <a class="gt-nav-item <?= nav_active('users', $current) ?>" href="<?= url('users') ?>"><span class="gt-nav-icon"><i class="fas fa-user-shield"></i></span>System Users</a>
            <a class="gt-nav-item <?= nav_active('activity-logs', $current) ?>" href="<?= url('activity-logs') ?>"><span class="gt-nav-icon"><i class="fas fa-history"></i></span>Activity Logs</a>
            <?php if (Auth::role() === 'super-administrator'): ?>
            <a class="gt-nav-item <?= nav_active('settings', $current) ?>" href="<?= url('settings') ?>"><span class="gt-nav-icon"><i class="fas fa-cogs"></i></span>System Settings</a>
            <?php endif; ?>
            <?php endif; ?>
        </nav>
    </aside>

    <div class="gt-backdrop" data-gt-nav-close></div>

    <main class="gt-main">
        <section class="gt-content-header">
            <div>
                <h1><?= e($title ?? '') ?></h1>
                <div class="gt-breadcrumb">Home / <?= e($title ?? '') ?></div>
            </div>
            <?php if (!empty($pageActions)): ?><div class="gt-page-actions"><?= $pageActions ?></div><?php endif; ?>
        </section>
        <section class="gt-content">
            <div class="container-fluid">
                <?php $flashSuccess = flash('success'); $flashError = flash('error'); ?>
                <?php if ($flashSuccess): ?><?php component('toast', ['type' => 'success', 'message' => $flashSuccess]); ?><?php endif; ?>
                <?php if ($flashError): ?><?php component('toast', ['type' => 'error', 'message' => $flashError]); ?><?php endif; ?>
