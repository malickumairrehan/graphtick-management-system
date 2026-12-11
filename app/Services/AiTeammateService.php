<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use DateTimeImmutable;
use RuntimeException;

final class AiTeammateService
{
    public static function status(): array
    {
        $provider = strtolower(trim((string) env('AI_PROVIDER', '')));
        $key = trim((string) (env('OLLAMA_API_KEY', '') ?: env('AI_API_KEY', '')));
        $model = $provider === 'ollama_cloud' ? (string) env('OLLAMA_MODEL', 'glm-5.3-flash') : (string) env('AI_MODEL', 'gpt-4o-mini');
        return ['configured' => $provider !== '' && $provider !== 'none' && $key !== '', 'provider' => $provider ?: 'Not configured', 'model' => $model];
    }

    public static function generate(string $operation, array $context): array
    {
        $status = self::status();
        if (!$status['configured']) return ['ok' => false, 'status' => $status, 'message' => 'AI provider is not configured. Add AI_PROVIDER and OLLAMA_API_KEY on the server to enable this teammate.'];
        $prompts = [
            'operations' => ['Operations Coordinator', 'Analyze deadlines, scheduling conflicts, overdue work, milestones, and workload. Summarize operational risks and give reassignment recommendations. Do not make changes.', 'risk summary'],
            'brief' => ['Creative Producer', 'Draft a concise creative project brief with objective, audience, deliverables, assumptions, risks, and suggested milestones. This is a draft only.', 'project brief'],
            'breakdown' => ['Creative Producer', 'Break this project into proposed tasks and subtasks. Include title, description, estimated hours, suggested status, priority, and assignment rationale. Do not create tasks.', 'task breakdown'],
            'discussion' => ['Creative Producer', 'Summarize the authorized project discussions and updates into decisions, open questions, risks, and next actions. Do not publish anything.', 'discussion summary'],
            'update' => ['Creative Producer', 'Draft a client-facing project update with title, status recommendation, progress summary, risks, and next steps. This is a draft and must not be published automatically.', 'project update draft'],
        ];
        if (!isset($prompts[$operation])) throw new RuntimeException('Unsupported AI teammate operation.');
        [$role, $instruction, $label] = $prompts[$operation];
        $result = self::request($role, $instruction, $context);
        return ['ok' => true, 'status' => $status, 'label' => $label, 'content' => $result];
    }

    public static function projectContext(int $projectId, int $userId): ?array
    {
        $org = tenant_id() ?? 0;
        $project = Database::fetch('SELECT p.*,c.name client_name,d.name department_name,u.full_name owner_name FROM projects p LEFT JOIN clients c ON c.id=p.client_id LEFT JOIN departments d ON d.id=p.department_id LEFT JOIN users u ON u.id=p.owner_id WHERE p.id=? AND p.organization_id=?', [$projectId, $org]);
        if (!$project || !self::canReadProject($project, $userId)) return null;
        $tasks = Database::fetchAll('SELECT t.id,t.name,t.status,t.priority,t.due_date,t.start_date,t.estimated_hours,t.assignee_id,u.full_name assignee_name FROM tasks t LEFT JOIN users u ON u.id=t.assignee_id WHERE t.project_id=? AND (t.visibility<>"Private" OR t.assignee_id=? OR t.created_by=? OR t.id IN (SELECT task_id FROM task_collaborators WHERE user_id=?)) ORDER BY t.due_date IS NULL,t.due_date', [$projectId, $userId, $userId, $userId]);
        $milestones = Database::fetchAll('SELECT name,due_date,status FROM milestones WHERE project_id=? ORDER BY due_date IS NULL,due_date', [$projectId]);
        $updates = Database::fetchAll('SELECT title,body,status,created_at FROM client_project_updates WHERE project_id=? AND (visible_to_client=1 OR created_by=?) ORDER BY created_at DESC LIMIT 10', [$projectId, $userId]);
        $messages = Database::fetchAll('SELECT m.body,m.created_at,u.full_name FROM client_portal_messages m JOIN users u ON u.id=m.user_id WHERE m.project_id=? ORDER BY m.created_at DESC LIMIT 30', [$projectId]);
        return ['project' => $project, 'tasks' => $tasks, 'milestones' => $milestones, 'updates' => $updates, 'messages' => $messages, 'generated_at' => date('c')];
    }

