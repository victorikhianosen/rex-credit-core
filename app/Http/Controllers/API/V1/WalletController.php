<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Services\SavingsLedgerService;
use App\Models\AccountGlMapping;
use App\Models\Borrower;
use App\Models\NameEnquiry;
use App\Models\NfcCard;
use Illuminate\Http\Request;
use App\Models\Savings;
use App\Models\SavingsTransaction;
use App\Models\SystemConfiguration;
use App\Services\Nfc\NfcCardService;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use App\Services\VirtualAccounts\VirtualAccountService;

class WalletController extends Controller
{
    /**
     * Get the wallet balance for the authenticated user.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */

    use ApiResponse;

    protected VirtualAccountService $virtualAccountService;
    protected NfcCardService $nfcCardService;

    public function __construct(VirtualAccountService $virtualAccountService, NfcCardService $nfcCardService)
    {
        $this->virtualAccountService = $virtualAccountService;
        $this->nfcCardService = $nfcCardService;
    }


    public function getBalance()
    {
        $borrower = auth()->guard('borrower')->user();
        if (!$borrower) {
            return $this->error('Customer account not found!');
        }

        $wallets = Savings::where('borrower_id', $borrower->id)
            ->with(['transactions' => function ($q) {
                $q->orderBy('transaction_date', 'desc')
                    ->orderBy('transaction_time', 'desc')
                    ->orderBy('id', 'desc');
            }])
            ->orderBy('id', 'desc')
            ->get(['id', 'account_name', 'account_number', 'available_balance', 'account_type']);

        $balances = $wallets->map(function ($wallet) {
            return [
                'account_name'      => $wallet->account_name,
                'account_type'      => $wallet->account_type,
                'account_number'    => $wallet->account_number,
                'available_balance' => $wallet->available_balance,
                'transactions'      => $wallet->transactions->toArray(),
            ];
        });

        return $this->success([
            'balances' => $balances->isEmpty() ? [] : $balances
        ], 200);
    }

    //confirm transaction PIN
    public function verifyPin(Request $request)
    {
        $request->validate([
            'pin' => 'required|string',
        ]);

        $borrower = auth()->guard('borrower')->user();
        if (!$borrower) {
            return $this->error('Customer account not found!');
        }

        // Check if PIN has been set before
        if (empty($borrower->pin)) {
            return $this->error('PIN has not been set for this account.', 400);
        }


        if (!$borrower->confirmPin($borrower, $request->pin)) {
            return $this->error("Invalid PIN", 403);
        }

        return $this->success('Valid PIN');
    }


