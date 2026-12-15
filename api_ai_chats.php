<?php
// Hostinger Server-Side API for Maya AI Conversations & Messages Persistence
// Backed by Supabase (public.ai_conversations & public.ai_messages)

if (!headers_sent()) {
    header('Content-Type: application/json; charset=UTF-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(200);
    exit;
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

asq_register_ai_autoloader(__DIR__ . '/ai_agent');
asq_ensure_ai_class('ChatRepository', __DIR__ . '/ai_agent/ChatRepository.php');

$rawInput = file_get_contents('php://input');
$payload = ($rawInput !== false && trim($rawInput) !== '') ? (json_decode($rawInput, true) ?: []) : [];
$action = $_GET['action'] ?? $payload['action'] ?? ($_SERVER['REQUEST_METHOD'] === 'GET' ? 'list_conversations' : '');

if ($action === 'health') {
    echo json_encode(['success' => true, 'service' => 'ai_chats_api', 'status' => 'ok']);
    exit;
}

function sendJsonError(int $code, string $message): void {
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

try {
    $repo = new ChatRepository();

    $userInput = [
        'user_id' => $payload['user_id'] ?? ($_GET['user_id'] ?? null),
        'user_email' => $payload['user_email'] ?? ($_GET['user_email'] ?? null),
        'user_name' => $payload['user_name'] ?? ($_GET['user_name'] ?? '')
    ];

    $userCtx = $repo->resolveUserContext($userInput);
    if (!$userCtx) {
        sendJsonError(401, 'Valid authenticated dashboard user (user_id or user_email) is required.');
    }

    switch ($action) {
        case 'list_conversations': {
            $limit = (int)($_GET['limit'] ?? ($payload['limit'] ?? 50));
            $offset = (int)($_GET['offset'] ?? ($payload['offset'] ?? 0));
            $search = (string)($_GET['search'] ?? ($payload['search'] ?? ''));
            $archivedOnly = filter_var($_GET['archived_only'] ?? ($payload['archived_only'] ?? false), FILTER_VALIDATE_BOOLEAN);
            $includeArchived = filter_var($_GET['include_archived'] ?? ($payload['include_archived'] ?? false), FILTER_VALIDATE_BOOLEAN);

            $conversations = $repo->listConversations($userCtx, $limit, $offset, $search, $archivedOnly, $includeArchived);
            echo json_encode([
                'success' => true,
                'conversations' => $conversations
            ]);
            break;
        }

        case 'get_conversation': {
            $convId = trim((string)($_GET['conversation_id'] ?? ($payload['conversation_id'] ?? '')));
            if ($convId === '') {
                sendJsonError(400, 'conversation_id is required.');
            }
            $limit = (int)($_GET['limit'] ?? ($payload['limit'] ?? 300));
            $offset = (int)($_GET['offset'] ?? ($payload['offset'] ?? 0));

            $result = $repo->getConversationWithMessages($convId, $userCtx, $limit, $offset);
            if (!$result) {
                sendJsonError(404, 'Conversation not found.');
            }
            echo json_encode([
                'success' => true,
                'conversation' => $result['conversation'],
                'messages' => $result['messages']
            ]);
            break;
        }

        case 'create_conversation': {
            $title = (string)($payload['title'] ?? 'New Chat');
            $clientSessionId = isset($payload['client_session_id']) ? (string)$payload['client_session_id'] : null;
            $metadata = is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [];
            $conv = $repo->createConversation($userCtx, $title, $clientSessionId, $metadata);

            echo json_encode([
                'success' => true,
                'conversation' => $conv
            ]);
            break;
        }

        case 'append_messages': {
            $convId = trim((string)($payload['conversation_id'] ?? ''));
            $messages = $payload['messages'] ?? [];
            if ($convId === '' || !is_array($messages) || empty($messages)) {
                sendJsonError(400, 'conversation_id and non-empty messages array are required.');
            }
            $saved = $repo->appendMessages($convId, $userCtx, $messages);
            $updated = $repo->assertConversationOwnership($convId, $userCtx);
            echo json_encode([
                'success' => true,
                'conversation' => $updated,
                'messages' => $saved
            ]);
            break;
        }

        case 'save_turn': {
            $convId = isset($payload['conversation_id']) ? (string)$payload['conversation_id'] : null;
            $messages = $payload['messages'] ?? [];
            $title = isset($payload['title']) ? (string)$payload['title'] : null;
            $clientSessionId = isset($payload['client_session_id']) ? (string)$payload['client_session_id'] : null;

            if (!is_array($messages) || empty($messages)) {
                sendJsonError(400, 'messages array is required.');
            }

            $res = $repo->saveTurn($userCtx, $convId, $messages, $title, $clientSessionId);
            echo json_encode([
                'success' => true,
                'conversation' => $res['conversation'],
                'messages' => $res['messages']
            ]);
            break;
        }

        case 'rename_conversation': {
            $convId = trim((string)($payload['conversation_id'] ?? ''));
            $title = trim((string)($payload['title'] ?? ''));
            if ($convId === '' || $title === '') {
                sendJsonError(400, 'conversation_id and title are required.');
            }
            $updated = $repo->renameConversation($convId, $userCtx, $title);
            if (!$updated) {
                sendJsonError(404, 'Conversation not found.');
            }
            echo json_encode([
                'success' => true,
                'conversation' => $updated
            ]);
            break;
        }

        case 'archive_conversation': {
            $convId = trim((string)($payload['conversation_id'] ?? ($_GET['conversation_id'] ?? '')));
            $isArchived = filter_var($payload['is_archived'] ?? true, FILTER_VALIDATE_BOOLEAN);
            if ($convId === '') {
                sendJsonError(400, 'conversation_id is required.');
            }
            $updated = $repo->archiveConversation($convId, $userCtx, $isArchived);
            echo json_encode([
                'success' => true,
                'conversation' => $updated
            ]);
            break;
        }

        case 'unarchive_conversation': {
            $convId = trim((string)($payload['conversation_id'] ?? ($_GET['conversation_id'] ?? '')));
            if ($convId === '') {
                sendJsonError(400, 'conversation_id is required.');
            }
            $updated = $repo->archiveConversation($convId, $userCtx, false);
            echo json_encode([
                'success' => true,
                'conversation' => $updated
            ]);
            break;
        }

        case 'delete_conversation': {
            $convId = trim((string)($payload['conversation_id'] ?? ($_GET['conversation_id'] ?? '')));
            if ($convId === '') {
                sendJsonError(400, 'conversation_id is required.');
            }
            $deleted = $repo->deleteConversation($convId, $userCtx);
            if (!$deleted) {
                sendJsonError(404, 'Conversation not found.');
            }
            echo json_encode([
                'success' => true,
                'deleted' => true,
                'conversation_id' => $convId
            ]);
            break;
        }

        case 'clear_conversations': {
            $repo->clearUserConversations($userCtx);
            echo json_encode([
                'success' => true,
                'cleared' => true
            ]);
            break;
        }

        case 'sync_legacy_sessions': {
            $sessions = $payload['sessions'] ?? [];
            if (!is_array($sessions)) {
                sendJsonError(400, 'sessions must be an array.');
            }
            $syncRes = $repo->syncLegacySessions($userCtx, $sessions);
            echo json_encode([
                'success' => true,
                'imported_sessions' => $syncRes['imported_sessions'],
                'conversations' => $syncRes['conversations']
            ]);
            break;
        }

        case 'list_saved_prompts': {
            $prompts = $repo->listSavedPrompts($userCtx);
            echo json_encode([
                'success' => true,
                'prompts' => $prompts
            ]);
            break;
        }

        case 'create_saved_prompt': {
            $title = (string)($payload['title'] ?? '');
            $promptText = (string)($payload['prompt_text'] ?? ($payload['text'] ?? ''));
            $isShared = filter_var($payload['is_shared'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $clientPromptId = isset($payload['client_prompt_id']) ? (string)$payload['client_prompt_id'] : null;

            if (trim($promptText) === '') {
                sendJsonError(400, 'prompt_text is required.');
            }

            $prompt = $repo->createSavedPrompt($userCtx, $title, $promptText, $isShared, $clientPromptId);
            echo json_encode([
                'success' => true,
                'prompt' => $prompt
            ]);
            break;
        }

        case 'delete_saved_prompt': {
            $promptId = trim((string)($payload['prompt_id'] ?? ($_GET['prompt_id'] ?? '')));
            if ($promptId === '') {
                sendJsonError(400, 'prompt_id is required.');
            }
            $deleted = $repo->deleteSavedPrompt($promptId, $userCtx);
            if (!$deleted) {
                sendJsonError(404, 'Saved prompt not found.');
            }
            echo json_encode([
                'success' => true,
                'deleted' => true,
                'prompt_id' => $promptId
            ]);
            break;
        }

        case 'update_saved_prompt': {
            $promptId = trim((string)($payload['prompt_id'] ?? ($_GET['prompt_id'] ?? '')));
            $title = (string)($payload['title'] ?? '');
            $promptText = (string)($payload['prompt_text'] ?? ($payload['text'] ?? ''));
            $isShared = isset($payload['is_shared']) ? filter_var($payload['is_shared'], FILTER_VALIDATE_BOOLEAN) : null;

            if ($promptId === '') {
                sendJsonError(400, 'prompt_id is required.');
            }
            if (trim($promptText) === '') {
                sendJsonError(400, 'prompt_text is required.');
            }

            $prompt = $repo->updateSavedPrompt($promptId, $userCtx, $title, $promptText, $isShared);
            echo json_encode([
                'success' => true,
                'prompt' => $prompt
            ]);
            break;
        }

        case 'sync_legacy_saved_prompts': {
            $prompts = $payload['prompts'] ?? [];
            if (!is_array($prompts)) {
                sendJsonError(400, 'prompts must be an array.');
            }
            $syncRes = $repo->syncLegacySavedPrompts($userCtx, $prompts);
            echo json_encode([
                'success' => true,
                'imported_prompts' => $syncRes['imported_prompts'],
                'prompts' => $syncRes['prompts']
            ]);
            break;
        }

        default:
            sendJsonError(400, "Unknown action: {$action}");
    }
} catch (\InvalidArgumentException $e) {
    sendJsonError(400, $e->getMessage());
} catch (\RuntimeException $e) {
    $msg = $e->getMessage();
    $status = 500;
    if (stripos($msg, 'only administrators') !== false || stripos($msg, 'access denied') !== false) {
        $status = 403;
    } elseif (stripos($msg, 'not found') !== false || stripos($msg, 'denied') !== false) {
        $status = 404;
    }
    sendJsonError($status, $msg);
} catch (\Throwable $e) {
    sendJsonError(500, 'AI Chat Storage API error: ' . $e->getMessage());
}
