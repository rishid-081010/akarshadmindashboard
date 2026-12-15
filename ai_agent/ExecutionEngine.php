<?php
// ai_agent/ExecutionEngine.php
// Deterministic Execution Engine with Dynamic Reference Resolution, Multi-Table Read Access, and High-Impact Guardrails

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
asq_ensure_ai_class('ToolRegistry', __DIR__ . '/ToolRegistry.php');

class ExecutionEngine {
    private string $supabaseUrl;
    private string $supabaseKey;
    private string $bitrixWebhook;
    private ?string $paginationSecret;

    public function __construct(
        string $supabaseUrl = 'https://qgxgtavkovqklijfpnfl.supabase.co/rest/v1',
        string $supabaseKey = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InFneGd0YXZrb3Zxa2xpamZwbmZsIiwicm9sZSI6InNlcnZpY2Vfcm9sZSIsImlhdCI6MTc3ODA2MDUzOSwiZXhwIjoyMDkzNjM2NTM5fQ.X8Lpgzpm1Xgb0v9qML9W6Xm3hDKCwFVeniJs39F5z54',
        string $bitrixWebhook = 'https://crm.asquared.ae/rest/6/se51vx22azw2dq1s/crm.lead.add.json',
        ?string $paginationSecret = null
    ) {
        $this->supabaseUrl = $supabaseUrl;
        $this->supabaseKey = $supabaseKey;
        $this->bitrixWebhook = $bitrixWebhook;

        if ($paginationSecret !== null) {
            $this->paginationSecret = trim($paginationSecret);
        } else {
            $sec = getenv('PAGINATION_SIGNING_SECRET') ?: (defined('PAGINATION_SIGNING_SECRET') ? PAGINATION_SIGNING_SECRET : null);
            $this->paginationSecret = $sec ? trim($sec) : null;
        }
    }

    public function getSupabaseKey(): string {
        return $this->supabaseKey;
    }

    public function getSupabaseUrl(): string {
        return $this->supabaseUrl;
    }

    public function getSigningKey(): string {
        if (empty($this->paginationSecret) || strlen($this->paginationSecret) < 32) {
            throw new \RuntimeException("PAGINATION_SIGNING_SECRET is missing or insufficiently strong (minimum 32 characters required). Fails closed for security.");
        }
        return hash('sha256', $this->paginationSecret . '::pagination_v1');
    }

    public function normalizeQueryFingerprint(array $queryContext): array {
        return [
            'date_preset' => trim((string)($queryContext['date_preset'] ?? '')),
            'date_from' => trim((string)($queryContext['date_from'] ?? '')),
            'date_to' => trim((string)($queryContext['date_to'] ?? '')),
            'status' => trim((string)($queryContext['status'] ?? '')),
            'assistant_id' => trim((string)($queryContext['assistant_id'] ?? '')),
            'phone' => trim((string)($queryContext['phone'] ?? '')),
            'broker_id' => trim((string)($queryContext['broker_id'] ?? '')),
            'min_duration' => (int)($queryContext['min_duration'] ?? 0),
            'has_recording' => !empty($queryContext['has_recording']),
            'keyword' => trim((string)($queryContext['keyword'] ?? '')),
            'limit' => (int)($queryContext['limit'] ?? 20)
        ];
    }

    public function generatePaginationToken(string $searchUpperBound, int $nextOffset = 0, array $queryContext = [], int $ttl = 3600, ?int $issuedAt = null): string {
        if ($ttl <= 0) {
            throw new \InvalidArgumentException('Pagination token TTL must be positive.');
        }
        $boundedTtl = max(60, min($ttl, 3600));

        if ($nextOffset < 0) {
            throw new \InvalidArgumentException('nextOffset must be non-negative.');
        }

        $now = $issuedAt ?? time();
        $fingerprint = $this->normalizeQueryFingerprint($queryContext);
        $payload = [
            'v' => 1,
            'search_upper_bound' => $searchUpperBound,
            'snapshot' => $searchUpperBound,
            'next_offset' => $nextOffset,
            'query_fingerprint' => $fingerprint,
            'query_hash' => hash('sha256', json_encode($fingerprint, JSON_UNESCAPED_SLASHES)),
            'issued_at' => $now,
            'expires_at' => $now + $boundedTtl
        ];
        $payloadJson = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $payloadB64 = rtrim(strtr(base64_encode($payloadJson), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $payloadB64, $this->getSigningKey());
        return "v1.{$payloadB64}.{$sig}";
    }

    public function validatePaginationToken(string $token, int $expectedOffset = 0, array $queryContext = []): array {
        try {
            $signingKey = $this->getSigningKey();
        } catch (\Throwable $e) {
            return ['valid' => false, 'error' => "Signing configuration failure: " . $e->getMessage()];
        }

        $parts = explode('.', trim($token));
        if (count($parts) !== 3 || $parts[0] !== 'v1') {
            return ['valid' => false, 'error' => "Invalid pagination token structure. Expected v1 backend-signed token."];
        }
        list($version, $payloadB64, $clientSig) = $parts;

        if (!preg_match('/^[0-9a-f]{64}$/i', $clientSig)) {
            return ['valid' => false, 'error' => "Pagination token signature invalid or tampered (expected 64-char hex signature)."];
        }

        $expectedSig = hash_hmac('sha256', $payloadB64, $signingKey);
        if (!hash_equals($expectedSig, $clientSig)) {
            return ['valid' => false, 'error' => "Pagination token signature invalid or tampered. Snapshot consistency violated."];
        }

        $payloadJson = base64_decode(strtr($payloadB64, '-_', '+/'), true);
        if ($payloadJson === false) {
            return ['valid' => false, 'error' => "Malformed pagination token base64 encoding."];
        }
        $payload = json_decode($payloadJson, true);
        if (!is_array($payload) || json_last_error() !== JSON_ERROR_NONE) {
            return ['valid' => false, 'error' => "Malformed pagination token payload."];
        }

        if (($payload['v'] ?? 0) !== 1) {
            return ['valid' => false, 'error' => "Unsupported pagination token version. Expected v: 1."];
        }

        $now = time();
        $issuedAt = (int)($payload['issued_at'] ?? 0);
        $expiresAt = (int)($payload['expires_at'] ?? 0);
        if ($issuedAt <= 0 || $issuedAt > ($now + 5)) {
            return ['valid' => false, 'error' => "Pagination token issued_at timestamp invalid or in the future."];
        }
        if ($now > $expiresAt) {
            return ['valid' => false, 'error' => "Pagination token expired. Please re-initiate query from page 1."];
        }
        if ($expiresAt <= $issuedAt || $expiresAt > ($issuedAt + 3600)) {
            return ['valid' => false, 'error' => "Pagination token expires_at timestamp malformed or exceeds maximum TTL."];
        }

        $upperBound = $payload['search_upper_bound'] ?? '';
        if (empty($upperBound) || !is_string($upperBound)) {
            return ['valid' => false, 'error' => "Malformed pagination token payload: missing search_upper_bound."];
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/', $upperBound)) {
            return ['valid' => false, 'error' => "Pagination token search_upper_bound is not a strict ISO 8601 timestamp with timezone."];
        }

        $parsedDate = \DateTimeImmutable::createFromFormat(\DateTimeInterface::ATOM, $upperBound);
        if ($parsedDate === false) {
            $parsedDate = \DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s.uP', $upperBound);
        }
        if ($parsedDate === false) {
            $parsedDate = \DateTimeImmutable::createFromFormat('Y-m-d\TH:i:sp', $upperBound);
        }
        if ($parsedDate === false) {
            return ['valid' => false, 'error' => "Pagination token search_upper_bound failed ISO 8601 strict format parsing."];
        }
        $dateErrors = \DateTimeImmutable::getLastErrors();
        if ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)) {
            return ['valid' => false, 'error' => "Pagination token search_upper_bound contains parser errors or warnings."];
        }

        if ($parsedDate->getTimestamp() > ($issuedAt + 5)) {
            return ['valid' => false, 'error' => "Pagination token search_upper_bound is in the future relative to token issued_at."];
        }

        if (!isset($payload['next_offset']) || !is_int($payload['next_offset']) || $payload['next_offset'] < 0) {
            return ['valid' => false, 'error' => "Pagination token next_offset must be a non-negative integer."];
        }
        if ($expectedOffset !== $payload['next_offset']) {
            return [
                'valid' => false,
                'error' => "Pagination offset out of sequence and does not match the token. Expected offset {$payload['next_offset']}, got {$expectedOffset}."
            ];
        }

        $expectedFingerprint = $this->normalizeQueryFingerprint($queryContext);
        $expectedHash = hash('sha256', json_encode($expectedFingerprint, JSON_UNESCAPED_SLASHES));

        $tokenHash = $payload['query_hash'] ?? null;
        if (empty($tokenHash) || !is_string($tokenHash)) {
            return ['valid' => false, 'error' => "Pagination token missing mandatory query_hash."];
        }
        if (!hash_equals($expectedHash, $tokenHash)) {
            return ['valid' => false, 'error' => "Pagination token query mismatch. Token was generated for a different query filter set."];
        }

