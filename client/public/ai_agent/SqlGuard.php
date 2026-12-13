<?php
// ai_agent/SqlGuard.php
// Deterministic SQL AST / Policy Validator for Tier 2 Read-Only Analytics SQL

class SqlGuard {
    private const BLOCKED_OBJECTS = [
        'users', 'dashboard_users', 'password_resets', 'roles',
        'pg_catalog', 'information_schema', 'pg_roles', 'pg_stat_activity',
        'pg_shadow', 'pg_authid', 'auth'
    ];

    private const BLOCKED_COLUMNS = [
        'password', 'password_hash', 'reset_token', 'lease_token',
        'auth_token', 'api_key', 'secret', 'token'
    ];

    private const FORBIDDEN_KEYWORDS = [
        'insert', 'update', 'delete', 'drop', 'alter', 'create', 'truncate',
        'grant', 'revoke', 'copy', 'execute', 'call', 'do', 'vacuum',
        'analyze', 'set', 'reset', 'lock', 'merge', 'pg_sleep', 'dblink',
        'lo_import', 'lo_export', 'into'
    ];

    private const HEAVY_TABLES = [
        'owners_data',
        'verified_owners_data_v1',
        'canonical_owners',
        'verified_canonical_owners_v1',
        'dubai_sales',
        'dubai_rentals'
    ];

    public static function validate(string $rawSql, string $userRole = 'admin'): array {
        $sql = trim($rawSql);
        // Strip markdown fences if an LLM accidentally included ```sql ... ```
        $sql = preg_replace('/^```(?:sql|postgresql|postgres)?\s*/i', '', $sql);
        $sql = preg_replace('/\s*```$/', '', trim((string)$sql));
        // Strip trailing semicolon(s)
        $sql = preg_replace('/;+\s*$/', '', trim((string)$sql));

        if ($sql === '') {
            return ['valid' => false, 'error' => 'SQL query is empty.'];
        }

        // Reject comments and stacked statements
        if (preg_match('/(--|\/\*|\*\/|;)/', $sql)) {
            return ['valid' => false, 'error' => 'SQL comments and multi-statement semicolons are prohibited.'];
        }

        // Must begin with SELECT or WITH
        if (!preg_match('/^\s*(select|with)\b/i', $sql)) {
            return ['valid' => false, 'error' => 'Only single SELECT or WITH CTE read queries are allowed.'];
        }

        // Strip single-quoted string literals before keyword/table checks so text values like 'reset' don't false-positive
        $sqlNoStrings = preg_replace("/'(?:''|[^'])*'/", "''", $sql);

        foreach (self::FORBIDDEN_KEYWORDS as $kw) {
            if ($kw === 'into') {
                if (preg_match('/\bselect\b[\s\S]*\binto\b/i', $sqlNoStrings)) {
                    return ['valid' => false, 'error' => "Blocked non-read-only clause: SELECT INTO."];
                }
                continue;
            }
            if (preg_match('/\b' . preg_quote($kw, '/') . '\b/i', $sqlNoStrings)) {
                return ['valid' => false, 'error' => "Blocked SQL keyword: {$kw}."];
            }
        }

        foreach (self::BLOCKED_OBJECTS as $obj) {
            if (preg_match('/\b' . preg_quote($obj, '/') . '\b/i', $sqlNoStrings)) {
                return ['valid' => false, 'error' => "Access to blocked table or schema '{$obj}' is prohibited for role '{$userRole}'."];
            }
        }

        foreach (self::BLOCKED_COLUMNS as $col) {
            if (preg_match('/\b' . preg_quote($col, '/') . '\b/i', $sqlNoStrings)) {
                return ['valid' => false, 'error' => "Access to sensitive column '{$col}' is prohibited."];
            }
        }

        // Heavy 3M+ row table scan protection: require indexed WHERE clause or non-aggregate LIMIT <= 100
        foreach (self::HEAVY_TABLES as $ht) {
            if (preg_match('/\b' . preg_quote($ht, '/') . '\b/i', $sqlNoStrings)) {
                $hasWhere = preg_match('/\bwhere\b/i', $sqlNoStrings) === 1;
                $hasSmallLimit = preg_match('/\blimit\s+(\d+)\b/i', $sqlNoStrings, $lm) && (int)$lm[1] <= 100;
                $isAggregate = preg_match('/\b(count|sum|avg|min|max)\s*\(/i', $sqlNoStrings) === 1;
                if (!$hasWhere && ($isAggregate || !$hasSmallLimit)) {
                    return [
                        'valid' => false,
                        'error' => "Table '{$ht}' is massive (785k-3.04M rows). Add a selective WHERE predicate on an indexed column to prevent timeout."
                    ];
                }
                if ($ht === 'owners_data' && $isAggregate && preg_match('/\bwhere\s+master_area\b/i', $sqlNoStrings) && !preg_match('/\b(building_name|full_name|phone_normalized|assigned_agent|bitrix_id|owner_id|lead_id|vendor_source_file)\b/i', $sqlNoStrings)) {
                    return [
                        'valid' => false,
                        'error' => "owners_data (3.04M rows) has NO index on master_area, so COUNT/SUM by master_area times out. Query canonical_owners (WHERE primary_area ILIKE ...) or canonical_buildings (WHERE master_area ILIKE ...) instead."
                    ];
                }
            }
        }

        // Enforce outer LIMIT <= 100
        if (!preg_match('/\blimit\s+\d+\s*$/i', $sql)) {
            $sql .= ' LIMIT 100';
        } else {
            $sql = preg_replace_callback('/\blimit\s+(\d+)\s*$/i', static function ($m) {
                $capped = max(1, min((int)$m[1], 100));
                return "LIMIT {$capped}";
            }, $sql);
        }

        return [
            'valid' => true,
            'sql' => $sql,
            'error' => null
        ];
    }
}
