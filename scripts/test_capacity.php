<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$report = \App\Services\CapacityService::week(date('Y-m-d'));
if (count($report['daily']) !== 7) throw new RuntimeException('Expected seven daily workload points.');
if ($report['total_capacity'] < 0 || $report['total_planned'] < 0) throw new RuntimeException('Capacity totals cannot be negative.');
echo 'Capacity checks passed: '.count($report['members']).' member(s), '.$report['total_planned'].' planned hour(s), '.$report['total_capacity'].' available hour(s).'.PHP_EOL;
