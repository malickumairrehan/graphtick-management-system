<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use DateInterval;
use DatePeriod;
use DateTimeImmutable;

final class CapacityService
{
    public static function week(string $start, ?int $organizationId = null): array
    {
        $startDate = new DateTimeImmutable($start);
        $endDate = $startDate->modify('+6 days');
        $org = $organizationId ?? (tenant_id() ?? 0);
        $members = self::members($org);
        foreach ($members as &$member) {
            $member['weekly_capacity'] = (float) ($member['weekly_capacity'] ?? 40);
            $member['working_days'] = self::jsonList($member['working_days'] ?? null, self::scheduleDays($member['schedule_working_days'] ?? null, self::jsonList($member['org_working_days'] ?? null, [1,2,3,4,5])));
            $member['non_working_days'] = self::jsonList($member['non_working_days'] ?? null, []);
            $member['skill_tags'] = self::jsonList($member['skill_tags'] ?? null, []);
            $member['planned_hours'] = self::plannedHours((int) $member['id'], $startDate, $endDate);
            $member['leave_hours'] = self::leaveHours((int) $member['id'], $startDate, $endDate, $member['working_days'], $member['weekly_capacity']);
            $member['non_working_hours'] = self::nonWorkingHours($startDate, $member['working_days'], $member['non_working_days'], $member['weekly_capacity']);
            $member['available_hours'] = max(0, round($member['weekly_capacity'] - $member['leave_hours'] - $member['non_working_hours'], 2));
            $member['utilization'] = $member['available_hours'] > 0 ? round(($member['planned_hours'] / $member['available_hours']) * 100, 1) : ($member['planned_hours'] > 0 ? 100 : 0);
            $member['overloaded'] = $member['planned_hours'] > $member['available_hours'];
        }
        unset($member);
        $daily = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $startDate->modify("+{$i} days");
            $planned = (float) (Database::fetch('SELECT COALESCE(SUM(estimated_hours),0) value FROM tasks WHERE organization_id=? AND assignee_id IS NOT NULL AND status<>"Complete" AND due_date=?', [$org, $date->format('Y-m-d')])['value'] ?? 0);
            $dailyCapacity = 0.0;
            foreach ($members as $member) { $dailyHours = count($member['working_days']) ? $member['weekly_capacity'] / count($member['working_days']) : 0; if (in_array((int) $date->format('N'), $member['working_days'], true) && !in_array($date->format('Y-m-d'), $member['non_working_days'], true)) $dailyCapacity += $dailyHours; }
            $daily[] = ['date' => $date->format('Y-m-d'), 'label' => $date->format('D'), 'planned' => round($planned, 2), 'capacity' => round($dailyCapacity, 2)];
        }
        return ['start' => $startDate->format('Y-m-d'), 'end' => $endDate->format('Y-m-d'), 'members' => $members, 'daily' => $daily, 'total_planned' => round(array_sum(array_column($members, 'planned_hours')), 2), 'total_capacity' => round(array_sum(array_column($members, 'available_hours')), 2)];
    }

    public static function save(int $organizationId, int $userId, float $weekly, array $workingDays, array $nonWorkingDays, array $skills, int $actor): void
    {
        $workingDays = array_values(array_unique(array_filter(array_map('intval', $workingDays), static fn($d) => $d >= 1 && $d <= 7)));
        sort($workingDays);
        Database::execute('INSERT INTO team_capacities (organization_id,user_id,weekly_capacity,working_days,non_working_days,skill_tags,created_by,updated_by) VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE weekly_capacity=VALUES(weekly_capacity),working_days=VALUES(working_days),non_working_days=VALUES(non_working_days),skill_tags=VALUES(skill_tags),updated_by=VALUES(updated_by)', [$organizationId, $userId, max(0, $weekly), json_encode($workingDays), json_encode(array_values($nonWorkingDays)), json_encode(array_values($skills)), $actor, $actor]);
    }

    public static function suggestions(int $taskId, string $start, ?int $organizationId = null): array
    {
        $task = Database::fetch('SELECT * FROM tasks WHERE id=?', [$taskId]);
        if (!$task) return [];
        $week = self::week($start, $organizationId);
        $need = (float) ($task['estimated_hours'] ?? 0);
        $taskTags = self::tags($task['tags'] ?? '');
        $result = [];
        foreach ($week['members'] as $member) {
            if ((int) $member['id'] === (int) $task['assignee_id'] || $member['overloaded'] || $member['available_hours'] < $need) continue;
            if ($task['department_id'] && $member['department_id'] && (int) $task['department_id'] !== (int) $member['department_id']) continue;
            if ($taskTags && $member['skill_tags'] && !array_intersect($taskTags, $member['skill_tags'])) continue;
            $member['remaining_hours'] = round($member['available_hours'] - $member['planned_hours'], 2);
            $result[] = $member;
        }
        usort($result, static fn($a, $b) => $b['remaining_hours'] <=> $a['remaining_hours']);
        return $result;
    }

    private static function members(int $org): array
    {
        $members = Database::fetchAll('SELECT u.id,u.full_name,u.photo,COALESCE(p.department_id,MIN(ud.department_id)) department_id,d.name department_name,p.schedule_id,p.category_id,s.days_available schedule_working_days,o.working_days org_working_days,tc.weekly_capacity,tc.working_days,tc.non_working_days,tc.skill_tags FROM users u LEFT JOIN people p ON p.user_id=u.id AND p.status="Active" LEFT JOIN user_departments ud ON ud.user_id=u.id LEFT JOIN departments d ON d.id=COALESCE(p.department_id,ud.department_id) LEFT JOIN attendance_schedules s ON s.id=p.schedule_id LEFT JOIN organizations o ON o.id=u.organization_id LEFT JOIN team_capacities tc ON tc.user_id=u.id AND tc.organization_id=? WHERE u.status="Active" AND (u.organization_id=? OR u.organization_id IS NULL) GROUP BY u.id,u.full_name,u.photo,p.department_id,d.name,p.schedule_id,p.category_id,s.days_available,o.working_days,tc.weekly_capacity,tc.working_days,tc.non_working_days,tc.skill_tags ORDER BY u.full_name', [$org, $org]);
        foreach ($members as &$member) {
            if (!$member['schedule_working_days'] && $member['department_id']) {
                $schedule = Database::fetch('SELECT s.days_available FROM attendance_schedules s JOIN schedule_departments sd ON sd.schedule_id=s.id WHERE sd.department_id=? AND s.status="Active" ORDER BY s.id DESC LIMIT 1', [(int) $member['department_id']]);
                $member['schedule_working_days'] = $schedule['days_available'] ?? null;
            }
            if (!$member['schedule_working_days'] && $member['category_id']) {
                $schedule = Database::fetch('SELECT s.days_available FROM attendance_schedules s JOIN schedule_categories sc ON sc.schedule_id=s.id WHERE sc.category_id=? AND s.status="Active" ORDER BY s.id DESC LIMIT 1', [(int) $member['category_id']]);
                $member['schedule_working_days'] = $schedule['days_available'] ?? null;
            }
        }
        unset($member);
        return $members;
    }

    private static function plannedHours(int $userId, DateTimeImmutable $start, DateTimeImmutable $end): float
    {
        return (float) (Database::fetch('SELECT COALESCE(SUM(estimated_hours),0) value FROM tasks WHERE assignee_id=? AND status<>"Complete" AND due_date BETWEEN ? AND ?', [$userId, $start->format('Y-m-d'), $end->format('Y-m-d')])['value'] ?? 0);
    }

    private static function leaveHours(int $userId, DateTimeImmutable $start, DateTimeImmutable $end, array $workingDays, float $weekly): float
    {
        $person = Database::fetch('SELECT id FROM people WHERE user_id=? AND status="Active" LIMIT 1', [$userId]);
        if (!$person) return 0;
        $rows = Database::fetchAll('SELECT start_date,end_date FROM payroll_leave_requests WHERE person_id=? AND status="Approved" AND start_date<=? AND end_date>=?', [$person['id'], $end->format('Y-m-d'), $start->format('Y-m-d')]);
        $days = 0;
        foreach ($rows as $row) {
            $from = new DateTimeImmutable(max($row['start_date'], $start->format('Y-m-d'))); $to = new DateTimeImmutable(min($row['end_date'], $end->format('Y-m-d')));
            for ($d = $from; $d <= $to; $d = $d->modify('+1 day')) if (in_array((int) $d->format('N'), $workingDays, true)) $days++;
        }
        return count($workingDays) ? round($days * ($weekly / count($workingDays)), 2) : 0;
    }

    private static function nonWorkingHours(DateTimeImmutable $start, array $workingDays, array $dates, float $weekly): float
    {
        $daily = count($workingDays) ? $weekly / count($workingDays) : 0; $hours = 0;
        foreach ($dates as $date) if ((new DateTimeImmutable((string) $date))->format('Y-m-d') >= $start->format('Y-m-d') && (new DateTimeImmutable((string) $date))->format('Y-m-d') <= $start->modify('+6 days')->format('Y-m-d')) $hours += $daily;
        return round($hours, 2);
    }

    private static function jsonList($value, array $fallback): array { $decoded = is_string($value) ? json_decode($value, true) : $value; return is_array($decoded) ? $decoded : $fallback; }
    private static function scheduleDays($value, array $fallback): array { $days = self::jsonList($value, []); if (!$days) return $fallback; $map = ['monday'=>1,'tuesday'=>2,'wednesday'=>3,'thursday'=>4,'friday'=>5,'saturday'=>6,'sunday'=>7]; return array_values(array_filter(array_map(static fn($day) => $map[strtolower((string) $day)] ?? (int) $day, $days), static fn($day) => $day >= 1 && $day <= 7)); }
    private static function tags(string $value): array { return array_values(array_filter(array_map(static fn($v) => strtolower(trim($v)), preg_split('/[,\s]+/', $value) ?: []))); }
}
