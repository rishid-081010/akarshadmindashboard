<?php
// ai_agent/PlanValidator.php
// Validates Structured Execution Plans (DAG integrity, parameter schemas, cyclic dependencies, and bounds)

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

asq_register_ai_autoloader(__DIR__);
asq_ensure_ai_class('ToolRegistry', __DIR__ . '/ToolRegistry.php');

class PlanValidator {
    public const MAX_TASKS = 6;

    public static function validate(array $plan): array {
        if (!isset($plan['tasks']) || !is_array($plan['tasks'])) {
            return ['valid' => false, 'error' => "Plan missing 'tasks' array."];
        }

        $tasks = $plan['tasks'];
        $taskCount = count($tasks);

        if ($taskCount === 0) {
            return ['valid' => false, 'error' => "Plan contains no tasks to execute."];
        }

        if ($taskCount > self::MAX_TASKS) {
            return ['valid' => false, 'error' => "Plan exceeds maximum allowed tasks (" . self::MAX_TASKS . ")."];
        }

        $seenIds = [];
        $registry = ToolRegistry::getRegistry();

        // 1. First pass: Normalize tasks, check task IDs and tool registration
        foreach ($tasks as $index => &$task) {
            $taskId = $task['id'] ?? null;
            if (empty($taskId) || !is_string($taskId)) {
                return ['valid' => false, 'error' => "Task at index {$index} missing unique string 'id'."];
            }
            if (isset($seenIds[$taskId])) {
                return ['valid' => false, 'error' => "Duplicate task ID '{$taskId}' detected."];
            }
            $seenIds[$taskId] = true;

            // Normalize dependency aliases
            if (!isset($task['depends_on']) && isset($task['dependencies'])) {
                $task['depends_on'] = (array)$task['dependencies'];
            }
            if (!isset($task['depends_on']) && isset($task['depends'])) {
                $task['depends_on'] = (array)$task['depends'];
            }
            if (!isset($task['depends_on']) || !is_array($task['depends_on'])) {
                $task['depends_on'] = [];
            }

            // Normalize inputs aliases
            if (!isset($task['inputs']) && isset($task['parameters'])) {
                $task['inputs'] = (array)$task['parameters'];
            }
            if (!isset($task['inputs']) && isset($task['args'])) {
                $task['inputs'] = (array)$task['args'];
            }
            if (!isset($task['inputs']) || !is_array($task['inputs'])) {
                $task['inputs'] = [];
            }

            $toolName = $task['tool'] ?? null;
            if (empty($toolName) || !isset($registry[$toolName])) {
                return ['valid' => false, 'error' => "Task '{$taskId}' requests unregistered tool '{$toolName}'."];
            }

            // Autofill common non-critical inputs
            if ($toolName === 'navigate_dashboard' && empty($task['inputs']['tab'])) {
                $task['inputs']['tab'] = 'overview';
            }
            if ($toolName === 'push_to_bitrix_crm' && empty($task['inputs']['lead_id'])) {
                if (isset($task['instruction']) && preg_match('/(LEAD-\d+|OWN-\d+|\b\d{6,8}\b)/i', $task['instruction'], $m)) {
                    $task['inputs']['lead_id'] = $m[1];
                }
            }

            // Validate required inputs if specified
            $toolDef = $registry[$toolName];
            $inputs = &$task['inputs'];

            $required = $toolDef['parameters']['required'] ?? [];
            foreach ($required as $reqField) {
                if (!array_key_exists($reqField, $inputs) || $inputs[$reqField] === null || $inputs[$reqField] === '') {
                    return ['valid' => false, 'error' => "Task '{$taskId}' ({$toolName}) missing required input '{$reqField}'."];
                }
            }

            // Check that any $ref in inputs is in depends_on and reject unresolved JS template strings recursively
            $deps = $task['depends_on'];
            $templateError = null;
            array_walk_recursive($inputs, static function ($leaf, $leafKey) use (&$templateError, $taskId): void {
                if ($templateError === null && is_string($leaf) && preg_match('/\$\{task_[^}]+\}/', $leaf)) {
                    $templateError = "Task '{$taskId}' parameter '{$leafKey}' uses invalid '\${...}' interpolation; must use {\"\$ref\":...} object.";
                }
            });
            if ($templateError !== null) {
                return ['valid' => false, 'error' => $templateError];
            }

            $checkNestedRefs = static function ($node, string $path) use (&$checkNestedRefs, $deps, $taskId): ?string {
                if (!is_array($node)) {
                    return null;
                }
                if (isset($node['$ref'])) {
                    $refId = $node['$ref'];
                    if (!in_array($refId, $deps, true)) {
                        return "Task '{$taskId}' references '{$refId}' in parameter '{$path}' but does not list it in 'depends_on'.";
                    }
                }
                foreach ($node as $k => $v) {
                    if (is_array($v)) {
                        $childPath = $path === '' ? (string)$k : "{$path}.{$k}";
                        $err = $checkNestedRefs($v, $childPath);
                        if ($err !== null) {
                            return $err;
                        }
                    }
                }
                return null;
            };
            $refErr = $checkNestedRefs($inputs, '');
            if ($refErr !== null) {
                return ['valid' => false, 'error' => $refErr];
            }
        }
        unset($task);

        // 2. Second pass: Validate dependencies and cycle detection (DAG)
        $adjList = [];
        $inDegree = [];
        foreach ($seenIds as $id => $_) {
            $adjList[$id] = [];
            $inDegree[$id] = 0;
        }

        foreach ($tasks as $task) {
            $taskId = $task['id'];
            $deps = $task['depends_on'] ?? [];
            if (!is_array($deps)) {
                return ['valid' => false, 'error' => "Task '{$taskId}' depends_on must be an array."];
            }

            foreach ($deps as $depId) {
                if (!isset($seenIds[$depId])) {
                    return ['valid' => false, 'error' => "Task '{$taskId}' depends on non-existent task '{$depId}'."];
                }
                if ($depId === $taskId) {
                    return ['valid' => false, 'error' => "Task '{$taskId}' cannot depend on itself."];
                }
                $adjList[$depId][] = $taskId;
                $inDegree[$taskId]++;
            }
        }

        // Topological sort check (Kahn's algorithm)
        $queue = [];
        foreach ($seenIds as $id => $_) {
            if ($inDegree[$id] === 0) {
                $queue[] = $id;
            }
        }

        $visitedCount = 0;
        while (!empty($queue)) {
            $curr = array_shift($queue);
            $visitedCount++;
            foreach ($adjList[$curr] as $neighbor) {
                $inDegree[$neighbor]--;
                if ($inDegree[$neighbor] === 0) {
                    $queue[] = $neighbor;
                }
            }
        }

        if ($visitedCount !== count($seenIds)) {
            return ['valid' => false, 'error' => "Cyclic dependency detected in execution plan."];
        }

        return ['valid' => true, 'tasks' => $tasks];
    }
}