    public function getTransactionHistory(Request $request)
    {
        $request->validate([
            'account_number'    => 'required|string|max:20',
            'start_date'        => 'sometimes|required|date',
            'end_date'          => 'sometimes|required|date|after_or_equal:start_date',
            'transaction_type'  => 'sometimes|required|string|in:debit,credit',
            'status'            => 'sometimes|required|string',
            'keyword'           => 'sometimes|required|string|max:255',
            'type' => 'sometimes|required|string|in:savings,loan,fixed_deposit,bills-airtime,bills-data,bills-electricity,bills-cable,bills-internet,bills-all',
        ]);

        // Find savings account by account number
        $savings = Savings::where('nuban', $request->account_number)->orWhere('account_number', $request->account_number)->first();
        if (!$savings) {
            return $this->error('Savings account not found', 404);
        }

        $query = SavingsTransaction::where('savings_id', $savings->id);

        // Filter by date range
        if ($request->filled('start_date')) {
            $query->whereDate('transaction_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('transaction_date', '<=', $request->end_date);
        }

        //if type is provided, filter by type
        if ($request->filled('type')) {
            if ($request->type == 'bills-all') {
                $query->where('comment', 'like', '%bills%');
            } else {
                $query->where('comment', $request->type);
            }
        }

        // Filter by transaction type
        if ($request->filled('transaction_type')) {
            $query->where('transaction_type', $request->transaction_type);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status_id', $request->status);
        }

        // Search by keyword in narration/description
        if ($request->filled('keyword')) {
            $query->where('transaction_description', 'like', '%' . $request->keyword . '%');
        }

        // Always order by most recent first
        $transactions = $query->orderBy('transaction_date', 'desc')
            ->orderBy('transaction_time', 'desc')
            ->paginate();

        $data = [
            'account_number' => $savings->account_number,
            'available_balance' => $savings->available_balance,
            'transactions' => $transactions,
        ];

        return $this->success($data, 'Transaction history retrieved successfully');
    }






    public function getDirectDebitBanks()
    {
        $banks = [
            "044"   => "Access Bank",
            "023"   => "Citibank Nigeria",
            "050"   => "Ecobank Nigeria",
            "070"   => "Fidelity Bank",
            "011"   => "First Bank of Nigeria",
            "214"   => "First City Monument Bank",
            "00103" => "Globus Bank",
            "058"   => "Guaranty Trust Bank",
            "030"   => "Heritage Bank",
            "301"   => "Jaiz Bank",
            "082"   => "Keystone Bank",
            "076"   => "Polaris Bank",
            "105"   => "PremiumTrust Bank",
            "101"   => "Providus Bank",
            "221"   => "Stanbic IBTC Bank",
            "068"   => "Standard Chartered Bank",
            "232"   => "Sterling Bank",
            "100"   => "Suntrust Bank",
            "102"   => "Titan Bank",
            "032"   => "Union Bank of Nigeria",
            "033"   => "United Bank For Africa",
            "215"   => "Unity Bank",
            "035"   => "Wema Bank",
            "057"   => "Zenith Bank"
        ];

        $bankList = [];
        foreach ($banks as $code => $name) {
            $bankList[] = [
                "bank_code" => $code,
                "bank_name" => $name,
            ];
        }


        return $this->success($bankList, 'Bank List retreived', 200);
    }


    //write to get withdrawal limit
    public function getDailyWithdrawalLimit(Request $request)
    {
        $request->validate([
            'account_number'        => 'required|string|max:20',
        ]);

        // Find savings account by account number
        $savings = Savings::where('nuban', $request->account_number)->orWhere('account_number', $request->account_number)->first();
        if (!$savings) {
            return $this->error('Savings account not found', 404);
        }

        // Admin-configurable per company via System Configuration ("Tier Limits", keys
        // tier1..tier7). Falls back to these defaults for any tier not yet configured,
        // so companies that haven't set this up see no behavior change.
        $configured = SystemConfiguration::withoutGlobalScopes()
            ->where('company_id', $savings->company_id)
            ->where('name', 'Tier Limits')
            ->first()?->data ?? [];

        $tierLimits = [
            1 => (float) ($configured['tier1'] ?? 20000),
            2 => (float) ($configured['tier2'] ?? 100000),
            3 => (float) ($configured['tier3'] ?? 1000000),
            4 => (float) ($configured['tier4'] ?? 5000000),
            5 => (float) ($configured['tier5'] ?? 10000000),
            6 => (float) ($configured['tier6'] ?? 200000000),
            7 => (float) ($configured['tier7'] ?? 500000000),
        ];

        // account_tier is a string column. Legacy rows can hold non-numeric junk
        // (e.g. the literal "tier_1" previously written by account-creation code)
        // — (int) casts that to 0 and silently caps the account at tier 1 even
        // when the borrower actually qualifies for more, so treat non-numeric
        // values as unset, fall back to kyc_tier, and heal the column in place.
        $rawAccountTier = $savings->account_tier;
        if (is_numeric($rawAccountTier)) {
            $tier = (int) $rawAccountTier;
        } else {
            $tier = (int) ($savings->borrower?->kyc_tier ?? 1);
            try {
                $savings->account_tier = (string) $tier;
                $savings->save();
                Log::info('WalletController: healed non-numeric account_tier', [
                    'savings_id' => $savings->id,
                    'previous_value' => $rawAccountTier,
                    'healed_tier' => $tier,
                ]);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        if (!isset($tierLimits[$tier])) {
            $tier = 1;
        }

        $customerDaily = $savings->daily_withdrawal_limit;
        $maximumDaily = $tierLimits[$tier];

        return $this->success([
            'account_tier'=> $savings->account_tier,
            'customerDailyLimit' => $customerDaily,
            'customerMonthlyLimit' => null,
            'maximumDailyLimit' => $maximumDaily,
            'maximumMonthlyLimit' => null,
        ], 200);
    }


    public function setDailyWithdrawalLimit(Request $request)
    {
        $request->validate([
            'account_number'        => 'required|string|max:20',
            'daily_withdrawal_limit' => 'required|numeric|min:0',
        ]);

        // Find savings account by account number
        $savings = Savings::where('nuban', $request->account_number)->orWhere('account_number', $request->account_number)->first();
        if (!$savings) {
            return $this->error('Savings account not found', 404);
        }

        // Update daily withdrawal limit
        $savings->daily_withdrawal_limit = $request->daily_withdrawal_limit;
        $savings->save();

        return $this->success([], 'Daily withdrawal limit updated successfully');
    }


    public function transferfromTreasury(Request $request)
    {
        $request->validate([
            // 'to_account_number'   => 'required|string|max:20|different:from_account_number',
            'amount'              => 'required|numeric|min:100',
            'external_tx_id'         => 'required|string',
            'recipient_code' => 'required',
            // 'currency' => 'required|in:NGN,USD,USDC'
        ]);


        $transaction = SavingsTransaction::where('external_tx_id', $request->external_tx_id)->where('transaction_type', 'debit')->first();
        if (!$transaction) {
            return $this->error('Transaction with External Tx ID not found', 404);
        }

        //confirm if name inquiry is done
        $recipient = NameEnquiry::where('reference', $request->recipient_code)->first();
        //    dd($recipient);
        if (!$recipient) {
            return $this->error('Name inquiry not found!', 404);
        }


        // Find the "from" savings account
        $savings = Savings::where('currency', $request->currency)
            ->where('account_name', 'treasury')
            ->first();

        // dd($savings);

        if (!$savings) {
            return $this->error('Treasury account not found', 404);
        }

        $savingMapping = AccountGlMapping::where('company_id', $savings->company_id)
            ->where('product_type', 'savings')
            ->where('product_id', $savings->savings_product_id)
            ->first();

        if (!$savingMapping) {
            return $this->error("GL Account mapping not found for savings product {$savings->savings_product_id}", 404);
        }

        if ($savings->available_balance < $request->amount) {
            return $this->error("Insufficient balance, you have left N{$savings->available_balance} in Treasury", 400);
        }

        // Prepare data for external API
        $data = [
            'amount' => $request->amount,
            'recipient_code' => $request->recipient_code,
            'reason' => $request->reason,
        ];



        // Start DB transaction
        DB::beginTransaction();

        try {
            // Send money via virtual account service (external API)
            $result = $this->virtualAccountService->sendMoney($data);

            if (!isset($result['status']) || $result['status'] != true) {
                \Log::info('Send Money API failed', $result);
                // Rollback will happen automatically if we throw an exception
                throw new \Exception($result['error'] ?? 'Money transfer failed.');
            }

            // Debit the customer balance
            $balanceBefore = $savings->available_balance;
            $balanceAfter = $balanceBefore - $request->amount;
            $savings->available_balance = $balanceAfter;
            $savings->save();

            // Create transaction record
            $txn = SavingsTransaction::create([
                'company_id' => $savings->company_id,
                'branch_id' => $savings->branch_id,
                'borrower_id' => $savings->borrower_id,
                'savings_id' => $savings->id,
                'transaction_type' => 'debit',
                'transaction_amount' => $request->amount,
                'transaction_date' => now(),
                'transaction_time' => now(),
                'debit' => $request->amount,
                'credit' => 0,
                'external_tx_id' => $request->external_tx_id,
                'balance' => $savings->available_balance,
                'transaction_description' => $result['message'] . ': Treasury outward transfer.' ?? 'Transfer successful from Treasury',
                'reference' => $result['data']['reference'] ?? null,
                'status_id' => $result['data']['status'] ?? 'pending',
                'category' => 'outward_transfer',
            ]);

            // Optionally, handle GL entries here if needed
            //handle GL mapping here

            return $this->success($result, 'Transfer successful');
            DB::commit(); // save everything

        } catch (\Exception $e) {

            DB::rollBack(); // undo everything

            return $this->error('Transfer failed!' . $e);
        }
    }

    //i need a function to debit savings account and credit another savings account and post the journal entries approprirately
    public function transferBetweenSavings(Request $request)
    {
        $request->validate([
            'from_account_number' => 'required|string|max:20',
            'to_account_number'   => 'required|string|max:20|different:from_account_number',
            'amount'              => 'required|numeric|min:100',
            'pin'                 => 'required|string',
            'borrower_id'         => 'required|string',
        ]);

        $borrower = Borrower::find(base64_decode($request->borrower_id));
        if (!$borrower) {
            return $this->error('Customer account not found!', 404);
        }

        // dd($borrower->pin);

        if (!$borrower->pin) {
            return $this->error('Transaction PIN not set. Please set your PIN before making transfers.', 400);
        }

        // Find the "from" savings account
        $fromSavings = Savings::where('account_number', $request->from_account_number)
            ->where('borrower_id', $borrower->id)
            ->first();

        if (!$fromSavings) {
            return $this->error('Source savings account not found', 404);
        }


        // Check if treasury account
        if ($fromSavings->account_name == 'treasury') {
            // Validate static PIN
            if ($request->pin != config('app.treasury_pin')) {
                return $this->error('Invalid PIN for Treasury account.', 403);
            }
        } else {
            // Validate hashed PIN for normal accounts
            if (!Hash::check($request->pin, $borrower->pin)) {
                return $this->error('Invalid PIN', 403);
            }
        }


        // Find the "to" savings account
        $toSavings = Savings::where('account_number', $request->to_account_number)->first();

        if (!$toSavings) {
            return $this->error('Destination savings account not found', 404);
        }

        // Check if the "from" account has sufficient balance
        if ($fromSavings->available_balance < $request->amount) {
            return $this->error('Insufficient balance in the source account', 400);
        }

        $uniqueGroup   = uniqid('transfer_');
        $internalResult = $this->postInternalSavingsTransfer(
            $fromSavings,
            $toSavings,
            (float) $request->amount,
            "Transfer from {$fromSavings->account_number} to {$toSavings->account_number}",
            $uniqueGroup,
            $borrower,
        );

        if (isset($internalResult['error'])) {
            return $this->error($internalResult['error'], 500);
        }

        return $this->success('Transfer completed successfully', 200);
    }

    public function postInternalSavingsTransfer(
        Savings  $from,
        Savings  $to,
        float    $amount,
        string   $narration,
        string   $ref,
        Borrower $borrower,
    ): array {
        $journalDate = now()->toDateString();

        $journals = [
            [
                'company_id'    => $borrower->company_id,
                'branch_id'     => $borrower->branch_id,
                'coa_id'        => $from->control_gl,
                'narration'     => $narration,
                'description'   => $ref,
                'journal_date'  => $journalDate,
                'batch_ref'     => $ref,
                'tax_rate'      => 0,
                'debit_amount'  => $amount,
                'credit_amount' => 0,
                'status'        => 'approved',
                'type'          => 'debit',
                'created_at'    => now(),
                'updated_at'    => now(),
            ],
            [
                'company_id'    => $borrower->company_id,
                'branch_id'     => $borrower->branch_id,
                'coa_id'        => $to->control_gl,
                'narration'     => $narration,
                'description'   => $ref,
                'journal_date'  => $journalDate,
                'batch_ref'     => $ref,
                'tax_rate'      => 0,
                'debit_amount'  => 0,
                'credit_amount' => $amount,
                'status'        => 'approved',
                'type'          => 'credit',
                'created_at'    => now(),
                'updated_at'    => now(),
            ],
        ];

        $savingsEvents = [
            [
                'borrower_id'      => $from->borrower_id,
                'savings_id'       => $from->id,
                'direction'        => 'debit',
                'amount'           => $amount,
                'transaction_date' => $journalDate,
                'transaction_time' => now()->toTimeString(),
                'narration'        => $narration,
                'description'      => "Transfer to {$to->account_number}",
                'reference'        => $ref,
                'company_id'       => $borrower->company_id,
                'branch_id'        => $borrower->branch_id,
                'link_id'          => $from->id,
                'link_type'        => 'savings',
                'skip_second_leg'  => true,
                'apply_holds'      => false,
                'status'           => 'approved',
            ],
            [
                'borrower_id'      => $to->borrower_id,
                'savings_id'       => $to->id,
                'direction'        => 'credit',
                'amount'           => $amount,
                'transaction_date' => $journalDate,
                'transaction_time' => now()->toTimeString(),
                'narration'        => $narration,
                'description'      => "Transfer from {$from->account_number}",
                'reference'        => $ref,
                'company_id'       => $borrower->company_id,
                'branch_id'        => $borrower->branch_id,
                'link_id'          => $to->id,
                'link_type'        => 'savings',
                'skip_second_leg'  => true,
                'apply_holds'      => false,
                'status'           => 'approved',
            ],
        ];

        DB::beginTransaction();
        try {
            app(SavingsLedgerService::class)->postBatchWithExternalRows(
                $savingsEvents,
                $journals,
                ['now' => now()->toDateTimeString(), 'skip_transaction' => true],
            );
            DB::commit();

            return ['success' => true, 'reference' => $ref];
        } catch (\Exception $e) {
            DB::rollBack();
            return ['error' => safe_api_error($e, 'Transfer failed. Please try again or contact support.')];
        }
    }

    public function issueNfcCard(Request $request)
    {
        $request->validate([
            'card_pin'                 => 'required|string',
            'pin'                 => 'required|string',
        ]);

         $owner_id = auth()->guard('borrower')->user()->id; 

        $borrower = Borrower::find($owner_id);
        if (!$borrower) {
            return $this->error('Customer account not found!', 404);
        }
        
        if (!$borrower->pin) {
            return $this->error('Transaction PIN not set. Please set your PIN before making transfers.', 400);
        }
        
        // dd($borrower->pin);
        if (!Hash::check($request->pin, $borrower->pin)) {
            return $this->error('Invalid PIN', 403);
        }

        $newCard = $this->nfcCardService->issueCard($borrower->id, $request->card_pin);
        unset($newCard['customer']);
        unset($newCard['card_id']);
        return $this->success($newCard, 'NFC card issued successfully', 200);
    }


    public function myNfcCard(Request $request)
    {
        $owner_id = auth()->guard('borrower')->user()->id; 

        $borrower = Borrower::find($owner_id);
        if (!$borrower) {
            return $this->error('Customer account not found!', 404);
        }

         $card = NfcCard::where('customer_id', $owner_id)->where('status', 'active')
            ->first();

        
        if (!$card) {
            return $this->error('NFC Card not found', 404);
        }
        $newCard = $this->nfcCardService->getNFCcardByCardId($card->card_id);
        unset($newCard['customer']);
        unset($newCard['card_id']);
        return $this->success($newCard, 'NFC card issued successfully', 200);
    }
        //i need a function to debit savings account and credit another savings account and post the journal entries approprirately
    public function creditNFCfromWallet(Request $request)
    {
        $request->validate([
            'from_account_number' => 'required|string|max:20',
            'amount'              => 'required|numeric|min:100',
            'pin'                 => 'required|string',
            'card_id'             => 'required|string', //check sum
        ]);
        
        $owner_id = auth()->guard('borrower')->user()->id; 

        $borrower = Borrower::find($owner_id);
        if (!$borrower) {
            return $this->error('Customer account not found!', 404);
        }
        
        if (!$borrower->pin) {
            return $this->error('Transaction PIN not set. Please set your PIN before making transfers.', 400);
        }

        // dd($borrower->pin);
        if (!Hash::check($request->pin, $borrower->pin)) {
            return $this->error('Invalid PIN', 403);
        }

        $cardPayload = $this->nfcCardService->parsePayload($request->card_id);
        //check if card belongs to borrower
        $card = $this->nfcCardService->getNFCcardByCardId($cardPayload['card_id']);
        if (!$card) {
            return $this->error('NFC Card not found', 404);
        }
        if ($card['customer'] != $borrower->id) {
            return $this->error('This card does not belong to the authenticated user', 403);
        }
        // Find the "from" savings account
        $fromSavings = Savings::where('account_number', $request->from_account_number)
            ->where('borrower_id', $borrower->id)
            ->first();

        if (!$fromSavings) {
            return $this->error('Source savings account not found', 404);
        }

        // Check if the "from" account has sufficient balance
        if ($fromSavings->available_balance < $request->amount) {
            return $this->error('Insufficient balance in the source account', 400);
        }
    
        DB::beginTransaction();
        try {

            // Debit the "from" savings account
            $fromSavings->available_balance -= $request->amount;
            $fromSavings->ledger_balance -= $request->amount;
            $fromSavings->save();

            // Credit the "to" savings account
            // $toSavings->available_balance += $request->amount;
            // $toSavings->ledger_balance += $request->amount;
            // $toSavings->save();

            $amount =  $request->amount;
            $debitGl = $fromSavings->control_gl;
            $description = "Transfer from {$fromSavings->account_number} to NFC Wallet";

            // Post journal entries
            $journals = [];
            $uniqueGroup = uniqid('transfer_');
            $journalDate = now()->toDateString();
            $grouping = $uniqueGroup;


            //create token here
            $this->nfcCardService->BuyTokens($borrower->id, $cardPayload['card_id'], $amount);

            $journals[] = [
                'company_id' => auth()->guard('borrower')->user()->company_id ?? null,
                'branch_id' => auth()->guard('borrower')->user()->branch_id ?? null,
                'coa_id' => $debitGl,
                'narration' => $description,
                'description' => $uniqueGroup, // Accrual or Cash basis
                'journal_date' => $journalDate,
                'batch_ref' => $grouping, // Link the entry to the same group
                'tax_rate' => 0,
                'debit_amount' => $amount,
                'credit_amount' => 0,
                'status' => 'approved',
                'type' => 'debit',
                'created_at' => now(),
                'updated_at' => now(),
            ];

            // app(SavingsLedgerService::class)->post($journals);

            DB::commit();
            $nfcCard = $this->nfcCardService->getNFCcardByCardId($card['card_id']);
            return $this->success( $nfcCard, 'Transfer completed successfully', 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->error(safe_api_error($e, 'Transfer failed. Please try again or contact support.'), 500);
        }
    }
}
