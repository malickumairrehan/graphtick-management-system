<?php
declare(strict_types=1);

// Run from cron every minute (or a process supervisor): php scripts/run_notification_jobs.php
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\NotificationService;

try {
    $result = NotificationService::run();
    echo json_encode(['ok' => true, 'at' => date('c')] + $result, JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, json_encode(['ok' => false, 'error' => $e->getMessage()]) . PHP_EOL);
    exit(1);
}