        return ['valid' => true, 'snapshot' => $upperBound, 'payload' => $payload];
    }

    private function makeCurl(string $url, string $method = 'GET', array $headers = [], $body = null, bool $returnHeaders = false): array {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 25);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

        $respHeaders = [];
        if ($returnHeaders) {
            curl_setopt($ch, CURLOPT_HEADERFUNCTION, function($curl, $header) use (&$respHeaders) {
                $len = strlen($header);
                $parts = explode(':', $header, 2);
                if (count($parts) === 2) {
                    $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return $len;
            });
        }

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($body) curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($body) ? $body : json_encode($body));
        } elseif ($method === 'PATCH') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
            if ($body) curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($body) ? $body : json_encode($body));
        }

        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }

        $response = curl_exec($ch);
        $curlErrno = curl_errno($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curlErrno !== 0 || $httpCode === 0) {
            error_log("ExecutionEngine: cURL transport error ({$curlErrno}): {$curlError} for URL: {$url}");
            return [
                'status' => 0,
                'success' => false,
                'data' => null,
                'error' => 'Internal network transport error contacting upstream service. Request logged.',
                'raw' => null,
                'headers' => $respHeaders
            ];
        }

        if ($httpCode === 204) {
            return [
                'status' => 204,
                'success' => true,
                'data' => [],
                'error' => null,
                'raw' => '',
                'headers' => $respHeaders
            ];
        }

        if ($httpCode >= 300 && $httpCode < 400) {
            error_log("ExecutionEngine: Unhandled HTTP redirect ({$httpCode}) from {$url}");
            return [
                'status' => $httpCode,
                'success' => false,
                'data' => null,
                'error' => 'Upstream service redirected the request (HTTP ' . $httpCode . '). Request logged.',
                'raw' => null,
                'headers' => $respHeaders
            ];
        }

        if ($httpCode >= 400) {
            error_log("ExecutionEngine: HTTP {$httpCode} error from upstream service. URL: {$url}. Response: " . substr((string)$response, 0, 500));
            return [
                'status' => $httpCode,
                'success' => false,
                'data' => null,
                'error' => 'Upstream service error (HTTP ' . $httpCode . '). Request logged for system administrator.',
                'raw' => null,
                'headers' => $respHeaders
            ];
        }

        if ($response === false || $response === '') {
            error_log("ExecutionEngine: Unexpected empty body on HTTP {$httpCode} from {$url}");
            return [
                'status' => $httpCode,
                'success' => false,
                'data' => null,
                'error' => 'Upstream service returned an empty body when data was expected.',
                'raw' => null,
                'headers' => $respHeaders
            ];
        }

        $decoded = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("ExecutionEngine: Malformed JSON from {$url}. Error: " . json_last_error_msg() . ". Response snippet: " . substr($response, 0, 200));
            return [
                'status' => $httpCode,
                'success' => false,
                'data' => null,
                'error' => 'Upstream service returned malformed JSON response. Request logged.',
                'raw' => null,
                'headers' => $respHeaders
            ];
        }

        return [
            'status' => $httpCode,
            'success' => true,
            'data' => $decoded,
            'error' => null,
            'raw' => $response,
            'headers' => $respHeaders
        ];
    }

    /**
     * Fast count query via PostgREST Content-Range header.
     */
    private function getTableCount(string $table, string $filterQuery = '', bool $estimated = false): ?int {
        $prefer = $estimated ? 'count=estimated' : 'count=exact';
        $sep = ($filterQuery !== '' && strpos($filterQuery, '?') === false) ? '&' : '';
        $q = $filterQuery !== '' ? ltrim($filterQuery, '&') . '&' : '';
        $url = "{$this->supabaseUrl}/{$table}?{$q}select=count";
        $res = $this->makeCurl($url, 'GET', [
            "apikey: {$this->supabaseKey}",
            "Authorization: Bearer {$this->supabaseKey}",
            "Prefer: {$prefer}",
            "Range: 0-0"
        ], null, true);

        $range = $res['headers']['content-range'] ?? '';
        if (preg_match('/\/(\d+)$/', $range, $m)) {
            return (int)$m[1];
        }
        return null;
    }

    /**
     * Bidirectional Dubai marketing <-> official DLD community alias expansion.
     * Ensures searching either name hits BOTH marketing records and official DLD benchmarks.
     */
    private function expandDubaiAreaAliases(string $area): array {
        $clean = trim($area);
        if ($clean === '') return [];
        $low = strtolower($clean);
        if (strlen($low) < 3 || in_array($low, ['dubai', 'city', 'uae', 'all', 'the', 'al', 'dubai uae', 'all dubai'], true)) {
            return [$clean];
        }

        $groups = [
            ['Dubai Marina', 'Marsa Dubai'],
            ['Marina', 'Dubai Marina', 'Marsa Dubai'],
            ['Business Bay', 'Al Khaleej Al Tejari'],
            ['Downtown Dubai', 'Downtown', 'Burj Khalifa'],
            ['JVC', 'Jumeirah Village Circle', 'Al Barsha South Fourth'],
            ['JVT', 'Jumeirah Village Triangle', 'Al Barsha South Fifth'],
            ['Palm Jumeirah', 'Palm', 'Nakhlat Jumeira'],
            ['JLT', 'Jumeirah Lakes Towers', 'Al Thanyah Fifth'],
            ['Dubai Hills', 'Dubai Hills Estate', 'Hadaeq Sheikh Mohammed Bin Rashid'],
            ['Dubai Creek Harbour', 'Creek Harbour', 'Al Khairan First'],
            ['MBR City', 'Mohammed Bin Rashid City', 'Sobha Hartland', 'Al Merkadh'],
            ['Dubai South', 'Madinat Al Mataar'],
            ['DIFC', 'Trade Center First', 'Trade Centre First', 'Trade Center Second'],
            ['JBR', 'Jumeirah Beach Residence', 'Marsa Dubai'],
            ['Damac Hills', 'Al Hebiah Third', 'Al Hebiah Fourth'],
            ['Motor City', 'Al Hebiah First', 'Dubai Sports City', 'Sports City', 'Al Hebiah Fourth'],
            ['Town Square', 'Al Yelayiss 2', 'Nshama'],
            ['Arabian Ranches', 'Wadi Al Safa 5', 'Wadi Al Safa 6', 'Wadi Al Safa 7'],
            ['Arjan', 'Al Barshaa South Third', 'Al Barsha South Third'],
            ['International City', 'Al Warsan First'],
            ['Discovery Gardens', 'Jabal Ali First'],
            ['The Greens', 'Al Thanyah Third'],
            ['The Views', 'Al Thanyah Third'],
            ['Barsha Heights', 'Tecom', 'Al Thanyah First'],
            ['Al Furjan', 'Jabal Ali First'],
            ['Meydan', 'Nad Al Shiba First', 'Al Merkadh']
        ];

        $matches = [$clean];
        $exactFound = false;
        foreach ($groups as $g) {
            foreach ($g as $alias) {
                if (strtolower($alias) === $low) {
                    $exactFound = true;
                    foreach ($g as $item) {
                        $matches[] = $item;
                    }
                    break;
                }
            }
        }
        if (!$exactFound && strlen($low) >= 5) {
            foreach ($groups as $g) {
                foreach ($g as $alias) {
                    $aLow = strtolower($alias);
                    if (strlen($aLow) >= 4 && (strpos($aLow, $low) !== false || strpos($low, $aLow) !== false)) {
                        foreach ($g as $item) {
                            $matches[] = $item;
                        }
                        break;
                    }
                }
            }
        }
        return array_values(array_unique($matches));
    }

    /**
     * Strips PostgREST delimiter characters (commas, parens, wildcards) before rawurlencode().
     */
    private function sanitizePostgrestToken(string $val): string {
        $clean = str_replace([',', '(', ')', '*', "\r", "\n"], ' ', trim($val));
        $clean = preg_replace('/\s+/', ' ', $clean);
        return trim((string)$clean);
    }

    /**
     * Maps common nationality demonyms and abbreviations to stored Supabase country names.
     */
    private function getNationalityMap(): array {
        return [
            'indian' => 'India', 'india' => 'India',
            'syrian' => 'Syria', 'syria' => 'Syria',
            'british' => 'United Kingdom', 'uk' => 'United Kingdom', 'u.k.' => 'United Kingdom', 'english' => 'United Kingdom', 'scottish' => 'United Kingdom', 'welsh' => 'United Kingdom', 'united kingdom' => 'United Kingdom', 'britain' => 'United Kingdom', 'great britain' => 'United Kingdom',
            'emirati' => 'United Arab Emirates', 'uae' => 'United Arab Emirates', 'united arab emirates' => 'United Arab Emirates',
            'pakistani' => 'Pakistan', 'pakistan' => 'Pakistan',
            'russian' => 'Russia', 'russia' => 'Russia',
            'lebanese' => 'Lebanon', 'lebanon' => 'Lebanon',
            'egyptian' => 'Egypt', 'egypt' => 'Egypt',
            'iranian' => 'Iran', 'iran' => 'Iran',
            'american' => 'United States', 'us' => 'United States', 'usa' => 'United States', 'united states' => 'United States',
            'canadian' => 'Canada', 'canada' => 'Canada',
            'french' => 'France', 'france' => 'France',
            'german' => 'Germany', 'germany' => 'Germany',
            'greek' => 'Greece', 'greece' => 'Greece',
            'chinese' => 'China', 'china' => 'China',
            'saudi' => 'Saudi Arabia', 'saudi arabia' => 'Saudi Arabia',
            'jordanian' => 'Jordan', 'jordan' => 'Jordan',
            'italian' => 'Italy', 'italy' => 'Italy',
            'turkish' => 'Turkey', 'turkey' => 'Turkey',
            'spanish' => 'Spain', 'spain' => 'Spain',
            'australian' => 'Australia', 'australia' => 'Australia',
            'swiss' => 'Switzerland', 'switzerland' => 'Switzerland',
            'dutch' => 'Netherlands', 'netherlands' => 'Netherlands',
            'irish' => 'Ireland', 'ireland' => 'Ireland',
            'portuguese' => 'Portugal', 'portugal' => 'Portugal',
            'brazilian' => 'Brazil', 'brazil' => 'Brazil',
            'filipino' => 'Philippines', 'philippines' => 'Philippines',
            'japanese' => 'Japan', 'japan' => 'Japan',
            'korean' => 'South Korea', 'south korean' => 'South Korea', 'south korea' => 'South Korea',
            'nigerian' => 'Nigeria', 'nigeria' => 'Nigeria',
            'south african' => 'South Africa', 'south africa' => 'South Africa',
            'kuwaiti' => 'Kuwait', 'kuwait' => 'Kuwait',
            'qatari' => 'Qatar', 'qatar' => 'Qatar',
            'omani' => 'Oman', 'oman' => 'Oman',
            'bahraini' => 'Bahrain', 'bahrain' => 'Bahrain',
            'iraqi' => 'Iraq', 'iraq' => 'Iraq',
            'moroccan' => 'Morocco', 'morocco' => 'Morocco',
            'tunisian' => 'Tunisia', 'tunisia' => 'Tunisia',
            'algerian' => 'Algeria', 'algeria' => 'Algeria',
            'ukrainian' => 'Ukraine', 'ukraine' => 'Ukraine',
            'polish' => 'Poland', 'poland' => 'Poland',
            'swedish' => 'Sweden', 'sweden' => 'Sweden',
            'norwegian' => 'Norway', 'norway' => 'Norway',
            'danish' => 'Denmark', 'denmark' => 'Denmark',
            'belgian' => 'Belgium', 'belgium' => 'Belgium',
            'austrian' => 'Austria', 'austria' => 'Austria',
            'cypriot' => 'Cyprus', 'cyprus' => 'Cyprus',
            'singaporean' => 'Singapore', 'singapore' => 'Singapore',
            'malaysian' => 'Malaysia', 'malaysia' => 'Malaysia',
            'indonesian' => 'Indonesia', 'indonesia' => 'Indonesia',
            'bangladeshi' => 'Bangladesh', 'bangladesh' => 'Bangladesh',
            'sri lankan' => 'Sri Lanka', 'sri lanka' => 'Sri Lanka',
            'nepali' => 'Nepal', 'nepal' => 'Nepal',
            'kenyan' => 'Kenya', 'kenya' => 'Kenya',
            'sudanese' => 'Sudan', 'sudan' => 'Sudan',
        ];
    }

    private function normalizeNationality(string $nat): string {
        $clean = strtolower(trim($nat));
        if ($clean === '') return '';
        $map = $this->getNationalityMap();
        return $map[$clean] ?? trim($nat);
    }

    private function isNationalityTerm(string $val): ?string {
        $clean = strtolower(trim($val));
        if ($clean === '') return null;
        $map = $this->getNationalityMap();
        return $map[$clean] ?? null;
    }

    private function parseBoolArg($val): ?bool {
        if ($val === null || $val === '') return null;
        if (is_bool($val)) return $val;
        return filter_var($val, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    }

    private function stripNoiseOwnerQuery(string $rawQ, bool $hasStructuredFilter): string {
        $q = trim($rawQ);
        if ($q === '' || !$hasStructuredFilter) return $q;
        if (preg_match('/^(?:verified\s+)?(?:phone\s+)?(?:numbers?|phones?|owners?|properties|property|units?|studios?|investors?|multi[- ]?(?:unit|property)|records?|list|all|any|dubai|uae|with\s+verified\s+phones?)$/i', $q)) {
            return '';
        }
        return $q;
    }

    /**
     * Fast B-tree indexed phone lookup on owners_data (exact E.164 eq. first, 9-digit ilike fallback).
     */
    private function fetchOwnersByPhone(string $phone, int $limit = 10): array {
        $authHeaders = ["apikey: {$this->supabaseKey}", "Authorization: Bearer {$this->supabaseKey}"];
        $canon = $this->canonicalPhone($phone);
        if ($canon !== '') {
            $eqRes = $this->makeCurl("{$this->supabaseUrl}/owners_data?phone_normalized=eq." . rawurlencode($canon) . "&limit={$limit}", 'GET', $authHeaders);
            if (!empty($eqRes['data']) && is_array($eqRes['data'])) {
                return $eqRes['data'];
            }
        }
        $cleanPhone = preg_replace('/[^\d]/', '', $phone);
        $sub = strlen($cleanPhone) >= 9 ? substr($cleanPhone, -9) : substr($cleanPhone, -8);
        if ($sub === '') return [];
        $res = $this->makeCurl("{$this->supabaseUrl}/owners_data?phone_normalized=ilike.*" . rawurlencode($sub) . "*&limit={$limit}", 'GET', $authHeaders);
        return is_array($res['data'] ?? null) ? $res['data'] : [];
    }

    /**
     * Selects the most substantive call row.
     * When $preferPlayable is true (latest=true), prioritizes playable Supabase WAVs >=15s.
     * When $preferPlayable is false (phone/lead lookup), prioritizes recent substantive calls (>=45s with summary)
     * before falling back to Supabase WAVs >=15s, preventing old calls from overriding 179s+ calls.
     */
    private function selectBestCallRow(array $rows, bool $preferPlayable = false): ?array {
        if (empty($rows)) return null;
        if (!$preferPlayable) {
            foreach ($rows as $r) {
                $dur = (int)($r['duration_seconds'] ?? 0);
                $sum = trim((string)($r['summary'] ?? ''));
                if ($dur >= 45 && $sum !== '') return $r;
            }
        }
        foreach ($rows as $r) {
            $dur = (int)($r['duration_seconds'] ?? 0);
            $rec = (string)($r['recording_url'] ?? '');
            if ($dur >= 15 && stripos($rec, 'supabase.co') !== false) return $r;
        }
        foreach ($rows as $r) {
            $dur = (int)($r['duration_seconds'] ?? 0);
            $rec = trim((string)($r['recording_url'] ?? ''));
            if ($dur >= 15 && $rec !== '') return $r;
        }
        foreach ($rows as $r) {
            $dur = (int)($r['duration_seconds'] ?? 0);
            $tr = $r['transcript'] ?? '';
            $hasTr = is_string($tr) ? (trim($tr) !== '' && trim($tr) !== 'No text transcript available.') : !empty($tr);
            if ($dur >= 15 || $hasTr) return $r;
        }
        return $rows[0];
    }

    /**
     * Builds a safe PostgREST or=(...) clause (without leading &) across columns or aliases.
     */
    private function buildAreaOrClause(string $column, string $area): string {
        $aliases = $this->expandDubaiAreaAliases($area);
        if (empty($aliases)) return '';
        $parts = [];
        foreach ($aliases as $a) {
            $safe = $this->sanitizePostgrestToken($a);
            if ($safe !== '') {
                $parts[] = "{$column}.ilike.*" . rawurlencode($safe) . "*";
            }
        }
        return empty($parts) ? '' : "or=(" . implode(',', $parts) . ")";
    }

    /**
     * Appends one or more OR expressions cleanly without overwriting multiple &or= parameters in PostgREST.
     */
    private function appendOrClauses(string $url, array $orClauses): string {
        $clean = array_values(array_filter($orClauses));
        if (empty($clean)) return $url;
        if (count($clean) === 1) {
            return $url . "&" . $clean[0];
        }
        $inner = array_map(function($c) {
            $trimmed = trim($c);
            if (preg_match('/^(or|and)=(.+)$/s', $trimmed, $m)) {
                return $m[1] . $m[2];
            }
            return $trimmed;
        }, $clean);
        return $url . "&and=(" . implode(',', $inner) . ")";
    }

    /**
     * Allowlisted read-only tables/views and strict column sanitization rules.
     */
    private function getAllowedReadTables(): array {
        return [
            'owners_data' => ['sensitive' => [], 'large' => true],
            'verified_owners_data_v1' => ['sensitive' => [], 'large' => true],
            'canonical_owners' => ['sensitive' => [], 'large' => true],
            'verified_canonical_owners_v1' => ['sensitive' => [], 'large' => true],
            'canonical_buildings' => ['sensitive' => []],
            'v_canonical_buildings' => ['sensitive' => []],
            'building_directory_stats' => ['sensitive' => []],
            'real_estate_listings' => ['sensitive' => []],
            'real_estate_images' => ['sensitive' => []],
            'asq_transactions' => ['sensitive' => []],
            'dubai_sales' => ['sensitive' => [], 'large' => true],
            'dubai_rentals' => ['sensitive' => [], 'large' => true],
            'market_area_benchmarks_v1' => ['sensitive' => []],
            'market_building_benchmarks_v1' => ['sensitive' => []],
            'vapi_call_logs' => ['sensitive' => []],
            'vapi_call_logs_nf' => ['sensitive' => []],
            'call_attempts' => ['sensitive' => []],
            'call_sessions' => ['sensitive' => ['lease_token']],
            'scheduled_calls' => ['sensitive' => []],
            'call_queue' => ['sensitive' => []],
            'call_queue_v2' => ['sensitive' => []],
            'master_leads' => ['sensitive' => []],
            'master_leads_v2' => ['sensitive' => []],
            'bayut_inbound_enquiries' => ['sensitive' => []],
            'bayut_chat_messages' => ['sensitive' => []],
            'bayut_inventory' => ['sensitive' => []],
            'v2_whatsapp_messages' => ['sensitive' => []],
            'scheduled_whatsapp_messages' => ['sensitive' => []],
            'leads' => ['sensitive' => []],
            'intro' => ['sensitive' => []],
            'follow_up' => ['sensitive' => []],
            'nurture_leads' => ['sensitive' => []],
            'suppression_list' => ['sensitive' => []],
            'voice_agents' => ['sensitive' => []],
            'workflow_events' => ['sensitive' => ['idempotency_key']],
            'asq_automation_runs' => ['sensitive' => []],
            'asq_crm_actions_v1' => ['sensitive' => ['lease_token']],
            'asq_crm_events_v1' => ['sensitive' => ['lease_token']],
            'asq_crm_quality_reviews' => ['sensitive' => []],
            'asq_owner_outcome_reviews' => ['sensitive' => []],
            'asq_review_queue' => ['sensitive' => []],
            'asq_source_versions' => ['sensitive' => []],
            'dashboard_employees' => ['default_select' => 'id,name,email,role,role_id,phone,department,status,last_login,created_at', 'sensitive' => ['password']],
            'employees' => ['default_select' => 'id,name,email,role,role_id,phone,department,status,last_login,created_at', 'sensitive' => ['password']],
            'roles' => ['sensitive' => []],
            'dashboard_roles' => ['sensitive' => []],
            'view_call_history' => ['sensitive' => []],
            'view_capacity_monitor' => ['sensitive' => []],
            'view_currently_calling' => ['sensitive' => []],
            'view_did_not_answer' => ['sensitive' => []],
            'view_exhausted_leads' => ['sensitive' => []],
            'view_fresh_leads' => ['sensitive' => []],
            'view_inactive_leads' => ['sensitive' => []],
            'view_needs_human' => ['sensitive' => []],
            'view_overdue_retries' => ['sensitive' => []],
            'view_qualified_leads' => ['sensitive' => []],
            'view_suppressed_leads' => ['sensitive' => []],
        ];
    }

    private function sanitizeRows(array $rows, array $extraBlocked = []): array {
        $blockedKeys = array_unique(array_merge([
            'password', 'password_hash', 'reset_token', 'token', 'secret', 'api_key', 'auth_token', 'lease_token'
        ], $extraBlocked));

        $clean = [];
        foreach ($rows as $row) {
            if (!is_array($row)) continue;
            foreach ($blockedKeys as $bk) {
                unset($row[$bk]);
            }
            $clean[] = $row;
        }
        return $clean;
    }

    /**
     * Pulls live workflow & execution telemetry from the n8n proxy (with static fallback only if unreachable).
     */
    private function fetchLiveN8nTelemetry(): ?array {
        $liveRes = $this->makeCurl('https://dashboard.asquared.ae/dashboard/api_n8n.php?refresh=1', 'GET', ['Accept: application/json']);
        if (!empty($liveRes['success']) && is_array($liveRes['data']) && !empty($liveRes['data']['workflows'])) {
            return $liveRes['data'];
        }
        $telFile = __DIR__ . '/../n8n_telemetry.json';
        return file_exists($telFile) ? json_decode((string)file_get_contents($telFile), true) : null;
    }

    /**
     * Scans real audit files on disk inside client/public/audits.
     */
    private function listAvailableAuditFiles(): array {
        $dir = __DIR__ . '/../audits';
        if (!is_dir($dir)) return [];
        $files = @scandir($dir) ?: [];
        $audits = [];
        foreach ($files as $f) {
            if (preg_match('/^AS_PROPERTIES_DAILY_CALL_AUDIT_(\d{4})(\d{2})(\d{2})\.pdf$/i', $f, $m)) {
                $dateStr = "{$m[1]}-{$m[2]}-{$m[3]}";
                $audits[$dateStr] = [
                    'date' => $dateStr,
                    'pdf_filename' => $f,
                    'pdf_url' => "https://dashboard.asquared.ae/dashboard/audits/{$f}"
                ];
            }
        }
        krsort($audits);
        return array_values($audits);
    }

    private function resolveOwnerIdentity(array $matchedOwners, ?string $callPhone = null): array {
        $count = count($matchedOwners);
        if ($count === 0) {
            return [
                'identity_status' => 'unmatched_in_owners_db',
                'owner' => null,
                'matched_owners_count' => 0,
                'candidate_owners' => []
            ];
        }

        if (!empty($callPhone)) {
            $canonCallPhone = $this->canonicalPhone($callPhone);
            $strictlyVerified = [];
            foreach ($matchedOwners as $mo) {
                if (!empty($mo['phone_normalized']) && $this->canonicalPhone($mo['phone_normalized']) === $canonCallPhone) {
                    $strictlyVerified[] = $mo;
                }
            }

            if (count($strictlyVerified) === 1) {
                return [
                    'identity_status' => 'exact_unique',
                    'owner' => $strictlyVerified[0],
                    'matched_owners_count' => 1,
                    'candidate_owners' => $strictlyVerified
                ];
            } elseif (count($strictlyVerified) > 1) {
                return [
                    'identity_status' => 'ambiguous_multiple_owners',
                    'owner' => null,
                    'matched_owners_count' => count($strictlyVerified),
                    'candidate_owners' => $strictlyVerified
                ];
            } else {
                return [
                    'identity_status' => 'ambiguous_candidate_phone_matches',
                    'owner' => null,
                    'matched_owners_count' => $count,
                    'candidate_owners' => $matchedOwners
                ];
            }
        }

        if ($count === 1) {
            return [
                'identity_status' => 'exact_unique',
                'owner' => $matchedOwners[0],
                'matched_owners_count' => 1,
                'candidate_owners' => $matchedOwners
            ];
        }

        return [
            'identity_status' => 'ambiguous_multiple_owners',
            'owner' => null,
            'matched_owners_count' => $count,
            'candidate_owners' => $matchedOwners
        ];
    }

    public function canonicalPhone(string $phone): string {
        $digits = preg_replace('/[^\d]/', '', trim($phone));
        if (empty($digits)) return '';
        if (strpos($digits, '971') === 0) {
            return '+' . $digits;
        } elseif (strpos($digits, '05') === 0) {
            return '+971' . substr($digits, 1);
        } elseif (strpos($digits, '5') === 0 && strlen($digits) === 9) {
            return '+971' . $digits;
        }
        return '+' . $digits;
    }

    public function resolveReferences($input, array $taskOutputs) {
        if (is_array($input) && isset($input['$ref'])) {
            $sourceTaskId = $input['$ref'];
            $pathStr = $input['path'] ?? '';
            $fallback = $input['fallback'] ?? null;
            $current = $taskOutputs[$sourceTaskId] ?? null;

            if ($current === null) {
                return $fallback;
            }

            if (empty($pathStr)) {
                return $current;
            }

            $parts = explode('.', $pathStr);
            foreach ($parts as $pIdx => $p) {
                if (is_array($current)) {
                    if (array_key_exists($p, $current)) {
                        $current = $current[$p];
                    } elseif (is_numeric($p) && array_key_exists((int)$p, $current)) {
                        $current = $current[(int)$p];
                    } elseif ($pIdx === 0 && in_array($p, ['lead', 'owner_profile', 'owner', 'profile'], true) && !array_key_exists($p, $current)) {
                        continue;
                    } elseif ($pIdx === 0 && isset($current['lead']) && is_array($current['lead']) && array_key_exists($p, $current['lead'])) {
                        $current = $current['lead'][$p];
                    } else {
                        return $fallback;
                    }
                } else {
                    return $fallback;
                }
            }

            return $current ?? $fallback;
        }

        if (is_string($input) && strpos($input, '$task_') === 0) {
            $parts = explode('.', substr($input, 1));
            $sourceTaskId = $parts[0];
            $current = $taskOutputs[$sourceTaskId] ?? null;

            if ($current === null) {
                return $input;
            }

            for ($i = 1; $i < count($parts); $i++) {
                $prop = $parts[$i];
                if (preg_match('/^([a-zA-Z0-9_]+)\[(\d+)\]$/', $prop, $m)) {
                    $arrayName = $m[1];
                    $idx = (int)$m[2];
                    $current = $current[$arrayName][$idx] ?? null;
                } elseif (is_numeric($prop) && is_array($current)) {
                    $current = $current[(int)$prop] ?? null;
                } else {
                    $current = $current[$prop] ?? null;
                }
                if ($current === null) break;
            }

            return $current ?? $input;
        }

        if (is_array($input)) {
            $resolved = [];
            foreach ($input as $k => $v) {
                $resolved[$k] = $this->resolveReferences($v, $taskOutputs);
            }
            return $resolved;
        }

        return $input;
    }

    public function executePlan(array $tasks): array {
        $taskOutputs = [];
        $executionLog = [];
        $pipelineEvents = [];
        $uiDirectives = [];
        $completedTasks = [];

        $remaining = $tasks;
        $iteration = 0;
        $maxIterations = count($tasks) * 2 + 2;

        while (!empty($remaining) && $iteration < $maxIterations) {
            $iteration++;
            $readyTasks = [];
            $unready = [];

            foreach ($remaining as $t) {
                $deps = $t['depends_on'] ?? [];
                $depsSatisfied = true;
                foreach ($deps as $dep) {
                    if (!isset($completedTasks[$dep])) {
                        $depsSatisfied = false;
                        break;
                    }
                }
                if ($depsSatisfied) {
                    $readyTasks[] = $t;
                } else {
                    $unready[] = $t;
                }
            }

            if (empty($readyTasks)) {
                foreach ($unready as $failedDep) {
                    $executionLog[] = [
                        'id' => $failedDep['id'],
                        'tool' => $failedDep['tool'],
                        'status' => 'skipped',
                        'error' => "Prerequisite tasks failed or could not be resolved."
                    ];
                    $pipelineEvents[] = [
                        'step' => 'task',
                        'task_id' => $failedDep['id'],
                        'tool' => $failedDep['tool'],
                        'status' => 'skipped',
                        'title' => "Skipped {$failedDep['tool']}",
                        'detail' => "Dependencies unsatisfied."
                    ];
                }
                break;
            }

            foreach ($readyTasks as $task) {
                $taskId = $task['id'];
                $toolName = $task['tool'];
                $toolDef = ToolRegistry::getTool($toolName);
                $startTime = microtime(true);

                $resolvedInputs = $this->resolveReferences($task['inputs'] ?? [], $taskOutputs);

                if ($toolDef && $toolDef['risk_level'] === ToolRegistry::RISK_HIGH_IMPACT) {
                    $blockedMsg = "Action blocked by safety policy: The AI assistant is not permitted to execute high-impact mutations ({$toolName}). Please perform this operation directly in the corresponding dashboard module.";
                    $output = [
                        'status' => 'blocked',
                        'tool' => $toolName,
                        'message' => $blockedMsg,
                        'payload_inspected' => $resolvedInputs
                    ];
                    $taskOutputs[$taskId] = $output;
                    $completedTasks[$taskId] = true;
                    $executionLog[] = [
                        'id' => $taskId,
                        'tool' => $toolName,
                        'status' => 'blocked',
                        'inputs' => $resolvedInputs,
                        'outputs' => $output,
                        'duration_ms' => round((microtime(true) - $startTime) * 1000)
                    ];
                    $pipelineEvents[] = [
                        'step' => 'task',
                        'task_id' => $taskId,
                        'tool' => $toolName,
                        'status' => 'blocked',
                        'title' => "High-Impact Action Blocked",
                        'detail' => "{$toolName} requires manual dashboard execution"
                    ];
                    continue;
                }

                try {
                    $output = $this->runHandler($toolName, $resolvedInputs, $uiDirectives);
                    $taskOutputs[$taskId] = $output;
                    $completedTasks[$taskId] = true;
                    $durationMs = round((microtime(true) - $startTime) * 1000);

                    $executionLog[] = [
                        'id' => $taskId,
                        'tool' => $toolName,
                        'status' => 'completed',
                        'inputs' => $resolvedInputs,
                        'outputs' => $output,
                        'duration_ms' => $durationMs
                    ];

                    $detail = $this->summarizeOutput($toolName, $output);
                    $pipelineEvents[] = [
                        'step' => 'task',
                        'task_id' => $taskId,
                        'tool' => $toolName,
                        'status' => 'completed',
                        'title' => ucwords(str_replace('_', ' ', $toolName)),
                        'detail' => $detail,
                        'duration_ms' => $durationMs
                    ];
                } catch (\Throwable $e) {
                    $output = ['error' => $e->getMessage()];
                    $taskOutputs[$taskId] = $output;
                    $completedTasks[$taskId] = true;
                    $executionLog[] = [
                        'id' => $taskId,
                        'tool' => $toolName,
                        'status' => 'failed',
                        'error' => $e->getMessage(),
                        'duration_ms' => round((microtime(true) - $startTime) * 1000)
                    ];
                    $pipelineEvents[] = [
                        'step' => 'task',
                        'task_id' => $taskId,
                        'tool' => $toolName,
                        'status' => 'failed',
                        'title' => "Failed {$toolName}",
                        'detail' => $e->getMessage()
                    ];
                }
            }

            $remaining = $unready;
        }

        return [
            'tasks' => $executionLog,
            'task_outputs' => $taskOutputs,
            'pipeline_events' => $pipelineEvents,
            'ui_directives' => $uiDirectives
        ];
    }

    private function summarizeOutput(string $tool, array $out): string {
        if (isset($out['count'])) return "Retrieved {$out['count']} records";
        if (isset($out['total_exported'])) return "Exported {$out['total_exported']} records to CSV";
        if (isset($out['building'])) return "Retrieved " . ($out['building']['canonical_name'] ?? $out['building']['building_name'] ?? 'building') . " dossier";
        if (isset($out['community'])) return "Calculated stats for {$out['community']} ({$out['total_units']} units)";
        if (isset($out['average_price_aed'])) return "Average price: AED " . number_format($out['average_price_aed']);
        if (isset($out['call'])) return "Found call recording (" . ($out['call']['duration_seconds'] ?? 0) . "s)";
        if (isset($out['pdf_filename'])) return "Audit report: {$out['pdf_filename']}";
        if (isset($out['total'])) return "Listed {$out['total']} workflows";
        if (isset($out['normalized'])) return "Formatted to {$out['normalized']}";
        if (isset($out['target_tab'])) return "Navigated to {$out['target_tab']}";
        if (isset($out['table'])) return "Queried {$out['table']}";
        return "Task completed successfully";
    }

    private function runHandler(string $fnName, array $fnArgs, array &$uiDirectives): array {
        $toolDef = ToolRegistry::getTool($fnName);
        if ($toolDef && ($toolDef['risk_level'] ?? '') === ToolRegistry::RISK_HIGH_IMPACT) {
            return [
                'status' => 'blocked',
                'tool' => $fnName,
                'message' => "Action blocked by safety policy: The AI assistant is not permitted to execute high-impact mutations ({$fnName}). Please perform this operation directly in the corresponding dashboard module.",
                'payload_inspected' => $fnArgs
            ];
        }

        $supabaseKey = $this->supabaseKey;
        $supabaseUrl = $this->supabaseUrl;
        $authHeaders = ["apikey: {$supabaseKey}", "Authorization: Bearer {$supabaseKey}"];

        switch ($fnName) {
            case 'search_owners':
                $limit = max(1, min((int)($fnArgs['limit'] ?? 5), 20));
                $selectCols = "owner_id,lead_id,full_name,nationality,building_name,unit_number,master_area,phone_normalized,email,verified_purchase_price,verified_bedrooms,verified_property_type,property_category,bitrix_id,assigned_agent";
                $baseUrl = $supabaseUrl . "/owners_data?select={$selectCols}&limit={$limit}";
                $orClauses = [];
                $areaVal = !empty($fnArgs['area']) ? trim((string)$fnArgs['area']) : '';
                $ignoreArea = $areaVal === '' || in_array(strtolower($areaVal), ['dubai', 'all', 'uae', 'any', 'citywide', 'all dubai'], true);

                $natParam = !empty($fnArgs['nationality']) ? $this->normalizeNationality((string)$fnArgs['nationality']) : '';
                $rawQ = trim((string)($fnArgs['query'] ?? ''));
                if ($rawQ !== '' && $natParam === '') {
                    $detNat = $this->isNationalityTerm($rawQ);
                    if ($detNat !== null) {
                        $natParam = $detNat;
                        $rawQ = '';
                    }
                }
                $hasStructOwner = (!$ignoreArea || $natParam !== '' || !empty($fnArgs['building']) || !empty($fnArgs['unit_number']) || isset($fnArgs['bedrooms']) || isset($fnArgs['has_phone']) || isset($fnArgs['bitrix_synced']));
                $rawQ = $this->stripNoiseOwnerQuery($rawQ, $hasStructOwner);
                if ($natParam !== '') {
                    $safeNat = $this->sanitizePostgrestToken($natParam);
                    $baseUrl .= "&nationality=ilike.*" . rawurlencode($safeNat) . "*";
                }
                $bldArg = trim((string)($fnArgs['building'] ?? ''));
                if ($bldArg !== '') {
                    if (preg_match('/\s+or\s+|,/i', $bldArg)) {
                        $bParts = [];
                        foreach (preg_split('/\s+or\s+|,/i', $bldArg) as $bp) {
                            $sbp = $this->sanitizePostgrestToken($bp);
                            if (strlen($sbp) >= 2) {
                                $bParts[] = "building_name.ilike.*" . rawurlencode($sbp) . "*";
                            }
                        }
                        if (count($bParts) > 1) {
                            $orClauses[] = "or=(" . implode(',', $bParts) . ")";
                        } elseif (count($bParts) === 1) {
                            $baseUrl .= "&" . str_replace('.ilike.', '=ilike.', $bParts[0]);
                        }
                    } else {
                        $safeBld = $this->sanitizePostgrestToken($bldArg);
                        if ($safeBld !== '') {
                            $baseUrl .= "&building_name=ilike.*" . rawurlencode($safeBld) . "*";
                        }
                    }
                }
                $unitVal = trim((string)($fnArgs['unit_number'] ?? ''));
                if ($unitVal !== '') {
                    $safeUnit = $this->sanitizePostgrestToken($unitVal);
                    if ($safeUnit !== '') {
                        $baseUrl .= "&unit_number=ilike.*" . rawurlencode($safeUnit) . "*";
                    }
                }
                if (isset($fnArgs['bedrooms']) && $fnArgs['bedrooms'] !== '') {
                    $beds = (int)$fnArgs['bedrooms'];
                    $baseUrl .= "&verified_bedrooms=eq.{$beds}";
                }
                $hasPhoneBool = $this->parseBoolArg($fnArgs['has_phone'] ?? null);
                if ($hasPhoneBool === true) {
                    $baseUrl .= "&phone_normalized=not.is.null&phone_normalized=neq.";
                }
                $bitrixBool = $this->parseBoolArg($fnArgs['bitrix_synced'] ?? null);
                if ($bitrixBool !== null) {
                    $baseUrl .= $bitrixBool ? "&bitrix_id=not.is.null" : "&bitrix_id=is.null";
                }

                // Smart pattern-routed query filter (avoids 7-column or= 57014 full-table timeouts)
                $qMode = 'none';
                $safeQ = $this->sanitizePostgrestToken($rawQ);
                $digits = preg_replace('/[^\d]/', '', $rawQ);
                if ($safeQ !== '') {
                    if (preg_match('/^OWN-\d+$/i', $rawQ)) {
                        $baseUrl .= "&owner_id=eq." . rawurlencode(strtoupper($rawQ));
                    } elseif (preg_match('/^LEAD-\d+$/i', $rawQ)) {
                        $baseUrl .= "&lead_id=eq." . rawurlencode(strtoupper($rawQ));
                    } elseif (strpos($rawQ, '+') !== false || strlen($digits) >= 8) {
                        $last8 = substr($digits, -8);
                        $baseUrl .= "&phone_normalized=ilike.*" . rawurlencode($last8) . "*";
                    } elseif ($bldArg !== '' && strlen($safeQ) <= 12 && preg_match('/\d/', $safeQ)) {
                        if ($unitVal === '') {
                            $baseUrl .= "&unit_number=ilike.*" . rawurlencode($safeQ) . "*";
                        }
                    } else {
                        $qMode = 'name_or_building';
                    }
                }

                $lastError = null;
                $runOwnerQuery = function(string $url) use ($authHeaders, &$lastError): array {
                    $res = $this->makeCurl($url, 'GET', $authHeaders);
                    if (!($res['success'] ?? true)) {
                        $lastError = $res['error'] ?? 'Upstream owners_data query failed.';
                        return [];
                    }
                    $lastError = null;
                    return is_array($res['data']) ? $res['data'] : [];
                };

                $buildWithAreaAndQuery = function(string $areaClause, string $qFilter) use ($baseUrl, $orClauses): string {
                    $u = $baseUrl;
                    $ocs = $orClauses;
                    if ($areaClause !== '') {
                        if (strpos($areaClause, 'or=(') === 0) $ocs[] = $areaClause;
                        else $u .= "&" . $areaClause;
                    }
                    if ($qFilter !== '') {
                        if (strpos($qFilter, 'or=(') === 0) $ocs[] = $qFilter;
                        else $u .= "&" . $qFilter;
                    }
                    return $this->appendOrClauses($u, $ocs);
                };

                $qFiltersToTry = [''];
                if ($qMode === 'name_or_building') {
                    $encQ = rawurlencode($safeQ);
                    $qFiltersToTry = [
                        "full_name=ilike.*{$encQ}*",
                        "building_name=ilike.*{$encQ}*"
                    ];
                    if (preg_match('/\s+or\s+|,/i', $rawQ)) {
                        $parts = preg_split('/\s+or\s+|,/i', $rawQ);
                        $bParts = [];
                        foreach ($parts as $p) {
                            $sp = $this->sanitizePostgrestToken($p);
                            if (strlen($sp) >= 3) $bParts[] = "building_name.ilike.*" . rawurlencode($sp) . "*";
                        }
                        if (count($bParts) > 1) {
                            $qFiltersToTry[] = "or=(" . implode(',', $bParts) . ")";
                        }
                    }
                }

                $records = [];
                $areaClausesToTry = [''];
                if (!$ignoreArea) {
                    $safeExactArea = $this->sanitizePostgrestToken($areaVal);
                    $exactClause = "master_area=ilike.*" . rawurlencode($safeExactArea) . "*";
                    $aliasClause = $this->buildAreaOrClause('master_area', $areaVal);
                    $areaClausesToTry = ($aliasClause && $aliasClause !== $exactClause)
                        ? [$exactClause, $aliasClause]
                        : [$aliasClause ?: $exactClause];
                }

                foreach ($qFiltersToTry as $qf) {
                    foreach ($areaClausesToTry as $idxArea => $ac) {
                        $u = $buildWithAreaAndQuery($ac, $qf);
                        // Apply deterministic owner_id ordering on exact area matches for reproducible results
                        if ($idxArea === 0 && !$ignoreArea) {
                            $u .= "&order=owner_id.asc";
                        }
                        $rows = $runOwnerQuery($u);
                        if (!empty($rows)) {
                            $records = $rows;
                            break 2;
                        }
                    }
                }

                // Fallback: if building specified and direct building_name match had 0 rows, look up canonical_buildings variants while preserving ALL active filters
                if (empty($records) && $bldArg !== '') {
                    $cleanB = rawurlencode($this->sanitizePostgrestToken($bldArg));
                    $cbRes = $this->makeCurl("{$supabaseUrl}/canonical_buildings?or=(canonical_name.ilike.*{$cleanB}*,building_name.ilike.*{$cleanB}*)&select=source_building_names,canonical_name&limit=1", 'GET', $authHeaders);
                    $srcNames = $cbRes['data'][0]['source_building_names'] ?? [];
                    if (!empty($srcNames) && is_array($srcNames)) {
                        $orB = array_map(fn($n) => "building_name.ilike.*" . rawurlencode($this->sanitizePostgrestToken((string)$n)) . "*", array_slice($srcNames, 0, 5));
                        $fbUrl = "{$supabaseUrl}/owners_data?select={$selectCols}&limit={$limit}";
                        if ($natParam !== '') $fbUrl .= "&nationality=ilike.*" . rawurlencode($this->sanitizePostgrestToken($natParam)) . "*";
                        if ($unitVal !== '') $fbUrl .= "&unit_number=ilike.*" . rawurlencode($this->sanitizePostgrestToken($unitVal)) . "*";
                        if (isset($fnArgs['bedrooms']) && $fnArgs['bedrooms'] !== '') $fbUrl .= "&verified_bedrooms=eq." . (int)$fnArgs['bedrooms'];
                        if ($hasPhoneBool === true) $fbUrl .= "&phone_normalized=not.is.null&phone_normalized=neq.";
                        if ($bitrixBool !== null) $fbUrl .= $bitrixBool ? "&bitrix_id=not.is.null" : "&bitrix_id=is.null";
                        $fbOrs = ["or=(" . implode(',', $orB) . ")"];
                        if (!$ignoreArea && !empty($areaClausesToTry[0])) {
                            $ac0 = $areaClausesToTry[0];
                            if (strpos($ac0, 'or=(') === 0) $fbOrs[] = $ac0;
                            else $fbUrl .= "&" . $ac0;
                        }
                        if ($qMode === 'name_or_building' && $safeQ !== '') {
                            $fbUrl .= "&full_name=ilike.*" . rawurlencode($safeQ) . "*";
                        } elseif ($safeQ !== '') {
                            if (preg_match('/^OWN-\d+$/i', $rawQ)) $fbUrl .= "&owner_id=eq." . rawurlencode(strtoupper($rawQ));
                            elseif (preg_match('/^LEAD-\d+$/i', $rawQ)) $fbUrl .= "&lead_id=eq." . rawurlencode(strtoupper($rawQ));
                            elseif (strpos($rawQ, '+') !== false || strlen($digits) >= 8) $fbUrl .= "&phone_normalized=ilike.*" . rawurlencode(substr($digits, -8)) . "*";
                        }
                        $fbUrl = $this->appendOrClauses($fbUrl, $fbOrs);
                        $fbRes = $this->makeCurl($fbUrl, 'GET', $authHeaders);
                        if (!($fbRes['success'] ?? true)) {
                            $lastError = $fbRes['error'] ?? $lastError;
                        } else {
                            $records = is_array($fbRes['data']) ? $fbRes['data'] : [];
                            if (!empty($records)) $lastError = null;
                        }
                    }
                }

                $out = [
                    'count' => count($records),
                    'records' => $records,
                    'owner_ids' => array_column($records, 'owner_id'),
                    'lead_ids' => array_column($records, 'lead_id')
                ];
                if (!$ignoreArea) {
                    $out['searched_area'] = $areaVal;
                    $out['area_aliases'] = $this->expandDubaiAreaAliases($areaVal);
                }
                if ($natParam !== '') $out['searched_nationality'] = $natParam;
                if (empty($records) && $lastError !== null) $out['error'] = $lastError;
                return $out;

            case 'search_canonical_owners':
                $limit = max(1, min((int)($fnArgs['limit'] ?? 20), 25));
                $selectCols = "canonical_owner_id,full_name,phone_normalized,nationality,primary_building,primary_area,total_units,total_portfolio_valuation,ownership_type,primary_property_type,bitrix_id,assigned_agent,sample_owner_id";
                $natParam = !empty($fnArgs['nationality']) ? $this->normalizeNationality((string)$fnArgs['nationality']) : '';
                $rawQ = trim((string)($fnArgs['query'] ?? ''));
                if ($rawQ !== '' && $natParam === '') {
                    $detNat = $this->isNationalityTerm($rawQ);
                    if ($detNat !== null) {
                        $natParam = $detNat;
                        $rawQ = '';
                    }
                }
                $areaVal = !empty($fnArgs['area']) ? trim((string)$fnArgs['area']) : '';
                $ignoreArea = $areaVal === '' || in_array(strtolower($areaVal), ['dubai', 'all', 'uae', 'any', 'citywide', 'all dubai'], true);
                $hasStructCan = (!$ignoreArea || $natParam !== '' || !empty($fnArgs['building']) || !empty($fnArgs['min_units']) || isset($fnArgs['has_phone']) || !empty($fnArgs['ownership_type']));
                $rawQ = $this->stripNoiseOwnerQuery($rawQ, $hasStructCan);
                if ($natParam !== '' && !$ignoreArea && $rawQ === '' && $limit < 20) {
                    $limit = 20;
                }
                $baseUrl = $supabaseUrl . "/canonical_owners?select={$selectCols}&limit={$limit}";
                $orClauses = [];

                if (!$ignoreArea) {
                    $aliases = $this->expandDubaiAreaAliases($areaVal);
                    $areaOrParts = [];
                    foreach ($aliases as $a) {
                        $sa = $this->sanitizePostgrestToken($a);
                        if ($sa !== '') {
                            $encA = rawurlencode($sa);
                            $areaOrParts[] = "primary_area.ilike.*{$encA}*";
                            $areaOrParts[] = "primary_building.ilike.*{$encA}*";
                        }
                    }
                    if (!empty($areaOrParts)) {
                        $orClauses[] = "or=(" . implode(',', $areaOrParts) . ")";
                    }
                }

                $natClauses = [''];
                if ($natParam !== '') {
                    $safeNat = rawurlencode($this->sanitizePostgrestToken($natParam));
                    $natClauses = [
                        "&nationality=eq.{$safeNat}",
                        "&nationality=ilike.*{$safeNat}*"
                    ];
                }

                $bldRaw = !empty($fnArgs['building']) ? trim((string)$fnArgs['building']) : '';
                $bldRedundant = $bldRaw !== '' && !$ignoreArea && (
                    strcasecmp($bldRaw, $areaVal) === 0 ||
                    stripos($areaVal, $bldRaw) !== false
                );
                if ($bldRaw !== '' && !$bldRedundant) {
                    $baseUrlWithBld = $baseUrl . "&primary_building=ilike.*" . rawurlencode($this->sanitizePostgrestToken($bldRaw)) . "*";
                } else {
                    $baseUrlWithBld = $baseUrl;
                }

                if (!empty($fnArgs['min_units'])) {
                    $minU = (int)$fnArgs['min_units'];
                    $baseUrl .= "&total_units=gte.{$minU}";
                    $baseUrlWithBld .= "&total_units=gte.{$minU}";
                }
                if (!empty($fnArgs['ownership_type'])) {
                    $ot = trim((string)$fnArgs['ownership_type']);
                    if (in_array(strtolower($ot), ['investor', 'investors', 'multi-property', 'multi_property', 'multi-unit', 'multi_unit', 'portfolio'], true)) {
                        if (empty($fnArgs['min_units'])) {
                            $baseUrl .= "&total_units=gte.2";
                            $baseUrlWithBld .= "&total_units=gte.2";
                        }
                    } else {
                        $otEnc = "&ownership_type=ilike.*" . rawurlencode($this->sanitizePostgrestToken($ot)) . "*";
                        $baseUrl .= $otEnc;
                        $baseUrlWithBld .= $otEnc;
                    }
                }
                $hasPhoneBool = $this->parseBoolArg($fnArgs['has_phone'] ?? null);
                if ($hasPhoneBool === true) {
                    $hpEnc = "&phone_normalized=not.is.null&phone_normalized=neq.";
                    $baseUrl .= $hpEnc;
                    $baseUrlWithBld .= $hpEnc;
                }

                // Pattern-routed query (prevents 5-column ilike + order 57014 timeouts)
                $safeQ = $this->sanitizePostgrestToken($rawQ);
                $digits = preg_replace('/[^\d]/', '', $rawQ);
                $queryVariants = [''];
                if ($safeQ !== '') {
                    if (preg_match('/^(EID-|DEED-OWN-|MOB-)/i', $rawQ)) {
                        $queryVariants = ["canonical_owner_id=eq." . rawurlencode($rawQ)];
                    } elseif (strpos($rawQ, '+') !== false || strlen($digits) >= 7) {
                        $last8 = substr($digits, -8);
                        $queryVariants = ["phone_normalized=ilike.*" . rawurlencode($last8) . "*"];
                    } else {
                        $encQ = rawurlencode($safeQ);
                        $queryVariants = [
                            "full_name=ilike.*{$encQ}*",
                            "primary_building=ilike.*{$encQ}*"
                        ];
                    }
                }

                $records = [];
                $lastError = null;
                $skipHeavyOrder = ($safeQ !== '' && $ignoreArea && empty($fnArgs['min_units']));
                $useCanonicalIdOrder = ($natParam !== '' && $ignoreArea && $safeQ === '' && (int)($fnArgs['min_units'] ?? 0) < 100);
                $basesToTry = ($baseUrlWithBld !== $baseUrl) ? [$baseUrlWithBld, $baseUrl] : [$baseUrl];
                foreach ($basesToTry as $bUrl) {
                    foreach ($natClauses as $natClause) {
                        foreach ($queryVariants as $qv) {
                            $u = $bUrl . $natClause . ($qv !== '' ? "&{$qv}" : '');
                            $u = $this->appendOrClauses($u, $orClauses);
                            $usedFallbackUnitsSort = false;
                            if ($skipHeavyOrder) {
                                $res = $this->makeCurl($u, 'GET', $authHeaders);
                            } elseif ($useCanonicalIdOrder) {
                                $bumpedLimit = max($limit, 1000);
                                $uCan = preg_replace('/([?&])limit=\d+/', '$1limit=' . $bumpedLimit, $u);
                                $res = $this->makeCurl($uCan, 'GET', $authHeaders);
                            } else {
                                $res = $this->makeCurl($u . "&order=total_units.desc.nullslast", 'GET', $authHeaders);
                                if (!($res['success'] ?? true)) {
                                    $bumpedLimit = max($limit, 200);
                                    $uFb = preg_replace('/([?&])limit=\d+/', '$1limit=' . $bumpedLimit, $u);
                                    $res = $this->makeCurl($uFb, 'GET', $authHeaders);
                                    $usedFallbackUnitsSort = true;
                                }
                            }
                            if (!($res['success'] ?? true)) {
                                $lastError = $res['error'] ?? 'Upstream canonical_owners query failed.';
                                continue;
                            }
                            $lastError = null;
                            if (!empty($res['data']) && is_array($res['data'])) {
                                $records = $res['data'];
                                if ($useCanonicalIdOrder) {
                                    usort($records, fn($a, $b) => strcmp((string)($a['canonical_owner_id'] ?? ''), (string)($b['canonical_owner_id'] ?? '')));
                                    $records = array_slice($records, 0, $limit);
                                } elseif ($skipHeavyOrder || $usedFallbackUnitsSort) {
                                    usort($records, function ($a, $b) {
                                        $au = $a['total_units'] ?? null;
                                        $bu = $b['total_units'] ?? null;
                                        if ($au === null && $bu === null) return 0;
                                        if ($au === null) return 1;
                                        if ($bu === null) return -1;
                                        return ((int)$bu) <=> ((int)$au);
                                    });
                                    $records = array_slice($records, 0, $limit);
                                }
                                break 3;
                            }
                        }
                    }
                }

                $out = [
                    'count' => count($records),
                    'investors' => $records
                ];
                if (!$ignoreArea) $out['searched_area'] = $areaVal;
                if ($natParam !== '') $out['searched_nationality'] = $natParam;
                if (empty($records) && $lastError !== null) $out['error'] = $lastError;
                return $out;

            case 'get_lead_details':
                $raw = trim((string)($fnArgs['lead_id'] ?? ''));
                if ($raw === '') {
                    return ['error' => 'lead_id is required.'];
                }
                $digits = preg_replace('/[^\d]/', '', $raw);
                $isExplicitOwner = stripos($raw, 'OWN') === 0;
                $isExplicitLead = stripos($raw, 'LEAD') === 0;
                $isCanonicalId = (bool)preg_match('/^(DEED-OWN-|EID-|MOB-)/i', $raw);
                $isUuid = (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $raw);
                $isPhoneLike = !$isExplicitOwner && !$isExplicitLead && !$isCanonicalId && !$isUuid && (strpos($raw, '+') !== false || strlen($digits) >= 9);
                $matchedLead = null;

                // 0. If canonical_owners ID (DEED-OWN-..., EID-..., MOB-...), query canonical_owners directly
                if ($isCanonicalId) {
                    $cRes = $this->makeCurl("{$supabaseUrl}/canonical_owners?canonical_owner_id=eq." . rawurlencode($raw) . "&limit=1", 'GET', $authHeaders);
                    if (!empty($cRes['data'][0])) {
                        return ['source_table' => 'canonical_owners', 'lead' => $cRes['data'][0]];
                    }
                }

                // 1. If UUID, check master_leads_v2 first
                if ($isUuid) {
                    $v2Res = $this->makeCurl("{$supabaseUrl}/master_leads_v2?id=eq.{$raw}&limit=1", 'GET', $authHeaders);
                    if (!empty($v2Res['data'][0])) {
                        return ['source_table' => 'master_leads_v2', 'lead' => $v2Res['data'][0]];
                    }
                }

                // 2. If phone number, query phone_normalized directly (avoids 57014 on lead_id/owner_id ilike)
                if ($isPhoneLike) {
                    $last8 = substr($digits, -8);
                    $pRes = $this->makeCurl("{$supabaseUrl}/owners_data?phone_normalized=ilike.*" . rawurlencode($last8) . "*&limit=10", 'GET', $authHeaders);
                    $pRows = is_array($pRes['data']) ? $pRes['data'] : [];
                    if (!empty($pRows)) {
                        return [
                            'source_table' => 'owners_data',
                            'lead' => $pRows[0],
                            'matched_properties_count' => count($pRows),
                            'properties' => $pRows
                        ];
                    }
                    $v2P = $this->makeCurl("{$supabaseUrl}/master_leads_v2?phone_number_normalized=ilike.*" . rawurlencode($last8) . "*&limit=5", 'GET', $authHeaders);
                    if (!empty($v2P['data'][0])) {
                        return ['source_table' => 'master_leads_v2', 'lead' => $v2P['data'][0]];
                    }
                    return ['error' => "No owner or lead found matching phone {$raw}."];
                }

                // 3. Check owners_data by exact OWN-/LEAD-/bitrix_id
                if (!empty($digits)) {
                    $field = $isExplicitOwner ? 'owner_id=eq.OWN-' : 'lead_id=eq.LEAD-';
                    $u1 = $supabaseUrl . "/owners_data?{$field}{$digits}&limit=1";
                    $r1 = $this->makeCurl($u1, 'GET', $authHeaders);
                    if (!empty($r1['data'][0])) $matchedLead = $r1['data'][0];
                }
                if (!$matchedLead && !empty($digits)) {
                    $u2 = $supabaseUrl . "/owners_data?or=(lead_id.eq.LEAD-{$digits},owner_id.eq.OWN-{$digits},lead_id.eq.{$digits},owner_id.eq.{$digits},bitrix_id.eq.{$digits})&limit=1";
                    $r2 = $this->makeCurl($u2, 'GET', $authHeaders);
                    if (!empty($r2['data'][0])) $matchedLead = $r2['data'][0];
                }
                if (!$matchedLead) {
                    $clean = rawurlencode($this->sanitizePostgrestToken($raw));
                    $u3 = $supabaseUrl . "/owners_data?or=(lead_id.eq.{$clean},owner_id.eq.{$clean},bitrix_id.eq.{$clean})&limit=1";
                    $r3 = $this->makeCurl($u3, 'GET', $authHeaders);
                    $matchedLead = $r3['data'][0] ?? null;
                }

                // 4. Fallback: check canonical_owners or master_leads_v2 by name/source_lead_id
                if (!$matchedLead && !$isUuid) {
                    $clean = rawurlencode($this->sanitizePostgrestToken($raw));
                    $cFallback = $this->makeCurl("{$supabaseUrl}/canonical_owners?full_name=ilike.*{$clean}*&limit=1", 'GET', $authHeaders);
                    if (!empty($cFallback['data'][0])) {
                        return ['source_table' => 'canonical_owners', 'lead' => $cFallback['data'][0]];
                    }
                    $u4 = $supabaseUrl . "/master_leads_v2?or=(source_lead_id.eq.{$clean},full_name.ilike.*{$clean}*)&limit=1";
                    $r4 = $this->makeCurl($u4, 'GET', $authHeaders);
                    if (!empty($r4['data'][0])) {
                        return ['source_table' => 'master_leads_v2', 'lead' => $r4['data'][0]];
                    }
                }

                return $matchedLead ?: ['error' => "Lead {$raw} not found across owners_data, canonical_owners, or master_leads_v2."];

            case 'export_owners_data':
                $area = trim((string)($fnArgs['area'] ?? ''));
                $building = trim((string)($fnArgs['building'] ?? ''));
                $nat = !empty($fnArgs['nationality']) ? $this->normalizeNationality((string)$fnArgs['nationality']) : '';
                $rawQ = trim((string)($fnArgs['query'] ?? ''));
                if ($rawQ !== '' && $nat === '') {
                    $detNat = $this->isNationalityTerm($rawQ);
                    if ($detNat !== null) {
                        $nat = $detNat;
                        $rawQ = '';
                    }
                }
                $limit = max(1, min((int)($fnArgs['limit'] ?? 25), 200));
                $hasPhoneBool = $this->parseBoolArg($fnArgs['has_phone'] ?? null);
                $ignoreArea = $area === '' || in_array(strtolower($area), ['dubai', 'all', 'uae', 'any', 'citywide', 'all dubai'], true);

                $selectExp = "owner_id,lead_id,full_name,nationality,building_name,unit_number,master_area,phone_normalized,email,verified_bedrooms,verified_purchase_price,bitrix_id";
                $url = $supabaseUrl . "/owners_data?select={$selectExp}&limit={$limit}";
                $orClauses = [];
                if (!$ignoreArea) {
                    $orClauses[] = $this->buildAreaOrClause('master_area', $area);
                }
                if ($building !== '') {
                    $url .= "&building_name=ilike.*" . rawurlencode($this->sanitizePostgrestToken($building)) . "*";
                }
                if ($nat !== '') {
                    $url .= "&nationality=ilike.*" . rawurlencode($this->sanitizePostgrestToken($nat)) . "*";
                }
                if (isset($fnArgs['bedrooms']) && $fnArgs['bedrooms'] !== '') {
                    $url .= "&verified_bedrooms=eq." . (int)$fnArgs['bedrooms'];
                }
                if ($rawQ !== '') {
                    $url .= "&full_name=ilike.*" . rawurlencode($this->sanitizePostgrestToken($rawQ)) . "*";
                }
                if ($hasPhoneBool === true) {
                    $url .= "&phone_normalized=not.is.null&phone_normalized=neq.";
                }
                $url = $this->appendOrClauses($url, $orClauses);

                $sbRes = $this->makeCurl($url, 'GET', $authHeaders);
                if (!($sbRes['success'] ?? true)) {
                    return [
                        'success' => false,
                        'total_exported' => 0,
                        'error' => $sbRes['error'] ?? 'Failed to query owners_data for export.'
                    ];
                }
                $rows = is_array($sbRes['data']) ? $sbRes['data'] : [];
                if (empty($rows) && $building !== '') {
                    $cleanB = rawurlencode($this->sanitizePostgrestToken($building));
                    $cbRes = $this->makeCurl("{$supabaseUrl}/canonical_buildings?or=(canonical_name.ilike.*{$cleanB}*,building_name.ilike.*{$cleanB}*)&select=source_building_names&limit=1", 'GET', $authHeaders);
                    $srcNames = $cbRes['data'][0]['source_building_names'] ?? [];
                    if (!empty($srcNames) && is_array($srcNames)) {
                        $orB = array_map(fn($n) => "building_name.ilike.*" . rawurlencode($this->sanitizePostgrestToken((string)$n)) . "*", array_slice($srcNames, 0, 5));
                        $fbUrl = $supabaseUrl . "/owners_data?select={$selectExp}&limit={$limit}";
                        if ($nat !== '') $fbUrl .= "&nationality=ilike.*" . rawurlencode($this->sanitizePostgrestToken($nat)) . "*";
                        if (isset($fnArgs['bedrooms']) && $fnArgs['bedrooms'] !== '') $fbUrl .= "&verified_bedrooms=eq." . (int)$fnArgs['bedrooms'];
                        if ($rawQ !== '') $fbUrl .= "&full_name=ilike.*" . rawurlencode($this->sanitizePostgrestToken($rawQ)) . "*";
                        if ($hasPhoneBool === true) $fbUrl .= "&phone_normalized=not.is.null&phone_normalized=neq.";
                        $fbOrs = ["or=(" . implode(',', $orB) . ")"];
                        if (!$ignoreArea) $fbOrs[] = $this->buildAreaOrClause('master_area', $area);
                        $fbUrl = $this->appendOrClauses($fbUrl, $fbOrs);
                        $fbRes = $this->makeCurl($fbUrl, 'GET', $authHeaders);
                        $rows = is_array($fbRes['data'] ?? null) ? $fbRes['data'] : [];
                    }
                }
                if (empty($rows)) {
                    return [
                        'success' => false,
                        'total_exported' => 0,
                        'error' => 'No matching owner records found to export with the specified filters.'
                    ];
                }

                $exportDir = __DIR__ . '/../exports';
                if (!is_dir($exportDir)) @mkdir($exportDir, 0755, true);
                $filename = 'owners_export_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.csv';
                $fp = @fopen($exportDir . '/' . $filename, 'w');
                if (!$fp) {
                    return [
                        'success' => false,
                        'total_exported' => 0,
                        'error' => 'Failed to write CSV export file on server.'
                    ];
                }
                fputcsv($fp, ['Lead ID', 'Owner ID', 'Full Name', 'Nationality', 'Building Name', 'Unit Number', 'Master Area', 'Phone', 'Email', 'Bedrooms', 'Purchase Price AED', 'Bitrix CRM ID']);
                foreach ($rows as $r) {
                    fputcsv($fp, [
                        $r['lead_id'] ?? '',
                        $r['owner_id'] ?? '',
                        $r['full_name'] ?? '',
                        $r['nationality'] ?? '',
                        $r['building_name'] ?? '',
                        $r['unit_number'] ?? '',
                        $r['master_area'] ?? '',
                        $r['phone_normalized'] ?? '',
                        $r['email'] ?? '',
                        $r['verified_bedrooms'] ?? '',
                        $r['verified_purchase_price'] ?? '',
                        $r['bitrix_id'] ?? ''
                    ]);
                }
                fclose($fp);
                $csvUrl = "https://dashboard.asquared.ae/dashboard/exports/{$filename}";
                $resp = [
                    'success' => true,
                    'total_exported' => count($rows),
                    'csv_url' => $csvUrl,
                    'csv_filename' => $filename,
                    'sample' => array_slice($rows, 0, 3)
                ];
                if ($area !== '') $resp['area'] = $area;
                if ($building !== '') $resp['building'] = $building;
                if ($nat !== '') $resp['nationality'] = $nat;
                if (isset($fnArgs['bedrooms']) && $fnArgs['bedrooms'] !== '') $resp['bedrooms'] = (int)$fnArgs['bedrooms'];
                if ($rawQ !== '') $resp['query'] = $rawQ;
                return $resp;

            case 'search_buildings':
                $limit = max(1, min((int)($fnArgs['limit'] ?? 10), 30));
                $url = $supabaseUrl . "/canonical_buildings?select=canonical_name,building_name,primary_building_name,master_area,property_category,total_units,total_owners,total_contacts,contact_coverage&entity_type=eq.building&limit={$limit}&order=total_units.desc.nullslast";
                $orClauses = [];
                if (!empty($fnArgs['query'])) {
                    $q = rawurlencode($this->sanitizePostgrestToken((string)$fnArgs['query']));
                    if ($q !== '') {
                        $orClauses[] = "or=(canonical_name.ilike.*{$q}*,building_name.ilike.*{$q}*)";
                    }
                }
                if (!empty($fnArgs['master_area'])) {
                    $orClauses[] = $this->buildAreaOrClause('master_area', (string)$fnArgs['master_area']);
                }
                if (!empty($fnArgs['property_category'])) {
                    $url .= "&property_category=ilike.*" . rawurlencode($this->sanitizePostgrestToken((string)$fnArgs['property_category'])) . "*";
                }
                if (!empty($fnArgs['min_units'])) {
                    $url .= "&total_units=gte." . (int)$fnArgs['min_units'];
                }
                $url = $this->appendOrClauses($url, $orClauses);

                $sbRes = $this->makeCurl($url, 'GET', $authHeaders);
                if (!($sbRes['success'] ?? true)) {
                    return ['count' => 0, 'buildings' => [], 'error' => $sbRes['error'] ?? 'Failed to search canonical_buildings.'];
                }
                $blds = is_array($sbRes['data']) ? $sbRes['data'] : [];
                return [
                    'count' => count($blds),
                    'buildings' => $blds
                ];

            case 'get_building_360':
                $bName = trim((string)($fnArgs['building_name'] ?? ''));
                $safeB = $this->sanitizePostgrestToken($bName);
                if ($bName === '' || $safeB === '') {
                    return [
                        'found' => false,
                        'building_name' => $bName,
                        'error' => 'building_name is required.'
                    ];
                }
                $cleanB = rawurlencode($safeB);
                // Exact match first so project-level rows (e.g. "Marina Gate") beat sub-towers ("T1")
                $bResExact = $this->makeCurl("{$supabaseUrl}/canonical_buildings?or=(canonical_name.ilike.{$cleanB},building_name.ilike.{$cleanB})&order=total_units.desc.nullslast&limit=1", 'GET', $authHeaders);
                $bData = $bResExact['data'][0] ?? null;
                if (!$bData) {
                    $bUrl = $supabaseUrl . "/canonical_buildings?or=(canonical_name.ilike.*{$cleanB}*,building_name.ilike.*{$cleanB}*)&order=total_units.desc.nullslast&limit=1";
                    $bRes = $this->makeCurl($bUrl, 'GET', $authHeaders);
                    $bData = $bRes['data'][0] ?? null;
                }

                // Fetch market benchmark data (exact display_name match first, else top-5 preferring yield-populated parent row)
                $benchSelect = "display_name,area_name,median_sale_psf,yoy_change_pct,median_annual_rent,implied_gross_yield_pct,sales_count_total,rentals_count_recent,nearest_metro,nearest_mall,nearest_landmark";
                $benchExact = $this->makeCurl("{$supabaseUrl}/market_building_benchmarks_v1?display_name=ilike.{$cleanB}&select={$benchSelect}&limit=1", 'GET', $authHeaders);
                $benchmark = $benchExact['data'][0] ?? null;
                if (!$benchmark) {
                    $benchUrl = $supabaseUrl . "/market_building_benchmarks_v1?display_name=ilike.*{$cleanB}*&select={$benchSelect}&order=sales_count_total.desc.nullslast&limit=5";
                    $benchRes = $this->makeCurl($benchUrl, 'GET', $authHeaders);
                    $benchRows = is_array($benchRes['data'] ?? null) ? $benchRes['data'] : [];
                    foreach ($benchRows as $br) {
                        if (($br['implied_gross_yield_pct'] ?? null) !== null && ($br['median_annual_rent'] ?? null) !== null) {
                            $benchmark = $br;
                            break;
                        }
                    }
                    if (!$benchmark && !empty($benchRows)) {
                        $benchmark = $benchRows[0];
                    }
                }

                if (!empty($bData['source_building_names']) && is_array($bData['source_building_names'])) {
                    $inNames = array_map(fn($n) => '"' . str_replace('"', '', trim((string)$n)) . '"', array_slice($bData['source_building_names'], 0, 15));
                    $oFilter = "building_name=in.(" . rawurlencode(implode(',', $inNames)) . ")";
                } else {
                    $oFilter = "building_name=ilike.*{$cleanB}*";
                }
                $oUrl = $supabaseUrl . "/owners_data?{$oFilter}&select=unit_number,verified_bedrooms,verified_purchase_price,full_name,phone_normalized&limit=15";
                $oRes = $this->makeCurl($oUrl, 'GET', $authHeaders);
                $units = is_array($oRes['data']) ? $oRes['data'] : [];

                if (!$bData && empty($units) && !$benchmark) {
                    return [
                        'found' => false,
                        'building_name' => $bName,
                        'message' => "No building dossier found matching '{$bName}'."
                    ];
                }

                return [
                    'found' => true,
                    'building' => $bData ?: ['building_name' => $bName, 'canonical_name' => $bName, 'master_area' => $benchmark['area_name'] ?? null, 'total_units' => count($units)],
                    'market_benchmarks' => $benchmark,
                    'sample_units_count' => count($units),
                    'sample_units' => $units
                ];

            case 'get_community_overview':
                $area = trim((string)($fnArgs['community'] ?? ''));
                $aliases = $this->expandDubaiAreaAliases($area);
                $areaOr = $this->buildAreaOrClause('master_area', $area);

                // Paginate in 1000-row chunks so large communities (e.g. JVC 977+ buildings) are never truncated by PostgREST max-rows
                $bList = [];
                for ($pgOff = 0; $pgOff < 5000; $pgOff += 1000) {
                    $bUrl = $supabaseUrl . "/canonical_buildings?entity_type=eq.building&{$areaOr}&select=canonical_name,building_name,master_area,total_units,total_owners,total_contacts,contact_coverage&order=total_units.desc.nullslast&limit=1000&offset={$pgOff}";
                    $bRes = $this->makeCurl($bUrl, 'GET', $authHeaders);
                    $chunk = is_array($bRes['data'] ?? null) ? $bRes['data'] : [];
                    if (empty($chunk)) break;
                    $bList = array_merge($bList, $chunk);
                    if (count($chunk) < 1000) break;
                }

                $totalB = count($bList);
                $totalU = array_sum(array_column($bList, 'total_units'));
                $totalO = array_sum(array_column($bList, 'total_owners'));
                $totalC = array_sum(array_column($bList, 'total_contacts'));
                $avgCov = $totalU > 0 ? round(($totalC / $totalU) * 100, 1) : 0;

                // Fetch official DLD area benchmarks across aliases
                $benchOr = $this->buildAreaOrClause('area_name', $area);
                $mRes = $this->makeCurl("{$supabaseUrl}/market_area_benchmarks_v1?{$benchOr}&select=area_name,sales_count_total,median_sale_psf,yoy_change_pct,median_annual_rent,implied_gross_yield_pct,latest_sale_date,latest_sale_price&limit=3", 'GET', $authHeaders);
                $benchmarks = is_array($mRes['data']) ? $mRes['data'] : [];

                return [
                    'community' => $area,
                    'matched_aliases' => $aliases,
                    'total_buildings' => $totalB,
                    'total_units' => $totalU,
                    'total_owners' => $totalO,
                    'total_contacts' => $totalC,
                    'contact_coverage_pct' => $avgCov,
                    'dld_market_benchmarks' => $benchmarks,
                    'top_buildings' => array_slice($bList, 0, 5)
                ];

            case 'get_market_statistics':
                $area = trim((string)($fnArgs['area'] ?? ''));
                $benchOr = $this->buildAreaOrClause('area_name', $area);
                $mUrl = "{$supabaseUrl}/market_area_benchmarks_v1?{$benchOr}&select=area_name,sales_count_recent,sales_count_total,median_sale_psf,prior_median_sale_psf,yoy_change_pct,ready_sales_count,offplan_sales_count,latest_sale_date,latest_sale_price,latest_sale_psf,rentals_count_recent,median_annual_rent,median_rent_psf,implied_gross_yield_pct&limit=3";
                $mRes = $this->makeCurl($mUrl, 'GET', $authHeaders);
                $benchmarks = is_array($mRes['data']) ? $mRes['data'] : [];

                $hasBeds = isset($fnArgs['bedrooms']) && $fnArgs['bedrooms'] !== '';
                $b = $hasBeds ? (int)$fnArgs['bedrooms'] : null;

                // Keep owners_data sample limit=200 to prevent 57014 statement timeouts on 3.04M rows
                $ownerOr = $this->buildAreaOrClause('master_area', $area);
                $oUrl = "{$supabaseUrl}/owners_data?{$ownerOr}&select=verified_purchase_price,property_category,verified_bedrooms&verified_purchase_price=gt.0&limit=200";
                if ($b !== null) {
                    $oUrl .= "&verified_bedrooms=eq.{$b}";
                }
                $sbRes = $this->makeCurl($oUrl, 'GET', $authHeaders);
                $rows = is_array($sbRes['data']) ? $sbRes['data'] : [];
                $prices = array_values(array_filter(array_column($rows, 'verified_purchase_price'), fn($p) => is_numeric($p) && $p > 0));
                $count = count($prices);

                // Sample recent DLD transactions from asq_transactions (filtered by rooms if bedrooms set)
                $txOr = $this->buildAreaOrClause('area', $area);
                $asqUrl = "{$supabaseUrl}/asq_transactions?{$txOr}&select=instance_date,area,project,building,property_type,rooms,size_sqm,amount_aed,price_sqm_aed,group_name&order=instance_date.desc&limit=10";
                if ($b !== null) {
                    $roomLabel = $b === 0 ? 'Studio' : "{$b} B/R";
                    $asqUrl .= "&rooms=eq." . rawurlencode($roomLabel);
                }
                $recentSales = $this->makeCurl($asqUrl, 'GET', $authHeaders);

                // When bedrooms is provided, also compute DLD bedroom-level stats from dubai_sales (fast, accurate)
                $dldBedroomStats = null;
                if ($b !== null) {
                    $dsUrl = "{$supabaseUrl}/dubai_sales?{$txOr}&bedrooms=eq.{$b}&select=price,price_psf,size_sqft,transaction_date,project,building&order=transaction_date.desc.nullslast&limit=200";
                    $dsRes = $this->makeCurl($dsUrl, 'GET', $authHeaders);
                    $dsRows = is_array($dsRes['data']) ? $dsRes['data'] : [];
                    $dsPrices = array_values(array_filter(array_column($dsRows, 'price'), fn($v) => is_numeric($v) && $v > 0));
                    $dsPsfs = array_values(array_filter(array_column($dsRows, 'price_psf'), fn($v) => is_numeric($v) && $v > 0));
                    sort($dsPsfs);
                    $nPsf = count($dsPsfs);
                    $medianPsf = $nPsf > 0 ? ($nPsf % 2 === 1 ? $dsPsfs[(int)($nPsf / 2)] : ($dsPsfs[$nPsf / 2 - 1] + $dsPsfs[$nPsf / 2]) / 2) : null;
                    $dldBedroomStats = [
                        'bedrooms' => $b,
                        'sampled_sales' => count($dsRows),
                        'avg_price_aed' => count($dsPrices) > 0 ? round(array_sum($dsPrices) / count($dsPrices)) : null,
                        'min_price_aed' => count($dsPrices) > 0 ? min($dsPrices) : null,
                        'max_price_aed' => count($dsPrices) > 0 ? max($dsPrices) : null,
                        'avg_psf_aed' => $nPsf > 0 ? round(array_sum($dsPsfs) / $nPsf, 2) : null,
                        'median_psf_aed' => $medianPsf !== null ? round($medianPsf, 2) : null
                    ];
                }

                $out = [
                    'area' => $area,
                    'bedrooms_filter' => $fnArgs['bedrooms'] ?? null,
                    'dld_area_benchmarks' => $benchmarks,
                    'verified_units_sampled' => $count,
                    'average_price_aed' => $count > 0 ? round(array_sum($prices) / $count) : ($dldBedroomStats['avg_price_aed'] ?? null),
                    'min_price_aed' => $count > 0 ? min($prices) : ($dldBedroomStats['min_price_aed'] ?? null),
                    'max_price_aed' => $count > 0 ? max($prices) : ($dldBedroomStats['max_price_aed'] ?? null),
                    'recent_dld_transactions' => is_array($recentSales['data']) ? $recentSales['data'] : []
                ];
                if ($dldBedroomStats !== null) {
                    $out['dld_bedroom_sales_stats'] = $dldBedroomStats;
                }
                return $out;

            case 'search_dld_transactions':
                $dataset = trim((string)($fnArgs['dataset'] ?? 'recent'));
                $limit = max(1, min((int)($fnArgs['limit'] ?? 10), 25));
                $area = trim((string)($fnArgs['area'] ?? ''));
                $building = trim((string)($fnArgs['building'] ?? ($fnArgs['project'] ?? '')));

                if ($dataset === 'benchmarks') {
                    $url = "{$supabaseUrl}/market_building_benchmarks_v1?select=display_name,area_name,median_sale_psf,yoy_change_pct,median_annual_rent,implied_gross_yield_pct,sales_count_total,rentals_count_recent,nearest_metro,nearest_mall&order=sales_count_total.desc.nullslast&limit={$limit}";
                    $orC = [];
                    if ($area !== '') $orC[] = $this->buildAreaOrClause('area_name', $area);
                    if ($building !== '') {
                        if (preg_match('/,|(?:\s+(?:vs|and)\s+)/i', $building)) {
                            $parts = preg_split('/,|(?:\s+(?:vs|and)\s+)/i', $building);
                            $bOr = [];
                            foreach ($parts as $p) {
                                $sp = $this->sanitizePostgrestToken($p);
                                if ($sp !== '') $bOr[] = "display_name.ilike.*" . rawurlencode($sp) . "*";
                            }
                            if (!empty($bOr)) $orC[] = "or=(" . implode(',', $bOr) . ")";
                        } else {
                            $url .= "&display_name=ilike.*" . rawurlencode($this->sanitizePostgrestToken($building)) . "*";
                        }
                    }
                    $url = $this->appendOrClauses($url, $orC);
                    $res = $this->makeCurl($url, 'GET', $authHeaders);
                    if (!($res['success'] ?? true)) {
                        return ['dataset' => 'market_building_benchmarks_v1', 'count' => 0, 'records' => [], 'transactions' => [], 'error' => $res['error'] ?? 'Failed to query benchmarks.'];
                    }
                    $rows = is_array($res['data']) ? $res['data'] : [];
                    return ['dataset' => 'market_building_benchmarks_v1', 'count' => count($rows), 'records' => $rows, 'transactions' => $rows];
                }

                $tableMap = [
                    'recent' => ['table' => 'asq_transactions', 'date_col' => 'instance_date', 'price_col' => 'amount_aed', 'select' => 'transaction_id,instance_date,area,building,project,group_name,property_type,registration_type,rooms,size_sqm,amount_aed,price_sqm_aed'],
                    'sales' => ['table' => 'dubai_sales', 'date_col' => 'transaction_date', 'price_col' => 'price', 'select' => 'transaction_id,transaction_date,area,project,building,reg_type,property_type,bedrooms,size_sqft,price,price_psf,procedure_name'],
                    'rentals' => ['table' => 'dubai_rentals', 'date_col' => 'transaction_date', 'price_col' => 'price', 'select' => 'transaction_date,area,project,property_type,property_sub_type,bedrooms,size_sqft,price,nearest_metro,nearest_mall']
                ];
                $cfg = $tableMap[$dataset] ?? $tableMap['recent'];
                $tbl = $cfg['table'];
                $orderSuffix = ($tbl !== 'dubai_rentals') ? ",transaction_id.desc" : '';
                $url = "{$supabaseUrl}/{$tbl}?select={$cfg['select']}&order={$cfg['date_col']}.desc.nullslast{$orderSuffix}&limit={$limit}";
                $orC = [];

                if ($area !== '') {
                    $orC[] = $this->buildAreaOrClause('area', $area);
                }
                if ($building !== '') {
                    $bEsc = rawurlencode($this->sanitizePostgrestToken($building));
                    $orC[] = $tbl === 'dubai_rentals'
                        ? "project=ilike.*{$bEsc}*"
                        : "or=(building.ilike.*{$bEsc}*,project.ilike.*{$bEsc}*)";
                }
                if (!empty($fnArgs['property_type'])) {
                    $pType = trim((string)$fnArgs['property_type']);
                    $pLow = strtolower($pType);
                    if ($tbl === 'dubai_rentals' && in_array($pLow, ['apartment', 'apartments', 'unit', 'units', 'condo', 'flat', 'flats'], true)) {
                        $pType = 'Flat';
                    } elseif ($tbl !== 'dubai_rentals' && in_array($pLow, ['apartment', 'apartments', 'flat', 'flats', 'condo', 'unit', 'units'], true)) {
                        $pType = 'Unit';
                    }
                    // DLD tables store Unit/Flat/Villa/Land/Building in property_type, not usage labels like Residential
                    $skipType = in_array($pLow, ['all', 'any', 'residential'], true);
                    if (!$skipType) {
                        $url .= "&property_type=ilike.*" . rawurlencode($this->sanitizePostgrestToken($pType)) . "*";
                    }
                }
                if (isset($fnArgs['bedrooms']) && $fnArgs['bedrooms'] !== '') {
                    $rawBeds = strtolower(trim((string)$fnArgs['bedrooms']));
                    $bInt = null;
                    if ($rawBeds === 'studio' || $rawBeds === '0' || strpos($rawBeds, 'studio') !== false) {
                        $bInt = 0;
                    } elseif (preg_match('/(\d+)/', $rawBeds, $bm)) {
                        $bInt = (int)$bm[1];
                    }
                    if ($bInt !== null) {
                        if ($tbl === 'dubai_sales') {
                            $url .= "&bedrooms=eq.{$bInt}";
                        } elseif ($tbl === 'dubai_rentals') {
                            if ($bInt === 0) {
                                $url .= "&property_sub_type=ilike.Studio";
                            } else {
                                // Bound prefix so '1' matches '1bed*' / '1 bed*' without matching '10 bed*' / '11 bed*' / '15 bed*'
                                $orC[] = "or=(property_sub_type.ilike.{$bInt}bed*,property_sub_type.ilike." . rawurlencode("{$bInt} bed") . "*)";
                            }
                        } else {
                            // asq_transactions uses rooms: 'Studio', '1 B/R', '2 B/R', etc.
                            $roomStr = $bInt === 0 ? 'Studio' : "{$bInt} B/R";
                            $url .= "&rooms=eq." . rawurlencode($roomStr);
                        }
                    } else {
                        $col = $tbl === 'asq_transactions' ? 'rooms' : 'property_sub_type';
                        $url .= "&{$col}=ilike.*" . rawurlencode($this->sanitizePostgrestToken($rawBeds)) . "*";
                    }
                }
                if (!empty($fnArgs['min_price'])) {
                    $url .= "&{$cfg['price_col']}=gte." . (int)$fnArgs['min_price'];
                }
                if (!empty($fnArgs['max_price'])) {
                    $url .= "&{$cfg['price_col']}=lte." . (int)$fnArgs['max_price'];
                }
                if (!empty($fnArgs['date_from'])) {
                    $url .= "&{$cfg['date_col']}=gte." . rawurlencode(trim((string)$fnArgs['date_from']));
                }
                if (!empty($fnArgs['date_to'])) {
                    $dTo = trim((string)$fnArgs['date_to']);
                    if ($tbl !== 'asq_transactions' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dTo)) {
                        $dTo .= 'T23:59:59';
                    }
                    $url .= "&{$cfg['date_col']}=lte." . rawurlencode($dTo);
                }

                // Handle simple single building eq vs or
                $fixedOr = [];
                foreach ($orC as $c) {
                    if (strpos($c, 'or=(') === 0) $fixedOr[] = $c;
                    else $url .= "&" . $c;
                }
                $url = $this->appendOrClauses($url, $fixedOr);

                $res = $this->makeCurl($url, 'GET', $authHeaders);
                if (!($res['success'] ?? true)) {
                    return ['dataset' => $tbl, 'count' => 0, 'transactions' => [], 'error' => $res['error'] ?? "Failed to query {$tbl}."];
                }
                $rows = is_array($res['data']) ? $res['data'] : [];
                $txOut = ['dataset' => $tbl, 'count' => count($rows), 'transactions' => $rows];
                if (!empty($rows)) {
                    $priceSum = 0.0;
                    $priceN = 0;
                    $psfSum = 0.0;
                    $psfN = 0;
                    $areasSet = [];
                    foreach ($rows as $txr) {
                        if (!is_array($txr)) continue;
                        if (!empty($txr['area'])) $areasSet[(string)$txr['area']] = true;
                        $pVal = $txr[$cfg['price_col']] ?? null;
                        if (is_numeric($pVal) && (float)$pVal > 0) {
                            $priceSum += (float)$pVal;
                            $priceN++;
                        }
                        if (isset($txr['price_psf']) && is_numeric($txr['price_psf']) && (float)$txr['price_psf'] > 0) {
                            $psfSum += (float)$txr['price_psf'];
                            $psfN++;
                        } elseif (isset($txr['price_sqm_aed']) && is_numeric($txr['price_sqm_aed']) && (float)$txr['price_sqm_aed'] > 0) {
                            $psfSum += ((float)$txr['price_sqm_aed']) / 10.7639104;
                            $psfN++;
                        }
                    }
                    $txOut['summary'] = [
                        'sample_count' => count($rows),
                        'average_price_aed' => $priceN > 0 ? round($priceSum / $priceN, 2) : null,
                        'average_price_psf' => $psfN > 0 ? round($psfSum / $psfN, 2) : null,
                        'areas_matched' => array_keys($areasSet),
                    ];
                }
                return $txOut;

            case 'omni_search':
                $rawQ = trim((string)($fnArgs['query'] ?? ''));
                $safeQ = $this->sanitizePostgrestToken($rawQ);
                $cleanQ = rawurlencode($safeQ);
                $altQ = trim((string)preg_replace('/\s+/', ' ', str_replace(['-', '_', '/'], ' ', $safeQ)));
                $hasAlt = ($altQ !== '' && strcasecmp($altQ, $safeQ) !== 0);
                $altEnc = rawurlencode($altQ);
                $digits = preg_replace('/[^\d]/', '', $rawQ);

                $bOr = "canonical_name.ilike.*{$cleanQ}*,building_name.ilike.*{$cleanQ}*";
                $lOr = "name.ilike.*{$cleanQ}*,reference.ilike.*{$cleanQ}*,community.ilike.*{$cleanQ}*";
                $v2Or = "full_name.ilike.*{$cleanQ}*,property_location.ilike.*{$cleanQ}*,property_reference.ilike.*{$cleanQ}*,phone_number_normalized.ilike.*{$cleanQ}*";
                $bayOr = "enquirer_name.ilike.*{$cleanQ}*,phone_number_normalized.ilike.*{$cleanQ}*,building_name.ilike.*{$cleanQ}*,assigned_agent.ilike.*{$cleanQ}*";
                if ($hasAlt) {
                    $bOr .= ",canonical_name.ilike.*{$altEnc}*,building_name.ilike.*{$altEnc}*";
                    $lOr .= ",name.ilike.*{$altEnc}*,community.ilike.*{$altEnc}*";
                    $v2Or .= ",property_location.ilike.*{$altEnc}*";
                    $bayOr .= ",building_name.ilike.*{$altEnc}*";
                }

                $bRes = $this->makeCurl("{$supabaseUrl}/canonical_buildings?or=({$bOr})&select=canonical_name,building_name,master_area,total_units,contact_coverage&limit=5", 'GET', $authHeaders);
                $lRes = $this->makeCurl("{$supabaseUrl}/real_estate_listings?or=({$lOr})&select=id,name,reference,property_type,status,price&limit=5", 'GET', $authHeaders);
                $v2Res = $this->makeCurl("{$supabaseUrl}/master_leads_v2?or=({$v2Or})&select=id,full_name,phone_number_normalized,property_reference,property_location,lead_status,qualification_status&limit=5", 'GET', $authHeaders);
                $bayRes = $this->makeCurl("{$supabaseUrl}/bayut_inbound_enquiries?or=({$bayOr})&select=id,enquirer_name,phone_number_normalized,portal,qualification_stage,assigned_agent,created_at&limit=5", 'GET', $authHeaders);
                $empRes = $this->makeCurl("{$supabaseUrl}/dashboard_employees?or=(name.ilike.*{$cleanQ}*,email.ilike.*{$cleanQ}*,department.ilike.*{$cleanQ}*)&select=id,name,email,role,department,status&limit=5", 'GET', $authHeaders);

                $ownersData = [];
                if (!empty($digits) || strlen($safeQ) >= 3) {
                    // Pattern-routed owners_data lookup inside omni_search to avoid multi-column 57014 timeouts
                    $oSelect = "owner_id,lead_id,full_name,building_name,unit_number,master_area,phone_normalized";
                    if (strpos($rawQ, '+') !== false || strlen($digits) >= 8) {
                        $last8 = substr($digits, -8);
                        $oRes = $this->makeCurl("{$supabaseUrl}/owners_data?phone_normalized=ilike.*" . rawurlencode($last8) . "*&select={$oSelect}&limit=5", 'GET', $authHeaders);
                        if (is_array($oRes['data'])) $ownersData = $oRes['data'];
                    } elseif (strlen($safeQ) >= 3) {
                        $oRes = $this->makeCurl("{$supabaseUrl}/owners_data?building_name=ilike.*{$cleanQ}*&select={$oSelect}&limit=5", 'GET', $authHeaders);
                        if (is_array($oRes['data']) && !empty($oRes['data'])) {
                            $ownersData = $oRes['data'];
                        } elseif ($hasAlt) {
                            $oResAlt = $this->makeCurl("{$supabaseUrl}/owners_data?building_name=ilike.*{$altEnc}*&select={$oSelect}&limit=5", 'GET', $authHeaders);
                            if (is_array($oResAlt['data']) && !empty($oResAlt['data'])) {
                                $ownersData = $oResAlt['data'];
                            }
                        }
                        if (empty($ownersData)) {
                            $oRes2 = $this->makeCurl("{$supabaseUrl}/owners_data?full_name=ilike.*{$cleanQ}*&select={$oSelect}&limit=5", 'GET', $authHeaders);
                            if (is_array($oRes2['data'])) $ownersData = $oRes2['data'];
                        }
                    }
                }

                return [
                    'query' => $rawQ,
                    'owners' => $ownersData,
                    'leads_v2' => is_array($v2Res['data']) ? $v2Res['data'] : [],
                    'buildings' => is_array($bRes['data']) ? $bRes['data'] : [],
                    'listings' => is_array($lRes['data']) ? $lRes['data'] : [],
                    'bayut_enquiries' => is_array($bayRes['data']) ? $bayRes['data'] : [],
                    'team_members' => is_array($empRes['data']) ? $this->sanitizeRows($empRes['data']) : []
                ];

            case 'get_leads_pipeline_overview':
                $stage = trim((string)($fnArgs['stage'] ?? 'summary'));
                $limit = max(1, min((int)($fnArgs['limit'] ?? 10), 25));

                if ($stage === 'summary') {
                    $summary = [
                        'total_leads_v2' => $this->getTableCount('master_leads_v2', '', true),
                        'qualified' => $this->getTableCount('view_qualified_leads', '', false),
                        'needs_human_callbacks' => $this->getTableCount('view_needs_human', '', false),
                        'fresh_queued' => $this->getTableCount('view_fresh_leads', '', false),
                        'did_not_answer' => $this->getTableCount('view_did_not_answer', '', false),
                        'overdue_retries' => $this->getTableCount('view_overdue_retries', '', false),
                        'exhausted' => $this->getTableCount('view_exhausted_leads', '', false),
                        'suppressed_dnc' => $this->getTableCount('view_suppressed_leads', '', false),
                        'currently_calling' => $this->getTableCount('view_currently_calling', '', false),
                        'scheduled_calls_total' => $this->getTableCount('scheduled_calls', '', false),
                        'capacity_monitor' => ($this->makeCurl("{$supabaseUrl}/view_capacity_monitor?limit=5", 'GET', $authHeaders)['data'] ?? [])
                    ];
                    $qSample = $this->makeCurl("{$supabaseUrl}/view_qualified_leads?order=qualified_at.desc.nullslast&limit=5", 'GET', $authHeaders);
                    $hSample = $this->makeCurl("{$supabaseUrl}/view_needs_human?order=updated_at.desc.nullslast&limit=5", 'GET', $authHeaders);
                    return [
                        'pipeline_counts' => $summary,
                        'recent_qualified_leads' => is_array($qSample['data']) ? $qSample['data'] : [],
                        'recent_needs_human_leads' => is_array($hSample['data']) ? $hSample['data'] : []
                    ];
                }

                $viewMap = [
                    'qualified' => ['table' => 'view_qualified_leads', 'order' => 'qualified_at.desc.nullslast'],
                    'needs_human' => ['table' => 'view_needs_human', 'order' => 'updated_at.desc.nullslast'],
                    'fresh' => ['table' => 'view_fresh_leads', 'order' => 'created_at.desc.nullslast'],
                    'exhausted' => ['table' => 'view_exhausted_leads', 'order' => 'completed_at.desc.nullslast'],
                    'suppressed' => ['table' => 'view_suppressed_leads', 'order' => 'suppressed_at.desc.nullslast'],
                    'currently_calling' => ['table' => 'view_currently_calling', 'order' => 'initiated_at.desc.nullslast'],
                    'scheduled' => ['table' => 'scheduled_calls', 'order' => 'scheduled_at.desc.nullslast'],
                    'retry_pending' => ['table' => 'master_leads_v2', 'order' => 'updated_at.desc.nullslast', 'extra' => 'lead_status=eq.retry_pending']
                ];
                $cfg = $viewMap[$stage] ?? ['table' => 'master_leads_v2', 'order' => 'created_at.desc.nullslast'];
                $tbl = $cfg['table'];
                $url = "{$supabaseUrl}/{$tbl}?order={$cfg['order']}&limit={$limit}";
                if (!empty($cfg['extra'])) $url .= "&" . $cfg['extra'];
                if (!empty($fnArgs['area'])) {
                    $locCol = ($tbl === 'master_leads_v2' || strpos($tbl, 'view_') === 0) ? 'property_location' : 'property_location';
                    if (in_array($tbl, ['view_qualified_leads', 'view_needs_human', 'view_fresh_leads', 'view_inactive_leads', 'master_leads_v2'], true)) {
                        $url .= "&{$locCol}=ilike.*" . rawurlencode(trim((string)$fnArgs['area'])) . "*";
                    }
                }
                if (!empty($fnArgs['listing_intent']) && in_array($tbl, ['view_qualified_leads', 'master_leads_v2'], true)) {
                    $url .= "&listing_intent=eq." . rawurlencode(trim((string)$fnArgs['listing_intent']));
                }
                if (!empty($fnArgs['search'])) {
                    $sq = rawurlencode(trim((string)$fnArgs['search']));
                    $url .= "&or=(full_name.ilike.*{$sq}*,phone_number_normalized.ilike.*{$sq}*)";
                }

                $res = $this->makeCurl($url, 'GET', $authHeaders);
                $rows = is_array($res['data']) ? $res['data'] : [];
                $totalCount = $this->getTableCount($tbl, '', false);
                return ['stage' => $stage, 'table' => $tbl, 'total_in_stage' => $totalCount, 'count' => count($rows), 'leads' => $rows];

            case 'search_inbound_enquiries':
                $source = trim((string)($fnArgs['source'] ?? 'all'));
                $limit = max(1, min((int)($fnArgs['limit'] ?? 10), 25));
                $search = trim((string)($fnArgs['search'] ?? ''));
                $status = trim((string)($fnArgs['status'] ?? ''));
                $out = ['source' => $source];

                if ($source === 'all' || $source === 'enquiries') {
                    $eUrl = "{$supabaseUrl}/bayut_inbound_enquiries?select=id,enquirer_name,phone_number_normalized,portal,listing_reference,property_link,property_id,qualification_stage,stage,status,assigned_agent,budget_expectation,expected_move_in,payment_cheques,bitrix_deal_id,conversation_summary,created_at,updated_at&order=created_at.desc&limit={$limit}";
                    $eOrs = [];
                    if ($status !== '') {
                        $stEnc = rawurlencode($this->sanitizePostgrestToken($status));
                        if ($stEnc !== '') $eOrs[] = "or=(status.ilike.*{$stEnc}*,qualification_stage.ilike.*{$stEnc}*,stage.ilike.*{$stEnc}*)";
                    }
                    if ($search !== '') {
                        $sq = rawurlencode($this->sanitizePostgrestToken($search));
                        if ($sq !== '') $eOrs[] = "or=(enquirer_name.ilike.*{$sq}*,phone_number_normalized.ilike.*{$sq}*,listing_reference.ilike.*{$sq}*,assigned_agent.ilike.*{$sq}*,conversation_summary.ilike.*{$sq}*)";
                    }
                    $eUrl = $this->appendOrClauses($eUrl, $eOrs);
                    $eRes = $this->makeCurl($eUrl, 'GET', $authHeaders);
                    $out['bayut_enquiries'] = is_array($eRes['data']) ? $eRes['data'] : [];
                }
                if ($source === 'all' || $source === 'inventory') {
                    $iUrl = "{$supabaseUrl}/bayut_inventory?order=created_at.desc&limit={$limit}";
                    if ($search !== '') {
                        $sq = rawurlencode($this->sanitizePostgrestToken($search));
                        if ($sq !== '') $iUrl .= "&or=(title.ilike.*{$sq}*,building_name.ilike.*{$sq}*,community.ilike.*{$sq}*,reference_number.ilike.*{$sq}*,agent_name.ilike.*{$sq}*)";
                    }
                    $iRes = $this->makeCurl($iUrl, 'GET', $authHeaders);
                    $out['bayut_inventory'] = is_array($iRes['data']) ? $iRes['data'] : [];
                }
                if ($source === 'all' || $source === 'whatsapp') {
                    $wUrl = "{$supabaseUrl}/v2_whatsapp_messages?order=created_at.desc&limit={$limit}";
                    if ($search !== '') {
                        $sq = rawurlencode($this->sanitizePostgrestToken($search));
                        if ($sq !== '') $wUrl .= "&or=(sender_name.ilike.*{$sq}*,phone_number_normalized.ilike.*{$sq}*,message_body.ilike.*{$sq}*)";
                    }
                    $wRes = $this->makeCurl($wUrl, 'GET', $authHeaders);
                    $out['whatsapp_messages'] = is_array($wRes['data']) ? $wRes['data'] : [];

                    $swUrl = "{$supabaseUrl}/scheduled_whatsapp_messages?select=id,lead_id,phone_number_normalized,step_number,status,scheduled_at,message_body,created_at&order=created_at.desc&limit={$limit}";
                    if ($status !== '') $swUrl .= "&status=ilike.*" . rawurlencode($this->sanitizePostgrestToken($status)) . "*";
                    $swRes = $this->makeCurl($swUrl, 'GET', $authHeaders);
                    $out['scheduled_whatsapp_total'] = $this->getTableCount('scheduled_whatsapp_messages', '', false);
                    $out['scheduled_whatsapp_messages'] = is_array($swRes['data']) ? $swRes['data'] : [];
                }
                return $out;

            case 'get_company_intelligence':
                $scope = trim((string)($fnArgs['scope'] ?? 'executive_summary'));
                $limit = max(1, min((int)($fnArgs['limit'] ?? 15), 35));
                $search = trim((string)($fnArgs['search'] ?? ''));

                if ($scope === 'team') {
                    $url = "{$supabaseUrl}/dashboard_employees?select=id,name,email,role,role_id,phone,department,status,last_login,created_at&order=name.asc&limit={$limit}";
                    if ($search !== '') {
                        $sq = rawurlencode($this->sanitizePostgrestToken($search));
                        if ($sq !== '') $url .= "&or=(name.ilike.*{$sq}*,email.ilike.*{$sq}*,role.ilike.*{$sq}*,department.ilike.*{$sq}*)";
                    }
                    $res = $this->makeCurl($url, 'GET', $authHeaders);
                    $staff = $this->sanitizeRows(is_array($res['data']) ? $res['data'] : []);
                    return ['scope' => 'team', 'count' => count($staff), 'employees' => $staff];
                }

                if ($scope === 'quality_reviews') {
                    $r1 = $this->makeCurl("{$supabaseUrl}/asq_crm_quality_reviews?order=last_seen_at.desc&limit={$limit}", 'GET', $authHeaders);
                    $r2 = $this->makeCurl("{$supabaseUrl}/asq_review_queue?order=created_at.desc&limit={$limit}", 'GET', $authHeaders);
                    return [
                        'scope' => 'quality_reviews',
                        'crm_quality_reviews_total' => $this->getTableCount('asq_crm_quality_reviews'),
                        'entity_review_queue_total' => $this->getTableCount('asq_review_queue'),
                        'recent_crm_reviews' => is_array($r1['data']) ? $r1['data'] : [],
                        'recent_entity_reviews' => is_array($r2['data']) ? $r2['data'] : []
                    ];
                }

                if ($scope === 'capacity') {
                    $cap = $this->makeCurl("{$supabaseUrl}/view_capacity_monitor?limit=10", 'GET', $authHeaders);
                    $active = $this->makeCurl("{$supabaseUrl}/view_currently_calling?limit={$limit}", 'GET', $authHeaders);
                    return [
                        'scope' => 'capacity',
                        'capacity_monitor' => is_array($cap['data']) ? $cap['data'] : [],
                        'currently_calling' => is_array($active['data']) ? $active['data'] : []
                    ];
                }

                if ($scope === 'workflow_events') {
                    $url = "{$supabaseUrl}/workflow_events?select=id,event_type,lead_id,severity,message,created_at&order=created_at.desc&limit={$limit}";
                    if ($search !== '') {
                        $sq = rawurlencode($this->sanitizePostgrestToken($search));
                        if ($sq !== '') $url .= "&or=(event_type.ilike.*{$sq}*,message.ilike.*{$sq}*,severity.ilike.*{$sq}*)";
                    }
                    $res = $this->makeCurl($url, 'GET', $authHeaders);
                    return ['scope' => 'workflow_events', 'count' => count($res['data'] ?? []), 'events' => $res['data'] ?? []];
                }

                // Default: executive_summary across all core modules
                return [
                    'scope' => 'executive_summary',
                    'database_scale' => [
                        'owners_data_records' => $this->getTableCount('owners_data', '', true),
                        'canonical_owners_portfolios' => $this->getTableCount('canonical_owners', '', true),
                        'canonical_buildings' => $this->getTableCount('canonical_buildings', '', false),
                        'dld_recent_transactions' => $this->getTableCount('asq_transactions', '', false),
                        'dld_sales_archive' => $this->getTableCount('dubai_sales', '', true),
                        'dld_rentals_archive' => $this->getTableCount('dubai_rentals', '', true),
                    ],
                    'outreach_and_crm' => [
                        'master_leads_v2_total' => $this->getTableCount('master_leads_v2', '', true),
                        'qualified_leads' => $this->getTableCount('view_qualified_leads', '', false),
                        'needs_human_callbacks' => $this->getTableCount('view_needs_human', '', false),
                        'fresh_queued_leads' => $this->getTableCount('view_fresh_leads', '', false),
                        'vapi_call_logs_total' => $this->getTableCount('vapi_call_logs', '', true),
                        'call_attempts_v2_total' => $this->getTableCount('call_attempts', '', false),
                        'bayut_inbound_enquiries' => $this->getTableCount('bayut_inbound_enquiries', '', false),
                        'bayut_active_inventory' => $this->getTableCount('bayut_inventory', '', false),
                        'listing_studio_total' => $this->getTableCount('real_estate_listings', '', false),
                        'employees_count' => $this->getTableCount('dashboard_employees', '', false)
                    ],
                    'available_audits_count' => count($this->listAvailableAuditFiles())
                ];

            case 'query_supabase_table':
                $table = trim((string)($fnArgs['table'] ?? ''));
                $allowed = $this->getAllowedReadTables();
                if ($table === '' || !isset($allowed[$table])) {
                    return [
                        'error' => "Table '{$table}' is not in the approved read-only allowlist.",
                        'allowed_tables' => array_keys($allowed)
                    ];
                }
                $tblCfg = $allowed[$table];
                $sensitiveCols = $tblCfg['sensitive'] ?? [];

                $colAliasMap = [
                    'owners_data' => [
                        'area' => 'master_area',
                        'bedrooms' => 'verified_bedrooms',
                        'property_type' => 'verified_property_type',
                        'purchase_price' => 'verified_purchase_price',
                    ],
                    'vapi_call_logs' => [
                        'assistant_id' => 'assistantId',
                        'duration' => 'duration_seconds',
                    ],
                    'market_area_benchmarks_v1' => [
                        'area' => 'area_name',
                        'total_sales' => 'sales_count_total',
                        'total_sales_count' => 'sales_count_total',
                        'sales_volume' => 'sales_count_total',
                        'median_psf' => 'median_sale_psf',
                        'annual_rent' => 'median_annual_rent',
                        'implied_gross_yield' => 'implied_gross_yield_pct',
                        'yield' => 'implied_gross_yield_pct',
                    ],
                    'market_building_benchmarks_v1' => [
                        'area' => 'area_name',
                        'building_name' => 'display_name',
                        'total_sales' => 'sales_count_total',
                        'total_sales_count' => 'sales_count_total',
                        'sales_volume' => 'sales_count_total',
                        'median_psf' => 'median_sale_psf',
                        'annual_rent' => 'median_annual_rent',
                        'implied_gross_yield' => 'implied_gross_yield_pct',
                    ],
                ];
                $mapCol = function(string $c) use ($table, $colAliasMap): string {
                    $cTrim = trim($c);
                    $low = strtolower($cTrim);
                    return $colAliasMap[$table][$low] ?? $cTrim;
                };

                $rawSelect = $fnArgs['select'] ?? '';
                if (is_array($rawSelect)) {
                    $select = implode(',', array_map('strval', $rawSelect));
                } else {
                    $select = trim((string)$rawSelect);
                }
                if ($select === '' || $select === '*') {
                    $select = $tblCfg['default_select'] ?? '*';
                } else {
                    $cols = array_map('trim', explode(',', $select));
                    $safeCols = [];
                    foreach ($cols as $c) {
                        $cMapped = $mapCol($c);
                        if (preg_match('/^[a-zA-Z0-9_ ]+$/', $cMapped) && !in_array(strtolower($cMapped), $sensitiveCols, true) && !in_array(strtolower($cMapped), ['password', 'password_hash', 'token', 'secret', 'api_key', 'lease_token'], true)) {
                            $safeCols[] = $cMapped;
                        }
                    }
                    $select = !empty($safeCols) ? implode(',', $safeCols) : ($tblCfg['default_select'] ?? '*');
                }

                $limit = max(1, min((int)($fnArgs['limit'] ?? 10), 25));
                $url = "{$supabaseUrl}/{$table}?select=" . rawurlencode($select);
                $filterQueryForCount = [];

                $opAliasMap = [
                    '=' => 'eq', '==' => 'eq', '!=' => 'neq', '<>' => 'neq',
                    '>' => 'gt', '>=' => 'gte', '<' => 'lt', '<=' => 'lte',
                    'like' => 'ilike', 'not_is' => 'not.is', 'is_not' => 'not.is'
                ];
                $filters = is_array($fnArgs['filters'] ?? null) ? $fnArgs['filters'] : [];
                $validOps = ['eq', 'neq', 'ilike', 'gt', 'gte', 'lt', 'lte', 'is', 'not.is'];
                foreach ($filters as $flt) {
                    if (!is_array($flt)) continue;
                    $col = $mapCol((string)($flt['column'] ?? ''));
                    $rawOp = strtolower(trim((string)($flt['op'] ?? 'eq')));
                    $op = $opAliasMap[$rawOp] ?? $rawOp;
                    $val = array_key_exists('value', $flt) ? $flt['value'] : null;
                    if ($col === '' || !preg_match('/^[a-zA-Z0-9_ ]+$/', $col) || !in_array($op, $validOps, true)) continue;
                    if (in_array(strtolower($col), $sensitiveCols, true) || in_array(strtolower($col), ['password', 'password_hash', 'token', 'secret', 'api_key', 'lease_token'], true)) continue;

                    if (($op === 'is' || $op === 'not.is') && ($val === null || strtolower(trim((string)$val)) === 'null' || $val === '')) {
                        $valStr = 'null';
                    } elseif (is_bool($val)) {
                        $valStr = $val ? 'true' : 'false';
                    } else {
                        $valStr = (string)$val;
                    }
                    // Normalize parenthetical area labels like "%JVC (Al Barsha South Fourth)%" -> expand DLD/marketing aliases
                    if (in_array(strtolower($col), ['area_name', 'area', 'master_area'], true) && in_array($op, ['eq', 'ilike'], true)) {
                        $areaClean = trim($valStr, "*% \t\n\r");
                        if (preg_match('/^(.+?)\s*\(([^)]+)\)\s*$/', $areaClean, $am)) {
                            $orPrimary = $this->buildAreaOrClause($col, trim($am[2]));
                            $orSecondary = $this->buildAreaOrClause($col, trim($am[1]));
                            $combinedParts = [];
                            foreach ([$orPrimary, $orSecondary] as $ocItem) {
                                if ($ocItem !== '' && preg_match('/^or=\((.+)\)$/', $ocItem, $om)) {
                                    foreach (explode(',', $om[1]) as $opart) {
                                        if ($opart !== '') $combinedParts[$opart] = true;
                                    }
                                }
                            }
                            if (!empty($combinedParts)) {
                                $areaOrClause = "or=(" . implode(',', array_keys($combinedParts)) . ")";
                                $url .= "&" . $areaOrClause;
                                $filterQueryForCount[] = $areaOrClause;
                                continue;
                            }
                        }
                    }
                    if ($op === 'ilike' && strpos($valStr, '*') === false) {
                        $valStr = "*{$valStr}*";
                    }
                    $clause = rawurlencode($col) . "={$op}." . rawurlencode($valStr);
                    $url .= "&" . $clause;
                    $filterQueryForCount[] = $clause;
                }

                if (!empty($fnArgs['or']) && is_string($fnArgs['or'])) {
                    $rawOr = trim($fnArgs['or']);
                    if (stripos($rawOr, 'or=') === 0) {
                        $rawOr = trim(substr($rawOr, 3));
                    }
                    if ($rawOr !== '') {
                        if (preg_match('/[;\r\n]/', $rawOr) || preg_match('/&\s*[a-zA-Z0-9_]+\s*=/', $rawOr)) {
                            return ['table' => $table, 'total_count' => 0, 'rows' => [], 'error' => 'Invalid characters or query parameter injection detected in or filter.'];
                        }
                        $blockedOrTokens = array_unique(array_merge(
                            ['password', 'password_hash', 'token', 'secret', 'api_key', 'lease_token'],
                            array_map('strtolower', $sensitiveCols)
                        ));
                        foreach ($blockedOrTokens as $bt) {
                            if ($bt !== '' && stripos($rawOr, $bt) !== false) {
                                return ['table' => $table, 'total_count' => 0, 'rows' => [], 'error' => 'Disallowed or sensitive column reference in or filter.'];
                            }
                        }
                        $depth = 0;
                        $singleOuterParen = ($rawOr[0] === '(');
                        $len = strlen($rawOr);
                        for ($pi = 0; $pi < $len; $pi++) {
                            $ch = $rawOr[$pi];
                            if ($ch === '(') {
                                $depth++;
                            } elseif ($ch === ')') {
                                $depth--;
                                if ($depth < 0) {
                                    return ['table' => $table, 'total_count' => 0, 'rows' => [], 'error' => 'Unbalanced parentheses in or filter.'];
                                }
                                if ($depth === 0 && $pi < $len - 1) {
                                    $singleOuterParen = false;
                                }
                            }
                        }
                        if ($depth !== 0) {
                            return ['table' => $table, 'total_count' => 0, 'rows' => [], 'error' => 'Unbalanced parentheses in or filter.'];
                        }
                        $stripOuterParens = static function (string $expr): string {
                            $expr = trim($expr);
                            while ($expr !== '' && $expr[0] === '(' && $expr[strlen($expr) - 1] === ')') {
                                $d = 0;
                                $wrapsAll = true;
                                $n = strlen($expr);
                                for ($idx = 0; $idx < $n; $idx++) {
                                    if ($expr[$idx] === '(') {
                                        $d++;
                                    } elseif ($expr[$idx] === ')') {
                                        $d--;
                                        if ($d === 0 && $idx < $n - 1) {
                                            $wrapsAll = false;
                                            break;
                                        }
                                    }
                                }
                                if ($wrapsAll && $d === 0) {
                                    $expr = trim(substr($expr, 1, -1));
                                } else {
                                    break;
                                }
                            }
                            return $expr;
                        };

                        $innerOr = $stripOuterParens($rawOr);
                        $topTerms = [];
                        $d = 0;
                        $start = 0;
                        $innerLen = strlen($innerOr);
                        for ($pi = 0; $pi < $innerLen; $pi++) {
                            $ch = $innerOr[$pi];
                            if ($ch === '(') {
                                $d++;
                            } elseif ($ch === ')') {
                                $d--;
                            } elseif ($ch === ',' && $d === 0) {
                                $topTerms[] = trim(substr($innerOr, $start, $pi - $start));
                                $start = $pi + 1;
                            }
                        }
                        $topTerms[] = trim(substr($innerOr, $start));

                        $cleanTerms = [];
                        foreach ($topTerms as $term) {
                            $unwrapped = $stripOuterParens($term);
                            if ($unwrapped !== '') {
                                $cleanTerms[] = $unwrapped;
                            }
                        }
                        if (!empty($cleanTerms)) {
                            $rawOr = '(' . implode(',', $cleanTerms) . ')';
                            $encodedOr = str_replace([' ', '&'], ['%20', '%26'], $rawOr);
                            $url .= "&or=" . $encodedOr;
                            $filterQueryForCount[] = "or=" . $encodedOr;
                        }
                    }
                }

                if (!empty($fnArgs['order_by'])) {
                    $ordRaw = '';
                    if (is_array($fnArgs['order_by'])) {
                        $parts = [];
                        $items = isset($fnArgs['order_by'][0]) ? $fnArgs['order_by'] : [$fnArgs['order_by']];
                        foreach ($items as $oi) {
                            if (is_array($oi) && !empty($oi['column'])) {
                                $oc = $mapCol((string)$oi['column']);
                                $od = strtolower(trim((string)($oi['direction'] ?? ($oi['dir'] ?? 'desc'))));
                                if (!in_array($od, ['asc', 'desc'], true)) $od = 'desc';
                                $parts[] = "{$oc}.{$od}.nullslast";
                            }
                        }
                        $ordRaw = implode(',', $parts);
                    } elseif (is_string($fnArgs['order_by'])) {
                        $ordRaw = preg_replace('/[^a-zA-Z0-9_., ]/', '', trim($fnArgs['order_by']));
                    }
                    if ($ordRaw !== '') {
                        // Preserve camelCase column names (e.g. assistantId) while normalizing asc/desc direction
                        $ord = preg_replace_callback('/^([a-zA-Z0-9_]+)\s+(desc|asc)$/i', fn($m) => $mapCol($m[1]) . '.' . strtolower($m[2]) . '.nullslast', $ordRaw);
                        $ord = preg_replace_callback('/^([a-zA-Z0-9_]+)\.(desc|asc)(\.nullslast|\.nullsfirst)?$/i', fn($m) => $mapCol($m[1]) . '.' . strtolower($m[2]) . strtolower($m[3] ?? ''), $ord);
                        if ($ord !== '') $url .= "&order=" . rawurlencode($ord);
                    }
                }

                $countOnly = !empty($fnArgs['count_only']);
                $isLarge = !empty($tblCfg['large']);
                $totalCount = $this->getTableCount($table, implode('&', $filterQueryForCount), $isLarge);

                if ($countOnly) {
                    $url .= "&limit=3";
                    $res = $this->makeCurl($url, 'GET', $authHeaders);
                    if (!($res['success'] ?? true) && ($res['status'] ?? 0) === 400 && $select !== ($tblCfg['default_select'] ?? '*')) {
                        $fbSelect = $tblCfg['default_select'] ?? '*';
                        $fbUrl = str_replace("select=" . rawurlencode($select), "select=" . rawurlencode($fbSelect), $url);
                        $res = $this->makeCurl($fbUrl, 'GET', $authHeaders);
                    }
                    $rows = is_array($res['data']) ? $this->sanitizeRows($res['data'], $sensitiveCols) : [];
                    $cOut = [
                        'table' => $table,
                        'total_count' => $totalCount,
                        'count_type' => $isLarge ? 'estimated' : 'exact',
                        'sample_rows' => $rows
                    ];
                    if (!empty($filters)) $cOut['applied_filters'] = $filters;
                    return $cOut;
                }

                $url .= "&limit={$limit}";
                $res = $this->makeCurl($url, 'GET', $authHeaders);
                if (!($res['success'] ?? true) && ($res['status'] ?? 0) === 400 && $select !== ($tblCfg['default_select'] ?? '*')) {
                    $fbSelect = $tblCfg['default_select'] ?? '*';
                    $fbUrl = str_replace("select=" . rawurlencode($select), "select=" . rawurlencode($fbSelect), $url);
                    $res = $this->makeCurl($fbUrl, 'GET', $authHeaders);
                }
                if (!($res['success'] ?? true)) {
                    return ['table' => $table, 'error' => $res['error'] ?? 'Query failed'];
                }
                $rows = is_array($res['data']) ? $this->sanitizeRows($res['data'], $sensitiveCols) : [];
                $qOut = [
                    'table' => $table,
                    'total_count' => $totalCount,
                    'count' => count($rows),
                    'rows' => $rows
                ];
                if (!empty($filters)) $qOut['applied_filters'] = $filters;
                return $qOut;

            case 'execute_readonly_analytics_sql':
                if (!class_exists('SqlGuard', false) && file_exists(__DIR__ . '/SqlGuard.php')) {
                    require_once __DIR__ . '/SqlGuard.php';
                }
                $rawSql = trim((string)($fnArgs['sql'] ?? ''));
                $userRole = trim((string)($fnArgs['user_role'] ?? 'admin'));
                if ($rawSql === '') {
                    return [
                        'ok' => false,
                        'policy_error' => 'No SQL statement provided to execute_readonly_analytics_sql.',
                        'rows' => [],
                        'row_count' => 0
                    ];
                }
                $guard = SqlGuard::validate($rawSql, $userRole);
                if (empty($guard['valid'])) {
                    return [
                        'ok' => false,
                        'policy_error' => $guard['error'] ?? 'SQL blocked by SqlGuard.',
                        'sql_attempted' => $rawSql,
                        'rows' => [],
                        'row_count' => 0
                    ];
                }
                $cleanSql = (string)$guard['sql'];
                $rpcUrl = $supabaseUrl . '/rpc/exec_readonly_ai_sql';
                $rpcHeaders = array_merge($authHeaders, ['Content-Type: application/json']);
                $rpcRes = $this->makeCurl($rpcUrl, 'POST', $rpcHeaders, [
                    'p_sql' => $cleanSql,
                    'p_user_role' => $userRole
                ]);
                if (!($rpcRes['success'] ?? false) && empty($rpcRes['data'])) {
                    return [
                        'ok' => false,
                        'sql_error' => $rpcRes['error'] ?? 'Supabase RPC call failed.',
                        'sql_attempted' => $cleanSql,
                        'rows' => [],
                        'row_count' => 0
                    ];
                }
                $rpcData = is_array($rpcRes['data']) ? $rpcRes['data'] : [];
                if (empty($rpcData['ok'])) {
                    return [
                        'ok' => false,
                        'sql_error' => (string)($rpcData['error'] ?? 'SQL execution error.'),
                        'sqlstate' => $rpcData['sqlstate'] ?? null,
                        'sql_attempted' => $cleanSql,
                        'rows' => [],
                        'row_count' => 0
                    ];
                }
                $sanitizedRows = is_array($rpcData['rows'] ?? null) ? $this->sanitizeRows($rpcData['rows']) : [];
                return [
                    'ok' => true,
                    'analytical_goal' => (string)($fnArgs['analytical_goal'] ?? ''),
                    'sql_executed' => $cleanSql,
                    'row_count' => count($sanitizedRows),
                    'rows' => $sanitizedRows
                ];

            case 'get_dashboard_guide':
                if (!class_exists('GuideRegistry', false) && file_exists(__DIR__ . '/GuideRegistry.php')) {
                    require_once __DIR__ . '/GuideRegistry.php';
                }
                $domain = strtolower(trim((string)($fnArgs['domain'] ?? 'overview')));
                $domMeta = GuideRegistry::getDomain($domain);

                // Query live curated assets + detailed_descriptions from Supabase dashboard_guide_assets
                $guideUrl = $supabaseUrl . "/dashboard_guide_assets?domain=eq." . rawurlencode($domain)
                    . "&select=slug,module,type,label,ui_path,detailed_description,public_url&order=type.desc,slug.asc&limit=50";
                $gRes = $this->makeCurl($guideUrl, 'GET', $authHeaders);
                $liveRows = (is_array($gRes['data'] ?? null) && !empty($gRes['data'])) ? $gRes['data'] : [];

                if (!empty($liveRows)) {
                    $screenshots = array_map(static function (array $r): array {
                        return [
                            'slug' => $r['slug'] ?? '',
                            'type' => $r['type'] ?? 'control',
                            'label' => $r['label'] ?? '',
                            'desc' => $r['detailed_description'] ?? '',
                            'url' => $r['public_url'] ?? ''
                        ];
                    }, $liveRows);
                    return [
                        'found' => true,
                        'source' => 'supabase_live',
                        'domain' => $domain,
                        'title' => $domMeta['title'] ?? ucwords(str_replace('_', ' ', $domain)),
                        'path' => $liveRows[0]['ui_path'] ?? ($domMeta['path'] ?? '/'),
                        'summary' => $domMeta['summary'] ?? '',
                        'user_question' => (string)($fnArgs['user_question'] ?? ''),
                        'screenshots' => $screenshots
                    ];
                }

                if (!$domMeta) {
                    return [
                        'found' => false,
                        'error' => "Unknown dashboard guide domain '{$domain}'.",
                        'available_domains' => GuideRegistry::listDomainNames()
                    ];
                }
                return [
                    'found' => true,
                    'source' => 'local_fallback',
                    'domain' => $domain,
                    'title' => $domMeta['title'],
                    'path' => $domMeta['path'],
                    'summary' => $domMeta['summary'],
                    'user_question' => (string)($fnArgs['user_question'] ?? ''),
                    'screenshots' => $domMeta['screenshots']
                ];

            case 'list_property_listings':
                $status = $fnArgs['status'] ?? 'all';
                $limit = max(1, min((int)($fnArgs['limit'] ?? 10), 30));
                $lUrl = $supabaseUrl . "/real_estate_listings?select=id,name,reference,property_type,status,price,purpose,bedrooms,community,building_name,total_images,completed_images,created_at&limit={$limit}&order=created_at.desc.nullslast";
                if (!empty($status) && $status !== 'all') {
                    $lUrl .= "&status=eq." . rawurlencode((string)$status);
                }
                if (!empty($fnArgs['property_type'])) {
                    $lUrl .= "&property_type=ilike.*" . rawurlencode((string)$fnArgs['property_type']) . "*";
                }
                $lRes = $this->makeCurl($lUrl, 'GET', $authHeaders);
                $list = is_array($lRes['data']) ? $lRes['data'] : [];
                return ['count' => count($list), 'listings' => $list];

            case 'get_listing_details':
                $identifier = trim((string)($fnArgs['identifier'] ?? ''));
                $cleanId = rawurlencode($identifier);
                $lUrl = $supabaseUrl . "/real_estate_listings?or=(id.eq.{$cleanId},reference.eq.{$cleanId},name.ilike.*{$cleanId}*)&limit=1";
                $lRes = $this->makeCurl($lUrl, 'GET', $authHeaders);
                return $lRes['data'][0] ?? ['error' => "Listing {$identifier} not found."];

            case 'create_property_listing':
                return [
                    'status' => 'blocked',
                    'tool' => 'create_property_listing',
                    'message' => "Action blocked by safety policy: The AI assistant is not permitted to execute high-impact mutations (create_property_listing). Please perform this operation directly in the corresponding dashboard module.",
                    'payload_inspected' => $fnArgs
                ];

            case 'generate_ai_listing_description':
                $pName = $fnArgs['property_name'] ?? 'Dubai Residence';
                $comm = $fnArgs['community'] ?? 'Downtown Dubai';
                $type = $fnArgs['property_type'] ?? 'Apartment';
                $beds = $fnArgs['bedrooms'] ?? 2;
                $price = $fnArgs['price_aed'] ?? 'AED 2,500,000';
                $feats = $fnArgs['features'] ?? 'Panoramic skyline views, Italian marble, private balcony, luxury infinity pool';

                $desc = "### {$pName} — Ultra-Luxury {$beds}-Bedroom {$type} in {$comm}\n\n"
                      . "**Price:** {$price} | **Community:** {$comm} | **Type:** {$beds}-Bed {$type}\n\n"
                      . "**Executive Overview:**\n"
                      . "Positioned in one of Dubai's most coveted residential corridors, this immaculate {$beds}-bedroom {$type} blends architectural sophistication with high-yield investor appeal. Features exquisite craftsmanship, floor-to-ceiling panoramic glass, and an expansive floor plan crafted for modern executive living.\n\n"
                      . "**Key Highlights:**\n"
                      . "- {$feats}\n"
                      . "- Unrivaled connectivity to major Dubai arterial routes and lifestyle landmarks.\n"
                      . "- High capital appreciation and superior rental yields in {$comm}.\n\n"
                      . "**Investment Advisory:** Fully verified deed. Private viewings arranged on request.";
                return ['title' => $pName, 'marketing_description' => $desc];

            case 'get_lead_call_intelligence':
                $rawCallId = trim((string)($fnArgs['call_id'] ?? ''));
                $rawLead = trim((string)($fnArgs['lead_id'] ?? ''));
                $rawPhone = trim((string)($fnArgs['phone'] ?? ''));
                $wantLatest = !empty($fnArgs['latest']);
                $call = null;
                $ident = ['identity_status' => 'none', 'owner' => null, 'candidate_owners' => [], 'matched_owners_count' => 0];

                if (!empty($rawCallId)) {
                    if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $rawCallId)) {
                        return [
                            'found' => false,
                            'reason' => 'invalid_call_id',
                            'message' => "call_id '{$rawCallId}' is not a valid canonical UUID string."
                        ];
                    }
                    $callRes = $this->makeCurl("{$supabaseUrl}/vapi_call_logs?id=eq.{$rawCallId}&limit=1", 'GET', $authHeaders);
                    $call = $callRes['data'][0] ?? null;

                    // Fallback to call_attempts if UUID belongs to call_attempts
                    if (!$call) {
                        $caRes = $this->makeCurl("{$supabaseUrl}/call_attempts?or=(id.eq.{$rawCallId},provider_call_id.eq.{$rawCallId})&limit=1", 'GET', $authHeaders);
                        $ca = $caRes['data'][0] ?? null;
                        if ($ca) {
                            $call = [
                                'id' => $ca['provider_call_id'] ?: $ca['id'],
                                'customer_phone' => null,
                                'customer_name' => null,
                                'created_at' => $ca['initiated_at'] ?? $ca['created_at'],
                                'duration_seconds' => $ca['duration_seconds'] ?? 0,
                                'status' => $ca['outcome'] ?? $ca['provider_status'] ?? 'completed',
                                'summary' => $ca['qualification_notes'] ?? '',
                                'transcript' => $ca['transcript'] ?? '',
                                'recording_url' => $ca['recording_url'] ?? null,
                                'lead_v2_uuid' => $ca['lead_id'] ?? null
                            ];
                            if (!empty($ca['lead_id'])) {
                                $l2 = $this->makeCurl("{$supabaseUrl}/master_leads_v2?id=eq.{$ca['lead_id']}&limit=1", 'GET', $authHeaders);
                                if (!empty($l2['data'][0])) {
                                    $call['customer_phone'] = $l2['data'][0]['phone_number_normalized'] ?? $l2['data'][0]['phone_number'];
                                    $call['customer_name'] = $l2['data'][0]['full_name'] ?? null;
                                }
                            }
                        }
                    }

                    if ($call && !empty($call['customer_phone'])) {
                        $matchedOwners = $this->fetchOwnersByPhone((string)$call['customer_phone'], 10);
                        $ident = $this->resolveOwnerIdentity($matchedOwners, $call['customer_phone']);
                    } else {
                        $ident = $this->resolveOwnerIdentity([], null);
                    }
                } elseif (!empty($rawLead)) {
                    $isUuidLead = (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $rawLead);
                    if ($isUuidLead) {
                        $l2Res = $this->makeCurl("{$supabaseUrl}/master_leads_v2?id=eq.{$rawLead}&limit=1", 'GET', $authHeaders);
                        $l2 = $l2Res['data'][0] ?? null;
                        if ($l2 && !empty($l2['phone_number_normalized'])) {
                            $subPhone = substr(preg_replace('/[^\d]/', '', $l2['phone_number_normalized']), -8);
                            $callRes = $this->makeCurl("{$supabaseUrl}/vapi_call_logs?customer_phone=ilike.*{$subPhone}*&order=created_at.desc.nullslast,id.desc&limit=10", 'GET', $authHeaders);
                            $call = $this->selectBestCallRow(is_array($callRes['data'] ?? null) ? $callRes['data'] : []);
                        }
                        if (!$call) {
                            $caRes = $this->makeCurl("{$supabaseUrl}/call_attempts?lead_id=eq.{$rawLead}&order=initiated_at.desc&limit=10", 'GET', $authHeaders);
                            $caRows = is_array($caRes['data'] ?? null) ? $caRes['data'] : [];
                            $ca = $this->selectBestCallRow($caRows);
                            if ($ca) {
                                $call = [
                                    'id' => $ca['provider_call_id'] ?: $ca['id'],
                                    'customer_phone' => $l2['phone_number_normalized'] ?? null,
                                    'customer_name' => $l2['full_name'] ?? null,
                                    'created_at' => $ca['initiated_at'] ?? $ca['created_at'],
                                    'duration_seconds' => $ca['duration_seconds'] ?? 0,
                                    'status' => $ca['outcome'] ?? 'completed',
                                    'summary' => $ca['qualification_notes'] ?? '',
                                    'transcript' => $ca['transcript'] ?? '',
                                    'recording_url' => $ca['recording_url'] ?? null
                                ];
                            }
                        }
                        if ($l2 && !$call) $ident = ['identity_status' => 'exact_unique', 'owner' => $l2, 'matched_owners_count' => 1, 'candidate_owners' => [$l2]];
                    } else {
                        $digits = preg_replace('/[^\d]/', '', $rawLead);
                        if (!empty($digits)) {
                            $u2 = $supabaseUrl . "/owners_data?or=(lead_id.eq.LEAD-{$digits},owner_id.eq.OWN-{$digits},lead_id.eq.{$digits},owner_id.eq.{$digits})&limit=10";
                            $r2 = $this->makeCurl($u2, 'GET', $authHeaders);
                            $matchedOwners = is_array($r2['data']) ? $r2['data'] : [];
                            $ident = $this->resolveOwnerIdentity($matchedOwners, null);

                            // Look up call even when multiple owners_data rows share the phone (e.g. LEAD-0743264)
                            $lookupPhone = $ident['owner']['phone_normalized'] ?? null;
                            if (!$lookupPhone && !empty($ident['candidate_owners'])) {
                                foreach ($ident['candidate_owners'] as $co) {
                                    if (!empty($co['phone_normalized'])) {
                                        $lookupPhone = $co['phone_normalized'];
                                        break;
                                    }
                                }
                            }
                            if (!empty($lookupPhone)) {
                                $cleanPhone = preg_replace('/[^\d]/', '', $lookupPhone);
                                $subPhone = substr($cleanPhone, -8);
                                $callRes = $this->makeCurl("{$supabaseUrl}/vapi_call_logs?customer_phone=ilike.*{$subPhone}*&order=created_at.desc.nullslast,id.desc&limit=10", 'GET', $authHeaders);
                                $call = $this->selectBestCallRow(is_array($callRes['data'] ?? null) ? $callRes['data'] : []);
                            }
                        } else {
                            $ident = $this->resolveOwnerIdentity([], null);
                        }
                    }
                } elseif (!empty($rawPhone)) {
                    $cleanPhone = preg_replace('/[^\d]/', '', $rawPhone);
                    $subPhone = substr($cleanPhone, -8);
                    $callRes = $this->makeCurl("{$supabaseUrl}/vapi_call_logs?customer_phone=ilike.*{$subPhone}*&order=created_at.desc.nullslast,id.desc&limit=10", 'GET', $authHeaders);
                    $call = $this->selectBestCallRow(is_array($callRes['data'] ?? null) ? $callRes['data'] : []);

                    // Fallback to call_attempts via master_leads_v2 phone if vapi_call_logs has no match
                    if (!$call && strlen($subPhone) >= 7) {
                        $l2P = $this->makeCurl("{$supabaseUrl}/master_leads_v2?phone_number_normalized=ilike.*{$subPhone}*&select=id,full_name,phone_number_normalized&limit=3", 'GET', $authHeaders);
                        $l2Lead = $l2P['data'][0] ?? null;
                        if (!empty($l2Lead['id'])) {
                            $caRes = $this->makeCurl("{$supabaseUrl}/call_attempts?lead_id=eq.{$l2Lead['id']}&order=initiated_at.desc&limit=5", 'GET', $authHeaders);
                            $ca = $this->selectBestCallRow(is_array($caRes['data'] ?? null) ? $caRes['data'] : []);
                            if ($ca) {
                                $call = [
                                    'id' => $ca['provider_call_id'] ?: $ca['id'],
                                    'customer_phone' => $l2Lead['phone_number_normalized'] ?? $rawPhone,
                                    'customer_name' => $l2Lead['full_name'] ?? null,
                                    'created_at' => $ca['initiated_at'] ?? $ca['created_at'],
                                    'duration_seconds' => $ca['duration_seconds'] ?? 0,
                                    'status' => $ca['outcome'] ?? 'completed',
                                    'summary' => $ca['qualification_notes'] ?? '',
                                    'transcript' => $ca['transcript'] ?? '',
                                    'recording_url' => $ca['recording_url'] ?? null
                                ];
                            }
                        }
                    }

                    $matchedOwners = $this->fetchOwnersByPhone($rawPhone, 10);
                    $ident = $this->resolveOwnerIdentity($matchedOwners, $rawPhone);
                } elseif ($wantLatest) {
                    $recOffset = max(0, min((int)($fnArgs['offset'] ?? 0), 50));
                    $minDur = max(0, (int)($fnArgs['min_duration'] ?? 20));
                    $wantInterested = !empty($fnArgs['interested']);

                    if ($wantInterested) {
                        $minDur = max($minDur, 30);
                        $intUrl = "{$supabaseUrl}/vapi_call_logs?recording_url=not.is.null&recording_url=neq.&duration_seconds=gte.{$minDur}&summary=ilike.*interested*&order=created_at.desc.nullslast,id.desc&limit=20";
                        $intRes = $this->makeCurl($intUrl, 'GET', $authHeaders);
                        $matchedCalls = [];
                        foreach (($intRes['data'] ?? []) as $row) {
                            $sumLow = strtolower((string)($row['summary'] ?? ''));
                            if (strpos($sumLow, 'not interested') !== false || strpos($sumLow, 'declined') !== false || strpos($sumLow, 'no longer interested') !== false) {
                                continue;
                            }
                            $matchedCalls[] = $row;
                        }
                        $call = $matchedCalls[$recOffset] ?? ($matchedCalls[0] ?? null);
                    }

                    if (!$call) {
                        // Prioritize verified public playable recordings (Supabase storage), then fallback to any non-empty URL
                        $callUrl = "{$supabaseUrl}/vapi_call_logs?recording_url=ilike.*supabase.co*";
                        if ($minDur > 0) $callUrl .= "&duration_seconds=gte.{$minDur}";
                        $callUrl .= "&order=created_at.desc.nullslast,id.desc&limit=1&offset={$recOffset}";

                        $callRes = $this->makeCurl($callUrl, 'GET', $authHeaders);
                        $call = $callRes['data'][0] ?? null;
                    }
                    if (!$call) {
                        $fallbackUrl = "{$supabaseUrl}/vapi_call_logs?recording_url=not.is.null&recording_url=neq.";
                        if ($minDur > 0) $fallbackUrl .= "&duration_seconds=gte.{$minDur}";
                        $fallbackUrl .= "&order=created_at.desc.nullslast,id.desc&limit=1&offset={$recOffset}";
                        $callRes = $this->makeCurl($fallbackUrl, 'GET', $authHeaders);
                        $call = $callRes['data'][0] ?? null;
                    }

                    if ($call && !empty($call['customer_phone'])) {
                        $matchedOwners = $this->fetchOwnersByPhone((string)$call['customer_phone'], 10);
                        $ident = $this->resolveOwnerIdentity($matchedOwners, $call['customer_phone']);
                    }
                } else {
                    return [
                        'found' => false,
                        'reason' => 'missing_required_identifier',
                        'message' => 'Must provide at least one identifier: call_id, lead_id, or phone.'
                    ];
                }

                $owner = $ident['owner'];
                $identityMatch = $ident['identity_status'];
                $candidateOwners = $ident['candidate_owners'];
                $matchCount = $ident['matched_owners_count'];

                if (!$call) {
                    return [
                        'found' => false,
                        'reason' => 'call_not_found',
                        'identity_match' => $identityMatch,
                        'matched_owners_count' => $matchCount,
                        'owner' => $owner,
                        'candidate_owners' => $candidateOwners,
                        'message' => 'No recorded telephony interactions found for the provided identifier.'
                    ];
                }

                $transcript = $call['transcript'] ?? '';
                if (!is_string($transcript)) {
                    $transcript = !empty($transcript) ? json_encode($transcript, JSON_UNESCAPED_SLASHES) : '';
                }
                $summary = is_string($call['summary'] ?? null) ? $call['summary'] : '';
                $status = 'empty';
                if (!empty($transcript) && trim($transcript) !== 'No text transcript available.') {
                    $status = 'available';
                } elseif (!empty($summary)) {
                    $status = 'summary_only';
                }

                $customerName = null;
                if ($identityMatch === 'exact_unique' && !empty($owner['full_name'])) {
                    $customerName = $owner['full_name'];
                } elseif ($identityMatch === 'ambiguous_multiple_owners' || $identityMatch === 'ambiguous_candidate_phone_matches') {
                    $customerName = $call['customer_name'] ?? null;
                    $callLabelNote = $customerName ? " Vapi call label: {$customerName}." : "";
                    $summary .= " [Identity Advisory: Ambiguous caller identity —{$callLabelNote} {$matchCount} candidate owner records match. Owner-specific attribution withheld.]";
                } else {
                    $customerName = $call['customer_name'] ?? null;
                }

                return [
                    'found' => true,
                    'identity_match' => $identityMatch,
                    'matched_owners_count' => $matchCount,
                    'owner' => $owner,
                    'candidate_owners' => $candidateOwners,
                    'call' => [
                        'call_id' => $call['id'] ?? null,
                        'customer_phone' => $call['customer_phone'] ?? ($owner['phone_normalized'] ?? null),
                        'customer_name' => $customerName,
                        'call_log_customer_name' => $call['customer_name'] ?? null,
                        'date' => $call['created_at'] ?? null,
                        'duration_seconds' => $call['duration_seconds'] ?? 0,
                        'status' => $call['voice_call_status'] ?? $call['status'] ?? 'completed',
                        'summary' => $summary ?: 'Outbound AI Telephony call executed.',
                        'transcript' => $transcript ?: 'No text transcript available.',
                        'transcript_status' => $status,
                        'recording_url' => $call['recording_url'] ?? null,
                        'audio_download_format' => 'WAV'
                    ]
                ];

            case 'list_call_logs':
                $tzDubai = new DateTimeZone('Asia/Dubai');
                $nowDubai = new DateTimeImmutable('now', $tzDubai);
                $nowIso = $nowDubai->format('c');

                $preset = trim((string)($fnArgs['date_preset'] ?? ''));
                $rawFrom = trim((string)($fnArgs['date_from'] ?? ''));
                $rawTo = trim((string)($fnArgs['date_to'] ?? ''));

                $validPresets = ['today', 'this_week', 'last_7_days', 'last_week'];
                if (!empty($preset)) {
                    if (!in_array($preset, $validPresets, true)) {
                        return [
                            'error' => "Unsupported date_preset '{$preset}'. Valid presets are: " . implode(', ', $validPresets) . ".",
                            'count' => 0,
                            'calls' => []
                        ];
                    }
                    if ($preset === 'this_week') {
                        $rawFrom = $nowDubai->modify('monday this week')->setTime(0, 0, 0)->format('c');
                        $rawTo = $nowIso;
                    } elseif ($preset === 'last_7_days') {
                        $rawFrom = $nowDubai->modify('-7 days')->format('c');
                        $rawTo = $nowIso;
                    } elseif ($preset === 'today') {
                        $rawFrom = $nowDubai->setTime(0, 0, 0)->format('c');
                        $rawTo = $nowIso;
                    } elseif ($preset === 'last_week') {
                        $rawFrom = $nowDubai->modify('monday last week')->setTime(0, 0, 0)->format('c');
                        $rawTo = $nowDubai->modify('monday this week')->setTime(0, 0, 0)->format('c');
                    }
                }

                $url = $supabaseUrl . "/vapi_call_logs?select=id,assistantId,vapi_account,customer_phone,customer_name,duration_seconds,status,voice_call_status,cost_usd,recording_url,summary,created_at";

                $fromDateObj = null;
                if (!empty($rawFrom)) {
                    try {
                        if (strpos($rawFrom, 'T') !== false) {
                            $fromDateObj = new DateTimeImmutable($rawFrom, $tzDubai);
                        } elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $rawFrom, $m)) {
                            if (!checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
                                return ['error' => "Invalid date_from: {$rawFrom} is not a valid calendar date.", 'count' => 0, 'calls' => []];
                            }
                            $fromDateObj = new DateTimeImmutable($rawFrom . 'T00:00:00+04:00', $tzDubai);
                        } else {
                            return ['error' => "Invalid date_from format '{$rawFrom}'. Expected YYYY-MM-DD or ISO timestamp.", 'count' => 0, 'calls' => []];
                        }
                        $url .= "&created_at=gte." . rawurlencode($fromDateObj->setTimezone($tzDubai)->format('c'));
                    } catch (\Exception $e) {
                        return ['error' => "Malformed date_from: " . $e->getMessage(), 'count' => 0, 'calls' => []];
                    }
                }

                $offset = max(0, min((int)($fnArgs['offset'] ?? 0), 1000));
                $limit = max(1, min((int)($fnArgs['limit'] ?? 20), 50));
                $searchUpperBound = $nowIso;
                $paginationToken = null;
                $assistantFilter = trim((string)($fnArgs['assistant_id'] ?? ($fnArgs['assistantId'] ?? '')));
                $hasRecBool = $this->parseBoolArg($fnArgs['has_recording'] ?? null) === true;
                $rawStatusArg = trim((string)($fnArgs['status'] ?? ''));
                if (in_array(strtolower($rawStatusArg), ['completed', 'ended', 'all', 'any'], true)) {
                    $rawStatusArg = '';
                }
                $queryContext = [
                    'date_preset' => $preset,
                    'date_from' => $rawFrom,
                    'date_to' => $rawTo,
                    'status' => $rawStatusArg,
                    'assistant_id' => $assistantFilter,
                    'phone' => $fnArgs['phone'] ?? '',
                    'broker_id' => $fnArgs['broker_id'] ?? '',
                    'min_duration' => (int)($fnArgs['min_duration'] ?? 0),
                    'has_recording' => $hasRecBool,
                    'keyword' => trim((string)($fnArgs['keyword'] ?? '')),
                    'limit' => $limit
                ];

                $candidateToken = trim((string)($fnArgs['pagination_token'] ?? ($fnArgs['pagination_snapshot'] ?? ($fnArgs['search_upper_bound'] ?? ''))));

                if ($offset > 0) {
                    if (empty($candidateToken)) {
                        return [
                            'error' => "Pagination requires a valid backend-issued pagination_token to guarantee deterministic snapshot consistency across offsets.",
                            'count' => 0,
                            'calls' => []
                        ];
                    }
                    $valToken = $this->validatePaginationToken($candidateToken, $offset, $queryContext);
                    if (!$valToken['valid']) {
                        return [
                            'error' => "Pagination snapshot verification failed: " . $valToken['error'],
                            'count' => 0,
                            'calls' => []
                        ];
                    }
                    $searchUpperBound = $valToken['snapshot'];
                    $paginationToken = $candidateToken;
                } else {
                    if (!empty($candidateToken)) {
                        $valToken = $this->validatePaginationToken($candidateToken, 0, $queryContext);
                        if ($valToken['valid']) {
                            $searchUpperBound = $valToken['snapshot'];
                            $paginationToken = $candidateToken;
                        }
                    }

                    if (empty($paginationToken)) {
                        if (!empty($rawTo)) {
                            try {
                                if (strpos($rawTo, 'T') !== false) {
                                    $parsedTo = new DateTimeImmutable($rawTo, $tzDubai);
                                } elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $rawTo, $m)) {
                                    if (!checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
                                        return ['error' => "Invalid date_to: {$rawTo} is not a valid calendar date.", 'count' => 0, 'calls' => []];
                                    }
                                    // Bare YYYY-MM-DD date_to is inclusive of the full calendar day in Asia/Dubai (+1 day for half-open lt.)
                                    $parsedTo = (new DateTimeImmutable($rawTo . 'T00:00:00+04:00', $tzDubai))->modify('+1 day');
                                } else {
                                    return ['error' => "Invalid date_to format '{$rawTo}'. Expected YYYY-MM-DD or ISO timestamp.", 'count' => 0, 'calls' => []];
                                }
                                $parsedToDubai = $parsedTo->setTimezone($tzDubai);
                                $searchUpperBound = ($parsedToDubai > $nowDubai) ? $nowIso : $parsedToDubai->format('c');
                            } catch (\Exception $e) {
                                return [
                                    'error' => "Malformed date_to: " . $e->getMessage(),
                                    'count' => 0,
                                    'calls' => []
                                ];
                            }
                        }
                        $paginationToken = $this->generatePaginationToken($searchUpperBound, $limit, $queryContext);
                    }
                }

                if ($fromDateObj !== null) {
                    $upperObj = new DateTimeImmutable($searchUpperBound, $tzDubai);
                    if ($fromDateObj >= $upperObj) {
                        return [
                            'error' => "Invalid date range: date_from ({$fromDateObj->format('c')}) must be strictly before date_to / upper_bound ({$searchUpperBound}).",
                            'count' => 0,
                            'calls' => []
                        ];
                    }
                }

                $url .= "&created_at=lt." . rawurlencode($searchUpperBound);

                $orClauses = [];
                if ($rawStatusArg !== '') {
                    $st = rawurlencode($this->sanitizePostgrestToken($rawStatusArg));
                    if ($st !== '') {
                        $orClauses[] = "or=(voice_call_status.ilike.*{$st}*,status.ilike.*{$st}*)";
                    }
                }
                if ($assistantFilter !== '') {
                    $aid = $this->sanitizePostgrestToken($assistantFilter);
                    if ($aid !== '') {
                        $url .= "&assistantId=eq." . rawurlencode($aid);
                    }
                }
                if (!empty($fnArgs['phone'])) {
                    $pDigits = preg_replace('/[^\d]/', '', (string)$fnArgs['phone']);
                    if ($pDigits !== '') {
                        $last8 = substr($pDigits, -8);
                        $url .= "&customer_phone=ilike.*" . rawurlencode($last8) . "*";
                    }
                }
                if (!empty($fnArgs['broker_id'])) {
                    $bid = $this->sanitizePostgrestToken((string)$fnArgs['broker_id']);
                    if ($bid !== '') {
                        $url .= "&vapi_account=ilike.*" . rawurlencode($bid) . "*";
                    }
                }
                if (!empty($fnArgs['min_duration'])) {
                    $url .= "&duration_seconds=gte." . (int)$fnArgs['min_duration'];
                }
                $baseUrlNoKw = $url;
                $rawKeyword = trim((string)($fnArgs['keyword'] ?? ''));
                if ($rawKeyword !== '') {
                    if (strpos($rawKeyword, '|') !== false) {
                        $kwParts = array_values(array_filter(array_map('trim', explode('|', $rawKeyword)), fn($x) => $x !== ''));
                        $kwOrParts = [];
                        foreach (array_slice($kwParts, 0, 5) as $kp) {
                            $kwTok = rawurlencode($this->sanitizePostgrestToken($kp));
                            if ($kwTok !== '') {
                                $kwOrParts[] = "summary.ilike.*{$kwTok}*";
                                $kwOrParts[] = "note.ilike.*{$kwTok}*";
                                $kwOrParts[] = "customer_name.ilike.*{$kwTok}*";
                                $kwOrParts[] = "voice_call_status.ilike.*{$kwTok}*";
                            }
                        }
                        if (!empty($kwOrParts)) {
                            $orClauses[] = "or=(" . implode(',', $kwOrParts) . ")";
                        }
                    } else {
                        $kw = rawurlencode($this->sanitizePostgrestToken($rawKeyword));
                        if ($kw !== '') {
                            // transcript is jsonb in vapi_call_logs (ilike fails with 42883); search text columns cleanly
                            $orClauses[] = "or=(summary.ilike.*{$kw}*,note.ilike.*{$kw}*,customer_name.ilike.*{$kw}*,voice_call_status.ilike.*{$kw}*)";
                        }
                    }
                }
                $url = $this->appendOrClauses($url, $orClauses);

                $suffix = "&limit={$limit}&offset={$offset}&order=created_at.desc.nullslast,id.desc";
                $wantRec = $hasRecBool;
                $preferPlayable = $wantRec || ($assistantFilter !== '' && empty($rawFrom) && empty($rawTo) && $offset === 0 && !isset($fnArgs['has_recording']));
                if ($wantRec) {
                    // Prioritize playable public Supabase WAV URLs, backfilling with R2/other non-empty recordings up to $limit
                    $sbRes = $this->makeCurl($url . "&recording_url=ilike.*supabase.co*" . $suffix, 'GET', $authHeaders);
                    $sbRows = (($sbRes['success'] ?? true) && is_array($sbRes['data'] ?? null)) ? $sbRes['data'] : [];
                    if ($offset === 0 && ($sbRes['success'] ?? true) && count($sbRows) < $limit) {
                        $fbRes = $this->makeCurl($url . "&recording_url=not.is.null&recording_url=neq." . $suffix, 'GET', $authHeaders);
                        if (($fbRes['success'] ?? true) && is_array($fbRes['data'] ?? null)) {
                            $seenIds = [];
                            $merged = [];
                            foreach ($sbRows as $sr) {
                                $sid = (string)($sr['id'] ?? '');
                                if ($sid !== '') $seenIds[$sid] = true;
                                $merged[] = $sr;
                            }
                            foreach ($fbRes['data'] as $fr) {
                                $fid = (string)($fr['id'] ?? '');
                                if ($fid !== '' && isset($seenIds[$fid])) continue;
                                if ($fid !== '') $seenIds[$fid] = true;
                                $merged[] = $fr;
                                if (count($merged) >= $limit) break;
                            }
                            $sbRes['data'] = array_slice($merged, 0, $limit);
                        }
                    }
                } elseif ($preferPlayable) {
                    // Merge bounded playable Supabase calls first + general newest calls (R2 & non-recording) deduplicated by id
                    $sbCap = min($limit, max(5, (int)ceil($limit / 2)));
                    $sbOnlyRes = $this->makeCurl($url . "&recording_url=ilike.*supabase.co*&limit={$sbCap}&offset=0&order=created_at.desc.nullslast,id.desc", 'GET', $authHeaders);
                    $genRes = $this->makeCurl($url . $suffix, 'GET', $authHeaders);
                    $sbOk = ($sbOnlyRes['success'] ?? true) && is_array($sbOnlyRes['data'] ?? null);
                    $genOk = ($genRes['success'] ?? true) && is_array($genRes['data'] ?? null);
                    if ($sbOk || $genOk) {
                        $seenIds = [];
                        $merged = [];
                        foreach (($sbOk ? $sbOnlyRes['data'] : []) as $sr) {
                            $sid = (string)($sr['id'] ?? '');
                            if ($sid !== '') $seenIds[$sid] = true;
                            $merged[] = $sr;
                        }
                        foreach (($genOk ? $genRes['data'] : []) as $gr) {
                            $gid = (string)($gr['id'] ?? '');
                            if ($gid !== '' && isset($seenIds[$gid])) continue;
                            if ($gid !== '') $seenIds[$gid] = true;
                            $merged[] = $gr;
                            if (count($merged) >= $limit) break;
                        }
                        $sbRes = $genOk ? $genRes : $sbOnlyRes;
                        $sbRes['success'] = true;
                        $sbRes['data'] = array_slice($merged, 0, $limit);
                    } else {
                        $sbRes = $genRes;
                    }
                } else {
                    $sbRes = $this->makeCurl($url . $suffix, 'GET', $authHeaders);
                }

                // Bounded PHP transcript fallback when keyword wasn't found in summary/note (jsonb transcript cannot use PostgREST ilike)
                if (($sbRes['success'] ?? true) && empty($sbRes['data']) && $rawKeyword !== '' && $offset === 0) {
                    $kwTerms = strpos($rawKeyword, '|') !== false
                        ? array_values(array_filter(array_map('trim', explode('|', $rawKeyword)), fn($x) => $x !== ''))
                        : [$rawKeyword];
                    if (!empty($kwTerms)) {
                        $noKwOrs = array_values(array_filter($orClauses, fn($c) => strpos($c, 'summary.ilike') === false));
                        $trUrl = str_replace(
                            'select=id,assistantId,vapi_account,customer_phone,customer_name,duration_seconds,status,voice_call_status,cost_usd,recording_url,summary,created_at',
                            'select=id,assistantId,vapi_account,customer_phone,customer_name,duration_seconds,status,voice_call_status,cost_usd,recording_url,summary,transcript,created_at',
                            $this->appendOrClauses($baseUrlNoKw, $noKwOrs)
                        );
                        if ($wantRec) $trUrl .= "&recording_url=not.is.null&recording_url=neq.";
                        $trUrl .= "&limit=100&order=created_at.desc.nullslast,id.desc";
                        $trRes = $this->makeCurl($trUrl, 'GET', $authHeaders);
                        if (($trRes['success'] ?? true) && is_array($trRes['data'] ?? null)) {
                            $matched = [];
                            foreach ($trRes['data'] as $trRow) {
                                $haystack = (string)($trRow['summary'] ?? '') . ' ' . (string)($trRow['customer_name'] ?? '') . ' ' . (string)($trRow['voice_call_status'] ?? '') . ' ';
                                $trField = $trRow['transcript'] ?? '';
                                $haystack .= is_string($trField) ? $trField : json_encode($trField, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
                                $isKwMatch = false;
                                foreach ($kwTerms as $kwPart) {
                                    if (stripos($haystack, $kwPart) !== false) {
                                        $isKwMatch = true;
                                        break;
                                    }
                                }
                                if ($isKwMatch) {
                                    unset($trRow['transcript']);
                                    $matched[] = $trRow;
                                    if (count($matched) >= $limit) break;
                                }
                            }
                            $sbRes['data'] = $matched;
                        }
                    }
                }

                if (!($sbRes['success'] ?? true)) {
                    return [
                        'error' => $sbRes['error'] ?? 'Failed to retrieve call logs.',
                        'status' => $sbRes['status'] ?? 500,
                        'count' => 0,
                        'calls' => [],
                        'call_ids' => []
                    ];
                }

                $calls = is_array($sbRes['data']) ? $sbRes['data'] : [];
                foreach ($calls as &$cRow) {
                    if (!empty($cRow['recording_url'])) {
                        $isPlayable = stripos((string)$cRow['recording_url'], 'supabase.co') !== false;
                        $cRow['recording_playable'] = $isPlayable;
                        $cRow['recording_provider'] = $isPlayable ? 'supabase_public' : 'r2_restricted';
                    }
                }
                unset($cRow);
                $callIds = array_values(array_filter(array_column($calls, 'id')));

                $diagnostics = null;
                if (empty($calls) && $offset === 0) {
                    $latestRes = $this->makeCurl("{$supabaseUrl}/vapi_call_logs?select=created_at&order=created_at.desc.nullslast&limit=1", 'GET', $authHeaders);
                    $latestRecRes = $this->makeCurl("{$supabaseUrl}/vapi_call_logs?recording_url=not.is.null&recording_url=neq.&select=created_at&order=created_at.desc.nullslast&limit=1", 'GET', $authHeaders);
                    $diagnostics = [
                        'latest_call_in_archive' => $latestRes['data'][0]['created_at'] ?? null,
                        'latest_recording_in_archive' => $latestRecRes['data'][0]['created_at'] ?? null,
                        'note' => 'No calls matched the current date/filter constraints. Omit date_preset/date_from to query latest available records in archive.'
                    ];
                }

                $nextOffset = $offset + $limit;
                $nextPaginationToken = $this->generatePaginationToken($searchUpperBound, $nextOffset, $queryContext);

                $resp = [
                    'count' => count($calls),
                    'offset' => $offset,
                    'limit' => $limit,
                    'pagination_token' => $nextPaginationToken,
                    'pagination_snapshot' => $searchUpperBound,
                    'search_upper_bound' => $searchUpperBound,
                    'has_more' => count($calls) === $limit,
                    'calls' => $calls,
                    'call_ids' => $callIds
                ];
                if ($assistantFilter !== '') $resp['assistant_id'] = $assistantFilter;
                if ($rawKeyword !== '') $resp['keyword'] = $rawKeyword;
                if ($diagnostics !== null) $resp['diagnostics'] = $diagnostics;
                return $resp;

            case 'fetch_call_transcripts_batch':
                $rawIds = $fnArgs['call_ids'] ?? [];
                if (!is_array($rawIds)) {
                    $rawIds = !empty($rawIds) ? [$rawIds] : [];
                }
                $cleanIds = array_values(array_unique(array_filter(array_map('trim', $rawIds))));
                if (empty($cleanIds)) {
                    return [
                        'count' => 0,
                        'error' => 'call_ids array cannot be empty.',
                        'calls' => []
                    ];
                }

                $validUuids = [];
                $invalidUuids = [];
                foreach ($cleanIds as $idStr) {
                    if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $idStr)) {
                        $validUuids[] = strtolower($idStr);
                    } else {
                        $invalidUuids[] = $idStr;
                    }
                }

                if (empty($validUuids)) {
                    return [
                        'count' => 0,
                        'error' => 'No valid RFC-4122 UUIDs found in call_ids.',
                        'invalid_call_ids' => $invalidUuids,
                        'calls' => []
                    ];
                }

                $batchUuids = array_slice($validUuids, 0, 10);
                $inClause = implode(',', $batchUuids);
                $url = $supabaseUrl . "/vapi_call_logs?id=in.({$inClause})&select=id,customer_phone,customer_name,duration_seconds,status,voice_call_status,recording_url,summary,transcript,created_at";

                $sbRes = $this->makeCurl($url, 'GET', $authHeaders);
                if (!($sbRes['success'] ?? true)) {
                    return [
                        'error' => $sbRes['error'] ?? 'Failed to retrieve call transcripts.',
                        'status' => $sbRes['status'] ?? 500,
                        'count' => 0,
                        'calls' => []
                    ];
                }

                $rows = is_array($sbRes['data']) ? $sbRes['data'] : [];
                $rowsById = [];
                foreach ($rows as $r) {
                    $rowsById[strtolower($r['id'])] = $r;
                }

                $foundIds = [];
                $missingIds = [];
                $results = [];
                $aggregateChars = 0;
                $maxCharsTotal = 25000;
                $perCallSnippetLimit = max(500, min((int)($fnArgs['max_chars_per_call'] ?? 3000), 10000));
                $offsetChars = max(0, (int)($fnArgs['offset_chars'] ?? 0));

                foreach ($batchUuids as $reqId) {
                    if (!isset($rowsById[$reqId])) {
                        $missingIds[] = $reqId;
                        continue;
                    }

                    $row = $rowsById[$reqId];
                    $foundIds[] = $reqId;
                    $rawTranscript = is_string($row['transcript'] ?? null)
                        ? $row['transcript']
                        : (!empty($row['transcript']) ? json_encode($row['transcript'], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) : '');
                    $summary = is_string($row['summary'] ?? null) ? $row['summary'] : '';
                    $hasMb = function_exists('mb_strlen') && function_exists('mb_substr');
                    $totalLen = $hasMb ? mb_strlen($rawTranscript, 'UTF-8') : strlen($rawTranscript);

                    $status = 'empty';
                    if ($totalLen > 0 && trim($rawTranscript) !== 'No text transcript available.') {
                        $status = 'available';
                    } elseif (!empty($summary)) {
                        $status = 'summary_only';
                    }

                    $snippet = '';
                    $truncated = false;
                    $hasMore = false;
                    $nextOffset = null;

                    if ($status === 'available') {
                        if ($offsetChars < $totalLen) {
                            $snippet = $hasMb
                                ? mb_substr($rawTranscript, $offsetChars, $perCallSnippetLimit, 'UTF-8')
                                : substr($rawTranscript, $offsetChars, $perCallSnippetLimit);
                            $snippetCharLen = $hasMb ? mb_strlen($snippet, 'UTF-8') : strlen($snippet);
                            $endPos = $offsetChars + $snippetCharLen;
                            if ($endPos < $totalLen) {
                                $truncated = true;
                                $hasMore = true;
                                $nextOffset = $endPos;
                            }
                        }
                    } else {
                        $snippet = $summary;
                    }

                    $snippetLen = $hasMb ? mb_strlen($snippet, 'UTF-8') : strlen($snippet);
                    $summaryLen = $hasMb ? mb_strlen($summary, 'UTF-8') : strlen($summary);
                    $aggregateChars += $snippetLen + $summaryLen;
                    $completeness = ($status === 'available' && !$truncated && $offsetChars === 0) ? 'complete' : ($status === 'available' ? 'truncated' : 'summary_only');

                    $results[] = [
                        'call_id' => $row['id'],
                        'customer_phone' => $row['customer_phone'] ?? null,
                        'customer_name' => $row['customer_name'] ?? null,
                        'created_at' => $row['created_at'] ?? null,
                        'duration_seconds' => $row['duration_seconds'] ?? 0,
                        'recording_url' => $row['recording_url'] ?? null,
                        'transcript_status' => $status,
                        'transcript_completeness' => $completeness,
                        'transcript_characters_total' => $totalLen,
                        'transcript_offset' => $offsetChars,
                        'transcript_characters_returned' => $snippetLen,
                        'transcript_truncated' => $truncated,
                        'has_more_text' => $hasMore,
                        'next_offset_chars' => $nextOffset,
                        'transcript_snippet' => $snippet,
                        'summary' => $summary
                    ];

                    if ($aggregateChars >= $maxCharsTotal) {
                        break;
                    }
                }

                return [
                    'count' => count($results),
                    'requested_count' => count($cleanIds),
                    'missing_call_ids' => $missingIds,
                    'invalid_call_ids' => $invalidUuids,
                    'aggregate_characters_returned' => $aggregateChars,
                    'payload_budget_limit' => $maxCharsTotal,
                    'budget_exceeded' => $aggregateChars >= $maxCharsTotal,
                    'calls' => $results
                ];

            case 'search_calls_semantic_workflow':
                $preset = trim((string)($fnArgs['date_preset'] ?? ''));
                $rawFrom = trim((string)($fnArgs['date_from'] ?? ''));
                $rawTo = trim((string)($fnArgs['date_to'] ?? ''));

                $minDuration = max(0, (int)($fnArgs['min_duration'] ?? 20));
                $masterArea = trim((string)($fnArgs['master_area'] ?? ''));
                $propType = trim((string)($fnArgs['property_type'] ?? ''));
                $hasRec = $this->parseBoolArg($fnArgs['has_recording'] ?? null) === true;
                $keyword = trim((string)($fnArgs['keyword'] ?? ''));
                $maxPages = max(1, min((int)($fnArgs['max_pages'] ?? 3), 5));
                $pageSize = max(10, min((int)($fnArgs['page_size'] ?? 30), 50));
                $maxTranscripts = max(1, min((int)($fnArgs['max_transcripts_to_fetch'] ?? ($fnArgs['limit'] ?? 10)), 15));

                $pagesInspected = 0;
                $callsEvaluated = 0;
                $rawCalls = [];
                $limitations = [];
                $moreCandidatesAvailable = false;

                // 1. Bounded Paginated Retrieval Loop FIRST (avoids sampling 100 random owners_data rows!)
                $paginationToken = null;
                $lastDiagnostics = null;
                for ($p = 0; $p < $maxPages; $p++) {
                    $offset = $p * $pageSize;
                    $callArgs = [
                        'date_preset' => $preset,
                        'date_from' => $rawFrom,
                        'date_to' => $rawTo,
                        'min_duration' => $minDuration,
                        'has_recording' => $hasRec,
                        'keyword' => $keyword,
                        'limit' => $pageSize,
                        'offset' => $offset
                    ];
                    if ($p > 0 && !empty($paginationToken)) {
                        $callArgs['pagination_token'] = $paginationToken;
                    }

                    $pageResult = $this->runHandler('list_call_logs', $callArgs, $uiDirectives);

                    if ($p === 0 && empty($pageResult['error']) && empty($pageResult['calls']) && $keyword !== '') {
                        // Multi-word semantic concept keywords (e.g. "already rented|valuation concerns") may not appear verbatim in summary;
                        // fall back to unfiltered date/duration window so transcripts can still be semantically evaluated.
                        $keyword = '';
                        $callArgs['keyword'] = '';
                        $pageResult = $this->runHandler('list_call_logs', $callArgs, $uiDirectives);
                    }

                    if (!empty($pageResult['error'])) {
                        $limitations[] = "Page {$p} retrieval error: " . $pageResult['error'];
                        break;
                    }
                    if (!empty($pageResult['diagnostics'])) {
                        $lastDiagnostics = $pageResult['diagnostics'];
                    }

                    $paginationToken = $pageResult['pagination_token'] ?? null;
                    $callsOnPage = $pageResult['calls'] ?? [];
                    if (empty($callsOnPage)) {
                        break;
                    }

                    $pagesInspected++;
                    $callsEvaluated += count($callsOnPage);
                    $rawCalls = array_merge($rawCalls, $callsOnPage);

                    if (count($callsOnPage) < $pageSize) {
                        $moreCandidatesAvailable = false;
                        break;
                    } else {
                        $moreCandidatesAvailable = true;
                    }
                }

                // 1b. Direct keyword boost on masterArea so calls explicitly mentioning the area (e.g. Al Furjan) are never missed by page caps
                if ($masterArea !== '') {
                    $kwPage = $this->runHandler('list_call_logs', [
                        'date_preset' => $preset,
                        'date_from' => $rawFrom,
                        'date_to' => $rawTo,
                        'min_duration' => $minDuration,
                        'has_recording' => $hasRec,
                        'keyword' => $masterArea,
                        'limit' => 10,
                        'offset' => 0
                    ], $uiDirectives);
                    if (!empty($kwPage['calls'])) {
                        $seenIds = array_flip(array_column($rawCalls, 'id'));
                        $boosted = [];
                        foreach ($kwPage['calls'] as $kc) {
                            if (!isset($seenIds[$kc['id']])) {
                                $boosted[] = $kc;
                                $seenIds[$kc['id']] = true;
                            }
                        }
                        if (!empty($boosted)) {
                            $rawCalls = array_merge($boosted, $rawCalls);
                        }
                    }
                }

                // 2. Enrich caller phones directly from owners_data via B-tree indexed in.() on canonical E.164 phones
                $phoneOwnerMap = [];
                $canonToLast8 = [];
                foreach ($rawCalls as $rc) {
                    $rawP = (string)($rc['customer_phone'] ?? '');
                    $subP = substr(preg_replace('/[^\d]/', '', $rawP), -8);
                    $canonP = $this->canonicalPhone($rawP);
                    if (strlen($subP) >= 7 && $canonP !== '') {
                        $canonToLast8[$canonP] = $subP;
                    }
                }
                $canonList = array_keys($canonToLast8);
                foreach (array_chunk($canonList, 10) as $chunk) {
                    $inList = implode(',', $chunk);
                    $oUrl = $supabaseUrl . "/owners_data?select=owner_id,full_name,phone_normalized,master_area,building_name,verified_property_type,unit_number&phone_normalized=in.(" . rawurlencode($inList) . ")&limit=500";
                    $oRes = $this->makeCurl($oUrl, 'GET', $authHeaders);
                    $oRows = is_array($oRes['data'] ?? null) ? $oRes['data'] : [];
                    foreach ($oRows as $po) {
                        $subP = substr(preg_replace('/[^\d]/', '', (string)($po['phone_normalized'] ?? '')), -8);
                        if ($subP !== '') {
                            $phoneOwnerMap[$subP][] = $po;
                        }
                    }
                }

                $areaAliases = $masterArea !== '' ? $this->expandDubaiAreaAliases($masterArea) : [];
                $candidates = [];
                foreach ($rawCalls as $c) {
                    $phone = $c['customer_phone'] ?? '';
                    $subP = substr(preg_replace('/[^\d]/', '', $phone), -8);
                    $allOwnersForPhone = (!empty($subP) && isset($phoneOwnerMap[$subP])) ? $phoneOwnerMap[$subP] : [];

                    // Check whether any owner record or call summary matches masterArea / propType
                    $areaMatchedOwners = $allOwnersForPhone;
                    $matchesRequestedFilter = ($masterArea === '' && $propType === '');
                    if (!$matchesRequestedFilter) {
                        $filtered = [];
                        foreach ($allOwnersForPhone as $ao) {
                            $areaOk = true;
                            if ($masterArea !== '') {
                                $areaOk = false;
                                $oArea = strtolower((string)($ao['master_area'] ?? ''));
                                $oBld = strtolower((string)($ao['building_name'] ?? ''));
                                foreach ($areaAliases as $al) {
                                    $alLow = strtolower($al);
                                    if ($alLow !== '' && (strpos($oArea, $alLow) !== false || strpos($oBld, $alLow) !== false)) {
                                        $areaOk = true;
                                        break;
                                    }
                                }
                            }
                            $propOk = ($propType === '') || stripos((string)($ao['verified_property_type'] ?? ''), $propType) !== false;
                            if ($areaOk && $propOk) {
                                $filtered[] = $ao;
                            }
                        }
                        if (!empty($filtered)) {
                            $areaMatchedOwners = $filtered;
                            $matchesRequestedFilter = true;
                        } elseif ($masterArea !== '') {
                            $cSum = strtolower((string)($c['summary'] ?? ''));
                            foreach ($areaAliases as $al) {
                                if ($al !== '' && strpos($cSum, strtolower($al)) !== false) {
                                    $matchesRequestedFilter = true;
                                    break;
                                }
                            }
                        }
                    }

                    $ident = $this->resolveOwnerIdentity($areaMatchedOwners, $phone);
                    $identityMatch = $ident['identity_status'];
                    $ownerRecord = $ident['owner'];
                    $candidateOwners = $ident['candidate_owners'];

                    if ($matchesRequestedFilter && ($identityMatch === 'exact_unique' || $identityMatch === 'ambiguous_multiple_owners')) {
                        $priorityScore = 1;
                    } elseif ($matchesRequestedFilter || $identityMatch === 'ambiguous_candidate_phone_matches') {
                        $priorityScore = 2;
                    } else {
                        $priorityScore = 3;
                    }

                    $candidates[] = [
                        'call_id' => $c['id'],
                        'customer_phone' => $phone,
                        'customer_name' => ($identityMatch === 'exact_unique' && !empty($ownerRecord['full_name'])) ? $ownerRecord['full_name'] : ($c['customer_name'] ?? null),
                        'created_at' => $c['created_at'] ?? null,
                        'duration_seconds' => $c['duration_seconds'] ?? 0,
                        'status' => $c['voice_call_status'] ?? $c['status'] ?? 'completed',
                        'recording_url' => $c['recording_url'] ?? null,
                        'identity_match' => $identityMatch,
                        'priority_score' => $priorityScore,
                        'owner_record' => $ownerRecord,
                        'matched_owners' => $candidateOwners
                    ];
                }

                usort($candidates, function($a, $b) {
                    if ($a['priority_score'] === $b['priority_score']) {
                        return $b['duration_seconds'] <=> $a['duration_seconds'];
                    }
                    return $a['priority_score'] <=> $b['priority_score'];
                });

                $topCandidates = array_slice($candidates, 0, $maxTranscripts);
                $targetCallIds = array_column($topCandidates, 'call_id');
                $transcriptRes = !empty($targetCallIds)
                    ? $this->runHandler('fetch_call_transcripts_batch', ['call_ids' => $targetCallIds, 'max_chars_per_call' => 3500], $uiDirectives)
                    : ['calls' => [], 'aggregate_characters_returned' => 0];

                $transcriptsByCallId = [];
                foreach ($transcriptRes['calls'] ?? [] as $tItem) {
                    $transcriptsByCallId[$tItem['call_id']] = $tItem;
                }

                $enrichedCandidates = [];
                foreach ($topCandidates as $cItem) {
                    $cid = $cItem['call_id'];
                    $tInfo = $transcriptsByCallId[$cid] ?? null;
                    $enrichedCandidates[] = [
                        'call_id' => $cid,
                        'customer_phone' => $cItem['customer_phone'],
                        'customer_name' => $cItem['customer_name'],
                        'created_at' => $cItem['created_at'],
                        'duration_seconds' => $cItem['duration_seconds'],
                        'recording_url' => $cItem['recording_url'],
                        'identity_match' => $cItem['identity_match'],
                        'owner_record' => $cItem['owner_record'],
                        'candidate_owners' => $cItem['matched_owners'],
                        'candidate_owners_count' => count($cItem['matched_owners']),
                        'transcript_status' => $tInfo['transcript_status'] ?? 'unavailable',
                        'transcript_completeness' => $tInfo['transcript_completeness'] ?? 'unavailable',
                        'transcript_characters_total' => $tInfo['transcript_characters_total'] ?? 0,
                        'transcript_truncated' => $tInfo['transcript_truncated'] ?? false,
                        'has_more_text' => $tInfo['has_more_text'] ?? false,
                        'transcript_snippet' => $tInfo['transcript_snippet'] ?? '',
                        'summary' => $tInfo['summary'] ?? ''
                    ];
                }

                $candidatesDiscoveredCount = count($candidates);
                $transcriptsFetchedCount = count($enrichedCandidates);

                $budgetExhausted = false;
                if ($moreCandidatesAvailable && $pagesInspected >= $maxPages) {
                    $budgetExhausted = true;
                    $limitations[] = "Search stopped after {$pagesInspected} pages ({$callsEvaluated} calls evaluated) to respect execution budget. Additional calls remain in the target date range.";
                }

                if ($candidatesDiscoveredCount > $transcriptsFetchedCount) {
                    $budgetExhausted = true;
                    $unfetched = $candidatesDiscoveredCount - $transcriptsFetchedCount;
                    $limitations[] = "Discovered {$candidatesDiscoveredCount} candidate calls, but only fetched transcripts for the top {$transcriptsFetchedCount} candidates due to transcript budget cap (max_transcripts_to_fetch: {$maxTranscripts}). {$unfetched} candidate calls were not fetched.";
                }

                $retrievalStatus = $budgetExhausted ? 'incomplete_budget_exhausted' : 'retrieval_complete';
                $searchStatus = $budgetExhausted ? 'incomplete_budget_exhausted' : 'completed';

                $out = [
                    'retrieval_status' => $retrievalStatus,
                    'search_status' => $searchStatus,
                    'master_area' => $masterArea ?: null,
                    'candidates_discovered_count' => $candidatesDiscoveredCount,
                    'transcripts_fetched_count' => $transcriptsFetchedCount,
                    'pagination' => [
                        'pages_inspected' => $pagesInspected,
                        'calls_evaluated' => $callsEvaluated,
                        'more_candidates_available' => $moreCandidatesAvailable
                    ],
                    'budget_metrics' => [
                        'max_pages' => $maxPages,
                        'page_size' => $pageSize,
                        'candidates_discovered' => $candidatesDiscoveredCount,
                        'transcripts_fetched' => $transcriptsFetchedCount,
                        'aggregate_characters_loaded' => $transcriptRes['aggregate_characters_returned'] ?? 0
                    ],
                    'candidates_for_llm_evaluation' => $enrichedCandidates,
                    'limitations' => $limitations
                ];
                if ($lastDiagnostics !== null && $candidatesDiscoveredCount === 0) {
                    $out['diagnostics'] = $lastDiagnostics;
                }
                return $out;

            case 'get_voice_agent_analytics':
                $scope = strtolower(trim((string)($fnArgs['scope'] ?? 'overall')));
                if (!in_array($scope, ['today', 'overall'], true)) $scope = 'overall';

                $tzDubai = new DateTimeZone('Asia/Dubai');
                $nowDubai = new DateTimeImmutable('now', $tzDubai);
                $todayStartIso = $nowDubai->setTime(0, 0, 0)->format('c');
                $todayFilterVapi = "created_at=gte." . rawurlencode($todayStartIso);
                $todayFilterAttempts = "initiated_at=gte." . rawurlencode($todayStartIso);

                $todayVapiCount = $this->getTableCount('vapi_call_logs', $todayFilterVapi, false) ?? 0;
                $todayAttemptsCount = $this->getTableCount('call_attempts', $todayFilterAttempts, false) ?? 0;

                $todayRes = $this->makeCurl("{$supabaseUrl}/vapi_call_logs?{$todayFilterVapi}&select=id,duration_seconds,status,voice_call_status&limit=500", 'GET', $authHeaders);
                $todayRows = is_array($todayRes['data'] ?? null) ? $todayRes['data'] : [];
                $todayDur = 0;
                $todayQual = 0;
                $todayDrops = 0;
                foreach ($todayRows as $tr) {
                    $d = (int)($tr['duration_seconds'] ?? 0);
                    $todayDur += $d;
                    $v = strtolower((string)($tr['voice_call_status'] ?? ''));
                    $s = strtolower((string)($tr['status'] ?? ''));
                    if (strpos($v, 'interested') !== false || strpos($v, 'appointment') !== false || $d >= 25) $todayQual++;
                    if ($s !== 'customer-ended-call' && $s !== 'assistant-ended-call') $todayDrops++;
                }

                $latestVapiRes = $this->makeCurl("{$supabaseUrl}/vapi_call_logs?select=created_at&order=created_at.desc.nullslast&limit=1", 'GET', $authHeaders);
                $latestAttemptRes = $this->makeCurl("{$supabaseUrl}/call_attempts?select=initiated_at&order=initiated_at.desc.nullslast&limit=1", 'GET', $authHeaders);

                $url = $supabaseUrl . "/vapi_call_logs?select=id,duration_seconds,status,voice_call_status,cost_usd&limit=500&order=created_at.desc.nullslast";
                $sbRes = $this->makeCurl($url, 'GET', $authHeaders);
                $rows = is_array($sbRes['data']) ? $sbRes['data'] : [];
                $totalCalls = count($rows);
                $totalDur = 0;
                $totalCost = 0;
                $qualifiedSample = 0;
                $dropsSample = 0;
                foreach ($rows as $r) {
                    $d = (int)($r['duration_seconds'] ?? 0);
                    $totalDur += $d;
                    $totalCost += (float)($r['cost_usd'] ?? 0);
                    $v = strtolower($r['voice_call_status'] ?? '');
                    $s = strtolower($r['status'] ?? '');
                    if (strpos($v, 'interested') !== false || strpos($v, 'appointment') !== false || $d >= 25) $qualifiedSample++;
                    if ($s !== 'customer-ended-call' && $s !== 'assistant-ended-call') $dropsSample++;
                }

                $allVapiCount = $this->getTableCount('vapi_call_logs', '', true);
                $v2AttemptsCount = $this->getTableCount('call_attempts', '', false);
                $qualifiedV2 = $this->getTableCount('view_qualified_leads', '', false);
                $needsHumanV2 = $this->getTableCount('view_needs_human', '', false);

                return [
                    'scope' => $scope,
                    'today_date_dubai' => $nowDubai->format('Y-m-d'),
                    'today_metrics' => [
                        'total_calls_today' => $todayVapiCount,
                        'call_attempts_today' => $todayAttemptsCount,
                        'qualified_today' => $todayQual,
                        'drops_today' => $todayDrops,
                        'avg_duration_today_sec' => count($todayRows) > 0 ? round($todayDur / count($todayRows), 1) : 0,
                        'latest_vapi_call_at' => $latestVapiRes['data'][0]['created_at'] ?? null,
                        'latest_call_attempt_at' => $latestAttemptRes['data'][0]['initiated_at'] ?? null
                    ],
                    'sampled_recent_calls' => $totalCalls,
                    'total_vapi_call_logs' => $allVapiCount,
                    'total_call_attempts_v2' => $v2AttemptsCount,
                    'qualified_leads_v2' => $qualifiedV2,
                    'needs_human_callbacks_v2' => $needsHumanV2,
                    'average_duration_sec' => $totalCalls > 0 ? round($totalDur / $totalCalls, 1) : 0,
                    'sampled_engagement_rate_pct' => $totalCalls > 0 ? round(($qualifiedSample / $totalCalls) * 100, 1) : 0,
                    'sampled_drop_rate_pct' => $totalCalls > 0 ? round(($dropsSample / $totalCalls) * 100, 1) : 0,
                    'average_cost_per_call_usd' => $totalCalls > 0 ? round($totalCost / $totalCalls, 4) : 0
                ];

            case 'get_daily_audit_report':
                $available = $this->listAvailableAuditFiles();
                $rawDate = trim((string)($fnArgs['date'] ?? 'latest'));
                $category = strtolower(trim((string)($fnArgs['category'] ?? 'all')));
                if (!in_array($category, ['all', 'leads', 'drops', 'summary'], true)) {
                    $category = 'all';
                }

                if (strtolower($rawDate) === 'list') {
                    return [
                        'status' => 'audit_catalog',
                        'available_count' => count($available),
                        'available_audits' => $available
                    ];
                }

                $targetDate = null;
                $matchedAudit = null;
                $isRelativeTodayOrYesterday = in_array(strtolower($rawDate), ['today', 'yesterday'], true);
                if (in_array(strtolower($rawDate), ['', 'latest', 'today', 'yesterday'], true)) {
                    $tzDubai = new DateTimeZone('Asia/Dubai');
                    $nowDubai = new DateTimeImmutable('now', $tzDubai);
                    $wantedDate = strtolower($rawDate) === 'yesterday'
                        ? $nowDubai->modify('-1 day')->format('Y-m-d')
                        : $nowDubai->format('Y-m-d');

                    foreach ($available as $av) {
                        if ($av['date'] === $wantedDate) {
                            $matchedAudit = $av;
                            $targetDate = $wantedDate;
                            break;
                        }
                    }
                    if ($matchedAudit) {
                        $targetDate = $wantedDate;
                    } elseif ($isRelativeTodayOrYesterday) {
                        // Honest missing-date reporting: NEVER substitute a prior audit date as today's/yesterday's audit!
                        $targetDate = $wantedDate;
                    } elseif (!empty($available)) {
                        $matchedAudit = $available[0];
                        $targetDate = $matchedAudit['date'];
                    } else {
                        $targetDate = $wantedDate;
                    }
                } else {
                    $cleanDigits = preg_replace('/[^\d\-]/', '', $rawDate);
                    if (strlen($cleanDigits) === 8 && strpos($cleanDigits, '-') === false) {
                        $cleanDigits = substr($cleanDigits, 0, 4) . '-' . substr($cleanDigits, 4, 2) . '-' . substr($cleanDigits, 6, 2);
                    }
                    $targetDate = $cleanDigits;
                    foreach ($available as $av) {
                        if ($av['date'] === $targetDate) {
                            $matchedAudit = $av;
                            break;
                        }
                    }
                }

                // Query real call logs metrics for that exact date in Asia/Dubai (+04:00) with full pagination (no 1000-row cap)
                $dayMetrics = ['total_calls' => 0, 'connected_15s_plus' => 0, 'drops_count' => 0, 'leads_count' => 0, 'avg_duration_seconds' => 0];
                if ($targetDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $targetDate)) {
                    $tzDubai = new DateTimeZone('Asia/Dubai');
                    $fromDt = new DateTimeImmutable($targetDate . 'T00:00:00+04:00', $tzDubai);
                    $fromIso = $fromDt->format('c');
                    $toIso = $fromDt->modify('+1 day')->format('c');
                    $dateFilter = "created_at=gte." . rawurlencode($fromIso) . "&created_at=lt." . rawurlencode($toIso);
                    $exactTotal = $this->getTableCount('vapi_call_logs', $dateFilter, false);
                    $exactConnected15 = $this->getTableCount('vapi_call_logs', $dateFilter . '&duration_seconds=gte.15', false);

                    $dayRows = [];
                    $maxToFetch = min(5000, max(1000, (int)($exactTotal ?? 1000)));
                    for ($pgOffset = 0; $pgOffset < $maxToFetch; $pgOffset += 1000) {
                        $cUrl = "{$supabaseUrl}/vapi_call_logs?{$dateFilter}&select=duration_seconds,status,voice_call_status&limit=1000&offset={$pgOffset}";
                        $cRes = $this->makeCurl($cUrl, 'GET', $authHeaders);
                        $chunk = is_array($cRes['data'] ?? null) ? $cRes['data'] : [];
                        if (empty($chunk)) break;
                        $dayRows = array_merge($dayRows, $chunk);
                        if (count($chunk) < 1000) break;
                    }

                    $cnt = count($dayRows);
                    $conn = 0;
                    $dropsCount = 0;
                    $leadsCount = 0;
                    $durSum = 0;
                    foreach ($dayRows as $dr) {
                        $d = (int)($dr['duration_seconds'] ?? 0);
                        $s = strtolower((string)($dr['status'] ?? ''));
                        $v = strtolower((string)($dr['voice_call_status'] ?? ''));
                        $durSum += $d;
                        if ($d >= 15) $conn++;
                        if ($d < 15 || ($s !== 'customer-ended-call' && $s !== 'assistant-ended-call')) {
                            $dropsCount++;
                        }
                        if ($d >= 25 || strpos($v, 'interested') !== false || strpos($v, 'appointment') !== false) {
                            $leadsCount++;
                        }
                    }
                    $dayMetrics = [
                        'timezone' => 'Asia/Dubai (+04:00)',
                        'total_calls' => $exactTotal ?? $cnt,
                        'sampled_calls' => $cnt,
                        'connected_15s_plus' => $exactConnected15 ?? $conn,
                        'drops_count' => $dropsCount,
                        'leads_count' => $leadsCount,
                        'avg_duration_seconds' => $cnt > 0 ? round($durSum / $cnt, 1) : 0
                    ];
                }

                $resp = [
                    'date' => $targetDate,
                    'requested_date' => $rawDate,
                    'resolved_audit_date' => $targetDate,
                    'category' => $category,
                    'total_calls' => $dayMetrics['total_calls'],
                    'connected_15s_plus' => $dayMetrics['connected_15s_plus'],
                    'drops_count' => $dayMetrics['drops_count'],
                    'leads_count' => $dayMetrics['leads_count'],
                    'avg_duration_seconds' => $dayMetrics['avg_duration_seconds'],
                    'live_date_telemetry' => $dayMetrics,
                    'available_audits' => array_slice($available, 0, 10)
                ];
                if ($matchedAudit) {
                    $resp['pdf_url'] = $matchedAudit['pdf_url'];
                    $resp['pdf_filename'] = $matchedAudit['pdf_filename'];
                    $resp['status'] = 'verified_audit_available';
                    $resp['downloadable'] = true;
                } else {
                    $latestAv = $available[0] ?? null;
                    $resp['status'] = 'no_pdf_generated_for_date';
                    $resp['downloadable'] = false;
                    $resp['latest_available_audit'] = $latestAv;
                    $resp['latest_available_audit_date'] = $latestAv['date'] ?? null;
                    $resp['latest_available_pdf_url'] = $latestAv['pdf_url'] ?? null;
                    $resp['note'] = "No pre-rendered audit PDF exists for {$targetDate}. Latest available audit PDF is " . ($latestAv['date'] ?? 'none') . ($latestAv ? " ({$latestAv['pdf_filename']})" : '') . ".";
                }
                return $resp;

            case 'list_workflows':
                $telData = $this->fetchLiveN8nTelemetry();
                $wfs = $telData['workflows'] ?? [];
                $filter = $fnArgs['status'] ?? 'all';
                $filtered = [];
                foreach ($wfs as $w) {
                    if ($filter === 'active' && empty($w['active'])) continue;
                    if ($filter === 'error' && ($w['status'] ?? '') !== 'error' && ($w['errorToday'] ?? 0) === 0) continue;
                    $filtered[] = [
                        'id' => $w['id'],
                        'name' => $w['name'],
                        'active' => $w['active'],
                        'status' => $w['status'],
                        'folder' => $w['folder'] ?? 'General',
                        'executionsToday' => $w['executionsToday'] ?? 0,
                        'errorToday' => $w['errorToday'] ?? 0,
                        'lastExecutedAt' => $w['lastExecutedAt'] ?? null,
                        'n8nUrl' => $w['n8nUrl'] ?? null
                    ];
                }
                return [
                    'summary' => $telData['summary'] ?? [],
                    'total' => count($filtered),
                    'total_matching' => count($filtered),
                    'sample_returned' => min(20, count($filtered)),
                    'isStale' => !empty($telData['isStale']),
                    'workflows' => array_slice($filtered, 0, 20)
                ];

            case 'get_workflow_health':
                $telData = $this->fetchLiveN8nTelemetry();
                return [
                    'active_workflows' => $telData['summary']['activeWorkflows'] ?? 0,
                    'total_workflows' => $telData['summary']['totalWorkflows'] ?? 0,
                    'executions_today' => $telData['summary']['totalExecutionsToday'] ?? 0,
                    'errors_today' => $telData['summary']['totalErrorsToday'] ?? 0,
                    'avg_runtime_sec' => $telData['summary']['avgRuntimeSec'] ?? null,
                    'is_stale' => !empty($telData['isStale']),
                    'status' => !empty($telData['isStale']) ? 'cached_snapshot' : 'live_telemetry'
                ];

            case 'get_data_cleaning_metrics':
                return [
                    'owners_data_total' => $this->getTableCount('owners_data', '', true),
                    'verified_owners_v1_total' => $this->getTableCount('verified_owners_data_v1', '', true),
                    'canonical_owners_deduplicated' => $this->getTableCount('canonical_owners', '', true),
                    'master_leads_v2_total' => $this->getTableCount('master_leads_v2', '', true),
                    'phone_repair_backups_logged' => $this->getTableCount('asq_owner_phone_repair_backups_v1', '', false),
                    'crm_quality_reviews_flagged' => $this->getTableCount('asq_crm_quality_reviews', '', false),
                    'entity_review_queue' => $this->getTableCount('asq_review_queue', '', false),
                    'dnc_suppressed_leads' => $this->getTableCount('suppression_list', '', false),
                    'pipeline_engine' => 'Cell-Shift Healing + E.164 UAE Phone Normalizer (master_leads_v2)'
                ];

            case 'normalize_phone_number':
                $raw = trim((string)($fnArgs['raw_phone'] ?? ''));
                $digits = preg_replace('/[^\d]/', '', $raw);
                $normalized = '';
                $carrier = 'UAE Mobile';

                if (strpos($digits, '971') === 0) {
                    $normalized = '+' . $digits;
                } elseif (strpos($digits, '05') === 0) {
                    $normalized = '+971' . substr($digits, 1);
                } elseif (strpos($digits, '5') === 0 && strlen($digits) === 9) {
                    $normalized = '+971' . $digits;
                } else {
                    $normalized = '+' . $digits;
                }

                if (strpos($normalized, '+97150') === 0 || strpos($normalized, '+97154') === 0 || strpos($normalized, '+97156') === 0) {
                    $carrier = 'Etisalat';
                } elseif (strpos($normalized, '+97152') === 0 || strpos($normalized, '+97155') === 0 || strpos($normalized, '+97158') === 0) {
                    $carrier = 'du Telecom';
                }

                return [
                    'raw_input' => $raw,
                    'normalized' => $normalized,
                    'carrier' => $carrier,
                    'valid_e164' => strlen($normalized) >= 12,
                    'country' => 'United Arab Emirates (+971)'
                ];

            case 'query_data_catalog':
                $search = trim((string)($fnArgs['search'] ?? ''));
                $url = "{$supabaseUrl}/owners_data?select=vendor_source_file,master_area&vendor_source_file=not.is.null&limit=20";
                if ($search !== '') {
                    $sq = rawurlencode($this->sanitizePostgrestToken($search));
                    if ($sq !== '') $url .= "&or=(vendor_source_file.ilike.*{$sq}*,master_area.ilike.*{$sq}*)";
                }
                $res = $this->makeCurl($url, 'GET', $authHeaders);
                $rows = is_array($res['data']) ? $res['data'] : [];
                $filesSeen = array_values(array_unique(array_filter(array_column($rows, 'vendor_source_file'))));

                $mlSources = $this->makeCurl("{$supabaseUrl}/master_leads_v2?select=lead_source,property_location&lead_source=not.is.null&limit=20", 'GET', $authHeaders);
                $v2Sources = array_values(array_unique(array_filter(array_column(is_array($mlSources['data']) ? $mlSources['data'] : [], 'lead_source'))));

                return [
                    'search_term' => $search ?: 'all',
                    'owners_data_total_records' => $this->getTableCount('owners_data', '', true),
                    'matched_vendor_source_files' => array_slice($filesSeen, 0, 15),
                    'master_leads_v2_sources' => array_slice($v2Sources, 0, 10)
                ];

            case 'navigate_dashboard':
                $tab = $fnArgs['tab'] ?? 'overview';
                $uiDirectives[] = [
                    'action' => 'NAVIGATE',
                    'tab' => $tab,
                    'filters' => $fnArgs['filters'] ?? []
                ];
                return ['status' => 'ui_directive_queued', 'target_tab' => $tab];

            default:
                throw new \Exception("Unsupported tool handler: {$fnName}");
        }
    }
}