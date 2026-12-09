<?php

namespace App\Console\Commands\Concerns;

use Illuminate\Support\Facades\DB;

trait ModelSchemaHelper
{
    protected function priorityModels(): array
    {
        return [
            \App\Models\Borrower::class,
            \App\Models\Savings::class,
            \App\Models\Loan::class,
            \App\Models\LoanApplication::class,
            \App\Models\Repayment::class,
            \App\Models\SavingsTransaction::class,
            \App\Models\SavingsProduct::class,
            \App\Models\Company::class,
            \App\Models\Branch::class,
            \App\Models\AccountGlMapping::class,
            \App\Models\ActionGlMapping::class,
            \App\Models\ChartOfAccount::class,
            \App\Models\Journal::class,
            \App\Models\LedgerTransaction::class,
            \App\Models\BillProvider::class,
            \App\Models\Staff::class,
            \App\Models\LoanOfficer::class,
            \App\Models\InterBankTransfer::class,
            \App\Models\BotConversation::class,
            \App\Models\NameEnquiry::class,
        ];
    }

    /**
     * Returns all columns for a table as ['Field', 'Type', ...] arrays.
     */
    protected function columnsForTable(string $table): array
    {
        return DB::select("SHOW FULL COLUMNS FROM `{$table}`");
    }

    /**
     * Map a DB column type + name to the appropriate Eloquent cast string.
     * Returns null when no cast is needed (varchar/text → PHP string by default).
     * Returns the existing cast string when the column already has a custom class cast
     * (e.g. SafeEncrypted) — signals "keep as-is, do not overwrite".
     */
    protected function castForColumn(string $dbType, string $colName, array $existingCasts): ?string
    {
        // Framework columns — never touch
        if (in_array($colName, ['id', 'deleted_at'], true)) {
            return null;
        }

        // Preserve existing class-based casts (SafeEncrypted, etc.)
        if (isset($existingCasts[$colName])) {
            $existing = $existingCasts[$colName];
            if (str_contains($existing, '\\')) {
                return $existing; // "SKIPPED-ENCRYPTED" signal
            }
        }

        // All *_at columns → datetime
        if (str_ends_with($colName, '_at')) {
            return 'datetime';
        }

        $type = strtolower(trim($dbType));

        // All *_id columns → integer, but only when the DB type is actually numeric.
        // Columns like status_id (varchar holding "successful") or stripe_customer_id
        // ("cus_xxx") end in _id but are not FK columns — skip them.
        if (str_ends_with($colName, '_id') && preg_match('/^(tiny|small|medium|big)?int(\(\d+\))?(\s+unsigned)?$/', $type)) {
            return 'integer';
        }

        // tinyint(1) → boolean (MySQL stores booleans as tinyint(1))
        if ($type === 'tinyint(1)' || $type === 'boolean') {
            return 'boolean';
        }

        // Integer family (tinyint/smallint/mediumint/int/bigint, with optional unsigned/display-width)
        if (preg_match('/^(tiny|small|medium|big)?int(\(\d+\))?(\s+unsigned)?$/', $type)) {
            return 'integer';
        }

        // Decimal: extract scale from decimal(precision, scale)
        if (preg_match('/^decimal\(\d+,(\d+)\)/', $type, $m)) {
            return "decimal:{$m[1]}";
        }
        if ($type === 'decimal') {
            return 'decimal:2';
        }

        // Float / double
        if (preg_match('/^(float|double|real)/', $type)) {
            return 'float';
        }

        // Date only
        if ($type === 'date') {
            return 'date';
        }

        // Datetime / timestamp
        if (preg_match('/^(datetime|timestamp)/', $type)) {
            return 'datetime';
        }

        // JSON → array
        if (in_array($type, ['json', 'jsonb'], true)) {
            return 'array';
        }

        // varchar, char, text, mediumtext, longtext, enum → no cast needed
        return null;
    }

    /**
     * Use bracket-depth scanning to extract the $casts block from a PHP source file.
     * Returns ['start' => int, 'end' => int, 'body' => string] or null.
     */
    protected function findCastsBlock(string $content): ?array
    {
        if (!preg_match('/protected\s+\$casts\s*=\s*\[/', $content, $m, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $declStart = $m[0][1];
        $bracePos  = strpos($content, '[', $declStart);
        $depth     = 0;
        $pos       = $bracePos;
        $len       = strlen($content);

        while ($pos < $len) {
            if ($content[$pos] === '[') {
                $depth++;
            } elseif ($content[$pos] === ']') {
                $depth--;
                if ($depth === 0) {
                    // Advance past optional whitespace and the semicolon
                    $end = $pos + 1;
                    while ($end < $len && in_array($content[$end], [' ', "\t", "\r", "\n"])) {
                        $end++;
                    }
                    if ($end < $len && $content[$end] === ';') {
                        $end++;
                    }
                    return [
                        'start' => $declStart,
                        'end'   => $end,
                        'body'  => substr($content, $bracePos + 1, $pos - $bracePos - 1),
                    ];
                }
            }
            $pos++;
        }

        return null;
    }

    /**
     * Parse the cast keys already declared inside a $casts body string.
     * Returns an array of column-name strings.
     */
    protected function parseDeclaredKeys(string $body): array
    {
        preg_match_all("/'([^']+)'\s*=>/", $body, $m);
        return $m[1] ?? [];
    }

    /**
     * Build a formatted $casts property block from a map of col => cast.
     * Groups by cast family: integers → booleans → decimals → dates → other.
     */
    protected function buildCastsBlock(array $casts, string $indent = '    '): string
    {
        $groups = [
            'integer' => [],
            'boolean' => [],
            'decimal' => [],
            'date'    => [],
            'other'   => [],
        ];

        foreach ($casts as $col => $cast) {
            if ($cast === 'integer') {
                $groups['integer'][$col] = $cast;
            } elseif ($cast === 'boolean') {
                $groups['boolean'][$col] = $cast;
            } elseif (str_starts_with($cast, 'decimal')) {
                $groups['decimal'][$col] = $cast;
            } elseif (in_array($cast, ['date', 'datetime'], true)) {
                $groups['date'][$col] = $cast;
            } else {
                $groups['other'][$col] = $cast;
            }
        }

        $lines   = [];
        $section = function (array $items, string $label) use (&$lines, $indent) {
            if (empty($items)) {
                return;
            }
            $lines[] = '';
            $lines[] = "{$indent}    // {$label}";
            $maxLen  = max(array_map('strlen', array_keys($items)));
            foreach ($items as $col => $cast) {
                $pad     = str_repeat(' ', $maxLen - strlen($col));
                $lines[] = "{$indent}    '{$col}'{$pad} => '{$cast}',";
            }
        };

        $section($groups['integer'], 'Integers');
        $section($groups['boolean'], 'Booleans');
        $section($groups['decimal'], 'Decimals / Money');
        $section($groups['date'],    'Dates');
        $section($groups['other'],   'Other');

        $body = implode("\n", $lines);

        return "{$indent}protected \$casts = [{$body}\n{$indent}];";
    }
}
