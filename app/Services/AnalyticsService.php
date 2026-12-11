<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;

final class AnalyticsService
{
    public static function dashboard(array $filters): array
    {
        [$where, $params] = self::taskScope($filters);
        $summary = [
            'total_tasks' => self::count("SELECT COUNT(*) c FROM tasks t LEFT JOIN projects p ON p.id=t.project_id WHERE {$where}", $params),
            'completed_tasks' => self::count("SELECT COUNT(*) c FROM tasks t LEFT JOIN projects p ON p.id=t.project_id WHERE {$where} AND t.status='Complete'", $params),
            'overdue_tasks' => self::count("SELECT COUNT(*) c FROM tasks t LEFT JOIN projects p ON p.id=t.project_id WHERE {$where} AND t.status<>'Complete' AND t.due_date IS NOT NULL AND t.due_date<CURDATE()", $params),
            'in_progress' => self::count("SELECT COUNT(*) c FROM tasks t LEFT JOIN projects p ON p.id=t.project_id WHERE {$where} AND t.status='In Progress'", $params),
            'due_today' => self::count("SELECT COUNT(*) c FROM tasks t LEFT JOIN projects p ON p.id=t.project_id WHERE {$where} AND t.status<>'Complete' AND t.due_date=CURDATE()", $params),
            'active_projects' => self::countProjects($filters, ['p.status NOT IN ("Completed","Cancelled")']),
            'active_clients' => self::scopedCount('clients', 'c', 'c.status="Active"', $filters),
            'team_members' => self::scopedCount('users', 'u', 'u.status="Active"', $filters, true),
        ];
        $status = Database::fetchAll("SELECT t.status label, COUNT(*) value FROM tasks t LEFT JOIN projects p ON p.id=t.project_id WHERE {$where} GROUP BY t.status ORDER BY t.status", $params);
        $department = Database::fetchAll("SELECT COALESCE(d.name,'Unassigned') label, COUNT(*) value FROM tasks t LEFT JOIN projects p ON p.id=t.project_id LEFT JOIN departments d ON d.id=COALESCE(t.department_id,p.department_id) WHERE {$where} GROUP BY d.id,d.name ORDER BY value DESC", $params);
        $workload = Database::fetchAll("SELECT COALESCE(u.full_name,'Unassigned') label, COALESCE(SUM(t.estimated_hours),0) value FROM tasks t LEFT JOIN projects p ON p.id=t.project_id LEFT JOIN users u ON u.id=t.assignee_id WHERE {$where} AND t.status<>'Complete' GROUP BY u.id,u.full_name ORDER BY value DESC LIMIT 20", $params);
        $projects = Database::fetchAll("SELECT p.id,p.name,p.status,p.progress,COUNT(t.id) task_count,SUM(t.status='Complete') completed_count,MIN(t.due_date) next_due,(SELECT COUNT(*) FROM milestones m WHERE m.project_id=p.id) milestone_count,(SELECT COUNT(*) FROM project_members pm WHERE pm.project_id=p.id) team_count FROM projects p LEFT JOIN tasks t ON t.project_id=p.id WHERE {$where} AND p.id IS NOT NULL GROUP BY p.id,p.name,p.status,p.progress,p.due_date ORDER BY p.due_date IS NULL,p.due_date,p.name LIMIT 50", $params);
        $overdue = self::monthlySeries("SELECT DATE_FORMAT(t.due_date,'%Y-%m') label,COUNT(*) value FROM tasks t LEFT JOIN projects p ON p.id=t.project_id WHERE {$where} AND t.status<>'Complete' AND t.due_date IS NOT NULL AND t.due_date<CURDATE() GROUP BY label ORDER BY label", $params);
        $completed = self::monthlySeries("SELECT DATE_FORMAT(COALESCE(t.completed_at,t.updated_at),'%Y-%m') label,COUNT(*) value FROM tasks t LEFT JOIN projects p ON p.id=t.project_id WHERE {$where} AND t.status='Complete' GROUP BY label ORDER BY label", $params);
        return compact('summary','status','department','workload','projects','overdue','completed','filters');
    }

    public static function completedProject(int $projectId, array $filters = []): array
    {
        [$orgSql,$orgParams]=self::orgScope('p.organization_id',$filters); $project = Database::fetch('SELECT p.*,c.name client_name,d.name department_name FROM projects p LEFT JOIN clients c ON c.id=p.client_id LEFT JOIN departments d ON d.id=p.department_id WHERE p.id=?'.($orgSql?' AND '.$orgSql:'').' AND p.archived=0', array_merge([$projectId],$orgParams));
        if (!$project || !self::canSeeProject($project)) return [null, []];
        $tasks = Database::fetchAll('SELECT t.id,t.name,t.parent_id,t.due_date,t.completed_at,t.status,u.full_name assignee_name FROM tasks t LEFT JOIN users u ON u.id=t.assignee_id WHERE t.project_id=? AND t.status="Complete" ORDER BY t.parent_id IS NULL DESC,t.completed_at,t.id', [$projectId]);
        return [$project, $tasks];
    }

