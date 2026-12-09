<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Savings;
use App\Models\SavingsTransaction;
use App\Services\Baas\BaasGateway;
use App\Services\Baas\BaasMovements;
use App\Services\Baas\Exceptions\BaasException;
use App\Services\Baas\Exceptions\BaasRejectedException;
use App\Services\Baas\Exceptions\BaasUnknownOutcomeException;
use App\Services\IntraTransferService;
use App\Services\Portal\PortalAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TransferController extends Controller
{
    public function show(Request $request, PortalAccountService $accounts, BaasGateway $baas, ?string $account = null): View
    {
        $borrower = auth()->user();
        $accountsList = Savings::where('borrower_id', $borrower->id)->with('business')->get();

        // Support both /transfer/{account_number} and /transfer?account=... for backwards compat
        $accountNumber = $account ?? $request->query('account');
        $savings = $accountsList->firstWhere('account_number', $accountNumber)
            ?? $accounts->savingsFor($borrower);

        try {
            $banks = $baas->banks();
        } catch (\Throwable) {
            $banks = [];
        }

        return view('portal.transfer', [
            'borrower'     => $borrower,
            'savings'      => $savings,
            'accountsList' => $accountsList,
            'banks'        => $banks,
        ]);
    }

    public function nameEnquiry(Request $request, BaasGateway $baas): JsonResponse
    {
        $data = $request->validate([
            'account_number' => 'required|digits:10',
            'transfer_type'  => 'required|in:rex,other',
            'bank_code'      => 'required_if:transfer_type,other|nullable|string|max:20',
        ]);

        try {
            if ($data['transfer_type'] === 'rex') {
                $info = $baas->accountInfo($data['account_number']);
                if (empty($info['account_name'])) {
                    return response()->json(['message' => 'Account not found.'], 422);
                }
                return response()->json(['account_name' => $info['account_name']]);
            }

            // Inter-bank
            $result = $baas->nameEnquiry($data['account_number'], $data['bank_code']);
            if (empty($result['account_name'])) {
                return response()->json(['message' => 'Account not found.'], 422);
            }
            return response()->json(['account_name' => $result['account_name']]);
        } catch (\Throwable) {
            return response()->json(['message' => 'Could not verify account.'], 422);
        }
    }

    public function send(Request $request, BaasMovements $movements, IntraTransferService $intra, BaasGateway $baas): JsonResponse
    {
        $borrower = auth()->user();

        $validated = $request->validate([
            'savings_id'     => ['required', 'integer'],
            'transfer_type'  => ['required', 'in:rex,other'],
            'account_number' => ['required', 'digits:10'],
            'amount'         => ['required', 'numeric', 'min:1'],
            'bank_code'      => ['required_if:transfer_type,other', 'nullable', 'string'],
            'narration'      => ['nullable', 'string', 'max:200'],
            'pin'            => ['required', 'string'],
        ]);

        // Validate PIN
        if (empty($borrower->pin)) {
            return response()->json(['message' => 'No transfer PIN set. Please set up your PIN first.'], 422);
        }
        if (! Hash::check($validated['pin'], $borrower->pin)) {
            return response()->json(['message' => 'Invalid transfer PIN. Please try again.'], 422);
        }

        // Confirm the sender account belongs to this borrower.
        $sender = Savings::where('id', $validated['savings_id'])
            ->where('borrower_id', $borrower->id)
            ->firstOrFail();

        if ($validated['transfer_type'] === 'other') {
            try {
                $beneficiaryInfo = $baas->nameEnquiry($validated['account_number'], $validated['bank_code']);
            } catch (\Throwable) {
                return response()->json(['message' => 'Beneficiary account not found.'], 422);
            }
            if (empty($beneficiaryInfo['account_name'])) {
                return response()->json(['message' => 'Beneficiary account not found.'], 422);
            }

            // BaaS requires exactly Ref-{unix timestamp}-{8 chars}, e.g. Ref-1758737412-aB3dEf9G.
            $reference = 'Ref-' . now()->timestamp . '-' . Str::random(8);
            $narration = (string) ($validated['narration'] ?? 'Transfer payment');
            $amount = number_format((float) $validated['amount'], 2, '.', '');

            try {
                $tx = $movements->run(
                    [
                        'reference' => $reference,
                        'type' => 'interbank_transfer',
                        'account_number' => $sender->account_number,
                        'amount' => $amount,
                        'counterparty_account' => $validated['account_number'],
                        'counterparty_bank_code' => $validated['bank_code'],
                        'company_id' => $sender->company_id,
                        'savings_id' => $sender->id,
                    ],
                    fn (BaasGateway $g) => $g->interbankTransfer(
                        from:                $sender->account_number,
                        beneficiaryAccount:  $validated['account_number'],
                        beneficiaryBankCode: $validated['bank_code'],
                        beneficiaryName:     $beneficiaryInfo['account_name'],
                        amount:              $amount,
                        reference:           $reference,
                        narration:           $narration,
                    ),
                );
            } catch (BaasRejectedException $e) {
                return response()->json(['message' => $e->getMessage()], 422);
            } catch (BaasUnknownOutcomeException|BaasException $e) {
                return response()->json(['message' => 'Transfer could not be confirmed. Please check your transaction history before retrying.'], 422);
            }

            // Cash has moved at BaaS; now mirror it in this app's own books so the
            // dashboard balance actually reflects it.
            try {
                $intra->debitForExternalTransfer($sender, (float) $validated['amount'], $reference, $narration, $beneficiaryInfo['account_name']);
                $postedId = SavingsTransaction::withoutGlobalScopes()->where('reference', $reference)->where('savings_id', $sender->id)->value('id');
                $movements->markPosted($tx, $postedId);
            } catch (\Throwable $e) {
                Log::error('Interbank transfer succeeded at BaaS but local ledger posting failed.', ['reference' => $reference, 'error' => $e->getMessage()]);
            }

            return response()->json([
                'success'   => true,
                'message'   => 'Transfer successful',
                'amount'    => number_format((float) $validated['amount'], 2),
                'receiver'  => $beneficiaryInfo['account_name'],
                'reference' => $reference,
            ]);
        }

        // Intra-bank (Rex → Rex) — both accounts live at BaaS, so the transfer itself
        // (not just the name lookup) goes through BaaS first. BaaS is the source of
        // truth for whether money moved; this app's own ledger (which the dashboard
        // balance reads from) is only posted after BaaS confirms success.
        if ($sender->account_number === $validated['account_number']) {
            return response()->json(['message' => "You can't transfer to your own account."], 422);
        }

        $beneficiary = Savings::where('account_number', $validated['account_number'])->first();
        if (! $beneficiary) {
            return response()->json(['message' => 'Beneficiary account not found.'], 422);
        }

        try {
            $beneficiaryInfo = $baas->accountInfo($validated['account_number']);
        } catch (\Throwable) {
            return response()->json(['message' => 'Beneficiary account not found.'], 422);
        }
        if (empty($beneficiaryInfo['account_name'])) {
            return response()->json(['message' => 'Beneficiary account not found.'], 422);
        }

        // BaaS requires exactly Ref-{unix timestamp}-{8 chars}, e.g. Ref-1758737412-aB3dEf9G.
        $reference = 'Ref-' . now()->timestamp . '-' . Str::random(8);
        $narration = (string) ($validated['narration'] ?? 'Transfer payment');
        $amount = number_format((float) $validated['amount'], 2, '.', '');

        try {
            $tx = $movements->run(
                [
                    'reference' => $reference,
                    'type' => 'internal_transfer',
                    'account_number' => $sender->account_number,
                    'amount' => $amount,
                    'counterparty_account' => $validated['account_number'],
                    'company_id' => $sender->company_id,
                    'savings_id' => $sender->id,
                ],
                fn (BaasGateway $g) => $g->internalTransfer(
                    from:      $sender->account_number,
                    to:        $validated['account_number'],
                    amount:    $amount,
                    reference: $reference,
                    narration: $narration,
                ),
            );
        } catch (BaasRejectedException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (BaasUnknownOutcomeException|BaasException $e) {
            return response()->json(['message' => 'Transfer could not be confirmed. Please check your transaction history before retrying.'], 422);
        }

        // Cash has moved at BaaS; now post both legs in this app's own books so both
        // parties' dashboard balances reflect it.
        try {
            $intra->transfer($sender, $beneficiary, (float) $validated['amount'], $reference, $narration);
            $postedId = SavingsTransaction::withoutGlobalScopes()->where('reference', $reference)->where('savings_id', $sender->id)->value('id');
            $movements->markPosted($tx, $postedId);
        } catch (\Throwable $e) {
            Log::error('Internal transfer succeeded at BaaS but local ledger posting failed.', ['reference' => $reference, 'error' => $e->getMessage()]);
        }

        return response()->json([
            'success'    => true,
            'message'    => 'Transfer successful',
            'amount'     => number_format((float) $validated['amount'], 2),
            'receiver'   => $beneficiaryInfo['account_name'],
            'reference'  => $reference,
        ]);
    }
}
