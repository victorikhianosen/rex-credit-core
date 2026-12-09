<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\LoanCollectionExport;
use App\Models\Staff;
use App\Models\Schedule;
use App\Models\Loan;
use App\Models\LoanFee;
use App\Models\LoanProduct;
use App\Scopes\CompanyScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Traits\CalculatesScheduleDueAmount;

class CollectionController extends Controller
{
    use CalculatesScheduleDueAmount;

    public function edit_collection_sheet(Request $request, $loadId)
    {

        if($request->isMethod('post')) {
            // Handle form submission logic here
            // dd($request->all());

            $request->validate([
                'collection_idArray.*' => 'required|integer|exists:schedules,id',
                'collection_due_dateArray.*' => 'required|date_format:d/m/Y',
                'collection_principal_amountArray.*' => 'required',
                // etc...
            ]);

            $ids = $request->input('collection_idArray');
            $dueDates = $request->input('collection_due_dateArray');
            $principalAmounts = $request->input('collection_principal_amountArray');
            $interestAmounts = $request->input('collection_interest_amountArray');
            $penalties = $request->input('collection_penalty_amountArray');
            $dueAmounts = $request->input('collection_due_amountArray');
            $balances = $request->input('collection_principal_balance_amountArray');
            $descriptions = $request->input('collection_due_descriptionArray');
        
            // Handle dynamic fees (e.g., collection_fees_1_amountArray)
            $feeFields = collect($request->all())->filter(function ($value, $key) {
                return Str::startsWith($key, 'collection_fees_') && Str::endsWith($key, '_amountArray');
            });
        
            // dd($ids, $dueDates, $principalAmounts, $interestAmounts, $penalties, $dueAmounts, $balances, $descriptions, $feeFields->toArray());
            foreach ($ids as $index => $id) {
                $schedule = Schedule::find($id);
                if (!$schedule) continue;
        
                $schedule->repayment_date = Carbon::createFromFormat('d/m/Y', $dueDates[$index])->format('Y-m-d');
                $schedule->loan_amount = str_replace(',', '', $principalAmounts[$index]);
                $schedule->interest_repayment = str_replace(',', '', $interestAmounts[$index]);
                // $schedule->penalty_amount = str_replace(',', '', $penalties[$index]);
                $schedule->due_amount = str_replace(',', '', $dueAmounts[$index]);
                $schedule->principal_balance = str_replace(',', '', $balances[$index]);
                $schedule->status = $descriptions[$index];
        
                // Save dynamic fee fields
                // foreach ($feeFields as $key => $array) {
                //     preg_match('/collection_fees_(\d+)_amountArray/', $key, $matches);
                //     if (isset($matches[1])) {
                //         $feeId = $matches[1];
                //         $fieldName = "fees_{$feeId}_amount";
                //         $schedule->$fieldName = str_replace(',', '', $array[$index] ?? 0);
                //     }
                // }
                // dd($schedule);
                $schedule->save();
            }

            return back()->with('success', 'Schedules updated successfully!');
            // For example, you can validate and save the collection sheet data
            // return redirect()->route('collection_sheet_success');
        }


        // Retrieve the loan by ID
        $loan = Loan::with('schedules')->where('id',base64_decode($loadId))->first();
        // dd($loan);
        // Check if the loan exists
        if (!$loan) {
            return redirect()->back()->withErrors(['Loan not found']);
        }

        //get the loan fees
        $loanfees = LoanFee::where('deductable_fees', 0)
            ->where('company_id', auth()->user()->company_id)   
            ->get();

        // Pass the loan and other data to the view
        return view('collections.edit_collection_sheet', compact('loan', 'loanfees'));
        

    }

