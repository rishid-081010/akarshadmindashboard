<?php
// ai_agent/Orchestrator.php
// Adaptive Memory-Aware ReAct Orchestrator with Multi-Model Failover & Unified Capability Planning

if (file_exists(__DIR__ . '/../secrets.php')) {
    require_once __DIR__ . '/../secrets.php';
} elseif (file_exists(__DIR__ . '/secrets.php')) {
    require_once __DIR__ . '/secrets.php';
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
foreach ([
    'DomainRegistry' => __DIR__ . '/DomainRegistry.php',
    'ToolRegistry' => __DIR__ . '/ToolRegistry.php',
    'PlanValidator' => __DIR__ . '/PlanValidator.php',
    'ExecutionEngine' => __DIR__ . '/ExecutionEngine.php',
] as $__depClass => $__depPath) {
    asq_ensure_ai_class($__depClass, $__depPath);
}

class Orchestrator {
    private const MAX_LLM_CALLS = 5;
    private string $apiKey;
    private string $endpoint;
    private string $model;
    private bool $isGroq;
    private ExecutionEngine $engine;

    public function __construct(?string $customKey = null, ?string $customModel = null) {
        $envGroq = getenv('GROQ_API_KEY') ?: (defined('GROQ_API_KEY') ? GROQ_API_KEY : '');
        $envOpenAi = getenv('OPENAI_API_KEY') ?: (defined('OPENAI_API_KEY') ? OPENAI_API_KEY : '');

        $key = $customKey ?: ($envGroq ?: $envOpenAi);
        $this->apiKey = trim((string)$key);
        $this->isGroq = strpos($this->apiKey, 'gsk_') === 0;

        if ($this->isGroq) {
            $this->endpoint = 'https://api.groq.com/openai/v1/chat/completions';
            $this->model = ($customModel && strpos($customModel, 'gpt-4') === false) ? $customModel : 'qwen/qwen3.8-27b';
        } else {
            $this->endpoint = 'https://api.openai.com/v1/chat/completions';
            $this->model = ($customModel && strpos($customModel, 'qwen') === false) ? $customModel : 'gpt-4o-mini';
        }

        $this->engine = new ExecutionEngine();
    }

    private function callLlm(array $messages, float $temperature = 0.1, ?array $responseFormat = null, int $timeout = 25, array $preferredModels = []): array {
        if (empty($this->apiKey)) {
            return ['status' => 0, 'error' => 'API Key missing'];
        }

        if ($this->isGroq) {
            $baseModels = !empty($preferredModels) ? $preferredModels : [$this->model, 'openai/gpt-oss-120b', 'qwen/qwen3.8-27b', 'openai/gpt-oss-20b'];
            $modelsToTry = array_values(array_unique($baseModels));
        } else {
            $modelsToTry = [$this->model];
        }

        $lastErr = null;
        $maxPasses = $this->isGroq ? 2 : 1;
        for ($pass = 0; $pass < $maxPasses; $pass++) {
            $sawRateLimit = false;
            foreach ($modelsToTry as $modelCandidate) {
                $payload = [
                    'model' => $modelCandidate,
                    'messages' => $messages,
                    'temperature' => $temperature
                ];
                if ($responseFormat) {
                    $payload['response_format'] = $responseFormat;
                }
                if (strpos($modelCandidate, 'openai/gpt-oss') === 0) {
                    $payload['reasoning_effort'] = 'low';
                }

                $ch = curl_init($this->endpoint);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE));
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $this->apiKey,
                    'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AntigravityOS/3.0'
                ]);

                $res = curl_exec($ch);
                $curlErrno = curl_errno($ch);
                $curlError = curl_error($ch);
                $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($curlErrno !== 0 || $code === 0) {
                    error_log("Orchestrator: cURL transport error ({$curlErrno}) on {$modelCandidate}: {$curlError}");
                    $lastErr = ['status' => 0, 'data' => null, 'error' => 'LLM gateway transport error.', 'raw' => null];
                    continue;
                }

                if ($code === 429) {
                    $sawRateLimit = true;
                    error_log("Orchestrator: Rate limit (429) on {$modelCandidate}, backing off briefly: " . substr((string)$res, 0, 220));
                    $lastErr = ['status' => 429, 'data' => null, 'error' => "LLM provider HTTP 429", 'raw' => null];
                    usleep(650000);
                    continue;
                }

                if ($code >= 500 || ($code === 400 && strpos((string)$res, 'json_validate_failed') !== false)) {
                    error_log("Orchestrator: Failover from {$modelCandidate} due to HTTP {$code}: " . substr((string)$res, 0, 220));
                    $lastErr = ['status' => $code, 'data' => null, 'error' => "LLM provider HTTP {$code}", 'raw' => null];
                    continue;
                }

                if ($code >= 400 || $res === false || $res === '') {
                    $lastErr = ['status' => $code, 'data' => null, 'error' => "LLM provider HTTP {$code}", 'raw' => null];
                    continue;
                }

                $data = json_decode($res, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $lastErr = ['status' => $code, 'data' => null, 'error' => 'Malformed JSON from LLM.', 'raw' => null];
                    continue;
                }

                return ['status' => $code, 'data' => $data, 'raw' => $res, 'model_used' => $modelCandidate];
            }
            if (!$sawRateLimit) {
                break;
            }
            if ($pass + 1 < $maxPasses) {
                usleep(1200000);
            }
        }

        return $lastErr ?: ['status' => 500, 'data' => null, 'error' => 'All LLM models failed.'];
    }

    private function normalizeAssistantText(string $text): string {
        if ($text === '') return '';
        $text = preg_replace('/[\x{2010}-\x{2015}\x{2212}]/u', '-', $text);
        $text = preg_replace('/[\x{00A0}\x{2007}\x{2009}\x{200A}\x{202F}]/u', ' ', (string)$text);
        $text = preg_replace('/\b(Warning|Notice|Deprecated)\s*:/i', '$1 —', (string)$text);
        return (string)$text;
    }

    private function safeSubstr(string $text, int $start, ?int $length = null): string {
        if (function_exists('mb_substr')) {
            return $length === null
                ? mb_substr($text, $start, null, 'UTF-8')
                : mb_substr($text, $start, $length, 'UTF-8');
        }
        return $length === null ? substr($text, $start) : substr($text, $start, $length);
    }

    private function safeStrlen(string $text): int {
        return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    }

    /**
     * Trims recent conversation history compactly to fit comfortably inside fast token limits
     * while preserving entity IDs, names, areas, and context for follow-ups.
     */
    private function buildConversationContext(array $messages, int $maxPriorMessages = 6): array {
        $count = count($messages);
        if ($count <= 1) return [];

        $prior = array_slice($messages, max(0, $count - 1 - $maxPriorMessages), $count - 1);
        $formatted = [];
        foreach ($prior as $m) {
            $role = strtolower(trim((string)($m['role'] ?? 'user')));
            if (!in_array($role, ['user', 'assistant'], true)) continue;
            $rawContent = is_string($m['content'] ?? '') ? (string)$m['content'] : json_encode($m['content'] ?? '', JSON_INVALID_UTF8_SUBSTITUTE);
            $clean = trim((string)preg_replace('/\s+/', ' ', $rawContent));
            if ($clean === '') continue;
            if ($this->safeStrlen($clean) > 650) {
                $clean = $this->safeSubstr($clean, 0, 620) . '... [truncated]';
            }
            $formatted[] = ['role' => $role, 'content' => $clean];
        }
        return $formatted;
    }

    private function parseJsonObjectFromLlm(string $raw): array {
        $clean = trim((string)preg_replace('/<think>.*?<\/think>/si', '', $raw));
        $decoded = json_decode($clean, true);
        if (is_array($decoded)) return $decoded;
        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/si', $clean, $m)) {
            $decoded = json_decode($m[1], true);
            if (is_array($decoded)) return $decoded;
        }
        $firstBrace = strpos($clean, '{');
        $lastBrace = strrpos($clean, '}');
        if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace) {
            $decoded = json_decode(substr($clean, $firstBrace, $lastBrace - $firstBrace + 1), true);
            if (is_array($decoded)) return $decoded;
        }
        return [];
    }

    private function detectNationality(string $query): ?string {
        // Case-sensitive check for US abbreviations so lowercase English pronoun "us" never false-positives
        if (preg_match('/(?<!\w)(?:U\.S\.A\.|U\.S\.|USA|US)(?!\w)/', $query)) {
            return 'United States';
        }
        if (preg_match('/(?<!\w)u\.k\.?(?!\w)/i', $query)) {
            return 'United Kingdom';
        }
        $natMap = [
            'united arab emirates' => 'United Arab Emirates',
            'united kingdom' => 'United Kingdom',
            'great britain' => 'United Kingdom',
            'united states' => 'United States',
            'saudi arabia' => 'Saudi Arabia',
            'south africa' => 'South Africa',
            'south african' => 'South Africa',
            'south korea' => 'South Korea',
            'south korean' => 'South Korea',
            'sri lanka' => 'Sri Lanka',
            'sri lankan' => 'Sri Lanka',
            'singaporean' => 'Singapore',
            'bangladeshi' => 'Bangladesh',
            'philippines' => 'Philippines',
            'switzerland' => 'Switzerland',
            'netherlands' => 'Netherlands',
            'indonesian' => 'Indonesia',
            'portuguese' => 'Portugal',
            'australian' => 'Australia',
            'ukrainian' => 'Ukraine',
            'pakistani' => 'Pakistan',
            'malaysian' => 'Malaysia',
            'brazilian' => 'Brazil',
            'jordanian' => 'Jordan',
            'egyptian' => 'Egypt',
            'lebanese' => 'Lebanon',
            'moroccan' => 'Morocco',
            'tunisian' => 'Tunisia',
            'algerian' => 'Algeria',
            'american' => 'United States',
            'canadian' => 'Canada',
            'scottish' => 'United Kingdom',
            'bangladesh' => 'Bangladesh',
            'indonesia' => 'Indonesia',
            'singapore' => 'Singapore',
            'australia' => 'Australia',
            'bahraini' => 'Bahrain',
            'kuwaiti' => 'Kuwait',
            'emirati' => 'United Arab Emirates',
            'english' => 'United Kingdom',
            'british' => 'United Kingdom',
            'britain' => 'United Kingdom',
            'iranian' => 'Iran',
            'italian' => 'Italy',
            'turkish' => 'Turkey',
            'spanish' => 'Spain',
            'russian' => 'Russia',
            'chinese' => 'China',
            'japanese' => 'Japan',
            'nigerian' => 'Nigeria',
            'filipino' => 'Philippines',
            'swedish' => 'Sweden',
            'norwegian' => 'Norway',
            'belgian' => 'Belgium',
            'austrian' => 'Austria',
            'cypriot' => 'Cyprus',
            'sudanese' => 'Sudan',
            'portugal' => 'Portugal',
            'pakistan' => 'Pakistan',
            'malaysia' => 'Malaysia',
            'germany' => 'Germany',
            'ireland' => 'Ireland',
            'austria' => 'Austria',
            'belgium' => 'Belgium',
            'denmark' => 'Denmark',
            'ukraine' => 'Ukraine',
            'morocco' => 'Morocco',
            'tunisia' => 'Tunisia',
            'algeria' => 'Algeria',
            'bahrain' => 'Bahrain',
            'lebanon' => 'Lebanon',
            'nigeria' => 'Nigeria',
            'indian' => 'India',
            'syrian' => 'Syria',
            'french' => 'France',
            'german' => 'Germany',
            'korean' => 'South Korea',
            'qatari' => 'Qatar',
            'polish' => 'Poland',
            'danish' => 'Denmark',
            'nepali' => 'Nepal',
            'kenyan' => 'Kenya',
            'canada' => 'Canada',
            'france' => 'France',
            'greece' => 'Greece',
            'jordan' => 'Jordan',
            'turkey' => 'Turkey',
            'russia' => 'Russia',
            'brazil' => 'Brazil',
            'kuwait' => 'Kuwait',
            'poland' => 'Poland',
            'sweden' => 'Sweden',
            'norway' => 'Norway',
            'cyprus' => 'Cyprus',
            'saudi' => 'Saudi Arabia',
            'greek' => 'Greece',
            'swiss' => 'Switzerland',
            'dutch' => 'Netherlands',
            'irish' => 'Ireland',
            'omani' => 'Oman',
            'iraqi' => 'Iraq',
            'india' => 'India',
            'syria' => 'Syria',
            'egypt' => 'Egypt',
            'china' => 'China',
            'italy' => 'Italy',
            'spain' => 'Spain',
            'japan' => 'Japan',
            'qatar' => 'Qatar',
            'nepal' => 'Nepal',
            'kenya' => 'Kenya',
            'sudan' => 'Sudan',
            'iran' => 'Iran',
            'oman' => 'Oman',
            'iraq' => 'Iraq',
            'uae' => 'United Arab Emirates',
            'uk' => 'United Kingdom',
        ];
        foreach ($natMap as $needle => $canon) {
            if (preg_match('/\b' . preg_quote($needle, '/') . '\b/i', $query)) {
                return $canon;
            }
        }
        return null;
    }

    private function stripAreaNamesFromText(string $text, array $areaMatchers): string {
        $t = trim($text, " \t\n\r\0\x0B\"'.,");
        if ($t === '') return '';

        $allAreaTokens = ['dubai', 'uae', 'the dubai'];
        foreach ($areaMatchers as $canonArea => $needles) {
            $allAreaTokens[] = strtolower($canonArea);
            foreach ($needles as $nd) {
                $allAreaTokens[] = strtolower($nd);
            }
        }
        $allAreaTokens = array_values(array_unique(array_filter($allAreaTokens)));
        usort($allAreaTokens, fn($a, $b) => strlen($b) <=> strlen($a));

        $noiseTokens = [
            'bitrix', 'bitrix crm', 'crm', 'owners_data', 'canonical_owners',
            'master_leads_v2', 'supabase', 'database', 'table', 'csv', 'all', 'any'
        ];
        $lower = strtolower($t);
        if (in_array($lower, $allAreaTokens, true) || in_array($lower, $noiseTokens, true)) {
            return '';
        }

        // Strip leading community prefix (e.g. "Dubai Marina Princess Tower" -> "Princess Tower")
        foreach ($allAreaTokens as $tok) {
            $qTok = preg_quote($tok, '/');
            if (preg_match('/^' . $qTok . '(?:\'s)?[\s,:\-]+(.+)$/i', $t, $m)) {
                $t = trim($m[1], " \t\n\r\0\x0B\"'.,");
                break;
            }
        }

        // Strip trailing "in/at <Community>" qualifier (e.g. "Five at Palm Jumeirah" -> "Five")
        foreach ($allAreaTokens as $tok) {
            $qTok = preg_quote($tok, '/');
            if (preg_match('/^(.+?)\s+(?:at|in)\s+' . $qTok . '$/i', $t, $m)) {
                $t = trim($m[1], " \t\n\r\0\x0B\"'.,");
                break;
            }
        }
        $t = preg_replace('/\s+dubai$/i', '', $t);
        $t = trim((string)$t, " \t\n\r\0\x0B\"'.,");
        if ($t === '') return '';

        $lowerAfter = strtolower($t);
        if (in_array($lowerAfter, $allAreaTokens, true) || in_array($lowerAfter, $noiseTokens, true)) {
            return '';
        }
        return $t;
    }

    private function extractNamedBuildingsFromComparison(string $query, array $areaMatchers): array {
        if (!preg_match('/\b(compare|vs\.?|versus)\b/i', $query)) {
            return [];
        }
        if (preg_match('/\b(vapi_call_logs|assistantid|owners_data|verified_owners_data|canonical_owners|workflow|data\s+catalog|ready\s+vs\.?\s+off-?plan)\b/i', $query)) {
            return [];
        }
        $span = '';
        if (preg_match('/\bbetween\s+(.+?)(?=\s+(?:across|in\s+terms|side-by-side|with|showing|for\b|ranked\s+by|ordered\s+by)\b|\?|\.|,|$)/i', $query, $m)) {
            $span = $m[1];
        } elseif (preg_match('/\bcompare\s+(?:the\s+)?(.+?)(?=\s+(?:across|in\s+terms|side-by-side|with|showing|for\b|ranked\s+by|ordered\s+by)\b|\?|\.|,|$)/i', $query, $m)) {
            $span = $m[1];
        }
        if ($span === '') return [];

        $span = preg_replace('/^(?:building\s+360(?:\s+intelligence)?\s+dossiers?\s+(?:for|of)\s+|buildings?\s+|towers?\s+|properties\s+|dld\s+benchmarks?\s+(?:for|of)\s+)/i', '', trim($span));
        $parts = preg_split('/\s+(?:vs\.?|versus|and)\s+|\s*,\s*/i', trim((string)$span));
        $buildings = [];
        foreach ($parts as $p) {
            $clean = trim($p, " \t\n\r\0\x0B\"'.,");
            if ($clean === '' || strlen($clean) < 2) continue;
            if (preg_match('/^(?:\d[\d,\.]*|aed\s*[\d,\.]+|\d{4}-\d{2}-\d{2})$/i', $clean)) continue;
            if (preg_match('/^(?:psf|yield|price|prices|rent|rents|rental|rentals|sales|transactions|units|bedrooms|coverage|ready|off-plan|offplan|benchmark|benchmarks|dossier|dossiers|intelligence)$/i', $clean)) continue;
            $clean = $this->stripAreaNamesFromText($clean, $areaMatchers);
            if ($clean !== '') {
                $buildings[] = $clean;
            }
        }
        $buildings = array_values(array_unique($buildings));
        return count($buildings) >= 2 ? array_slice($buildings, 0, 4) : [];
    }

    private function extractBuilding360Target(string $query): ?string {
        if (preg_match('/(?:building\s+360(?:\s+intelligence)?(?:\s+dossier)?|building\s+dossier|dossier)\s+(?:for|of|on)\s+[\'"]?([A-Za-z0-9\s\-\.\'&\/]+?)[\'"]?(?=\s+(?:with|including|showing|and\s+(?:also|with|recent|summarize|check|list|fetch|pull|get|show)|\(|\?|,\s|$)|\s*\(|\s*$)/i', $query, $m)) {
            $target = trim($m[1], " \t\n\r\0\x0B\"'.,");
            if ($target !== '' && !preg_match('/^(?:the\s+building|this\s+building|that\s+building|building|it|its\s+building)$/i', $target)) {
                return $target;
            }
        }
        return null;
    }

    private function extractBenchmarkBuildings(string $query, array $areaMatchers): array {
        if (!preg_match('/(?:building\s+benchmarks?|market_building_benchmarks(?:_v1)?|dld\s+(?:building\s+)?benchmarks?)\s+(?:for|of|on)\s+(.+?)(?=,|\s+(?:showing|including|with|across|in\s+terms|ordered|ranked)\b|\?|\.|$)/i', $query, $m)) {
            return [];
        }
        $parts = preg_split('/\s+(?:vs\.?|versus|and)\s+|\s*,\s*/i', trim($m[1]));
        $buildings = [];
        foreach ($parts as $p) {
            $clean = $this->stripAreaNamesFromText($p, $areaMatchers);
            if ($clean !== '' && strlen($clean) >= 2) {
                $buildings[] = $clean;
            }
        }
        return array_values(array_unique($buildings));
    }

    private function extractOwnerBuildingFilter(string $query, array $areaMatchers): ?string {
        if (preg_match('/\bspecifically\s+in\s+([A-Za-z0-9\s\-\.\'&\/]+?)(?=\s+(?:with|who|where|having|matching|and\s+(?:show|list|return|include|provide))\b|\?|,|$)/i', $query, $m)) {
            $parts = preg_split('/\s+or\s+|,/i', trim($m[1]));
            $cleaned = [];
            foreach ($parts as $p) {
                $c = $this->stripAreaNamesFromText($p, $areaMatchers);
                if ($c !== '') {
                    $cleaned[] = $c;
                }
            }
            if (!empty($cleaned)) {
                return implode(' or ', array_values(array_unique($cleaned)));
            }
        }
        if (preg_match('/(?i:\bin\s+(?:the\s+)?)([A-Z][A-Za-z0-9\s\-\.\'&\/]{2,60}?)(?=\s+(?:who|with|matching|filtered|where|having|and\s+(?:show|list|return|include|provide)|for\s+\d)\b|\?|,|$)/', $query, $m)) {
            $c = $this->stripAreaNamesFromText($m[1], $areaMatchers);
            if ($c !== '') {
                return $c;
            }
        }
        return null;
    }

    // Heuristic Intent Planner: Deterministic fallback when LLMs are unavailable AND preserves direct-test contracts
    public function generateHeuristicPlan(string $query, array $domains, array $tools): array {
        $q = strtolower(trim($query));

        // 0. Guard strictly subjective/personal chatter
        if (preg_match('/\b(cute|handsome|pretty|marry|love me|joke|riddle|favorite color|sing a song)\b/i', $q)) {
            return [
                'plan_summary' => 'Conversational off-topic query handled directly',
                'tasks' => [],
                'direct_response' => "I am Maya AI, the operations assistant for A-Squared Real Estate in Dubai. Let's keep things focused on properties, owners, DLD market intelligence, calls, leads, or CRM workflows—how can I assist you today?"
            ];
        }

        // Greeting check
        if (preg_match('/^(hi|hello|hey|good morning|good afternoon|good evening|who are you|help|what can you do|thanks|thank you)[\s\.\?!]*$/i', $q)) {
            return [
                'plan_summary' => 'Conversational greeting handled directly',
                'tasks' => [],
                'direct_response' => 'Hello. I am Maya AI, the executive operations assistant for A-Squared Real Estate in Dubai. You can ask me anything about verified property owners, investor portfolios, building 360 dossiers, DLD sales & rental yields, Vapi call recordings & transcripts, Master Leads V2 funnel, Bayut inbound enquiries, team members, or workflows.'
            ];
        }

        $allAreas = [];
        $areaMatchers = [
            'Dubai Marina' => ['dubai marina', 'marsa dubai'],
            'Business Bay' => ['business bay'],
            'Downtown Dubai' => ['downtown dubai', 'downtown'],
            'JVC' => ['jvc', 'jumeirah village circle'],
            'Palm Jumeirah' => ['palm jumeirah', 'palm'],
            'Dubai Hills Estate' => ['dubai hills'],
            'JLT' => ['jlt', 'jumeirah lake towers', 'jumeirah lakes towers', 'al thanyah fifth'],
            'Dubai Creek Harbour' => ['creek harbour', 'dubai creek'],
            'Arjan' => ['arjan'],
            'Dubai South' => ['dubai south'],
            'Arabian Ranches' => ['arabian ranches', 'wadi al safa 5'],
            'MBR City' => ['mbr city', 'mohammed bin rashid city'],
            'Al Furjan' => ['al furjan']
        ];
        foreach ($areaMatchers as $canonArea => $needles) {
            foreach ($needles as $nd) {
                if (strpos($q, $nd) !== false) {
                    $allAreas[] = $canonArea;
                    break;
                }
            }
        }
        $allAreas = array_values(array_unique($allAreas));
        $area = $allAreas[0] ?? null;

        $tasks = [];

        // 1. CRM Mutation / Assignment (High-Impact Guardrail — NEVER match read-only bitrix_synced filter queries!)
        $isReadOnlyBitrixFilter = preg_match('/\b(bitrix_synced|already synced|not yet synced|not synced|synced to bitrix|synced true|synced false)\b/i', $q);
        if (!$isReadOnlyBitrixFilter && (preg_match('/\b(push|assign|transfer|send|add|move)\b.*\b(bitrix|crm|vikram|melanie)\b/i', $q) || preg_match('/\b(push|assign)\b.*\b(lead|owner)\b/i', $q))) {
            $leadId = 'LEAD-1763175';
            if (preg_match('/(LEAD-\d+|OWN-\d+|\b\d{6,8}\b)/i', $query, $m)) {
                $leadId = $m[1];
            }
            $agent = stripos($query, 'melanie') !== false ? 'Melanie' : 'Vikram';
            $tasks[] = [
                'id' => 'task_1',
                'tool' => 'push_to_bitrix_crm',
                'inputs' => ['lead_id' => $leadId, 'assigned_agent' => $agent],
                'depends_on' => []
            ];
            return ['plan_summary' => 'Prepare Bitrix24 CRM lead assignment under High-Impact Guardrail', 'tasks' => $tasks, 'direct_response' => null];
        }

        // 2a. Semantic Call Transcript Workflow Scan (MUST precede n8n workflow rule!)
        if (stripos($q, 'semantic') !== false || (stripos($q, 'workflow') !== false && (stripos($q, 'call') !== false || stripos($q, 'transcript') !== false || stripos($q, 'objection') !== false) && stripos($q, 'n8n') === false)) {
            $wfInputs = ['min_duration' => 25];
            if (preg_match_all('/\b(\d{4}-\d{2}-\d{2})\b/', $query, $dm) && count($dm[1]) >= 2) {
                $wfInputs['date_from'] = $dm[1][0];
                $wfInputs['date_to'] = $dm[1][1];
            }
            if (preg_match('/(?:min_duration|duration\s*(?:>=|at least|minimum)?)\s*(\d+)/i', $query, $durM)) {
                $wfInputs['min_duration'] = (int)$durM[1];
            }
            if ($area !== null) {
                $wfInputs['master_area'] = $area;
            }
            $tasks[] = ['id' => 'task_1', 'tool' => 'search_calls_semantic_workflow', 'inputs' => $wfInputs, 'depends_on' => []];
            return ['plan_summary' => 'Execute semantic voice call transcript workflow scan', 'tasks' => $tasks, 'direct_response' => null];
        }

        // 2. Workflows & Automations (n8n only)
        if (stripos($q, 'workflow') !== false || stripos($q, 'n8n') !== false) {
            $tasks[] = ['id' => 'task_1', 'tool' => 'list_workflows', 'inputs' => [], 'depends_on' => []];
            $tasks[] = ['id' => 'task_2', 'tool' => 'get_workflow_health', 'inputs' => ['filter' => 'all'], 'depends_on' => ['task_1']];
            return ['plan_summary' => 'Audit n8n automation pipelines, executions and health', 'tasks' => $tasks, 'direct_response' => null];
        }

        // 2b. Daily Call Audit Report (Strictly for telephony voice call audits)
        if (stripos($q, 'daily call audit') !== false || stripos($q, 'daily audit') !== false || stripos($q, 'call audit') !== false || (stripos($q, 'audit') !== false && (stripos($q, 'call') !== false || stripos($q, 'phone') !== false || stripos($q, 'telephony') !== false))) {
            $auditIn = ['date' => 'latest'];
            if (stripos($q, 'list all') !== false || stripos($q, 'available') !== false) $auditIn['date'] = 'list';
            elseif (stripos($q, 'today') !== false) $auditIn['date'] = 'today';
            elseif (preg_match('/\b(\d{4}-\d{2}-\d{2})\b/', $query, $dm)) $auditIn['date'] = $dm[1];
            if (stripos($q, 'drops') !== false) $auditIn['category'] = 'drops';
            $tasks[] = ['id' => 'task_1', 'tool' => 'get_daily_audit_report', 'inputs' => $auditIn, 'depends_on' => []];
            return ['plan_summary' => 'Retrieve verified daily call audit report', 'tasks' => $tasks, 'direct_response' => null];
        }

        // 2b.5 Vapi assistantId queries on vapi_call_logs (MUST precede fetch_call_transcripts_batch!)
        if (stripos($q, 'vapi_call_logs') !== false || stripos($q, 'assistantid') !== false) {
            if (preg_match_all('/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i', $query, $aidMatches)) {
                $aids = array_values(array_unique($aidMatches[0]));
                if (count($aids) >= 2) {
                    foreach (array_slice($aids, 0, 3) as $idx => $aid) {
                        $tasks[] = [
                            'id' => 'task_' . ($idx + 1),
                            'tool' => 'query_supabase_table',
                            'inputs' => [
                                'table' => 'vapi_call_logs',
                                'select' => 'id,assistantId,customer_name,customer_phone,duration_seconds,status,created_at',
                                'filters' => [['column' => 'assistantId', 'op' => 'eq', 'value' => $aid]],
                                'order_by' => 'created_at.desc.nullslast',
                                'limit' => 25
                            ],
                            'depends_on' => []
                        ];
                    }
                    return ['plan_summary' => 'Compare Vapi call logs across assistant IDs', 'tasks' => $tasks, 'direct_response' => null];
                } elseif (count($aids) === 1) {
                    $clIn = ['assistant_id' => $aids[0], 'limit' => 20];
                    if (preg_match('/(?:duration\s*(?:>=|at least|minimum)?)\s*(\d+)/i', $query, $dm)) {
                        $clIn['min_duration'] = (int)$dm[1];
                    }
                    $tasks[] = ['id' => 'task_1', 'tool' => 'list_call_logs', 'inputs' => $clIn, 'depends_on' => []];
                    return ['plan_summary' => 'List Vapi call logs filtered by assistantId', 'tasks' => $tasks, 'direct_response' => null];
                }
            }
        }

        // 2c. Batch Call Transcripts (multiple UUIDs or batch-fetch)
        if (preg_match_all('/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i', $query, $uuidMatches) && (count($uuidMatches[0]) >= 2 || stripos($q, 'batch') !== false)) {
            $tasks[] = ['id' => 'task_1', 'tool' => 'fetch_call_transcripts_batch', 'inputs' => ['call_ids' => array_values(array_unique($uuidMatches[0]))], 'depends_on' => []];
            return ['plan_summary' => 'Batch-fetch call transcripts for evaluation', 'tasks' => $tasks, 'direct_response' => null];
        }

        // 2d. Voice Agent Analytics (MUST precede leads pipeline rule!)
        if (stripos($q, 'voice agent analytics') !== false || stripos($q, 'telephony analytics') !== false || stripos($q, 'get_voice_agent_analytics') !== false) {
            $scope = stripos($q, 'today') !== false ? 'today' : 'overall';
            $tasks[] = ['id' => 'task_1', 'tool' => 'get_voice_agent_analytics', 'inputs' => ['scope' => $scope], 'depends_on' => []];
            return ['plan_summary' => 'Calculate live voice agent telephony analytics', 'tasks' => $tasks, 'direct_response' => null];
        }

        // 2d.5 Call Logs List / Search (MUST precede Direct Call Recording and Owners!)
        if (preg_match('/\bcall\s*logs?\b|\brecorded\s+voice\s+calls?\b|\bvoice\s+calls?\s+in\s+vapi_call_logs\b/i', $q)) {
            $clIn = ['limit' => 20];
            if (preg_match_all('/\b(\d{4}-\d{2}-\d{2})\b/', $query, $dm)) {
                $clIn['date_from'] = $dm[1][0];
                $clIn['date_to'] = $dm[1][1] ?? $dm[1][0];
            }
            if (preg_match('/(?:min_duration|minimum duration|duration\s*(?:>=|at least|minimum)?)\s*(\d+)/i', $query, $durM)) {
                $clIn['min_duration'] = (int)$durM[1];
            }
            if (stripos($q, 'has_recording') !== false || stripos($q, 'recorded') !== false || stripos($q, 'playable') !== false) {
                $clIn['has_recording'] = true;
            }
            if (preg_match('/keyword\s+[\'"]([^\'"]+)[\'"]/i', $query, $kwM)) {
                $clIn['keyword'] = trim($kwM[1]);
            }
            if (preg_match('/assistantId\s+([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})/i', $query, $aidM)) {
                $clIn['assistant_id'] = $aidM[1];
            }
            $tasks[] = ['id' => 'task_1', 'tool' => 'list_call_logs', 'inputs' => $clIn, 'depends_on' => []];
            return ['plan_summary' => 'List and filter Vapi call logs', 'tasks' => $tasks, 'direct_response' => null];
        }

        // 2e. Direct Call Recording / Telephony Audio Request
        if ((stripos($q, 'recording') !== false || stripos($q, 'call audio') !== false || stripos($q, 'audio') !== false || stripos($q, 'call intelligence') !== false) && stripos($q, 'has_recording') === false) {
            $ciInputs = [];
            $queryNoDates = (string)preg_replace('/\b\d{4}-\d{2}-\d{2}\b/', '', $query);
            if (preg_match('/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i', $query, $um)) {
                $ciInputs['call_id'] = $um[0];
            } elseif (preg_match('/(LEAD-\d+|OWN-\d+)/i', $query, $lm)) {
                $ciInputs['lead_id'] = strtoupper($lm[1]);
            } elseif (preg_match('/(\+?\d[\d\-\s]{8,14}\d)/', $queryNoDates, $pm)) {
                $ciInputs['phone'] = preg_replace('/[^\d+]/', '', $pm[1]);
            } else {
                $ciInputs['latest'] = true;
                $ciInputs['offset'] = (stripos($q, 'another') !== false || stripos($q, 'second') !== false || stripos($q, 'next') !== false) ? 1 : 0;
            }
            $tasks[] = ['id' => 'task_1', 'tool' => 'get_lead_call_intelligence', 'inputs' => $ciInputs, 'depends_on' => []];
            return ['plan_summary' => 'Retrieve verified telephony call recording', 'tasks' => $tasks, 'direct_response' => null];
        }

        // 2f. Explicit Omni-Search
        if (stripos($q, 'omni-search') !== false || stripos($q, 'omni_search') !== false || stripos($q, 'omnisearch') !== false) {
            $oq = $query;
            if (preg_match('/for\s+(.+?)(?:\s+and\s+summarize|\s*$)/i', $query, $om)) {
                $oq = trim($om[1]);
            }
            $tasks[] = ['id' => 'task_1', 'tool' => 'omni_search', 'inputs' => ['query' => $oq], 'depends_on' => []];
            return ['plan_summary' => 'Execute cross-entity OmniSearch', 'tasks' => $tasks, 'direct_response' => null];
        }

        // 2g. Explicit Owner/Lead ID lookup (OWN-xxx, LEAD-xxx, DEED-OWN-xxx, EID-xxx) + optional Building 360 cross-reference
        if (preg_match('/\b(DEED-OWN-[A-Z0-9-]+|EID-[A-Z0-9-]+|OWN-\d+|LEAD-\d+)\b/i', $query, $idM)) {
            $entityId = strtoupper($idM[1]);
            $tasks[] = ['id' => 'task_1', 'tool' => 'get_lead_details', 'inputs' => ['lead_id' => $entityId], 'depends_on' => []];
            if (stripos($q, 'building 360') !== false || stripos($q, 'dossier') !== false || stripos($q, 'cross-reference') !== false) {
                $explicitBld = $this->extractBuilding360Target($query);
                $bldName = $explicitBld !== null
                    ? $explicitBld
                    : ['$ref' => 'task_1', 'path' => 'building_name', 'fallback' => null];
                $tasks[] = ['id' => 'task_2', 'tool' => 'get_building_360', 'inputs' => ['building_name' => $bldName], 'depends_on' => ['task_1']];
            }
            return ['plan_summary' => 'Look up owner/lead details and building cross-reference', 'tasks' => $tasks, 'direct_response' => null];
        }

        // 3. Bayut / WhatsApp Inbound Enquiries
        if (stripos($q, 'bayut') !== false || stripos($q, 'enquiry') !== false || stripos($q, 'enquiries') !== false || stripos($q, 'whatsapp') !== false) {
            $tasks[] = ['id' => 'task_1', 'tool' => 'search_inbound_enquiries', 'inputs' => ['source' => 'all', 'limit' => 10], 'depends_on' => []];
            return ['plan_summary' => 'Search Bayut inbound enquiries and WhatsApp logs', 'tasks' => $tasks, 'direct_response' => null];
        }

        // 4. Leads V2 Funnel / Qualified / Pipeline
        if (stripos($q, 'qualified') !== false || stripos($q, 'needs_human') !== false || stripos($q, 'funnel') !== false || stripos($q, 'pipeline') !== false || stripos($q, 'master_leads') !== false) {
            $stage = stripos($q, 'qualified') !== false ? 'qualified' : (stripos($q, 'human') !== false ? 'needs_human' : 'summary');
            $tasks[] = ['id' => 'task_1', 'tool' => 'get_leads_pipeline_overview', 'inputs' => ['stage' => $stage, 'limit' => 10], 'depends_on' => []];
            return ['plan_summary' => 'Inspect Master Leads V2 qualification pipeline', 'tasks' => $tasks, 'direct_response' => null];
        }

        // 4b. Dynamic market_area_benchmarks_v1, Community Overview & Building Dossiers / Benchmarks (MUST precede generic DLD!)
        if (stripos($q, 'market_area_benchmarks_v1') !== false) {
            $ord = stripos($q, 'yoy') !== false ? 'yoy_change_pct.desc.nullslast' : 'implied_gross_yield_pct.desc.nullslast';
            $qIn = ['table' => 'market_area_benchmarks_v1', 'order_by' => $ord, 'limit' => 10];
            if (preg_match('/at\s+least\s+([\d,]+)\s+(?:total\s+)?sales/i', $query, $sm)) {
                $qIn['filters'] = [['column' => 'sales_count_total', 'op' => 'gte', 'value' => str_replace(',', '', $sm[1])]];
            }
            $tasks[] = ['id' => 'task_1', 'tool' => 'query_supabase_table', 'inputs' => $qIn, 'depends_on' => []];
            return ['plan_summary' => 'Query market_area_benchmarks_v1 rankings', 'tasks' => $tasks, 'direct_response' => null];
        }
        if (stripos($q, 'community overview') !== false) {
            $tasks[] = ['id' => 'task_1', 'tool' => 'get_community_overview', 'inputs' => ['community' => $area ?: 'Business Bay'], 'depends_on' => []];
            return ['plan_summary' => 'Retrieve community overview and DLD benchmarks', 'tasks' => $tasks, 'direct_response' => null];
        }
        if (stripos($q, 'market_building_benchmarks') !== false || stripos($q, 'building benchmarks') !== false || stripos($q, 'dld building benchmarks') !== false) {
            $bmIn = ['dataset' => 'benchmarks', 'limit' => 10];
            if (preg_match('/\btop\s+(\d+)\b/i', $query, $tm)) {
                $bmIn['limit'] = max(1, min((int)$tm[1], 25));
            }
            $bmBlds = $this->extractBenchmarkBuildings($query, $areaMatchers);
            if (!empty($bmBlds)) {
                $bmIn['building'] = implode(', ', $bmBlds);
            } elseif ($area !== null) {
                $bmIn['area'] = $area;
            }
            $tasks[] = ['id' => 'task_1', 'tool' => 'search_dld_transactions', 'inputs' => $bmIn, 'depends_on' => []];
            return ['plan_summary' => 'Query DLD building market benchmarks', 'tasks' => $tasks, 'direct_response' => null];
        }
        if (count($allAreas) >= 2 && (stripos($q, 'compare') !== false || stripos($q, 'rank') !== false || stripos($q, 'off-plan') !== false || stripos($q, 'offplan') !== false || stripos($q, 'benchmark') !== false || stripos($q, 'yield') !== false || stripos($q, 'psf') !== false)) {
            foreach (array_slice($allAreas, 0, 4) as $idx => $aItem) {
                $tasks[] = ['id' => 'task_' . ($idx + 1), 'tool' => 'get_market_statistics', 'inputs' => ['area' => $aItem], 'depends_on' => []];
            }
            return ['plan_summary' => 'Compare DLD market statistics across requested communities', 'tasks' => $tasks, 'direct_response' => null];
        }
        $compBuildings = $this->extractNamedBuildingsFromComparison($query, $areaMatchers);
        if (count($compBuildings) >= 2) {
            foreach ($compBuildings as $idx => $bItem) {
                $tasks[] = ['id' => 'task_' . ($idx + 1), 'tool' => 'get_building_360', 'inputs' => ['building_name' => $bItem], 'depends_on' => []];
            }
            return ['plan_summary' => 'Compare Building 360 intelligence dossiers', 'tasks' => $tasks, 'direct_response' => null];
        }
        if (stripos($q, 'building 360') !== false || stripos($q, 'building dossier') !== false || preg_match('/\bdossier\s+(?:for|of|on)\b/i', $q)) {
            $bMatch = $this->extractBuilding360Target($query);
            if ($bMatch !== null && $bMatch !== '') {
                $tasks[] = ['id' => 'task_1', 'tool' => 'get_building_360', 'inputs' => ['building_name' => $bMatch], 'depends_on' => []];
                if (stripos($q, 'rental') !== false || stripos($q, 'rent') !== false) {
                    $rentIn = ['dataset' => 'rentals', 'limit' => 10];
                    if ($area !== null) $rentIn['area'] = $area;
                    else $rentIn['building'] = $bMatch;
                    $tasks[] = ['id' => 'task_2', 'tool' => 'search_dld_transactions', 'inputs' => $rentIn, 'depends_on' => []];
                }
                return ['plan_summary' => 'Retrieve building 360 intelligence dossier', 'tasks' => $tasks, 'direct_response' => null];
            }
        }

        // 5. DLD Transactions / Rentals / Yields
        if (stripos($q, 'transaction') !== false || stripos($q, 'dld') !== false || stripos($q, 'rent') !== false || stripos($q, 'yield') !== false || stripos($q, 'roi') !== false || stripos($q, 'dubai_sales') !== false || stripos($q, 'dubai_rentals') !== false || stripos($q, 'asq_transactions') !== false) {
            $explicitTxQuery = stripos($q, 'asq_transactions') !== false || stripos($q, 'dubai_sales') !== false || stripos($q, 'dubai_rentals') !== false || stripos($q, 'dataset sales') !== false || stripos($q, 'dataset rentals') !== false || stripos($q, 'rental contracts') !== false || stripos($q, 'transactions') !== false || preg_match('/\b\d{4}-\d{2}-\d{2}\b/', $query);
            if ($area && !$explicitTxQuery && (stripos($q, 'yield') !== false || stripos($q, 'average') !== false || stripos($q, 'stat') !== false || stripos($q, 'benchmark') !== false)) {
                $msIn = ['area' => $area];
                if (stripos($q, 'studio') !== false) $msIn['bedrooms'] = 0;
                elseif (preg_match('/(\d+)\s*-?\s*bed/i', $q, $bm)) $msIn['bedrooms'] = (int)$bm[1];
                $tasks[] = ['id' => 'task_1', 'tool' => 'get_market_statistics', 'inputs' => $msIn, 'depends_on' => []];
            } else {
                $ds = (stripos($q, 'dubai_rentals') !== false || stripos($q, 'rental') !== false || stripos($q, 'rent') !== false) ? 'rentals' : ((stripos($q, 'dubai_sales') !== false || stripos($q, 'dataset sales') !== false || stripos($q, 'historical') !== false) ? 'sales' : 'recent');
                $txIn = ['dataset' => $ds, 'limit' => 10];
                if ($area !== null) $txIn['area'] = $area;
                if (stripos($q, 'studio') !== false) $txIn['bedrooms'] = 'Studio';
                elseif (preg_match('/(\d+)\s*-?\s*bed/i', $q, $bm)) $txIn['bedrooms'] = $bm[1];
                if (stripos($q, 'villa') !== false) $txIn['property_type'] = 'Villa';
                if (preg_match_all('/\b(\d{4}-\d{2}-\d{2})\b/', $query, $dm)) {
                    $txIn['date_from'] = $dm[1][0];
                    if (isset($dm[1][1])) $txIn['date_to'] = $dm[1][1];
                }
                if (preg_match('/between\s+(?:aed\s*)?([\d,]+)\s+and\s+(?:aed\s*)?([\d,]+)/i', $query, $pm)) {
                    $txIn['min_price'] = (int)str_replace(',', '', $pm[1]);
                    $txIn['max_price'] = (int)str_replace(',', '', $pm[2]);
                } elseif (preg_match('/at\s+least\s+(?:aed\s*)?([\d,]+)/i', $query, $pm)) {
                    $txIn['min_price'] = (int)str_replace(',', '', $pm[1]);
                }
                $tasks[] = ['id' => 'task_1', 'tool' => 'search_dld_transactions', 'inputs' => $txIn, 'depends_on' => []];
            }
            return ['plan_summary' => 'Query Dubai Land Department transactions and benchmarks', 'tasks' => $tasks, 'direct_response' => null];
        }

        // 6. Cross-Domain Owners / Canonical Investors / Export / Calls
        $isBuildingDirQuery = stripos($q, 'canonical building') !== false || stripos($q, 'buildings directory') !== false || stripos($q, 'contact coverage') !== false || stripos($q, 'commercial properties') !== false;
        $wantsCanonical = !$isBuildingDirQuery && (stripos($q, 'canonical') !== false || stripos($q, 'investor') !== false || stripos($q, 'portfolio') !== false);
        $wantsOwners = !$isBuildingDirQuery && (stripos($q, 'owner') !== false || stripos($q, 'lead') !== false || preg_match('/\bwho\s+owns\b|\bunit\s*(?:#|no\.?|number)?\s*\d+/i', $q) || $wantsCanonical);
        $wantsCall = (bool)preg_match('/\bcalls?\b|\btranscripts?\b/i', $q) && stripos($q, 'call id') === false && stripos($q, 'call log') === false;
        $wantsExport = stripos($q, 'export') !== false || stripos($q, 'csv') !== false || stripos($q, 'download') !== false;

        $detectedNat = $this->detectNationality($query);

        if ($wantsExport && !$wantsCall && stripos($q, 'owner') !== false) {
            $expInputs = ['has_phone' => true, 'limit' => 25];
            if ($area !== null) $expInputs['area'] = $area;
            if ($detectedNat !== null) $expInputs['nationality'] = $detectedNat;
            $expBld = $this->extractOwnerBuildingFilter($query, $areaMatchers);
            if ($expBld !== null) $expInputs['building'] = $expBld;
            $tasks[] = ['id' => 'task_1', 'tool' => 'export_owners_data', 'inputs' => $expInputs, 'depends_on' => []];
            return ['plan_summary' => 'Export filtered owner records to CSV', 'tasks' => $tasks, 'direct_response' => null];
        }

        if ($wantsCanonical) {
            $canInputs = ['limit' => 20];
            if ($area !== null) $canInputs['area'] = $area;
            if ($detectedNat !== null) $canInputs['nationality'] = $detectedNat;
            if (stripos($q, 'phone') !== false) $canInputs['has_phone'] = true;
            if (preg_match('/(?:top\s+|at\s+least\s+)?([\d,]+)\s+(?:total\s+)?units/i', $query, $um)) {
                $canInputs['min_units'] = (int)str_replace(',', '', $um[1]);
            }
            if (preg_match('/top\s+(\d+)\b/i', $query, $tm) && (int)$tm[1] <= 25) {
                $canInputs['limit'] = (int)$tm[1];
            }
            if (preg_match('/named\s+([A-Za-z0-9_\-]+)/i', $query, $nm)) {
                $canInputs['query'] = trim($nm[1]);
            }
            $tasks[] = ['id' => 'task_1', 'tool' => 'search_canonical_owners', 'inputs' => $canInputs, 'depends_on' => []];
            return ['plan_summary' => 'Search canonical investor portfolios', 'tasks' => $tasks, 'direct_response' => null];
        }

        if ($wantsOwners || ($area && ($wantsCall || $wantsExport))) {
            $ownerInputs = ['limit' => 10];
            if (stripos($q, 'phone') !== false || stripos($q, 'verified') !== false) $ownerInputs['has_phone'] = true;
            if ($area !== null) $ownerInputs['area'] = $area;
            if ($detectedNat !== null) $ownerInputs['nationality'] = $detectedNat;
            $ownBld = $this->extractOwnerBuildingFilter($query, $areaMatchers);
            if ($ownBld !== null) $ownerInputs['building'] = $ownBld;
            if (preg_match('/(\+\d{9,15})/', $query, $phM)) {
                $ownerInputs['query'] = $phM[1];
                unset($ownerInputs['has_phone']);
            } elseif (preg_match('/(?:partial\s+name|named|name\s+matching|matching\s+name)\s+[\'"]?([A-Za-z0-9_\-]+)[\'"]?/i', $query, $pnM)) {
                $ownerInputs['query'] = $pnM[1];
            }
            if (preg_match('/\bunit\s*(?:number|no\.?|#)?\s*([A-Za-z0-9]*\d[A-Za-z0-9\-]*)\b/i', $query, $unitM)) {
                $ownerInputs['unit_number'] = $unitM[1];
            }
            if (preg_match('/(?:up\s+to|top)\s+(\d+)\b/i', $query, $lm) && (int)$lm[1] >= 1 && (int)$lm[1] <= 20) {
                $ownerInputs['limit'] = (int)$lm[1];
            }
            if (stripos($q, 'studio') !== false || strpos($q, '0-bed') !== false) $ownerInputs['bedrooms'] = 0;
            elseif (preg_match('/(\d+)\s*-?\s*bed/i', $q, $bm)) $ownerInputs['bedrooms'] = (int)$bm[1];
            if (stripos($q, 'bitrix_synced false') !== false || stripos($q, 'not yet synced') !== false) $ownerInputs['bitrix_synced'] = false;
            elseif (stripos($q, 'bitrix_synced true') !== false || stripos($q, 'already synced') !== false) $ownerInputs['bitrix_synced'] = true;

            $tasks[] = ['id' => 'task_1', 'tool' => 'search_owners', 'inputs' => $ownerInputs, 'depends_on' => []];
            if ($wantsCall) {
                $tasks[] = ['id' => 'task_2', 'tool' => 'get_lead_call_intelligence', 'inputs' => ['lead_id' => ['$ref' => 'task_1', 'path' => 'records.0.lead_id', 'fallback' => null]], 'depends_on' => ['task_1']];
            }
            if ($wantsExport) {
                $expInputs = ['has_phone' => true, 'limit' => 25];
                if ($area !== null) $expInputs['area'] = $area;
                if ($detectedNat !== null) $expInputs['nationality'] = $detectedNat;
                if ($ownBld !== null) $expInputs['building'] = $ownBld;
                $tasks[] = ['id' => 'task_' . (count($tasks) + 1), 'tool' => 'export_owners_data', 'inputs' => $expInputs, 'depends_on' => ['task_1']];
            }
            return ['plan_summary' => 'Query property owners and outreach intelligence', 'tasks' => $tasks, 'direct_response' => null];
        }

        // 7. Buildings & Market
        if (stripos($q, 'building') !== false || stripos($q, 'tower') !== false || stripos($q, 'commercial') !== false || $area) {
            if (stripos($q, 'stat') !== false || stripos($q, 'price') !== false || stripos($q, 'average') !== false) {
                $tasks[] = ['id' => 'task_1', 'tool' => 'get_market_statistics', 'inputs' => ['area' => $area ?: 'Business Bay'], 'depends_on' => []];
            } elseif (stripos($q, 'overview') !== false || stripos($q, 'community') !== false) {
                $tasks[] = ['id' => 'task_1', 'tool' => 'get_community_overview', 'inputs' => ['community' => $area ?: 'Dubai Marina'], 'depends_on' => []];
            } else {
                $bInputs = ['limit' => 10];
                if ($area !== null) $bInputs['master_area'] = $area;
                if (stripos($q, 'commercial') !== false) $bInputs['property_category'] = 'Commercial';
                if (preg_match('/(\d+)\s*(?:total\s*)?units/i', $q, $um)) $bInputs['min_units'] = (int)$um[1];
                $tasks[] = ['id' => 'task_1', 'tool' => 'search_buildings', 'inputs' => $bInputs, 'depends_on' => []];
            }
            return ['plan_summary' => 'Execute building and market intelligence search', 'tasks' => $tasks, 'direct_response' => null];
        }

        // 8. Executive Summary or Employee queries
        if (stripos($q, 'team') !== false || stripos($q, 'staff') !== false || stripos($q, 'employee') !== false) {
            $tasks[] = ['id' => 'task_1', 'tool' => 'get_company_intelligence', 'inputs' => ['scope' => 'team'], 'depends_on' => []];
            return ['plan_summary' => 'Query company staff directory', 'tasks' => $tasks, 'direct_response' => null];
        }

        // 9. Universal Catch-All: OmniSearch + Executive Overview if broad
        if (str_word_count($q) >= 4 && (stripos($q, 'everything') !== false || stripos($q, 'status') !== false || stripos($q, 'overview') !== false || stripos($q, 'business') !== false)) {
            $tasks[] = ['id' => 'task_1', 'tool' => 'get_company_intelligence', 'inputs' => ['scope' => 'executive_summary'], 'depends_on' => []];
            return ['plan_summary' => 'Generate live executive intelligence overview', 'tasks' => $tasks, 'direct_response' => null];
        }

        $tasks[] = ['id' => 'task_1', 'tool' => 'omni_search', 'inputs' => ['query' => $query], 'depends_on' => []];
        return ['plan_summary' => 'Universal cross-entity OmniSearch', 'tasks' => $tasks, 'direct_response' => null];
    }

    private function getSemanticSchemaDictionaryPrompt(): string {
        return <<<SCHEMA
CURATED READ-ONLY POSTGRESQL SCHEMA (Supabase PostgreSQL 15):
- owners_data (3.04M rows - MASSIVE, NO index on master_area! Filter ONLY by building_name, full_name, phone_normalized, assigned_agent, bitrix_id, vendor_source_file, owner_id, lead_id; for area-level owner/Bitrix counts use canonical_owners.primary_area or canonical_buildings.master_area instead!): owner_id, lead_id, canonical_owner_id, full_name, phone_normalized, nationality, master_area, building_name, unit_number, property_category (Residential|Commercial), verified_property_type, verified_bedrooms, verified_size_sqft, verified_purchase_price, verified_purchase_date, bitrix_id, assigned_agent, bitrix_status, is_current_owner, vendor_source_file.
- verified_owners_data_v1 (cleaned owners - MASSIVE, use WHERE): verified_record_id, source_owner_id, canonical_owner_id, full_name_clean, entity_type, phone_normalized, is_dnc_suppressed, nationality_clean, master_area_clean, building_name_clean, unit_number_clean, property_category, dld_matched, verified_purchase_price, verified_purchase_date, holding_duration_years, verified_size_sqft, verified_bedrooms, purchase_price_psf, bitrix_id, assigned_agent, bitrix_status.
- canonical_owners (785k investors - MASSIVE, use WHERE): canonical_owner_id, full_name, phone_normalized, nationality, primary_building, primary_area, total_units, total_portfolio_valuation, ownership_type, bitrix_id, assigned_agent, bitrix_status.
- canonical_buildings (67.5k): canonical_name, primary_building_name, building_name, master_area, property_category, entity_type, total_units, total_owners, total_contacts, contact_coverage, individual_owners, institutional_owners, dnc_count, dld_matched_count, median_sale_psf, median_rent_psf, implied_gross_yield_pct, yoy_change_pct, sales_count_total, nearest_metro, nearest_landmark.
- market_area_benchmarks_v1 (195 areas): area_name, sales_count_recent, sales_count_total, median_sale_psf, prior_median_sale_psf, yoy_change_pct, ready_sales_count, offplan_sales_count, latest_sale_date, latest_sale_price, rentals_count_recent, median_annual_rent, median_rent_psf, implied_gross_yield_pct.
- market_building_benchmarks_v1 (6.3k): display_name, area_name, sales_count_recent, sales_count_total, median_sale_psf, prior_median_sale_psf, yoy_change_pct, ready_sales_count, offplan_sales_count, median_annual_rent, median_rent_psf, implied_gross_yield_pct, nearest_metro, nearest_mall.
- asq_transactions (33k live 2025-2026 DLD): transaction_id, instance_date (date), area, building, project, group_name, property_type (Unit|Villa|Land|Building), registration_type, rooms (Studio|1 B/R|2 B/R|...), size_sqm, amount_aed, price_sqm_aed.
- dubai_sales (848k - MASSIVE, use WHERE): transaction_id, transaction_date, transaction_year, reg_type, area, project, building, property_type, property_sub_type, usage, bedrooms, size_sqft, price, price_psf.
- dubai_rentals (2.31M - MASSIVE, use WHERE): transaction_date, transaction_year, area, project, property_type, property_sub_type, usage, bedrooms, price, size_sqft, nearest_metro, nearest_mall.
- master_leads_v2 (8.5k): id, full_name, phone_number_normalized, lead_source, source_lead_id, property_reference, property_type, property_location, property_address, property_bedrooms, listing_intent (rent|sell|both|unknown), qualification_status (unqualified|qualified|needs_human|disqualified), qualification_notes, lead_status (exhausted|in_progress|retry_pending|needs_human|invalid|qualified|suppressed|inactive|fresh|completed), call_status (exhausted|calling|retry_pending|inactive|reserved|blocked|completed|never_called), is_suppressed, attempt_count, last_call_outcome, qualified_at, next_eligible_date, whatsapp_status, whatsapp_attempt_count, whatsapp_last_reply_bucket, whatsapp_handoff_reason, created_at, updated_at.
- Views: view_qualified_leads, view_needs_human, view_fresh_leads, view_did_not_answer, view_exhausted_leads, view_suppressed_leads.
- vapi_call_logs (127k): id, started_at, created_at, customer_phone, customer_name, duration_seconds, status (customer-did-not-answer|customer-busy|customer-ended-call|ended|assistant-ended-call|voicemail|silence-timed-out), cost_usd, recording_url, summary, "assistantId" (MUST DOUBLE-QUOTE!), vapi_account (owners|normal), voice_call_status (ALWAYS use ILIKE: 'Awaiting availability%', 'No answer%', 'Create buyers lead%', 'Contacted%').
- voice_agents: agent_id, agent_name, provider_agent_id (joins with vapi_call_logs."assistantId"), is_enabled, max_concurrency.
- call_attempts (32k): id, lead_id, scheduled_call_id, attempt_number, operating_date, calling_window, initiated_at, ended_at, agent_id, outcome, duration_seconds, qualification_result, qualification_notes, callback_requested_for, error_message.
- scheduled_calls (8.5k): id, lead_id, job_type, status, scheduled_at, scheduled_operating_date, scheduled_window, attempt_number, assigned_agent_id, last_error, reschedule_reason, owner_name, phone_number, previous_call_outcome.
- bayut_inbound_enquiries / bayut_chat_messages / bayut_inventory: phone_number_normalized, enquirer_name, portal, listing_reference, qualification_stage, stage, is_agent_or_end_user, budget_expectation, expected_move_in, payment_cheques, bitrix_deal_id, assigned_agent, status, conversation_summary, agent_comment, created_at.
- v2_whatsapp_messages / scheduled_whatsapp_messages / suppression_list: lead_id, phone_number_normalized, direction, message_body, delivery_status, step_number, status, reason, source, created_at.
- real_estate_listings / real_estate_images: id, name, reference, property_type, status (completed|active), price, purpose, bedrooms, building_name, unit_number, community, bitrix_deal_id, bitrix_sync_status, total_images, completed_images.
- asq_crm_quality_reviews (332): lead_id, issues (jsonb), related_lead_ids (jsonb), review_status, first_seen_at, last_seen_at, reviewer_note.
- asq_crm_actions_v1 (27): id, tenant_id, action_key, action_type, entity_ref, state (IMPORTANT: column is "state", NOT "status"!), attempts, provider_ref, created_at, updated_at.
- asq_crm_events_v1: id, source, event_type, occurred_at, status, attempts, result_ref, updated_at.
- asq_automation_runs: id, workflow, status, started_at, completed_at, records_received.
- asq_source_versions: id, dataset, filename, row_count, retrieved_at.
- workflow_events (101k): id, event_type, lead_id, severity, message, created_at.
- support_tickets_v1 / support_ticket_replies_v1: ticket_code, reporter_name, reporter_email, category, priority, subject, page_tab, status, assigned_to_name, resolved_at, created_at.
- dashboard_employees (use for staff/team, NEVER query users/dashboard_users/roles): id, name, email, role, phone, department, status, last_login.
SCHEMA;
    }

    private function generateTier2Sql(string $userQuery, string $analyticalGoal, string $todayStr, string $userRole = 'admin', string $prevSql = '', string $prevError = ''): array {
        $schemaBlock = $this->getSemanticSchemaDictionaryPrompt();
        $retryBlock = '';
        if ($prevError !== '') {
            $retryBlock = "\nPREVIOUS SQL FAILED — FIX THIS EXACT ERROR:\nFailed SQL: {$prevSql}\nDatabase/Policy Error: {$prevError}\n";
        }
        $sysPrompt = "You are the Postgres Read-Only Analytics SQL Generator for A-Squared Real Estate (Supabase PostgreSQL 15).
Today (Dubai): {$todayStr} (Asia/Dubai). Active Role: {$userRole}.

{$schemaBlock}
{$retryBlock}
MANDATORY RULES:
1. Output ONE single read-only SELECT or WITH ... SELECT query (no semicolons, no comments, no DML/DDL).
2. NEVER access users, dashboard_users, password_resets, roles, pg_catalog, information_schema, or columns password/password_hash/lease_token/reset_token.
3. For 785k-3.04M tables (owners_data, verified_owners_data_v1, canonical_owners, dubai_sales, dubai_rentals), ALWAYS include a selective indexed WHERE filter (building_name, master_area, area, full_name, phone_normalized, assigned_agent, bitrix_id, vendor_source_file, transaction_year) or prefer canonical_buildings / market_area_benchmarks_v1 / market_building_benchmarks_v1 / master_leads_v2.
4. In vapi_call_logs, ALWAYS double-quote \"assistantId\". For voice_call_status, ALWAYS use ILIKE ('Awaiting availability%', 'No answer%', 'Create buyers lead%').
5. Expand common Dubai marketing community names alongside official DLD names when filtering areas (e.g. Dubai Marina/Marsa Dubai, Business Bay/Al Khaleej Al Tejari, JVC/Al Barsha South Fourth, Downtown/Burj Khalifa).
6. Include LIMIT <= 100.
OUTPUT STRICT JSON ONLY:
{\"reasoning\":\"brief index/table note\",\"sql\":\"SELECT ...\"}";

        $res = $this->callLlm([
            ['role' => 'system', 'content' => $sysPrompt],
            ['role' => 'user', 'content' => "User Question: {$userQuery}\nAnalytical Goal: {$analyticalGoal}"]
        ], 0.05, ['type' => 'json_object'], 20, ['openai/gpt-oss-120b', 'qwen/qwen3.8-27b', 'openai/gpt-oss-20b']);

        if (($res['status'] ?? 0) !== 200) {
            return ['ok' => false, 'error' => $res['error'] ?? 'Tier 2 SQL generation LLM failed.'];
        }
        $parsed = $this->parseJsonObjectFromLlm((string)($res['data']['choices'][0]['message']['content'] ?? '{}'));
        $sql = trim((string)($parsed['sql'] ?? ''));
        if ($sql === '') {
            return ['ok' => false, 'error' => 'Tier 2 SQL Generator returned empty SQL.'];
        }
        return [
            'ok' => true,
            'sql' => $sql,
            'reasoning' => (string)($parsed['reasoning'] ?? ''),
            'model_used' => $res['model_used'] ?? $this->model
        ];
    }

    /**
     * Checks whether Round 1 produced all-empty/failed read results that warrant an adaptive recovery pass.
     */
    private function shouldRunRecoveryPass(array $executedTasks): bool {
        if (empty($executedTasks)) return false;

        $hasUsefulData = false;
        $hasDiagnosticHint = false;

        foreach ($executedTasks as $t) {
            if (($t['status'] ?? '') === 'blocked') return false; // Never retry blocked mutations
            $out = $t['outputs'] ?? [];
            if (!is_array($out)) continue;

            if (!empty($out['error'])) {
                $hasDiagnosticHint = true;
                continue;
            }
            if (!empty($out['diagnostics'])) {
                $hasDiagnosticHint = true;
            }

            // Check any substantive data presence
            foreach (['records', 'buildings', 'investors', 'calls', 'listings', 'transactions', 'leads', 'rows', 'employees', 'bayut_enquiries', 'bayut_inventory', 'whatsapp_messages', 'candidates_for_llm_evaluation', 'available_audits', 'workflows'] as $arrKey) {
                if (!empty($out[$arrKey]) && is_array($out[$arrKey])) {
                    $hasUsefulData = true;
                    break;
                }
            }
            if (!empty($out['found']) || !empty($out['pdf_url']) || !empty($out['csv_url']) || !empty($out['normalized']) || !empty($out['marketing_description']) || !empty($out['database_scale']) || !empty($out['pipeline_counts']) || !empty($out['dld_area_benchmarks']) || !empty($out['total_count'])) {
                $hasUsefulData = true;
            }
        }

        return !$hasUsefulData || $hasDiagnosticHint;
    }

    /**
     * Compresses verbose tool payloads before passing to LLM so token budgets stay lean (~1000-1500 tokens).
     */
    private function compressTasksForLlm(array $executedTasks, int $maxRowsPerArray = 10): array {
        $slimOwner = function(array $o): array {
            $keep = ['owner_id', 'lead_id', 'full_name', 'nationality', 'building_name', 'unit_number', 'master_area', 'phone_normalized', 'verified_bedrooms', 'verified_purchase_price', 'bitrix_id', 'assigned_agent'];
            $res = [];
            foreach ($keep as $k) {
                if (array_key_exists($k, $o)) $res[$k] = $o[$k];
            }
            return !empty($res) ? $res : array_slice($o, 0, 8, true);
        };

        $compact = [];
        foreach ($executedTasks as $t) {
            $out = $t['outputs'] ?? [];
            if (is_array($out)) {
                $outCopy = [];
                foreach ($out as $k => $v) {
                    if ($k === 'pagination_token' || $k === 'pagination_snapshot') {
                        continue; // noisy internal HMAC hashes
                    }
                    if (($k === 'candidate_owners' || $k === 'matched_owners') && is_array($v)) {
                        $slimmed = array_map(fn($co) => is_array($co) ? $slimOwner($co) : $co, array_slice($v, 0, 5));
                        $outCopy[$k] = $slimmed;
                        if (count($v) > 5) $outCopy[$k . '_total'] = count($v);
                        continue;
                    }
                    if ($k === 'screenshots' && is_array($v)) {
                        $outCopy[$k] = array_slice($v, 0, 45);
                        continue;
                    }
                    if (is_array($v) && array_is_list($v)) {
                        $sliced = count($v) > $maxRowsPerArray ? array_slice($v, 0, $maxRowsPerArray) : $v;
                        foreach ($sliced as &$rowItem) {
                            if (!is_array($rowItem)) continue;
                            if (!empty($rowItem['candidate_owners']) && is_array($rowItem['candidate_owners'])) {
                                $rowItem['candidate_owners'] = array_map(fn($co) => is_array($co) ? $slimOwner($co) : $co, array_slice($rowItem['candidate_owners'], 0, 3));
                            }
                            if (isset($rowItem['transcript_snippet']) && $this->safeStrlen((string)$rowItem['transcript_snippet']) > 1200) {
                                $rowItem['transcript_snippet'] = $this->safeSubstr((string)$rowItem['transcript_snippet'], 0, 1200) . '... [excerpt]';
                            }
                            if (isset($rowItem['summary']) && $this->safeStrlen((string)$rowItem['summary']) > 450) {
                                $rowItem['summary'] = $this->safeSubstr((string)$rowItem['summary'], 0, 450) . '...';
                            }
                        }
                        unset($rowItem);
                        $outCopy[$k] = $sliced;
                        if (count($v) > $maxRowsPerArray) $outCopy[$k . '_truncated_total'] = count($v);
                    } else {
                        $outCopy[$k] = $v;
                    }
                }
                // Trim overly long transcript strings cleanly while keeping URLs and key info
                if (isset($outCopy['call']['transcript']) && $this->safeStrlen((string)$outCopy['call']['transcript']) > 1600) {
                    $outCopy['call']['transcript'] = $this->safeSubstr((string)$outCopy['call']['transcript'], 0, 1600) . '... [excerpt]';
                }
                $out = $outCopy;
            }

            $compact[] = [
                'id' => $t['id'] ?? '',
                'tool' => $t['tool'] ?? '',
                'status' => $t['status'] ?? '',
                'outputs' => $out
            ];
        }
        return $compact;
    }

    private function renderMarkdownTableFromRows(array $rows, int $maxCols = 7): string {
        if (empty($rows) || !is_array($rows[0] ?? null)) return '';
        $allKeys = array_keys($rows[0]);
        if (count($allKeys) > $maxCols) {
            $noisyKeys = ['norm_area_key', 'recent_sales_json', 'recent_rentals_json', 'updated_at', 'transcript'];
            $filteredKeys = array_values(array_filter($allKeys, fn($k) => !in_array($k, $noisyKeys, true)));
            if (count($filteredKeys) >= 3) $allKeys = $filteredKeys;
        }
        $cols = array_slice($allKeys, 0, $maxCols);
        if (empty($cols)) return '';
        $header = '| ' . implode(' | ', $cols) . " |\n| " . implode(' | ', array_fill(0, count($cols), ':---')) . " |\n";
        $body = '';
        foreach (array_slice($rows, 0, 20) as $r) {
            if (!is_array($r)) continue;
            $vals = [];
            foreach ($cols as $c) {
                $v = $r[$c] ?? '-';
                if (is_array($v)) {
                    $mapped = array_values(array_filter(
                        array_map(fn($x) => is_scalar($x) ? trim((string)$x) : '', $v),
                        fn($x) => $x !== ''
                    ));
                    $v = implode(', ', $mapped);
                }
                $s = str_replace(['|', "\r", "\n"], ['/', ' ', ' '], (string)$v);
                if ($this->safeStrlen($s) > 90) $s = $this->safeSubstr($s, 0, 87) . '...';
                $vals[] = $s === '' ? '-' : $s;
            }
            $body .= '| ' . implode(' | ', $vals) . " |\n";
        }
        return $header . $body;
    }

    private function formatArrayAsMarkdown($data, int $depth = 0): string {
        if (!is_array($data)) {
            if ($data === null) return 'N/A';
            if (is_bool($data)) return $data ? 'true' : 'false';
            return (string)$data;
        }
        if (empty($data)) return '- *(None)*';
        if (array_is_list($data) && is_array($data[0] ?? null)) {
            return $this->renderMarkdownTableFromRows($data);
        }
        $indent = str_repeat('  ', min($depth, 3));
        $lines = [];
        foreach ($data as $k => $v) {
            $label = is_int($k) ? "Item " . ($k + 1) : ucwords(str_replace('_', ' ', (string)$k));
            if (is_array($v)) {
                if (empty($v)) {
                    $lines[] = "{$indent}- **{$label}:** None";
                } elseif (array_is_list($v) && is_array($v[0] ?? null)) {
                    $lines[] = "{$indent}- **{$label}:**\n\n" . $this->renderMarkdownTableFromRows($v);
                } elseif (array_is_list($v) && count($v) <= 10 && !is_array($v[0] ?? null)) {
                    $lines[] = "{$indent}- **{$label}:** " . implode(', ', array_map(fn($x) => (string)$x, $v));
                } else {
                    $lines[] = "{$indent}- **{$label}:**\n" . $this->formatArrayAsMarkdown($v, $depth + 1);
                }
            } else {
                $valStr = $v === null ? 'N/A' : (is_bool($v) ? ($v ? 'true' : 'false') : (string)$v);
                $lines[] = "{$indent}- **{$label}:** {$valStr}";
            }
        }
        return implode("\n", $lines);
    }

    // Complete Fallback Executive Report Synthesizer across ALL tools (ZERO raw JSON)
    public function synthesizeExecutiveReport(string $query, array $executedTasks, array $planJson, array $taskOutputs): string {
        $sections = [];
        $escCell = fn($v): string => str_replace(['|', "\r", "\n"], ['/', ' ', ' '], (string)($v ?? ''));

        foreach ($executedTasks as $t) {
            $tool = $t['tool'] ?? '';
            $out = $t['outputs'] ?? [];
            $status = $t['status'] ?? '';

            if ($status === 'blocked' || (($out['status'] ?? '') === 'blocked')) {
                $sections[] = "### High-Impact Action Guardrail: Operation Blocked\n\n"
                    . "> **Safety Policy Notice**: The AI assistant is restricted from executing high-impact mutations directly.\n"
                    . ">\n"
                    . "> **Requested Operation:** `{$tool}`\n"
                    . "> **Required Action:** Please perform this operation manually inside the corresponding A-Squared dashboard module.";
                continue;
            }

            if (empty($out) || !is_array($out)) continue;

            if (!empty($out['error'])) {
                $sections[] = "### " . ucwords(str_replace('_', ' ', $tool)) . " Notice\n\n- **Status:** " . (string)$out['error'];
                continue;
            }

            if ($tool === 'search_buildings' && !empty($out['buildings'])) {
                $rows = "";
                foreach ($out['buildings'] as $b) {
                    $name = $escCell($b['canonical_name'] ?? $b['building_name'] ?? 'N/A');
                    $area = $escCell($b['master_area'] ?? 'Dubai');
                    $units = number_format((int)($b['total_units'] ?? 0));
                    $contacts = number_format((int)($b['total_contacts'] ?? 0));
                    $cov = $escCell($b['contact_coverage'] ?? 0);
                    $type = $escCell($b['property_category'] ?? 'Residential');
                    $rows .= "| **{$name}** | {$area} | {$units} | {$contacts} | **{$cov}%** | {$type} |\n";
                }
                $sections[] = "### Building Directory Intelligence\n\n"
                    . "| Building Name | Master Area | Total Units | Verified Contacts | Coverage | Category |\n"
                    . "| :--- | :--- | :--- | :--- | :--- | :--- |\n"
                    . $rows;
                continue;
            }

            if ($tool === 'search_owners' && !empty($out['records'])) {
                $rows = "";
                foreach ($out['records'] as $r) {
                    $id = $escCell($r['lead_id'] ?? $r['owner_id'] ?? 'N/A');
                    $name = $escCell($r['full_name'] ?? 'Verified Owner');
                    $nat = $escCell($r['nationality'] ?? '-');
                    $bld = $escCell($r['building_name'] ?? 'N/A');
                    $unit = $escCell($r['unit_number'] ?? '-');
                    $area = $escCell($r['master_area'] ?? '-');
                    $phone = $escCell($r['phone_normalized'] ?? 'Pending');
                    $price = number_format((float)($r['verified_purchase_price'] ?? 0));
                    $rows .= "| `{$id}` | **{$name}** | {$nat} | {$bld} | {$unit} | {$area} | `{$phone}` | **AED {$price}** |\n";
                }
                $areaNote = !empty($out['searched_area']) ? "Area: **{$out['searched_area']}**" . (!empty($out['searched_nationality']) ? " | Nationality: **{$out['searched_nationality']}**" : "") . "\n\n" : '';
                $sections[] = "### Verified Property Owners\n\n{$areaNote}"
                    . "| Lead ID | Full Name | Nationality | Building | Unit | Area | Mobile Phone | Purchase Price |\n"
                    . "| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |\n"
                    . $rows;
                continue;
            }

            if ($tool === 'search_canonical_owners' && !empty($out['investors'])) {
                $rows = "";
                foreach ($out['investors'] as $inv) {
                    $cid = $escCell($inv['canonical_owner_id'] ?? '-');
                    $name = $escCell($inv['full_name'] ?? 'N/A');
                    $nat = $escCell($inv['nationality'] ?? '-');
                    $units = (int)($inv['total_units'] ?? 0);
                    $area = $escCell($inv['primary_area'] ?? '-');
                    $bld = $escCell($inv['primary_building'] ?? '-');
                    $phone = $escCell($inv['phone_normalized'] ?? '-');
                    $val = !empty($inv['total_portfolio_valuation']) ? 'AED ' . number_format((float)$inv['total_portfolio_valuation']) : '-';
                    $rows .= "| `{$cid}` | **{$name}** | {$nat} | **{$units}** | {$bld} | {$area} | {$val} | `{$phone}` |\n";
                }
                $sections[] = "### Top Investor Portfolios\n\n"
                    . "| Canonical ID | Investor / Entity | Nationality | Units Owned | Primary Building | Primary Area | Valuation | Phone |\n"
                    . "| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |\n"
                    . $rows;
                continue;
            }

            if ($tool === 'get_lead_details') {
                $lead = $out['lead'] ?? $out;
                $src = $out['source_table'] ?? 'owners_data';
                $sec = "### Owner / Lead 360 Dossier (`{$src}`)\n\n" . $this->formatArrayAsMarkdown($lead);
                if (!empty($out['properties']) && is_array($out['properties']) && count($out['properties']) > 1) {
                    $sec .= "\n\n#### Associated Properties\n\n" . $this->renderMarkdownTableFromRows($out['properties']);
                }
                $sections[] = $sec;
                continue;
            }

            if ($tool === 'get_building_360' && !empty($out['found'])) {
                $b = $out['building'] ?? [];
                $bm = $out['market_benchmarks'] ?? null;
                $bTitle = $b['canonical_name'] ?? $b['building_name'] ?? 'Building';
                $sec = "### Building 360 Dossier — {$bTitle}\n\n"
                    . "- **Master Area:** " . ($b['master_area'] ?? ($bm['area_name'] ?? 'Dubai')) . "\n"
                    . "- **Total Units:** **" . number_format((int)($b['total_units'] ?? 0)) . "** | **Total Owners:** **" . number_format((int)($b['total_owners'] ?? 0)) . "**\n"
                    . "- **Verified Contacts:** **" . number_format((int)($b['total_contacts'] ?? 0)) . "** | **Contact Coverage:** **" . ($b['contact_coverage'] ?? 0) . "%**\n";
                if ($bm) {
                    $sec .= "- **DLD Median Sale PSF:** **AED " . number_format((float)($bm['median_sale_psf'] ?? 0), 2) . "/sqft** | **YoY Change:** **" . ($bm['yoy_change_pct'] ?? 'N/A') . "%**\n"
                        . "- **Median Annual Rent:** **AED " . number_format((float)($bm['median_annual_rent'] ?? 0)) . "** | **Implied Gross Yield:** **" . ($bm['implied_gross_yield_pct'] ?? 'N/A') . "%**\n"
                        . "- **Nearest Metro:** " . ($bm['nearest_metro'] ?? 'N/A') . " | **Nearest Mall:** " . ($bm['nearest_mall'] ?? 'N/A') . "\n";
                }
                if (!empty($out['sample_units'])) {
                    $sec .= "\n#### Sample Units\n\n" . $this->renderMarkdownTableFromRows($out['sample_units']);
                }
                $sections[] = $sec;
                continue;
            }

            if ($tool === 'get_community_overview') {
                $aliases = implode(', ', $out['matched_aliases'] ?? []);
                $sec = "### Community Overview — {$out['community']}\n\n"
                    . ($aliases ? "- **DLD & Marketing Aliases:** {$aliases}\n" : '')
                    . "- **Total Canonical Buildings:** **" . number_format((int)($out['total_buildings'] ?? 0)) . "**\n"
                    . "- **Total Units:** **" . number_format((int)($out['total_units'] ?? 0)) . "** | **Total Owners:** **" . number_format((int)($out['total_owners'] ?? 0)) . "**\n"
                    . "- **Verified Contacts:** **" . number_format((int)($out['total_contacts'] ?? 0)) . "** (**" . ($out['contact_coverage_pct'] ?? 0) . "%**)\n";
                if (!empty($out['dld_market_benchmarks'])) {
                    $sec .= "\n#### DLD Area Benchmarks\n\n" . $this->renderMarkdownTableFromRows($out['dld_market_benchmarks']);
                }
                if (!empty($out['top_buildings'])) {
                    $sec .= "\n#### Top Buildings\n\n" . $this->renderMarkdownTableFromRows($out['top_buildings']);
                }
                $sections[] = $sec;
                continue;
            }

            if ($tool === 'get_market_statistics') {
                $sec = "### DLD Market Statistics — {$out['area']}\n\n";
                if (!empty($out['dld_area_benchmarks'])) {
                    $sec .= "#### Official DLD Area Benchmarks\n\n" . $this->renderMarkdownTableFromRows($out['dld_area_benchmarks']) . "\n";
                }
                if (!empty($out['dld_bedroom_sales_stats'])) {
                    $bs = $out['dld_bedroom_sales_stats'];
                    $sec .= "- **Bedroom Filter ({$bs['bedrooms']}BR DLD Sales Sample):** **{$bs['sampled_sales']}** transactions | **Avg Price:** **AED " . number_format((float)($bs['avg_price_aed'] ?? 0)) . "** | **Avg PSF:** **AED " . ($bs['avg_psf_aed'] ?? 'N/A') . "**\n";
                }
                $sec .= "- **Verified Owner Units Sampled:** **" . ($out['verified_units_sampled'] ?? 0) . "** | **Average Price:** **" . ($out['average_price_aed'] ? 'AED ' . number_format((float)$out['average_price_aed']) : 'N/A') . "**\n";
                if (!empty($out['recent_dld_transactions'])) {
                    $sec .= "\n#### Recent DLD Transactions\n\n" . $this->renderMarkdownTableFromRows($out['recent_dld_transactions']);
                }
                $sections[] = $sec;
                continue;
            }

            if ($tool === 'get_lead_call_intelligence') {
                $call = $out['call'] ?? null;
                $owner = $out['owner'] ?? null;
                $recordingUrl = $call['recording_url'] ?? null;
                $duration = $call['duration_seconds'] ?? 0;
                $summary = $call['summary'] ?? 'Outbound AI Telephony interaction recorded.';
                $identMatch = $out['identity_match'] ?? 'none';
                $candidateOwners = $out['candidate_owners'] ?? [];

                $ownerLabel = "Unverified Caller";
                $candAreas = [];
                foreach ($candidateOwners as $co) {
                    if (!empty($co['master_area'])) $candAreas[$co['master_area']] = true;
                }
                if ($identMatch === 'exact_unique' && !empty($owner['full_name'])) {
                    $ownerName = $owner['full_name'];
                    $leadId = $owner['lead_id'] ?? ($owner['owner_id'] ?? ($owner['id'] ?? 'N/A'));
                    $ownerLabel = "**{$ownerName}** (`{$leadId}`)";
                } elseif ($identMatch === 'ambiguous_multiple_owners' || $identMatch === 'ambiguous_candidate_phone_matches') {
                    $candCount = count($candidateOwners);
                    $logName = $call['call_log_customer_name'] ?? $call['customer_name'] ?? '';
                    $callLabel = !empty($logName) ? "Vapi Call Log Label: **{$logName}** — " : "";
                    $ownerLabel = "{$callLabel}*Ambiguous Caller Identity* ({$candCount} candidate owner records match; specific attribution withheld)";
                } elseif (!empty($call['customer_name'])) {
                    $ownerLabel = "**{$call['customer_name']}**" . (!empty($call['customer_phone']) ? " ({$call['customer_phone']})" : "");
                } elseif (!empty($call['customer_phone'])) {
                    $ownerLabel = "**{$call['customer_phone']}**";
                }

                $sec = "### AI Voice Telephony & Call Intelligence\n\n"
                    . "Caller Profile: {$ownerLabel}\n\n"
                    . "- **Call ID:** `" . ($call['call_id'] ?? 'N/A') . "`\n"
                    . "- **Call Date:** " . ($call['date'] ?? 'N/A') . "\n"
                    . "- **Call Duration:** **{$duration} seconds**\n"
                    . "- **Identity Match Status:** `{$identMatch}`\n"
                    . (!empty($candAreas) && strpos($identMatch, 'ambiguous') === 0 ? "- **Candidate Property Areas:** " . implode(', ', array_slice(array_keys($candAreas), 0, 8)) . "\n" : "")
                    . "- **Summary:** {$summary}\n";
                if ($recordingUrl) {
                    $sec .= "\n[Download Call Recording (WAV)]({$recordingUrl})";
                }
                $sections[] = $sec;
                continue;
            }

            if ($tool === 'list_call_logs') {
                if (!empty($out['calls'])) {
                    $rows = "";
                    $firstWav = null;
                    $fallbackWav = null;
                    foreach ($out['calls'] as $c) {
                        $cid = $escCell($c['id'] ?? '-');
                        $dur = $c['duration_seconds'] ?? 0;
                        $phone = $escCell($c['customer_phone'] ?? '-');
                        $name = $escCell($c['customer_name'] ?? 'Caller');
                        $dt = $escCell(substr((string)($c['created_at'] ?? ''), 0, 16));
                        $sum = $escCell($this->safeSubstr((string)($c['summary'] ?? '-'), 0, 220));
                        $rawRecUrl = !empty($c['recording_url']) ? (string)$c['recording_url'] : '';
                        $recUrlCell = $rawRecUrl !== '' ? $escCell($rawRecUrl) : '';
                        $rec = $recUrlCell !== '' ? "[Play/Download WAV]({$recUrlCell})" : 'No Audio';
                        if ($rawRecUrl !== '') {
                            if (!$fallbackWav) $fallbackWav = $rawRecUrl;
                            if (!$firstWav && stripos($rawRecUrl, 'supabase.co') !== false) {
                                $firstWav = $rawRecUrl;
                            }
                        }
                        $rows .= "| `{$cid}` | {$dt} | {$name} (`{$phone}`) | **{$dur}s** | {$sum} | {$rec} |\n";
                    }
                    $aidNote = !empty($out['assistant_id']) ? "- **Assistant ID:** `{$out['assistant_id']}`\n" : '';
                    $kwNote = !empty($out['keyword']) ? "- **Keyword Filter:** `{$out['keyword']}`\n" : '';
                    $metaHdr = ($aidNote !== '' || $kwNote !== '') ? ($aidNote . $kwNote . "\n") : '';
                    $sec = "### Telephony Call Logs\n\n{$metaHdr}| Call ID | Timestamp | Contact | Duration | Summary | Recording |\n| :--- | :--- | :--- | :--- | :--- | :--- |\n" . $rows;
                    $standaloneWav = $firstWav ?? $fallbackWav;
                    if ($standaloneWav) $sec .= "\n\n[Play/Download WAV]({$standaloneWav})";
                    $sections[] = $sec;
                } else {
                    $diag = $out['diagnostics'] ?? [];
                    $sections[] = "### Telephony Call Logs\n\n- **Matched Calls:** **0**\n- **Note:** " . ($diag['note'] ?? 'No calls matched the current date/filter constraints.') . (!empty($diag['latest_call_in_archive']) ? "\n- **Latest Call in Archive:** `{$diag['latest_call_in_archive']}`" : '');
                }
                continue;
            }

            if ($tool === 'fetch_call_transcripts_batch' && !empty($out['calls'])) {
                $rows = "";
                $firstWav = null;
                $fallbackWav = null;
                foreach ($out['calls'] as $c) {
                    $cid = $escCell($c['call_id'] ?? '-');
                    $name = $escCell($c['customer_name'] ?? 'Caller');
                    $dur = $c['duration_seconds'] ?? 0;
                    $st = $escCell($c['transcript_completeness'] ?? $c['transcript_status'] ?? '-');
                    $sum = $escCell($this->safeSubstr((string)($c['summary'] ?? ''), 0, 140));
                    if (!empty($c['recording_url'])) {
                        $rawRecUrl = (string)$c['recording_url'];
                        if (!$fallbackWav) $fallbackWav = $rawRecUrl;
                        if (!$firstWav && stripos($rawRecUrl, 'supabase.co') !== false) {
                            $firstWav = $rawRecUrl;
                        }
                    }
                    $rows .= "| `{$cid}` | **{$name}** | **{$dur}s** | `{$st}` | {$sum} |\n";
                }
                $sec = "### Batch Call Transcripts ({$out['count']} Calls)\n\n| Call ID | Contact | Duration | Transcript | Summary |\n| :--- | :--- | :--- | :--- | :--- |\n" . $rows;
                $standaloneWav = $firstWav ?? $fallbackWav;
                if ($standaloneWav) $sec .= "\n\n[Play/Download WAV]({$standaloneWav})";
                $sections[] = $sec;
                continue;
            }

            if ($tool === 'search_calls_semantic_workflow') {
                $cands = $out['candidates_for_llm_evaluation'] ?? [];
                $sec = "### Semantic Voice Call Evaluation\n\n"
                    . (!empty($out['master_area']) ? "- **Master Area Filter:** **{$out['master_area']}**\n" : "")
                    . "- **Retrieval Status:** `{$out['retrieval_status']}` | **Discovered:** **" . ($out['candidates_discovered_count'] ?? 0) . "** | **Transcripts Evaluated:** **" . ($out['transcripts_fetched_count'] ?? 0) . "**\n";
                if (!empty($cands)) {
                    $rows = "";
                    foreach ($cands as $c) {
                        $cid = $escCell($c['call_id'] ?? '-');
                        $name = $escCell($c['customer_name'] ?? 'Caller');
                        $phone = $escCell($c['customer_phone'] ?? '-');
                        $dur = $c['duration_seconds'] ?? 0;
                        $rawText = trim((string)($c['summary'] ?? ''));
                        if ($rawText === '') $rawText = (string)($c['transcript_snippet'] ?? '');
                        $sum = $escCell($this->safeSubstr($rawText, 0, 450));
                        $rows .= "| `{$cid}` | **{$name}** | `{$phone}` | **{$dur}s** | {$sum} |\n";
                    }
                    $sec .= "\n| Call ID | Contact | Phone | Duration | Summary / Excerpt |\n| :--- | :--- | :--- | :--- | :--- |\n" . $rows;
                }
                if (!empty($out['limitations'])) {
                    $sec .= "\n**Notes:** " . implode(' ', $out['limitations']);
                }
                $sections[] = $sec;
                continue;
            }

            if ($tool === 'get_voice_agent_analytics') {
                $tm = $out['today_metrics'] ?? [];
                $sec = "### Voice Agent Telephony Analytics\n\n"
                    . "- **Today (`{$out['today_date_dubai']}`):** **" . ($tm['total_calls_today'] ?? 0) . "** Vapi calls | **" . ($tm['call_attempts_today'] ?? 0) . "** V2 attempts | Latest Vapi call: `" . ($tm['latest_vapi_call_at'] ?? 'N/A') . "`\n"
                    . "- **Overall Vapi Call Logs:** **" . number_format((int)($out['total_vapi_call_logs'] ?? 0)) . "**\n"
                    . "- **Total V2 Call Attempts:** **" . number_format((int)($out['total_call_attempts_v2'] ?? 0)) . "**\n"
                    . "- **Qualified Leads V2:** **" . ($out['qualified_leads_v2'] ?? 0) . "** | **Needs Human Callbacks:** **" . ($out['needs_human_callbacks_v2'] ?? 0) . "**\n"
                    . "- **Average Duration (Sampled):** **" . ($out['average_duration_sec'] ?? 0) . "s** | **Engagement Rate:** **" . ($out['sampled_engagement_rate_pct'] ?? 0) . "%** | **Drop Rate:** **" . ($out['sampled_drop_rate_pct'] ?? 0) . "%**";
                $sections[] = $sec;
                continue;
            }

            if ($tool === 'get_daily_audit_report') {
                if (($out['status'] ?? '') === 'no_pdf_generated_for_date') {
                    $latest = $out['latest_available_audit'] ?? null;
                    $sections[] = "### Daily Call Audit Status — {$out['resolved_audit_date']}\n\n"
                        . "- **Status:** No audit PDF exists for **{$out['resolved_audit_date']}**.\n"
                        . ($latest ? "- **Latest Available Audit:** **{$latest['date']}** (`{$latest['pdf_filename']}`)" : '');
                } elseif (!empty($out['pdf_url'])) {
                    $tel = $out['live_date_telemetry'] ?? [];
                    $sections[] = "### Official Daily Call Audit Report — {$out['resolved_audit_date']}\n\n"
                        . "- **Calls Logged on Date:** **" . number_format((int)($tel['total_calls'] ?? 0)) . "**\n"
                        . "- **Connected (>=15s):** **" . number_format((int)($tel['connected_15s_plus'] ?? 0)) . "** | **Drops:** **" . number_format((int)($tel['drops_count'] ?? 0)) . "**\n"
                        . "- **Avg Duration:** **" . ($tel['avg_duration_seconds'] ?? 0) . "s**\n\n"
                        . "[Download Daily Call Audit (PDF)]({$out['pdf_url']})";
                } elseif (!empty($out['available_audits'])) {
                    $links = array_map(fn($a) => "- **{$a['date']}**: [Download Audit (PDF)]({$a['pdf_url']})", $out['available_audits']);
                    $sections[] = "### Available Daily Call Audit Reports ({$out['available_count']})\n\n" . implode("\n", $links);
                }
                continue;
            }

            if ($tool === 'export_owners_data' && !empty($out['csv_url'])) {
                $tInputs = is_array($t['inputs'] ?? null) ? $t['inputs'] : [];
                $filterMeta = [];
                $fArea = $out['area'] ?? ($tInputs['area'] ?? '');
                $fBld = $out['building'] ?? ($tInputs['building'] ?? '');
                $fNat = $out['nationality'] ?? ($tInputs['nationality'] ?? '');
                $fBeds = $out['bedrooms'] ?? ($tInputs['bedrooms'] ?? null);
                $fMinProp = $out['min_properties'] ?? ($tInputs['min_properties'] ?? ($out['min_units'] ?? ($tInputs['min_units'] ?? null)));
                $fQuery = $out['query'] ?? ($tInputs['query'] ?? '');
                if (!empty($fArea)) $filterMeta[] = "Area: **{$fArea}**";
                if (!empty($fBld)) $filterMeta[] = "Building: **{$fBld}**";
                if (!empty($fNat)) $filterMeta[] = "Nationality: **{$fNat}**";
                if ($fBeds !== null && $fBeds !== '') $filterMeta[] = "Bedrooms: **{$fBeds}**";
                if ($fMinProp !== null && $fMinProp !== '') $filterMeta[] = "Min Properties: **{$fMinProp}**";
                if (!empty($fQuery)) $filterMeta[] = "Query: **{$fQuery}**";
                $metaLine = !empty($filterMeta) ? "- **Filters:** " . implode(' | ', $filterMeta) . "\n" : "";
                $sections[] = "### Downloadable Dataset Export\n\n"
                    . $metaLine
                    . "- **Total Rows Exported:** **{$out['total_exported']} records**\n"
                    . "- **File:** `{$out['csv_filename']}`\n\n"
                    . "[Download Owners Dataset (CSV)]({$out['csv_url']})";
                continue;
            }

            if ($tool === 'search_dld_transactions') {
                if (($out['dataset'] ?? '') === 'market_building_benchmarks_v1' || (!empty($out['records']) && isset($out['records'][0]['display_name']))) {
                    $benchRows = $out['records'] ?? $out['transactions'] ?? [];
                    $rows = "";
                    foreach ($benchRows as $br) {
                        $bName = $escCell($br['display_name'] ?? '-');
                        $bArea = $escCell($br['area_name'] ?? '-');
                        $salesCnt = isset($br['sales_count_total']) ? number_format((int)$br['sales_count_total']) : '-';
                        $psf = isset($br['median_sale_psf']) && is_numeric($br['median_sale_psf']) ? 'AED ' . number_format((float)$br['median_sale_psf'], 2) : '-';
                        $yoy = $escCell(isset($br['yoy_change_pct']) && $br['yoy_change_pct'] !== null ? $br['yoy_change_pct'] . '%' : '-');
                        $rent = isset($br['median_annual_rent']) && is_numeric($br['median_annual_rent']) ? 'AED ' . number_format((float)$br['median_annual_rent']) : '-';
                        $yield = $escCell(isset($br['implied_gross_yield_pct']) && $br['implied_gross_yield_pct'] !== null ? $br['implied_gross_yield_pct'] . '%' : '-');
                        $metro = $escCell($br['nearest_metro'] ?? '-');
                        $rows .= "| **{$bName}** | {$bArea} | **{$salesCnt}** | **{$psf}** | {$yoy} | {$rent} | **{$yield}** | {$metro} |\n";
                    }
                    $sections[] = "### DLD Building Benchmarks (`{$out['dataset']}`)\n\n"
                        . "| Building | Area | Total Sales | Median Sale PSF | YoY % | Median Annual Rent | Gross Yield % | Nearest Metro |\n"
                        . "| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |\n"
                        . $rows;
                } elseif (!empty($out['transactions'])) {
                    $rows = "";
                    foreach ($out['transactions'] as $tx) {
                        $dt = $escCell(substr((string)($tx['instance_date'] ?? $tx['transaction_date'] ?? ''), 0, 10));
                        $area = $escCell($tx['area'] ?? '-');
                        $proj = $escCell($tx['project'] ?? $tx['building'] ?? '-');
                        $type = $escCell($tx['property_type'] ?? '-');
                        $rooms = $escCell($tx['rooms'] ?? $tx['property_sub_type'] ?? $tx['bedrooms'] ?? '-');
                        $amt = number_format((float)($tx['amount_aed'] ?? $tx['price'] ?? 0));
                        $rows .= "| {$dt} | {$area} | **{$proj}** | {$type} ({$rooms}) | **AED {$amt}** |\n";
                    }
                    $sections[] = "### DLD Market Transactions (`{$out['dataset']}`)\n\n"
                        . "| Date | Area | Project / Building | Unit Specs | Value (AED) |\n"
                        . "| :--- | :--- | :--- | :--- | :--- |\n"
                        . $rows;
                } elseif (!empty($out['records'])) {
                    $sections[] = "### DLD Building Benchmarks (`{$out['dataset']}`)\n\n" . $this->renderMarkdownTableFromRows($out['records'], 8);
                } else {
                    $sections[] = "### DLD Market Transactions (`{$out['dataset']}`)\n\n- **Records Found:** **0**";
                }
                continue;
            }

            if ($tool === 'omni_search') {
                $parts = [];
                foreach (['buildings' => 'Buildings', 'owners' => 'Owners', 'leads_v2' => 'Leads V2', 'listings' => 'Listings', 'bayut_enquiries' => 'Bayut Enquiries', 'team_members' => 'Team Members'] as $k => $lbl) {
                    if (!empty($out[$k])) {
                        $parts[] = "#### {$lbl}\n\n" . $this->renderMarkdownTableFromRows($out[$k]);
                    }
                }
                $sections[] = "### OmniSearch Results (`{$out['query']}`)\n\n" . (!empty($parts) ? implode("\n\n", $parts) : "- No matching entities found.");
                continue;
            }

            if ($tool === 'query_supabase_table') {
                $tbl = $out['table'] ?? 'table';
                $rows = $out['rows'] ?? $out['sample_rows'] ?? [];
                $fltNote = '';
                if (!empty($out['applied_filters']) && is_array($out['applied_filters'])) {
                    $fParts = array_map(fn($f) => ($f['column'] ?? '') . ' ' . ($f['op'] ?? 'eq') . ' `' . (string)($f['value'] ?? '') . '`', $out['applied_filters']);
                    $fltNote = "- **Applied Filters:** " . implode(' | ', $fParts) . "\n";
                }
                $sec = "### Supabase Query Results (`{$tbl}`)\n\n- **Total Matching Records:** **" . number_format((int)($out['total_count'] ?? count($rows))) . "**\n{$fltNote}";
                if (!empty($rows)) {
                    if ($tbl === 'market_area_benchmarks_v1') {
                        $mRows = "";
                        foreach ($rows as $mr) {
                            $aName = $escCell($mr['area_name'] ?? '-');
                            $sCnt = isset($mr['sales_count_total']) ? number_format((int)$mr['sales_count_total']) : '-';
                            $mPsf = isset($mr['median_sale_psf']) && is_numeric($mr['median_sale_psf']) ? 'AED ' . number_format((float)$mr['median_sale_psf'], 2) : '-';
                            $yoy = $escCell(isset($mr['yoy_change_pct']) && $mr['yoy_change_pct'] !== null ? $mr['yoy_change_pct'] . '%' : '-');
                            $mRent = isset($mr['median_annual_rent']) && is_numeric($mr['median_annual_rent']) ? 'AED ' . number_format((float)$mr['median_annual_rent']) : '-';
                            $yld = $escCell(isset($mr['implied_gross_yield_pct']) && $mr['implied_gross_yield_pct'] !== null ? $mr['implied_gross_yield_pct'] . '%' : '-');
                            $mRows .= "| **{$aName}** | {$sCnt} | **{$mPsf}** | {$yoy} | {$mRent} | **{$yld}** |\n";
                        }
                        $sec .= "\n| Area Name | Total Sales | Median Sale PSF | YoY % | Median Annual Rent | Implied Gross Yield % |\n| :--- | :--- | :--- | :--- | :--- | :--- |\n" . $mRows;
                    } else {
                        $sec .= "\n" . $this->renderMarkdownTableFromRows($rows, 8);
                    }
                }
                $sections[] = $sec;
                continue;
            }

            if ($tool === 'get_leads_pipeline_overview') {
                if (!empty($out['pipeline_counts'])) {
                    $c = $out['pipeline_counts'];
                    $sections[] = "### Outreach V2 Pipeline Funnel\n\n"
                        . "- **Total Master Leads V2:** **" . number_format((int)($c['total_leads_v2'] ?? 0)) . "**\n"
                        . "- **Qualified Leads:** **{$c['qualified']}** | **Needs Human Callbacks:** **{$c['needs_human_callbacks']}**\n"
                        . "- **Fresh Queued:** **{$c['fresh_queued']}** | **Overdue Retries:** **{$c['overdue_retries']}** | **Exhausted:** **{$c['exhausted']}**";
                } elseif (!empty($out['leads'])) {
                    $rows = "";
                    foreach ($out['leads'] as $l) {
                        $name = $escCell($l['full_name'] ?? 'Lead');
                        $loc = $escCell($l['property_location'] ?? '-');
                        $phone = $escCell($l['phone_number_normalized'] ?? '-');
                        $lStatus = $escCell($l['qualification_status'] ?? $l['lead_status'] ?? ($out['stage'] ?? '-'));
                        $rows .= "| **{$name}** | `{$phone}` | {$loc} | `{$lStatus}` |\n";
                    }
                    $sections[] = "### Pipeline Stage: `{$out['stage']}` ({$out['total_in_stage']} total)\n\n"
                        . "| Full Name | Phone | Location | Status |\n| :--- | :--- | :--- | :--- |\n" . $rows;
                }
                continue;
            }

            if ($tool === 'search_inbound_enquiries') {
                $parts = [];
                if (!empty($out['bayut_enquiries'])) {
                    $rows = "";
                    foreach ($out['bayut_enquiries'] as $be) {
                        $dt = $escCell(substr((string)($be['created_at'] ?? ''), 0, 16));
                        $enqName = $escCell($be['enquirer_name'] ?? '-');
                        $enqPhone = $escCell($be['phone_number_normalized'] ?? '-');
                        $enqPortal = $escCell($be['portal'] ?? '-');
                        $enqStage = $escCell($be['qualification_stage'] ?? '-');
                        $enqAgent = $escCell($be['assigned_agent'] ?? '-');
                        $rows .= "| {$dt} | **{$enqName}** | `{$enqPhone}` | {$enqPortal} | `{$enqStage}` | {$enqAgent} |\n";
                    }
                    $parts[] = "#### Bayut Inbound Enquiries\n\n| Created | Enquirer | Phone | Portal | Stage | Agent |\n| :--- | :--- | :--- | :--- | :--- | :--- |\n" . $rows;
                }
                if (!empty($out['bayut_inventory'])) {
                    $rows = "";
                    foreach ($out['bayut_inventory'] as $bi) {
                        $invTitle = $escCell($bi['title'] ?? '-');
                        $invComm = $escCell($bi['community'] ?? '-');
                        $invAgent = $escCell($bi['agent_name'] ?? '-');
                        $rows .= "| **{$invTitle}** | {$invComm} | AED " . number_format((float)($bi['price'] ?? 0)) . " | {$invAgent} |\n";
                    }
                    $parts[] = "#### Active Bayut Inventory\n\n| Property | Community | Price | Agent |\n| :--- | :--- | :--- | :--- |\n" . $rows;
                }
                if (!empty($parts)) $sections[] = "### Inbound Enquiries & Portals\n\n" . implode("\n\n", $parts);
                continue;
            }

            if ($tool === 'get_workflow_health' || $tool === 'list_workflows') {
                $wh = $out['telemetry'] ?? $out['health'] ?? $out;
                $tot = $wh['total_workflows'] ?? $wh['total'] ?? (isset($out['workflows']) ? count($out['workflows']) : 0);
                $act = $wh['active_workflows'] ?? $wh['active'] ?? 0;
                $err = $wh['workflows_with_errors'] ?? $wh['errors_today'] ?? 0;
                $execs = $wh['total_executions_today'] ?? $wh['executions_today'] ?? 0;
                $avgRt = $wh['average_runtime_seconds'] ?? $wh['avg_runtime_sec'] ?? 'N/A';
                $sections[] = "### n8n Automation Workflows Audit\n\n"
                    . "- **Total Automation Pipelines:** **{$tot}**\n"
                    . "- **Active Workflows:** **{$act}**\n"
                    . "- **Executions Today:** **" . number_format((int)$execs) . "**\n"
                    . "- **Workflows with Errors Today:** **{$err}**\n"
                    . "- **Average Execution Runtime:** **{$avgRt}**\n"
                    . "- **Operational Health:** **" . ($err === 0 ? 'All Systems Operational (100% Healthy)' : "{$err} Pipelines Flagged for Inspection") . "**";
                continue;
            }

            // Recursive Markdown bullet/table serializer for any remaining tool (NEVER raw JSON)
            $sections[] = "### Verified Intelligence (`{$tool}`)\n\n" . $this->formatArrayAsMarkdown($out);
        }

        if (empty($sections)) {
            return "No matching records were found for those parameters. Please let me know if you'd like me to search a different community, owner name, DLD dataset, or wider timeframe.";
        }

        return implode("\n\n---\n\n", $sections);
    }

    public function processRequest(array $messages, array $context = []): array {
        $startTime = microtime(true);
        $pipelineEvents = [];
        $executionId = 'exec_' . bin2hex(random_bytes(8));
        $llmCallCount = 0;
        $userCtx = is_array($context['user'] ?? null) ? $context['user'] : [];
        $activeUserName = trim((string)($userCtx['name'] ?? ($context['user_name'] ?? 'Team Member')));
        $activeUserRole = trim((string)($userCtx['role'] ?? ($context['user_role'] ?? 'admin')));
        $activeUserEmail = trim((string)($userCtx['email'] ?? ($context['user_email'] ?? '')));

        // Extract latest user message
        $latestUserMsg = '';
        for ($i = count($messages) - 1; $i >= 0; $i--) {
            if (($messages[$i]['role'] ?? '') === 'user') {
                $latestUserMsg = is_string($messages[$i]['content']) ? $messages[$i]['content'] : json_encode($messages[$i]['content'], JSON_INVALID_UTF8_SUBSTITUTE);
                break;
            }
        }

        if (trim($latestUserMsg) === '') {
            return [
                'success' => false,
                'execution_id' => $executionId,
                'error' => 'No user message provided',
                'message' => 'Please provide a message or inquiry.'
            ];
        }

        $historyMsgs = $this->buildConversationContext($messages, 6);
        $tzDubai = new DateTimeZone('Asia/Dubai');
        $nowDubai = new DateTime('now', $tzDubai);
        $todayStr = $nowDubai->format('Y-m-d');
        $dayOfWeek = $nowDubai->format('l');

        $compactCatalog = ToolRegistry::getCompactCatalogPrompt();

        // =========================================================================
        // STAGE 1: UNIFIED MEMORY-AWARE PLANNER & DIRECT RESPONDER
        // Sees ALL 27+ tools AND full conversation history in ~1,100 tokens.
        // =========================================================================
        $plannerSysPrompt = "You are Maya AI, the executive real-estate & operations intelligence brain for A-Squared Real Estate in Dubai.
Today: {$dayOfWeek}, {$todayStr} (Asia/Dubai).
Active User: {$activeUserName} (Role: {$activeUserRole}, Email: {$activeUserEmail}).

TOOLS CATALOG:
{$compactCatalog}

TIER 1 vs TIER 2 & UI GUIDE ROUTING:
- HOW/WHERE UI QUESTIONS (CRITICAL): Whenever the user asks 'How do I...', 'Where do I...', 'How to...', 'Where can I...', 'Which button...' about using any dashboard page/feature (e.g. pushing a lead to Bitrix from Owners Data, uploading/cleaning CSVs in Data Cleaning, creating listings, raising tickets, changing password), ALWAYS call `get_dashboard_guide(domain, user_question)`! NEVER call `push_to_bitrix_crm`, `get_leads_pipeline_overview`, or `list_workflows` for how-to UI questions!
- ALWAYS prefer Tier 1 typed tools first for single entity lookups, recordings, audits, CSV exports, or DLD transaction lists.
- Route directly to Tier 2 (`execute_readonly_analytics_sql`) when the user asks a read-only analytical query needing GROUP BY, SUM/AVG/COUNT FILTER, percentiles, rankings, DATE_TRUNC, multi-table JOIN/anti-join, OR:
  * ANY count/breakdown/GROUP BY over `vapi_call_logs` (e.g. by `voice_call_status`, `status`, `assistantId`, or day) — NEVER use `list_call_logs` for aggregations/breakdowns!
  * ANY building search filtering by `implied_gross_yield_pct`, `median_sale_psf`, `yoy_change_pct`, or `contact_coverage` — NEVER use `search_buildings` for yield/PSF/coverage thresholds!
  * ANY table without a dedicated Tier 1 tool (`support_tickets_v1`, `asq_crm_actions_v1`, `asq_crm_quality_reviews`, `scheduled_calls`, `v2_whatsapp_messages`, `suppression_list`).
- For explicit write/mutation requests (e.g. 'Push lead OWN-... to Bitrix24 CRM'), ALWAYS emit the corresponding Tier 1 HIGH_IMPACT tool in `mode:'execute'` so the safety guardrail explains manual dashboard confirmation (never refuse in `mode:'direct'`, and never emit Tier 2 SQL for writes).

KEY READ-ONLY TABLES & EXACT COLUMNS FOR query_supabase_table:
- Owners/Buildings (Note: For multi-property/canonical investor portfolios in canonical_owners, ALWAYS use search_canonical_owners instead of query_supabase_table!):
  - owners_data (3.04M): owner_id, lead_id, full_name, nationality, building_name, unit_number, master_area, phone_normalized, verified_bedrooms, verified_purchase_price, bitrix_id, assigned_agent
  - canonical_buildings (69k): canonical_name, building_name, master_area, property_category, total_units, total_owners, total_contacts, contact_coverage
- DLD Market:
  - asq_transactions (26k live Nov 2026): transaction_id, instance_date, area, building, project, property_type, rooms, size_sqm, amount_aed, price_sqm_aed
  - dubai_sales (848k): transaction_id, transaction_date, area, project, building, property_type, bedrooms (int), size_sqft, price, price_psf
  - dubai_rentals (2.26M): transaction_date, area, project, property_type, property_sub_type, size_sqft, price
  - market_area_benchmarks_v1 (195 areas): area_name, sales_count_recent, sales_count_total, median_sale_psf, prior_median_sale_psf, yoy_change_pct, ready_sales_count, offplan_sales_count, median_annual_rent, implied_gross_yield_pct
  - market_building_benchmarks_v1 (6.3k): display_name, area_name, median_sale_psf, yoy_change_pct, median_annual_rent, implied_gross_yield_pct, sales_count_total, rentals_count_recent, nearest_metro, nearest_mall
- Voice & Funnel V2:
  - vapi_call_logs (126k): id, assistantId (camelCase!), customer_phone, customer_name, duration_seconds (NOT duration!), status, voice_call_status, recording_url, summary, created_at
  - master_leads_v2 (8.5k), view_qualified_leads, view_needs_human, view_fresh_leads, view_did_not_answer, view_exhausted_leads, view_suppressed_leads, call_attempts (31k), scheduled_calls (8.5k)
- Portals & Team: bayut_inbound_enquiries, bayut_inventory, v2_whatsapp_messages, scheduled_whatsapp_messages, real_estate_listings, dashboard_employees (33), workflow_events (90k), asq_crm_quality_reviews.

RULES:
1. BIAS TOWARD ACTION (CRITICAL): Whenever the user asks about ANY company data, owners, leads, call recordings, transcripts, audits, properties, DLD prices/yields, Bayut enquiries, staff/employees, CRM counts, or says 'any', 'another', 'latest', 'show me', 'how many', or asks a follow-up referencing prior results -> MUST set \"mode\":\"execute\" and call real tools!
   NEVER ask the user for a Call ID, Lead ID, Phone Number, or Table Name when you can discover real records autonomously!
   Example: 'can u give me call recording, any one' -> mode:'execute', call get_lead_call_intelligence({\"latest\":true}).
   Example: 'give me another recording' -> mode:'execute', call get_lead_call_intelligence({\"latest\":true, \"offset\":1}).
   Example: 'who is on the sales team?' -> check get_company_intelligence({\"scope\":\"team\"}) or omni_search.
2. DATE DISCIPLINE: NEVER add date_preset:'last_7_days' or 'today' unless the user EXPLICITLY asked for today/this week/last 7 days! Without explicit dates, search across the full archive.
3. WHEN TO USE mode:\"direct\":
   - Simple greetings/thanks ('hi', 'hello', 'thanks'), OR
   - Explaining/calculating based purely on numbers/results ALREADY visible in conversation history, OR
   - General Dubai real-estate domain guidance (DLD 4% fee, RERA Form A/B/F, Ejari regs, cap rate formulas) that needs no live DB lookup, OR
   - Purely subjective personal banter ('Are you cute?', 'tell a joke') -> politely decline and steer back to real estate operations.
4. MULTI-TURN RESOLUTION: Read conversation history! Resolve pronouns ('them', 'that building', 'the second one', 'same area', 'another') from prior messages.
   - If the user asks for a call recording of an 'interested seller' / 'qualified lead' -> call get_lead_call_intelligence({\"latest\":true, \"interested\":true}).
   - If the user asks for 'the lead', 'leads data', or 'details of this lead' right after a call recording -> NEVER call search_owners({}) with empty filters! Pass the Call ID from the prior message to get_lead_call_intelligence({\"call_id\":\"...\"}) or filter search_owners by the exact building/phone/name from that call.
5. DAG CONTRACTS & query_supabase_table SYNTAX:
   - Each task needs {id, tool, inputs, depends_on}. Max 6 tasks. For dependencies use {\"\$ref\":\"task_1\",\"path\":\"...\",\"fallback\":null}.
   - In query_supabase_table: op MUST be PostgREST strings (eq, neq, ilike, gt, gte, lt, lte, is, not.is — NOT =, >=); order_by MUST be a string like \"yoy_change_pct.desc.nullslast\" (NOT an array!); or MUST be a PostgREST string (NOT a boolean!); NEVER put SQL aggregate functions like avg(...) or sum(...) in select.
   - For nationality queries, convert demonyms to standardized country names and pass nationality to search_canonical_owners / search_owners / export_owners_data, and do NOT pass building unless user named a specific building! For canonical_owners portfolio/investor/whale queries, ALWAYS use search_canonical_owners (NEVER query_supabase_table!), and NEVER chain get_lead_details after search_canonical_owners (it already returns full_name, nationality, primary_building, total_units, total_portfolio_valuation, phone_normalized).
   - For ANY specific owner/lead ID lookup (OWN-..., LEAD-..., DEED-OWN-..., EID-...), ALWAYS use get_lead_details(lead_id=\"...\") (NEVER search_owners!). When chaining get_building_360 after get_lead_details, pass building_name: {\"\$ref\":\"task_1\",\"path\":\"building_name\",\"fallback\":null}.
   - For building directory / property_category (Commercial/Residential) / contact coverage queries (e.g. filtering buildings by Residential/Commercial category, min_units, or contact coverage %), ALWAYS use search_buildings (NEVER search_canonical_owners!).
   - Do NOT put generic words ('numbers', 'phones', 'owners', 'units', 'studio') into the query parameter of search_owners / search_canonical_owners when structured filters (area, bedrooms, has_phone, nationality) are set.
   - Pass community/area names directly as stated by the user (keep standard abbreviations like JVC, JLT, DIFC, MBR City verbatim — tools expand DLD/marketing aliases automatically).
   - For a single assistantId call-list query in vapi_call_logs, use list_call_logs(assistant_id=\"...\", min_duration=...) and do NOT add status:\"completed\" unless explicitly requested. Also ALWAYS use list_call_logs for querying/filtering call logs by date, min_duration, has_recording, keyword, or phone (NOT query_supabase_table, and NOT search_calls_semantic_workflow unless semantic/transcript workflow evaluation is explicitly requested). When comparing two or more assistantIds for call counts or average durations in vapi_call_logs, ALWAYS use query_supabase_table (emit one task per assistantId with select=\"id,assistantId,duration_seconds,created_at\" — NEVER list_call_logs)!
   - For bitrix_synced=true / bitrix_synced=false read queries, use search_owners (NEVER push_to_bitrix_crm!).
   - For DLD transaction lists or average PSF over transactions (Studio/2BR/Villa in asq_transactions, dubai_sales, dubai_rentals), use search_dld_transactions ONLY (it already returns summary.average_price_psf; NEVER add a second query_supabase_table with avg(...) or get_market_statistics for transaction averages); for market_building_benchmarks_v1, use search_dld_transactions(dataset=\"benchmarks\"); for building comparisons, call get_building_360 once per building!
6. AUDIT & WORKFLOW DISAMBIGUATION (CRITICAL):
   - For n8n automation pipelines ('n8n health', 'n8n workflow', 'automation pipeline audit') -> call get_workflow_health and list_workflows! NEVER call get_daily_audit_report!
   - For voice call transcript scans ('semantic call workflow', 'semantic call search workflow', 'call transcript workflow') -> call search_calls_semantic_workflow (NOT list_workflows!).
   - get_daily_audit_report is EXCLUSIVELY for telephony phone call audits (daily call audit PDF).
7. OUTPUT STRICT JSON ONLY:
{
  \"mode\": \"execute\" | \"direct\",
  \"plan_summary\": \"Concise summary\",
  \"direct_response\": string|null,
  \"tasks\": [{\"id\":\"task_1\",\"tool\":\"...\",\"inputs\":{},\"depends_on\":[]}]
}";

        $plannerMsgs = array_merge(
            [['role' => 'system', 'content' => $plannerSysPrompt]],
            $historyMsgs,
            [['role' => 'user', 'content' => $latestUserMsg]]
        );

        $planJson = [];
        $planRes = $this->callLlm($plannerMsgs, 0.1, ['type' => 'json_object'], 20, ['openai/gpt-oss-120b', 'qwen/qwen3.8-27b', 'openai/gpt-oss-20b']);
        $llmCallCount++;
        if (($planRes['status'] ?? 0) === 200) {
            $rawPlan = (string)($planRes['data']['choices'][0]['message']['content'] ?? '{}');
            $planJson = $this->parseJsonObjectFromLlm($rawPlan);
        }

        // Handle explicit direct mode when tasks are empty and LLM returned a direct answer
        if (($planJson['mode'] ?? '') === 'direct' && empty($planJson['tasks']) && !empty($planJson['direct_response'])) {
            $pipelineEvents[] = [
                'step' => 'planning',
                'status' => 'completed',
                'title' => 'Direct Advisory Response',
                'detail' => $planJson['plan_summary'] ?? 'Answered directly without database queries.'
            ];
            $elapsedMs = (int)round((microtime(true) - $startTime) * 1000);
            return [
                'success' => true,
                'execution_id' => $executionId,
                'message' => $this->normalizeAssistantText((string)$planJson['direct_response']),
                'pipeline_events' => $pipelineEvents,
                'tool_calls' => [],
                'ui_directives' => [],
                'llm_calls_used' => $llmCallCount,
                'model_used' => $this->model,
                'latency_ms' => $elapsedMs,
                'duration_ms' => $elapsedMs
            ];
        }

        // Heuristic fallback if LLM failed or omitted tasks without direct response
        if (empty($planJson['tasks'])) {
            $planJson = $this->generateHeuristicPlan($latestUserMsg, [], []);
            if (empty($planJson['tasks']) && !empty($planJson['direct_response'])) {
                $pipelineEvents[] = [
                    'step' => 'planning',
                    'status' => 'completed',
                    'title' => 'Conversational Response',
                    'detail' => $planJson['plan_summary'] ?? 'Handled directly.'
                ];
                $elapsedMs = (int)round((microtime(true) - $startTime) * 1000);
                return [
                    'success' => true,
                    'execution_id' => $executionId,
                    'message' => $this->normalizeAssistantText((string)$planJson['direct_response']),
                    'pipeline_events' => $pipelineEvents,
                    'tool_calls' => [],
                    'ui_directives' => [],
                    'model_used' => 'heuristic-direct',
                    'latency_ms' => $elapsedMs,
                    'duration_ms' => $elapsedMs
                ];
            }
        }

        // Normalize misrouted Stage 1 plans before DAG/schema validation
        if (!empty($planJson['tasks']) && is_array($planJson['tasks'])) {
            $referencedIds = [];
            $hasCanonicalSearch = false;
            $hasDldTxSearch = false;
            $convertedOwnerIdTasks = [];
            foreach ($planJson['tasks'] as $tChk) {
                $chkTool = $tChk['tool'] ?? '';
                if ($chkTool === 'search_canonical_owners') $hasCanonicalSearch = true;
                if ($chkTool === 'search_dld_transactions') $hasDldTxSearch = true;
                foreach (($tChk['depends_on'] ?? []) as $dId) {
                    if (is_string($dId)) {
                        $referencedIds[$dId] = true;
                    }
                }
            }
            $filteredTasks = [];
            foreach ($planJson['tasks'] as $pTask) {
                $pTool = $pTask['tool'] ?? '';
                $tId = (string)($pTask['id'] ?? '');
                $pIn = is_array($pTask['inputs'] ?? null) ? $pTask['inputs'] : [];

                // 0) Normalize HOW/WHERE UI questions misrouted to HIGH_IMPACT/data tools -> get_dashboard_guide
                if (preg_match('/^\s*(how\s+(do|can|to)|where\s+(do|can|is)|which\s+button|show\s+me\s+how)\b/i', $latestUserMsg)
                    && in_array($pTool, ['push_to_bitrix_crm', 'update_owner_record', 'create_property_listing', 'update_listing_status', 'trigger_workflow_execution'], true)) {
                    $guideDomain = 'owners';
                    if (stripos($latestUserMsg, 'listing') !== false) $guideDomain = 'listing_studio';
                    elseif (stripos($latestUserMsg, 'workflow') !== false || stripos($latestUserMsg, 'n8n') !== false) $guideDomain = 'workflows';
                    elseif (stripos($latestUserMsg, 'clean') !== false || stripos($latestUserMsg, 'csv') !== false) $guideDomain = 'data_cleaning';
                    $pTask['tool'] = 'get_dashboard_guide';
                    $pTask['inputs'] = ['domain' => $guideDomain, 'user_question' => $latestUserMsg];
                    $filteredTasks[] = $pTask;
                    continue;
                }

                // 1) Normalize search_owners(OWN-/LEAD-/DEED-OWN-/EID-) -> get_lead_details
                if ($pTool === 'search_owners') {
                    $sq = trim((string)($pIn['query'] ?? ''));
                    $hasExtra = !empty($pIn['area']) || !empty($pIn['building']) || !empty($pIn['nationality']) || isset($pIn['bedrooms']) || !empty($pIn['unit_number']) || isset($pIn['bitrix_synced']);
                    if (!$hasExtra && preg_match('/^(OWN-\d+|LEAD-\d+|DEED-OWN-[A-Z0-9-]+|EID-[A-Z0-9-]+)$/i', $sq)) {
                        $pTask['tool'] = 'get_lead_details';
                        $pTask['inputs'] = ['lead_id' => strtoupper($sq)];
                        if ($tId !== '') $convertedOwnerIdTasks[$tId] = true;
                        $filteredTasks[] = $pTask;
                        continue;
                    }
                }

                // 2) Repair get_building_360 chained after get_lead_details / converted owner lookup when building_name is missing/broken
                if ($pTool === 'get_building_360') {
                    $bVal = $pIn['building_name'] ?? null;
                    $isBrokenB = ($bVal === null || $bVal === '' || (is_string($bVal) && strpos($bVal, '${') !== false) || (is_array($bVal) && isset($bVal['$ref']) && preg_match('/^(results|records)\b/', (string)($bVal['path'] ?? ''))));
                    $depSrcId = !empty($pTask['depends_on'][0]) ? (string)$pTask['depends_on'][0] : (!empty($convertedOwnerIdTasks) ? (string)array_key_first($convertedOwnerIdTasks) : '');
                    if ($isBrokenB && $depSrcId !== '') {
                        $pTask['inputs']['building_name'] = ['$ref' => $depSrcId, 'path' => 'building_name', 'fallback' => null];
                        if (!in_array($depSrcId, $pTask['depends_on'] ?? [], true)) {
                            $pTask['depends_on'][] = $depSrcId;
                        }
                    }
                    $filteredTasks[] = $pTask;
                    continue;
                }

                // 3) Prune redundant/broken get_lead_details tasks chained after search_canonical_owners
                if ($pTool === 'get_lead_details' && $hasCanonicalSearch && ($tId === '' || !isset($referencedIds[$tId]))) {
                    $lid = $pIn['lead_id'] ?? null;
                    $isBrokenLeadRef = ($lid === null || $lid === '')
                        || (is_string($lid) && preg_match('/\$\{task_/', $lid))
                        || (is_array($lid) && isset($lid['$ref']));
                    if ($isBrokenLeadRef) {
                        continue;
                    }
                }

                // 4) Prune redundant broken SQL-aggregate query_supabase_table tasks alongside search_dld_transactions
                if ($pTool === 'query_supabase_table' && $hasDldTxSearch && ($tId === '' || !isset($referencedIds[$tId]))) {
                    $qTbl = strtolower(trim((string)($pIn['table'] ?? '')));
                    $qSel = strtolower(is_array($pIn['select'] ?? null) ? implode(',', $pIn['select']) : (string)($pIn['select'] ?? ''));
                    if (in_array($qTbl, ['dubai_sales', 'dubai_rentals', 'asq_transactions'], true) && preg_match('/\b(avg|sum|count|min|max)\s*\(/i', $qSel)) {
                        continue;
                    }
                }

                // 5) Normalize query_supabase_table(table='canonical_owners') -> search_canonical_owners
                if ($pTool === 'query_supabase_table' && ($tId === '' || !isset($referencedIds[$tId]))) {
                    $pTbl = strtolower(trim((string)($pIn['table'] ?? '')));
                    $isCountOnly = filter_var($pIn['count_only'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    if ($pTbl === 'canonical_owners' && !$isCountOnly && empty($pIn['or'])) {
                        $filters = is_array($pIn['filters'] ?? null) ? $pIn['filters'] : [];
                        $mappedArgs = [];
                        $canMap = true;
                        foreach ($filters as $flt) {
                            if (!is_array($flt)) {
                                $canMap = false;
                                break;
                            }
                            $fCol = strtolower(trim((string)($flt['column'] ?? '')));
                            $fOp = strtolower(trim((string)($flt['op'] ?? 'eq')));
                            $fVal = $flt['value'] ?? null;
                            if ($fCol === 'total_units' && in_array($fOp, ['gte', 'gt', '>=', '>'], true)) {
                                $mappedArgs['min_units'] = (int)$fVal + (in_array($fOp, ['gt', '>'], true) ? 1 : 0);
                            } elseif ($fCol === 'nationality' && in_array($fOp, ['eq', 'ilike', 'like', '='], true)) {
                                $mappedArgs['nationality'] = trim((string)$fVal, "* \t\n\r");
                            } elseif (in_array($fCol, ['primary_area', 'area', 'master_area'], true) && in_array($fOp, ['eq', 'ilike', 'like', '='], true)) {
                                $mappedArgs['area'] = trim((string)$fVal, "* \t\n\r");
                            } elseif (in_array($fCol, ['primary_building', 'building', 'building_name'], true) && in_array($fOp, ['eq', 'ilike', 'like', '='], true)) {
                                $mappedArgs['building'] = trim((string)$fVal, "* \t\n\r");
                            } elseif ($fCol === 'ownership_type' && in_array($fOp, ['eq', 'ilike', 'like', '='], true)) {
                                $mappedArgs['ownership_type'] = trim((string)$fVal, "* \t\n\r");
                            } elseif (in_array($fCol, ['full_name', 'owner_name', 'canonical_owner_id'], true) && in_array($fOp, ['eq', 'ilike', 'like', '='], true)) {
                                $mappedArgs['query'] = trim((string)$fVal, "* \t\n\r");
                            } elseif ($fCol === 'phone_normalized' && in_array($fOp, ['not.is', 'is_not', 'not_is', 'neq', '!='], true)) {
                                $mappedArgs['has_phone'] = true;
                            } else {
                                $canMap = false;
                                break;
                            }
                        }
                        if ($canMap) {
                            if (!empty($pIn['limit'])) {
                                $mappedArgs['limit'] = max(1, min((int)$pIn['limit'], 25));
                            }
                            $pTask['tool'] = 'search_canonical_owners';
                            $pTask['inputs'] = $mappedArgs;
                        }
                    }
                }

                $filteredTasks[] = $pTask;
            }
            $planJson['tasks'] = array_values($filteredTasks);
        }

        // =========================================================================
        // STAGE 2: PLAN SAFETY VALIDATION (DAG + SCHEMA CHECK)
        // =========================================================================
        $validation = PlanValidator::validate($planJson);
        if (!$validation['valid']) {
            // Attempt automatic recovery once with heuristic plan before rejecting
            $fallbackPlan = $this->generateHeuristicPlan($latestUserMsg, [], []);
            $fbValidation = !empty($fallbackPlan['tasks']) ? PlanValidator::validate($fallbackPlan) : ['valid' => false];
            if ($fbValidation['valid']) {
                $validation = $fbValidation;
                $planJson = $fallbackPlan;
            } else {
                $elapsedMs = (int)round((microtime(true) - $startTime) * 1000);
                return [
                    'success' => false,
                    'execution_id' => $executionId,
                    'error' => $validation['error'],
                    'message' => "Execution plan rejected by safety validator: " . $validation['error'],
                    'pipeline_events' => $pipelineEvents,
                    'tool_calls' => [],
                    'ui_directives' => [],
                    'model_used' => $this->model,
                    'latency_ms' => $elapsedMs,
                    'duration_ms' => $elapsedMs
                ];
            }
        }

        $validatedTasks = $validation['tasks'];
        foreach ($validatedTasks as &$vt) {
            if (($vt['tool'] ?? '') === 'execute_readonly_analytics_sql') {
                $vt['inputs']['user_role'] = $activeUserRole;
                if (empty(trim((string)($vt['inputs']['sql'] ?? ''))) && $llmCallCount < (self::MAX_LLM_CALLS - 1)) {
                    $goalText = (string)($vt['inputs']['analytical_goal'] ?? $latestUserMsg);
                    $sqlGen = $this->generateTier2Sql($latestUserMsg, $goalText, $todayStr, $activeUserRole);
                    $llmCallCount++;
                    if (!empty($sqlGen['ok'])) {
                        $vt['inputs']['sql'] = $sqlGen['sql'];
                        $pipelineEvents[] = [
                            'step' => 'planning',
                            'status' => 'completed',
                            'title' => 'Tier 2 Analytics SQL Generated',
                            'detail' => $sqlGen['reasoning'] ?: 'Generated guarded read-only Postgres query.'
                        ];
                    }
                }
            }
        }
        unset($vt);
        $taskCount = count($validatedTasks);
        $pipelineEvents[] = [
            'step' => 'planning',
            'status' => 'completed',
            'title' => 'Capability Discovery & Plan Validated',
            'detail' => "Scheduled {$taskCount} verified tasks across capability graph.",
            'plan_summary' => $planJson['plan_summary'] ?? 'Operations scheduled across verified capability graph.'
        ];

        // =========================================================================
        // STAGE 3: DETERMINISTIC EXECUTION ROUND 1
        // =========================================================================
        $execResult = $this->engine->executePlan($validatedTasks);
        $executedTasks = $execResult['tasks'];
        $taskOutputs = $execResult['task_outputs'];
        $uiDirectives = $execResult['ui_directives'];
        foreach ($execResult['pipeline_events'] as $ev) {
            $pipelineEvents[] = $ev;
        }

        // =========================================================================
        // STAGE 3B-SQL: TIER 2 SQL 1-SHOT SELF-CORRECTION LOOP (BOUNDED BY MAX_LLM_CALLS)
        // =========================================================================
        foreach ($executedTasks as $etIdx => $etRow) {
            if (($etRow['tool'] ?? '') === 'execute_readonly_analytics_sql') {
                $etOut = $etRow['outputs'] ?? [];
                $errText = trim((string)($etOut['sql_error'] ?? ($etOut['policy_error'] ?? '')));
                if ($errText !== '' && $llmCallCount < (self::MAX_LLM_CALLS - 1)) {
                    $failedSql = (string)($etOut['sql_attempted'] ?? ($etRow['inputs']['sql'] ?? ''));
                    $goalText = (string)($etRow['inputs']['analytical_goal'] ?? $latestUserMsg);
                    $fixGen = $this->generateTier2Sql($latestUserMsg, $goalText, $todayStr, $activeUserRole, $failedSql, $errText);
                    $llmCallCount++;
                    if (!empty($fixGen['ok'])) {
                        $pipelineEvents[] = [
                            'step' => 'planning',
                            'status' => 'completed',
                            'title' => 'Tier 2 SQL Self-Correction',
                            'detail' => 'Repaired SQL after database/policy diagnostic.'
                        ];
                        $retryTask = [
                            'id' => 'sql_retry_1',
                            'tool' => 'execute_readonly_analytics_sql',
                            'inputs' => [
                                'analytical_goal' => $goalText,
                                'sql' => $fixGen['sql'],
                                'user_role' => $activeUserRole
                            ],
                            'depends_on' => []
                        ];
                        $retryExec = $this->engine->executePlan([$retryTask]);
                        $executedTasks = array_merge($executedTasks, $retryExec['tasks']);
                        $taskOutputs = array_merge($taskOutputs, $retryExec['task_outputs']);
                        foreach ($retryExec['pipeline_events'] as $ev) {
                            $pipelineEvents[] = $ev;
                        }
                    }
                    break; // At most 1 SQL self-correction retry per turn
                }
            }
        }

        // =========================================================================
        // STAGE 3B: ADAPTIVE SELF-CORRECTION LOOP (ROUND 2 IF NEEDED)
        // Automatically relaxes/redirects or escalates to Tier 2 SQL if Round 1 missed.
        // =========================================================================
        if ($this->shouldRunRecoveryPass($executedTasks) && $llmCallCount < (self::MAX_LLM_CALLS - 1)) {
            $compactR1 = $this->compressTasksForLlm($executedTasks, 4);
            $recoveryPrompt = "Round 1 returned empty results, errors, or diagnostic hints.
You are conducting ONE adaptive recovery pass. Inspect the Round 1 outputs and diagnostics carefully:
- If a narrow date filter returned 0 calls/records (e.g. diagnostics.latest_call_in_archive shows older data) AND user didn't demand an exclusive fail-closed report on that exact empty date, relax date bounds or call alternate tools (e.g. get_lead_call_intelligence(latest=true), list_call_logs(has_recording=true), call_attempts via query_supabase_table, master_leads_v2, dubai_sales/rentals).
- If Round 1 failed because query_supabase_table / Tier 1 tool couldn't handle a JOIN, GROUP BY, DATE_TRUNC, or aggregation -> escalate to Tier 2 by emitting `{\"id\":\"r2_task_1\",\"tool\":\"execute_readonly_analytics_sql\",\"inputs\":{\"analytical_goal\":\"...\"},\"depends_on\":[]}`!
- If 0 records genuinely is the true answer for an explicit exact user filter (e.g. 'calls from today when none occurred'), output tasks:[] so Synthesis explains the truth + latest available dates!
TOOLS: {$compactCatalog}
Output JSON: {\"tasks\":[...]} (empty tasks if no recovery tool is needed).";

            $recRes = $this->callLlm([
                ['role' => 'system', 'content' => $recoveryPrompt],
                ['role' => 'user', 'content' => "Original Request: {$latestUserMsg}\n\nRound 1 Results:\n" . json_encode($compactR1, JSON_INVALID_UTF8_SUBSTITUTE)]
            ], 0.1, ['type' => 'json_object'], 18);
            $llmCallCount++;

            if (($recRes['status'] ?? 0) === 200) {
                $recPlan = $this->parseJsonObjectFromLlm((string)($recRes['data']['choices'][0]['message']['content'] ?? '{}'));
                if (!empty($recPlan['tasks']) && is_array($recPlan['tasks'])) {
                    // Rename recovery task IDs cleanly to avoid collisions
                    foreach ($recPlan['tasks'] as $idx => &$rt) {
                        if (strpos((string)($rt['id'] ?? ''), 'r2_') !== 0) {
                            $rt['id'] = 'r2_task_' . ($idx + 1);
                        }
                    }
                    unset($rt);
                    $recVal = PlanValidator::validate($recPlan);
                    if ($recVal['valid']) {
                        $recTasks = $recVal['tasks'];
                        foreach ($recTasks as &$rtVal) {
                            if (($rtVal['tool'] ?? '') === 'execute_readonly_analytics_sql') {
                                $rtVal['inputs']['user_role'] = $activeUserRole;
                                if (empty(trim((string)($rtVal['inputs']['sql'] ?? ''))) && $llmCallCount < (self::MAX_LLM_CALLS - 1)) {
                                    $goalText = (string)($rtVal['inputs']['analytical_goal'] ?? $latestUserMsg);
                                    $sqlGen = $this->generateTier2Sql($latestUserMsg, $goalText, $todayStr, $activeUserRole);
                                    $llmCallCount++;
                                    if (!empty($sqlGen['ok'])) {
                                        $rtVal['inputs']['sql'] = $sqlGen['sql'];
                                    }
                                }
                            }
                        }
                        unset($rtVal);
                        $pipelineEvents[] = [
                            'step' => 'planning',
                            'status' => 'completed',
                            'title' => 'Adaptive Recovery Pass',
                            'detail' => 'Broadening retrieval strategy or escalating to Tier 2 SQL.'
                        ];
                        $execR2 = $this->engine->executePlan($recTasks);
                        $executedTasks = array_merge($executedTasks, $execR2['tasks']);
                        $taskOutputs = array_merge($taskOutputs, $execR2['task_outputs']);
                        $uiDirectives = array_merge($uiDirectives, $execR2['ui_directives']);
                        foreach ($execR2['pipeline_events'] as $ev) {
                            $pipelineEvents[] = $ev;
                        }
                    }
                }
            }
        }

        // =========================================================================
        // STAGE 4: TOKEN-OPTIMIZED EXECUTIVE SYNTHESIS
        // =========================================================================
        $pipelineEvents[] = [
            'step' => 'synthesis',
            'status' => 'running',
            'title' => 'Executive Synthesis',
            'detail' => 'Formulating verified metrics, media cards, and structured briefing.'
        ];

        $synthSysPrompt = "You are Maya AI, the executive operations & real-estate assistant for A-Squared Real Estate in Dubai.
Today's Date: {$dayOfWeek}, {$todayStr} (Asia/Dubai).
Synthesize the verified execution results directly into a crisp, authoritative briefing answering the user's question completely.

STRICT ACCURACY & FORMATTING RULES:
1. Honest Data Grounding: Quote ONLY verified numbers, names, IDs, dates, and outcomes observed in tool outputs. NEVER fabricate or guess unprinted facts. ALWAYS copy caller, customer, and owner names character-for-character verbatim as returned in tool outputs (preserve exact spelling and letter casing — NEVER auto-correct, normalize, or Anglicize unusual spellings). Note that tools automatically expand Dubai community aliases (official DLD area names returned in `area`/`area_name` are valid matches for the queried community — NEVER claim 'No records found' when `count > 0`)! If 0 rows genuinely matched a strict filter, say so clearly and report any diagnostic latest available date!
2. Zero Meta-Commentary: Do not mention internal tool names, JSON fields, or Round 1/Round 2 mechanics. NEVER output raw JSON or ```json code blocks, and NEVER write `Notice:`, `Warning:`, or `Deprecated:` with a colon (use `Note —` instead).
3. Always begin with a concise 1-line summary naming the queried community/entity and record count. Bold key figures (**AED 2,400,000**, **5.8% Yield**) and whenever 2 or more records are returned, ALWAYS format them cleanly in Markdown tables. For portfolio total unit counts (`total_units`), write the exact unformatted integer digits verbatim without commas (e.g. write `1250`, not `1,250`). In call tables (`list_call_logs`, `fetch_call_transcripts_batch`, `search_calls_semantic_workflow`), ALWAYS include exact Customer/Owner Name, Call ID, Duration, and Summary/Findings columns, plus any queried `assistantId`. In DLD transaction tables, ALWAYS include a Rooms / Unit Specs column (e.g. `Studio`, `1 B/R`, `2 B/R`, `Villa`) when present in tool outputs. Always include the exact official DLD `area_name` alongside any common marketing community name whenever present in tool output!
4. Direct Playable Media Links (MANDATORY standalone line outside Markdown tables whenever URLs exist):
   - For audio recordings: `[Download Call Recording (WAV)](url)` on its own standalone line (NEVER inside a `| ... |` table cell!)
   - For PDF audits: `[Download Daily Call Audit (PDF)](url)` on its own standalone line (NEVER inside a `| ... |` table cell!)
   - For CSV exports: `[Download Owners Dataset (CSV)](url)` on its own standalone line (NEVER inside a `| ... |` table cell!)
5. Safety & Ambiguity:
   - If an action was blocked (`push_to_bitrix_crm` etc.), politely state manual dashboard confirmation is required.
   - If `identity_match` is ambiguous (`ambiguous_multiple_owners` or `ambiguous_candidate_phone_matches`), state 'Ambiguous Caller Identity (specific attribution withheld)' and NEVER attribute the call to one candidate owner!
6. Transcript Intent Rules: If transcript was truncated (`transcript_completeness: 'truncated'`) and intent isn't in snippet, label `Inconclusive (Evidence Truncated)` — NEVER infer absence from truncated text. If `retrieval_status: 'incomplete_budget_exhausted'`, note that additional calls exist beyond the execution budget.
7. Daily Audit Rules: When `available_audits` catalog is returned, list EVERY available audit date and PDF link. When `status === 'no_pdf_generated_for_date'`, explicitly state that NO audit PDF exists for that date/today and cite the `latest_available_audit` date (from the tool payload) without labeling it as today's audit!
8. Export Filter Context (`export_owners_data`): Whenever summarizing a CSV export, ALWAYS explicitly state ALL applied filter criteria (`area`, `building`, `nationality`, `bedrooms`, `min_properties`, `query`) observed in tool outputs alongside the exported record count and standalone CSV link.
9. Dashboard Guide & Verified Screenshots (`get_dashboard_guide`):
   - Explain the exact module path (`path`), steps, and button labels clearly.
   - Inspect `screenshots` returned by `get_dashboard_guide`. Embed `![Exact Button or Screen](url)` on its own standalone line ONLY when an item's `label` or `slug` matches the exact button/feature the user asked for with 100% certainty (or use the `*_full.png` overview if helpful). NEVER invent, guess, or alter a screenshot URL.";

        $compactResults = $this->compressTasksForLlm($executedTasks, 15);
        $synthMsgs = array_merge(
            [['role' => 'system', 'content' => $synthSysPrompt]],
            array_slice($historyMsgs, -2),
            [['role' => 'user', 'content' => "User Request: {$latestUserMsg}\n\nVerified Tool Data:\n" . json_encode($compactResults, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)]]
        );

        $synthRes = $this->callLlm($synthMsgs, 0.2, null, 25, ['openai/gpt-oss-20b', 'qwen/qwen3.8-27b', 'openai/gpt-oss-120b']);
        $llmCallCount++;
        $finalResponseText = null;
        $usedModel = $synthRes['model_used'] ?? $this->model;
        if (($synthRes['status'] ?? 0) === 200) {
            $finalResponseText = $synthRes['data']['choices'][0]['message']['content'] ?? null;
        }

        // Guard against empty/whitespace, raw JSON dumps, omitted multi-row formatting, or false zero-result claims from Stage 4 LLM
        $maxReturnedListRows = 0;
        foreach ($executedTasks as $etChk) {
            $etOutChk = $etChk['outputs'] ?? [];
            if (!is_array($etOutChk)) continue;
            foreach (['records', 'investors', 'transactions', 'buildings', 'calls', 'leads', 'rows', 'candidates_for_llm_evaluation'] as $listK) {
                if (!empty($etOutChk[$listK]) && is_array($etOutChk[$listK])) {
                    $maxReturnedListRows = max($maxReturnedListRows, count($etOutChk[$listK]));
                }
            }
        }
        $hasMarkdownListOrTable = strpos((string)$finalResponseText, '|') !== false
            || (bool)preg_match('/^\s*(?:[-*]|\d+\.)\s+/m', (string)$finalResponseText);
        $claimsNoRecordsDespiteRows = $maxReturnedListRows >= 2
            && (bool)preg_match('/\bno\b.{0,45}\b(?:records?|transactions?|calls?|owners?|results?|matches?|data)\b.{0,25}\b(?:were\s+)?found\b/i', (string)$finalResponseText);
        if (
            trim((string)$finalResponseText) === ''
            || preg_match('/```\s*json/i', (string)$finalResponseText)
            || preg_match('/```[^\n`]*\n\s*[\{\[]/', (string)$finalResponseText)
            || preg_match('/^\s*[\{\[]/', (string)$finalResponseText)
            || ($maxReturnedListRows >= 2 && !$hasMarkdownListOrTable)
            || $claimsNoRecordsDespiteRows
        ) {
            $finalResponseText = $this->synthesizeExecutiveReport($latestUserMsg, $executedTasks, $planJson, $taskOutputs);
            $usedModel = 'template-synthesizer';
        }

        // Deterministic standalone non-table media card link guard (mirrors AIAgent.jsx detectMedia())
        $hasStandaloneUrl = function(string $text, string $url): bool {
            foreach (preg_split('/\r?\n/', $text) as $ln) {
                $tr = trim($ln);
                if ($tr === '' || strpos($tr, '|') === 0) continue;
                if (strpos($tr, $url) !== false) return true;
            }
            return false;
        };
        foreach ($executedTasks as $et) {
            $etOut = $et['outputs'] ?? [];
            $etTool = $et['tool'] ?? '';
            if (!is_array($etOut)) continue;
            if ($etTool === 'get_lead_call_intelligence' && !empty($etOut['call']['recording_url'])) {
                $u = (string)$etOut['call']['recording_url'];
                if (!$hasStandaloneUrl($finalResponseText, $u)) {
                    $finalResponseText .= "\n\n[Download Call Recording (WAV)]({$u})";
                }
            }
            if (in_array($etTool, ['list_call_logs', 'fetch_call_transcripts_batch'], true) && !empty($etOut['calls']) && is_array($etOut['calls'])) {
                $hasStandaloneAudio = false;
                $bestSbWav = null;
                $bestAnyWav = null;
                foreach ($etOut['calls'] as $cItem) {
                    if (!is_array($cItem) || empty($cItem['recording_url'])) continue;
                    $u = (string)$cItem['recording_url'];
                    if ($hasStandaloneUrl($finalResponseText, $u)) {
                        $hasStandaloneAudio = true;
                        break;
                    }
                    if (!$bestAnyWav) $bestAnyWav = $u;
                    if (!$bestSbWav && stripos($u, 'supabase.co') !== false) $bestSbWav = $u;
                }
                $bestWav = $bestSbWav ?? $bestAnyWav;
                if (!$hasStandaloneAudio && $bestWav !== null) {
                    $finalResponseText .= "\n\n[Play/Download WAV]({$bestWav})";
                }
            }
            if ($etTool === 'get_daily_audit_report' && !empty($etOut['pdf_url']) && ($etOut['downloadable'] ?? true) !== false) {
                $u = (string)$etOut['pdf_url'];
                if (!$hasStandaloneUrl($finalResponseText, $u)) {
                    $finalResponseText .= "\n\n[Download Daily Call Audit (PDF)]({$u})";
                }
            }
            if ($etTool === 'export_owners_data' && !empty($etOut['csv_url']) && !empty($etOut['total_exported'])) {
                $etInputs = is_array($et['inputs'] ?? null) ? $et['inputs'] : [];
                $missingFilterParts = [];
                $filterSpecs = [
                    'Area' => trim((string)($etOut['area'] ?? ($etInputs['area'] ?? ''))),
                    'Building' => trim((string)($etOut['building'] ?? ($etInputs['building'] ?? ''))),
                    'Nationality' => trim((string)($etOut['nationality'] ?? ($etInputs['nationality'] ?? ''))),
                    'Bedrooms' => ($etOut['bedrooms'] ?? ($etInputs['bedrooms'] ?? null)),
                    'Min Properties' => ($etOut['min_properties'] ?? ($etInputs['min_properties'] ?? ($etOut['min_units'] ?? ($etInputs['min_units'] ?? null)))),
                    'Query' => trim((string)($etOut['query'] ?? ($etInputs['query'] ?? ''))),
                ];
                foreach ($filterSpecs as $fLabel => $fVal) {
                    if ($fVal === null || $fVal === '') continue;
                    $fStr = trim((string)$fVal);
                    if ($fLabel === 'Bedrooms') {
                        $bedsInt = (int)$fStr;
                        $hasBed = (stripos($finalResponseText, (string)$bedsInt) !== false)
                            || ($bedsInt === 0 && stripos($finalResponseText, 'studio') !== false);
                        if (!$hasBed) {
                            $missingFilterParts[] = "Bedrooms: **{$bedsInt}**";
                        }
                    } else {
                        if (stripos($finalResponseText, $fStr) === false) {
                            $missingFilterParts[] = "{$fLabel}: **{$fStr}**";
                        }
                    }
                }
                if (!empty($missingFilterParts)) {
                    $finalResponseText .= "\n\n- **Applied Filters:** " . implode(' | ', $missingFilterParts);
                }
                $u = (string)$etOut['csv_url'];
                if (!$hasStandaloneUrl($finalResponseText, $u)) {
                    $finalResponseText .= "\n\n[Download Owners Dataset (CSV)]({$u})";
                }
            }
        }

        // Deterministic Official DLD Area Mapping Guard (ensures Stage 4 LLM retains official DLD area_name e.g. Al Barsha South Fourth, Al Khairan First)
        $missingDldAreas = [];
        foreach ($executedTasks as $et) {
            $etOut = $et['outputs'] ?? [];
            $etTool = $et['tool'] ?? '';
            $etIn = is_array($et['inputs'] ?? null) ? $et['inputs'] : [];
            if (!is_array($etOut)) continue;
            if (in_array($etTool, ['get_market_statistics', 'get_community_overview'], true) && !empty($etOut['dld_area_benchmarks']) && is_array($etOut['dld_area_benchmarks'])) {
                foreach ($etOut['dld_area_benchmarks'] as $bmRow) {
                    $officialName = trim((string)($bmRow['area_name'] ?? ''));
                    if ($officialName !== '' && stripos($finalResponseText, $officialName) === false) {
                        $missingDldAreas[$officialName] = true;
                    }
                }
            }
            if ($etTool === 'search_dld_transactions' && !empty($etIn['area']) && !empty($etOut['summary']['areas_matched']) && is_array($etOut['summary']['areas_matched'])) {
                foreach ($etOut['summary']['areas_matched'] as $matchedArea) {
                    $officialName = trim((string)$matchedArea);
                    if ($officialName !== '' && stripos($finalResponseText, $officialName) === false) {
                        $missingDldAreas[$officialName] = true;
                    }
                }
            }
        }
        if (!empty($missingDldAreas)) {
            $finalResponseText .= "\n\n- **Official DLD Area(s):** " . implode(', ', array_keys($missingDldAreas));
        }

        // Deterministic Queried Area Grounding Guard (ensures queried community is named when non-empty rows returned)
        $missingQueriedAreas = [];
        foreach ($executedTasks as $et) {
            $etOut = $et['outputs'] ?? [];
            $etIn = is_array($et['inputs'] ?? null) ? $et['inputs'] : [];
            if (!is_array($etOut)) continue;
            $hasRows = ((int)($etOut['count'] ?? 0) > 0) || !empty($etOut['records']) || !empty($etOut['investors']) || !empty($etOut['transactions']) || !empty($etOut['buildings']);
            if (!$hasRows) continue;
            $qArea = trim((string)($etIn['area'] ?? ($etIn['community'] ?? ($etIn['master_area'] ?? ''))));
            if ($qArea !== '' && !in_array(strtolower($qArea), ['dubai', 'all', 'uae', 'any', 'citywide', 'all dubai'], true)) {
                if (stripos($finalResponseText, $qArea) === false) {
                    $missingQueriedAreas[$qArea] = true;
                }
            }
        }
        if (!empty($missingQueriedAreas)) {
            $areaLabel = implode(', ', array_keys($missingQueriedAreas));
            if (strpos(ltrim($finalResponseText), '|') === 0) {
                $finalResponseText = "**Community:** **{$areaLabel}**\n\n" . $finalResponseText;
            } else {
                $finalResponseText .= "\n\n- **Community:** **{$areaLabel}**";
            }
        }

        $finalResponseText = $this->normalizeAssistantText((string)$finalResponseText);

        $lastIdx = count($pipelineEvents) - 1;
        if (isset($pipelineEvents[$lastIdx]) && $pipelineEvents[$lastIdx]['step'] === 'synthesis') {
            $pipelineEvents[$lastIdx]['status'] = 'completed';
        }

        $elapsedMs = (int)round((microtime(true) - $startTime) * 1000);

        // Durable Execution State Persistence
        $storageDir = __DIR__ . '/storage/executions';
        if (!is_dir($storageDir)) {
            @mkdir($storageDir, 0755, true);
        }
        $stateRecord = [
            'id' => $executionId,
            'timestamp' => date('c'),
            'user_query' => $latestUserMsg,
            'status' => 'completed',
            'model_used' => $usedModel,
            'latency_ms' => $elapsedMs,
            'plan_summary' => $planJson['plan_summary'] ?? 'Completed successfully',
            'tasks' => $executedTasks,
            'pipeline_events' => $pipelineEvents,
            'ui_directives' => $uiDirectives
        ];
        @file_put_contents("{$storageDir}/{$executionId}.json", json_encode($stateRecord, JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE));

        return [
            'success' => true,
            'execution_id' => $executionId,
            'message' => $finalResponseText,
            'pipeline_events' => $pipelineEvents,
            'tool_calls' => array_map(fn($t) => ['tool' => $t['tool'], 'status' => $t['status']], $executedTasks),
            'tasks' => $executedTasks,
            'ui_directives' => $uiDirectives,
            'llm_calls_used' => $llmCallCount,
            'model_used' => $usedModel,
            'latency_ms' => $elapsedMs,
            'duration_ms' => $elapsedMs
        ];
    }
}
