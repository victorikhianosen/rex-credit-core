<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportPortfolioPastDue extends Command
{
    protected $signature = 'import:portfolio-pastdue
                            {--file= : Path to the CSV file}
                            {--dry-run : Preview changes without writing to DB}';

    protected $description = 'Bulk-update loans from Portfolio PASTDUE CSV (past_due_principal, past_due_interest, paid_principal, paid_interest)';

    public function handle(): int
    {
        $file = $this->option('file') ?: base_path('Portfolio PASTDUE.csv');

        if (!file_exists($file)) {
            $this->error("File not found: {$file}");
            return 1;
        }

        $dryRun  = (bool) $this->option('dry-run');
        $handle  = fopen($file, 'r');
        $headers = fgetcsv($handle); // skip header row

        $rows       = [];
        $lineNumber = 1;
        $skipped    = 0;

        while (($cols = fgetcsv($handle)) !== false) {
            $lineNumber++;

            if (count($cols) < 5) {
                $this->warn("Line {$lineNumber}: not enough columns, skipping.");
                $skipped++;
                continue;
            }

            $accountNumber   = trim($cols[0]);
            $pastDuePrincipal = $this->parseDecimal($cols[1]);
            $pastDueInterest  = $this->parseDecimal($cols[2]);
            $paidPrincipal    = $this->parseDecimal($cols[3]);
            $paidInterest     = $this->parseDecimal($cols[4]);

            if ($accountNumber === '') {
                $skipped++;
                continue;
            }

            $rows[] = [
                'loan_account_number' => $accountNumber,
                'past_due_principal'  => $pastDuePrincipal,
                'past_due_interest'   => $pastDueInterest,
                'paid_principal'      => $paidPrincipal,
                'paid_interest'       => $paidInterest,
            ];
        }

        fclose($handle);

        $total   = count($rows);
        $updated = 0;

        $this->info("Parsed {$total} rows ({$skipped} skipped). Processing in chunks of 500...");

        if ($dryRun) {
            $this->warn('DRY RUN — no changes will be written.');
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            $accountNumbers = array_column($chunk, 'loan_account_number');

            // Fetch matching loan IDs in one query
            $loanMap = DB::table('loans')
                ->whereIn('loan_account_number', $accountNumbers)
                ->pluck('id', 'loan_account_number');

            if ($loanMap->isEmpty()) {
                continue;
            }

            $whenPastDuePrincipal = '';
            $whenPastDueInterest  = '';
            $whenPaidPrincipal    = '';
            $whenPaidInterest     = '';

            $bindingsPdp = [];
            $bindingsPdi = [];
            $bindingsPp  = [];
            $bindingsPi  = [];
            $ids         = [];

            foreach ($chunk as $row) {
                $id = $loanMap->get($row['loan_account_number']);
                if (!$id) {
                    continue;
                }

                $id = (int) $id;
                $ids[] = $id;

                $whenPastDuePrincipal .= " WHEN {$id} THEN ?";
                $whenPastDueInterest  .= " WHEN {$id} THEN ?";
                $whenPaidPrincipal    .= " WHEN {$id} THEN ?";
                $whenPaidInterest     .= " WHEN {$id} THEN ?";

                $bindingsPdp[] = $row['past_due_principal'];
                $bindingsPdi[] = $row['past_due_interest'];
                $bindingsPp[]  = $row['paid_principal'];
                $bindingsPi[]  = $row['paid_interest'];
            }

            if (empty($ids)) {
                continue;
            }

            $inList   = implode(',', $ids);
            $bindings = array_merge($bindingsPdp, $bindingsPdi, $bindingsPp, $bindingsPi);

            if (!$dryRun) {
                DB::update("
                    UPDATE loans SET
                        past_due_principal = CASE id {$whenPastDuePrincipal} END,
                        past_due_interest  = CASE id {$whenPastDueInterest} END,
                        paid_principal     = CASE id {$whenPaidPrincipal} END,
                        paid_interest      = CASE id {$whenPaidInterest} END,
                        updated_at         = ?
                    WHERE id IN ({$inList})
                ", array_merge($bindings, [now()]));
            }

            $updated += count($ids);
            $this->line("  Updated {$updated}/{$total} loans...");
        }

        $this->info($dryRun
            ? "DRY RUN complete — would have updated {$updated} loans."
            : "Done. Updated {$updated} loans.");

        return 0;
    }

    private function parseDecimal(string $value): float
    {
        // Strip surrounding quotes and comma-thousands separators
        return (float) str_replace(',', '', trim($value, " \t\n\r\0\x0B\"'"));
    }
}
