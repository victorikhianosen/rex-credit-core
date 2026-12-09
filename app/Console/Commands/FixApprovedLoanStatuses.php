<?php

namespace App\Console\Commands;

use App\Models\LoanStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Loans approved from a loan application (UserController::credit_loan_applications)
 * were saved with the loan product's configured status — an id loan_status doesn't
 * have (e.g. 8) — while named Open. This sets the Open status id on them.
 *
 * Also reports (never changes) their disbursement journals whose debit leg missed
 * the loan product's control GL: those approvals passed the customer's savings id
 * as the GL, so the debit landed on whichever GL shared that id. Finance corrects
 * those. Dry run unless --commit.
 */
class FixApprovedLoanStatuses extends Command
{
    protected $signature = 'loans:fix-approved-loan-statuses {--commit : Set the Open status id (otherwise only list)}';

    protected $description = 'Fix approved loans saved with an invalid status id, and report their mis-posted disbursement journals';

    public function handle(): int
    {
        $openId = (int) (LoanStatus::where('name', 'Open')->value('id') ?: 21);
        $validIds = LoanStatus::pluck('id')->map(fn ($id) => (string) $id)->all();

        $loans = DB::table('loans')
            ->whereNull('deleted_at')
            ->whereRaw("LOWER(COALESCE(loan_status_name, '')) = 'open'")
            ->whereRaw("loan_status REGEXP '^[0-9]+$'")
            ->whereNotIn('loan_status', $validIds)
            ->orderBy('id')
            ->get(['id', 'loan_account_number', 'borrower_id', 'loan_amount', 'loan_status', 'loan_product_id', 'company_id']);

        $this->table(['loan id', 'loan account', 'amount', 'status now', 'status after'], $loans->map(fn ($l) => [
            $l->id, $l->loan_account_number, number_format((float) $l->loan_amount, 2), $l->loan_status, $openId,
        ])->all());

        if ($this->option('commit') && $loans->isNotEmpty()) {
            DB::table('loans')->whereIn('id', $loans->pluck('id'))->update(['loan_status' => $openId, 'updated_at' => now()]);
            Log::info('loans:fix-approved-loan-statuses: set Open status id', ['open_id' => $openId, 'loan_ids' => $loans->pluck('id')->all()]);
            $this->info("Set loan_status = {$openId} on {$loans->count()} loan(s).");
        } else {
            $this->info("{$loans->count()} loan(s) would be set to loan_status = {$openId}. Re-run with --commit to apply.");
        }

        $this->reportMisPostedDisbursements();

        return self::SUCCESS;
    }

    /** Disbursement journals (batch LOAN<id>-…) whose debit isn't the loan product's control GL. */
    private function reportMisPostedDisbursements(): void
    {
        $rows = DB::table('loans as l')
            ->join('account_gl_mappings as m', function ($join) {
                $join->on('m.product_id', '=', 'l.loan_product_id')->where('m.product_type', 'loan');
            })
            ->join('journals as j', function ($join) {
                $join->whereRaw("j.batch_ref LIKE CONCAT('LOAN', l.id, '-%')");
            })
            ->whereNotNull('l.application_id')
            ->where('j.debit_amount', '>', 0)
            ->whereColumn('j.coa_id', '!=', 'm.control_gl')
            ->whereRaw("j.description LIKE 'Loan Disbursement%'")
            ->orderBy('l.id')
            ->get(['l.id as loan_id', 'l.loan_account_number', 'j.batch_ref', 'j.coa_id', 'm.control_gl', 'j.debit_amount']);

        if ($rows->isEmpty()) {
            $this->info('No disbursement journals debited outside the loan control GL.');

            return;
        }

        $this->warn("{$rows->count()} disbursement journal line(s) debited a GL other than the loan product's control GL — for finance to correct:");
        $this->table(['loan id', 'loan account', 'batch', 'debited GL', 'should be', 'amount'], $rows->map(fn ($r) => [
            $r->loan_id, $r->loan_account_number, $r->batch_ref, $r->coa_id, $r->control_gl, number_format((float) $r->debit_amount, 2),
        ])->all());
    }
}
