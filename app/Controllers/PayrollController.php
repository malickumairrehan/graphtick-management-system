<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Services\PayrollService;
use RuntimeException;

final class PayrollController extends BaseController
{
    public function index(): void
    {
        $this->can('payroll.view');
        if (!PayrollService::tableReady()) {
            view('payroll/index', ['title' => 'Payroll', 'ready' => false, 'initError' => PayrollService::initializationError()]);
            return;
        }

        $orgId = tenant_id() ?? (int) ($_GET['organization_id'] ?? 0);
        $deptId = (int) ($_GET['department_id'] ?? 0);
        $month = (int) ($_GET['month'] ?? (int) date('n'));
        $year = (int) ($_GET['year'] ?? (int) date('Y'));

        [$orgSql,$orgVal]=tenant_where('id');$orgs = Database::fetchAll('SELECT * FROM organizations WHERE status="Active"'.($orgSql?' AND '.$orgSql:'').' ORDER BY name',$orgSql?[$orgVal]:[]);
        [$depSql,$depVal]=tenant_where('organization_id');$departments = Database::fetchAll('SELECT * FROM departments WHERE status="Active"'.($depSql?' AND '.$depSql:'').' ORDER BY name',$depSql?[$depVal]:[]);

        $period = Database::fetch(
            'SELECT * FROM payroll_periods WHERE month=? AND year=? AND organization_id=? LIMIT 1',
            [$month, $year, $orgId ?: 1]
        );

        $stats = [
            'employees' => 0,
            'monthly_payroll' => 0.0,
            'paid' => 0.0,
            'pending' => 0.0,
            'deductions' => 0.0,
            'overtime' => 0.0,
            'attendance_issues' => 0,
        ];

        if ($period) {
            $sum = Database::fetch(
                'SELECT COUNT(*) employees, COALESCE(SUM(net_amount),0) net, COALESCE(SUM(paid_amount),0) paid,
                        COALESCE(SUM(remaining_amount),0) remaining, COALESCE(SUM(deduction_amount),0) deductions,
                        COALESCE(SUM(overtime_hours),0) overtime
                 FROM payroll_items WHERE period_id=?',
                [(int) $period['id']]
            );
            $stats['employees'] = (int) ($sum['employees'] ?? 0);
            $stats['monthly_payroll'] = (float) ($sum['net'] ?? 0);
            $stats['paid'] = (float) ($sum['paid'] ?? 0);
            $stats['pending'] = (float) ($sum['remaining'] ?? 0);
            $stats['deductions'] = (float) ($sum['deductions'] ?? 0);
            $stats['overtime'] = (float) ($sum['overtime'] ?? 0);
            $stats['attendance_issues'] = (int) (Database::fetch(
                'SELECT COUNT(*) c FROM payroll_items WHERE period_id=? AND warnings_json IS NOT NULL AND warnings_json != "[]"',
                [(int) $period['id']]
            )['c'] ?? 0);
        }

        [$rpSql,$rpVal]=tenant_where('organization_id');
        $recentPeriods = Database::fetchAll('SELECT * FROM payroll_periods'.($rpSql?' WHERE '.$rpSql:'').' ORDER BY year DESC, month DESC LIMIT 12',$rpSql?[$rpVal]:[]);
        $items = $period ? Database::fetchAll(
            'SELECT pi.*, p.person_id AS employee_id, p.full_name, d.name AS department_name
             FROM payroll_items pi
             JOIN people p ON p.id = pi.person_id
             LEFT JOIN departments d ON d.id = p.department_id
             WHERE pi.period_id=? ORDER BY p.full_name LIMIT 200',
            [(int) $period['id']]
        ) : [];

        [$plSql,$plVal]=tenant_where('p.organization_id');
        $pendingLeaves = Database::fetchAll(
            'SELECT lr.*, p.person_id AS employee_id, p.full_name, lt.name AS leave_name, lt.paid
             FROM payroll_leave_requests lr
             JOIN people p ON p.id = lr.person_id
             JOIN payroll_leave_types lt ON lt.id = lr.leave_type_id
             WHERE lr.status = "Pending"'.($plSql?' AND '.$plSql:'').'
             ORDER BY lr.created_at DESC LIMIT 20',
            $plSql ? [$plVal] : []
        );

        view('payroll/index', compact('stats', 'orgs', 'departments', 'period', 'recentPeriods', 'items', 'pendingLeaves', 'orgId', 'deptId', 'month', 'year') + ['title' => 'Payroll Dashboard', 'ready' => true]);
    }

