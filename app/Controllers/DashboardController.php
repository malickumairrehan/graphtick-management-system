<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;

final class DashboardController extends BaseController
{
    public function index(): void
    {
        $this->requireStaff(); $this->generateLowAttendanceAlerts(); $today=date('Y-m-d');
        [$scopeSql,$scopeVal]=tenant_where('p.organization_id'); $orgFilter=$scopeSql?' AND '.$scopeSql:''; $orgParams=$scopeSql?[$scopeVal]:[];
        $stats = [
            'people'=>(int)(Database::fetch('SELECT COUNT(*) c FROM people p WHERE p.status="Active"'.$orgFilter,$orgParams)['c']??0),
            'present'=>(int)(Database::fetch('SELECT COUNT(*) c FROM attendance a JOIN people p ON p.id=a.person_id WHERE a.attendance_date=? AND a.status IN ("Present","Half-Day")'.$orgFilter,array_merge([$today],$orgParams))['c']??0),
            'late'=>(int)(Database::fetch('SELECT COUNT(*) c FROM attendance a JOIN people p ON p.id=a.person_id WHERE a.attendance_date=? AND a.status="Late"'.$orgFilter,array_merge([$today],$orgParams))['c']??0),
            'absent'=>(int)(Database::fetch('SELECT COUNT(*) c FROM attendance a JOIN people p ON p.id=a.person_id WHERE a.attendance_date=? AND a.status="Absent"'.$orgFilter,array_merge([$today],$orgParams))['c']??0),
            'time_in'=>(int)(Database::fetch('SELECT COUNT(*) c FROM attendance a JOIN people p ON p.id=a.person_id WHERE a.attendance_date=? AND a.time_in IS NOT NULL'.$orgFilter,array_merge([$today],$orgParams))['c']??0),
            'time_out'=>(int)(Database::fetch('SELECT COUNT(*) c FROM attendance a JOIN people p ON p.id=a.person_id WHERE a.attendance_date=? AND a.time_out IS NOT NULL'.$orgFilter,array_merge([$today],$orgParams))['c']??0),
            'on_leave'=>(int)(Database::fetch('SELECT COUNT(DISTINCT p.id) c FROM people p JOIN payroll_leave_requests lr ON lr.person_id=p.id WHERE lr.status="Approved" AND lr.start_date<=? AND lr.end_date>=?'.$orgFilter,array_merge([$today,$today],$orgParams))['c']??0),
            'pending_leave'=>(int)(Database::fetch('SELECT COUNT(*) c FROM payroll_leave_requests lr JOIN people p ON p.id=lr.person_id WHERE lr.status="Pending"'.$orgFilter,$orgParams)['c']??0),
        ];
        $recent=Database::fetchAll('SELECT a.*,p.person_id,p.full_name,p.photo,c.name category_name,d.name department_name FROM attendance a JOIN people p ON p.id=a.person_id JOIN categories c ON c.id=p.category_id LEFT JOIN departments d ON d.id=p.department_id WHERE 1=1'.$orgFilter.' ORDER BY a.updated_at DESC LIMIT 10',$orgParams);
        $announcements=Database::fetchAll('SELECT * FROM announcements WHERE status="Active" AND (starts_at IS NULL OR starts_at<=NOW()) AND (ends_at IS NULL OR ends_at>=NOW()) ORDER BY created_at DESC LIMIT 5');
        $chart=Database::fetchAll('SELECT a.attendance_date, SUM(a.status IN ("Present","Half-Day")) present_count, SUM(a.status="Late") late_count, SUM(a.status="Absent") absent_count FROM attendance a JOIN people p ON p.id=a.person_id WHERE a.attendance_date>=DATE_SUB(CURDATE(),INTERVAL 6 DAY)'.$orgFilter.' GROUP BY a.attendance_date ORDER BY a.attendance_date',$orgParams);
        view('dashboard/index',compact('stats','recent','announcements','chart')+['title'=>'Dashboard']);
    }
    private function generateLowAttendanceAlerts(): void
    {
        $threshold = max(1, min(100, (int)setting('low_attendance_threshold', 75)));
        [$scopeSql,$scopeVal]=tenant_where('p.organization_id'); $orgFilter=$scopeSql?' AND '.$scopeSql:''; $orgParams=$scopeSql?[$scopeVal]:[];
        $rows = Database::fetchAll('SELECT p.id,p.person_id,p.full_name,COUNT(a.id) total_records,SUM(a.status IN ("Present","Late","Half-Day")) attended_records FROM people p JOIN attendance a ON a.person_id=p.id AND a.attendance_date>=DATE_SUB(CURDATE(),INTERVAL 30 DAY) AND a.status<>"Holiday" WHERE p.status="Active"'.$orgFilter.' GROUP BY p.id,p.person_id,p.full_name HAVING COUNT(a.id)>=5',$orgParams);
        foreach ($rows as $row) {
            $rate = (int)round(((int)$row['attended_records'] / max(1,(int)$row['total_records'])) * 100);
            if ($rate >= $threshold) continue;
            $title = 'Low Attendance Alert: ' . $row['person_id'];
            $exists = Database::fetch('SELECT id FROM notifications WHERE user_id=? AND title=? AND DATE(created_at)=CURDATE() LIMIT 1', [\App\Core\Auth::id(), $title]);
            if (!$exists) notify_user(\App\Core\Auth::id(), 'warning', $title, $row['full_name'] . ' has a 30-day attendance rate of ' . $rate . '%.', 'reports');
        }
    }

}
