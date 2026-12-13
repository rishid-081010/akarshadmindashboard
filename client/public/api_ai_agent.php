<?php
// Hostinger Server-Side AI Agent Gateway (Orchestrated Architecture)
// Powered by Antigravity OS Capability Engine for A-Squared Real Estate

@ini_set('display_errors', '0');
@set_time_limit(90);
ob_start();

$responseEmitted = false;
$emitJson = function (array $data, int $statusCode = 200) use (&$responseEmitted): void {
    $responseEmitted = true;
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
        http_response_code($statusCode);
    }
    $json = json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        if (!headers_sent()) {
            http_response_code(500);
        }
        $json = '{"success":false,"error":"JSON serialization failed","message":"Unable to serialize agent response."}';
    }
    echo $json;
};

register_shutdown_function(function () use (&$responseEmitted, $emitJson): void {
    if ($responseEmitted) {
        return;
    }
    $err = error_get_last();
    $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR];
    if ($err && in_array($err['type'] ?? 0, $fatalTypes, true)) {
        error_log('api_ai_agent fatal error: ' . ($err['message'] ?? 'unknown') . ' in ' . ($err['file'] ?? '') . ':' . ($err['line'] ?? 0));
        $emitJson([
            'success' => false,
            'error' => 'Internal server error during AI execution.',
            'message' => 'AI Orchestrator encountered an unexpected server error.'
        ], 500);
        return;
    }
    $emitJson([
        'success' => false,
        'error' => 'Empty response guard triggered.',
        'message' => 'AI Orchestrator exited without producing a JSON payload.'
    ], 500);
});

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-OpenAI-Key');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    $responseEmitted = true;
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    http_response_code(200);
    exit;
}

// 1. Support Reconnection / Status Retrieval (Acceptance Test 6)
if ($_SERVER['REQUEST_METHOD'] === 'GET' || isset($_GET['action'])) {
    $action = $_GET['action'] ?? 'status';
    $execId = $_GET['id'] ?? ($_GET['execution_id'] ?? null);
    
    if ($action === 'status' && !empty($execId)) {
        // Sanitize ID
        $cleanId = preg_replace('/[^a-zA-Z0-9_-]/', '', $execId);
        $file = __DIR__ . "/ai_agent/storage/executions/{$cleanId}.json";
        if (file_exists($file)) {
            $responseEmitted = true;
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            echo file_get_contents($file);
            exit;
        } else {
            $emitJson(['success' => false, 'error' => "Execution {$cleanId} not found."], 404);
            exit;
        }
    }
}

if (!function_exists('asq_ensure_ai_class')) {
    function asq_ensure_ai_class(string $className, string $filePath): void {
        if (class_exists($className, false)) {
            return;
        }
        $realPath = @realpath($filePath) ?: $filePath;
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($realPath, false);
            if ($realPath !== $filePath) {
                @opcache_invalidate($filePath, false);
            }
        }
        clearstatcache(true, $realPath);
        if (is_file($realPath)) {
            require_once $realPath;
        }
        if (!class_exists($className, false)) {
            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($filePath, true);
                if ($realPath !== $filePath) {
                    @opcache_invalidate($realPath, true);
                }
            }
            clearstatcache(true, $realPath);
            if (is_file($realPath)) {
                require $realPath;
            }
        }
        if (!class_exists($className, false)) {
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }
            clearstatcache(true, $realPath);
            if (is_file($realPath)) {
                require $realPath;
            }
        }
        if (!class_exists($className, false) && is_file($realPath)) {
            $rawCode = @file_get_contents($realPath);
            if (is_string($rawCode) && strpos($rawCode, "class {$className}") !== false) {
                $dirLiteral = var_export(dirname($realPath), true);
                $fileLiteral = var_export($realPath, true);
                if (function_exists('token_get_all')) {
                    $tokens = @token_get_all($rawCode);
                    if (is_array($tokens)) {
                        $rebuilt = '';
                        foreach ($tokens as $tok) {
                            if (is_array($tok)) {
                                if ($tok[0] === T_DIR) {
                                    $rebuilt .= $dirLiteral;
                                } elseif ($tok[0] === T_FILE) {
                                    $rebuilt .= $fileLiteral;
                                } else {
                                    $rebuilt .= $tok[1];
                                }
                            } else {
                                $rebuilt .= $tok;
                            }
                        }
                        $rawCode = $rebuilt;
                    }
                } else {
                    $rawCode = str_replace(['__DIR__', '__FILE__'], [$dirLiteral, $fileLiteral], $rawCode);
                }
                eval('?>' . $rawCode);
            }
        }
        if (!class_exists($className, false)) {
            throw new \RuntimeException("Required AI class '{$className}' could not be loaded from {$realPath}.");
        }
    }
}

