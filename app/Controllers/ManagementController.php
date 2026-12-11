<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use RuntimeException;

final class ManagementController extends BaseController
{
    public function categories(): void{$this->requireStaff();$items=Database::fetchAll('SELECT c.*,(SELECT COUNT(*) FROM people p WHERE p.category_id=c.id) people_count FROM categories c ORDER BY c.name');view('management/categories',compact('items')+['title'=>'Categories']);}
    public function saveCategory(): void{$this->admin();$this->csrf();$id=(int)($_POST['id']??0);$name=trim($_POST['name']??'');if($name===''){flash('error','Category name is required.');back();}$exists=Database::fetch('SELECT id FROM categories WHERE name=? AND id<>?',[$name,$id]);if($exists){flash('error','Category name already exists.');back();}$data=[$name,trim($_POST['description']??''),in_array($_POST['status']??'Active',['Active','Inactive'],true)?$_POST['status']:'Active'];if($id)Database::execute('UPDATE categories SET name=?,description=?,status=? WHERE id=?',[...$data,$id]);else$id=Database::insert('INSERT INTO categories (name,description,status) VALUES (?,?,?)',$data);activity($id?'Category Saved':'Category Created','categories',$id,$name);flash('success','Category saved.');redirect('categories');}
    public function deleteCategory(): void{$this->admin();$this->csrf();$id=(int)($_POST['id']??0);$count=Database::fetch('SELECT COUNT(*) c FROM people WHERE category_id=?',[$id]);if((int)$count['c']>0){flash('error','This category is assigned to people and cannot be deleted. Set it inactive instead.');back();}Database::execute('DELETE FROM categories WHERE id=?',[$id]);activity('Category Deleted','categories',$id);flash('success','Category deleted.');back();}

    public function departments(): void{$this->requireStaff();$where=[];$params=[];[$depSql,$depVal]=tenant_where('d.organization_id');if($depSql){$where[]=$depSql;$params[]=$depVal;}if(Auth::role()==='manager'){$where[]='d.id IN (SELECT department_id FROM user_departments WHERE user_id=?)';$params[]=Auth::id();}$w=$where?' WHERE '.implode(' AND ',$where):'';$items=Database::fetchAll('SELECT d.*,p.name parent_name,(SELECT COUNT(*) FROM people pe WHERE pe.department_id=d.id) people_count FROM departments d LEFT JOIN departments p ON p.id=d.parent_id'.$w.' ORDER BY COALESCE(p.name,d.name),d.name',$params);view('management/departments',compact('items')+['title'=>'Departments / Groups']);}
    public function saveDepartment(): void{$id=(int)($_POST['id']??0);$this->requireDepartmentManage($id);$this->csrf();$name=trim($_POST['name']??'');$code=strtoupper(trim($_POST['code']??''));if($name===''){flash('error','Department/group name is required.');back();}$parentId=($_POST['parent_id']??'')!==''?(int)$_POST['parent_id']:null;$orgId=$parentId?(int)(Database::fetch('SELECT organization_id FROM departments WHERE id=?',[$parentId])['organization_id']??1):(int)(Database::fetch('SELECT id FROM organizations ORDER BY id LIMIT 1')['id']??1);$data=[$parentId,$name,$code?:null,trim($_POST['description']??''),in_array($_POST['status']??'Active',['Active','Inactive'],true)?$_POST['status']:'Active'];try{if($id)Database::execute('UPDATE departments SET parent_id=?,name=?,code=?,description=?,status=?,organization_id=? WHERE id=?',[...$data,$orgId,$id]);else$id=Database::insert('INSERT INTO departments (parent_id,name,code,description,status,organization_id) VALUES (?,?,?,?,?,?)',[...$data,$orgId]);activity('Department Saved','departments',$id,$name);flash('success','Department/group saved.');redirect('departments');}catch(\Throwable){flash('error','Department code must be unique.');back();}}
    public function deleteDepartment(): void{$id=(int)($_POST['id']??0);$this->requireDepartmentManage($id);$this->csrf();$count=Database::fetch('SELECT COUNT(*) c FROM people WHERE department_id=?',[$id]);if((int)$count['c']>0){flash('error','This department/group is assigned to people. Set it inactive instead.');back();}Database::execute('DELETE FROM departments WHERE id=?',[$id]);activity('Department Deleted','departments',$id);flash('success','Department/group deleted.');back();}