    public function merge_collection_sheet_schedules(Request $request, $loanId)
    {
        $decodedLoanId = base64_decode($loanId, true);
        if ($decodedLoanId === false || !is_numeric($decodedLoanId)) {
            return back()->withErrors(['merge_target_schedule_id' => 'Invalid loan reference supplied.']);
        }

        $loan = Loan::withoutGlobalScope(CompanyScope::class)->with('schedules')->find($decodedLoanId);
        if (!$loan) {
            return back()->withErrors(['merge_target_schedule_id' => 'Loan not found.']);
        }

        if (!auth()->check() || (int) $loan->company_id !== (int) auth()->user()->company_id) {
            abort(403, 'Unauthorized to update this loan schedule.');
        }

        $validated = $request->validate([
            'merge_schedule_ids' => ['required', 'array', 'min:1'],
            'merge_schedule_ids.*' => ['integer', 'distinct'],
            'merge_target_schedule_id' => ['required', 'integer'],
        ], [
            'merge_schedule_ids.required' => 'Please select at least one schedule to collapse.',
            'merge_target_schedule_id.required' => 'Please select a target schedule to merge into.',
        ]);

        $sourceIds = array_values(array_unique(array_map('intval', $validated['merge_schedule_ids'])));
        $targetId = (int) $validated['merge_target_schedule_id'];

        if (in_array($targetId, $sourceIds, true)) {
            return back()->withErrors([
                'merge_target_schedule_id' => 'Target schedule cannot be part of the selected schedules to collapse.',
            ])->withInput();
        }

        $loanScheduleIds = $loan->schedules->pluck('id')->map(fn($id) => (int) $id)->all();
        $invalidSource = array_diff($sourceIds, $loanScheduleIds);
        if (!empty($invalidSource) || !in_array($targetId, $loanScheduleIds, true)) {
            return back()->withErrors([
                'merge_target_schedule_id' => 'Selected schedules are invalid for this loan.',
            ])->withInput();
        }

        $target = Schedule::where('loan_id', $loan->id)->where('id', $targetId)->first();
        $sources = Schedule::where('loan_id', $loan->id)->whereIn('id', $sourceIds)->get();

        if (!$target || $sources->count() !== count($sourceIds)) {
            return back()->withErrors([
                'merge_target_schedule_id' => 'Unable to resolve selected schedules for this loan.',
            ])->withInput();
        }

        if (strtolower((string) $target->status) === 'completed') {
            return back()->withErrors([
                'merge_target_schedule_id' => 'Completed schedules cannot be used as merge targets.',
            ])->withInput();
        }

        if ($sources->contains(fn($s) => strtolower((string) $s->status) === 'completed')) {
            return back()->withErrors([
                'merge_schedule_ids' => 'Completed schedules cannot be collapsed.',
            ])->withInput();
        }

        $principalBefore = (float) Schedule::where('loan_id', $loan->id)->sum('loan_amount');
        $interestBefore = (float) Schedule::where('loan_id', $loan->id)->sum('interest_repayment');

        DB::transaction(function () use ($sources, $target, $loan): void {
            $principalToMerge = (float) $sources->sum('loan_amount');
            $interestToMerge = (float) $sources->sum('interest_repayment');

            $target->loan_amount = round(((float) $target->loan_amount) + $principalToMerge, 2);
            $target->interest_repayment = round(((float) $target->interest_repayment) + $interestToMerge, 2);
            $target->due_amount = $this->calculateScheduleDueAmount($target);
            $target->save();

            foreach ($sources as $source) {
                $source->loan_amount = 0;
                $source->interest_repayment = 0;
                $source->due_amount = $this->calculateScheduleDueAmount($source);
                $source->save();
            }

            $orderedSchedules = Schedule::where('loan_id', $loan->id)
                ->orderBy('repayment_date')
                ->orderBy('id')
                ->get();

            $totalPrincipal = round((float) $orderedSchedules->sum('loan_amount'), 2);
            $runningPrincipal = 0.0;
            foreach ($orderedSchedules as $schedule) {
                $runningPrincipal = round($runningPrincipal + (float) $schedule->loan_amount, 2);
                $schedule->principal_balance = round(max(0, $totalPrincipal - $runningPrincipal), 2);
                $schedule->save();
            }
        });

        $principalAfter = (float) Schedule::where('loan_id', $loan->id)->sum('loan_amount');
        $interestAfter = (float) Schedule::where('loan_id', $loan->id)->sum('interest_repayment');

        if (round($principalBefore, 2) !== round($principalAfter, 2) || round($interestBefore, 2) !== round($interestAfter, 2)) {
            return back()->withErrors([
                'merge_target_schedule_id' => 'Merge validation failed: loan totals changed unexpectedly.',
            ]);
        }

        return back()->with('success', 'Repayment schedules collapsed successfully.');
    }