    public static function operationalSignals(int $userId): array
    {
        $org = tenant_id() ?? 0; $today = new DateTimeImmutable('today');
        $where = 'p.organization_id=? AND p.archived=0'; $params = [$org];
        if (!Auth::can('projects.manage') && !in_array(Auth::role(), ['super-administrator','developer'], true)) { $where .= ' AND (p.owner_id=? OR p.id IN (SELECT project_id FROM project_members WHERE user_id=?))'; array_push($params, $userId, $userId); }
        $projects = Database::fetchAll("SELECT p.id,p.name,p.start_date,p.due_date,p.status FROM projects p WHERE {$where}", $params);
        $taskWhere = 'p.organization_id=? AND t.status<>"Complete" AND t.due_date IS NOT NULL AND t.due_date<=DATE_ADD(CURDATE(),INTERVAL 14 DAY)'; $taskParams = [$org];
        if (!Auth::can('projects.manage') && !in_array(Auth::role(), ['super-administrator','developer'], true)) { $taskWhere .= ' AND (p.owner_id=? OR p.id IN (SELECT project_id FROM project_members WHERE user_id=?))'; array_push($taskParams, $userId, $userId); }
        $tasks = Database::fetchAll("SELECT t.id,t.name,t.due_date,t.status,t.assignee_id,p.name project_name FROM tasks t JOIN projects p ON p.id=t.project_id WHERE {$taskWhere}", $taskParams);
        $overdue = array_values(array_filter($tasks, static fn($t) => $t['due_date'] < date('Y-m-d')));
        $conflicts = [];
        for ($i=0; $i<count($projects); $i++) for ($j=$i+1; $j<count($projects); $j++) if ($projects[$i]['start_date'] && $projects[$j]['start_date'] && $projects[$i]['due_date'] && $projects[$j]['due_date'] && $projects[$i]['start_date'] <= $projects[$j]['due_date'] && $projects[$j]['start_date'] <= $projects[$i]['due_date']) $conflicts[] = $projects[$i]['name'].' and '.$projects[$j]['name'].' overlap';
        $capacity = CapacityService::week(date('Y-m-d'));
        $overloaded = array_values(array_filter($capacity['members'], static fn($m) => $m['overloaded']));
        $milestoneWhere = 'p.organization_id=? AND m.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 14 DAY)'; $milestoneParams = [$org];
        if (!Auth::can('projects.manage') && !in_array(Auth::role(), ['super-administrator','developer'], true)) { $milestoneWhere .= ' AND (p.owner_id=? OR p.id IN (SELECT project_id FROM project_members WHERE user_id=?))'; array_push($milestoneParams, $userId, $userId); }
        return ['overdue' => $overdue, 'conflicts' => $conflicts, 'overloaded' => $overloaded, 'milestones' => Database::fetchAll("SELECT m.name,m.due_date,p.name project_name FROM milestones m JOIN projects p ON p.id=m.project_id WHERE {$milestoneWhere} ORDER BY m.due_date", $milestoneParams)];
    }

    private static function canReadProject(array $project, int $userId): bool
    {
        if (in_array(Auth::role(), ['super-administrator','developer'], true) || Auth::can('projects.manage')) return true;
        if ((int) $project['owner_id'] === $userId) return true;
        if (Database::fetch('SELECT 1 FROM project_members WHERE project_id=? AND user_id=?', [$project['id'], $userId])) return true;
        return $project['visibility'] !== 'Private';
    }

    private static function request(string $role, string $instruction, array $context): string
    {
        $provider = strtolower(trim((string) env('AI_PROVIDER', '')));
        if (!in_array($provider, ['openai', 'openai_compatible', 'ollama', 'ollama_cloud'], true)) throw new RuntimeException('Unsupported AI provider: '.$provider);
        $url = rtrim((string) env('AI_BASE_URL', 'https://api.openai.com/v1'), '/').'/chat/completions';
        $key = trim((string) (env('OLLAMA_API_KEY', '') ?: env('AI_API_KEY', '')));
        $model = $provider === 'ollama_cloud' ? (string) env('OLLAMA_MODEL', 'glm-5.3-flash') : (string) env('AI_MODEL', 'gpt-4o-mini');
        $payload = json_encode(['model' => $model, 'temperature' => 0.2, 'messages' => [['role'=>'system','content'=>'You are the '.$role.' for GraphTick. Follow authorization boundaries. Never claim an action was completed. Return clear operational text.'], ['role'=>'user','content'=>$instruction."\n\nAUTHORIZED CONTEXT:\n".json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)]]]);
        $curlOptions = [CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>30,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$key],CURLOPT_POSTFIELDS=>$payload];
        $caBundle = trim((string) env('OLLAMA_CA_BUNDLE', ''));
        if ($caBundle !== '' && is_file($caBundle)) $curlOptions[CURLOPT_CAINFO] = $caBundle;
        $ch = curl_init($url); curl_setopt_array($ch, $curlOptions);
        $raw = curl_exec($ch); $error = curl_error($ch); $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        if ($raw === false || $code < 200 || $code >= 300) {
            if ($code === 401 || $code === 403) throw new RuntimeException('Ollama Cloud authentication failed. Check the OLLAMA_API_KEY in the server .env file.');
            if ($code === 402) throw new RuntimeException('Ollama Cloud requires available usage credits or an eligible plan. Review your Ollama usage or switch to a local model.');
            throw new RuntimeException('AI provider request failed'.($error ? ': '.$error : ' (HTTP '.$code.')'));
        }
        $json = json_decode($raw, true); $content = $json['choices'][0]['message']['content'] ?? null;
        if (!is_string($content) || trim($content) === '') throw new RuntimeException('AI provider returned no content.');
        return trim($content);
    }
}
