<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$status = \App\Services\AiTeammateService::status();
if (!array_key_exists('configured', $status) || !array_key_exists('provider', $status)) throw new RuntimeException('AI provider status is incomplete.');
$result = \App\Services\AiTeammateService::generate('brief', ['project' => ['name' => 'Test project']]);
if ($status['configured'] && !$result['ok']) throw new RuntimeException('Configured AI provider did not return a result.');
if (!$status['configured'] && $result['ok']) throw new RuntimeException('Unconfigured AI provider returned a fabricated success.');
echo 'AI teammate checks passed: '.($status['configured'] ? 'provider configured' : 'unavailable state enforced').'.'.PHP_EOL;