    public function restructure_schedule(Request $request, $loanId): \Illuminate\Http\RedirectResponse
    {
        $decodedLoanId = base64_decode($loanId, true);
        if ($decodedLoanId === false || !is_numeric($decodedLoanId)) {
            return back()->withErrors(['mode' => 'Invalid loan reference.']);
        }

        $loan = Loan::withoutGlobalScope(CompanyScope::class)->find($decodedLoanId);
        if (!$loan) {
            return back()->withErrors(['mode' => 'Loan not found.']);
        }

        if (!auth()->check() || (int) $loan->company_id !== (int) auth()->user()->company_id) {
            abort(403);
        }

        $request->validate([
            'mode' => ['required', 'in:monthly,quarterly,lump_sum'],
        ]);

        $mode = $request->input('mode');

        // Load all schedules ordered by date — all are touched regardless of status
        $schedules = Schedule::where('loan_id', $loan->id)
            ->orderBy('repayment_date')
            ->orderBy('id')
            ->get();

        if ($schedules->isEmpty()) {
            return back()->withErrors(['mode' => 'No schedules found for this loan.']);
        }

        // Use the loan's own fields as the authoritative totals — schedule sums can be
        // stale if a previous restructure ran with bad values.
        $loanPrincipal = round((float) $loan->loan_amount, 2);
        $loanInterest  = round((float) $loan->interest_amount, 2);

        DB::transaction(function () use ($schedules, $loanPrincipal, $loanInterest, $mode): void {
            match ($mode) {
                'monthly'   => $this->applyMonthlyRestructure($schedules, $loanPrincipal, $loanInterest),
                'quarterly' => $this->applyQuarterlyRestructure($schedules, $loanPrincipal, $loanInterest),
                'lump_sum'  => $this->applyLumpSumRestructure($schedules, $loanPrincipal, $loanInterest),
            };

            // Recalculate principal_balance running total using the loan's authoritative principal
            $runningPrincipal = 0.0;
            foreach ($schedules as $schedule) {
                $runningPrincipal            = round($runningPrincipal + (float) $schedule->loan_amount, 2);
                $schedule->principal_balance = round(max(0.0, $loanPrincipal - $runningPrincipal), 2);
                $schedule->save();
            }
        });

        return back()->with('success', ucfirst(str_replace('_', ' ', $mode)) . ' restructure applied successfully.');
    }

    private function applyMonthlyRestructure(
        \Illuminate\Support\Collection $schedules,
        float $totalPrincipal,
        float $totalInterest
    ): void {
        $count         = $schedules->count();
        $principalEach = round($totalPrincipal / $count, 2);
        $interestEach  = round($totalInterest  / $count, 2);
        $principalUsed = 0.0;
        $interestUsed  = 0.0;

        foreach ($schedules as $index => $schedule) {
            $isLast = ($index === $count - 1);

            $p = $isLast ? round($totalPrincipal - $principalUsed, 2) : $principalEach;
            $i = $isLast ? round($totalInterest  - $interestUsed,  2) : $interestEach;

            $schedule->loan_amount        = $p;
            $schedule->interest_repayment = $i;
            $schedule->due_amount         = round($p + $i, 2);

            $principalUsed = round($principalUsed + $p, 2);
            $interestUsed  = round($interestUsed  + $i, 2);
        }
    }

