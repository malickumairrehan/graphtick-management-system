<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Auth;
use App\Services\AnalyticsService;
use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

final class AnalyticsController extends BaseController
{
    public function index(): void
    {
        $this->requireStaff(); $filters=$this->filters(); $analytics=AnalyticsService::dashboard($filters); $org=$filters['workspace_id'] ?: tenant_id(); $orgWhere=$org!==null?' WHERE organization_id=? ':''; $orgParams=$org!==null?[$org]:[];
        $departments=Database::fetchAll('SELECT id,name FROM departments'.($org!==null?' WHERE organization_id=? AND status="Active"':' WHERE status="Active"').' ORDER BY name', $org!==null?[$org]:[]);
        $projects=Database::fetchAll('SELECT id,name FROM projects'.($org!==null?' WHERE organization_id=? AND archived=0':' WHERE archived=0').' ORDER BY name', $org!==null?[$org]:[]);
        $clients=Database::fetchAll('SELECT id,name FROM clients'.($org!==null?' WHERE organization_id=? AND status<>"Archived"':' WHERE status<>"Archived"').' ORDER BY name', $org!==null?[$org]:[]);
        $employees=Database::fetchAll('SELECT id,full_name FROM users WHERE status="Active"'.($org!==null?' AND (organization_id=? OR organization_id IS NULL)':'').' ORDER BY full_name', $org!==null?[$org]:[]);
        $workspaces=in_array(Auth::role(),['super-administrator','developer'],true)?Database::fetchAll('SELECT id,name FROM organizations WHERE status="Active" ORDER BY name'):Database::fetchAll('SELECT id,name FROM organizations WHERE id IN ('.implode(',',array_map('intval',Auth::workspaceIds())).') ORDER BY name');
        view('analytics/index',compact('analytics','filters','departments','projects','clients','employees','workspaces')+['title'=>'Analytics & Reporting']);
    }

    public function completedExport(): void
    {
        $this->requireStaff(); $projectId=(int)($_GET['project_id']??0); [$project,$tasks]=AnalyticsService::completedProject($projectId,['workspace_id'=>(int)($_GET['workspace_id']??0)]); if(!$project){http_response_code(404);echo 'Project not found or not accessible.';return;}
        $format=$_GET['format']??'csv'; $base='completed-'.$project['project_id'].'-'.date('Ymd-His'); activity('Completed Project Export','projects',$projectId,strtoupper($format));
        if($format==='csv'){header('Content-Type:text/csv; charset=utf-8');header("Content-Disposition:attachment; filename={$base}.csv");$out=fopen('php://output','w');fputcsv($out,['Project','Task','Type','Assignee','Due Date','Completion Date']);foreach($tasks as $t)fputcsv($out,[$project['name'],$t['name'],$t['parent_id']?'Subtask':'Task',$t['assignee_name']?:'Unassigned',$t['due_date']?:'',$t['completed_at']?:'']);fclose($out);return;}
        if($format==='print'){view('analytics/completed-print',compact('project','tasks')+['title'=>'Completed Project Export'],false);return;}
        if(!class_exists(Dompdf::class))throw new RuntimeException('Dompdf is not installed. Run composer install.'); ob_start(); include BASE_PATH.'/app/Views/analytics/completed-pdf.php'; $html=ob_get_clean(); $options=new Options();$options->set('defaultFont','DejaVu Sans');$pdf=new Dompdf($options);$pdf->loadHtml($html);$pdf->setPaper('A4','portrait');$pdf->render();$pdf->stream($base.'.pdf',['Attachment'=>true]);
    }

    public function projectReport(): void
    {
        $this->requireStaff(); $id=(int)($_GET['project_id']??0); [$project, $completed]=AnalyticsService::completedProject($id,['workspace_id'=>(int)($_GET['workspace_id']??0)]); if(!$project){http_response_code(404);view('errors/404',['title'=>'Project Not Found']);return;}
        $tasks=Database::fetchAll('SELECT t.*,u.full_name assignee_name FROM tasks t LEFT JOIN users u ON u.id=t.assignee_id WHERE t.project_id=? ORDER BY t.status,t.due_date,t.id',[$id]);
        $milestones=Database::fetchAll('SELECT * FROM milestones WHERE project_id=? ORDER BY due_date IS NULL,due_date,`order`',[$id]);
        $team=Database::fetchAll('SELECT u.full_name,pm.role FROM project_members pm JOIN users u ON u.id=pm.user_id WHERE pm.project_id=? ORDER BY u.full_name',[$id]);
        view('analytics/project',compact('project','tasks','milestones','team','completed')+['title'=>'Project Report']);
    }

    private function filters(): array
    { return ['workspace_id'=>(int)($_GET['workspace_id']??0),'department_id'=>(int)($_GET['department_id']??0),'project_id'=>(int)($_GET['project_id']??0),'client_id'=>(int)($_GET['client_id']??0),'employee_id'=>(int)($_GET['employee_id']??0),'priority'=>trim($_GET['priority']??''),'status'=>trim($_GET['status']??''),'from'=>preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)($_GET['from']??''))?$_GET['from']:'','to'=>preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)($_GET['to']??''))?$_GET['to']:'']; }
}