    public function salaries(): void
    {
        $this->can('payroll.manage_salaries');
        if (!PayrollService::tableReady()) {
            flash('error', PayrollService::initializationError());
            redirect('payroll');
        }
        $filters = [
            'organization_id' => (int) ($_GET['organization_id'] ?? 0),
            'department_id' => (int) ($_GET['department_id'] ?? 0),
            'q' => trim((string) ($_GET['q'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? '')),
        ];
        $salaries = PayrollService::structures($filters);
        [$pSql,$pVal]=tenant_where('organization_id');$people = Database::fetchAll('SELECT id, person_id, full_name FROM people WHERE status="Active"'.($pSql?' AND '.$pSql:'').' ORDER BY full_name',$pSql?[$pVal]:[]);
        [$orgSql,$orgVal]=tenant_where('id');$organizations = Database::fetchAll('SELECT * FROM organizations WHERE status="Active"'.($orgSql?' AND '.$orgSql:'').' ORDER BY name',$orgSql?[$orgVal]:[]);
        [$depSql,$depVal]=tenant_where('organization_id');$departments = Database::fetchAll('SELECT * FROM departments WHERE status="Active"'.($depSql?' AND '.$depSql:'').' ORDER BY name',$depSql?[$depVal]:[]);
        $leaveTypes = Database::fetchAll('SELECT * FROM payroll_leave_types ORDER BY name');
        [$lrSql,$lrVal]=tenant_where('p.organization_id');$leaveRequests = Database::fetchAll('SELECT lr.*, p.full_name, p.person_id AS employee_id, lt.name AS leave_name FROM payroll_leave_requests lr JOIN people p ON p.id=lr.person_id JOIN payroll_leave_types lt ON lt.id=lr.leave_type_id'.($lrSql?' WHERE '.$lrSql:'').' ORDER BY lr.created_at DESC LIMIT 50',$lrSql?[$lrVal]:[]);
        view('payroll/salaries', compact('salaries', 'people', 'organizations', 'departments', 'filters', 'leaveTypes', 'leaveRequests') + ['title' => 'Employee Salaries']);
    }

    public function salaryForm(): void
    {
        $this->can('payroll.manage_salaries');
        if (!PayrollService::tableReady()) {
            flash('error', PayrollService::initializationError());
            redirect('payroll');
        }
        $id = (int) ($_GET['id'] ?? 0);
        $personId = (int) ($_GET['person_id'] ?? 0);
        $salary = $id ? PayrollService::structure($id) : null;
        if ($salary) {
            $personId = (int) $salary['person_id'];
        }
        [$pSql,$pVal]=tenant_where('organization_id');$people = Database::fetchAll('SELECT id, person_id, full_name, organization_id, department_id FROM people WHERE status="Active"'.($pSql?' AND '.$pSql:'').' ORDER BY full_name',$pSql?[$pVal]:[]);
        $history = $personId ? PayrollService::revisionHistory($personId) : [];
        view('payroll/salary-form', compact('salary', 'people', 'personId', 'history') + ['title' => $salary ? 'Edit Salary' : 'Configure Salary']);
    }

    public function saveSalary(): void
    {
        $this->can('payroll.manage_salaries');
        $this->csrf();
        if (!PayrollService::tableReady()) {
            flash('error', PayrollService::initializationError());
            redirect('payroll');
        }
        try {
            PayrollService::saveStructure($_POST);
            activity('Salary Structure Saved', 'payroll_salary_structures', (int) ($_POST['person_id'] ?? 0));
            flash('success', 'Salary structure saved.');
            redirect('payroll/salaries');
        } catch (\Throwable $e) {
            set_old($_POST);
            flash('error', $e->getMessage());
            redirect('payroll/salaries/form', ['person_id' => (int) ($_POST['person_id'] ?? 0)]);
        }
    }

    public function salaryHistory(): void
    {
        $this->can('payroll.view');
        $personId = (int) ($_GET['person_id'] ?? 0);
        $person = Database::fetch('SELECT id, person_id, full_name FROM people WHERE id=?', [$personId]);
        $history = $personId ? PayrollService::revisionHistory($personId) : [];
        view('payroll/salary-history', compact('person', 'history') + ['title' => 'Salary Revision History']);
    }

    public function periods(): void
    {
        $this->can('payroll.view');
        if (!PayrollService::tableReady()) {
            flash('error', PayrollService::initializationError());
            redirect('payroll');
        }
        [$orgSql,$orgVal]=tenant_where('id');$organizations = Database::fetchAll('SELECT * FROM organizations WHERE status="Active"'.($orgSql?' AND '.$orgSql:'').' ORDER BY name',$orgSql?[$orgVal]:[]);
        [$perSql,$perVal]=tenant_where('pp.organization_id');$periods = Database::fetchAll('SELECT pp.*, o.name organization_name FROM payroll_periods pp JOIN organizations o ON o.id=pp.organization_id'.($perSql?' WHERE '.$perSql:'').' ORDER BY pp.year DESC, pp.month DESC',$perSql?[$perVal]:[]);
        view('payroll/periods', compact('organizations', 'periods') + ['title' => 'Monthly Payroll']);
    }

    public function createPeriod(): void
    {
        $this->can('payroll.generate');
        $this->csrf();
        if (!PayrollService::tableReady()) {
            flash('error', PayrollService::initializationError());
            redirect('payroll');
        }
        $orgId = (int) ($_POST['organization_id'] ?? 0);
        $month = (int) ($_POST['month'] ?? 0);
        $year = (int) ($_POST['year'] ?? 0);
        if ($orgId <= 0 || $month < 1 || $month > 12 || $year < 2000 || $year > 2200) {
            flash('error', 'Select a valid organization, month, and year.');
            redirect('payroll/periods');
        }
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end = date('Y-m-t', strtotime($start));
        $exists = Database::fetch('SELECT id FROM payroll_periods WHERE organization_id=? AND period_start=? AND period_end=?', [$orgId, $start, $end]);
        if ($exists) {
            flash('error', 'A payroll period already exists for this organization and month.');
            redirect('payroll/periods');
        }
        $id = Database::insert(
            'INSERT INTO payroll_periods (organization_id, period_start, period_end, `month`, `year`, status, created_by) VALUES (?,?,?,?,?,"Open",?)',
            [$orgId, $start, $end, $month, $year, Auth::id()]
        );
        activity('Payroll Period Created', 'payroll_periods', $id, "$year-$month");
        flash('success', 'Payroll period created.');
        redirect('payroll/periods');
    }

    public function generate(): void
    {
        $this->can('payroll.generate');
        $this->csrf();
        if (!PayrollService::tableReady()) {
            flash('error', PayrollService::initializationError());
            redirect('payroll');
        }
        $periodId = (int) ($_POST['period_id'] ?? 0);
        try {
            $result = PayrollService::generatePeriod($periodId);
            activity('Payroll Generated', 'payroll_periods', $periodId, "{$result['employees']} employees");
            flash('success', "Payroll generated for {$result['employees']} employee(s).");
            redirect('payroll/review', ['period_id' => $periodId]);
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
            redirect('payroll/periods');
        }
    }

    public function review(): void
    {
        $this->can('payroll.view');
        if (!PayrollService::tableReady()) {
            flash('error', PayrollService::initializationError());
            redirect('payroll');
        }
        $periodId = (int) ($_GET['period_id'] ?? 0);
        [$ppSql,$ppVal]=tenant_where('pp.organization_id');
        $period = Database::fetch('SELECT pp.*, o.name organization_name FROM payroll_periods pp JOIN organizations o ON o.id=pp.organization_id WHERE pp.id=?'.($ppSql?' AND '.$ppSql:''),$ppSql?[$periodId,$ppVal]:[$periodId]);
        if (!$period) {
            flash('error', 'Payroll period not found.');
            redirect('payroll/periods');
        }
        $items = Database::fetchAll(
            'SELECT pi.*, p.person_id AS employee_id, p.full_name, d.name AS department_name
             FROM payroll_items pi
             JOIN people p ON p.id = pi.person_id
             LEFT JOIN departments d ON d.id = p.department_id
             WHERE pi.period_id=? ORDER BY p.full_name',
            [$periodId]
        );
        $totals = Database::fetch(
            'SELECT COALESCE(SUM(gross_amount),0) gross, COALESCE(SUM(deduction_amount),0) deductions, COALESCE(SUM(net_amount),0) net
             FROM payroll_items WHERE period_id=?',
            [$periodId]
        );
        view('payroll/review', compact('period', 'items', 'totals') + ['title' => 'Payroll Review']);
    }

    public function itemDetail(): void
    {
        $this->can('payroll.view');
        $itemId = (int) ($_GET['item_id'] ?? 0);
        $item = Database::fetch(
            'SELECT pi.*, p.person_id AS employee_id, p.full_name, d.name AS department_name
             FROM payroll_items pi JOIN people p ON p.id=pi.person_id LEFT JOIN departments d ON d.id=p.department_id WHERE pi.id=?',
            [$itemId]
        );
        if (!$item) {
            flash('error', 'Payroll record not found.');
            redirect('payroll');
        }
        $earnings = Database::fetchAll('SELECT * FROM payroll_earnings WHERE payroll_item_id=?', [$itemId]);
        $deductions = Database::fetchAll('SELECT * FROM payroll_deductions WHERE payroll_item_id=?', [$itemId]);
        $payments = PayrollService::paymentsForItem($itemId);
        view('payroll/item', compact('item', 'earnings', 'deductions', 'payments') + ['title' => 'Salary Calculation']);
    }

    public function approve(): void
    {
        $this->can('payroll.approve');
        $this->csrf();
        if (!PayrollService::tableReady()) {
            flash('error', PayrollService::initializationError());
            redirect('payroll');
        }
        $itemId = (int) ($_POST['item_id'] ?? 0);
        $item = Database::fetch('SELECT * FROM payroll_items WHERE id=?', [$itemId]);
        if (!$item) {
            flash('error', 'Payroll record not found.');
            redirect('payroll');
        }
        Database::execute('UPDATE payroll_items SET status="Approved", approved_by=?, approved_at=NOW() WHERE id=? AND status IN ("Draft","Under Review","On Hold")', [Auth::id(), $itemId]);
        activity('Payroll Item Approved', 'payroll_items', $itemId);
        flash('success', 'Salary approved.');
        back();
    }

    public function override(): void
    {
        $this->can('payroll.approve');
        $this->csrf();
        if (!PayrollService::tableReady()) {
            flash('error', PayrollService::initializationError());
            redirect('payroll');
        }
        $itemId = (int) ($_POST['item_id'] ?? 0);
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if ($reason === '') {
            flash('error', 'A reason is required for a payroll override.');
            back();
        }
        $item = Database::fetch('SELECT * FROM payroll_items WHERE id=?', [$itemId]);
        if (!$item) {
            flash('error', 'Payroll record not found.');
            redirect('payroll');
        }
        $net = (float) ($_POST['net_amount'] ?? $item['net_amount']);
        $before = json_encode($item);
        Database::execute('UPDATE payroll_items SET net_amount=?, remaining_amount=?, status="Approved", approved_by=?, approved_at=NOW() WHERE id=?', [$net, max(0.0, $net - (float) $item['paid_amount']), Auth::id(), $itemId]);
        Database::insert(
            'INSERT INTO payroll_audit_events (batch_id, actor_id, action, reason, before_json, after_json) VALUES (?,?,?,?,?,?)',
            [null, Auth::id(), 'payroll_override', $reason, $before, json_encode(['net_amount' => $net])]
        );
        activity('Payroll Override', 'payroll_items', $itemId, $reason);
        flash('success', 'Salary override recorded.');
        back();
    }

    public function payments(): void
    {
        $this->can('payroll.view');
        if (!PayrollService::tableReady()) {
            flash('error', PayrollService::initializationError());
            redirect('payroll');
        }
        $q = trim((string) ($_GET['q'] ?? ''));
        $where = ['1=1'];
        $params = [];
        [$scopeSql,$scopeVal]=tenant_where('sp.organization_id');
        if ($scopeSql) { $where[] = $scopeSql; $params[] = $scopeVal; }
        if ($q !== '') {
            $where[] = '(p.full_name LIKE ? OR p.person_id LIKE ? OR sp.transaction_ref LIKE ? OR sp.receipt_no LIKE ?)';
            $like = "%{$q}%";
            array_push($params, $like, $like, $like, $like);
        }
        $w = implode(' AND ', $where);
        $count = Database::fetch("SELECT COUNT(*) c FROM salary_payments sp JOIN people p ON p.id=sp.person_id WHERE {$w}", $params);
        $p = paginate((int) $count['c'], 15);
        $payments = Database::fetchAll(
            "SELECT sp.*, p.person_id AS employee_id, p.full_name
             FROM salary_payments sp JOIN people p ON p.id=sp.person_id
             WHERE {$w} ORDER BY sp.created_at DESC LIMIT {$p['per_page']} OFFSET {$p['offset']}",
            $params
        );
        view('payroll/payments', compact('payments', 'p', 'q') + ['title' => 'Salary Payments']);
    }

    public function pay(): void
    {
        $this->can('payroll.pay');
        $this->csrf();
        if (!PayrollService::tableReady()) {
            flash('error', PayrollService::initializationError());
            redirect('payroll');
        }
        $itemId = (int) ($_POST['item_id'] ?? 0);
        try {
            PayrollService::applyPayment($itemId, $_POST);
            activity('Salary Payment Recorded', 'salary_payments', $itemId);
            flash('success', 'Payment recorded.');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
        }
        back();
    }

    public function bulkPay(): void
    {
        $this->can('payroll.pay');
        $this->csrf();
        if (!PayrollService::tableReady()) {
            flash('error', PayrollService::initializationError());
            redirect('payroll');
        }
        $periodId = (int) ($_POST['period_id'] ?? 0);
        $items = Database::fetchAll('SELECT id FROM payroll_items WHERE period_id=? AND remaining_amount>0', [$periodId]);
        $count = 0;
        foreach ($items as $item) {
            try {
                PayrollService::applyPayment((int) $item['id'], [
                    'amount' => (string) Database::fetch('SELECT remaining_amount FROM payroll_items WHERE id=?', [(int) $item['id']])['remaining_amount'],
                    'method' => $_POST['method'] ?? 'bank_transfer',
                    'payment_date' => $_POST['payment_date'] ?? date('Y-m-d'),
                    'notes' => 'Bulk payment',
                ]);
                $count++;
            } catch (\Throwable) {
                // skip records that cannot be paid
            }
        }
        activity('Bulk Salary Payment', 'payroll_periods', $periodId, "{$count} payments");
        flash('success', "Processed {$count} payment(s).");
        redirect('payroll/review', ['period_id' => $periodId]);
    }

    public function reversePayment(): void
    {
        $this->can('payroll.pay');
        $this->csrf();
        $id = (int) ($_POST['payment_id'] ?? 0);
        try {
            PayrollService::reversePayment($id, trim((string) ($_POST['reason'] ?? '')));
            activity('Salary Payment Reversed', 'salary_payments', $id);
            flash('success', 'Payment reversed.');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
        }
        back();
    }

    public function receipt(): void
    {
        $this->can('payroll.view');
        $id = (int) ($_GET['payment_id'] ?? 0);
        $payment = Database::fetch(
            'SELECT sp.*, p.person_id AS employee_id, p.full_name, o.name organization_name
             FROM salary_payments sp JOIN people p ON p.id=sp.person_id JOIN organizations o ON o.id=sp.organization_id WHERE sp.id=?',
            [$id]
        );
        if (!$payment) {
            flash('error', 'Payment not found.');
            redirect('payroll/payments');
        }
        view('payroll/receipt', compact('payment') + ['title' => 'Payment Receipt'], false);
    }

    public function payslip(): void
    {
        $this->can('payroll.view');
        $itemId = (int) ($_GET['item_id'] ?? 0);
        try {
            PayrollService::generatePayslip($itemId);
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
            redirect('payroll');
        }
        $item = Database::fetch(
            'SELECT pi.*, p.person_id AS employee_id, p.full_name, p.position_role, p.email,
                    d.name AS department_name, o.name AS organization_name,
                    pp.period_start, pp.period_end, pp.month, pp.year
             FROM payroll_items pi JOIN people p ON p.id=pi.person_id
             LEFT JOIN departments d ON d.id=p.department_id LEFT JOIN organizations o ON o.id=pi.organization_id
             LEFT JOIN payroll_periods pp ON pp.id=pi.period_id WHERE pi.id=?',
            [$itemId]
        );
        $earnings = Database::fetchAll('SELECT * FROM payroll_earnings WHERE payroll_item_id=?', [$itemId]);
        $deductions = Database::fetchAll('SELECT * FROM payroll_deductions WHERE payroll_item_id=?', [$itemId]);
        $payments = PayrollService::paymentsForItem($itemId);
        $payslip = Database::fetch('SELECT * FROM payslip_records WHERE payroll_item_id=?', [$itemId]);
        view('payroll/payslip', compact('item', 'earnings', 'deductions', 'payments', 'payslip') + ['title' => 'Payslip'], false);
    }

    public function saveSettings(): void
    {
        $this->can('payroll.manage_settings');
        $this->csrf();
        if (!PayrollService::tableReady()) {
            flash('error', PayrollService::initializationError());
            redirect('payroll');
        }
        $keys = [
            'payroll_enabled', 'payroll_cycle', 'payroll_method', 'payroll_divisor_type',
            'payroll_custom_divisor', 'payroll_currency', 'payroll_rounding', 'payroll_late_policy',
            'payroll_late_grace_minutes', 'payroll_late_per_minute', 'payroll_absence_policy',
            'payroll_overtime_enabled', 'payroll_overtime_multiplier', 'payroll_require_approval',
            'payroll_holiday_paid', 'payroll_payslip_prefix', 'payroll_salary_due_day',
        ];
        foreach ($keys as $key) {
            $value = trim((string) ($_POST[$key] ?? ''));
            Database::execute('INSERT INTO settings (`key`,`value`,group_name) VALUES (?,?,"payroll") ON DUPLICATE KEY UPDATE `value`=VALUES(`value`),group_name="payroll"', [$key, $value]);
        }
        activity('Payroll Settings Updated', 'payroll');
        flash('success', 'Payroll settings saved.');
        redirect('payroll/settings');
    }

    public function settings(): void
    {
        $this->can('payroll.manage_settings');
        $settings = PayrollService::settings();
        view('payroll/settings', compact('settings') + ['title' => 'Payroll Settings']);
    }

    public function saveLeaveType(): void
    {
        $this->can('payroll.manage_salaries');
        $this->csrf();
        if (!PayrollService::tableReady()) {
            flash('error', PayrollService::initializationError());
            redirect('payroll');
        }
        Database::execute('INSERT INTO payroll_leave_types (name,annual_allowance,paid,accrual_method,max_consecutive_days,carry_forward,max_carry_forward,status) VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE annual_allowance=VALUES(annual_allowance),paid=VALUES(paid),accrual_method=VALUES(accrual_method),status=VALUES(status)', [trim((string) $_POST['name']), (float) ($_POST['annual_allowance'] ?? 0), isset($_POST['paid']) ? 1 : 0, $_POST['accrual_method'] ?? 'annual', ($_POST['max_consecutive_days'] ?? '') !== '' ? (float) $_POST['max_consecutive_days'] : null, isset($_POST['carry_forward']) ? 1 : 0, ($_POST['max_carry_forward'] ?? '') !== '' ? (float) $_POST['max_carry_forward'] : null, 'Active']);
        flash('success', 'Leave type saved.');
        redirect('payroll/salaries');
    }

    public function saveLeave(): void
    {
        $this->can('payroll.manage_salaries');
        $this->csrf();
        if (!PayrollService::tableReady()) {
            flash('error', PayrollService::initializationError());
            redirect('payroll');
        }
        $start = trim((string) $_POST['start_date']);
        $end = trim((string) $_POST['end_date']);
        if ($start === '' || $end === '' || $end < $start) {
            flash('error', 'Enter a valid leave date range.');
            redirect('payroll/salaries');
        }
        $days = max(1, (int) ((strtotime($end) - strtotime($start)) / 86400) + 1);
        Database::insert('INSERT INTO payroll_leave_requests (person_id,leave_type_id,start_date,end_date,days,reason,created_by) VALUES (?,?,?,?,?,?,?)', [(int) $_POST['person_id'], (int) $_POST['leave_type_id'], $start, $end, $days, trim((string) ($_POST['reason'] ?? '')), Auth::id()]);
        activity('Leave Request Created', 'payroll_leave_requests');
        flash('success', 'Leave request submitted for approval.');
        redirect('payroll/salaries');
    }

    public function reviewLeave(): void
    {
        $this->can('payroll.manage_salaries');
        $this->csrf();
        if (!PayrollService::tableReady()) {
            flash('error', PayrollService::initializationError());
            redirect('payroll');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $status = in_array($_POST['status'] ?? '', ['Approved', 'Rejected'], true) ? $_POST['status'] : 'Rejected';
        Database::execute('UPDATE payroll_leave_requests SET status=?,approved_by=?,approved_at=NOW() WHERE id=? AND status="Pending"', [$status, Auth::id(), $id]);
        if ($status === 'Approved') {
            $req = Database::fetch(
                'SELECT lr.person_id, lr.start_date, lr.end_date, YEAR(lr.start_date) y, p.organization_id
                 FROM payroll_leave_requests lr JOIN people p ON p.id = lr.person_id WHERE lr.id=?',
                [$id]
            );
            if ($req) {
                PayrollService::recalculateLeaveBalances((int) $req['person_id'], (int) $req['y']);
                PayrollService::regenerateOpenPeriodsForDates((int) ($req['organization_id'] ?? 1), $req['start_date'], $req['end_date']);
            }
        }
        activity('Leave Request ' . $status, 'payroll_leave_requests', $id);
        flash('success', 'Leave request updated.');
        back();
    }
}
