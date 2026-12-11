<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Services\AiTeammateService;
use RuntimeException;

final class AiTeammateController extends BaseController
{
    public function index(): void
    {
        $this->requireCapability('projects.view');
        $org = tenant_id() ?? 0;
        $projects = Database::fetchAll('SELECT id,name,status FROM projects WHERE organization_id=? AND archived=0 ORDER BY name', [$org]);
        $selected = (int) ($_GET['project_id'] ?? ($projects[0]['id'] ?? 0));
        $context = $selected ? AiTeammateService::projectContext($selected, Auth::id()) : null;
        $signals = AiTeammateService::operationalSignals(Auth::id());
        view('ai-teammates/index', compact('projects', 'selected', 'context', 'signals') + ['title' => 'AI Teammates', 'aiStatus' => AiTeammateService::status()]);
    }

    public function run(): void
    {
        $this->requireCapability('projects.view'); $payload = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        if (!\App\Core\Csrf::verify($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['_token'] ?? null))) $this->json(['success'=>false,'message'=>'CSRF token mismatch.'], 419);
        $operation = trim((string) ($payload['operation'] ?? '')); $projectId = (int) ($payload['project_id'] ?? 0);
        if ($operation === 'operations') $context = ['signals' => AiTeammateService::operationalSignals(Auth::id())];
        else { $context = AiTeammateService::projectContext($projectId, Auth::id()); if (!$context) $this->json(['success'=>false,'message'=>'Project context is not available to this user.'], 403); }
        try { $result = AiTeammateService::generate($operation, $context); $this->json(['success'=>true] + $result); } catch (RuntimeException $e) { $this->json(['success'=>false,'status'=>AiTeammateService::status(),'message'=>$e->getMessage()], 502); }
    }
}