if (!function_exists('asq_register_ai_autoloader')) {
    function asq_register_ai_autoloader(string $aiAgentDir): void {
        static $registeredDirs = [];
        $normDir = @realpath($aiAgentDir) ?: rtrim($aiAgentDir, '/\\');
        if (isset($registeredDirs[$normDir])) {
            return;
        }
        $registeredDirs[$normDir] = true;
        $classMap = [
            'DomainRegistry' => $normDir . DIRECTORY_SEPARATOR . 'DomainRegistry.php',
            'ToolRegistry' => $normDir . DIRECTORY_SEPARATOR . 'ToolRegistry.php',
            'PlanValidator' => $normDir . DIRECTORY_SEPARATOR . 'PlanValidator.php',
            'SqlGuard' => $normDir . DIRECTORY_SEPARATOR . 'SqlGuard.php',
            'GuideRegistry' => $normDir . DIRECTORY_SEPARATOR . 'GuideRegistry.php',
            'ExecutionEngine' => $normDir . DIRECTORY_SEPARATOR . 'ExecutionEngine.php',
            'Orchestrator' => $normDir . DIRECTORY_SEPARATOR . 'Orchestrator.php',
            'ChatRepository' => $normDir . DIRECTORY_SEPARATOR . 'ChatRepository.php',
        ];
        spl_autoload_register(static function (string $className) use ($classMap): void {
            if (!isset($classMap[$className]) || class_exists($className, false)) {
                return;
            }
            $file = $classMap[$className];
            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($file, true);
            }
            clearstatcache(true, $file);
            if (is_file($file)) {
                require $file;
            }
            if (!class_exists($className, false)) {
                asq_ensure_ai_class($className, $file);
            }
        }, true, true);
    }
}

$rawInput = file_get_contents('php://input');
$payload = json_decode($rawInput, true) ?: [];

$messages = $payload['messages'] ?? [];
$context = $payload['context'] ?? [];

// API Key extraction hierarchy:
// 1. Explicit Groq or OpenAI key from request payload / header
// 2. Server environment variable
// 3. Fallback configured key inside Orchestrator
$groqKey = $payload['groq_key'] 
    ?? ($_SERVER['HTTP_X_GROQ_KEY'] ?? null)
    ?: (getenv('GROQ_API_KEY') ?: null);

$openAiKey = $payload['openai_key'] 
    ?? ($_SERVER['HTTP_X_OPENAI_KEY'] ?? null)
    ?: (getenv('OPENAI_API_KEY') ?: null);

$apiKey = $groqKey ?: $openAiKey;
$customModel = $payload['model'] ?? null;