    public function holidays(): void{$this->requireStaff();[$holSql,$holVal]=tenant_where('h.organization_id');$items=Database::fetchAll('SELECT h.*, o.name organization_name, d.name department_name FROM holidays h LEFT JOIN organizations o ON o.id=h.organization_id LEFT JOIN departments d ON d.id=h.department_id'.($holSql?' WHERE '.$holSql:'').' ORDER BY h.holiday_date DESC',$holSql?[$holVal]:[]);$organizations=Database::fetchAll('SELECT * FROM organizations WHERE status="Active" ORDER BY name');$departments=Database::fetchAll('SELECT * FROM departments WHERE status="Active" ORDER BY name');view('management/holidays',compact('items','organizations','departments')+['title'=>'Holidays']);}
    public function saveHoliday(): void{$this->admin();$this->csrf();$id=(int)($_POST['id']??0);$date=$_POST['holiday_date']??'';$name=trim($_POST['name']??'');if(!$date||$name===''){flash('error','Date and holiday name are required.');back();}$category=trim($_POST['category']??'Public');$recurring=isset($_POST['recurring'])?1:0;$orgId=($_POST['organization_id']??'')!==''?(int)$_POST['organization_id']:null;$deptId=($_POST['department_id']??'')!==''?(int)$_POST['department_id']:null;try{if($id)Database::execute('UPDATE holidays SET holiday_date=?,name=?,description=?,category=?,recurring=?,organization_id=?,department_id=? WHERE id=?',[$date,$name,trim($_POST['description']??''),$category,$recurring,$orgId,$deptId,$id]);else$id=Database::insert('INSERT INTO holidays (holiday_date,name,description,category,recurring,organization_id,department_id,created_by) VALUES (?,?,?,?,?,?,?,?)',[$date,$name,trim($_POST['description']??''),$category,$recurring,$orgId,$deptId,Auth::id()]);activity('Holiday Saved','holidays',$id,$name);flash('success','Holiday saved.');redirect('holidays');}catch(\Throwable){flash('error','A holiday already exists on this date.');back();}}
    public function deleteHoliday(): void{$this->admin();$this->csrf();$id=(int)($_POST['id']??0);Database::execute('DELETE FROM holidays WHERE id=?',[$id]);activity('Holiday Deleted','holidays',$id);flash('success','Holiday deleted.');back();}

    public function announcements(): void{$this->requireStaff();$items=Database::fetchAll('SELECT a.*,u.full_name creator_name FROM announcements a LEFT JOIN users u ON u.id=a.created_by ORDER BY a.created_at DESC');view('management/announcements',compact('items')+['title'=>'System Announcements']);}
    public function saveAnnouncement(): void{$this->admin();$this->csrf();$id=(int)($_POST['id']??0);$title=trim($_POST['title']??'');$message=trim($_POST['message']??'');if($title===''||$message===''){flash('error','Title and message are required.');back();}$data=[$title,$message,($_POST['starts_at']??'')?:null,($_POST['ends_at']??'')?:null,in_array($_POST['status']??'Active',['Active','Inactive'],true)?$_POST['status']:'Active'];if($id)Database::execute('UPDATE announcements SET title=?,message=?,starts_at=?,ends_at=?,status=? WHERE id=?',[...$data,$id]);else$id=Database::insert('INSERT INTO announcements (title,message,starts_at,ends_at,status,created_by) VALUES (?,?,?,?,?,?)',[...$data,Auth::id()]);activity('Announcement Saved','announcements',$id,$title);flash('success','Announcement saved.');redirect('announcements');}
    public function deleteAnnouncement(): void{$this->admin();$this->csrf();$id=(int)($_POST['id']??0);Database::execute('DELETE FROM announcements WHERE id=?',[$id]);activity('Announcement Deleted','announcements',$id);flash('success','Announcement deleted.');back();}

