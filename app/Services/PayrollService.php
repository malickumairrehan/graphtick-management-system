<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use DateTimeImmutable;
use RuntimeException;

final class PayrollService
{
    private const MODULE_TABLES = [
        'organizations', 'payroll_salary_structures', 'payroll_leave_types',
        'payroll_leave_requests', 'payroll_batches', 'payroll_items',
        'payroll_adjustments', 'payroll_audit_events', 'salary_revisions',
        'payroll_periods', 'payroll_earnings', 'payroll_deductions',
        'salary_payments', 'employee_salary_advances', 'employee_loans',
        'employee_loan_installments', 'employee_leave_balances', 'payslip_records',
    ];

    private static ?string $initializationError = null;

    public static function tableReady(): bool
    {
        try {
            foreach (self::MODULE_TABLES as $table) {
                if (!Database::fetch('SHOW TABLES LIKE ' . Database::connection()->quote($table))) {
                    self::$initializationError = 'Payroll module is not fully initialized. Run php scripts/migrate.php.';
                    return false;
                }
            }
            self::$initializationError = null;
            return true;
        } catch (\Throwable $e) {
            self::$initializationError = 'Payroll module could not verify its tables.';
            return false;
        }
    }

    public static function initializationError(): string
    {
        return self::$initializationError ?? 'Payroll module is not ready.';
    }

    public static function settings(): array
    {
        $keys = [
            'payroll_cycle', 'payroll_method', 'payroll_divisor_type', 'payroll_custom_divisor',
            'payroll_currency', 'payroll_rounding', 'payroll_late_policy', 'payroll_late_grace_minutes',
            'payroll_late_per_minute', 'payroll_absence_policy', 'payroll_overtime_enabled',
            'payroll_overtime_multiplier', 'payroll_require_approval', 'payroll_holiday_paid',
            'payroll_payslip_prefix', 'payroll_salary_due_day',
        ];
        $out = [];
        foreach ($keys as $key) {
            $out[$key] = (string) (setting($key, '') ?? '');
        }
        if (($out['payroll_currency'] ?? '') === '') {
            $out['payroll_currency'] = 'PKR';
        }
        if (($out['payroll_payslip_prefix'] ?? '') === '') {
            $out['payroll_payslip_prefix'] = 'PSL';
        }
        return $out;
    }

    public static function activeStructure(int $personId, string $date): ?array
    {
        return Database::fetch(
            'SELECT s.*, p.person_id AS employee_id, p.full_name, p.organization_id, p.department_id,
                    d.name AS department_name
             FROM payroll_salary_structures s
             JOIN people p ON p.id = s.person_id
             LEFT JOIN departments d ON d.id = p.department_id
             WHERE s.person_id = ? AND s.status = "Active"
               AND s.effective_from <= ? AND (s.effective_to IS NULL OR s.effective_to >= ?)
             ORDER BY s.effective_from DESC, s.id DESC LIMIT 1',
            [$personId, $date, $date]
        );
    }

