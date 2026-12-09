<?php

namespace App\Jobs;

use App\Jobs\Concerns\NotifiesUserOnCompletion;
use App\Jobs\ProcessMifosMigrationJob as Chunk;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Runs once every ProcessMifosMigrationJob chunk of a run has finished
 * (dispatched from the batch's finally callback, so it also runs when chunks
 * failed). Merges the per-chunk results into mifos_migration/{runId}/report.csv,
 * reports any chunk that died without writing a result, and sends the single
 * completion notification with a link to the report.
 */
class FinalizeMifosMigrationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, NotifiesUserOnCompletion;

    public int $tries = 1;
    public int $timeout = 300;

    protected string $notifyType = 'mifos_migration';

    private const SKIP_OUTCOMES = [
        Chunk::SKIPPED_NOT_ACTIVE,
        Chunk::SKIPPED_DUPLICATE,
        Chunk::SKIPPED_EXISTS,
        Chunk::SKIPPED_EMAIL_MATCH,
        Chunk::SKIPPED_MISMATCH,
        Chunk::SKIPPED_NEGATIVE,
        Chunk::SKIPPED_CHECK_FAILED,
    ];

    public function __construct(protected string $runId, protected int $userId)
    {
        $this->onQueue(config('queue.migration_queue'));
    }

    public function handle(): void
    {
        $disk = Storage::disk('local');
        $dir = Chunk::storageDir($this->runId);
        $meta = json_decode((string) $disk->get("{$dir}/meta.json"), true) ?: [];

        $lines = [];
        foreach ($meta['chunks'] ?? [] as $index => [$firstRow, $lastRow]) {
            $chunkFile = "{$dir}/chunk_{$index}.json";
            $chunk = $disk->exists($chunkFile) ? json_decode((string) $disk->get($chunkFile), true) : null;

            if (!$chunk) {
                $lines[] = $this->chunkLine($firstRow, $lastRow, 'Chunk job failed before writing a result (see failed_jobs / log) — these rows were not processed; re-upload to retry them');
                continue;
            }

            if (!empty($chunk['chunk_error'])) {
                $lines[] = $this->chunkLine($firstRow, $lastRow, $chunk['chunk_error']);
            }

            array_push($lines, ...$chunk['lines']);
        }

        usort($lines, fn ($a, $b) => $a['row'] <=> $b['row']);

        $counts = array_count_values(array_column($lines, 'outcome'));
        $postedKobo = 0;
        foreach ($lines as $line) {
            if ($line['outcome'] === Chunk::CREATED_POSTED) {
                $postedKobo += (int) round(((float) $line['amount_posted']) * 100);
            }
        }

        $this->writeReport("{$dir}/report.csv", $lines);
        foreach (array_keys($meta['chunks'] ?? []) as $index) {
            $disk->delete("{$dir}/chunk_{$index}.json");
        }

        $n = fn (string $outcome) => $counts[$outcome] ?? 0;
        $created = $n(Chunk::CREATED_POSTED) + $n(Chunk::CREATED_ZERO);
        $skipped = array_sum(array_map($n, self::SKIP_OUTCOMES));
        $errors = $n(Chunk::ERROR) + $n(Chunk::ROLLED_BACK);

        $message = "Mifos migration completed. Created: {$created} "
            . '(opening balance posted: ' . $n(Chunk::CREATED_POSTED) . ', total ₦' . number_format($postedKobo / 100, 2) . '; zero balance: ' . $n(Chunk::CREATED_ZERO) . '). '
            . 'Skipped — balance mismatch: ' . $n(Chunk::SKIPPED_MISMATCH)
            . ', balance check failed: ' . $n(Chunk::SKIPPED_CHECK_FAILED)
            . ', negative balance: ' . $n(Chunk::SKIPPED_NEGATIVE)
            . ', already exists / not ACTIVE / duplicate / email match: ' . ($n(Chunk::SKIPPED_EXISTS) + $n(Chunk::SKIPPED_NOT_ACTIVE) + $n(Chunk::SKIPPED_DUPLICATE) + $n(Chunk::SKIPPED_EMAIL_MATCH)) . '. '
            . "Errors: {$errors}.";

        $describe = fn (array $l) => "Row {$l['row']}: account " . ($l['account_no'] ?? '?') . " — {$l['reason']}"
            . ($l['available_balance'] !== null ? " (available {$l['available_balance']}, current {$l['current_balance']})" : '');

        $errorItems = array_map($describe, array_filter($lines, fn ($l) => in_array($l['outcome'], [Chunk::ERROR, Chunk::ROLLED_BACK], true)));
        // Balance skips first — they're the ones someone has to follow up on.
        $skipItems = array_map($describe, array_merge(
            array_filter($lines, fn ($l) => in_array($l['outcome'], [Chunk::SKIPPED_MISMATCH, Chunk::SKIPPED_NEGATIVE, Chunk::SKIPPED_CHECK_FAILED], true)),
            array_filter($lines, fn ($l) => in_array($l['outcome'], [Chunk::SKIPPED_EXISTS, Chunk::SKIPPED_NOT_ACTIVE, Chunk::SKIPPED_DUPLICATE, Chunk::SKIPPED_EMAIL_MATCH], true)),
        ));

        Log::info('FinalizeMifosMigrationJob: run complete', [
            'run_id' => $this->runId,
            'company_id' => $meta['company_id'] ?? null,
            'counts' => $counts,
            'posted_total' => $postedKobo / 100,
        ]);

        $this->notifyUser(
            $message,
            $created,
            $skipped,
            array_values($errorItems),
            array_values($skipItems),
            url('/admin/mifos_migration_report/' . $this->runId),
        );
    }

    private function chunkLine(int $firstRow, int $lastRow, string $reason): array
    {
        return [
            'row' => $firstRow,
            'account_no' => null,
            'account_name' => null,
            'outcome' => Chunk::ERROR,
            'available_balance' => null,
            'current_balance' => null,
            'amount_posted' => null,
            'reason' => "Rows {$firstRow}-{$lastRow}: {$reason}",
        ];
    }

    private function writeReport(string $path, array $lines): void
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['row', 'account_no', 'account_name', 'outcome', 'available_balance', 'current_balance', 'amount_posted', 'reason']);
        foreach ($lines as $line) {
            fputcsv($handle, array_values($line));
        }
        rewind($handle);
        Storage::disk('local')->put($path, stream_get_contents($handle));
        fclose($handle);
    }
}
