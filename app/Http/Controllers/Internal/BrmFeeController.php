<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\BusinessApplication;
use App\Models\CommissionEntry;
use App\Models\Role;
use App\Models\Savings;
use App\Models\SavingsProductFee;
use App\Models\Staff;
use App\Services\SavingsLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BrmFeeController extends Controller
{
    /**
     * GET /api/internal/brm/caution-fee-amount?savings_product_id=X[&merchant_savings_id=Y]
     * Returns the active caution fee config for a savings product so BRM
     * can show the amount in the confirmation modal before charging.
     * If merchant_savings_id is supplied, a fee assigned directly to that
     * merchant's borrower takes precedence over the product's fee.
     */
    public function cautionFeeAmount(Request $request): JsonResponse
    {
        Log::info($request->all());
        $savingsProductId = $request->integer('savings_product_id');
        $merchantSavingsId = $request->integer('merchant_savings_id');

        $borrowerId = $merchantSavingsId
            ? Savings::withoutGlobalScopes()->where('id', $merchantSavingsId)->value('borrower_id')
            : null;

        $fee = $borrowerId
            ? SavingsProductFee::resolveBySlugFor($savingsProductId, $borrowerId, 'caution-fee')
            : SavingsProductFee::where('savings_product_id', $savingsProductId)
                ->where('slug', 'caution-fee')
                ->where('is_active', true)
                ->first(['fee_value', 'fee_type', 'name', 'cap_amount']);


        if (! $fee) {
            return response()->json(['error' => 'No active caution fee configured for this savings product'], 404);
        }

        return response()->json([
            'fee_value'  => (float) $fee->fee_value,
            'fee_type'   => $fee->fee_type,
            'name'       => $fee->name,
            'cap_amount' => $fee->cap_amount ? (float) $fee->cap_amount : null,
        ]);
    }

    /**
     * POST /api/internal/brm/terminal-activation-fee
     * Debits the merchant's savings account for the caution fee, accumulates
     * BRM commission in commission_entries, credits the company income GL,
     * and marks the business application caution_fee_paid = true.
     */
    public function terminalActivationFee(Request $request): JsonResponse
    {
        $data = $request->validate([
            'merchant_savings_id'     => 'required|integer',
            'brm_borrower_id'         => 'required|integer',
            'commission_amount'       => 'required|numeric|min:0',
            'business_application_id' => 'required|integer',
            'terminal_tag'            => 'nullable|string|max:100',
            'reference'               => 'required|string|max:100',
        ]);

        // Idempotency — if this reference was already processed, return success without re-processing
        $alreadyProcessed = DB::table('savings_transactions')
            ->where('reference', $data['reference'])
            ->where('category', 'caution_fee')
            ->exists();

        if ($alreadyProcessed) {
            return response()->json(['success' => true, 'idempotent' => true]);
        }

        $savings = Savings::withoutGlobalScopes()->find($data['merchant_savings_id']);
        if (! $savings) {
            return response()->json(['error' => 'Merchant savings account not found'], 404);
        }

        // Resolve caution fee from savings_product_fees using slug — a fee assigned
        // directly to this merchant's borrower takes precedence over the product's fee.
        $fee = SavingsProductFee::resolveBySlugFor($savings->savings_product_id, $savings->borrower_id, 'caution-fee');

        if (! $fee) {
            return response()->json(['error' => 'No active caution fee configured for this savings product'], 422);
        }

        if (! $fee->income_gl_id) {
            return response()->json(['error' => 'Caution fee has no income GL configured'], 422);
        }

        $feeAmount        = (float) $fee->fee_value;
        $commissionAmount = min((float) $data['commission_amount'], $feeAmount);
        $companyAmount    = round($feeAmount - $commissionAmount, 2);

        // Balance check
        $balance = (float) $savings->available_balance;
        if ($balance < $feeAmount) {
            return response()->json([
                'error'             => 'Merchant has insufficient balance for the caution fee',
                'fee_required'      => $feeAmount,
                'available_balance' => $balance,
            ], 422);
        }

        $now         = now();
        $journalDate = $now->toDateString();
        $ref         = $data['reference'];
        $terminalTag = $data['terminal_tag'] ?? 'terminal';
        $description = "Terminal activation caution fee — {$terminalTag}";
        try {
            DB::transaction(function () use (
                $savings, $fee, $feeAmount, $commissionAmount, $companyAmount,
                $data, $ref, $description, $journalDate, $now, $terminalTag
            ) {
             

                // 3. Debit savings account and credit income GL in one posting.
                app(SavingsLedgerService::class)->postBatch([
                    [
                        'savings_id'         => $savings->id,
                        'borrower_id'        => $savings->borrower_id,
                        'direction'          => 'debit',
                        'amount'             => $feeAmount,
                        'second_leg_coa_id'  => (int) $fee->income_gl_id,
                        'narration'          => $fee->name,
                        'description'        => $description,
                        'reference'          => $ref,
                        'transaction_date'   => $journalDate,
                        'transaction_time'   => $now->toTimeString(),
                        'company_id'         => $savings->company_id,
                        'branch_id'          => $savings->branch_id,
                        'link_id'            => $savings->id,
                        'link_type'          => 'savings',
                        'category'           => 'caution_fee',
                        'status_id'          => 'successful',
                    ],
                ], ['skip_transaction' => false]);

                // 4. Accumulate BRM commission entry (no savings credit — payout is separate)
                if ($commissionAmount > 0) {
                    CommissionEntry::create([
                        'savings_transaction_ref' => $ref,
                        'merchant_borrower_id'   => $savings->borrower_id,
                        'recipient_borrower_id'  => (int) $data['brm_borrower_id'],
                        'role_key'               => 'brm',
                        'transaction_type'       => 'caution_fee',
                        'transaction_amount'     => $feeAmount,
                        'commission_amount'      => $commissionAmount,
                        'rex_share_amount'       => $companyAmount,
                        'msc_amount'             => 0,
                        'status'                 => 'pending',
                        'company_id'             => $savings->company_id,
                        'branch_id'              => $savings->branch_id,
                        'meta'                   => [
                            'terminal_tag' => $terminalTag,
                            'reference'    => $ref,
                        ],
                    ]);
                }

                // 5. Mark caution fee paid on the business application
                BusinessApplication::where('id', (int) $data['business_application_id'])->update([
                    'caution_fee_paid'      => true,
                    'caution_fee_paid_at'   => $now,
                    'caution_fee_reference' => $ref,
                ]);
            });
        } catch (\Throwable $e) {
            Log::error('BrmFeeController: terminal activation fee failed', [
                'reference'  => $ref,
                'savings_id' => $savings->id,
                'error'      => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Activation fee processing failed — please retry'], 500);
        }

        return response()->json([
            'success'           => true,
            'fee_charged'       => $feeAmount,
            'commission_posted' => $commissionAmount,
            'company_income'    => $companyAmount,
            'reference'         => $ref,
        ]);
    }

    /**
     * GET /api/internal/brm/staff/emails-by-role?role_name=Operations+Manager&company_id=1
     * Returns email addresses of staff members with the given role for the company.
     * Used by BRM to resolve notification recipients without needing direct DB access.
     */
    public function staffEmailsByRole(Request $request): JsonResponse
    {
        $request->validate([
            'role_name'  => 'required|string|max:100',
            'company_id' => 'required|integer',
        ]);

        $roleName  = $request->string('role_name')->toString();
        $companyId = $request->integer('company_id');

        $emails = Staff::withoutGlobalScopes()
            ->join('roles', 'staff.role_id', '=', 'roles.id')
            ->join('users', 'staff.user_id', '=', 'users.id')
            ->where('staff.company_id', $companyId)
            ->where('roles.role_name', $roleName)
            ->whereNotNull('users.email')
            ->where('users.email', '!=', '')
            ->pluck('users.email')
            ->unique()
            ->values()
            ->all();

        return response()->json(['emails' => $emails]);
    }
}
