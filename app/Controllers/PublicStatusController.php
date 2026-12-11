<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Services\AiTeammateService;

final class PublicStatusController
{
    public function index(): void
    {
        if (Auth::check()) {
            $this->authenticatedDashboard();
            return;
        }

        $modules = $this->modules();
        view('public/status', ['modules'=>$modules,'title'=>'Platform Status'], false);
    }

    private function authenticatedDashboard(): void
    {
        $modules = $this->modules(true);
        view('dashboard/modules', ['modules'=>$modules,'title'=>'Workspace Modules']);
    }

    private function modules(bool $authenticated = false): array
    {
        $modules = [
            ['name'=>'HR & Attendance','description'=>'People records, check-in/out, schedules and leave workflows.','icon'=>'users','color'=>'cyan','tables'=>['people','attendance','attendance_schedules','payroll_leave_requests'],'capability'=>'attendance.view','route'=>'attendance'],
            ['name'=>'Task Management','description'=>'List, board, calendar, timeline and task collaboration.','icon'=>'tasks','color'=>'blue','tables'=>['tasks','task_collaborators','task_activity'],'capability'=>'tasks.view','route'=>'my-tasks'],
            ['name'=>'Projects & Clients','description'=>'Project delivery, milestones, client work and files.','icon'=>'briefcase','color'=>'purple','tables'=>['projects','clients','milestones','project_files'],'capability'=>'projects.view','route'=>'projects'],
            ['name'=>'Payroll','description'=>'Salary records, leave deductions, payroll periods and payments.','icon'=>'wallet','color'=>'green','tables'=>['payroll_salary_structures','payroll_leave_types','payroll_periods','payroll_items'],'capability'=>'payroll.view','route'=>'payroll'],
            ['name'=>'Capacity & Workload','description'=>'Team availability, planned hours and overload planning.','icon'=>'chart-area','color'=>'orange','tables'=>['team_capacities','tasks'],'capability'=>'tasks.view','route'=>'capacity'],
            ['name'=>'Notifications','description'=>'In-app, browser and email notification delivery tracking.','icon'=>'bell','color'=>'red','tables'=>['notifications','notification_deliveries','user_notification_preferences'],'capability'=>null,'route'=>'notifications'],
            ['name'=>'Client Portal','description'=>'Approved project updates, files, checklists and work requests.','icon'=>'building','color'=>'teal','tables'=>['client_user_links','client_project_updates','client_work_requests'],'capability'=>'client.portal','route'=>'client/portal'],
            ['name'=>'Analytics & Reports','description'=>'Authorized delivery, productivity, workload and operational reporting.','icon'=>'chart-pie','color'=>'indigo','tables'=>['tasks','projects','attendance'],'capability'=>'reports.view','route'=>'analytics'],
        ];
        foreach ($modules as &$module) {
            $missing=[]; foreach ($module['tables'] as $table) if (!$this->tableExists($table)) $missing[]=$table;
            $module['status']=$missing ? 'Needs attention' : 'Operational'; $module['status_class']=$missing ? 'warning' : 'online'; $module['missing']=$missing;
            $hasAccess = $module['capability'] === null || Auth::can($module['capability']);
            if ($module['name'] === 'Payroll' && !$hasAccess && Auth::can('payroll.view_self')) {
                $hasAccess = true;
                $module['route'] = 'my/payroll';
            }
            $module['authorized'] = $authenticated && !$missing && $hasAccess;
        }
        unset($module);
        $ai=AiTeammateService::status();
        $modules[]=['name'=>'AI Teammates','description'=>'Operations Coordinator and Creative Producer assistants.','icon'=>'robot','color'=>'pink','tables'=>[],'capability'=>'projects.view','route'=>'ai-teammates','status'=>$ai['configured']?'Operational':'Configuration needed','status_class'=>$ai['configured']?'online':'neutral','missing'=>[],'authorized'=>$authenticated && $ai['configured'] && Auth::can('projects.view')];
        foreach ($modules as &$module) {
            $module['link'] = $authenticated && $module['authorized'] ? url($module['route']) : url($authenticated ? 'login' : 'login');
            $module['access_label'] = !$authenticated ? 'Sign in to access' : ($module['authorized'] ? 'Open module' : 'Restricted access');
        }
        unset($module);
        return $modules;
    }

    private function tableExists(string $table): bool
    {
        return (bool) Database::fetch('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? LIMIT 1', [$table]);
    }
}
