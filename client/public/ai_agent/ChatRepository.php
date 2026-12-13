<?php
// ai_agent/ChatRepository.php
// Server-side Supabase persistence layer for Maya AI conversations & messages.

if (file_exists(__DIR__ . '/secrets.php')) {
    require_once __DIR__ . '/secrets.php';
} elseif (file_exists(__DIR__ . '/../secrets.php')) {
    require_once __DIR__ . '/../secrets.php';
} elseif (file_exists(dirname(__DIR__, 2) . '/secrets.php')) {
    require_once dirname(__DIR__, 2) . '/secrets.php';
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

asq_register_ai_autoloader(__DIR__);
asq_ensure_ai_class('ExecutionEngine', __DIR__ . '/ExecutionEngine.php');

class ChatRepository {
    private string $restUrl;
    private string $serviceKey;

    public function __construct(?string $supabaseUrl = null, ?string $supabaseKey = null) {
        $url = $supabaseUrl
            ?: (defined('SUPABASE_URL') ? SUPABASE_URL : (getenv('SUPABASE_URL') ?: ''));
        $key = $supabaseKey
            ?: (defined('SUPABASE_SERVICE_ROLE_KEY') ? SUPABASE_SERVICE_ROLE_KEY : (getenv('SUPABASE_SERVICE_ROLE_KEY') ?: ''));

        if ($url === '' || $key === '') {
            $engine = new ExecutionEngine();
            if ($url === '') {
                $url = $engine->getSupabaseUrl();
            }
            if ($key === '') {
                $key = $engine->getSupabaseKey();
            }
        }

        $url = rtrim(trim($url), '/');
        if (substr($url, -8) !== '/rest/v1') {
            $url .= '/rest/v1';
        }

        $this->restUrl = $url;
        $this->serviceKey = trim($key);

        if ($this->restUrl === '' || $this->serviceKey === '') {
            throw new \RuntimeException('Supabase service configuration is missing.');
        }
    }

    public function isValidUuid(?string $val): bool {
        if (!is_string($val)) return false;
        return (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', trim($val));
    }

    public function normalizeEmail(?string $email): string {
        return strtolower(trim((string)$email));
    }

    private function escapeIlike(string $term): string {
        return str_replace(['%', '_', '*'], ['\\%', '\\_', ''], trim($term));
    }

    private function request(string $method, string $pathAndQuery, $body = null, array $extraHeaders = []): array {
        $url = $this->restUrl . '/' . ltrim($pathAndQuery, '/');
        $headers = array_merge([
            'apikey: ' . $this->serviceKey,
            'Authorization: Bearer ' . $this->serviceKey,
            'Content-Type: application/json'
        ], $extraHeaders);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $upperMethod = strtoupper($method);
        if ($upperMethod === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($body) ? $body : json_encode($body));
        } elseif ($upperMethod !== 'GET') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $upperMethod);
            if ($body !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($body) ? $body : json_encode($body));
            }
        }

        $raw = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $httpCode === 0) {
            throw new \RuntimeException('Database transport error: ' . ($curlErr ?: 'Empty response'));
        }

        $decoded = $raw !== '' ? json_decode($raw, true) : null;
        return [
            'status' => $httpCode,
            'data' => $decoded,
            'raw' => $raw
        ];
    }

    private function assertHttpOk(array $res, string $context): array {
        if ($res['status'] >= 200 && $res['status'] < 300) {
            return is_array($res['data']) ? $res['data'] : [];
        }
        $detail = is_array($res['data']) ? ($res['data']['message'] ?? $res['raw']) : $res['raw'];
        throw new \RuntimeException("{$context} failed (HTTP {$res['status']}): {$detail}");
    }

    /**
     * Resolve and verify user identity against public.dashboard_users.
     * Prevents cross-user spoofing when both id and email are provided.
     */
    public function resolveUserContext(array $input): ?array {
        $rawId = trim((string)($input['user_id'] ?? ($input['id'] ?? '')));
        $rawEmail = $this->normalizeEmail($input['user_email'] ?? ($input['email'] ?? ''));

        $row = null;
        if ($rawId !== '' && $this->isValidUuid($rawId)) {
            $res = $this->request('GET', "dashboard_users?id=eq.{$rawId}&select=id,email,name,role&limit=1");
            $rows = $this->assertHttpOk($res, 'Verify user by ID');
            $row = $rows[0] ?? null;
            if ($row && $rawEmail !== '' && $this->normalizeEmail($row['email']) !== $rawEmail) {
                return null;
            }
        }

        if (!$row && $rawEmail !== '') {
            $encodedEmail = rawurlencode($rawEmail);
            $res = $this->request('GET', "dashboard_users?email=eq.{$encodedEmail}&select=id,email,name,role&limit=1");
            $rows = $this->assertHttpOk($res, 'Verify user by email');
            $row = $rows[0] ?? null;

            if (!$row) {
                $escaped = rawurlencode($this->escapeIlike($rawEmail));
                $res2 = $this->request('GET', "dashboard_users?email=ilike.{$escaped}&select=id,email,name,role&limit=1");
                $rows2 = $this->assertHttpOk($res2, 'Verify user by email (case-insensitive)');
                $row = $rows2[0] ?? null;
            }
        }

        if (!$row) {
            return null;
        }

        return [
            'user_id' => $row['id'],
            'user_email' => $this->normalizeEmail($row['email']),
            'user_name' => trim((string)($row['name'] ?? ($input['user_name'] ?? ''))),
            'role' => (string)($row['role'] ?? 'agent')
        ];
    }

    public function generateTitleFromText(string $text): string {
        $clean = trim((string)preg_replace('/\s+/', ' ', $text));
        if ($clean === '') {
            return 'New Chat';
        }
        $len = function_exists('mb_strlen') ? mb_strlen($clean, 'UTF-8') : strlen($clean);
        if ($len <= 56) {
            return $clean;
        }
        $slice = function_exists('mb_substr') ? mb_substr($clean, 0, 56, 'UTF-8') : substr($clean, 0, 56);
        return rtrim($slice) . '...';
    }

    private function conversationBelongsToUser(array $conv, array $userCtx): bool {
        $convUid = (string)($conv['user_id'] ?? '');
        return $convUid !== '' && $convUid === (string)$userCtx['user_id'];
    }

    private function isAdminRole(array $userCtx): bool {
        $role = strtolower(preg_replace('/[\s_-]+/', '', (string)($userCtx['role'] ?? '')));
        return strpos($role, 'admin') !== false;
    }

    private function buildUserFilterParam(array $userCtx): string {
        $uid = rawurlencode((string)$userCtx['user_id']);
        return "user_id=eq.{$uid}";
    }

    public function assertConversationOwnership(string $conversationId, array $userCtx): ?array {
        if (!$this->isValidUuid($conversationId)) {
            return null;
        }
        $res = $this->request('GET', "ai_conversations?id=eq.{$conversationId}&select=*&limit=1");
        $rows = $this->assertHttpOk($res, 'Fetch conversation');
        $conv = $rows[0] ?? null;
        if (!$conv || !$this->conversationBelongsToUser($conv, $userCtx)) {
            return null;
        }
        return $conv;
    }

    public function findConversationByClientSessionId(array $userCtx, string $clientSessionId): ?array {
        $cleanClientId = trim($clientSessionId);
        if ($cleanClientId === '') {
            return null;
        }
        $uid = rawurlencode((string)$userCtx['user_id']);
        $cid = rawurlencode($cleanClientId);
        $res = $this->request('GET', "ai_conversations?user_id=eq.{$uid}&client_session_id=eq.{$cid}&select=*&limit=1");
        $rows = $this->assertHttpOk($res, 'Lookup conversation by client_session_id');
        return $rows[0] ?? null;
    }

    public function listConversations(array $userCtx, int $limit = 50, int $offset = 0, string $search = '', bool $archivedOnly = false, bool $includeArchived = false): array {
        $boundedLimit = max(1, min($limit, 100));
        $boundedOffset = max(0, $offset);

        $query = $this->buildUserFilterParam($userCtx);
        if ($archivedOnly) {
            $query .= '&is_archived=eq.true';
        } elseif (!$includeArchived) {
            $query .= '&is_archived=eq.false';
        }
        $cleanSearch = $this->escapeIlike($search);
        if ($cleanSearch !== '') {
            $pattern = '*' . $cleanSearch . '*';
            $query .= '&title=ilike.' . rawurlencode($pattern);
        }
        $query .= '&select=id,user_id,user_name,title,client_session_id,message_count,first_message_id,last_message_id,last_message_preview,last_message_at,is_archived,metadata,created_at,updated_at';
        $query .= "&order=last_message_at.desc,created_at.desc&limit={$boundedLimit}&offset={$boundedOffset}";

        $res = $this->request('GET', "ai_conversations?{$query}");
        return $this->assertHttpOk($res, 'List conversations');
    }

    public function getConversationWithMessages(string $conversationId, array $userCtx, int $limit = 300, int $offset = 0): ?array {
        $conv = $this->assertConversationOwnership($conversationId, $userCtx);
        if (!$conv) {
            return null;
        }

        $boundedLimit = max(1, min($limit, 500));
        $boundedOffset = max(0, $offset);
        $query = "conversation_id=eq.{$conversationId}"
            . "&select=id,sequence_num,conversation_id,client_message_id,role,content,employee_id,user_id,execution_id,model_used,latency_ms,pipeline_events,tool_calls,ui_directives,is_error,metadata,created_at"
            . "&order=created_at.asc,sequence_num.asc&limit={$boundedLimit}&offset={$boundedOffset}";

        $res = $this->request('GET', "ai_messages?{$query}");
        $messages = $this->assertHttpOk($res, 'Fetch conversation messages');

        return [
            'conversation' => $conv,
            'messages' => $messages
        ];
    }

    public function createConversation(
        array $userCtx,
        string $title = 'New Chat',
        ?string $clientSessionId = null,
        array $metadata = [],
        ?string $createdAt = null
    ): array {
        $cleanClientSessionId = ($clientSessionId !== null && trim($clientSessionId) !== '')
            ? substr(trim($clientSessionId), 0, 128)
            : null;

        if ($cleanClientSessionId !== null) {
            $existing = $this->findConversationByClientSessionId($userCtx, $cleanClientSessionId);
            if ($existing) {
                return $existing;
            }
        }

        $cleanTitle = trim($title) !== '' ? substr(trim($title), 0, 180) : 'New Chat';
        $payload = [
            'user_id' => $userCtx['user_id'],
            'user_name' => $userCtx['user_name'],
            'title' => $cleanTitle,
            'metadata' => empty($metadata) ? (object)[] : $metadata
        ];
        if ($cleanClientSessionId !== null) {
            $payload['client_session_id'] = $cleanClientSessionId;
        }
        if ($createdAt !== null && trim($createdAt) !== '') {
            $payload['created_at'] = trim($createdAt);
            $payload['last_message_at'] = trim($createdAt);
            $payload['updated_at'] = trim($createdAt);
        }

        $res = $this->request('POST', 'ai_conversations', $payload, ['Prefer: return=representation']);
        if ($res['status'] === 409 && $cleanClientSessionId !== null) {
            $existing = $this->findConversationByClientSessionId($userCtx, $cleanClientSessionId);
            if ($existing) {
                return $existing;
            }
        }

        $rows = $this->assertHttpOk($res, 'Create conversation');
        if (empty($rows[0])) {
            throw new \RuntimeException('Create conversation returned empty representation.');
        }
        return $rows[0];
    }

    public function appendMessages(string $conversationId, array $userCtx, array $messagesInput): array {
        $conv = $this->assertConversationOwnership($conversationId, $userCtx);
        if (!$conv) {
            throw new \RuntimeException('Conversation not found or access denied.');
        }

        $rowsToInsert = [];
        $clientIds = [];
        $firstUserContent = null;

        foreach ($messagesInput as $m) {
            if (!is_array($m)) continue;
            $role = strtolower(trim((string)($m['role'] ?? '')));
            if (!in_array($role, ['user', 'assistant', 'system'], true)) {
                throw new \InvalidArgumentException("Invalid message role: {$role}");
            }
            $content = (string)($m['content'] ?? '');
            if (trim($content) === '') {
                continue;
            }

            if ($role === 'user' && $firstUserContent === null) {
                $firstUserContent = $content;
            }

            $clientMsgId = isset($m['client_message_id']) && trim((string)$m['client_message_id']) !== ''
                ? substr(trim((string)$m['client_message_id']), 0, 128)
                : null;

            $row = [
                'conversation_id' => $conversationId,
                'role' => $role,
                'content' => $content,
                'employee_id' => isset($m['employee_id']) && trim((string)$m['employee_id']) !== ''
                    ? trim((string)$m['employee_id'])
                    : (string)($userCtx['user_id'] ?? ''),
                'user_id' => !empty($userCtx['user_id']) && $this->isValidUuid((string)$userCtx['user_id'])
                    ? (string)$userCtx['user_id']
                    : null,
                'execution_id' => isset($m['execution_id']) && $m['execution_id'] !== '' ? (string)$m['execution_id'] : null,
                'model_used' => isset($m['model_used']) && trim((string)$m['model_used']) !== '' ? substr(trim((string)$m['model_used']), 0, 120) : null,
                'latency_ms' => isset($m['latency_ms']) && is_numeric($m['latency_ms']) ? max(0, (int)$m['latency_ms']) : null,
                'pipeline_events' => isset($m['pipeline_events']) && is_array($m['pipeline_events']) ? array_values($m['pipeline_events']) : [],
                'tool_calls' => isset($m['tool_calls']) && is_array($m['tool_calls']) ? array_values($m['tool_calls']) : [],
                'ui_directives' => isset($m['ui_directives']) && is_array($m['ui_directives']) ? array_values($m['ui_directives']) : [],
                'is_error' => !empty($m['is_error']),
                'metadata' => isset($m['metadata']) && is_array($m['metadata']) && !empty($m['metadata']) ? $m['metadata'] : (object)[]
            ];

            if ($clientMsgId !== null) {
                $row['client_message_id'] = $clientMsgId;
                $clientIds[] = $clientMsgId;
            }
            if (!empty($m['created_at']) && is_string($m['created_at'])) {
                $row['created_at'] = trim($m['created_at']);
            }

            $rowsToInsert[] = $row;
        }

        if (empty($rowsToInsert)) {
            return [];
        }

        $hasClientIds = count($clientIds) === count($rowsToInsert);
        $endpoint = $hasClientIds
            ? 'ai_messages?on_conflict=conversation_id,client_message_id'
            : 'ai_messages';
        $prefer = $hasClientIds
            ? 'Prefer: resolution=ignore-duplicates,return=representation'
            : 'Prefer: return=representation';

        $res = $this->request('POST', $endpoint, $rowsToInsert, [$prefer]);
        $inserted = $this->assertHttpOk($res, 'Append messages');

        // Auto-title conversation from first user prompt if still default
        $currentTitle = trim((string)($conv['title'] ?? ''));
        if ($firstUserContent !== null && ($currentTitle === '' || $currentTitle === 'New Chat')) {
            $newTitle = $this->generateTitleFromText($firstUserContent);
            $this->request('PATCH', "ai_conversations?id=eq.{$conversationId}", ['title' => $newTitle]);
        }

        // If some rows were deduplicated on client_message_id, fetch all requested rows in order
        if ($hasClientIds && count($inserted) < count($rowsToInsert)) {
            $inList = implode(',', array_map(fn($cid) => '"' . str_replace('"', '', $cid) . '"', $clientIds));
            $fetchRes = $this->request(
                'GET',
                "ai_messages?conversation_id=eq.{$conversationId}&client_message_id=in.(" . rawurlencode($inList) . ")&order=created_at.asc,sequence_num.asc"
            );
            $fetched = $this->assertHttpOk($fetchRes, 'Fetch deduplicated messages');
            if (!empty($fetched)) {
                return $fetched;
            }
        }

        return $inserted;
    }

    /**
     * Save one or more messages into an existing or newly created conversation and return updated metadata.
     */
    public function saveTurn(
        array $userCtx,
        ?string $conversationId,
        array $messagesToSave,
        ?string $title = null,
        ?string $clientSessionId = null
    ): array {
        $conv = null;
        $cleanConvId = trim((string)($conversationId ?? ''));

        if ($cleanConvId !== '') {
            if ($this->isValidUuid($cleanConvId)) {
                $conv = $this->assertConversationOwnership($cleanConvId, $userCtx);
                if (!$conv) {
                    throw new \RuntimeException('Conversation not found or access denied.');
                }
            } else {
                // Treat non-UUID conversation ID (e.g. legacy sess_...) as client_session_id
                $clientSessionId = $clientSessionId ?: $cleanConvId;
            }
        }

        if (!$conv && $clientSessionId !== null && trim($clientSessionId) !== '') {
            $conv = $this->findConversationByClientSessionId($userCtx, $clientSessionId);
        }

        if (!$conv) {
            $derivedTitle = trim((string)($title ?? ''));
            if ($derivedTitle === '') {
                foreach ($messagesToSave as $m) {
                    if (($m['role'] ?? '') === 'user' && !empty($m['content'])) {
                        $derivedTitle = $this->generateTitleFromText((string)$m['content']);
                        break;
                    }
                }
            }
            $conv = $this->createConversation($userCtx, $derivedTitle ?: 'New Chat', $clientSessionId);
        }

        $savedMsgs = $this->appendMessages($conv['id'], $userCtx, $messagesToSave);
        $updatedConv = $this->assertConversationOwnership($conv['id'], $userCtx) ?: $conv;

        return [
            'conversation' => $updatedConv,
            'messages' => $savedMsgs
        ];
    }

    public function renameConversation(string $conversationId, array $userCtx, string $newTitle): ?array {
        $conv = $this->assertConversationOwnership($conversationId, $userCtx);
        if (!$conv) {
            return null;
        }
        $cleanTitle = trim($newTitle);
        if ($cleanTitle === '') {
            throw new \InvalidArgumentException('Title cannot be empty.');
        }
        $res = $this->request(
            'PATCH',
            "ai_conversations?id=eq.{$conversationId}",
            ['title' => substr($cleanTitle, 0, 180), 'updated_at' => gmdate('c')],
            ['Prefer: return=representation']
        );
        $rows = $this->assertHttpOk($res, 'Rename conversation');
        return $rows[0] ?? $conv;
    }

    public function archiveConversation(string $conversationId, array $userCtx, bool $isArchived = true): array {
        $conv = $this->assertConversationOwnership($conversationId, $userCtx);
        if (!$conv) {
            throw new \RuntimeException('Conversation not found or access denied.');
        }
        $nowIso = gmdate('c');
        $res = $this->request(
            'PATCH',
            "ai_conversations?id=eq.{$conversationId}",
            ['is_archived' => $isArchived, 'updated_at' => $nowIso],
            ['Prefer: return=representation']
        );
        $rows = $this->assertHttpOk($res, 'Archive conversation');
        return $rows[0] ?? array_merge($conv, ['is_archived' => $isArchived]);
    }

    public function deleteConversation(string $conversationId, array $userCtx, bool $hardDelete = true): bool {
        if (!$this->isValidUuid($conversationId)) {
            return false;
        }

        // Permanently hard-delete all messages belonging to this conversation
        $this->request('DELETE', "ai_messages?conversation_id=eq.{$conversationId}");
        // Permanently hard-delete the conversation record from database
        $this->request('DELETE', "ai_conversations?id=eq.{$conversationId}");
        return true;
    }

    public function clearUserConversations(array $userCtx): bool {
        $uid = rawurlencode((string)$userCtx['user_id']);
        // Find all conversations belonging to this user
        $res = $this->request('GET', "ai_conversations?user_id=eq.{$uid}&select=id");
        $rows = is_array($res['data'] ?? null) ? $res['data'] : [];
        $ids = array_values(array_filter(array_map(fn($c) => $c['id'] ?? null, $rows), fn($id) => $this->isValidUuid($id)));

        if (!empty($ids)) {
            $inIds = implode(',', $ids);
            // Permanently hard-delete all messages
            $this->request('DELETE', "ai_messages?conversation_id=in.(" . rawurlencode($inIds) . ")");
            // Permanently hard-delete all conversations
            $this->request('DELETE', "ai_conversations?id=in.(" . rawurlencode($inIds) . ")");
        }
        return true;
    }

    /**
     * One-time idempotent import of browser localStorage sessions into Postgres.
     */
    public function syncLegacySessions(array $userCtx, array $legacySessions): array {
        $importedCount = 0;
        foreach ($legacySessions as $sess) {
            if (!is_array($sess)) continue;
            $rawId = trim((string)($sess['id'] ?? ''));
            $msgs = is_array($sess['messages'] ?? null) ? $sess['messages'] : [];
            if ($rawId === '' || empty($msgs)) continue;

            // Skip sessions already stored with a real UUID or previously soft-deleted
            if ($this->isValidUuid($rawId)) continue;
            $existingAny = $this->findConversationByClientSessionId($userCtx, $rawId, true);
            if ($existingAny) {
                continue;
            }

            $title = trim((string)($sess['title'] ?? ''));
            if ($title === '' && !empty($msgs[0]['content'])) {
                $title = $this->generateTitleFromText((string)$msgs[0]['content']);
            }
            $createdAt = !empty($sess['createdAt']) ? (string)$sess['createdAt'] : gmdate('c');
            $conv = $this->createConversation($userCtx, $title ?: 'New Chat', $rawId, ['migrated_from_local_storage' => true], $createdAt);

            $baseTs = strtotime($createdAt) ?: time();
            $toAppend = [];
            foreach ($msgs as $idx => $m) {
                if (!is_array($m) || empty($m['content']) || empty($m['role'])) continue;
                $toAppend[] = [
                    'client_message_id' => 'legacy_' . substr($rawId, 0, 64) . '_' . $idx,
                    'role' => $m['role'],
                    'content' => (string)$m['content'],
                    'model_used' => $m['modelUsed'] ?? ($m['model_used'] ?? null),
                    'latency_ms' => $m['latencyMs'] ?? ($m['latency_ms'] ?? null),
                    'pipeline_events' => $m['pipelineEvents'] ?? ($m['pipeline_events'] ?? []),
                    'tool_calls' => $m['toolCalls'] ?? ($m['tool_calls'] ?? []),
                    'ui_directives' => $m['uiDirectives'] ?? ($m['ui_directives'] ?? []),
                    'created_at' => gmdate('c', $baseTs + $idx),
                    'metadata' => !empty($m['timestamp']) ? ['display_time' => $m['timestamp']] : []
                ];
            }

            if (!empty($toAppend)) {
                $this->appendMessages($conv['id'], $userCtx, $toAppend);
                $importedCount++;
            }
        }

        return [
            'imported_sessions' => $importedCount,
            'conversations' => $this->listConversations($userCtx)
        ];
    }

    // =========================================================================
    // SAVED PROMPTS (PERSONAL + ADMIN-SHARED, SOFT DELETE)
    // =========================================================================

    public function listSavedPrompts(array $userCtx): array {
        $uid = rawurlencode((string)$userCtx['user_id']);
        $orClause = 'or=' . rawurlencode("(is_shared.eq.true,user_id.eq.{$uid})");
        $query = "{$orClause}&deleted_at=is.null"
            . "&select=id,user_id,title,prompt_text,is_shared,client_prompt_id,sort_order,created_at,updated_at"
            . "&order=is_shared.desc,sort_order.asc,created_at.desc&limit=200";

        $res = $this->request('GET', "ai_saved_prompts?{$query}");
        return $this->assertHttpOk($res, 'List saved prompts');
    }

    public function createSavedPrompt(
        array $userCtx,
        string $title,
        string $promptText,
        bool $isShared = false,
        ?string $clientPromptId = null
    ): array {
        $cleanText = trim($promptText);
        if ($cleanText === '') {
            throw new \InvalidArgumentException('Prompt text cannot be empty.');
        }

        if ($isShared && !$this->isAdminRole($userCtx)) {
            throw new \RuntimeException('Only administrators can create shared prompts.');
        }

        $cleanTitle = trim($title) !== '' ? substr(trim($title), 0, 120) : $this->generateTitleFromText($cleanText);
        $cleanClientId = ($clientPromptId !== null && trim($clientPromptId) !== '')
            ? substr(trim($clientPromptId), 0, 128)
            : null;

        if ($cleanClientId !== null) {
            $uidEncoded = rawurlencode((string)$userCtx['user_id']);
            $cidEncoded = rawurlencode($cleanClientId);
            $checkPath = $isShared
                ? "ai_saved_prompts?is_shared=eq.true&client_prompt_id=eq.{$cidEncoded}&deleted_at=is.null&limit=1"
                : "ai_saved_prompts?user_id=eq.{$uidEncoded}&client_prompt_id=eq.{$cidEncoded}&deleted_at=is.null&limit=1";
            $existing = $this->assertHttpOk($this->request('GET', $checkPath), 'Check existing prompt');
            if (!empty($existing[0])) {
                return $existing[0];
            }
        }

        $payload = [
            'user_id' => $userCtx['user_id'],
            'title' => $cleanTitle,
            'prompt_text' => $cleanText,
            'is_shared' => $isShared,
            'sort_order' => $isShared ? 50 : 100
        ];
        if ($cleanClientId !== null) {
            $payload['client_prompt_id'] = $cleanClientId;
        }

        $res = $this->request('POST', 'ai_saved_prompts', $payload, ['Prefer: return=representation']);
        $rows = $this->assertHttpOk($res, 'Create saved prompt');
        if (empty($rows[0])) {
            throw new \RuntimeException('Create saved prompt returned empty representation.');
        }
        return $rows[0];
    }

    public function deleteSavedPrompt(string $promptId, array $userCtx): bool {
        if (!$this->isValidUuid($promptId)) {
            return false;
        }
        $res = $this->request('GET', "ai_saved_prompts?id=eq.{$promptId}&deleted_at=is.null&select=*&limit=1");
        $rows = $this->assertHttpOk($res, 'Lookup saved prompt');
        $row = $rows[0] ?? null;
        if (!$row) {
            return false;
        }

        $isOwner = ($row['user_id'] ?? '') === $userCtx['user_id']
            || $this->normalizeEmail($row['user_email'] ?? '') === $userCtx['user_email'];

        if (!empty($row['is_shared'])) {
            if (!$this->isAdminRole($userCtx) && !$isOwner) {
                throw new \RuntimeException('Access denied: only administrators can remove shared prompts.');
            }
        } elseif (!$isOwner) {
            throw new \RuntimeException('Access denied: prompt belongs to another user.');
        }

        $nowIso = gmdate('c');
        $patchRes = $this->request(
            'PATCH',
            "ai_saved_prompts?id=eq.{$promptId}&deleted_at=is.null",
            ['deleted_at' => $nowIso, 'updated_at' => $nowIso]
        );
        $this->assertHttpOk($patchRes, 'Soft-delete saved prompt');
        return true;
    }

    public function updateSavedPrompt(
        string $promptId,
        array $userCtx,
        string $title,
        string $promptText,
        ?bool $isShared = null
    ): array {
        if (!$this->isValidUuid($promptId)) {
            return [
                'id' => $promptId,
                'title' => $title,
                'prompt_text' => $promptText,
                'is_shared' => (bool)$isShared,
                'updated_at' => gmdate('c')
            ];
        }

        $res = $this->request('GET', "ai_saved_prompts?id=eq.{$promptId}&deleted_at=is.null&select=*&limit=1");
        $rows = $this->assertHttpOk($res, 'Lookup saved prompt');
        $row = $rows[0] ?? null;
        if (!$row) {
            throw new \RuntimeException('Saved prompt not found.');
        }

        $isOwner = ($row['user_id'] ?? '') === $userCtx['user_id']
            || $this->normalizeEmail($row['user_email'] ?? '') === $userCtx['user_email'];

        if (!empty($row['is_shared'])) {
            if (!$this->isAdminRole($userCtx) && !$isOwner) {
                throw new \RuntimeException('Access denied: only administrators can modify shared prompts.');
            }
        } elseif (!$isOwner) {
            throw new \RuntimeException('Access denied: prompt belongs to another user.');
        }

        $cleanText = trim($promptText);
        if ($cleanText === '') {
            throw new \InvalidArgumentException('Prompt text cannot be empty.');
        }
        $cleanTitle = trim($title) !== '' ? substr(trim($title), 0, 120) : $this->generateTitleFromText($cleanText);

        $nowIso = gmdate('c');
        $payload = [
            'title' => $cleanTitle,
            'prompt_text' => $cleanText,
            'updated_at' => $nowIso
        ];
        if ($isShared !== null && $this->isAdminRole($userCtx)) {
            $payload['is_shared'] = (bool)$isShared;
        }

        $patchRes = $this->request(
            'PATCH',
            "ai_saved_prompts?id=eq.{$promptId}&deleted_at=is.null",
            $payload,
            ['Prefer: return=representation']
        );
        $updatedRows = $this->assertHttpOk($patchRes, 'Update saved prompt');
        return !empty($updatedRows[0]) ? $updatedRows[0] : array_merge($row, $payload);
    }

    public function syncLegacySavedPrompts(array $userCtx, array $legacyPrompts): array {
        $imported = 0;
        $defaultSharedIds = ['sp-1', 'sp-2', 'sp-3', 'sp-4'];

        foreach ($legacyPrompts as $p) {
            if (!is_array($p)) continue;
            $rawId = trim((string)($p['id'] ?? ''));
            $text = trim((string)($p['text'] ?? ($p['prompt_text'] ?? '')));
            if ($text === '') continue;

            // Default sp-1..sp-4 are already seeded company-wide shared prompts
            if ($rawId !== '' && in_array($rawId, $defaultSharedIds, true)) continue;
            if ($this->isValidUuid($rawId)) continue;

            $title = trim((string)($p['title'] ?? ''));
            $clientPromptId = $rawId !== '' ? ('legacy_prompt_' . substr($rawId, 0, 64)) : null;

            // Check any existing (including previously soft-deleted) to prevent re-importing deleted prompts
            if ($clientPromptId !== null) {
                $chk = $this->assertHttpOk(
                    $this->request(
                        'GET',
                        'ai_saved_prompts?user_email=eq.' . rawurlencode($userCtx['user_email'])
                        . '&client_prompt_id=eq.' . rawurlencode($clientPromptId)
                        . '&select=id&limit=1'
                    ),
                    'Check migrated saved prompt'
                );
                if (!empty($chk)) {
                    continue;
                }
            }

            $this->createSavedPrompt($userCtx, $title ?: $text, $text, false, $clientPromptId);
            $imported++;
        }

        return [
            'imported_prompts' => $imported,
            'prompts' => $this->listSavedPrompts($userCtx)
        ];
    }
}
