<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers\AttendanceController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\KioskController;
use App\Controllers\ManagementController;
use App\Controllers\PeopleController;
use App\Controllers\PayrollController;
use App\Controllers\PortalController;
use App\Controllers\QrController;
use App\Controllers\ReportController;
use App\Controllers\ScheduleController;
use App\Controllers\SettingsController;
use App\Controllers\UserController;
use App\Controllers\WorkspaceController;
use App\Controllers\ClientController;
use App\Controllers\ProjectController;
use App\Controllers\TaskController;
use App\Controllers\CapacityController;
use App\Controllers\ClientPortalController;
use App\Controllers\AiTeammateController;
use App\Controllers\AnalyticsController;
use App\Controllers\PublicStatusController;

if (!is_file(dirname(__DIR__) . '/.env') && !array_key_exists('route', $_GET)) {
    header('Location: setup.php');
    exit;
}

$route = trim($_GET['route'] ?? 'login', '/');
$bootstrapError = $GLOBALS['bootstrap_error'] ?? null;
if ($bootstrapError instanceof Throwable) {
    http_response_code(503);
    view('errors/connection', ['title' => 'Database Unavailable'], false);
    exit;
}
$method = strtoupper($_SERVER['REQUEST_METHOD']);
$key = $method . ' ' . $route;