    public function activityLogs(): void{$this->admin();$q=trim($_GET['q']??'');$where=['1=1'];$params=[];[$aSql,$aVal]=tenant_where('a.organization_id');if($aSql){$where[]=$aSql;$params[]=$aVal;}if($q!==''){$where[]='(a.action LIKE ? OR a.details LIKE ? OR u.full_name LIKE ?)';array_push($params,"%{$q}%","%{$q}%","%{$q}%");}$w=implode(' AND ',$where);$count=Database::fetch("SELECT COUNT(*) c FROM activity_logs a LEFT JOIN users u ON u.id=a.user_id WHERE {$w}",$params);$p=paginate((int)$count['c'],15);$items=Database::fetchAll("SELECT a.*,u.full_name FROM activity_logs a LEFT JOIN users u ON u.id=a.user_id WHERE {$w} ORDER BY a.created_at DESC LIMIT {$p['per_page']} OFFSET {$p['offset']}",$params);view('management/activity',compact('items','p')+['title'=>'Activity Logs']);}

    public function notifications(): void{$this->auth();$category=in_array($_GET['category']??'', ['task_assignment','comment','mention','reminder','overdue','task_completed','project','milestone','approval','general'], true)?$_GET['category']:'';$where=['(n.user_id IS NULL OR n.user_id=?)'];$params=[Auth::id()];if($category){$where[]='n.category=?';$params[]=$category;}$items=Database::fetchAll('SELECT n.*,d.channel,d.status delivery_status FROM notifications n LEFT JOIN notification_deliveries d ON d.notification_id=n.id AND d.channel="in_app" WHERE '.implode(' AND ',$where).' ORDER BY n.created_at DESC LIMIT 100',$params);$preferences=Database::fetchAll('SELECT * FROM user_notification_preferences WHERE user_id=? ORDER BY category',[Auth::id()]);view('management/notifications',compact('items','preferences','category')+['title'=>'Notifications']);}
    public function readNotification(): void{$this->auth();$this->csrf();$id=(int)($_POST['id']??0);Database::execute('UPDATE notifications SET is_read=1,read_at=NOW() WHERE id=? AND (user_id IS NULL OR user_id=?)',[$id,Auth::id()]);$route=trim($_POST['target']??'');$route?redirect($route):back();}
    public function readAllNotifications(): void{$this->auth();$this->csrf();Database::execute('UPDATE notifications SET is_read=1,read_at=NOW() WHERE user_id IS NULL OR user_id=?',[Auth::id()]);flash('success','Notifications marked as read.');back();}
    public function saveNotificationPreferences(): void{$this->auth();$this->csrf();$categories=['task_assignment','comment','mention','reminder','overdue','task_completed','project','milestone','approval','general'];foreach($categories as $category){Database::execute('INSERT INTO user_notification_preferences (user_id,category,in_app,browser,email) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE in_app=VALUES(in_app),browser=VALUES(browser),email=VALUES(email)',[Auth::id(),$category,isset($_POST['in_app'][$category])?1:0,isset($_POST['browser'][$category])?1:0,isset($_POST['email'][$category])?1:0]);}flash('success','Notification preferences saved.');back();}
    public function browserAcknowledge(): void{$this->auth();$payload=json_decode(file_get_contents('php://input'),true)?:$_POST;if(!\App\Core\Csrf::verify($_SERVER['HTTP_X_CSRF_TOKEN']??($payload['_token']??null))){$this->json(['success'=>false,'message'=>'CSRF token mismatch.'],419);}$ok=\App\Services\NotificationService::acknowledgeBrowser((int)($payload['id']??0),Auth::id());$this->json(['success'=>$ok]);}
    public function browserPending(): void{$this->auth();$items=Database::fetchAll('SELECT n.id,n.title,n.message,n.url FROM notifications n JOIN notification_deliveries d ON d.notification_id=n.id WHERE n.user_id=? AND d.channel="browser" AND d.status="pending" AND (n.scheduled_for IS NULL OR n.scheduled_for<=NOW()) ORDER BY n.created_at ASC LIMIT 10',[Auth::id()]);$this->json(['success'=>true,'items'=>$items]);}