try {
    asq_register_ai_autoloader(__DIR__ . '/ai_agent');
    asq_ensure_ai_class('DomainRegistry', __DIR__ . '/ai_agent/DomainRegistry.php');
    asq_ensure_ai_class('ToolRegistry', __DIR__ . '/ai_agent/ToolRegistry.php');
    asq_ensure_ai_class('PlanValidator', __DIR__ . '/ai_agent/PlanValidator.php');
    asq_ensure_ai_class('SqlGuard', __DIR__ . '/ai_agent/SqlGuard.php');
    asq_ensure_ai_class('GuideRegistry', __DIR__ . '/ai_agent/GuideRegistry.php');
    asq_ensure_ai_class('ExecutionEngine', __DIR__ . '/ai_agent/ExecutionEngine.php');
    asq_ensure_ai_class('Orchestrator', __DIR__ . '/ai_agent/Orchestrator.php');
    asq_ensure_ai_class('ChatRepository', __DIR__ . '/ai_agent/ChatRepository.php');

    $orchestrator = new Orchestrator($apiKey, $customModel);
    $result = $orchestrator->processRequest($messages, $context);

    // Optional server-side durable persistence of conversation + user/assistant turn
    $shouldPersist = !empty($payload['persist']);
    if ($shouldPersist && !empty($result['success']) && !empty($result['message'])) {
        try {
            $repo = new ChatRepository();
            $userCtx = $repo->resolveUserContext([
                'user_id' => $payload['user_id'] ?? ($context['user_id'] ?? null),
                'user_email' => $payload['user_email'] ?? ($context['user_email'] ?? null),
                'user_name' => $payload['user_name'] ?? ($context['user_name'] ?? '')
            ]);

            if ($userCtx) {
                $latestUserContent = '';
                for ($i = count($messages) - 1; $i >= 0; $i--) {
                    if (($messages[$i]['role'] ?? '') === 'user' && trim((string)($messages[$i]['content'] ?? '')) !== '') {
                        $latestUserContent = (string)$messages[$i]['content'];
                        break;
                    }
                }

                $turnEmployeeId = trim((string)($payload['employee_id'] ?? ($payload['user_id'] ?? ($userCtx['user_id'] ?? ''))));
                $turnUserId = $userCtx['user_id'] ?? null;

                $turnMessages = [];
                if ($latestUserContent !== '') {
                    $turnMessages[] = [
                        'role' => 'user',
                        'content' => $latestUserContent,
                        'client_message_id' => $payload['user_client_message_id'] ?? null,
                        'employee_id' => $turnEmployeeId,
                        'user_id' => $turnUserId
                    ];
                }
                $turnMessages[] = [
                    'role' => 'assistant',
                    'content' => (string)$result['message'],
                    'client_message_id' => $payload['assistant_client_message_id'] ?? null,
                    'employee_id' => $turnEmployeeId,
                    'user_id' => $turnUserId,
                    'execution_id' => $result['execution_id'] ?? null,
                    'model_used' => $result['model_used'] ?? null,
                    'latency_ms' => $result['latency_ms'] ?? ($result['duration_ms'] ?? null),
                    'pipeline_events' => $result['pipeline_events'] ?? [],
                    'tool_calls' => $result['tool_calls'] ?? [],
                    'ui_directives' => $result['ui_directives'] ?? []
                ];

                $savedTurn = $repo->saveTurn(
                    $userCtx,
                    isset($payload['conversation_id']) ? (string)$payload['conversation_id'] : null,
                    $turnMessages,
                    isset($payload['title']) ? (string)$payload['title'] : null,
                    isset($payload['client_session_id']) ? (string)$payload['client_session_id'] : null
                );

                $result['persisted'] = true;
                $result['conversation_id'] = $savedTurn['conversation']['id'] ?? null;
                $result['conversation'] = $savedTurn['conversation'] ?? null;
                $result['saved_messages'] = $savedTurn['messages'] ?? [];
            } else {
                $result['persisted'] = false;
            }
        } catch (\Throwable $persistErr) {
            error_log('api_ai_agent persistence error: ' . $persistErr->getMessage());
            $result['persisted'] = false;
            $result['persist_error'] = $persistErr->getMessage();
        }
    }

    $emitJson($result, 200);
} catch (\Throwable $e) {
    $emitJson([
        'success' => false,
        'error' => $e->getMessage(),
        'message' => "AI Orchestrator encountered an exception: " . $e->getMessage(),
        'pipeline_events' => [
            ['step' => 'execution', 'status' => 'failed', 'title' => 'System Exception', 'detail' => $e->getMessage()]
        ]
    ], 500);
}