    private function applyQuarterlyRestructure(
        \Illuminate\Support\Collection $schedules,
        float $totalPrincipal,
        float $totalInterest
    ): void {
        $chunks    = $schedules->chunk(3);
        $numGroups = $chunks->count();

        $principalPerGroup = round($totalPrincipal / $numGroups, 2);
        $interestPerGroup  = round($totalInterest  / $numGroups, 2);
        $principalUsed     = 0.0;
        $interestUsed      = 0.0;

        foreach ($chunks as $groupIndex => $group) {
            $group       = $group->values();
            $lastSlot    = $group->count() - 1;
            $isLastGroup = ($groupIndex === $numGroups - 1);

            for ($i = 0; $i < $lastSlot; $i++) {
                $s = $group->get($i);
                $s->loan_amount        = 0;
                $s->interest_repayment = 0;
                $s->due_amount         = 0;
            }

            $p = $isLastGroup ? round($totalPrincipal - $principalUsed, 2) : $principalPerGroup;
            $q = $isLastGroup ? round($totalInterest  - $interestUsed,  2) : $interestPerGroup;

            $principalUsed = round($principalUsed + $p, 2);
            $interestUsed  = round($interestUsed  + $q, 2);

            $payment = $group->get($lastSlot);
            $payment->loan_amount        = $p;
            $payment->interest_repayment = $q;
            $payment->due_amount         = round($p + $q, 2);
        }
    }

    private function applyLumpSumRestructure(
        \Illuminate\Support\Collection $schedules,
        float $totalPrincipal,
        float $totalInterest
    ): void {
        $last = $schedules->last();

        foreach ($schedules as $schedule) {
            if ($schedule->id === $last->id) {
                $schedule->loan_amount        = $totalPrincipal;
                $schedule->interest_repayment = $totalInterest;
                $schedule->due_amount         = round($totalPrincipal + $totalInterest, 2);
            } else {
                $schedule->loan_amount        = 0;
                $schedule->interest_repayment = 0;
                $schedule->due_amount         = 0;
            }
        }
    }