    public function showDepartment(): void
    {
        $this->requireStaff();
        $id = (int) ($_GET['id'] ?? 0);
        [$scopeSql, $scopeVal] = tenant_where('d.organization_id');
        $dept = Database::fetch(
            'SELECT d.*, o.name organization_name FROM departments d LEFT JOIN organizations o ON o.id=d.organization_id WHERE d.id=?'.($scopeSql ? ' AND '.$scopeSql : ''),
            $scopeSql ? [$id, $scopeVal] : [$id]
        );
        if (!$dept) { flash('error', 'Department not found.'); redirect('departments'); }
        if (Auth::role() === 'manager') {
            $ok = (bool) Database::fetch('SELECT 1 FROM user_departments WHERE user_id=? AND department_id=? AND role="manager"', [Auth::id(), $id]);
            if (!$ok) { http_response_code(403); view('errors/403', ['title' => 'Access Denied']); exit; }
        }
        $managers = Database::fetchAll('SELECT u.id,u.full_name,u.email,u.photo FROM user_departments ud JOIN users u ON u.id=ud.user_id WHERE ud.department_id=? AND ud.role="manager" ORDER BY u.full_name', [$id]);
        $members = Database::fetchAll('SELECT u.id,u.full_name,u.email,u.photo FROM user_departments ud JOIN users u ON u.id=ud.user_id WHERE ud.department_id=? AND ud.role="member" ORDER BY u.full_name', [$id]);
        $people = Database::fetchAll('SELECT id,person_id,full_name,position_role,photo,status FROM people WHERE department_id=? ORDER BY full_name', [$id]);
        $users = Database::fetchAll('SELECT id,full_name,email FROM users WHERE status="Active" ORDER BY full_name');
        view('management/department-show', compact('dept', 'managers', 'members', 'people', 'users') + ['title' => 'Department']);
    }

    public function departmentMembers(): void
    {
        $id = (int) ($_POST['department_id'] ?? 0);
        $this->requireDepartmentManage($id);
        $this->csrf();
        $userId = (int) ($_POST['user_id'] ?? 0);
        $role = in_array($_POST['role'] ?? 'member', ['manager', 'member'], true) ? $_POST['role'] : 'member';
        $action = $_POST['action'] ?? 'add';
        if ($userId <= 0 || !Database::fetch('SELECT id FROM users WHERE id=?', [$userId])) { flash('error', 'Select a valid user.'); back(); }
        if ($action === 'remove') {
            Database::execute('DELETE FROM user_departments WHERE department_id=? AND user_id=?', [$id, $userId]);
            flash('success', 'Member removed.');
        } else {
            Database::execute('INSERT INTO user_departments (department_id, user_id, role) VALUES (?,?,?) ON DUPLICATE KEY UPDATE role=VALUES(role)', [$id, $userId, $role]);
            flash('success', 'Member assigned.');
        }
        activity('Department Member Updated', 'departments', $id);
        back();
    }

    public function archiveDepartment(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $this->requireDepartmentManage($id);
        $this->csrf();
        Database::execute('UPDATE departments SET status="Inactive" WHERE id=?', [$id]);
        activity('Department Archived', 'departments', $id);
        flash('success', 'Department archived.');
        back();
    }

    protected function requireDepartmentManage(?int $departmentId = null): void
    {
        $this->requireCapability('department.manage');
        if (Auth::role() === 'manager' && $departmentId !== null) {
            $ok = (bool) Database::fetch('SELECT 1 FROM user_departments WHERE user_id=? AND department_id=? AND role="manager"', [Auth::id(), $departmentId]);
            if (!$ok) {
                http_response_code(403);
                view('errors/403', ['title' => 'Access Denied']);
                exit;
            }
        }
    }
}
