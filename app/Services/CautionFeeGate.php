<?php

namespace App\Services;

use App\Models\BusinessApplication;
use App\Models\Savings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * The caution fee gate for assigning a terminal to a merchant. Every
 * rexcore screen that puts a terminal on a business goes through settle().
 *
 * The rule and the debit live in rexmobileapp (internal/brm/caution-fee/settle,
 * the same endpoint the BRM dashboard uses): rexcore never works out an amount
 * or moves money itself. A merchant already marked paid, or fully waived, is
 * let through locally without a call.
 */
class CautionFeeGate
{
    /** Name of the form field staff tick to authorise the debit. */
    public const CONFIRM_FIELD = 'confirm_caution_debit';

    /** business_applications.caution_fee_paid is a varchar holding YES/NO or a stringified boolean. */
    private const PAID_VALUES = ['YES', '1', 'TRUE'];

    /**
     * Nothing left to charge: marked paid (staff may set YES by hand), already
     * debited by the system, or a full waiver approved in the BRM dashboard.
     *
     * @param  string|null  $submittedFlag  the YES/NO being saved in the same request, when the
     *                                      form carries one — it replaces the stored flag
     */
    public function isSatisfied(BusinessApplication $business, ?string $submittedFlag = null): bool
    {
        $flag = $submittedFlag ?? $business->caution_fee_paid;

        if (in_array(strtoupper((string) $flag), self::PAID_VALUES, true)) {
            return true;
        }

        // A debit reference means the system already charged the fee, whatever the flag now says.
        if (! empty($business->caution_fee_reference)) {
            return true;
        }

        // Locked in the merchant's account instead of debited (lock-mode caution fee).
        if (Schema::hasTable('caution_fee_locks')
            && DB::table('caution_fee_locks')->where('business_application_id', $business->id)->exists()) {
            return true;
        }

        // The waiver table belongs to the BRM dashboard and may not exist yet in this database.
        if (! Schema::hasTable('caution_fee_waivers')) {
            return false;
        }

        $waiver = DB::table('caution_fee_waivers')
            ->where('borrower_id', $business->borrower_id)
            ->orderByDesc('id')
            ->first();

        return $waiver && $waiver->status === 'approved' && $waiver->waiver_type === 'full';
    }

    /**
     * Call before assigning a terminal. Refuses unless the fee is paid,
     * waived or locked; if it is owed and funded, charges (or, in lock mode,
     * locks) it — but only once staff have ticked the confirmation, so neither
     * is ever a surprise.
     *
     * @param  bool  $confirmed  whether the CONFIRM_FIELD box was ticked
     * @return array{ok:bool,message:string,charged:bool,locked:bool,amount:float,release_txn_count:?int}
     */
    public function settle(BusinessApplication $business, ?Savings $savings, ?string $terminalTag, bool $confirmed, ?string $submittedFlag = null): array
    {
        $result = fn (bool $ok, string $message = '', float $amount = 0.0, bool $charged = false, bool $locked = false, ?int $releaseCount = null) => [
            'ok' => $ok, 'message' => $message, 'charged' => $charged, 'locked' => $locked, 'amount' => $amount, 'release_txn_count' => $releaseCount,
        ];
        $refuse = fn (string $message) => $result(false, 'Caution Fee Required: '.$message);

        if ($this->isSatisfied($business, $submittedFlag)) {
            return $result(true);
        }

        if (! $savings) {
            return $refuse('This merchant has no savings account to fund the caution fee into.');
        }

        $baseUrl = rtrim((string) config('services.rexmobile.base_url', ''), '/');
        $apiKey = (string) config('services.rexmobile.api_key', '');

        if ($baseUrl === '' || $apiKey === '') {
            Log::error('CautionFeeGate: not configured — set REXMOBILE_API_URL and REXMOBILE_API_KEY.');

            return $refuse('This merchant\'s caution fee has not been paid, and the payment service is not configured to charge it.');
        }

        $reference = 'CAUT-'.strtoupper(Str::random(12)).'-B'.$business->id;

        try {
            $response = Http::acceptJson()
                ->withToken($apiKey)
                ->timeout(30)
                ->post($baseUrl.'/internal/brm/caution-fee/settle', array_filter([
                    'merchant_savings_id' => (int) $savings->id,
                    'business_application_id' => (int) $business->id,
                    'reference' => $reference,
                    'terminal_tag' => $terminalTag,
                    'dry_run' => ! $confirmed,
                ], fn ($v) => $v !== null));
        } catch (\Throwable $e) {
            Log::warning('CautionFeeGate: settle request failed', ['reference' => $reference, 'error' => $e->getMessage()]);

            return $refuse('The payment service could not be reached. Please try again.');
        }

        $body = $response->json() ?? [];
        $data = $body['data'] ?? [];

        Log::info('CautionFeeGate: settle response', [
            'reference' => $reference,
            'business_id' => $business->id,
            'status' => $response->status(),
            'outcome' => $data['outcome'] ?? null,
            'dry_run' => ! $confirmed,
        ]);

        if (! $response->successful() || ($body['status'] ?? null) !== 'success') {
            return $refuse($body['message'] ?? $body['error'] ?? 'The payment service returned an error ('.$response->status().').');
        }

        $amount = (float) ($data['amount'] ?? 0);
        $account = $data['account_number'] ?? $savings->account_number;
        $releaseCount = isset($data['release_txn_count']) ? (int) $data['release_txn_count'] : null;

        if (($data['outcome'] ?? null) === 'would_charge') {
            return $result(false, 'Assigning this terminal will debit the caution fee of ₦'.number_format($amount, 2)
                .' from the merchant\'s account '.$account
                .'. Tick "Confirm caution fee" and submit again to proceed.', $amount);
        }

        if (($data['outcome'] ?? null) === 'would_lock') {
            return $result(false, 'Assigning this terminal will lock the caution fee of ₦'.number_format($amount, 2)
                .' in the merchant\'s account '.$account.' until they have made '.$releaseCount
                .' transactions. Tick "Confirm caution fee" and submit again to proceed.', $amount, false, false, $releaseCount);
        }

        $outcome = $data['outcome'] ?? null;

        return $result(true, '', $amount, $outcome === 'charged', $outcome === 'locked', $releaseCount);
    }
}
