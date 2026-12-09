<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\ModelSchemaHelper;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use ReflectionClass;

class ModelCastPatchCommand extends Command
{
    use ModelSchemaHelper;

    protected $signature   = 'model:patch-casts {--dry-run : Preview changes without writing files}';
    protected $description = 'Add missing $casts entries to priority models based on DB column types.';

    private int $modelsTouched = 0;
    private int $fieldsAdded   = 0;
    private int $modelsClean   = 0;

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if ($dryRun) {
            $this->warn('DRY-RUN mode — no files will be written.');
        }

        $this->newLine();

        foreach ($this->priorityModels() as $class) {
            $this->procesModel($class, $dryRun);
        }

        $this->newLine();
        $this->info('Done.');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Models patched',       $this->modelsTouched],
                ['Models already clean', $this->modelsClean],
                ['Fields added',         $this->fieldsAdded],
            ]
        );

        if ($dryRun && ($this->modelsTouched > 0 || $this->fieldsAdded > 0)) {
            $this->newLine();
            $this->line('Run without --dry-run to apply the changes.');
        }

        return self::SUCCESS;
    }

    // ── Per-model ─────────────────────────────────────────────────────────────

    private function procesModel(string $class, bool $dryRun): void
    {
        $shortName = class_basename($class);

        try {
            $model         = new $class();
            $table         = $model->getTable();
            $existingCasts = $model->getCasts();
        } catch (\Throwable $e) {
            $this->warn("  ⚠ {$shortName}: cannot instantiate — {$e->getMessage()}");
            return;
        }

        if (!Schema::hasTable($table)) {
            $this->warn("  ⚠ {$shortName}: table `{$table}` not found — skipping.");
            return;
        }

        $columns = $this->columnsForTable($table);

        // Determine which new casts to add
        $toAdd = [];
        foreach ($columns as $col) {
            $colName  = $col->Field;
            $expected = $this->castForColumn($col->Type, $colName, $existingCasts);

            if ($expected === null) {
                continue; // string/text — no cast needed
            }

            // Skip if already has a class-based (encrypted) cast
            if (isset($existingCasts[$colName]) && str_contains($existingCasts[$colName], '\\')) {
                continue;
            }

            // Skip if already has the correct cast
            if (isset($existingCasts[$colName]) && $existingCasts[$colName] === $expected) {
                continue;
            }

            // Only ADD missing — never overwrite an intentional non-string cast
            if (isset($existingCasts[$colName])) {
                continue;
            }

            $toAdd[$colName] = $expected;
        }

        if (empty($toAdd)) {
            $this->line("  ✓ {$shortName} — already clean");
            $this->modelsClean++;
            return;
        }

        $this->comment("  → {$shortName}: adding " . count($toAdd) . ' cast(s)');
        foreach ($toAdd as $col => $cast) {
            $this->line("      '{$col}' => '{$cast}'");
        }

        if (!$dryRun) {
            $this->patchFile($class, $existingCasts, $toAdd);
        }

        $this->modelsTouched++;
        $this->fieldsAdded += count($toAdd);
    }

    // ── File patching ─────────────────────────────────────────────────────────

    private function patchFile(string $class, array $existingCasts, array $toAdd): void
    {
        $rf      = new ReflectionClass($class);
        $file    = $rf->getFileName();
        $content = file_get_contents($file);

        $block = $this->findCastsBlock($content);

        if ($block !== null) {
            $newContent = $this->mergeIntoCastsBlock($content, $block, $existingCasts, $toAdd);
        } else {
            $newContent = $this->insertNewCastsBlock($content, $existingCasts, $toAdd);
        }

        file_put_contents($file, $newContent);
    }

    /**
     * Add new entries to an EXISTING $casts block without touching existing entries.
     */
    private function mergeIntoCastsBlock(
        string $content,
        array  $block,
        array  $existingCasts,
        array  $toAdd,
    ): string {
        $body = $block['body'];

        // Determine indent used inside the block (sniff from existing entry lines)
        $entryIndent = $this->sniffEntryIndent($body) ?? '        ';

        // Group new entries by cast family
        $grouped = $this->groupByCastFamily($toAdd);

        $additions = '';
        $labels = [
            'integer' => 'Integers',
            'boolean' => 'Booleans',
            'decimal' => 'Decimals / Money',
            'date'    => 'Dates',
            'other'   => 'Other',
        ];

        foreach ($grouped as $family => $items) {
            if (empty($items)) {
                continue;
            }
            $maxLen = max(array_map('strlen', array_keys($items)));
            $additions .= "\n{$entryIndent}// {$labels[$family]}";
            foreach ($items as $col => $cast) {
                $pad        = str_repeat(' ', $maxLen - strlen($col));
                $additions .= "\n{$entryIndent}'{$col}'{$pad} => '{$cast}',";
            }
        }

        // Insert additions just before the closing bracket of the block
        $oldFull = substr($content, $block['start'], $block['end'] - $block['start']);

        // Find last non-whitespace position inside the body before the closing ]
        // We inject before the final whitespace + ]
        $closingPattern = '/(\n[ \t]*\];)$/';
        if (preg_match($closingPattern, $oldFull, $m, PREG_OFFSET_CAPTURE)) {
            $insertAt     = $m[0][1];
            $beforeInsert = substr($oldFull, 0, $insertAt);
            // Ensure the last existing entry has a trailing comma before we inject
            if (!preg_match('/,\s*$/', $beforeInsert)) {
                $beforeInsert .= ',';
            }
            $newFull = $beforeInsert . $additions . substr($oldFull, $insertAt);
        } else {
            // Fallback: append before the last ]
            $newFull = rtrim($oldFull, " \t\n\r;]") . $additions . "\n" . $this->sniffClassIndent($content) . '];';
        }

        return substr($content, 0, $block['start'])
             . $newFull
             . substr($content, $block['end']);
    }

    /**
     * Insert a brand-new $casts block when the model has none.
     * Tries to place it after $fillable or $guarded; falls back to before the first method.
     */
    private function insertNewCastsBlock(string $content, array $existingCasts, array $toAdd): string
    {
        $classIndent = $this->sniffClassIndent($content);

        // Build the new block
        $all      = array_merge($existingCasts, $toAdd);
        // Remove class-based casts from the simple block (they'll stay as-is — but here there are none)
        $simple   = array_filter($all, fn ($v) => !str_contains($v, '\\'));
        $newBlock = $this->buildCastsBlock($simple, $classIndent);
        $insertion = "\n{$newBlock}\n";

        // Try to insert after $fillable = [...]; or $guarded = [...];
        foreach (['$fillable', '$guarded'] as $prop) {
            $pattern = '/(' . preg_quote($prop) . '\s*=\s*\[.*?\];)/s';
            if (preg_match($pattern, $content, $m, PREG_OFFSET_CAPTURE)) {
                $pos = $m[0][1] + strlen($m[0][0]);
                return substr($content, 0, $pos) . $insertion . substr($content, $pos);
            }
        }

        // Fallback: insert before the first public/protected/private function
        if (preg_match('/([ \t]+(public|protected|private)\s+function\s)/', $content, $m, PREG_OFFSET_CAPTURE)) {
            $pos = $m[0][1];
            return substr($content, 0, $pos) . $insertion . "\n" . substr($content, $pos);
        }

        // Last resort: append before closing brace
        $pos = strrpos($content, '}');
        return substr($content, 0, $pos) . $insertion . "\n" . substr($content, $pos);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function sniffEntryIndent(string $body): ?string
    {
        if (preg_match("/^(\n([ \t]+)')[^']/m", $body, $m)) {
            return $m[2];
        }
        return null;
    }

    private function sniffClassIndent(string $content): string
    {
        // Find the indent before an existing property declaration
        if (preg_match('/^([ \t]+)protected\s+\$/m', $content, $m)) {
            return $m[1];
        }
        return '    ';
    }

    private function groupByCastFamily(array $casts): array
    {
        $groups = ['integer' => [], 'boolean' => [], 'decimal' => [], 'date' => [], 'other' => []];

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

        return $groups;
    }
}
