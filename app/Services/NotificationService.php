<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;

final class NotificationService
{
    public static function create(?int $userId, string $category, string $type, string $title, string $message, ?string $url = null, ?string $eventKey = null, ?string $entityType = null, ?int $entityId = null, ?string $scheduledFor = null): int
    {
        $eventKey ??= hash('sha256', implode('|', [$userId ?? 0, $category, $title, $message, $entityType ?? '', $entityId ?? 0, $scheduledFor ?? '']));
        $existing = Database::fetch('SELECT id FROM notifications WHERE event_key <=> ? AND user_id <=> ?', [$eventKey, $userId]);
        if ($existing) return (int) $existing['id'];
        $id = Database::insert('INSERT INTO notifications (user_id,type,category,title,message,url,entity_type,entity_id,event_key,scheduled_for) VALUES (?,?,?,?,?,?,?,?,?,?)', [$userId, $type, $category, $title, $message, $url, $entityType, $entityId, $eventKey, $scheduledFor]);
        foreach (['in_app', 'browser', 'email'] as $channel) {
            $enabled = self::enabled($userId, $category, $channel);
            $status = $enabled ? 'pending' : 'skipped';
            if ($channel === 'in_app' && $enabled && (!$scheduledFor || strtotime($scheduledFor) <= time())) $status = 'delivered';
            Database::execute('INSERT IGNORE INTO notification_deliveries (notification_id,channel,status,sent_at,delivered_at) VALUES (?,?,?,?,?)', [$id, $channel, $status, $status === 'delivered' ? date('Y-m-d H:i:s') : null, $status === 'delivered' ? date('Y-m-d H:i:s') : null]);
        }
        return $id;
    }

    public static function enabled(?int $userId, string $category, string $channel): bool
    {
        if ($channel === 'email' && (string) setting('notification_email_enabled', '0') !== '1') return false;
        if (!$userId) return $channel === 'in_app';
        $row = Database::fetch('SELECT in_app,browser,email FROM user_notification_preferences WHERE user_id=? AND category=?', [$userId, $category])
            ?: Database::fetch('SELECT in_app,browser,email FROM user_notification_preferences WHERE user_id=? AND category="*"', [$userId]);
        return $row ? (bool) ($row[$channel] ?? 0) : ($channel === 'in_app' || $channel === 'browser');
    }

    public static function acknowledgeBrowser(int $notificationId, int $userId): bool
    {
        $ok = Database::fetch('SELECT n.id FROM notifications n JOIN notification_deliveries d ON d.notification_id=n.id WHERE n.id=? AND n.user_id=? AND d.channel="browser"', [$notificationId, $userId]);
        if (!$ok) return false;
        Database::execute('UPDATE notification_deliveries SET status="delivered",attempts=attempts+1,sent_at=COALESCE(sent_at,NOW()),delivered_at=NOW(),last_error=NULL WHERE notification_id=? AND channel="browser"', [$notificationId]);
        return true;
    }

    public static function run(): array
    {
        $result = ['reminders' => 0, 'email_submitted' => 0, 'email_failed' => 0];
        $result['reminders'] = self::createDueReminders();
        $rows = Database::fetchAll('SELECT n.id,n.user_id,n.title,n.message FROM notifications n JOIN notification_deliveries d ON d.notification_id=n.id WHERE d.channel="email" AND d.status="pending" AND (n.scheduled_for IS NULL OR n.scheduled_for<=NOW()) LIMIT 200');
        foreach ($rows as $row) {
            $user = Database::fetch('SELECT email FROM users WHERE id=? AND status="Active"', [$row['user_id']]);
            if (!$user || !filter_var($user['email'] ?? '', FILTER_VALIDATE_EMAIL)) { self::delivery((int) $row['id'], 'email', 'skipped', 'No valid email address.'); continue; }
            $subject = 'GraphTick: '.$row['title']; $headers = 'From: '.(string) setting('notification_email_from', 'noreply@localhost');
            $ok = (bool) @mail($user['email'], $subject, $row['message'], $headers);
            self::delivery((int) $row['id'], 'email', $ok ? 'submitted' : 'failed', $ok ? null : 'mail() rejected the message.');
            $result[$ok ? 'email_submitted' : 'email_failed']++;
        }
        return $result;
    }

    private static function delivery(int $id, string $channel, string $status, ?string $error): void
    {
        Database::execute('UPDATE notification_deliveries SET status=?,attempts=attempts+1,last_error=?,sent_at=IF(?="submitted",NOW(),sent_at) WHERE notification_id=? AND channel=?', [$status, $error, $status, $id, $channel]);
    }

    private static function createDueReminders(): int
    {
        $count = 0; $tasks = Database::fetchAll('SELECT t.id,t.organization_id,t.name,t.assignee_id,t.due_date,t.due_time,t.reminder_at FROM tasks t WHERE t.assignee_id IS NOT NULL AND ((t.reminder_at IS NOT NULL AND t.reminder_at<=NOW()) OR (t.due_date IS NOT NULL AND t.status<>"Complete" AND t.due_date IN (CURDATE(),DATE_ADD(CURDATE(),INTERVAL 1 DAY))))');
        foreach ($tasks as $task) {
            $when = $task['reminder_at'] ?: ($task['due_date'] === date('Y-m-d') ? 'due' : 'approaching');
            $key = 'task-reminder|'.$task['id'].'|'.$when.'|'.date('Y-m-d');
            $title = $when === 'due' ? 'Task due today' : ($when === 'approaching' ? 'Task due tomorrow' : 'Task reminder');
            self::create((int) $task['assignee_id'], 'reminder', 'warning', $title, $task['name'], 'my-tasks?task='.$task['id'], $key, 'task', (int) $task['id']); $count++;
        }
        $overdue = Database::fetchAll('SELECT t.id,t.name,t.assignee_id FROM tasks t WHERE t.assignee_id IS NOT NULL AND t.status<>"Complete" AND t.due_date<CURDATE()');
        foreach ($overdue as $task) { self::create((int) $task['assignee_id'], 'overdue', 'danger', 'Task overdue', $task['name'], 'my-tasks?task='.$task['id'], 'task-overdue|'.$task['id'].'|'.date('Y-m-d'), 'task', (int) $task['id']); $count++; }
        return $count;
    }
}
