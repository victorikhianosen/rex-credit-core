<?php

namespace App\Services;

use App\Mail\DebitCardMail;
use App\Models\Borrower;
use App\Models\CardInventory;
use App\Models\CardSupplyBatch;
use App\Models\ChartOfAccount;
use App\Models\DebitCard;
use App\Models\DebitCardRequest;
use App\Models\Savings;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class DebitCardService
{
    private const ISSUANCE_FEE   = 1000.00;
    private const SUSPENSE_GL    = 10190000;
    private const FEE_INCOME_GL  = 40060041;
    private const OTP_TTL_SECONDS = 600;

    public function __construct(
        private SavingsLedgerService $ledger,
        private GeneralLedgerService $gl,
        private CardServiceClient    $cardClient,
    ) {}

    // ──────────────────────────────────────────────────────────────
    // CARD REQUEST — mobile-initiated (debit fee to suspense now)
    // ──────────────────────────────────────────────────────────────

    public function createRequest(Borrower $borrower, Savings $savings, array $data): DebitCardRequest
    {
        return DB::transaction(function () use ($borrower, $savings, $data): DebitCardRequest {
            $fee    = self::ISSUANCE_FEE;
            $ref    = 'CARD-REQ-' . strtoupper(Str::random(12));
            $stages = $this->initialStagesWithFirst();

            $this->debitFeeToSuspense($savings, $borrower->id, $fee, $ref);

            $cardRequest = DebitCardRequest::create(array_merge(
                $this->baseRequestData($borrower, $savings, $data),
                ['fee_journal_ref' => $ref, 'issuance_fee' => $fee, 'status' => 'PENDING', 'current_stage' => $stages]
            ));

            $this->notify($borrower, 'requested', ['request' => $cardRequest]);

            return $cardRequest;
        });
    }

    // ──────────────────────────────────────────────────────────────
    // CARD REQUEST — admin-initiated (fee deducted at link time)
    // ──────────────────────────────────────────────────────────────

    public function createAdminRequest(Borrower $borrower, Savings $savings, array $data): DebitCardRequest
    {
        return DB::transaction(function () use ($borrower, $savings, $data): DebitCardRequest {
            $stages = $this->initialStagesWithFirst();

            return DebitCardRequest::create(array_merge(
                $this->baseRequestData($borrower, $savings, $data),
                [
                    'issuance_fee'  => self::ISSUANCE_FEE,
                    'status'        => 'PENDING',
                    'current_stage' => $stages,
                ]
            ));
        });
    }

    // ──────────────────────────────────────────────────────────────
    // LINK FROM INVENTORY (admin — applies to ALL requests)
    // ──────────────────────────────────────────────────────────────

    public function linkFromInventory(DebitCardRequest $cardRequest, CardInventory $inventory, int $adminUserId): DebitCard
    {
        return DB::transaction(function () use ($cardRequest, $inventory, $adminUserId): DebitCard {
            $borrower = $cardRequest->borrower;
            $savings  = $cardRequest->savings;

            // If no fee has been collected yet (admin-created request), collect it now
            if (empty($cardRequest->fee_journal_ref)) {
                $ref = 'CARD-REQ-' . strtoupper(Str::random(12));
                $this->debitFeeToSuspense($savings, $borrower->id, $cardRequest->issuance_fee, $ref);
                $cardRequest->update(['fee_journal_ref' => $ref]);
                $cardRequest->refresh();
            }

            // Call Providus to link this specific card to the customer's account
            $dob       = $borrower->dob ?? null;
            $birthYear = $dob ? Carbon::parse($dob)->format('Y') : '1990';
            $nameParts = explode(' ', $cardRequest->name_on_card, 2);

            $linkPayload = [
                'cardId'          => $inventory->providus_card_id,
                'accountNo'       => $savings->account_number,
                'cardName'        => $cardRequest->name_on_card,
                'firstName'       => $nameParts[0],
                'lastName'        => $nameParts[1] ?? $nameParts[0],
                'cardType'        => $cardRequest->card_type,
                'email'           => $borrower->email,
                'mobileNo'        => ltrim($borrower->phone ?? '', '+'),
                'gender'          => strtoupper(substr($borrower->gender ?? 'M', 0, 1)),
                'birthDate'       => $dob ? Carbon::parse($dob)->format('Y-m-d') : null,
                'bankCode'        => 'SLS',
                'country'         => 'NG',
                'startDate'       => now()->format('Y-m-d'),
                'endDate'         => now()->addYears(10)->format('Y-m-d'),
                'address'         => $cardRequest->address,
                'city'            => $cardRequest->city,
                'state'           => $cardRequest->state,
                'cardProductCode' => $inventory->card_product_code ?? $cardRequest->card_product_code,
                'externalRefNo'   => 'CARD-LINK-' . strtoupper(Str::random(10)),
            ];

            $linkResult = $this->cardClient->call('providus/card/link', $linkPayload, 'POST');

            $responseCode = $linkResult['responseCode'] ?? null;
            if (! in_array($responseCode, ['00', '000'], true)) {
                Log::error('DebitCardService: Providus card link rejected', [
                    'card_request_id'   => $cardRequest->id,
                    'inventory_id'      => $inventory->id,
                    'providus_card_id'  => $inventory->providus_card_id,
                    'http_status'       => $linkResult['__http_status'] ?? null,
                    'response_code'     => $responseCode,
                    'response_message'  => $linkResult['responseMessage'] ?? null,
                    'request_payload'   => $linkPayload,
                    'full_response'     => $linkResult,
                ]);
                throw new \RuntimeException($linkResult['responseMessage'] ?? 'Providus card link failed.');
            }

            // Set default PIN to birth year
            if ($inventory->providus_card_id) {
                try {
                    $this->cardClient->call('providus/card/pin', [
                        'cardId' => $inventory->providus_card_id,
                        'newPin' => $birthYear,
                    ], 'POST');
                } catch (\Throwable $e) {
                    Log::error('DebitCardService: default PIN set failed', [
                        'card_request_id' => $cardRequest->id,
                        'error'           => $e->getMessage(),
                    ]);
                }
            }

            // Move fee from suspense → fee income GL
            $this->postApprovalGl($cardRequest, $savings->company_id, $savings->branch_id);

            // Create the debit_cards record
            $debitCard = DebitCard::create([
                'borrower_id'       => $borrower->id,
                'savings_id'        => $savings->id,
                'card_request_id'   => $cardRequest->id,
                'company_id'        => $savings->company_id,
                'providus_card_id'  => $inventory->providus_card_id,
                'card_token_ref'    => $linkResult['cardTokenRef'] ?? null,
                'masked_pan'        => $inventory->masked_pan,
                'pan_encrypted'     => $inventory->pan_encrypted,
                'expiry_date'       => $inventory->expiry_date?->format('Y-m-d'),
                'name_on_card'      => $cardRequest->name_on_card,
                'card_type'         => $cardRequest->card_type,
                'card_product_code' => $inventory->card_product_code ?? $cardRequest->card_product_code,
                'card_status'       => 'PENDING_ACTIVATION',
                'force_pin_change'  => true,
                'linked_by'         => $adminUserId,
                'linked_at'         => now(),
            ]);

            // Mark inventory card as linked
            $inventory->update([
                'status'               => 'LINKED',
                'linked_to_request_id' => $cardRequest->id,
                'linked_at'            => now(),
            ]);

            // Update supply batch available count
            if ($inventory->supply_batch_id) {
                CardSupplyBatch::where('id', $inventory->supply_batch_id)
                    ->decrement('available_cards');
            }

            // Advance request status
            $stages    = $cardRequest->current_stage ?? DebitCardRequest::initialStages();
            $stages[1] = array_merge($stages[1], ['status' => true, 'date' => now()->toIso8601String()]);

            $cardRequest->update([
                'status'       => 'APPROVED',
                'approved_by'  => $adminUserId,
                'approved_at'  => now(),
                'current_stage' => $stages,
            ]);

            $this->notify($borrower, 'approved', ['request' => $cardRequest, 'card' => $debitCard]);

            return $debitCard;
        });
    }

    // ──────────────────────────────────────────────────────────────
    // STATUS TRANSITIONS
    // ──────────────────────────────────────────────────────────────

    public function dispatch(DebitCardRequest $cardRequest): void
    {
        $stages    = $cardRequest->current_stage ?? DebitCardRequest::initialStages();
        $stages[2] = array_merge($stages[2], ['status' => true, 'date' => now()->toIso8601String()]);

        $cardRequest->update([
            'status'        => 'SHIPPED',
            'dispatched_at' => now(),
            'current_stage' => $stages,
        ]);

        $this->notify($cardRequest->borrower, 'dispatched', ['request' => $cardRequest]);
    }

    public function markDelivered(DebitCardRequest $cardRequest): void
    {
        $stages    = $cardRequest->current_stage ?? DebitCardRequest::initialStages();
        $stages[3] = array_merge($stages[3], ['status' => true, 'date' => now()->toIso8601String()]);

        $cardRequest->update([
            'status'       => 'DELIVERED',
            'delivered_at' => now(),
            'current_stage' => $stages,
        ]);

        $this->notify($cardRequest->borrower, 'delivered', ['request' => $cardRequest]);
    }

    public function reject(DebitCardRequest $cardRequest, string $reason): void
    {
        DB::transaction(function () use ($cardRequest, $reason): void {
            if ($cardRequest->fee_journal_ref) {
                app(SavingsLedgerService::class)->reverse(
                    $cardRequest->fee_journal_ref,
                    'Card request rejected: ' . $reason,
                );
            }

            $cardRequest->update([
                'status'           => 'REJECTED',
                'rejection_reason' => $reason,
            ]);
        });

        $this->notify($cardRequest->borrower, 'rejected', [
            'request' => $cardRequest,
            'reason'  => $reason,
        ]);
    }

    // ──────────────────────────────────────────────────────────────
    // PROVIDUS SUPPLY — fetch batch of cards into inventory
    // ──────────────────────────────────────────────────────────────

    public function fetchSupplyBatch(int $companyId, int $userId, array $params = []): CardSupplyBatch
    {
        $result = $this->cardClient->call('providus/card/supply', $params, 'POST');

        $responseCode = $result['responseCode'] ?? null;
        if (! in_array($responseCode, ['00', '000'], true)) {
            Log::error('DebitCardService: Providus supply fetch rejected', [
                'company_id'       => $companyId,
                'http_status'      => $result['__http_status'] ?? null,
                'response_code'    => $responseCode,
                'response_message' => $result['responseMessage'] ?? null,
                'request_params'   => $params,
                'full_response'    => $result,
            ]);
            throw new \RuntimeException($result['responseMessage'] ?? 'Providus supply fetch failed.');
        }

        $cards       = $result['cards'] ?? [];
        $batchRef    = $result['batchRef'] ?? 'SUPPLY-' . strtoupper(Str::random(8));
        $productCode = $params['cardProductCode'] ?? null;

        $batch = CardSupplyBatch::create([
            'company_id'       => $companyId,
            'batch_ref'        => $batchRef,
            'card_product_code' => $productCode,
            'card_type'        => $params['cardType'] ?? 'PHYSICAL',
            'total_cards'      => count($cards),
            'available_cards'  => count($cards),
            'raw_response'     => $result,
            'fetched_by'       => $userId,
            'fetched_at'       => now(),
        ]);

        foreach ($cards as $card) {
            CardInventory::create([
                'company_id'        => $companyId,
                'supply_batch_id'   => $batch->id,
                'providus_card_id'  => $card['cardId'] ?? null,
                'masked_pan'        => $card['maskedPan'] ?? null,
                'pan_encrypted'     => $card['pan'] ?? null,
                'card_product_code' => $productCode,
                'card_type'         => $params['cardType'] ?? 'PHYSICAL',
                'expiry_date'       => isset($card['expiryDate']) ? Carbon::parse($card['expiryDate'])->format('Y-m-d') : null,
                'status'            => 'AVAILABLE',
            ]);
        }

        return $batch;
    }

    public function syncSupplyBatch(CardSupplyBatch $batch): CardSupplyBatch
    {
        $result = $this->cardClient->call("providus/card/supply/{$batch->batch_ref}/status", [], 'GET');

        $batch->update([
            'raw_response'   => $result,
            'available_cards' => $batch->cards()->where('status', 'AVAILABLE')->count(),
        ]);

        return $batch->fresh();
    }

    // ──────────────────────────────────────────────────────────────
    // PIN / ACTIVATE (mobile)
    // ──────────────────────────────────────────────────────────────

    public function sendPinOtp(Borrower $borrower): void
    {
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put($this->otpCacheKey($borrower->id), $otp, self::OTP_TTL_SECONDS);
        $this->notify($borrower, 'pin_otp', ['otp' => $otp]);
    }

    public function verifyPinOtp(Borrower $borrower, string $otp): bool
    {
        $stored = Cache::get($this->otpCacheKey($borrower->id));
        if ($stored === null || $stored !== $otp) {
            return false;
        }
        Cache::forget($this->otpCacheKey($borrower->id));
        return true;
    }

    public function changePin(DebitCard $card, Borrower $borrower, string $newPin): void
    {
        $dob       = $borrower->dob ?? null;
        $birthYear = $dob ? Carbon::parse($dob)->format('Y') : '1990';

        $result = $this->cardClient->call('providus/card/pin', [
            'cardId' => $card->providus_card_id,
            'oldPin' => $birthYear,
            'newPin' => $newPin,
        ], 'POST');

        $responseCode = $result['responseCode'] ?? null;
        if (! in_array($responseCode, ['00', '000'], true)) {
            throw new \RuntimeException($result['responseMessage'] ?? 'PIN change failed.');
        }

        DB::transaction(function () use ($card): void {
            $card->update([
                'card_status'      => 'ACTIVE',
                'force_pin_change' => false,
                'activated_at'     => now(),
            ]);

            if ($card->request) {
                $stages    = $card->request->current_stage ?? DebitCardRequest::initialStages();
                $stages[4] = array_merge($stages[4] ?? ['name' => 'Card Activated', 'description' => 'You have set your PIN and activated card'], [
                    'status' => true,
                    'date'   => now()->toIso8601String(),
                ]);
                $card->request->update(['status' => 'ACTIVE', 'current_stage' => $stages]);
            }
        });

        $this->notify($borrower, 'activated', ['card' => $card]);
    }

    // ──────────────────────────────────────────────────────────────
    // CARD STATUS CHANGES
    // ──────────────────────────────────────────────────────────────

    public function freeze(DebitCard $card, Borrower $borrower): void
    {
        $result = $this->cardClient->call("providus/card/block/{$card->providus_card_id}", [], 'POST');
        $this->assertOk($result, 'Freeze failed.');
        $card->update(['card_status' => 'FROZEN']);
        $this->notify($borrower, 'frozen', ['card' => $card]);
    }

    public function unfreeze(DebitCard $card, Borrower $borrower): void
    {
        $result = $this->cardClient->call("providus/card/unblock/{$card->providus_card_id}", [], 'POST');
        $this->assertOk($result, 'Unfreeze failed.');
        $card->update(['card_status' => 'ACTIVE']);
        $this->notify($borrower, 'unfrozen', ['card' => $card]);
    }

    public function block(DebitCard $card, Borrower $borrower): void
    {
        $result = $this->cardClient->call("providus/card/block/{$card->providus_card_id}", [], 'POST');
        $this->assertOk($result, 'Block failed.');

        DB::transaction(function () use ($card): void {
            $card->update(['card_status' => 'BLOCKED', 'blocked_at' => now()]);

            if ($card->request) {
                $card->request->update(['status' => 'BLOCKED']);
            }
        });

        $this->notify($borrower, 'blocked', ['card' => $card]);
    }

    // ──────────────────────────────────────────────────────────────
    // PRIVATE HELPERS
    // ──────────────────────────────────────────────────────────────

    private function debitFeeToSuspense(Savings $savings, int $borrowerId, float $fee, string $ref): void
    {
        $this->ledger->postBatch([[
            'company_id'         => $savings->company_id,
            'branch_id'          => $savings->branch_id,
            'borrower_id'        => $borrowerId,
            'savings_id'         => $savings->id,
            'direction'          => 'debit',
            'amount'             => $fee,
            'second_leg_gl_code' => self::SUSPENSE_GL,
            'narration'          => 'Card issuance fee',
            'description'        => 'Debit card issuance fee',
            'reference'          => $ref,
            'link_type'          => 'card_request',
            'status'             => 'approved',
            'status_id'          => 'successful',
            'apply_holds'        => false,
        ]]);
    }

    private function postApprovalGl(DebitCardRequest $req, int $companyId, int $branchId): void
    {
        $suspenseCoa  = ChartOfAccount::where('code', self::SUSPENSE_GL)->where('company_id', $companyId)->first();
        $feeIncomeCoa = ChartOfAccount::where('code', self::FEE_INCOME_GL)->where('company_id', $companyId)->first();

        if (! $suspenseCoa || ! $feeIncomeCoa) {
            Log::error('DebitCardService: GL COA not found for approval posting', [
                'card_request_id' => $req->id,
                'company_id'      => $companyId,
            ]);
            return;
        }

        $batchRef = 'CARD-APPR-' . strtoupper(Str::random(10));

        $this->gl->post([
            [
                'coa_id'        => $suspenseCoa->id,
                'company_id'    => $companyId,
                'branch_id'     => $branchId,
                'debit_amount'  => $req->issuance_fee,
                'credit_amount' => 0,
                'narration'     => 'Card issuance fee — suspense release (Request #' . $req->id . ')',
                'batch_ref'     => $batchRef,
                'journal_date'  => now()->toDateString(),
                'status'        => 'approved',
                'created_at'    => now(),
                'updated_at'    => now(),
            ],
            [
                'coa_id'        => $feeIncomeCoa->id,
                'company_id'    => $companyId,
                'branch_id'     => $branchId,
                'debit_amount'  => 0,
                'credit_amount' => $req->issuance_fee,
                'narration'     => 'Card issuance fee income (Request #' . $req->id . ')',
                'batch_ref'     => $batchRef,
                'journal_date'  => now()->toDateString(),
                'status'        => 'approved',
                'created_at'    => now(),
                'updated_at'    => now(),
            ],
        ]);
    }

    private function baseRequestData(Borrower $borrower, Savings $savings, array $data): array
    {
        return [
            'borrower_id'       => $borrower->id,
            'savings_id'        => $savings->id,
            'company_id'        => $savings->company_id,
            'branch_id'         => $savings->branch_id,
            'card_type'         => $data['card_type'] ?? 'PHYSICAL',
            'card_product_code' => $data['card_product_code'] ?? null,
            'name_on_card'      => $data['name_on_card'] ?? trim($borrower->first_name . ' ' . $borrower->last_name),
            'address'           => $data['address'] ?? null,
            'city'              => $data['city'] ?? null,
            'state'             => $data['state'] ?? null,
            'delivery_type'     => $data['delivery_type'] ?? null,
            'delivery_phone'    => $data['delivery_phone'] ?? null,
            'is_replacement'    => $data['is_replacement'] ?? false,
            'replaced_card_id'  => $data['replaced_card_id'] ?? null,
        ];
    }

    private function initialStagesWithFirst(): array
    {
        $stages    = DebitCardRequest::initialStages();
        $stages[0] = array_merge($stages[0], ['status' => true, 'date' => now()->toIso8601String()]);
        return $stages;
    }

    private function assertOk(array $result, string $fallback): void
    {
        $code = $result['responseCode'] ?? null;
        if (! in_array($code, ['00', '000'], true)) {
            throw new \RuntimeException($result['responseMessage'] ?? $fallback);
        }
    }

    private function otpCacheKey(int $borrowerId): string
    {
        return "card_pin_otp:{$borrowerId}";
    }

    public function notify(Borrower $borrower, string $event, array $data = []): void
    {
        try {
            Mail::to($borrower->email)->queue(new DebitCardMail($borrower, $event, $data));
        } catch (\Throwable $e) {
            Log::warning('DebitCardService: email failed', ['event' => $event, 'error' => $e->getMessage()]);
        }
    }
}