    public function downloadAdjustmentTemplate(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return response()->stream(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['loan_account_no', 'starting_installment', 'no_of_installment', 'destination_installment']);
            fclose($handle);
        }, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="schedule_adjustment_template.csv"',
        ]);
    }

    public function bulkAdjustFromCsv(Request $request, string $loanId): \Illuminate\Http\RedirectResponse
    {
        $decodedLoanId = base64_decode($loanId, true);
        if ($decodedLoanId === false || !is_numeric($decodedLoanId)) {
            return back()->withErrors(['csv_file' => 'Invalid loan reference.']);
        }

        $contextLoan = Loan::withoutGlobalScope(CompanyScope::class)->find($decodedLoanId);
        if (!$contextLoan) {
            return back()->withErrors(['csv_file' => 'Loan not found.']);
        }

        if (!auth()->check() || (int) $contextLoan->company_id !== (int) auth()->user()->company_id) {
            abort(403);
        }

        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        fgetcsv($handle); // skip header

        $rows = [];
        $rowNumber = 1;
        while (($line = fgetcsv($handle)) !== false) {
            $rowNumber++;
            if (count(array_filter($line, fn($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            if (count($line) < 4) {
                $rows[] = ['row' => $rowNumber, '_error' => 'Row has fewer than 4 columns.'];
                continue;
            }
            $rows[] = [
                'row'                    => $rowNumber,
                'loan_account_no'        => trim($line[0]),
                'starting_installment'   => trim($line[1]),
                'no_of_installment'      => trim($line[2]),
                'destination_installment' => strtolower(trim($line[3])),
            ];
        }
        fclose($handle);

        if (empty($rows)) {
            return back()->withErrors(['csv_file' => 'CSV contains no data rows.']);
        }

        $companyId   = (int) auth()->user()->company_id;
        $loanCache      = [];
        $schedulesCache = [];
        $errors = [];

        foreach ($rows as $row) {
            $rowLabel = "Row {$row['row']}";

            if (isset($row['_error'])) {
                $errors[$rowLabel][] = $row['_error'];
                continue;
            }

            $accountNo = $row['loan_account_no'];
            $startRaw  = $row['starting_installment'];
            $countRaw  = $row['no_of_installment'];
            $dest      = $row['destination_installment'];

            if (!ctype_digit((string) $startRaw) || (int) $startRaw < 1) {
                $errors[$rowLabel][] = 'starting_installment must be a positive integer.';
            }
            if (!ctype_digit((string) $countRaw) || (int) $countRaw < 1) {
                $errors[$rowLabel][] = 'no_of_installment must be a positive integer.';
            }
            if ($dest !== 'last' && (!ctype_digit((string) $dest) || (int) $dest < 1)) {
                $errors[$rowLabel][] = "destination_installment must be a positive integer or 'last'.";
            }
            if (isset($errors[$rowLabel])) {
                continue;
            }

            $starting = (int) $startRaw;
            $count    = (int) $countRaw;
            $endPos   = $starting + $count - 1;

            if (!isset($loanCache[$accountNo])) {
                $loanCache[$accountNo] = Loan::withoutGlobalScope(CompanyScope::class)
                    ->where('loan_account_number', $accountNo)
                    ->where('company_id', $companyId)
                    ->first();
            }
            
            $loan = $loanCache[$accountNo];

            if (!$loan) {
                $errors[$rowLabel][] = "Loan account number '{$accountNo}' not found.";
                continue;
            }

            if (!isset($schedulesCache[$accountNo])) {
                $schedulesCache[$accountNo] = Schedule::where('loan_id', $loan->id)
                    ->whereNull('deleted_at')
                    ->orderBy('repayment_date')
                    ->orderBy('id')
                    ->get();
            }
            $schedules     = $schedulesCache[$accountNo];
            $totalSchedules = $schedules->count();
            $destPos        = $dest === 'last' ? $totalSchedules : (int) $dest;

            if ($endPos > $totalSchedules) {
                $errors[$rowLabel][] = "Source range {$starting}–{$endPos} exceeds loan's {$totalSchedules} schedules.";
                continue;
            }
            if ($destPos < 1 || $destPos > $totalSchedules) {
                $errors[$rowLabel][] = "destination_installment {$destPos} is out of range (1–{$totalSchedules}).";
                continue;
            }
            if ($destPos >= $starting && $destPos <= $endPos) {
                $errors[$rowLabel][] = "destination_installment {$destPos} overlaps with source range ({$starting}–{$endPos}).";
                continue;
            }

            for ($pos = $starting; $pos <= $endPos; $pos++) {
                $s = $schedules->get($pos - 1);
                if ($s && strtolower((string) $s->status) === 'completed') {
                    $errors[$rowLabel][] = "Schedule at position {$pos} is completed and cannot be zeroed.";
                }
            }
            $destSchedule = $schedules->get($destPos - 1);
            if ($destSchedule && strtolower((string) $destSchedule->status) === 'completed') {
                $errors[$rowLabel][] = "Destination schedule at position {$destPos} is completed.";
            }
        }

        if (!empty($errors)) {
            return back()->with('bulk_adjust_errors', $errors);
        }

        $grouped          = collect($rows)->groupBy('loan_account_no');
        $processingErrors = [];
        $successCount     = 0;

        foreach ($grouped as $accountNo => $loanRows) {
            $loan = $loanCache[$accountNo];

            try {
                DB::transaction(function () use ($loan, $loanRows): void {
                    $allSchedules   = Schedule::where('loan_id', $loan->id)
                        ->whereNull('deleted_at')
                        ->orderBy('repayment_date')
                        ->orderBy('id')
                        ->get();

                    $totalSchedules  = $allSchedules->count();
                    $principalBefore = round((float) $allSchedules->sum('loan_amount'), 2);
                    $interestBefore  = round((float) $allSchedules->sum('interest_repayment'), 2);

                    foreach ($loanRows as $row) {
                        $starting = (int) $row['starting_installment'];
                        $count    = (int) $row['no_of_installment'];
                        $dest     = $row['destination_installment'];
                        $destPos  = $dest === 'last' ? $totalSchedules : (int) $dest;
                        $endPos   = $starting + $count - 1;

                        // Re-fetch so each row sees the previous row's saves
                        $schedules = Schedule::where('loan_id', $loan->id)
                            ->whereNull('deleted_at')
                            ->orderBy('repayment_date')
                            ->orderBy('id')
                            ->get();

                        $principalToAdd = 0.0;
                        $interestToAdd  = 0.0;

                        for ($pos = $starting; $pos <= $endPos; $pos++) {
                            $source = $schedules->get($pos - 1);
                            if (!$source) {
                                continue;
                            }
                            $principalToAdd += (float) $source->loan_amount;
                            $interestToAdd  += (float) $source->interest_repayment;

                            $source->loan_amount        = 0;
                            $source->interest_repayment = 0;
                            $source->due_amount         = $this->calculateScheduleDueAmount($source);
                            $source->save();
                        }

                        $destination = $schedules->get($destPos - 1);
                        if ($destination) {
                            $destination->loan_amount        = round((float) $destination->loan_amount + $principalToAdd, 2);
                            $destination->interest_repayment = round((float) $destination->interest_repayment + $interestToAdd, 2);
                            $destination->due_amount         = $this->calculateScheduleDueAmount($destination);
                            $destination->save();
                        }
                    }

                    // Recalculate principal_balance running total
                    $finalSchedules = Schedule::where('loan_id', $loan->id)
                        ->whereNull('deleted_at')
                        ->orderBy('repayment_date')
                        ->orderBy('id')
                        ->get();

                    $totalPrincipal   = round((float) $finalSchedules->sum('loan_amount'), 2);
                    $runningPrincipal = 0.0;
                    foreach ($finalSchedules as $s) {
                        $runningPrincipal  = round($runningPrincipal + (float) $s->loan_amount, 2);
                        $s->principal_balance = round(max(0.0, $totalPrincipal - $runningPrincipal), 2);
                        $s->save();
                    }

                    // Invariant guard
                    $principalAfter = round((float) $finalSchedules->sum('loan_amount'), 2);
                    $interestAfter  = round((float) $finalSchedules->sum('interest_repayment'), 2);

                    if ($principalBefore !== $principalAfter || $interestBefore !== $interestAfter) {
                        throw new \RuntimeException(
                            "Invariant violation for {$loan->loan_account_number}: " .
                            "principal {$principalBefore}→{$principalAfter}, " .
                            "interest {$interestBefore}→{$interestAfter}."
                        );
                    }
                });

                $successCount++;
            } catch (\Exception $e) {
                $processingErrors[$accountNo] = $e->getMessage();
            }
        }

        if (!empty($processingErrors)) {
            return back()->with('bulk_adjust_errors', $processingErrors);
        }

        return back()->with('success', "Bulk schedule adjustment applied to {$successCount} loan(s).");
    }

    public function manage_daily_collection_sheet(Request $request)
    {
        
        $message = '';

        if ($request->has('view_daily_collection') && $request->get('view_daily_collection') == 1) {
            $message = 'view_daily_collection';
        } elseif ($request->has('view_missed_repayments_sheet') && $request->get('view_missed_repayments_sheet') == 1) {
            $message = 'view_missed_repayments_sheet';
        } elseif ($request->has('view_past_maturity_date') && $request->get('view_past_maturity_date') == 1) {
            $message = 'view_past_maturity_date';
        }

        $staffs = Staff::all();
        // dd($staffs);

        // Retrieve all loan products from the LoanProduct model
        $loanProducts = LoanProduct::all();

        // Pass the message to the view
        return view('collections.manage_daily_collection_sheet', compact('message','staffs','loanProducts'));
    }


    public function viewCollectionSheetTemplate(Request $request)
    {
        // dd($request->all());
        // Validate input
        $request->validate([
            'show_columns' => 'required|array',
        ]);

        // Retrieve selected columns
        $columns = $request->show_columns;

        // Convert date inputs to Carbon instances
        $fromCollectionDate = $request->input('from_collection_date')
            ? Carbon::createFromFormat('d/m/Y', $request->input('from_collection_date'))->startOfDay()
            : null;
        $toCollectionDate = $request->input('to_collection_date')
            ? Carbon::createFromFormat('d/m/Y', $request->input('to_collection_date'))->endOfDay()
            : null;

        // Base query for schedules
        $query = Schedule::with(['loan', 'loan.borrower'])
        ->where('company_id', auth()->user()->company_id); // Assuming company_id filter from authenticated user

        // Apply view filters
        if ($request->input('view_daily_collection')) {
            $query->whereDate('repayment_date', Carbon::today());
        } elseif ($request->input('view_missed_repayments')) {
            $query->where('status', 'pending')
                ->whereDate('repayment_date', '<', $toCollectionDate); // Missed repayments up to the selected date
        } elseif ($request->input('view_past_maturity_date')) {
            $query->whereHas('loan', function ($loanQuery) {
                $loanQuery->whereDate('maturity_date', '<', Carbon::today())
                ->where('principal_balance', '>', 0);
            });
        }

        // Apply other optional filters from payload
        if ($request->filled('loan_product_id')) {
            $query->whereHas('loan', function ($loanQuery) use ($request) {
                $loanQuery->where('loan_product_id', $request->input('loan_product_id'));
            });
        }

        if ($request->filled('group_id')) {
            $query->whereHas('loan.borrower.groupMembers', function ($groupMemberQuery) use ($request) {
                $groupMemberQuery->where('group_id', $request->input('group_id'));
            });
        }

        if ($fromCollectionDate && $toCollectionDate) {
            $query->whereBetween('repayment_date', [$fromCollectionDate, $toCollectionDate]);
        }

        if ($request->filled('collector_access_id')) {
            $query->whereHas('repayments', function ($repaymentQuery) use ($request) {
                $repaymentQuery->where('collected_by', $request->input('collector_access_id'));
            });
        }

        // if ($request->filled('loan_type')) {
        //     $query->whereHas('loan', function ($loanQuery) use ($request) {
        //         $loanQuery->where('loan_type', $request->input('loan_type'));
        //     });
        // }

        // Execute and return the results
        $collectionSheet = $query->get();


    
      
        // dd($request->all(), $collectionSheet);
       
        $loanRepaymentsTransformed = $collectionSheet->map(function ($schedule, $i=1) {
            $loan = $schedule->loan; // Get the related loan
            $borrower = $loan ? $loan->borrower : null; //

            return [
                'number' => ++$i, // Or any other identifier
                'full_name' => $borrower ? $borrower->first_name . ' ' . $borrower->last_name : null,
                'loan_number' => $loan ? $loan->application_id : null,
                'principal' => $schedule->loan_amount,
                'interest' => $schedule->interest_repayment,
                'fees' => $loan->fees_amount,
                'penalty' => $loan->penalty_amount,
                'past_due' => $loan->past_due,
                'amortization_due' => $loan->amortization_due,
                'pending_due' => $loan->total_outstanding_amount,
                'due_date' => $schedule->repayment_date,
                'business_name' => $borrower ? $borrower->business_name : null,
                'address' => $borrower ? $borrower->address : null,
                'mobile' => $borrower ? $borrower->phone : null,
                'landline' => $borrower ? $borrower->phone : null,
                'email_address' => $borrower ? $borrower->email : null,
                'maturity_due' => $schedule->maturity_due,
                'days_past_due' => $loan->days_past_due,
                'past_due_30days' => $loan->past_due,
                'loan_balance' => $loan->principal_balance,
                'loan_product_name' => $loan ? $loan->loan_product : null,
                'principal_released' => $loan->loan_release_date,
                'last_repayment' => $loan->last_repayment,
                'loan_status' => $loan ? $loan->loan_status : null,
                'borrower_create_date' => $borrower ? $borrower->created_at : null,
                'savings_balance_cumulative' => null, // $borrower ? $borrower->savings_balance_cumulative : null,
                'savings_balance_individual' => null, //$borrower ? $borrower->savings_balance_individual : null,
                'last_comment' => null, //$borrower ? $borrower->last_comment : null,
                'group_name' =>  null, //$borrower ? $borrower->group_name : null,
                'borrower_first_name' => $borrower ? $borrower->first_name : null,
                'borrower_last_name' => $borrower ? $borrower->last_name : null,
                'borrower_zipcode' => $borrower ? $borrower->zipcode : null,
                'borrower_province' => null, //$borrower ? $borrower->province : null,
                'borrower_city' => $borrower ? $borrower->city : null,
                'loan_officer' => $loan ? $loan->loan_officer : null,
            ];
        });

        if($loanRepaymentsTransformed->isEmpty()){
            return back()->withErrors(['No records found!']);
        } 
    
    

        // Determine the output format
        switch ($request->submit) {
            case 'print':

                $pdf = Pdf::loadView('collections.loan_collection_sheet_pdf', [
                    'loanRepayments' => $loanRepaymentsTransformed,
                    'columns' => $columns,
                ])
                ->setOptions(['orientation' => 'landscape']); // Set orientation to landscape

                // Stream the PDF to the browser
                return $pdf->stream('collection_sheet.pdf');

            case 'excel':
                return Excel::download(new LoanCollectionExport($loanRepaymentsTransformed, $columns), 'collection_sheet.xlsx');
            case 'csv':
                return Excel::download(new LoanCollectionExport($loanRepaymentsTransformed, $columns), 'collection_sheet.csv', \Maatwebsite\Excel\Excel::CSV);
            case 'add_bulk_repayments':
                // Redirect to bulk repayments page with data
                return redirect()->route('add_bulk_repayments', ['data' => $loanRepaymentsTransformed]);
            case 'add_bulk_transactions':
                // Redirect to bulk transactions page with data
                return redirect()->route('add_bulk_transactions', ['data' => $loanRepaymentsTransformed]);
            default:
                return back()->withErrors(['Invalid submission option']);
        }
    }

    public function processCollectionSheet(Request $request)
    {
        // Get selected columns
        $selectedColumns = $request->input('show_columns', []);

        // Fetch loan repayments data based on due dates
        $loanRepayments = Schedule::where('due_date', '<=', now())->get();

        // Prepare data for the view
        $data = $loanRepayments->map(function ($repayment) use ($selectedColumns) {
            return collect($repayment->toArray())->only($selectedColumns)->toArray();
        });

        // Return view with data
        return view('loan_collection_sheet', [
            'data' => $data,
            'selectedColumns' => $selectedColumns
        ]);
    }

    public function downloadCSV(Request $request)
    {
        $selectedColumns = $request->input('show_columns', []);
        $loanRepayments = Schedule::where('due_date', '<=', now())->get();
        $data = $loanRepayments->map(function ($repayment) use ($selectedColumns) {
            return collect($repayment->toArray())->only($selectedColumns)->toArray();
        });

        $csvData = implode(',', $selectedColumns) . "\n";
        foreach ($data as $row) {
            $csvData .= implode(',', array_map(function ($value) {
                return '"' . str_replace('"', '""', $value) . '"';
            }, $row)) . "\n";
        }

        return response($csvData)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="loan_collection_sheet.csv"');
    }

    public function downloadExcel(Request $request)
    {
        $selectedColumns = $request->input('show_columns', []);
        return Excel::download(new LoanCollectionExport($selectedColumns), 'loan_collection_sheet.xlsx');
    }

    public function printSheet(Request $request)
    {
        $selectedColumns = $request->input('show_columns', []);
        $loanRepayments = Schedule::where('due_date', '<=', now())->get();
        $data = $loanRepayments->map(function ($repayment) use ($selectedColumns) {
            return collect($repayment->toArray())->only($selectedColumns)->toArray();
        });

        $pdf = PDF::loadView('loan_collection_sheet_pdf', [
            'data' => $data,
            'selectedColumns' => $selectedColumns
        ]);

        return $pdf->download('loan_collection_sheet.pdf');
    }
}