    private static function taskScope(array $filters): array
    {
        [$orgSql,$orgParams]=self::orgScope('t.organization_id',$filters); $where = ['(p.id IS NULL OR p.archived=0)']; $params = $orgParams; if($orgSql)$where[]=$orgSql;
        if (!self::elevated()) {
            $uid = Auth::id();
            $where[] = "(p.id IS NULL OR p.visibility<>'Private' OR p.owner_id=? OR p.id IN (SELECT project_id FROM project_members WHERE user_id=?) OR t.assignee_id=? OR t.created_by=? OR t.id IN (SELECT task_id FROM task_collaborators WHERE user_id=?))";
            array_push($params, $uid, $uid, $uid, $uid, $uid);
        }
        if (($filters['department_id'] ?? 0) > 0) { $where[] = 'COALESCE(t.department_id,p.department_id)=?'; $params[] = $filters['department_id']; }
        if (($filters['project_id'] ?? 0) > 0) { $where[] = 't.project_id=?'; $params[] = $filters['project_id']; }
        if (($filters['client_id'] ?? 0) > 0) { $where[] = 'p.client_id=?'; $params[] = $filters['client_id']; }
        if (($filters['employee_id'] ?? 0) > 0) { $where[] = 't.assignee_id=?'; $params[] = $filters['employee_id']; }
        if (in_array($filters['priority'] ?? '', ['Low','Medium','High','Urgent'], true)) { $where[] = 't.priority=?'; $params[] = $filters['priority']; }
        if (in_array($filters['status'] ?? '', ['To Do','In Progress','In Review','Approved','Complete'], true)) { $where[] = 't.status=?'; $params[] = $filters['status']; }
        if (!empty($filters['from'])) { $where[] = '(t.due_date>=? OR t.due_date IS NULL)'; $params[] = $filters['from']; }
        if (!empty($filters['to'])) { $where[] = '(t.due_date<=? OR t.due_date IS NULL)'; $params[] = $filters['to']; }
        return [implode(' AND ', $where), $params];
    }

    private static function countProjects(array $filters, array $extra = []): int
    {
        [$orgSql,$orgParams]=self::orgScope('p.organization_id',$filters); $where = ['p.archived=0']; $params = $orgParams; if($orgSql)$where[]=$orgSql;
        if (!self::elevated()) { $uid=Auth::id(); $where[]="(p.visibility<>'Private' OR p.owner_id=? OR p.id IN (SELECT project_id FROM project_members WHERE user_id=?))"; array_push($params,$uid,$uid); }
        if (($filters['department_id'] ?? 0)>0) {$where[]='p.department_id=?';$params[]=$filters['department_id'];}
        if (($filters['project_id'] ?? 0)>0) {$where[]='p.id=?';$params[]=$filters['project_id'];}
        if (($filters['client_id'] ?? 0)>0) {$where[]='p.client_id=?';$params[]=$filters['client_id'];}
        if (($filters['employee_id'] ?? 0)>0) {$where[]='(p.owner_id=? OR p.id IN (SELECT project_id FROM project_members WHERE user_id=?))';array_push($params,$filters['employee_id'],$filters['employee_id']);}
        $where=array_merge($where,$extra); return self::count('SELECT COUNT(*) c FROM projects p WHERE '.implode(' AND ',$where),$params);
    }

    private static function canSeeProject(array $project): bool
    { return self::elevated() || $project['visibility'] !== 'Private' || (int)$project['owner_id']===Auth::id() || (bool)Database::fetch('SELECT 1 FROM project_members WHERE project_id=? AND user_id=?',[$project['id'],Auth::id()]); }
    private static function elevated(): bool { return in_array(Auth::role(), ['super-administrator','developer'], true) || Auth::can('projects.manage'); }
    private static function count(string $sql, array $params): int { return (int)(Database::fetch($sql,$params)['c']??0); }
    private static function scopedCount(string $table,string $alias,string $extra,array $filters,bool $includeNullOrg=false): int { [$sql,$params]=self::orgScope($alias.'.organization_id',$filters); $where=[$extra]; if($sql)$where[]=$includeNullOrg?'('.$sql.' OR '.$alias.'.organization_id IS NULL)':$sql; return self::count('SELECT COUNT(*) c FROM '.$table.' '.$alias.' WHERE '.implode(' AND ',$where),$params); }
    private static function orgScope(string $column,array $filters): array { $selected=(int)($filters['workspace_id']??0); $allowed=Auth::workspaceIds(); $isSuper=in_array(Auth::role(),['super-administrator','developer'],true); if($selected>0 && ($isSuper || in_array($selected,$allowed,true))) return [$column.'=?',[$selected]]; $current=tenant_id(); if($current!==null)return [$column.'=?',[$current]]; return [null,[]]; }
    private static function monthlySeries(string $sql, array $params): array { return Database::fetchAll($sql,$params); }
}