    public static function structures(array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];
        [$scopeSql, $scopeVal] = tenant_where('p.organization_id');
        if (empty($filters['organization_id']) && $scopeSql) {
            $where[] = $scopeSql;
            $params[] = $scopeVal;
        }
        if (!empty($filters['organization_id'])) {
            $where[] = 'p.organization_id=?'; $params[] = (int) $filters['organization_id'];
        }
        if (!empty($filters['department_id'])) {
            $where[] = 'p.department_id=?'; $params[] = (int) $filters['department_id'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(p.full_name LIKE ? OR p.person_id LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            $params[] = $like; $params[] = $like;
        }
        if (!empty($filters['status'])) {
            $where[] = 's.status=?'; $params[] = $filters['status'];
        }
        $w = implode(' AND ', $where);
        return Database::fetchAll(
            "SELECT s.*, p.person_id AS employee_id, p.full_name, p.organization_id, p.department_id,
                    d.name AS department_name, o.name AS organization_name
             FROM payroll_salary_structures s
             JOIN people p ON p.id = s.person_id
             LEFT JOIN departments d ON d.id = p.department_id
             LEFT JOIN organizations o ON o.id = p.organization_id
             WHERE {$w}
             ORDER BY p.full_name, s.effective_from DESC",
            $params
        );
    }

    public static function structure(int $id): ?array
    {
        return Database::fetch(
            'SELECT s.*, p.person_id AS employee_id, p.full_name, p.organization_id, p.department_id,
                    d.name AS department_name
             FROM payroll_salary_structures s
             JOIN people p ON p.id = s.person_id
             LEFT JOIN departments d ON d.id = p.department_id
             WHERE s.id = ?',
            [$id]
        );
    }

    public static function revisionHistory(int $personId): array
    {
        return Database::fetchAll(
            'SELECT s.*, u.full_name AS changed_by_name
             FROM salary_revisions s
             LEFT JOIN users u ON u.id = s.changed_by
             WHERE s.person_id = ?
             ORDER BY s.id DESC',
            [$personId]
        );
    }

    public static function saveStructure(array $d): int
    {
        $personId = (int) ($d['person_id'] ?? 0);
        $method = in_array($d['method'] ?? '', ['monthly', 'daily', 'hourly', 'contract'], true)
            ? $d['method'] : 'monthly';
        $effectiveFrom = trim((string) ($d['effective_from'] ?? ''));
        if ($personId <= 0 || $effectiveFrom === '') {
            throw new RuntimeException('Employee and effective date are required.');
        }
        $person = Database::fetch('SELECT id, organization_id, department_id FROM people WHERE id=?', [$personId]);
        if (!$person) {
            throw new RuntimeException('Employee not found.');
        }

        $previous = Database::fetch(
            'SELECT * FROM payroll_salary_structures WHERE person_id=? AND status="Active" ORDER BY effective_from DESC, id DESC LIMIT 1',
            [$personId]
        );
        $revisionNo = (int) ($previous['revision_no'] ?? 0) + 1;

        $fields = [
            'basic_salary', 'house_rent_allowance', 'medical_allowance', 'transport_allowance',
            'other_allowances', 'daily_rate', 'hourly_rate', 'overtime_rate', 'working_days',
            'working_hours', 'tax_deduction', 'other_deductions', 'overtime_multiplier',
        ];
        $values = [
            'person_id' => $personId,
            'method' => $method,
            'effective_from' => $effectiveFrom,
            'overtime_eligible' => empty($d['overtime_eligible']) ? 0 : 1,
            'status' => 'Active',
            'revision_no' => $revisionNo,
            'organization_id' => $person['organization_id'] ?? null,
            'department_id' => $person['department_id'] ?? null,
            'created_by' => Auth::id(),
        ];
        foreach ($fields as $field) {
            $values[$field] = isset($d[$field]) && $d[$field] !== '' ? (float) $d[$field] : 0.0;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            if ($previous) {
                if ($previous['effective_from'] === $effectiveFrom) {
                    // Revise the same-dated active row in place.
                    $columns = implode(',', array_map(static fn($f) => "`$f`=?", array_keys($values)));
                    $params = array_values($values);
                    $params[] = (int) $previous['id'];
                    Database::execute("UPDATE payroll_salary_structures SET {$columns} WHERE id=?", $params);
                    $structureId = (int) $previous['id'];
                } else {
                    Database::execute(
                        'UPDATE payroll_salary_structures SET status="Inactive", effective_to=DATE_SUB(?, INTERVAL 1 DAY) WHERE id=?',
                        [$effectiveFrom, (int) $previous['id']]
                    );
                    $structureId = Database::insert(
                        'INSERT INTO payroll_salary_structures (' . implode(',', array_map(static fn($k) => "`$k`", array_keys($values))) . ') VALUES (' . rtrim(str_repeat('?,', count($values)), ',') . ')',
                        array_values($values)
                    );
                }
            } else {
                $structureId = Database::insert(
                    'INSERT INTO payroll_salary_structures (' . implode(',', array_map(static fn($k) => "`$k`", array_keys($values))) . ') VALUES (' . rtrim(str_repeat('?,', count($values)), ',') . ')',
                    array_values($values)
                );
            }

            Database::insert(
                'INSERT INTO salary_revisions (salary_structure_id, person_id, before_json, after_json, reason, changed_by)
                 VALUES (?,?,?,?,?,?)',
                [
                    $structureId,
                    $personId,
                    json_encode($previous ?: null),
                    json_encode($values),
                    trim((string) ($d['reason'] ?? '')),
                    Auth::id(),
                ]
            );
            $pdo->commit();
            return $structureId;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function periodFacts(array $person, string $start, string $end, array $policy = []): array
    {
        $attendanceService = new AttendanceService();
        $attendance = [];
        foreach (Database::fetchAll(
            'SELECT * FROM attendance WHERE person_id=? AND attendance_date BETWEEN ? AND ?',
            [(int) $person['id'], $start, $end]
        ) as $row) {
            $attendance[$row['attendance_date']] = $row;
        }

        $leaves = Database::fetchAll(
            'SELECT lr.start_date, lr.end_date, lr.days, lt.paid
             FROM payroll_leave_requests lr
             JOIN payroll_leave_types lt ON lt.id = lr.leave_type_id
             WHERE lr.person_id=? AND lr.status="Approved" AND lr.start_date<=? AND lr.end_date>=?',
            [(int) $person['id'], $end, $start]
        );

        $holidays = [];
        foreach (Database::fetchAll(
            'SELECT holiday_date, organization_id, department_id FROM holidays WHERE holiday_date BETWEEN ? AND ? AND status="Active"',
            [$start, $end]
        ) as $h) {
            $holidays[$h['holiday_date']][] = $h;
        }

        $present = 0.0;
        $halfDays = 0;
        $absent = 0;
        $paidLeave = 0.0;
        $unpaidLeave = 0.0;
        $holidayDays = 0;
        $weeklyOffs = 0;
        $lateMinutes = 0.0;
        $earlyMinutes = 0.0;
        $overtimeHours = 0.0;
        $workedHours = 0.0;
        $scheduledWorkingDays = 0;
        $warnings = [];

        $cursor = new DateTimeImmutable($start);
        $endDate = new DateTimeImmutable($end);
        $calendarDays = 0;
        while ($cursor <= $endDate) {
            $calendarDays++;
            $date = $cursor->format('Y-m-d');
            $schedule = $attendanceService->resolveSchedule($person, $date);
            if (!$schedule) {
                $weeklyOffs++;
                $cursor = $cursor->modify('+1 day');
                continue;
            }
            $days = array_map('strtolower', json_decode($schedule['days_available'] ?? '[]', true) ?: []);
            $day = strtolower($cursor->format('l'));
            if (!in_array($day, $days, true)) {
                $weeklyOffs++;
                $cursor = $cursor->modify('+1 day');
                continue;
            }

            $isHoliday = false;
            foreach ($holidays[$date] ?? [] as $h) {
                if ($h['organization_id'] !== null && (int) $h['organization_id'] !== (int) ($person['organization_id'] ?? 0)) {
                    continue;
                }
                if ($h['department_id'] !== null && (int) $h['department_id'] !== (int) ($person['department_id'] ?? 0)) {
                    continue;
                }
                $isHoliday = true;
                break;
            }
            if ($isHoliday) {
                $holidayDays++;
                $cursor = $cursor->modify('+1 day');
                continue;
            }

            $scheduledWorkingDays++;
            $rec = $attendance[$date] ?? null;

            $leave = null;
            foreach ($leaves as $lv) {
                if ($lv['start_date'] <= $date && $lv['end_date'] >= $date) {
                    $leave = $lv;
                    break;
                }
            }
            if ($leave) {
                if ((int) $leave['paid'] === 1) {
                    $paidLeave++;
                } else {
                    $unpaidLeave++;
                }
                $cursor = $cursor->modify('+1 day');
                continue;
            }

            if (!$rec) {
                $absent++;
                $cursor = $cursor->modify('+1 day');
                continue;
            }

            $status = $rec['status'];
            if ($status === 'Absent') {
                $absent++;
            } elseif ($status === 'Half-Day') {
                $halfDays++;
                $present += 0.5;
            } elseif ($status === 'On Leave') {
                $paidLeave++;
            } else {
                $present++;
            }

            if (!empty($rec['time_in']) && !empty($rec['time_out'])) {
                $in = new DateTimeImmutable($date . ' ' . $rec['time_in']);
                $out = new DateTimeImmutable($date . ' ' . $rec['time_out']);
                if ($out <= $in) {
                    $out = $out->modify('+1 day');
                }
                $startTime = new DateTimeImmutable($date . ' ' . $schedule['start_time']);
                $endTime = new DateTimeImmutable($date . ' ' . $schedule['end_time']);
                if ($endTime <= $startTime) {
                    $endTime = $endTime->modify('+1 day');
                }

                $grace = max(0, (int) ($schedule['grace_period_minutes'] ?? 0));
                $threshold = max(0, (int) ($schedule['late_threshold_minutes'] ?? 10));
                $lateAt = $startTime->modify('+' . ($threshold + $grace) . ' minutes');
                if ($in > $lateAt) {
                    $lateMinutes += ($in->getTimestamp() - $lateAt->getTimestamp()) / 60;
                }
                $earlyThreshold = max(0, (int) ($schedule['early_departure_threshold_minutes'] ?? 0));
                $earlyAt = $endTime->modify('-' . $earlyThreshold . ' minutes');
                if ($out < $earlyAt) {
                    $earlyMinutes += ($earlyAt->getTimestamp() - $out->getTimestamp()) / 60;
                }

                $breakHours = ((float) ($schedule['break_duration_minutes'] ?? 0)) / 60;
                $worked = max(0.0, ($out->getTimestamp() - $in->getTimestamp()) / 3600 - $breakHours);
                $workedHours += $worked;
                $required = max(0.0, (float) ($schedule['required_working_hours'] ?? 8));
                if ((int) ($schedule['overtime_eligible'] ?? 0) === 1 && $worked > $required) {
                    $overtimeHours += ($worked - $required);
                }
            } else {
                $warnings[] = 'Missing time-in/out on ' . $date;
            }

            $cursor = $cursor->modify('+1 day');
        }

        $payableDays = $present + $paidLeave + (($policy['payroll_holiday_paid'] ?? '1') === '1' ? $holidayDays : 0);

        return [
            'calendar_days' => $calendarDays,
            'scheduled_working_days' => $scheduledWorkingDays,
            'present_days' => round($present, 2),
            'half_days' => $halfDays,
            'absence_days' => $absent,
            'paid_leave_days' => round($paidLeave, 2),
            'unpaid_leave_days' => round($unpaidLeave, 2),
            'holiday_days' => $holidayDays,
            'weekly_off_days' => $weeklyOffs,
            'late_minutes' => round($lateMinutes, 2),
            'early_departure_minutes' => round($earlyMinutes, 2),
            'overtime_hours' => round($overtimeHours, 2),
            'worked_hours' => round($workedHours, 2),
            'payable_days' => round($payableDays, 2),
            'payable_hours' => round($workedHours, 2),
            'warnings' => $warnings,
        ];
    }

    public static function calculate(array $salary, array $facts, array $policy): array
    {
        $method = in_array($salary['method'] ?? 'monthly', ['monthly', 'daily', 'hourly', 'contract'], true)
            ? $salary['method'] : 'monthly';
        $round = max(0, min(4, (int) ($policy['payroll_rounding'] ?? 2)));
        $roundAmount = static fn(float $v): float => round($v, $round);

        $allowances = (float) ($salary['house_rent_allowance'] ?? 0)
            + (float) ($salary['medical_allowance'] ?? 0)
            + (float) ($salary['transport_allowance'] ?? 0)
            + (float) ($salary['other_allowances'] ?? 0);

        $payableDays = (float) ($facts['payable_days'] ?? 0);
        $payableHours = (float) ($facts['payable_hours'] ?? 0);

        $basic = 0.0;
        $dailyRate = 0.0;
        if ($method === 'daily') {
            $dailyRate = (float) ($salary['daily_rate'] ?? 0);
            $basic = $payableDays * $dailyRate;
        } elseif ($method === 'hourly') {
            $basic = $payableHours * (float) ($salary['hourly_rate'] ?? 0);
        } else {
            $basic = (float) ($salary['basic_salary'] ?? 0);
            $divisor = match ($policy['payroll_divisor_type'] ?? 'fixed30') {
                'calendar' => max(1, (int) ($facts['calendar_days'] ?? 30)),
                'working_days' => max(1, (int) ($facts['scheduled_working_days'] ?? (float) ($salary['working_days'] ?? 26))),
                'custom' => max(1, (float) ($policy['payroll_custom_divisor'] ?? 30)),
                default => 30,
            };
            $dailyRate = $basic / $divisor;
        }

        $overtimeRate = self::overtimeRate($salary, $policy);
        $overtimeAmount = (float) ($facts['overtime_hours'] ?? 0) * $overtimeRate;

        $earnings = [
            ['type' => 'basic', 'label' => 'Basic Salary', 'amount' => $roundAmount($basic)],
        ];
        if ($allowances > 0) {
            $earnings[] = ['type' => 'allowance', 'label' => 'Allowances', 'amount' => $roundAmount($allowances)];
        }
        if ($overtimeAmount > 0) {
            $earnings[] = ['type' => 'overtime', 'label' => 'Overtime', 'amount' => $roundAmount($overtimeAmount)];
        }

        $deductions = [];
        $unpaidLeaveDeduction = $dailyRate * (float) ($facts['unpaid_leave_days'] ?? 0);
        if ($unpaidLeaveDeduction > 0) {
            $deductions[] = ['type' => 'unpaid_leave', 'label' => 'Unpaid Leave', 'amount' => $roundAmount($unpaidLeaveDeduction), 'reason' => 'Approved unpaid leave'];
        }

        $absenceDeduction = 0.0;
        if (($policy['payroll_absence_policy'] ?? 'review') === 'deduct') {
            $absenceDeduction = $dailyRate * (float) ($facts['absence_days'] ?? 0);
            if ($absenceDeduction > 0) {
                $deductions[] = ['type' => 'absence', 'label' => 'Absence', 'amount' => $roundAmount($absenceDeduction), 'reason' => 'Unpaid absence'];
            }
        } else {
            if ((int) ($facts['absence_days'] ?? 0) > 0) {
                $facts['warnings'][] = 'Absence flagged for review: ' . $facts['absence_days'] . ' day(s)';
            }
        }

        $lateDeduction = 0.0;
        if (($policy['payroll_late_policy'] ?? 'warning') === 'per_minute') {
            $lateDeduction = (float) ($facts['late_minutes'] ?? 0) * (float) ($policy['payroll_late_per_minute'] ?? 0);
            if ($lateDeduction > 0) {
                $deductions[] = ['type' => 'late', 'label' => 'Late Arrival', 'amount' => $roundAmount($lateDeduction), 'reason' => round($facts['late_minutes'] ?? 0, 1) . ' late minutes'];
            }
        } elseif (($policy['payroll_late_policy'] ?? 'warning') === 'fixed' && (float) ($facts['late_minutes'] ?? 0) > 0) {
            $lateDeduction = (float) ($policy['payroll_late_per_minute'] ?? 0);
            if ($lateDeduction > 0) {
                $deductions[] = ['type' => 'late', 'label' => 'Late Arrival', 'amount' => $roundAmount($lateDeduction), 'reason' => 'Late arrival penalty'];
            }
        }

        $tax = (float) ($salary['tax_deduction'] ?? 0);
        if ($tax > 0) {
            $deductions[] = ['type' => 'tax', 'label' => 'Tax', 'amount' => $roundAmount($tax), 'reason' => 'Configured tax deduction'];
        }
        $other = (float) ($salary['other_deductions'] ?? 0);
        if ($other > 0) {
            $deductions[] = ['type' => 'other', 'label' => 'Other Deduction', 'amount' => $roundAmount($other), 'reason' => 'Configured recurring deduction'];
        }

        $gross = $basic + $allowances + $overtimeAmount;
        $totalDeductions = array_sum(array_column($deductions, 'amount'));

        return [
            'method' => $method,
            'basic_amount' => $roundAmount($basic),
            'allowance_amount' => $roundAmount($allowances),
            'overtime_amount' => $roundAmount($overtimeAmount),
            'gross_amount' => $roundAmount($gross),
            'deduction_amount' => $roundAmount($totalDeductions),
            'net_amount' => $roundAmount($gross - $totalDeductions),
            'payable_days' => $payableDays,
            'payable_hours' => $payableHours,
            'earnings' => $earnings,
            'deductions' => $deductions,
            'warnings' => (array) ($facts['warnings'] ?? []),
        ];
    }

    private static function overtimeRate(array $salary, array $policy): float
    {
        if ((float) ($salary['overtime_rate'] ?? 0) > 0) {
            return (float) $salary['overtime_rate'];
        }
        $multiplier = (float) ($salary['overtime_multiplier'] ?? $policy['payroll_overtime_multiplier'] ?? 1.5);
        $method = $salary['method'] ?? 'monthly';
        if ($method === 'hourly') {
            return (float) ($salary['hourly_rate'] ?? 0) * $multiplier;
        }
        if ($method === 'daily') {
            $workingHours = max(1, (float) ($salary['working_hours'] ?? 8));
            return ((float) ($salary['daily_rate'] ?? 0) / $workingHours) * $multiplier;
        }
        $workingDays = max(1, (float) ($salary['working_days'] ?? 26));
        $workingHours = max(1, (float) ($salary['working_hours'] ?? 8));
        return ((float) ($salary['basic_salary'] ?? 0) / ($workingDays * $workingHours)) * $multiplier;
    }

    public static function generatePeriod(int $periodId): array
    {
        $period = Database::fetch('SELECT * FROM payroll_periods WHERE id=?', [$periodId]);
        if (!$period) {
            throw new RuntimeException('Payroll period not found.');
        }
        if (in_array($period['status'], ['Locked', 'Finalized', 'Paid'], true)) {
            throw new RuntimeException('This payroll period is locked and cannot be regenerated.');
        }
        $policy = self::settings();
        $people = Database::fetchAll(
            'SELECT id, person_id, full_name, organization_id, department_id, category_id, schedule_id
             FROM people WHERE status="Active" AND organization_id=? ORDER BY full_name',
            [(int) $period['organization_id']]
        );

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $grossTotal = 0.0;
            $deductionTotal = 0.0;
            $netTotal = 0.0;
            $count = 0;
            foreach ($people as $person) {
                $salary = self::activeStructure((int) $person['id'], $period['period_end']);
                if (!$salary) {
                    continue;
                }
                $facts = self::periodFacts($person, $period['period_start'], $period['period_end'], $policy);
                $calc = self::calculate($salary, $facts, $policy);

                $existing = Database::fetch(
                    'SELECT id FROM payroll_items WHERE period_id=? AND person_id=?',
                    [$periodId, (int) $person['id']]
                );
                $values = [
                    'period_id' => $periodId,
                    'person_id' => (int) $person['id'],
                    'organization_id' => (int) $person['organization_id'],
                    'department_id' => $person['department_id'] ? (int) $person['department_id'] : null,
                    'salary_structure_id' => (int) $salary['id'],
                    'method' => $calc['method'],
                    'basic_amount' => $calc['basic_amount'],
                    'payable_days' => $calc['payable_days'],
                    'payable_hours' => $calc['payable_hours'],
                    'paid_leave_days' => $facts['paid_leave_days'],
                    'unpaid_leave_days' => $facts['unpaid_leave_days'],
                    'overtime_hours' => $facts['overtime_hours'],
                    'earnings_json' => json_encode($calc['earnings']),
                    'deductions_json' => json_encode($calc['deductions']),
                    'gross_amount' => $calc['gross_amount'],
                    'deduction_amount' => $calc['deduction_amount'],
                    'net_amount' => $calc['net_amount'],
                    'warnings_json' => json_encode($calc['warnings']),
                    'attendance_summary_json' => json_encode($facts),
                    'status' => 'Draft',
                    'remaining_amount' => $calc['net_amount'],
                ];
                if ($existing) {
                    $itemId = (int) $existing['id'];
                    $sets = [];
                    $params = [];
                    foreach ($values as $k => $v) {
                        $sets[] = "`$k`=?";
                        $params[] = $v;
                    }
                    $params[] = $itemId;
                    Database::execute('UPDATE payroll_items SET ' . implode(',', $sets) . ' WHERE id=?', $params);
                    Database::execute('DELETE FROM payroll_earnings WHERE payroll_item_id=?', [$itemId]);
                    Database::execute('DELETE FROM payroll_deductions WHERE payroll_item_id=?', [$itemId]);
                } else {
                    $cols = implode(',', array_map(static fn($k) => "`$k`", array_keys($values)));
                    $placeholders = rtrim(str_repeat('?,', count($values)), ',');
                    $itemId = Database::insert('INSERT INTO payroll_items (' . $cols . ') VALUES (' . $placeholders . ')', array_values($values));
                }

                foreach ($calc['earnings'] as $e) {
                    Database::execute(
                        'INSERT INTO payroll_earnings (payroll_item_id, earning_type, label, amount, source, created_by) VALUES (?,?,?,?,?,?)',
                        [$itemId, $e['type'], $e['label'], $e['amount'], 'auto', Auth::id()]
                    );
                }
                foreach ($calc['deductions'] as $d) {
                    Database::execute(
                        'INSERT INTO payroll_deductions (payroll_item_id, deduction_type, label, amount, reason, source, created_by) VALUES (?,?,?,?,?,?,?)',
                        [$itemId, $d['type'], $d['label'], $d['amount'], $d['reason'] ?? null, 'auto', Auth::id()]
                    );
                }

                $grossTotal += $calc['gross_amount'];
                $deductionTotal += $calc['deduction_amount'];
                $netTotal += $calc['net_amount'];
                $count++;
            }

            Database::execute(
                'UPDATE payroll_periods SET status="Open" WHERE id=?',
                [$periodId]
            );
            $pdo->commit();
            return [
                'period_id' => $periodId,
                'employees' => $count,
                'gross_total' => $grossTotal,
                'deduction_total' => $deductionTotal,
                'net_total' => $netTotal,
            ];
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function paymentsForItem(int $itemId): array
    {
        return Database::fetchAll(
            'SELECT * FROM salary_payments WHERE payroll_item_id=? ORDER BY payment_date DESC, id DESC',
            [$itemId]
        );
    }

    public static function applyPayment(int $itemId, array $d): int
    {
        $item = Database::fetch('SELECT * FROM payroll_items WHERE id=?', [$itemId]);
        if (!$item) {
            throw new RuntimeException('Payroll record not found.');
        }
        if (!in_array($item['status'], ['Draft', 'Under Review', 'Approved', 'Partially Paid', 'On Hold'], true)) {
            throw new RuntimeException('Payments are only allowed for approved or partially paid records.');
        }
        $amount = (float) ($d['amount'] ?? 0);
        if ($amount <= 0) {
            throw new RuntimeException('Enter a positive payment amount.');
        }
        $remaining = (float) $item['net_amount'] - (float) $item['paid_amount'];
        if ($amount > $remaining + 0.001) {
            throw new RuntimeException('Payment exceeds the remaining payable amount.');
        }
        $paymentDate = trim((string) ($d['payment_date'] ?? date('Y-m-d')));
        $method = in_array($d['method'] ?? '', ['cash', 'bank_transfer', 'online', 'cheque', 'other'], true)
            ? $d['method'] : 'bank_transfer';
        $txnRef = trim((string) ($d['transaction_ref'] ?? ''));
        $receiptNo = trim((string) ($d['receipt_no'] ?? ''));

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            if ($txnRef === '') {
                $txnRef = 'TXN-' . strtoupper(bin2hex(random_bytes(5)));
            }
            if ($receiptNo === '') {
                $receiptNo = 'RCP-' . strtoupper(bin2hex(random_bytes(5)));
            }
            $paymentId = Database::insert(
                'INSERT INTO salary_payments (payroll_item_id, person_id, organization_id, amount, payment_date, payment_method, transaction_ref, receipt_no, status, notes, created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                [
                    $itemId,
                    (int) $item['person_id'],
                    (int) $item['organization_id'],
                    $amount,
                    $paymentDate,
                    $method,
                    $txnRef,
                    $receiptNo,
                    'completed',
                    trim((string) ($d['notes'] ?? '')),
                    Auth::id(),
                ]
            );
            $paid = (float) $item['paid_amount'] + $amount;
            $newRemaining = max(0.0, (float) $item['net_amount'] - $paid);
            $status = $paid >= (float) $item['net_amount'] - 0.001 ? 'Paid' : 'Partially Paid';
            Database::execute(
                'UPDATE payroll_items SET paid_amount=?, remaining_amount=?, status=? WHERE id=?',
                [$paid, $newRemaining, $status, $itemId]
            );
            $pdo->commit();
            return $paymentId;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function reversePayment(int $paymentId, string $reason = ''): void
    {
        $payment = Database::fetch('SELECT * FROM salary_payments WHERE id=?', [$paymentId]);
        if (!$payment) {
            throw new RuntimeException('Payment not found.');
        }
        if ($payment['status'] === 'reversed') {
            throw new RuntimeException('Payment is already reversed.');
        }
        $item = Database::fetch('SELECT * FROM payroll_items WHERE id=?', [(int) $payment['payroll_item_id']]);
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            Database::execute('UPDATE salary_payments SET status="reversed" WHERE id=?', [$paymentId]);
            $paid = max(0.0, (float) $item['paid_amount'] - (float) $payment['amount']);
            $remaining = max(0.0, (float) $item['net_amount'] - $paid);
            $status = $paid <= 0 ? 'Approved' : ($paid >= (float) $item['net_amount'] - 0.001 ? 'Paid' : 'Partially Paid');
            Database::execute(
                'UPDATE payroll_items SET paid_amount=?, remaining_amount=?, status=? WHERE id=?',
                [$paid, $remaining, $status, (int) $item['id']]
            );
            Database::insert(
                'INSERT INTO payroll_audit_events (batch_id, actor_id, action, reason, before_json, after_json) VALUES (?,?,?,?,?,?)',
                [null, Auth::id(), 'payment_reversed', $reason, json_encode($payment), json_encode(['payment_id' => $paymentId])]
            );
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function recalculateLeaveBalances(int $personId, int $year): void
    {
        $types = Database::fetchAll('SELECT * FROM payroll_leave_types WHERE status="Active"');
        foreach ($types as $type) {
            $used = (float) (Database::fetch(
                'SELECT COALESCE(SUM(days),0) s FROM payroll_leave_requests WHERE person_id=? AND leave_type_id=? AND status="Approved" AND YEAR(start_date)=?',
                [$personId, (int) $type['id'], $year]
            )['s'] ?? 0);
            $pending = (float) (Database::fetch(
                'SELECT COALESCE(SUM(days),0) s FROM payroll_leave_requests WHERE person_id=? AND leave_type_id=? AND status="Pending" AND YEAR(start_date)=?',
                [$personId, (int) $type['id'], $year]
            )['s'] ?? 0);
            $carried = (float) (Database::fetch(
                'SELECT COALESCE(SUM(carried_forward),0) s FROM employee_leave_balances WHERE person_id=? AND leave_type_id=? AND year<?',
                [$personId, (int) $type['id'], $year]
            )['s'] ?? 0);
            $entitled = (float) $type['annual_allowance'];
            $balance = max(0.0, $entitled + $carried - $used);
            Database::execute(
                'INSERT INTO employee_leave_balances (person_id,leave_type_id,`year`,entitled_days,used_days,pending_days,carried_forward,balance)
                 VALUES (?,?,?,?,?,?,?,?)
                 ON DUPLICATE KEY UPDATE entitled_days=VALUES(entitled_days),used_days=VALUES(used_days),pending_days=VALUES(pending_days),carried_forward=VALUES(carried_forward),balance=VALUES(balance)',
                [$personId, (int) $type['id'], $year, $entitled, $used, $pending, $carried, $balance]
            );
        }
    }

    public static function regenerateOpenPeriodsForDates(int $organizationId, string $start, string $end): void
    {
        $periods = Database::fetchAll(
            'SELECT id FROM payroll_periods
             WHERE organization_id=? AND status NOT IN ("Locked","Finalized","Paid")
               AND period_end>=? AND period_start<=?',
            [$organizationId, $start, $end]
        );
        foreach ($periods as $period) {
            self::generatePeriod((int) $period['id']);
        }
    }

    public static function payslipNo(): string
    {
        $prefix = trim((string) setting('payroll_payslip_prefix', 'PSL'));
        $prefix = $prefix === '' ? 'PSL' : strtoupper($prefix);
        $id = (int) (Database::fetch('SELECT COALESCE(MAX(id),0) AS m FROM payslip_records')['m'] ?? 0) + 1;
        return $prefix . '-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    public static function generatePayslip(int $itemId): int
    {
        $item = Database::fetch(
            'SELECT pi.*, p.person_id AS employee_id, p.full_name, p.email, p.position_role,
                    d.name AS department_name, o.name AS organization_name
             FROM payroll_items pi
             JOIN people p ON p.id = pi.person_id
             LEFT JOIN departments d ON d.id = p.department_id
             LEFT JOIN organizations o ON o.id = pi.organization_id
             WHERE pi.id=?',
            [$itemId]
        );
        if (!$item) {
            throw new RuntimeException('Payroll record not found.');
        }
        $existing = Database::fetch('SELECT id FROM payslip_records WHERE payroll_item_id=?', [$itemId]);
        if ($existing) {
            return (int) $existing['id'];
        }
        $no = self::payslipNo();
        return Database::insert(
            'INSERT INTO payslip_records (person_id, payroll_item_id, payslip_no, generated_by, data_json)
             VALUES (?,?,?,?,?)',
            [
                (int) $item['person_id'],
                $itemId,
                $no,
                Auth::id(),
                json_encode($item),
            ]
        );
    }
}