$routes = [
    'GET login' => [AuthController::class, 'loginForm'],
    'POST login' => [AuthController::class, 'login'],
    'POST logout' => [AuthController::class, 'logout'],
    'GET forgot-password' => [AuthController::class, 'forgotForm'],
    'POST forgot-password' => [AuthController::class, 'forgot'],
    'GET reset-password' => [AuthController::class, 'resetForm'],
    'POST reset-password' => [AuthController::class, 'reset'],
    'GET activate' => [AuthController::class, 'activateForm'],
    'POST activate' => [AuthController::class, 'activate'],
    'GET profile' => [AuthController::class, 'profile'],
    'POST profile' => [AuthController::class, 'updateProfile'],
    'POST change-password' => [AuthController::class, 'changePassword'],
    'POST sessions/revoke-all' => [AuthController::class, 'revokeAllSessions'],
    'POST sessions/revoke' => [AuthController::class, 'revokeSession'],
    'GET dashboard' => [DashboardController::class, 'index'],
    'GET public-dashboard' => [PublicStatusController::class, 'index'],
    'GET kiosk' => [KioskController::class, 'index'],
    'POST api/kiosk/scan' => [KioskController::class, 'scanApi'],
    'GET people' => [PeopleController::class, 'index'],
    'GET people/create' => [PeopleController::class, 'create'],
    'POST people/store' => [PeopleController::class, 'store'],
    'GET people/show' => [PeopleController::class, 'show'],
    'GET people/edit' => [PeopleController::class, 'edit'],
    'POST people/update' => [PeopleController::class, 'update'],
    'POST people/archive' => [PeopleController::class, 'archive'],
    'POST qr/regenerate' => [QrController::class, 'regenerate'],
    'POST qr/bulk-generate' => [QrController::class, 'bulkGenerate'],
    'GET qr/bulk' => [QrController::class, 'bulk'],
    'GET qr/download' => [QrController::class, 'download'],
    'GET attendance' => [AttendanceController::class, 'index'],
    'GET api/attendance/records' => [AttendanceController::class, 'recordsApi'],
    'GET attendance/scanner' => [AttendanceController::class, 'scanner'],
    'POST api/attendance/scan' => [AttendanceController::class, 'scanApi'],
    'GET attendance/manual' => [AttendanceController::class, 'manualForm'],
    'POST attendance/manual' => [AttendanceController::class, 'manualStore'],
    'GET attendance/edit' => [AttendanceController::class, 'edit'],
    'POST attendance/update' => [AttendanceController::class, 'update'],
    'POST attendance/delete' => [AttendanceController::class, 'delete'],
    'POST attendance/mark-absences' => [AttendanceController::class, 'markAbsences'],
    'GET schedules' => [ScheduleController::class, 'index'],
    'GET schedules/create' => [ScheduleController::class, 'create'],
    'POST schedules/store' => [ScheduleController::class, 'store'],
    'GET schedules/edit' => [ScheduleController::class, 'edit'],
    'POST schedules/update' => [ScheduleController::class, 'update'],
    'POST schedules/delete' => [ScheduleController::class, 'delete'],
    'GET reports' => [ReportController::class, 'index'],
    'GET reports/export' => [ReportController::class, 'export'],
    'GET analytics' => [AnalyticsController::class, 'index'],
    'GET analytics/completed-export' => [AnalyticsController::class, 'completedExport'],
    'GET analytics/project' => [AnalyticsController::class, 'projectReport'],
    'GET categories' => [ManagementController::class, 'categories'],
    'POST categories/save' => [ManagementController::class, 'saveCategory'],
    'POST categories/delete' => [ManagementController::class, 'deleteCategory'],
    'GET departments' => [ManagementController::class, 'departments'],
    'POST departments/save' => [ManagementController::class, 'saveDepartment'],
    'POST departments/delete' => [ManagementController::class, 'deleteDepartment'],
    'GET departments/show' => [ManagementController::class, 'showDepartment'],
    'POST departments/members' => [ManagementController::class, 'departmentMembers'],
    'POST departments/archive' => [ManagementController::class, 'archiveDepartment'],
    'GET holidays' => [ManagementController::class, 'holidays'],
    'POST holidays/save' => [ManagementController::class, 'saveHoliday'],
    'POST holidays/delete' => [ManagementController::class, 'deleteHoliday'],
    'GET announcements' => [ManagementController::class, 'announcements'],
    'POST announcements/save' => [ManagementController::class, 'saveAnnouncement'],
    'POST announcements/delete' => [ManagementController::class, 'deleteAnnouncement'],
    'GET activity-logs' => [ManagementController::class, 'activityLogs'],
    'GET notifications' => [ManagementController::class, 'notifications'],
    'POST notifications/read' => [ManagementController::class, 'readNotification'],
    'POST notifications/read-all' => [ManagementController::class, 'readAllNotifications'],
    'POST notifications/preferences' => [ManagementController::class, 'saveNotificationPreferences'],
    'POST notifications/browser-ack' => [ManagementController::class, 'browserAcknowledge'],
    'GET notifications/pending' => [ManagementController::class, 'browserPending'],
    'GET users' => [UserController::class, 'index'],
    'POST users/save' => [UserController::class, 'save'],
    'POST users/invite' => [UserController::class, 'invite'],
    'POST users/delete' => [UserController::class, 'delete'],
    'GET workspaces' => [WorkspaceController::class, 'index'],
    'GET workspaces/create' => [WorkspaceController::class, 'create'],
    'POST workspaces/store' => [WorkspaceController::class, 'store'],
    'GET workspaces/edit' => [WorkspaceController::class, 'edit'],
    'POST workspaces/update' => [WorkspaceController::class, 'update'],
    'POST workspaces/archive' => [WorkspaceController::class, 'archive'],
    'POST workspaces/members' => [WorkspaceController::class, 'members'],
    'GET clients' => [ClientController::class, 'index'],
    'GET clients/create' => [ClientController::class, 'create'],
    'POST clients/store' => [ClientController::class, 'store'],
    'GET clients/show' => [ClientController::class, 'show'],
    'GET clients/edit' => [ClientController::class, 'edit'],
    'POST clients/update' => [ClientController::class, 'update'],
    'POST clients/archive' => [ClientController::class, 'archive'],
    'GET projects' => [ProjectController::class, 'index'],
    'GET projects/portfolio' => [ProjectController::class, 'portfolio'],
    'GET projects/create' => [ProjectController::class, 'create'],
    'POST projects/store' => [ProjectController::class, 'store'],
    'GET projects/show' => [ProjectController::class, 'show'],
    'GET projects/edit' => [ProjectController::class, 'edit'],
    'POST projects/update' => [ProjectController::class, 'update'],
    'POST projects/duplicate' => [ProjectController::class, 'duplicate'],
    'POST projects/archive' => [ProjectController::class, 'archive'],
    'POST projects/members' => [ProjectController::class, 'members'],
    'POST projects/milestones' => [ProjectController::class, 'milestoneStore'],
    'POST projects/milestones/delete' => [ProjectController::class, 'milestoneDelete'],
    'POST projects/files' => [ProjectController::class, 'fileStore'],
    'POST projects/client-updates' => [ProjectController::class, 'clientUpdateStore'],
    'POST projects/client-checklist' => [ProjectController::class, 'checklistStore'],
    'POST projects/files/visibility' => [ProjectController::class, 'fileVisibility'],
    'GET client/portal' => [ClientPortalController::class, 'index'],
    'POST client/requests/store' => [ClientPortalController::class, 'requestStore'],
    'POST client/portal/reply' => [ClientPortalController::class, 'reply'],
    'GET client-requests' => [ClientPortalController::class, 'requests'],
    'POST client-requests/convert' => [ClientPortalController::class, 'convertRequest'],
    'GET ai-teammates' => [AiTeammateController::class, 'index'],
    'POST ai-teammates/run' => [AiTeammateController::class, 'run'],
    'GET my-tasks' => [TaskController::class, 'index'],
    'GET my-tasks/board' => [TaskController::class, 'board'],
    'GET my-tasks/calendar' => [TaskController::class, 'calendar'],
    'GET my-tasks/timeline' => [TaskController::class, 'timeline'],
    'GET my-tasks/dashboard' => [TaskController::class, 'dashboard'],
    'GET capacity' => [CapacityController::class, 'index'],
    'POST capacity/save' => [CapacityController::class, 'save'],
    'GET capacity/suggestions' => [CapacityController::class, 'suggestions'],
    'POST capacity/reassign' => [CapacityController::class, 'reassign'],
    'GET tasks/detail' => [TaskController::class, 'detail'],
    'POST tasks/store' => [TaskController::class, 'store'],
    'POST tasks/update' => [TaskController::class, 'update'],
    'POST tasks/complete' => [TaskController::class, 'complete'],
    'POST tasks/inline' => [TaskController::class, 'inline'],
    'POST tasks/move' => [TaskController::class, 'move'],
    'POST tasks/reschedule' => [TaskController::class, 'reschedule'],
    'POST tasks/dependency' => [TaskController::class, 'dependencyAdd'],
    'POST tasks/dependency/remove' => [TaskController::class, 'dependencyRemove'],
    'POST tasks/delete' => [TaskController::class, 'destroy'],
    'POST tasks/like' => [TaskController::class, 'like'],
    'POST tasks/collaborator' => [TaskController::class, 'collaborator'],
    'POST tasks/comment' => [TaskController::class, 'comment'],
    'POST tasks/comment/edit' => [TaskController::class, 'commentEdit'],
    'POST tasks/comment/delete' => [TaskController::class, 'commentDelete'],
    'POST tasks/comment/reaction' => [TaskController::class, 'reaction'],
    'POST tasks/attachment' => [TaskController::class, 'attachment'],
    'GET tasks/attachment/download' => [TaskController::class, 'attachmentDownload'],
    'POST tasks/attachment/delete' => [TaskController::class, 'attachmentDelete'],
    'POST tasks/subtask' => [TaskController::class, 'subtaskStore'],
    'POST tasks/subtask/update' => [TaskController::class, 'subtaskUpdate'],
    'POST tasks/subtask/delete' => [TaskController::class, 'subtaskDelete'],
    'POST tasks/subtask/convert' => [TaskController::class, 'subtaskConvert'],
    'GET settings' => [SettingsController::class, 'index'],
    'GET api/network/detect' => [SettingsController::class, 'networkDetect'],
    'POST settings' => [SettingsController::class, 'update'],
    'POST settings/connection' => [SettingsController::class, 'updateConnection'],
    'POST settings/backup' => [SettingsController::class, 'backup'],
    'GET settings/backup/download' => [SettingsController::class, 'downloadBackup'],
    'POST settings/restore' => [SettingsController::class, 'restore'],
    'GET payroll' => [PayrollController::class, 'index'],
    'GET payroll/salaries' => [PayrollController::class, 'salaries'],
    'GET payroll/salaries/form' => [PayrollController::class, 'salaryForm'],
    'POST payroll/salaries/save' => [PayrollController::class, 'saveSalary'],
    'GET payroll/salaries/history' => [PayrollController::class, 'salaryHistory'],
    'GET payroll/periods' => [PayrollController::class, 'periods'],
    'POST payroll/periods/create' => [PayrollController::class, 'createPeriod'],
    'POST payroll/generate' => [PayrollController::class, 'generate'],
    'GET payroll/review' => [PayrollController::class, 'review'],
    'GET payroll/item' => [PayrollController::class, 'itemDetail'],
    'POST payroll/approve' => [PayrollController::class, 'approve'],
    'POST payroll/override' => [PayrollController::class, 'override'],
    'GET payroll/payments' => [PayrollController::class, 'payments'],
    'POST payroll/payments/store' => [PayrollController::class, 'pay'],
    'POST payroll/payments/bulk' => [PayrollController::class, 'bulkPay'],
    'POST payroll/payments/reverse' => [PayrollController::class, 'reversePayment'],
    'GET payroll/payments/receipt' => [PayrollController::class, 'receipt'],
    'GET payroll/payslip' => [PayrollController::class, 'payslip'],
    'GET payroll/settings' => [PayrollController::class, 'settings'],
    'POST payroll/settings' => [PayrollController::class, 'saveSettings'],
    'POST payroll/leave-type' => [PayrollController::class, 'saveLeaveType'],
    'POST payroll/leave' => [PayrollController::class, 'saveLeave'],
    'POST payroll/leave/review' => [PayrollController::class, 'reviewLeave'],
    'GET my/payroll' => [PortalController::class, 'index'],
    'POST my/leave' => [PortalController::class, 'applyLeave'],
    'GET my/payslip' => [PortalController::class, 'payslip'],
];

if (!isset($routes[$key])) {
    http_response_code(404);
    view('errors/404', ['title' => 'Page Not Found']);
    exit;
}
[$controller, $action] = $routes[$key];
try {
    (new $controller())->$action();
} catch (Throwable $e) {
    if (config('debug', false))
        throw $e;
    http_response_code(500);
    view('errors/500', ['title' => 'System Error', 'message' => 'An unexpected error occurred. Check storage/logs and the server error log.']);
}
