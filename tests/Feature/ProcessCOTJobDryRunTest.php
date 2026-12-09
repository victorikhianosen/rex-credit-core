<?php

namespace Tests\Feature;

use App\Jobs\ProcessCOTJob;
use App\Models\AccountGlMapping;
use App\Models\Savings;
use App\Models\SavingsProduct;
use App\Services\SavingsLedgerService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Dry-run for ProcessCOTJob — intercepts postBatch() and dumps what
 * would be posted without touching any balances or transactions.
 *
 * Run:
 *   ./vendor/bin/phpunit tests/Feature/ProcessCOTJobDryRunTest.php --testdox
 */
class ProcessCOTJobDryRunTest extends TestCase
{
    private int   $savingsId   = 1003805;
    private string $month      = '2026-05'; // May 2026
    private string $businessDate = '2026-05-31'; // last day of May

    public function test_cot_dry_run(): void
    {
        $savings = Savings::withoutGlobalScopes()->findOrFail($this->savingsId);

        // ── Gather inputs ────────────────────────────────────────────────────
        $monthStart = Carbon::parse($this->month . '-01')->toDateString();
        $monthEnd   = Carbon::parse($this->month . '-01')->endOfMonth()->toDateString();

        $gl = AccountGlMapping::withoutGlobalScopes()
            ->where('product_id', $savings->savings_product_id)
            ->where('product_type', 'savings')
            ->first();

        $product = SavingsProduct::withoutGlobalScopes()->find($savings->savings_product_id);
        $cotRate = (float) ($product->cot_rate ?? 0.1);

        $outwardRows = DB::connection('mysql')
            ->table('savings_transactions')
            ->where('savings_id', $this->savingsId)
            ->where('transaction_type', 'debit')
            ->where('transaction_description', 'like', '%Transfer to%')
            ->whereBetween('transaction_date', [$monthStart, $monthEnd])
            ->get(['transaction_date', 'transaction_description', 'transaction_amount']);

        $cotBase = $outwardRows->sum('transaction_amount');

        $cotAmount   = round($cotBase * ($cotRate / 100), 2);
        $hasBalance  = (float) $savings->available_balance >= $cotAmount;
        $secondLegGl = $hasBalance
            ? ($gl->cot_income_gl ?? $gl->fees_in_suspense_gl)
            : $gl->fees_in_suspense_gl;

        $alreadyPosted = DB::connection('mysql')
            ->table('savings_transactions')
            ->where('savings_id', $this->savingsId)
            ->where('transaction_description', 'like', 'COT Posting%')
            ->whereBetween('transaction_date', [$monthStart, $monthEnd])
            ->exists();

        // ── Console output ───────────────────────────────────────────────────
        echo PHP_EOL;
        echo "=======================================================\n";
        echo " COT DRY-RUN — savings_id={$this->savingsId}\n";
        echo "=======================================================\n";
        echo " Account number : {$savings->account_number}\n";
        echo " Product        : {$product->product_name} (id={$product->id})\n";
        echo " COT rate       : {$cotRate}%\n";
        echo " Available bal  : " . number_format($savings->available_balance, 2) . "\n";
        echo " Month          : {$this->month} ({$monthStart} → {$monthEnd})\n";
        echo "-------------------------------------------------------\n";
        echo " Outward transfers ({$outwardRows->count()} txn):\n";
        foreach ($outwardRows as $row) {
            echo "   {$row->transaction_date}  "
                . str_pad(number_format($row->transaction_amount, 2), 12, ' ', STR_PAD_LEFT)
                . "  " . substr($row->transaction_description, 0, 70) . "\n";
        }
        echo "-------------------------------------------------------\n";
        echo " COT base (sum) : " . number_format($cotBase, 2) . "\n";
        echo " COT amount     : " . number_format($cotBase, 2) . " × {$cotRate}% = "
            . number_format($cotAmount, 2) . "\n";
        echo "-------------------------------------------------------\n";
        echo " GL mapping:\n";
        echo "   control_gl         : " . ($gl->control_gl ?? 'NULL') . "\n";
        echo "   cot_income_gl      : " . ($gl->cot_income_gl ?? 'NULL') . "\n";
        echo "   fees_in_suspense_gl: " . ($gl->fees_in_suspense_gl ?? 'NULL') . "\n";
        echo " Balance covers COT  : " . ($hasBalance ? 'YES' : 'NO') . "\n";
        echo " Second leg GL used  : " . ($secondLegGl ?? 'NULL') . "\n";
        echo "-------------------------------------------------------\n";
        echo " Already posted COT this month: " . ($alreadyPosted ? 'YES — would SKIP' : 'NO') . "\n";
        echo "-------------------------------------------------------\n";

        if ($outwardRows->isEmpty()) {
            echo " RESULT: SKIP — no outward transfers found for {$this->month}\n";
        } elseif ($alreadyPosted) {
            echo " RESULT: SKIP — COT already posted this month (idempotency guard)\n";
        } elseif (empty($gl->control_gl)) {
            echo " RESULT: SKIP — control_gl not configured on GL mapping\n";
        } elseif ($cotRate <= 0) {
            echo " RESULT: SKIP — COT rate is 0\n";
        } elseif (empty($secondLegGl)) {
            echo " RESULT: SKIP — second leg GL not configured (cot_income_gl and fees_in_suspense_gl are both NULL)\n";
        } else {
            echo " RESULT: WOULD POST\n";
            echo "   Debit  savings account via control_gl ({$gl->control_gl}): "
                . number_format($cotAmount, 2) . "\n";
            echo "   Credit GL {$secondLegGl}: " . number_format($cotAmount, 2) . "\n";
            echo "   Description : COT Posting\n";
            echo "   Narration   : COT Posting - {$savings->account_number}\n";
        }

        echo "=======================================================\n";

        // ── Bind a spy so the real job also shows what it would post ─────────
        $captured = [];
        $this->app->bind(SavingsLedgerService::class, function () use (&$captured) {
            $spy = $this->createMock(SavingsLedgerService::class);
            $spy->method('postBatch')->willReturnCallback(function (array $events) use (&$captured) {
                $captured = array_merge($captured, $events);
            });
            return $spy;
        });

        // Run the real job scoped to only this savings account — override chunk
        // by directly running the job with a business date of month-end.
        (new ProcessCOTJob($savings->company_id, $this->businessDate))->handle();

        echo PHP_EOL . " Job captured " . count($captured) . " event(s) for company_id={$savings->company_id}:\n";
        foreach ($captured as $i => $ev) {
            if ($ev['savings_id'] !== $this->savingsId) continue;
            echo "   [{$i}] savings_id={$ev['savings_id']}  amount=" . number_format($ev['amount'], 2)
                . "  direction={$ev['direction']}  second_leg_coa_id={$ev['second_leg_coa_id']}\n";
            echo "        narration={$ev['narration']}\n";
            echo "        cot_base=" . ($ev['data']['cot_base'] ?? '?')
                . "  cot_rate=" . ($ev['data']['cot_rate'] ?? '?') . "%\n";
        }

        // No assertion — this is a dry-run diagnostic test.
        $this->assertTrue(true);
    }
}
