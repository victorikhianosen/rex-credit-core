<?php

namespace App\Services;

use App\Support\EodBatchRef;
use App\Models\AccountGlMapping;
use App\Models\ChartOfAccount;
use App\Models\Loan;
use App\Models\Borrower;
use App\Models\Repayment;
use App\Models\Savings;
use App\Models\SavingsTransaction;
use App\Models\SavingsProduct;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * Ledger entry facade for savings-related journal activity.
 */
class SavingsLedgerService
{
    private array $businessDateCache = [];
    private array $staffNameCache = [];

    public function post(array $entries): void
    {
        app(JournalService::class)->post($entries);
    }

    public function reverse(string $batchRef, string $reason = null): void
    {
        app(JournalService::class)->reverse($batchRef, $reason);
    }

    public function correct(string $batchRef, array $entries): void
    {
        app(JournalService::class)->correct($batchRef, $entries);
    }

    /**
     * Persist savings transactions and update balances in bulk.
     */
    public function recordBulkTransactions(array $savingsTxRows, array $savingsBalanceDeltas, string $nowTs): void
    {
        if (empty($savingsTxRows)) {
            return;
        }

        DB::transaction(function () use ($savingsTxRows, $savingsBalanceDeltas, $nowTs) {
            $savingsIds = array_keys($savingsBalanceDeltas);

            $savingsCurrent = Savings::whereIn('id', $savingsIds)
                ->select('id', 'available_balance')
                ->lockForUpdate()
                ->get()
                ->keyBy('id')
                ->map(function ($row) {
                    return (float)$row->available_balance;
                })
                ->toArray();

            $txsBySavings = [];
            foreach ($savingsTxRows as $tx) {
                $sId = $tx['savings_id'];
                $txsBySavings[$sId][] = $tx;
            }

            $finalSavingsTxRows = [];
            foreach ($txsBySavings as $sId => $txs) {
                $running = $savingsCurrent[$sId] ?? 0.0;
                foreach ($txs as $tx) {
                    $credit = !empty($tx['credit']) ? (float)$tx['credit'] : 0.0;
                    $debit = !empty($tx['debit']) ? (float)$tx['debit'] : 0.0;
                    $amountSigned = $credit - $debit;
                    if (!empty($tx['credit']) && $tx['credit'] > 0) {
                        $running += $credit;
                    } elseif (!empty($tx['debit']) && $tx['debit'] > 0) {
                        $running -= $debit;
                    }
                    $tx['balance'] = $running;
                    $tx['balance_after'] = $running;
                    $tx['amount_signed'] = $amountSigned;
                    $tx['posted_at'] = $tx['posted_at'] ?? $nowTs;
                    if (empty($tx['effective_at'])) {
                        $effectiveDate = $tx['transaction_date'] ?? substr($nowTs, 0, 10);
                        if (is_string($effectiveDate) && strlen($effectiveDate) > 10) {
                            $effectiveDate = substr($effectiveDate, 0, 10);
                        }
                        $effectiveTime = $tx['transaction_time'] ?? substr($nowTs, 11, 8);
                        $tx['effective_at'] = trim($effectiveDate . ' ' . $effectiveTime);
                    }
                    $tx['data'] = $this->ensureSourceData($tx);
                    $finalSavingsTxRows[] = $tx;
                }
            }

            foreach (array_chunk($finalSavingsTxRows, 500) as $chunk) {
                SavingsTransaction::insert($chunk);
            }

            // Recompute balances if any transaction is backdated
            $minEffectiveBySavings = [];
            foreach ($finalSavingsTxRows as $tx) {
                if (empty($tx['savings_id']) || empty($tx['effective_at'])) {
                    continue;
                }
                $date = substr($tx['effective_at'], 0, 10);
                $sid = (int)$tx['savings_id'];
                if (!isset($minEffectiveBySavings[$sid]) || $date < $minEffectiveBySavings[$sid]) {
                    $minEffectiveBySavings[$sid] = $date;
                }
            }
            foreach ($minEffectiveBySavings as $sid => $fromDate) {
                if ($fromDate < date('Y-m-d')) {
                    dispatch(new \App\Jobs\RecomputeSavingsBalancesJob($sid, $fromDate));
                }
            }

            if (!empty($savingsBalanceDeltas)) {
                $casesAvail = [];
                $casesLedger = [];
                $ids = [];

                foreach ($savingsBalanceDeltas as $savingsId => $delta) {
                    $delta = (float)$delta;
                    $ids[] = (int)$savingsId;
                    $casesAvail[] = "WHEN {$savingsId} THEN available_balance + ({$delta})";
                    $casesLedger[] = "WHEN {$savingsId} THEN ledger_balance + ({$delta})";
                }

                $idsList = implode(',', $ids);
                $caseSqlAvail = "CASE id " . implode(' ', $casesAvail) . " END";
                $caseSqlLedger = "CASE id " . implode(' ', $casesLedger) . " END";

                DB::update("
                    UPDATE savings
                    SET available_balance = {$caseSqlAvail},
                        ledger_balance = {$caseSqlLedger},
                        updated_at = ?
                    WHERE id IN ({$idsList})
                ", [$nowTs]);
            }
        });
    }

    /**
     * Post a batch of savings events and related journal entries in a single transaction.
     *
     * Each event should include:
     * - savings_id or borrower_id
     * - direction: credit|debit
     * - amount
     * - second_leg_coa_id or second_leg_gl_code
     * - company_id/branch_id (optional; defaults from savings)
     * - narration/description/transaction_date/reference (optional)
     * - loan_related, loan_id, interest_due, principal_due (optional)
     */
    public function postBatch(array $events, array $context = []): void
    {
        $batch = $this->buildBatch($events, $context);

        if (empty($batch['journal_rows']) && empty($batch['savings_tx_rows'])) {
            return;
        }

        if (!empty($context['skip_transaction'])) {
            $this->commitBatch($batch, $context);
        } else {
            DB::transaction(function () use ($batch, $context) {
                $this->commitBatch($batch, $context);
            });
        }

        // Audit critical money movements (fire-and-forget, outside the DB transaction)
        try {
            foreach ($events as $event) {
                $auditService = app(\App\Services\AuditLogService::class);
                $auditService->log([
                    'action'     => 'transaction',
                    'category'   => 'money',
                    'severity'   => 'critical',
                    'message'    => ucfirst($event['direction'] ?? 'debit') . ' ₦' . number_format((float) ($event['amount'] ?? 0), 2) . ' — ' . ($event['description'] ?? $event['narration'] ?? ''),
                    'subject_type' => 'savings',
                    'subject_id'   => $event['savings_id'] ?? null,
                    'meta'         => [
                        'direction'  => $event['direction'] ?? null,
                        'amount'     => $event['amount']    ?? null,
                        'reference'  => $event['reference'] ?? null,
                        'savings_id' => $event['savings_id'] ?? null,
                        'borrower_id' => $event['borrower_id'] ?? null,
                    ],
                    'company_id' => $event['company_id'] ?? null,
                    'branch_id'  => $event['branch_id']  ?? null,
                ]);
            }
        } catch (\Throwable $e) {
            \Log::warning('SavingsLedgerService: audit log failed for batch.', ['error' => $e->getMessage()]);
        }

        // Log transaction location to borrower_locations when lat/lon was captured.
        $this->logBatchTransactionLocation($batch, $events, $context);
    }

    /**
     * Post a batch of savings events alongside external journal rows (single JournalService call).
     */
    public function postBatchWithExternalRows(array $events, array $externalJournalRows, array $context = []): void
    {
        $batch = $this->buildBatch($events, $context);
        if (!empty($context['eod_prefix'])) {
            $externalJournalRows = $this->prefixEodBatchRefsForRows($externalJournalRows, $context, '__EXT__');
        }
        $journalRows = array_merge($batch['journal_rows'], $externalJournalRows);

        // dd($events, $batch, $journalRows, $context);
        if (empty($journalRows) && empty($batch['savings_tx_rows'])) {
            return;
        }

        if (!empty($context['skip_transaction'])) {
            $this->commitBatch($batch, $context, $journalRows);
            return;
        }

        try {
            DB::transaction(function () use ($batch, $context, $journalRows) {
                $this->commitBatch($batch, $context, $journalRows);
            });
        } catch (\Throwable $e) {
            \Log::error('SavingsLedgerService: postBatchWithExternalRows failed.', [
                'batch_ref' => $context['batch_ref'] ?? null,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }

        $this->logBatchTransactionLocation($batch, $events, $context);
    }

    /**
     * After a batch commits, log a borrower_locations row for each unique
     * borrower that had a debit, when lat/lon was captured from the request.
     */
    private function logBatchTransactionLocation(array $batch, array $events, array $context): void
    {
        if (empty($batch['lat']) || empty($batch['lon'])) {
            return;
        }

        $source    = ($context['location_source'] ?? null) === 'bill_payment' ? 'bill_payment' : 'transfer';
        $reference = $context['batch_ref'] ?? null;
        $lat       = (float) $batch['lat'];
        $lon       = (float) $batch['lon'];

        // Collect unique borrower IDs from debit events.
        $borrowerIds = [];
        foreach ($events as $event) {
            $borrowerId = $event['borrower_id'] ?? null;
            if ($borrowerId && ($event['direction'] ?? '') === 'debit') {
                $borrowerIds[(int) $borrowerId] = true;
            }
        }

        if (empty($borrowerIds)) {
            return;
        }

        try {
            $locationService = app(\App\Services\LocationService::class);
            $request         = request();

            foreach (array_keys($borrowerIds) as $borrowerId) {
                $locationService->logTransactionLocation(
                    $borrowerId,
                    $lat,
                    $lon,
                    $source,
                    $reference ?? '',
                    $request
                );
            }
        } catch (\Throwable $e) {
            \Log::warning('SavingsLedgerService: transaction location log failed.', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function logBatchCounts(array $context): void
    {
        if (empty($context['batch_ref'])) {
            return;
        }

        $batchRef = $context['batch_ref'];
        try {
            $savingsCount = DB::table('savings_transactions')->where('reference', $batchRef)->count();
            $journalCount = DB::table('journals')->where('batch_ref', $batchRef)->count();
            \Log::info('SavingsLedgerService: postBatchWithExternalRows DB counts.', [
                'batch_ref' => $batchRef,
                'savings_transactions' => $savingsCount,
                'journals' => $journalCount,
            ]);
        } catch (\Throwable $e) {
            \Log::warning('SavingsLedgerService: unable to count batch rows.', [
                'batch_ref' => $batchRef,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function buildBatch(array $events, array $context): array
    {
        if (empty($events)) {
            return [
                'journal_rows' => [],
                'savings_tx_rows' => [],
                'savings_updates' => [],
                'repayment_updates' => [],
            ];
        }

        $nowTs = $context['now'] ?? $this->getBusinessDate($events[0]['company_id'] ?? 1) . ' ' . now()->toTimeString();
        $defaultBatchRef = $context['batch_ref'] ?? ('REX' . (int)(microtime(true) * 1000));
        $skipSavingsTransactions = !empty($context['skip_transaction']);

        // Gather ids and flags from events to prefetch data in bulk.
        $savingsIds = [];
        $borrowerIds = [];
        $secondLegCodes = [];
        $loanIds = [];
        $loanRelated = false;
        $applyHolds = false; // Default to applying holds on credit events



        foreach ($events as $event) {
            if (!empty($event['savings_id'])) {
                $savingsIds[] = (int)$event['savings_id'];
            }
            if (!empty($event['borrower_id'])) {
                $borrowerIds[] = (int)$event['borrower_id'];
            }

            if (!empty($event['second_leg_gl_code'])) {
                $secondLegCodes[] = $event['second_leg_gl_code'];
            }

            if (!empty($event['loan_id'])) {
                $loanIds[] = (int)$event['loan_id'];
            }

            if (!empty($event['loan_related'])) {
                $loanRelated = true;
            }

            $direction = $event['direction'] ?? 'credit';
            if ($direction === 'credit' && ($event['apply_holds'] ?? true)) {
                $applyHolds = true;
            }
        }



        // Load savings rows (or use snapshot) to drive balances and defaults.
        if (!empty($context['savings_snapshot'])) {
            $savingsRows = collect($context['savings_snapshot'])
                ->map(fn($row) => (object) $row)
                ->keyBy('id');
        } else {
            $savingsQuery = Savings::query();
            if (!empty($savingsIds)) {
                $savingsQuery->whereIn('id', array_unique($savingsIds));
            }
            if (!empty($borrowerIds)) {
                $borrowerIds = array_unique($borrowerIds);
                if (!empty($savingsIds)) {
                    $savingsQuery->orWhereIn('borrower_id', $borrowerIds);
                } else {
                    $savingsQuery->whereIn('borrower_id', $borrowerIds);
                }
            }

            $savingsRows = $savingsQuery
                ->get([
                    'id',
                    'borrower_id',
                    'available_balance',
                    'ledger_balance',
                    'overdraft_balance',
                    'overdraft_fees',
                    'savings_product_id',
                    'company_id',
                    'branch_id',
                ])
                ->keyBy('id');
        }


       
        $savingsByBorrower = $savingsRows->keyBy('borrower_id');

        // Load GL mappings for savings products unless provided in context.
        if (!empty($context['savings_gl_map'])) {
            $savingsGlMappings = collect($context['savings_gl_map']);
        } else {
            $savingsProductIds = $savingsRows->pluck('savings_product_id')->unique()->filter()->values()->all();
            $savingsGlMappings = AccountGlMapping::whereIn('product_id', $savingsProductIds)
                ->where('product_type', 'savings')
                ->get()
                ->keyBy('product_id');
        }

        $holdsByBorrower = collect();
        $loanRows = collect();
        $loanGlMappings = collect();
        $borrowerNames = collect();
        $loanPastDueRemaining = [];

         

        // Pull hold repayments (interest/principal) when holds are applicable.
        if (($applyHolds || $loanRelated) && empty($context['skip_holds'])) {


            if (empty($borrowerIds) && $savingsRows->isNotEmpty()) {
                $borrowerIds = $savingsRows->pluck('borrower_id')->unique()->values()->all();
            }

            if (!empty($borrowerIds)) {
                $holdsByBorrower = Repayment::whereIn('borrower_id', array_unique($borrowerIds))
                    ->whereIn('status', ['interest_hold', 'principal_hold'])
                    ->orderBy('borrower_id', 'asc')
                    ->orderBy('loan_id', 'asc')
                    ->orderByRaw("CASE WHEN status = 'interest_hold' THEN 0 ELSE 1 END")
                    ->orderBy('created_at', 'asc')
                    ->get()
                    ->groupBy('borrower_id');
                    

                $holdLoanIds = $holdsByBorrower
                    ->flatten(1)
                    ->pluck('loan_id')
                    ->filter()
                    ->values()
                    ->all();

                $loanIds = array_unique(array_merge($loanIds, $holdLoanIds));
            }
        }

        // Load loan rows for loan-related processing, including account metadata.
        if (!empty($loanIds)) {
            $loanRows = Loan::whereIn('id', array_unique($loanIds))
                ->get([
                    'id',
                    'loan_product_id',
                    'company_id',
                    'branch_id',
                    'borrower_id',
                    'loan_account_number',
                    'borrower_name',
                    'disbursement_date',
                    'past_due_principal',
                    'past_due_interest',
                ])
                ->keyBy('id');

            if (empty($context['skip_holds'])) {
                $loanProductIds = $loanRows->pluck('loan_product_id')->unique()->filter()->values()->all();
                $loanGlMappings = AccountGlMapping::whereIn('product_id', $loanProductIds)
                    ->where('product_type', 'loan')
                    ->get()
                    ->keyBy('product_id');
            }
        }

        foreach ($loanRows as $loan) {
            $loanPastDueRemaining[$loan->id] = [
                'principal' => max(0.0, (float)($loan->past_due_principal ?? 0)),
                'interest' => max(0.0, (float)($loan->past_due_interest ?? 0)),
            ];
        }

        // Load borrower names for journal description suffixes.
        $borrowerIdList = $savingsRows->pluck('borrower_id')->unique()->filter()->values()->all();
        if ($loanRows->isNotEmpty()) {
            $borrowerIdList = array_values(array_unique(array_merge($borrowerIdList, $loanRows->pluck('borrower_id')->filter()->values()->all())));
        }

        if (!empty($borrowerIdList)) {
            $borrowerNames = Borrower::whereIn('id', $borrowerIdList)
                ->get(['id', 'first_name', 'middle_name', 'last_name', 'business_name'])
                ->mapWithKeys(function ($row) {
                    $nameParts = array_filter([$row->first_name, $row->middle_name, $row->last_name]);
                    $name = trim(implode(' ', $nameParts));
                    if ($name === '' && !empty($row->business_name)) {
                        $name = $row->business_name;
                    }
                    return [$row->id => $name];
                });
        }

        // Resolve second-leg GL codes to COA IDs.
        $secondLegMap = collect();
        if (!empty($secondLegCodes)) {
            $secondLegMap = ChartOfAccount::whereIn('code', array_unique($secondLegCodes))
                ->get(['id', 'code'])
                ->keyBy('code');
        }

        $runningAvailable = [];
        $runningLedger = [];
        $runningOverdraftBalance = [];
        $runningOverdraftFees = [];

        $journalRows = [];
        $savingsTxRows = [];
        $repaymentUpdatesById = [];
        $holdRemainingById = [];
        $loanPastDueUpdatesById = [];
        $loanPaidUpdatesById    = [];
        $migrationGlByCompany = [];

        foreach ($events as $event) {
            $amount = (float)($event['amount'] ?? 0);
            if ($amount <= 0) {
                continue;
            }

            $direction = $event['direction'] ?? 'credit';
            $skipSavingsUpdate = !empty($event['skip_savings_update']);
            $skipLoanPastDueUpdate = !empty($event['skip_loan_past_due_update']);

            // Resolve savings account for the event.
            $savings = null;
            if (!empty($event['savings_id'])) {
                $savings = $savingsRows->get((int)$event['savings_id']);
            } elseif (!empty($event['borrower_id'])) {
                $savings = $savingsByBorrower->get((int)$event['borrower_id']);
            }

            if (!$savings) {
                throw new \RuntimeException('Savings account missing for event.');
            }

            // Precompute description suffix for all journal rows in this event.
            $loanForEvent = !empty($event['loan_id']) ? $loanRows->get($event['loan_id']) : null;
            $loanAccountNumber = $loanForEvent->loan_account_number ?? null;
            $customerName = $loanForEvent->borrower_name ?? null;
            if (!$customerName && $loanForEvent && !empty($loanForEvent->borrower_id)) {
                $customerName = $borrowerNames->get($loanForEvent->borrower_id);
            }
            if (!$customerName && !empty($savings->borrower_id)) {
                $customerName = $borrowerNames->get($savings->borrower_id);
            }
            $event['description_suffix'] = $this->formatJournalDescriptionSuffix($loanAccountNumber, $customerName);

            $savingsGl = $savingsGlMappings->get($savings->savings_product_id);
            if (!$savingsGl || !$savingsGl->control_gl) {
                throw new \RuntimeException("Missing savings GL mapping for savings {$savings->id}");
            }

            // Resolve the second leg (counter account) if needed.
            $secondLegCoaId = $event['second_leg_coa_id'] ?? null;
            if (!$secondLegCoaId && !empty($event['second_leg_gl_code'])) {
                $secondLegCoaId = optional($secondLegMap->get($event['second_leg_gl_code']))->id;
            }

         

            if (empty($secondLegCoaId) && empty($event['skip_second_leg']) && empty($event['second_legs'])) {
                throw new \RuntimeException("Missing second leg GL for savings {$savings->id}");
            }

            $companyId = $event['company_id'] ?? $savings->company_id;
            $branchId = $event['branch_id'] ?? $savings->branch_id;
            $journalDate = $event['transaction_date'] ?? $this->getBusinessDate($companyId);
            if (is_string($journalDate) && strlen($journalDate) > 10) {
                $journalDate = substr($journalDate, 0, 10);
            }
            $narration = $event['narration'] ?? $event['description'] ?? 'Savings Posting';
            $description = $event['description'] ?? 'Savings Posting';
            $reference = $event['reference'] ?? $defaultBatchRef;
            if (!empty($context['eod_prefix'])) {
                $reference = EodBatchRef::make(
                    (int) ($context['eod_company_id'] ?? $companyId),
                    (string) ($context['eod_business_date'] ?? $journalDate),
                    (string) ($context['eod_module'] ?? 'GEN'),
                    (string) $reference
                );
            }
            $linkId = $event['link_id'] ?? $savings->id;
            $linkType = $event['link_type'] ?? 'savings';
            $instrumentNo = $event['instrument_no'] ?? null;
        

            // Initialize running balances for this savings id.
            if (!array_key_exists($savings->id, $runningAvailable)) {
                $runningAvailable[$savings->id] = (float)$savings->available_balance;
                $runningLedger[$savings->id] = (float)$savings->ledger_balance;
                $runningOverdraftBalance[$savings->id] = (float)$savings->overdraft_balance;
                $runningOverdraftFees[$savings->id] = (float)$savings->overdraft_fees;
            }
            $journalStartIndex = count($journalRows);


            //  dd($events, $runningAvailable, $runningLedger, $runningOverdraftBalance, $runningOverdraftFees, $journalRows, $savingsTxRows);

            //if Money is hitting the savings account
            if ($direction === 'credit') {

    
                $remaining = $amount;
                $odAppliedTotal = 0.0;
                $holdAppliedTotal = 0.0;
                $balancesApplied = false;

                

                // Apply balances immediately if no holds/overdraft adjustments are needed later.
                if (!$skipSavingsUpdate && $amount > 0) {
                    
                    $previousAvailable = $runningAvailable[$savings->id];
                    $runningAvailable[$savings->id] += $amount;
                    if ($runningAvailable[$savings->id] > 0) {
                        $runningLedger[$savings->id] = $runningAvailable[$savings->id];
                    } elseif ($previousAvailable < 0 && $runningLedger[$savings->id] <= 0) {
                        $runningLedger[$savings->id] = max(0.0, $runningAvailable[$savings->id]);
                    } else {
                        $runningLedger[$savings->id] = max(0.0, $runningLedger[$savings->id] + $amount);
                    }

                    $balancesApplied = true;

                   
                    // \Log::info('line 552 - Updating savings account balnaces', ['previousAvailable'=>$previousAvailable, '$runningLedger'=>$runningLedger]);
                }



                //first offset any holds if applicable for loan principal overdue or interest overdue
                if (!empty($event['hold_type']) && !empty($event['loan_id'])) {
                    $loan = $loanRows->get($event['loan_id']);
                    $loanGl = $loan && $loanGlMappings->has($loan->loan_product_id)
                        ? $loanGlMappings->get($loan->loan_product_id)
                        : null;
                    $eventForLoan = $event;
                    $eventForLoan['description_suffix'] = $this->formatLoanJournalSuffix($loan, $borrowerNames);

                    //start with pending interest overdue
                    //start with pending interest overdue
                    if ($loanGl) {
                        if ($event['hold_type'] === 'interest_hold' && !empty($loanGl->interest_overdue_gl)) {
                            $journalRows = array_merge($journalRows, $this->journalPair(
                                $loanGl->interest_overdue_gl,
                                'credit',
                                $remaining,
                                $secondLegCoaId,
                                $narration,
                                "Interest Overdue Offset" . $this->formatJournalDescriptionSuffix($loan->loan_account_number ?? null, $customerName ?? null),
                                $journalDate,
                                $companyId,
                                $branchId,
                                $reference,
                                $loan->id,
                                'loan',
                                $instrumentNo,
                                $eventForLoan,
                                $savings->id
                            ));

                            if (!empty($loanGl->interest_in_suspense_gl) && !empty($loanGl->interest_income_gl)) {
                                $journalRows[] = $this->journalRow(
                                    $loanGl->interest_in_suspense_gl,
                                    'debit',
                                    $remaining,
                                    $narration,
                                    'Interest Reversal - Debit interest in suspense',
                                    $journalDate,
                                    $companyId,
                                    $branchId,
                                    $reference,
                                    $loan->id,
                                    'loan',
                                    $instrumentNo,
                                    $eventForLoan
                                );

                                $journalRows[] = $this->journalRow(
                                    $loanGl->interest_income_gl,
                                    'credit',
                                    $remaining,
                                    $narration,
                                    'Interest Reversal - Credit interest income',
                                    $journalDate,
                                    $companyId,
                                    $branchId,
                                    $reference,
                                    $loan->id,
                                    'loan',
                                    $instrumentNo,
                                    $eventForLoan
                                );
                            }
                        }

                        //deal with principal overdue next
                        if ($event['hold_type'] === 'principal_hold' && !empty($loanGl->principal_overdue_gl)) {
                            $journalRows = array_merge($journalRows, $this->journalPair(
                                $loanGl->principal_overdue_gl,
                                'credit',
                                $remaining,
                                $secondLegCoaId,
                                $narration,
                                'Principal Overdue Offset',
                                $journalDate,
                                $companyId,
                                $branchId,
                                $reference,
                                $loan->id,
                                'loan',
                                $instrumentNo,
                                $eventForLoan,
                                $savings->id
                            ));
                        }

                        if (!$skipLoanPastDueUpdate && $remaining > 0) {
                            $loanPaidUpdatesById[$loan->id]['id'] = $loan->id;
                            if ($event['hold_type'] === 'interest_hold') {
                                $loanPaidUpdatesById[$loan->id]['paid_interest'] =
                                    ($loanPaidUpdatesById[$loan->id]['paid_interest'] ?? 0.0) + $remaining;
                            } elseif ($event['hold_type'] === 'principal_hold') {
                                $loanPaidUpdatesById[$loan->id]['paid_principal'] =
                                    ($loanPaidUpdatesById[$loan->id]['paid_principal'] ?? 0.0) + $remaining;
                            }
                        }
                    }

                    $holdAppliedTotal = $remaining;
                    $remaining = 0.0;

                    if (!$skipSavingsUpdate && !$skipSavingsTransactions && $amount > 0) {
                        $txDescription = $description;
                        if ($holdAppliedTotal > 0) {
                            $txDescription .= ' (Applied to holds: ' . number_format($holdAppliedTotal, 2) . ')';
                        }
                        $event['tx_description'] = $description ?? $txDescription;
                        $event = $this->withEventJournalEntries($event, $journalRows, $journalStartIndex);
                        $savingsTxRows[] = $this->buildSavingsTxRow(
                            $savings,
                            'credit',
                            $amount,
                            $journalDate,
                            $nowTs,
                            $description,
                            $reference,
                            $companyId,
                            $branchId,
                            $runningAvailable[$savings->id],
                            $event
                        );
                    }

                    // \Log::info('line 665 - Updating savings account balnaces', ['savingsTxRows'=>$savingsTxRows, '$event'=>$event]);

                    continue;
                }

                //next offset any overdraft balances/fees
                if (empty($event['skip_overdraft']) && ($runningOverdraftBalance[$savings->id] > 0 || $runningOverdraftFees[$savings->id] > 0) && $remaining > 0) {
                    $odOutstanding = max(0, $runningOverdraftFees[$savings->id]) + max(0, $runningOverdraftBalance[$savings->id]);
                    $odApplied = min($remaining, $odOutstanding);
                    if ($odApplied > 0) {
                        $odBalanceBefore = (float)$runningOverdraftBalance[$savings->id];
                        $odFeesBefore = (float)$runningOverdraftFees[$savings->id];
                        $feesApplied = min($odApplied, max(0, $runningOverdraftFees[$savings->id]));
                        $runningOverdraftFees[$savings->id] = max(0, $runningOverdraftFees[$savings->id] - $feesApplied);
                        $runningOverdraftBalance[$savings->id] = max(0, $runningOverdraftBalance[$savings->id] - ($odApplied - $feesApplied));
                        $remaining -= $odApplied;
                        $odAppliedTotal += $odApplied;
                        // \Log::info('SavingsLedger overdraft depleted by credit.', [
                        //     'trace_tag' => 'HOLD_TRACK',
                        //     'savings_id' => (int)$savings->id,
                        //     'reference' => (string)$reference,
                        //     'direction' => 'credit',
                        //     'credit_amount' => (float)$amount,
                        //     'applied_to_overdraft' => (float)$odApplied,
                        //     'applied_to_fees' => (float)$feesApplied,
                        //     'applied_to_balance' => (float)($odApplied - $feesApplied),
                        //     'overdraft_balance_before' => $odBalanceBefore,
                        //     'overdraft_balance_after' => (float)$runningOverdraftBalance[$savings->id],
                        //     'overdraft_fees_before' => $odFeesBefore,
                        //     'overdraft_fees_after' => (float)$runningOverdraftFees[$savings->id],
                        // ]);

                        if (!empty($savingsGl->overdraft_gl)) {
                            $journalRows = array_merge($journalRows, $this->journalPair(
                                $savingsGl->overdraft_gl,
                                'credit',
                                $odApplied,
                                $secondLegCoaId,
                                $narration,
                                $description,
                                $journalDate,
                                $companyId,
                                $branchId,
                                $reference,
                                $linkId,
                                $linkType,
                                $instrumentNo,
                                $event,
                                $savings->id
                            ));
                        }
                    }
                }

                // dd($remaining > 0, ($event), $holdsByBorrower->isNotEmpty());

                //next, offset any holds on the savings account if applicable
                if ($remaining > 0 && ($event['apply_holds'] ?? true) && $holdsByBorrower->isNotEmpty()) {
                    $holds = $holdsByBorrower->get($savings->borrower_id, collect());

                    // dd($holds);
                    if ($holds->isNotEmpty()) {
                        $holdsByLoan = [];
                        $loanOrder = [];
                        foreach ($holds as $hold) {
                            $loanId = $hold->loan_id;
                            if (!array_key_exists($loanId, $holdsByLoan)) {
                                $holdsByLoan[$loanId] = [];
                                $loanOrder[] = $loanId;
                            }
                            $holdsByLoan[$loanId][] = $hold;
                        }

                        // Sort loans by oldest release date only when multiple loans are involved.
                        // if (count($loanOrder) > 1) {
                        //     usort($loanOrder, function ($a, $b) use ($loanRows) {
                        //         $aDate = optional($loanRows->get($a))->disbursement_date;
                        //         $bDate = optional($loanRows->get($b))->disbursement_date;
                        //         if ($aDate && $bDate) {
                        //             if ($aDate === $bDate) {
                        //                 return $a <=> $b;
                        //             }
                        //             return $aDate < $bDate ? -1 : 1;
                        //         }
                        //         if ($aDate && !$bDate) {
                        //             return -1;
                        //         }
                        //         if (!$aDate && $bDate) {
                        //             return 1;
                        //         }
                        //         return $a <=> $b;
                        //     });
                        // }


                        $orderedHolds = collect();
                        foreach ($loanOrder as $loanId) {
                            // Within each loan: group by schedule, interest first then principal, then created_at.
                            $loanHolds = collect($holdsByLoan[$loanId])
                                ->sortBy(function ($hold) {
                                    $status = strtolower(trim((string)($hold->status ?? '')));
                                    $statusRank = $status === 'interest_hold' ? 0 : ($status === 'principal_hold' ? 1 : 2);
                                    $scheduleId = (int)($hold->schedule_id ?? 0);
                                    $scheduleSort = 9999999999 - $scheduleId; // descending schedule_id within status
                                    $createdAt = (string)($hold->created_at ?? '');
                                    return sprintf('%d-%010d-%s', $statusRank, $scheduleSort, $createdAt);
                                })
                                ->values();
                            $orderedHolds = $orderedHolds->concat($loanHolds);
                        }
                    } else {
                        $orderedHolds = collect();
                    }

                    // dd($orderedHolds);

                    foreach ($orderedHolds as $hold) {
                        if ($remaining <= 0) {
                            break;
                        }

                        // Hold rows are legacy records; derive amount from hold-specific columns first.
                        $baseHoldAmount = $hold->status === 'interest_hold'
                            ? (float)($hold->paid_interest ?? 0)
                            : (float)($hold->paid_principal ?? 0);
                        if ($baseHoldAmount <= 0) {
                            $baseHoldAmount = (float)($hold->total_amount_paid ?? 0);
                        }

                        $holdAmount = $holdRemainingById[$hold->id] ?? $baseHoldAmount;
                        if ($hold->status == 'approved') { //meaning already paid
                            continue;
                        }



                        $loan = $loanRows->get($hold->loan_id);


                        if (!$loan) {
                            continue;
                        }

                        $loanGl = $loanGlMappings->get($loan->loan_product_id);
                        if (!$loanGl) {
                            continue;
                        }

                        $loanTypeKey = $hold->status === 'interest_hold' ? 'interest' : 'principal';
                        $loanHoldRemaining = max(0.0, (float)($loanPastDueRemaining[$loan->id][$loanTypeKey] ?? 0.0));
                        if ($loanHoldRemaining <= 0) {
                            $repaymentUpdatesById[$hold->id] = [
                                'id' => $hold->id,
                                'status' => 'approved',
                            ];
                            continue;
                        }

                        // $apply = min($remaining, $holdAmount, $loanHoldRemaining);
                        $apply = min($remaining, $loanHoldRemaining);
                        if ($apply <= 0) {
                            continue;
                        }

                        $remaining -= $apply;
                        $holdAppliedTotal += $apply;

                        $eventForLoan = $event;
                        $eventForLoan['description_suffix'] = $this->formatLoanJournalSuffix($loan, $borrowerNames);

                        if ($hold->status === 'interest_hold') {


                            if (!empty($loanGl->interest_overdue_gl)) {
                                $journalRows = array_merge($journalRows, $this->journalPair(
                                    $loanGl->interest_overdue_gl,
                                    'credit',
                                    $apply,
                                    $secondLegCoaId,
                                    $narration,
                                    'Loan Overdue Interest Offset (Interest Overdue)',
                                    $journalDate,
                                    $companyId,
                                    $branchId,
                                    $reference,
                                    $loan->id,
                                    'loan',
                                    $instrumentNo,
                                    $eventForLoan,
                                    $savings->id
                                ));

                                if (!empty($loanGl->interest_in_suspense_gl) && !empty($loanGl->interest_income_gl)) {
                                    $journalRows[] = $this->journalRow(
                                        $loanGl->interest_in_suspense_gl,
                                        'debit',
                                        $apply,
                                        $narration,
                                        'Repayment - Interest Reversal - Debit interest in suspense',
                                        $journalDate,
                                        $companyId,
                                        $branchId,
                                        $reference,
                                        $loan->id,
                                        'loan',
                                        $instrumentNo,
                                        $eventForLoan
                                    );
                                    $journalRows[] = $this->journalRow(
                                        $loanGl->interest_income_gl,
                                        'credit',
                                        $apply,
                                        $narration,
                                        'Repayment - Interest Reversal - Credit interest income',
                                        $journalDate,
                                        $companyId,
                                        $branchId,
                                        $reference,
                                        $loan->id,
                                        'loan',
                                        $instrumentNo,
                                        $eventForLoan
                                    );
                                }
                            }
                        } elseif ($hold->status === 'principal_hold') {
                            if (!empty($loanGl->principal_overdue_gl)) {
                                $journalRows = array_merge($journalRows, $this->journalPair(
                                    $loanGl->principal_overdue_gl,
                                    'credit',
                                    $apply,
                                    $secondLegCoaId,
                                    $narration,
                                    'Loan Overdue Principal Offset',
                                    $journalDate,
                                    $companyId,
                                    $branchId,
                                    $reference,
                                    $loan->id,
                                    'loan',
                                    $instrumentNo,
                                    $eventForLoan,
                                    $savings->id
                                ));
                            }
                        }
                        
                       
                        
                        $remainingAmount = max(0.0, (float)$holdAmount - (float)$apply);
                        $holdRemainingById[$hold->id] = $remainingAmount;
                        $loanPastDueBefore = (float)$loanHoldRemaining;
                        $loanPastDueRemaining[$loan->id][$loanTypeKey] = max(0.0, $loanHoldRemaining - $apply);
                        // \Log::info('SavingsLedger loan past due depleted by credit hold application.', [
                        //     'trace_tag' => 'HOLD_TRACK',
                        //     'loan_id' => (int)$loan->id,
                        //     'savings_id' => (int)$savings->id,
                        //     'reference' => (string)$reference,
                        //     'direction' => 'credit',
                        //     'hold_status' => (string)$hold->status,
                        //     'credit_amount' => (float)$amount,
                        //     'applied_amount' => (float)$apply,
                        //     'past_due_field' => $loanTypeKey === 'interest' ? 'past_due_interest' : 'past_due_principal',
                        //     'past_due_before' => $loanPastDueBefore,
                        //     'past_due_after' => (float)$loanPastDueRemaining[$loan->id][$loanTypeKey],
                        // ]);
                        if (!$skipLoanPastDueUpdate) {
                            $loanPastDueUpdatesById[$loan->id] = [
                                'id' => $loan->id,
                                'past_due_principal' => max(0.0, (float)($loanPastDueRemaining[$loan->id]['principal'] ?? 0.0)),
                                'past_due_interest' => max(0.0, (float)($loanPastDueRemaining[$loan->id]['interest'] ?? 0.0)),
                            ];

                            $loanPaidUpdatesById[$loan->id]['id'] = $loan->id;
                            if ($loanTypeKey === 'interest') {
                                $loanPaidUpdatesById[$loan->id]['paid_interest'] =
                                    ($loanPaidUpdatesById[$loan->id]['paid_interest'] ?? 0.0) + $apply;
                            } else {
                                $loanPaidUpdatesById[$loan->id]['paid_principal'] =
                                    ($loanPaidUpdatesById[$loan->id]['paid_principal'] ?? 0.0) + $apply;
                            }
                        }

                        // \Log::info('Line 852', ['remainingAmount' => $remainingAmount, 'remaining' => $remaining, 'hold_amount' => $holdAmount, 'apply'=>$apply]);

                        // A hold is settled when its own amount is covered, or when the loan has nothing
                        // left overdue of this kind (earlier partial settlements are only tracked on the
                        // loan, so a final payment can clear a hold whose own row still shows its full amount).
                        $loanKindCleared = (float)($loanPastDueRemaining[$loan->id][$loanTypeKey] ?? 0.0) < 1;
                        $repaymentUpdate = [
                            'id' => $hold->id,
                            'status' => ($remainingAmount < 1 || $loanKindCleared) ? 'approved' : $hold->status,
                        ];
                        $repaymentUpdatesById[$hold->id] = $repaymentUpdate;
                    }
                }

                    // dd($remaining, $runningLedger, $runningAvailable, $applyHolds, $events);

                //finally, post any remaining to savings control GL
               
                if ($remaining > 0) {

                    // dd($remaining);
                    $journalRows = array_merge($journalRows, $this->journalPair(
                        $savingsGl->control_gl,
                        'credit',
                        $remaining,
                        $secondLegCoaId,
                        $narration,
                        $description,
                        $journalDate,
                        $companyId,
                        $branchId,
                        $reference,
                        $linkId,
                        $linkType,
                        $instrumentNo,
                        $event,
                        $savings->id
                    ));
                }

                $creditApplied = $remaining + $odAppliedTotal + $holdAppliedTotal;
                if (!$balancesApplied && !$skipSavingsUpdate && $creditApplied > 0) {
                    $previousAvailable = $runningAvailable[$savings->id];
                    $runningAvailable[$savings->id] += $creditApplied;
                    if ($runningAvailable[$savings->id] > 0) {
                        $runningLedger[$savings->id] = $runningAvailable[$savings->id];
                    } elseif ($previousAvailable < 0 && $runningLedger[$savings->id] <= 0) {
                        $runningLedger[$savings->id] = max(0.0, $runningAvailable[$savings->id]);
                    } else {
                        $runningLedger[$savings->id] = max(0.0, $runningLedger[$savings->id] + $creditApplied);
                    }

                    // \Log::info('Line 904 - Updating savings account again', ['previousAvailable'=>$previousAvailable, '$runningLedger'=>$runningLedger]);
                }

                if (!$skipSavingsUpdate && !$skipSavingsTransactions && $amount > 0) {
                    $txDescription = $description;
                    if ($holdAppliedTotal > 0 || $odAppliedTotal > 0) {
                        $parts = [];
                        if ($holdAppliedTotal > 0) {
                            $parts[] = 'holds: ' . number_format($holdAppliedTotal, 2);
                        }
                        if ($odAppliedTotal > 0) {
                            $parts[] = 'overdraft: ' . number_format($odAppliedTotal, 2);
                        }
                        $txDescription .= ' (Applied to ' . implode(', ', $parts) . ')';

                        $remainingOverdraft = max(0.0, (float)($runningOverdraftBalance[$savings->id] ?? 0.0));
                        $remainingPastDuePrincipal = 0.0;
                        $remainingPastDueInterest = 0.0;

                        foreach ($loanPastDueRemaining as $loanId => $pastDue) {
                            $loanRow = $loanRows->get($loanId);
                            if (!$loanRow || (int)$loanRow->borrower_id !== (int)$savings->borrower_id) {
                                continue;
                            }

                            $remainingPastDuePrincipal += max(0.0, (float)($pastDue['principal'] ?? 0.0));
                            $remainingPastDueInterest += max(0.0, (float)($pastDue['interest'] ?? 0.0));
                        }

                        $txDescription .= ' (Remaining overdraft: ' . number_format($remainingOverdraft, 2)
                            . ', past_due_principal: ' . number_format($remainingPastDuePrincipal, 2)
                            . ', past_due_interest: ' . number_format($remainingPastDueInterest, 2) . ')';
                    }

                    $event['tx_description'] = $description ?? $txDescription;
                    $event['comment'] = $txDescription;
                    $event = $this->withEventJournalEntries($event, $journalRows, $journalStartIndex);
                    $savingsTxRows[] = $this->buildSavingsTxRow(
                        $savings,
                        'credit',
                        $amount,
                        $journalDate,
                        $nowTs,
                        $description,
                        $reference,
                        $companyId,
                        $branchId,
                        $runningAvailable[$savings->id],
                        $event
                    );
                }

                // dd($journalRows, $savingsTxRows, $runningAvailable, $runningLedger, $runningOverdraftBalance, $runningOverdraftFees, $repaymentUpdatesById);
            } else {
                $remaining = round($amount, 2);
                $available = round($runningAvailable[$savings->id], 2);
                $debitFromSavings = 0.0;

                //DEBIT. LEG

                //if Money is leaving the savings account for loan-related purposes
                //prioritize loan overdue interest/principal postings
                if (!empty($event['loan_related'])) {
                    $migrationGlCode = config('posting.migration_gl_code', '99999999');
                    if (!array_key_exists($companyId, $migrationGlByCompany)) {
                        $migrationGlByCompany[$companyId] = ChartOfAccount::where('company_id', $companyId)
                            ->where('code', $migrationGlCode)
                            ->value('id');
                    }
                    $migrationGlId = $migrationGlByCompany[$companyId] ?? null;
                    $isMigrationSecondLeg = (!empty($event['second_leg_gl_code']) && $event['second_leg_gl_code'] === $migrationGlCode)
                        || ($migrationGlId && (int)$secondLegCoaId === (int)$migrationGlId);
                    $loan = !empty($event['loan_id']) ? $loanRows->get($event['loan_id']) : null;
                    $loanGl = $loan && $loanGlMappings->has($loan->loan_product_id)
                        ? $loanGlMappings->get($loan->loan_product_id)
                        : null;
                    $eventForLoan = $event;
                    $eventForLoan['description_suffix'] = $this->formatLoanJournalSuffix($loan, $borrowerNames);

                    $interestDue = (float)($event['interest_due'] ?? 0);
                    $principalDue = (float)($event['principal_due'] ?? 0);

                    $interestToPost = min($remaining, $interestDue);
                    // dd($interestToPost, $remaining, $interestDue);
                    if ($interestToPost > 0 && $loanGl && !empty($loanGl->interest_overdue_gl)) {
                        $journalRows = array_merge($journalRows, $this->journalPair(
                            $loanGl->interest_overdue_gl,
                            'debit',
                            $interestToPost,
                            $secondLegCoaId,
                            $narration,
                            'Loan Interest Hold',
                            $journalDate,
                            $companyId,
                            $branchId,
                            $reference,
                            $linkType=='loan' ? $loan->id : $linkId,
                            $linkType,
                            $instrumentNo,
                            $eventForLoan,
                            $savings->id
                        ));

                        if (!$isMigrationSecondLeg && !empty($loanGl->interest_in_suspense_gl) && !empty($loanGl->interest_income_gl)) {
                            $journalRows[] = $this->journalRow(
                                $loanGl->interest_in_suspense_gl,
                                'credit',
                                $interestToPost,
                                $narration,
                                'Repayment - Credit interest in suspense',
                                $journalDate,
                                $companyId,
                                $branchId,
                                $reference,
                                $linkType=='loan' ? $loan->id : $linkId,
                                $linkType,
                                $instrumentNo,
                                $eventForLoan
                            );
                            $journalRows[] = $this->journalRow(
                                $loanGl->interest_income_gl,
                                'debit',
                                $interestToPost,
                                $narration,
                                'Repayment - Debit interest income',
                                $journalDate,
                                $companyId,
                                $branchId,
                                $reference,
                                $linkType=='loan' ? $loan->id : $linkId,
                                $linkType,
                                $instrumentNo,
                                $eventForLoan
                            );
                        }
                    }
                    $remaining -= $interestToPost;
                    if ($interestToPost > 0 && !empty($loan) && isset($loanPastDueRemaining[$loan->id])) {
                        $interestBefore = (float)$loanPastDueRemaining[$loan->id]['interest'];
                        $loanPastDueRemaining[$loan->id]['interest'] = max(0.0, (float)$loanPastDueRemaining[$loan->id]['interest'] + (float)$interestToPost);
                        // \Log::info('SavingsLedger loan past due accumulated (interest hold).', [
                        //     'trace_tag' => 'HOLD_TRACK',
                        //     'loan_id' => (int)$loan->id,
                        //     'savings_id' => (int)$savings->id,
                        //     'reference' => (string)$reference,
                        //     'direction' => 'debit',
                        //     'debit_amount' => (float)$amount,
                        //     'hold_increase_amount' => (float)$interestToPost,
                        //     'past_due_field' => 'past_due_interest',
                        //     'past_due_before' => $interestBefore,
                        //     'past_due_after' => (float)$loanPastDueRemaining[$loan->id]['interest'],
                        // ]);
                        if (!$skipLoanPastDueUpdate) {
                            $loanPastDueUpdatesById[$loan->id] = [
                                'id' => $loan->id,
                                'past_due_principal' => max(0.0, (float)($loanPastDueRemaining[$loan->id]['principal'] ?? 0.0)),
                                'past_due_interest' => max(0.0, (float)($loanPastDueRemaining[$loan->id]['interest'] ?? 0.0)),
                            ];
                        }
                    }

                    $principalToPost = min($remaining, $principalDue);
                    if ($principalToPost > 0 && $loanGl && !empty($loanGl->principal_overdue_gl)) {
              
                        $journalRows = array_merge($journalRows, $this->journalPair(
                            $loanGl->principal_overdue_gl,
                            'debit',
                            $principalToPost,
                            $secondLegCoaId,
                            $narration,
                            'Loan Principal Hold',
                            $journalDate,
                            $companyId,
                            $branchId,
                            $reference,
                            $linkType=='loan' ? $loan->id : $linkId,
                            $linkType,
                            $instrumentNo,
                            $eventForLoan,
                            $savings->id
                        ));
                    }
                    $remaining -= $principalToPost;
                    if ($principalToPost > 0 && !empty($loan) && isset($loanPastDueRemaining[$loan->id])) {
                        $principalBefore = (float)$loanPastDueRemaining[$loan->id]['principal'];
                        $loanPastDueRemaining[$loan->id]['principal'] = max(0.0, (float)$loanPastDueRemaining[$loan->id]['principal'] + (float)$principalToPost);
                        // \Log::info('SavingsLedger loan past due accumulated (principal hold).', [
                        //     'trace_tag' => 'HOLD_TRACK',
                        //     'loan_id' => (int)$loan->id,
                        //     'savings_id' => (int)$savings->id,
                        //     'reference' => (string)$reference,
                        //     'direction' => 'debit',
                        //     'debit_amount' => (float)$amount,
                        //     'hold_increase_amount' => (float)$principalToPost,
                        //     'past_due_field' => 'past_due_principal',
                        //     'past_due_before' => $principalBefore,
                        //     'past_due_after' => (float)$loanPastDueRemaining[$loan->id]['principal'],
                        // ]);
                        if (!$skipLoanPastDueUpdate) {
                            $loanPastDueUpdatesById[$loan->id] = [
                                'id' => $loan->id,
                                'past_due_principal' => max(0.0, (float)($loanPastDueRemaining[$loan->id]['principal'] ?? 0.0)),
                                'past_due_interest' => max(0.0, (float)($loanPastDueRemaining[$loan->id]['interest'] ?? 0.0)),
                            ];
                        }
                    }

                    $debitFromSavings = min($amount, $available);
                    if (!empty($event['force_savings_debit'])) {
                        $debitFromSavings = $amount;
                    }
                } else {

                    //normal savings debit processing
                    //normal savings debit processing
                    if ($available <= 0) {
                        //no money available, debit full amount to overdraft GL if applicable
                        if (!empty($savingsGl->overdraft_gl)) {
                            $projectedOverdraftBalance = max(0.0, (float)$runningOverdraftBalance[$savings->id]) + max(0.0, (float)$remaining);
                            $overdraftNarration = $narration . ' (Overdraft Balance: ' . number_format($projectedOverdraftBalance, 2, '.', ',') . ')';
                            $journalRows = array_merge($journalRows, $this->journalPair(
                                $savingsGl->overdraft_gl,
                                'debit',
                                $remaining,
                                $secondLegCoaId,
                                $overdraftNarration,
                                'Overdraft Debit',
                                $journalDate,
                                $companyId,
                                $branchId,
                                $reference,
                                $linkId,
                                $linkType,
                                $instrumentNo,
                                $event,
                                $savings->id
                            ));
                        }
                        $odBefore = (float)$runningOverdraftBalance[$savings->id];
                        $runningOverdraftBalance[$savings->id] += $remaining;
                        // \Log::info('SavingsLedger overdraft increased by debit (no available balance).', [
                        //     'trace_tag' => 'HOLD_TRACK',
                        //     'savings_id' => (int)$savings->id,
                        //     'reference' => (string)$reference,
                        //     'direction' => 'debit',
                        //     'debit_amount' => (float)$amount,
                        //     'overdraft_increase_amount' => (float)$remaining,
                        //     'overdraft_balance_before' => $odBefore,
                        //     'overdraft_balance_after' => (float)$runningOverdraftBalance[$savings->id],
                        // ]);
                        $remaining = 0;
                    } elseif ($available < $remaining) {

                        //partial available balance, debit what is available then the rest to overdraft GL if applicable
                        //partial available balance, debit what is available then the rest to overdraft GL if applicable
                        $debitFromSavings = $available;
                        $journalRows = array_merge($journalRows, $this->journalPair(
                            $savingsGl->control_gl,
                            'debit',
                            $debitFromSavings,
                            $secondLegCoaId,
                            $narration,
                            $description,
                            $journalDate,
                            $companyId,
                            $branchId,
                            $reference,
                            $linkId,
                            $linkType,
                            $instrumentNo,
                            $event,
                            $savings->id
                        ));

                        $remaining = round($remaining - $debitFromSavings, 2);
                        if (!empty($event['second_legs']) && $remaining > 0) {
                            throw new \RuntimeException('Cannot split multi-leg entry across multiple debit legs.');
                        }
                        if (!empty($savingsGl->overdraft_gl)) {
                            $projectedOverdraftBalance = max(0.0, (float)$runningOverdraftBalance[$savings->id]) + max(0.0, (float)$remaining);
                            $overdraftNarration = $narration . ' (Overdraft Balance: ' . number_format($projectedOverdraftBalance, 2, '.', ',') . ')';
                            $journalRows = array_merge($journalRows, $this->journalPair(
                                $savingsGl->overdraft_gl,
                                'debit',
                                $remaining,
                                $secondLegCoaId,
                                $overdraftNarration,
                                'Overdraft Debit',
                                $journalDate,
                                $companyId,
                                $branchId,
                                $reference,
                                $linkId,
                                $linkType,
                                $instrumentNo,
                                $event,
                                $savings->id
                            ));
                        }
                        $odBefore = (float)$runningOverdraftBalance[$savings->id];
                        $runningOverdraftBalance[$savings->id] += $remaining;
                        // \Log::info('SavingsLedger overdraft increased by debit (partial available balance).', [
                        //     'trace_tag' => 'HOLD_TRACK',
                        //     'savings_id' => (int)$savings->id,
                        //     'reference' => (string)$reference,
                        //     'direction' => 'debit',
                        //     'debit_amount' => (float)$amount,
                        //     'available_debited' => (float)$debitFromSavings,
                        //     'overdraft_increase_amount' => (float)$remaining,
                        //     'overdraft_balance_before' => $odBefore,
                        //     'overdraft_balance_after' => (float)$runningOverdraftBalance[$savings->id],
                        // ]);
                        $remaining = 0;
                    } else {

                        //full available balance covers the debit
                        //full available balance covers the debit
                        $debitFromSavings = $remaining;
                        $journalRows = array_merge($journalRows, $this->journalPair(
                            $savingsGl->control_gl,
                            'debit',
                            $remaining,
                            $secondLegCoaId,
                            $narration,
                            $description,
                            $journalDate,
                            $companyId,
                            $branchId,
                            $reference,
                            $linkId,
                            $linkType,
                            $instrumentNo,
                            $event,
                            $savings->id
                        ));
                        $remaining = 0;
                    }
                }

                if (!$skipSavingsUpdate && !$skipSavingsTransactions && $amount > 0) {
                    $runningAvailable[$savings->id] -= $amount;
                    $runningLedger[$savings->id] = max(0.0, $runningLedger[$savings->id] - $amount);

                    $event = $this->withEventJournalEntries($event, $journalRows, $journalStartIndex);
                    $savingsTxRows[] = $this->buildSavingsTxRow(
                        $savings,
                        'debit',
                        $amount,
                        $journalDate,
                        $nowTs,
                        $description,
                        $reference,
                        $companyId,
                        $branchId,
                        $runningAvailable[$savings->id],
                        $event
                    );
                }
            }
        }

        $savingsUpdates = [];
        foreach ($runningAvailable as $savingsId => $balance) {
            $savingsUpdates[$savingsId] = [
                'available_balance' => $balance,
                'ledger_balance' => $runningLedger[$savingsId],
                'overdraft_balance' => $runningOverdraftBalance[$savingsId],
                'overdraft_fees' => $runningOverdraftFees[$savingsId],
            ];
        }

        // Capture request-level lat/lon and stamp on debit rows (mobile-initiated only).
        $lat = null;
        $lon = null;
        if (!app()->runningInConsole() && !empty($savingsTxRows)) {
            try {
                $rawLat = request()->header('x-lat');
                $rawLon = request()->header('x-lon');
                if ($rawLat !== null && $rawLon !== null) {
                    $lat = (float) $rawLat;
                    $lon = (float) $rawLon;
                    if (($lat === 0.0 && $lon === 0.0) || $lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
                        $lat = null;
                        $lon = null;
                    }
                }
            } catch (\Throwable $e) {
                // No HTTP request context (e.g. queued job) — skip silently
            }
        }

        return [
            'journal_rows'          => $journalRows,
            'savings_tx_rows'       => $savingsTxRows,
            'savings_updates'       => $savingsUpdates,
            'repayment_updates'     => array_values($repaymentUpdatesById),
            'loan_past_due_updates' => array_values($loanPastDueUpdatesById),
            'loan_paid_updates'     => array_values($loanPaidUpdatesById),
            'lat'                   => $lat,
            'lon'                   => $lon,
        ];
    }

    private function withEventJournalEntries(array $event, array $journalRows, int $startIndex): array
    {
        $eventJournalRows = array_slice($journalRows, $startIndex);
        if (empty($eventJournalRows)) {
            return $event;
        }

        $data = [];
        $existingData = $event['data'] ?? null;
        if (is_array($existingData)) {
            $data = $existingData;
        } elseif (is_object($existingData)) {
            $data = (array) $existingData;
        } elseif (is_string($existingData) && $existingData !== '') {
            $decoded = json_decode($existingData, true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }

        $data['journal_entries'] = array_map(function (array $row) {
            return [
                'coa_id' => (int) ($row['coa_id'] ?? 0),
                'type' => (string) ($row['type'] ?? ''),
                'debit_amount' => (float) ($row['debit_amount'] ?? 0),
                'credit_amount' => (float) ($row['credit_amount'] ?? 0),
                'narration' => (string) ($row['narration'] ?? ''),
                'description' => (string) ($row['description'] ?? ''),
                'journal_date' => (string) ($row['journal_date'] ?? ''),
                'batch_ref' => (string) ($row['batch_ref'] ?? ($row['reference'] ?? '')),
                'link_id' => isset($row['link_id']) ? (int) $row['link_id'] : null,
                'link_type' => (string) ($row['link_type'] ?? ''),
            ];
        }, $eventJournalRows);

        $event['data'] = $data;

        return $event;
    }

    private function journalPair(
        int $coaId,
        string $type,
        float $amount,
        ?int $secondLegCoaId,
        string $narration,
        string $description,
        string $journalDate,
        int $companyId,
        int $branchId,
        string $batchRef,
        int $linkId,
        string $linkType,
        ?string $instrumentNo,
        array $event,
        int $paritySavingsId = 0
    ): array {

        $rows = [];
        $primaryRow = $this->journalRow(
            $coaId,
            $type,
            $amount,
            $narration,
            $description,
            $journalDate,
            $companyId,
            $branchId,
            $batchRef,
            $linkId,
            $linkType,
            $instrumentNo,
            $event
        );
        $primaryRow['savings_leg'] = true;
        $primaryRow['parity_savings_id'] = $paritySavingsId ?: (($linkType === 'savings') ? $linkId : 0);
        $rows[] = $primaryRow;

        if (!empty($event['second_legs']) && is_array($event['second_legs'])) {
            $totalDebit = $type === 'debit' ? $amount : 0.0;
            $totalCredit = $type === 'credit' ? $amount : 0.0;
            $legDebit = 0.0;
            $legCredit = 0.0;

            foreach ($event['second_legs'] as $leg) {
                $legCoaId = (int)($leg['coa_id'] ?? 0);
                if (!$legCoaId) {
                    continue;
                }
                $legAmount = isset($leg['amount']) ? (float)$leg['amount'] : $amount;
                if ($legAmount <= 0) {
                    continue;
                }
                $legType = $leg['type'] ?? ($type === 'debit' ? 'credit' : 'debit');
                if ($legType === 'debit') {
                    $legDebit += $legAmount;
                } else {
                    $legCredit += $legAmount;
                }
                $rows[] = $this->journalRow(
                    $legCoaId,
                    $legType,
                    $legAmount,
                    $narration,
                    $description,
                    $journalDate,
                    $companyId,
                    $branchId,
                    $batchRef,
                    $linkId,
                    $linkType,
                    $instrumentNo,
                    $event
                );
            }

            $totalDebit += $legDebit;
            $totalCredit += $legCredit;

            // dd($totalDebit, $totalCredit, $event['second_legs'], round($totalDebit, 2) !== round($totalCredit, 2));
            if (round($totalDebit, 2) !== round($totalCredit, 2)) {
                throw new \RuntimeException("Journal imbalance for multi-leg entry: debit {$totalDebit} != credit {$totalCredit}");
            }
        } elseif ($secondLegCoaId && empty($event['skip_second_leg'])) {
            $rows[] = $this->journalRow(
                $secondLegCoaId,
                $type === 'debit' ? 'credit' : 'debit',
                $amount,
                $narration,
                $description,
                $journalDate,
                $companyId,
                $branchId,
                $batchRef,
                $linkId,
                $linkType,
                $instrumentNo,
                $event
            );
        }

        return $rows;
    }

    private function journalRow(
        int $coaId,
        string $type,
        float $amount,
        string $narration,
        string $description,
        string $journalDate,
        int $companyId,
        int $branchId,
        string $batchRef,
        int $linkId,
        string $linkType,
        ?string $instrumentNo,
        array $event
    ): array {
        $descriptionWithSuffix = $description;
        if (!empty($event['description_suffix']) && strpos($descriptionWithSuffix, $event['description_suffix']) === false) {
            $descriptionWithSuffix .= $event['description_suffix'];
        }

        return [
            'coa_id' => $coaId,
            'narration' => $narration,
            'debit_amount' => $type === 'debit' ? $amount : 0,
            'credit_amount' => $type === 'credit' ? $amount : 0,
            'type' => $type,
            'journal_date' => $journalDate,
            'description' => $descriptionWithSuffix,
            'link_id' => $linkId,
            'link_type' => $linkType,
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'batch_ref' => $batchRef,
            'status' => $event['status'] ?? 'approved',
            'instrument_no' => $instrumentNo,
            'posted_by_user_id' => $event['posted_by_user_id'] ?? null,
            'posted_by_name' => $event['posted_by_name'] ?? null,
            'created_at' => $event['created_at'] ?? now(),
            'updated_at' => $event['updated_at'] ?? now(),
        ];
    }

    private function buildSavingsTxRow(
        object $savings,
        string $type,
        float $amount,
        string $transactionDate,
        string $nowTs,
        string $description,
        string $reference,
        int $companyId,
        int $branchId,
        float $balance,
        array $event
    ): array {
        if (is_string($transactionDate) && strlen($transactionDate) > 10) {
            $transactionDate = substr($transactionDate, 0, 10);
        }
        $transactionTime = date('H:i:s', strtotime($event['transaction_time'] ?? $nowTs));
        $txDescription = $event['tx_description'] ?? $description;
        $statusId = $event['status_id'] ?? 'successful';
        $createdAt = $event['created_at'] ?? $nowTs;
        $updatedAt = $event['updated_at'] ?? $nowTs;
        $receipt = $event['receipt'] ?? null;
        $data = $event['data'] ?? null;
        if (is_array($data) || is_object($data)) {
            $data = json_encode($data);
        }
        $txReference = $event['reference'] ?? $reference;
        $effectiveAt = $event['effective_at'] ?? trim($transactionDate . ' ' . $transactionTime);
        $amountSigned = $type === 'credit' ? $amount : -$amount;
        $data = $event['data'] ?? null;
        $data = $this->ensureSourceData($event, $data);

        return [
            'borrower_id' => $savings->borrower_id,
            'savings_id' => $savings->id,
            'transaction_type' => $type,
            'transaction_amount' => $amount,
            'transaction_date' => substr($nowTs, 0, 10),
            'financial_date' => $event['financial_date'] ?? $transactionDate,
            'transaction_time' => $transactionTime,
            'transaction_description' => $txDescription,
            'credit' => $type === 'credit' ? $amount : 0,
            'debit' => $type === 'debit' ? $amount : 0,
            'reference' => $txReference,
            'balance' => $balance,
            'balance_after' => $balance,
            'amount_signed' => $amountSigned,
            'effective_at' => $effectiveAt,
            'posted_at' => $event['posted_at'] ?? $nowTs,
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'status_id' => $statusId,
            'receipt' => $receipt,
            'staff_id' => $event['staff_id'] ?? null,
            'data' => $data,
            'comment' => $event['comment'] ?? null,
            'channel'  => $event['channel'] ?? $this->resolveChannel(),
            'category' => $event['category'] ?? null,
            'provider' => $event['provider'] ?? null,
            'session_id' => $event['session_id'] ?? null,
            'external_response' => isset($event['external_response'])
                ? (is_string($event['external_response']) ? $event['external_response'] : json_encode($event['external_response']))
                : null,
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
        ];
    }

    private function ensureSourceData(array $context, $existingData = null): ?string
    {
        $data = [];
        if (is_array($existingData)) {
            $data = $existingData;
        } elseif (is_object($existingData)) {
            $data = (array) $existingData;
        } elseif (is_string($existingData) && $existingData !== '') {
            $decoded = json_decode($existingData, true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }

        if (empty($data['source'])) {
            $data['source'] = $this->resolveTransactionSource($context);
        }

        $data = $this->normalizeSenderReceiver($data);

        return json_encode($data);
    }

    /**
     * Canonicalize sender/receiver info to the flat convention
     * (sender_name, sender_account, sender_bank, receiver_name, receiver_account, receiver_bank)
     * — mirrors rexmobileapp's SavingsLedgerService so both apps behave identically.
     */
    private function normalizeSenderReceiver(array $data): array
    {
        foreach (['sender', 'receiver'] as $party) {
            if (isset($data[$party]) && is_array($data[$party])) {
                $nested = $data[$party];
                $data["{$party}_name"]    = $data["{$party}_name"]    ?? ($nested['name'] ?? $nested['account_name'] ?? null);
                $data["{$party}_account"] = $data["{$party}_account"] ?? ($nested['account_number'] ?? $nested['account'] ?? null);
                $data["{$party}_bank"]    = $data["{$party}_bank"]    ?? ($nested['bank_name'] ?? $nested['bank'] ?? null);
                unset($data[$party]);
            }
        }

        return $data;
    }

    private function resolveTransactionSource(array $context): string
    {
        if (!empty($context['source']) && is_string($context['source'])) {
            return $context['source'];
        }

        if (!empty($context['staff_name']) && is_string($context['staff_name'])) {
            return trim($context['staff_name']);
        }

        if (!empty($context['posted_by_name']) && is_string($context['posted_by_name'])) {
            return trim($context['posted_by_name']);
        }

        if (!empty($context['staff_id'])) {
            $staffId = (int) $context['staff_id'];
            if (!isset($this->staffNameCache[$staffId])) {
                if (Schema::hasTable('users')) {
                    $user = User::query()->withoutGlobalScopes()->find($staffId);
                    $fullName = trim((string) (($user->first_name ?? '') . ' ' . ($user->last_name ?? '')));
                    $this->staffNameCache[$staffId] = $fullName !== '' ? $fullName : ($user->name ?? ("staff_{$staffId}"));
                } else {
                    $this->staffNameCache[$staffId] = "staff_{$staffId}";
                }
            }
            return $this->staffNameCache[$staffId];
        }

        if (!app()->runningInConsole() && request()->is('api/*')) {
            return 'api_triggered';
        }

        if (Auth::check()) {
            $user = Auth::user();
            $fullName = trim((string) (($user->first_name ?? '') . ' ' . ($user->last_name ?? '')));
            if ($fullName !== '') {
                return $fullName;
            }
            if (!empty($user->name)) {
                return (string) $user->name;
            }
        }

        return 'system';
    }

    private function formatJournalDescriptionSuffix(?string $loanAccountNumber, ?string $customerName): string
    {
        $loanAccountNumber = $loanAccountNumber ? trim($loanAccountNumber) : '';
        $customerName = $customerName ? trim($customerName) : '';

        if ($loanAccountNumber !== '' && $customerName !== '') {
            return ' | ' . $loanAccountNumber . ' / ' . $customerName;
        }
        if ($loanAccountNumber !== '') {
            return ' | ' . $loanAccountNumber;
        }
        if ($customerName !== '') {
            return ' | ' . $customerName;
        }
        return '';
    }

    private function formatLoanJournalSuffix(?Loan $loan, $borrowerNames): string
    {
        if (!$loan) {
            return '';
        }

        $loanAccountNumber = $loan->loan_account_number ?? null;
        $customerName = $loan->borrower_name ?? null;
        if (!$customerName && !empty($loan->borrower_id)) {
            $customerName = $borrowerNames->get($loan->borrower_id);
        }

        return $this->formatJournalDescriptionSuffix($loanAccountNumber, $customerName);
    }

    private function bulkUpdateSavings(array $updates, string $nowTs): void
    {
        if (empty($updates)) {
            return;
        }

        $ids = array_keys($updates);
        $casesAvail = [];
        $casesLedger = [];
        $casesOdBalance = [];
        $casesOdFees = [];

        foreach ($updates as $id => $values) {
            $id = (int)$id;
            $casesAvail[] = "WHEN {$id} THEN {$values['available_balance']}";
            $casesLedger[] = "WHEN {$id} THEN {$values['ledger_balance']}";
            $casesOdBalance[] = "WHEN {$id} THEN {$values['overdraft_balance']}";
            $casesOdFees[] = "WHEN {$id} THEN {$values['overdraft_fees']}";
        }

        $idsList = implode(',', $ids);
        $caseSqlAvail = "CASE id " . implode(' ', $casesAvail) . " END";
        $caseSqlLedger = "CASE id " . implode(' ', $casesLedger) . " END";
        $caseSqlOdBalance = "CASE id " . implode(' ', $casesOdBalance) . " END";
        $caseSqlOdFees = "CASE id " . implode(' ', $casesOdFees) . " END";

        DB::update("
            UPDATE savings
            SET available_balance = {$caseSqlAvail},
                ledger_balance = {$caseSqlLedger},
                overdraft_balance = {$caseSqlOdBalance},
                overdraft_fees = {$caseSqlOdFees},
                updated_at = ?
            WHERE id IN ({$idsList})
        ", [$nowTs]);
    }

    private function bulkUpdateRepayments(array $updates): void
    {
        if (empty($updates)) {
            return;
        }

        $ids = array_column($updates, 'id');
        $casesStatus = [];
        $casesAmount = [];
        $casesPaidInterest = [];
        $casesPaidPrincipal = [];

        foreach ($updates as $update) {
            $id = (int)$update['id'];
            $casesStatus[] = "WHEN {$id} THEN '{$update['status']}'";
            if (array_key_exists('total_amount_paid', $update)) {
                $casesAmount[] = "WHEN {$id} THEN {$update['total_amount_paid']}";
            }
            if (array_key_exists('paid_interest', $update)) {
                $casesPaidInterest[] = "WHEN {$id} THEN {$update['paid_interest']}";
            }
            if (array_key_exists('paid_principal', $update)) {
                $casesPaidPrincipal[] = "WHEN {$id} THEN {$update['paid_principal']}";
            }
        }

        $idsList = implode(',', $ids);
        $caseSqlStatus = "CASE id " . implode(' ', $casesStatus) . " END";
        $setFragments = [
            "status = {$caseSqlStatus}",
        ];
        if (!empty($casesAmount)) {
            $caseSqlAmount = "CASE id " . implode(' ', $casesAmount) . " END";
            $setFragments[] = "total_amount_paid = {$caseSqlAmount}";
        }
        if (!empty($casesPaidInterest)) {
            $caseSqlPaidInterest = "CASE id " . implode(' ', $casesPaidInterest) . " END";
            $setFragments[] = "paid_interest = {$caseSqlPaidInterest}";
        }
        if (!empty($casesPaidPrincipal)) {
            $caseSqlPaidPrincipal = "CASE id " . implode(' ', $casesPaidPrincipal) . " END";
            $setFragments[] = "paid_principal = {$caseSqlPaidPrincipal}";
        }
        $setFragments[] = "updated_at = ?";

        DB::update("
            UPDATE repayments
            SET " . implode(",\n                ", $setFragments) . "
            WHERE id IN ({$idsList})
        ", [now()]);
    }

    private function bulkUpdateLoanPastDue(array $updates): void
    {
        if (empty($updates)) {
            return;
        }

        $casesPrincipal = [];
        $casesInterest = [];
        $ids = [];

        foreach ($updates as $update) {
            $id = (int)$update['id'];
            $ids[] = $id;
            $principal = max(0.0, (float)($update['past_due_principal'] ?? 0));
            $interest = max(0.0, (float)($update['past_due_interest'] ?? 0));
            $casesPrincipal[] = "WHEN {$id} THEN {$principal}";
            $casesInterest[] = "WHEN {$id} THEN {$interest}";
        }

        $idsList = implode(',', array_unique($ids));
        $caseSqlPrincipal = "CASE id " . implode(' ', $casesPrincipal) . " END";
        $caseSqlInterest = "CASE id " . implode(' ', $casesInterest) . " END";

        \App\Models\Loan::withoutPastDueGuard(function () use ($caseSqlPrincipal, $caseSqlInterest, $idsList) {
            DB::update("
                UPDATE loans
                SET past_due_principal = {$caseSqlPrincipal},
                    past_due_interest = {$caseSqlInterest},
                    updated_at = ?
                WHERE id IN ({$idsList})
            ", [now()]);
        });
    }

    private function bulkUpdateLoanPaid(array $updates): void
    {
        if (empty($updates)) {
            return;
        }

        $ids              = [];
        $casesInterest    = [];
        $casesPrincipal   = [];

        foreach ($updates as $update) {
            $id = (int) $update['id'];
            $ids[] = $id;

            if (isset($update['paid_interest']) && $update['paid_interest'] > 0) {
                $delta = (float) $update['paid_interest'];
                $casesInterest[] = "WHEN {$id} THEN paid_interest + {$delta}";
            }

            if (isset($update['paid_principal']) && $update['paid_principal'] > 0) {
                $delta = (float) $update['paid_principal'];
                $casesPrincipal[] = "WHEN {$id} THEN paid_principal + {$delta}";
            }
        }

        if (empty($casesInterest) && empty($casesPrincipal)) {
            return;
        }

        $idsList     = implode(',', array_unique($ids));
        $setFragments = [];

        if (!empty($casesInterest)) {
            $setFragments[] = "paid_interest = CASE id " . implode(' ', $casesInterest) . " ELSE paid_interest END";
        }
        if (!empty($casesPrincipal)) {
            $setFragments[] = "paid_principal = CASE id " . implode(' ', $casesPrincipal) . " ELSE paid_principal END";
        }

        \App\Models\Loan::withoutPastDueGuard(function () use ($setFragments, $idsList) {
            DB::update("
                UPDATE loans
                SET " . implode(",\n                    ", $setFragments) . ",
                    updated_at = ?
                WHERE id IN ({$idsList})
            ", [now()]);
        });
    }

    private function getBusinessDate(int $companyId): string
    {
        if (!array_key_exists($companyId, $this->businessDateCache)) {
            $date = business_date($companyId);
            $this->businessDateCache[$companyId] = $date ? (string)$date : now()->toDateString();
        }

        return $this->businessDateCache[$companyId];
    }

    private function commitBatch(array $batch, array $context, array $journalRowsOverride = null): void
    {
        $nowTs = $context['now'] ?? $this->getBusinessDate($batch['company_id'] ?? 1) . ' ' . now()->toTimeString();
        $journalRows = $journalRowsOverride ?? $batch['journal_rows'];

        if (empty($context['allow_control_gl_drift'])) {
            $this->assertSavingsControlGlParity($batch, $journalRows);
        }

        // Stamp lat/lon on debit rows when a mobile location was captured.
        if (!empty($batch['lat']) && !empty($batch['lon']) && !empty($batch['savings_tx_rows'])) {
            foreach ($batch['savings_tx_rows'] as &$txRow) {
                if (($txRow['debit'] ?? 0) > 0) {
                    $txRow['latitude']  = $batch['lat'];
                    $txRow['longitude'] = $batch['lon'];
                }
            }
            unset($txRow);
        }

        if (!empty($batch['savings_tx_rows'])) {
            foreach (array_chunk($batch['savings_tx_rows'], 500) as $chunk) {
                SavingsTransaction::insert($chunk);
            }
        }
        

        if (!empty($batch['repayment_updates'])) {
            $this->bulkUpdateRepayments($batch['repayment_updates']);
            $this->syncScheduleCompletionFromRepaymentUpdates($batch['repayment_updates'], $nowTs);
        }

        if (!empty($batch['loan_past_due_updates'])) {
            $this->bulkUpdateLoanPastDue($batch['loan_past_due_updates']);
        }

        if (!empty($batch['loan_paid_updates'])) {
            $this->bulkUpdateLoanPaid($batch['loan_paid_updates']);
        }

        if (!empty($batch['savings_updates'])) {
            $this->bulkUpdateSavings($batch['savings_updates'], $nowTs);
        }
        

        if (!empty($journalRows)) {
            if (!empty($context['eod_prefix'])) {
                $journalRows = $this->prefixEodBatchRefsForRows($journalRows, $context);
            }
            app(JournalService::class)->post($journalRows);
        }
    }

    private function assertSavingsControlGlParity(array $batch, array $journalRows): void
    {
        $txRows = $batch['savings_tx_rows'] ?? [];
        if (empty($txRows)) {
            return;
        }

        // Step 1: sum debits and credits separately per savings_id from the tx rows
        $txDebitBySavings  = [];
        $txCreditBySavings = [];
        foreach ($txRows as $tx) {
            $savingsId = (int) ($tx['savings_id'] ?? 0);
            if ($savingsId <= 0) {
                continue;
            }
            $txDebitBySavings[$savingsId]  = ($txDebitBySavings[$savingsId]  ?? 0.0) + (float) ($tx['debit']  ?? 0);
            $txCreditBySavings[$savingsId] = ($txCreditBySavings[$savingsId] ?? 0.0) + (float) ($tx['credit'] ?? 0);
        }

        if (empty($txDebitBySavings) && empty($txCreditBySavings)) {
            return;
        }

        // Step 2: sum debits and credits separately per savings_id from the journal rows (savings leg only)
        $journalDebitBySavings  = [];
        $journalCreditBySavings = [];
        foreach ($journalRows as $row) {
            if (empty($row['savings_leg'])) {
                continue;
            }
            $savingsId = (int) ($row['parity_savings_id'] ?? 0);
            if ($savingsId <= 0) {
                continue;
            }
            $journalDebitBySavings[$savingsId]  = ($journalDebitBySavings[$savingsId]  ?? 0.0) + (float) ($row['debit_amount']  ?? 0);
            $journalCreditBySavings[$savingsId] = ($journalCreditBySavings[$savingsId] ?? 0.0) + (float) ($row['credit_amount'] ?? 0);
        }

        // Step 3: compare each side independently — debits vs debits, credits vs credits
        $violations = [];
        $allSavingsIds = array_unique(array_merge(array_keys($txDebitBySavings), array_keys($txCreditBySavings)));

        foreach ($allSavingsIds as $savingsId) {
            $txDebit  = (float) ($txDebitBySavings[$savingsId]  ?? 0.0);
            $txCredit = (float) ($txCreditBySavings[$savingsId] ?? 0.0);

            if ($txDebit > 0) {
                $journalDebit = (float) ($journalDebitBySavings[$savingsId] ?? 0.0);
                $diff = round($txDebit - $journalDebit, 2);
                if (abs($diff) > 0.01) {
                    $violations[] = [
                        'savings_id'    => $savingsId,
                        'side'          => 'debit',
                        'tx_total'      => round($txDebit, 2),
                        'journal_total' => round($journalDebit, 2),
                        'difference'    => $diff,
                    ];
                }
            }

            if ($txCredit > 0) {
                $journalCredit = (float) ($journalCreditBySavings[$savingsId] ?? 0.0);
                $diff = round($txCredit - $journalCredit, 2);
                if (abs($diff) > 0.01) {
                    $violations[] = [
                        'savings_id'    => $savingsId,
                        'side'          => 'credit',
                        'tx_total'      => round($txCredit, 2),
                        'journal_total' => round($journalCredit, 2),
                        'difference'    => $diff,
                    ];
                }
            }
        }

        if (!empty($violations)) {
            \Log::error('SavingsLedgerService: savings control GL parity violation.', [
                'violations' => $violations,
            ]);
            throw new \RuntimeException('Savings control GL parity check failed for this batch.');
        }
    }

    private function syncScheduleCompletionFromRepaymentUpdates(array $repaymentUpdates, string $nowTs): void
    {
        $approvedRepaymentIds = collect($repaymentUpdates)
            ->filter(function ($row) {
                return !empty($row['id']) && (($row['status'] ?? null) === 'approved');
            })
            ->pluck('id')
            ->map(function ($id) {
                return (int)$id;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($approvedRepaymentIds)) {
            return;
        }

        $scheduleIds = DB::table('repayments')
            ->whereIn('id', $approvedRepaymentIds)
            ->whereNotNull('schedule_id')
            ->where('schedule_id', '>', 0)
            ->pluck('schedule_id')
            ->map(function ($id) {
                return (int)$id;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($scheduleIds)) {
            return;
        }

        $scheduleIdsWithPendingHolds = DB::table('repayments')
            ->whereIn('schedule_id', $scheduleIds)
            ->whereIn('status', ['principal_hold', 'interest_hold'])
            ->pluck('schedule_id')
            ->map(function ($id) {
                return (int)$id;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        $scheduleIdsToComplete = array_values(array_diff($scheduleIds, $scheduleIdsWithPendingHolds));
        if (empty($scheduleIdsToComplete)) {
            return;
        }

        DB::table('schedules')
            ->whereIn('id', $scheduleIdsToComplete)
            ->update([
                'status' => 'completed',
                'updated_at' => $nowTs,
            ]);
    }

    private function prefixEodBatchRefsForRows(array $rows, array $context, string $fallback = '__ROW__'): array
    {
        if (empty($rows)) {
            return $rows;
        }

        $companyId = (int) ($context['eod_company_id'] ?? $context['company_id'] ?? ($rows[0]['company_id'] ?? 0));
        if ($companyId <= 0) {
            return $rows;
        }

        $module = (string) ($context['eod_module'] ?? 'GEN');
        $businessDate = (string) ($context['eod_business_date'] ?? $rows[0]['journal_date'] ?? now()->toDateString());

        foreach ($rows as $index => $row) {
            $original = (string) ($row['batch_ref'] ?? $row['reference'] ?? $row['link_id'] ?? $fallback);
            $rows[$index]['batch_ref'] = EodBatchRef::make($companyId, $businessDate, $module, $original);
        }

        return $rows;
    }

    private function resolveChannel(): string
    {
        if (app()->runningInConsole()) {
            return 'system';
        }
        return request()->attributes->get('x_channel', 'system');
    }
}
