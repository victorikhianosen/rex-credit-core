<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\ModelSchemaHelper;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class ModelCastAuditCommand extends Command
{
    use ModelSchemaHelper;

    protected $signature   = 'model:audit-casts {--output=storage/model-cast-audit.md}';
    protected $description = 'Audit $casts on priority models against actual DB column types and write a report.';

    public function handle(): int
    {
        $outputPath = base_path($this->option('output'));

        $totalFields   = 0;
        $totalOk       = 0;
        $totalMissing  = 0;
        $totalWrong    = 0;
        $totalSkipped  = 0;
        $sections      = [];

        foreach ($this->priorityModels() as $class) {
            $shortName = class_basename($class);
            $this->line("  Scanning {$shortName}...");

            try {
                /** @var \Illuminate\Database\Eloquent\Model $model */
                $model         = new $class();
                $table         = $model->getTable();
                $existingCasts = $model->getCasts();
            } catch (\Throwable $e) {
                $this->warn("  ⚠ Could not instantiate {$shortName}: {$e->getMessage()}");
                continue;
            }

            if (!Schema::hasTable($table)) {
                $this->warn("  ⚠ Table `{$table}` not found — skipping.");
                continue;
            }

            $columns = $this->columnsForTable($table);
            $rows    = [];

            foreach ($columns as $col) {
                $colName = $col->Field;
                $dbType  = $col->Type;

                $expected = $this->castForColumn($dbType, $colName, $existingCasts);
                $current  = $existingCasts[$colName] ?? null;

                // Determine status
                if (in_array($colName, ['id', 'deleted_at'], true)) {
                    // framework columns — omit from report
                    continue;
                }

                $totalFields++;

                if ($expected !== null && isset($existingCasts[$colName]) && str_contains($existingCasts[$colName], '\\')) {
                    $status      = 'SKIPPED-ENCRYPTED';
                    $totalSkipped++;
                } elseif ($expected === null && $current === null) {
                    // String field, no cast needed, none set — OK
                    continue; // omit boring string rows for a cleaner report
                } elseif ($expected === null && $current !== null) {
                    // Has a cast but doesn't need one — probably intentional
                    $status = 'OK';
                    $totalOk++;
                } elseif ($expected !== null && $current === null) {
                    $status      = '**MISSING**';
                    $totalMissing++;
                } elseif ($expected !== null && $current !== null && $current === $expected) {
                    $status = 'OK';
                    $totalOk++;
                } elseif ($expected !== null && $current !== null && $current !== $expected) {
                    // Has a cast but it's different from expected
                    if (str_contains($current, '\\')) {
                        $status      = 'SKIPPED-ENCRYPTED';
                        $totalSkipped++;
                    } else {
                        $status      = '⚠ WRONG';
                        $totalWrong++;
                    }
                } else {
                    $status = 'OK';
                    $totalOk++;
                }

                $rows[] = [
                    'col'      => $colName,
                    'dbType'   => $dbType,
                    'expected' => $expected ?? '(string)',
                    'current'  => $current  ?? '—',
                    'status'   => $status,
                ];
            }

            if (empty($rows)) {
                continue;
            }

            // Build markdown table
            $md  = "## {$shortName} (`{$table}`)\n\n";
            $md .= "| Column | DB Type | Expected Cast | Current Cast | Status |\n";
            $md .= "|---|---|---|---|---|\n";
            foreach ($rows as $r) {
                $md .= "| `{$r['col']}` | `{$r['dbType']}` | `{$r['expected']}` | `{$r['current']}` | {$r['status']} |\n";
            }

            $sections[] = $md;
        }

        $date    = now()->format('Y-m-d');
        $summary = <<<MD
        # Model Cast Audit — {$date}

        ## Summary

        | Metric | Count |
        |---|---|
        | Models scanned | {$this->countModels()} |
        | Fields audited | {$totalFields} |
        | Already correct | {$totalOk} |
        | **Missing casts** | **{$totalMissing}** |
        | Wrong casts | {$totalWrong} |
        | Encrypted — skipped | {$totalSkipped} |

        > Run `php artisan model:patch-casts --dry-run` to preview fixes,
        > then `php artisan model:patch-casts` to apply.

        ---

        MD;

        // Remove leading spaces from heredoc indentation
        $summary = preg_replace('/^        /m', '', $summary);

        $report = $summary . implode("\n---\n\n", $sections);

        file_put_contents($outputPath, $report);

        $this->newLine();
        $this->info("Report written to: {$outputPath}");
        $this->table(
            ['Metric', 'Count'],
            [
                ['Fields audited',    $totalFields],
                ['Already correct',   $totalOk],
                ['Missing casts',     $totalMissing],
                ['Wrong casts',       $totalWrong],
                ['Encrypted skipped', $totalSkipped],
            ]
        );

        return self::SUCCESS;
    }

    private function countModels(): int
    {
        return count($this->priorityModels());
    }
}
