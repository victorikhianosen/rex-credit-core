<?php

namespace App\Services;

use App\Models\Borrower;
use App\Models\BusinessApplication;
use App\Models\Savings;
use App\Scopes\CompanyScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Carries a business-account decision over to the merchant's borrower record.
 *
 * Merchants onboarded from the BRM dashboard are created as a pending borrower
 * holding a temporary PIN. The BRM dashboard no longer approves them itself, so
 * approving the business account here is what activates that borrower, emails
 * the login details, tells the onboarding BRM and records who approved.
 * Businesses that were not onboarded by a BRM are left untouched.
 *
 * The audit actions (merchant.approved / merchant.rejected) are the ones the
 * BRM dashboard reads back, e.g. for its "Approved By" column.
 */
class MerchantActivationService
{
    /** Deliberate restrictions that a business decision must never lift or overwrite. */
    private const RESTRICTED_STATUSES = ['inactive', 'blocked', 'pnd'];

    /**
     * Activate the merchant behind an approved business account.
     * Returns a suffix for the admin's flash message describing what happened.
     */
    public function activate(BusinessApplication $application, ?Request $request = null): string
    {
        $merchant = $this->pendingBrmMerchant($application);
        if (!$merchant) {
            return '';
        }

        $merchant->update(['status' => 'active']);

        app(AuditLogService::class)->log([
            'action'       => 'merchant.approved',
            'category'     => 'approval',
            'severity'     => 'medium',
            'message'      => 'Merchant ' . $this->merchantName($merchant) . ' approved and activated',
            'subject_type' => Borrower::class,
            'subject_id'   => $merchant->id,
            'company_id'   => $merchant->company_id,
            'meta'         => [
                'business_application_id' => $application->id,
                'approved_by_name'        => $this->reviewerName($request),
            ],
        ], $request);

        return ' The merchant has been activated.'
            . $this->sendLoginDetails($merchant)
            . $this->notifyBrm($merchant, $application);
    }

    /**
     * Mark the merchant behind a rejected business account as rejected, so it
     * leaves the BRM dashboard's pending lists.
     */
    public function reject(BusinessApplication $application, string $reason, ?Request $request = null): void
    {
        $merchant = $this->pendingBrmMerchant($application);
        if (!$merchant) {
            return;
        }

        $merchant->update(['status' => 'rejected']);

        app(AuditLogService::class)->log([
            'action'       => 'merchant.rejected',
            'category'     => 'approval',
            'severity'     => 'medium',
            'message'      => 'Merchant ' . $this->merchantName($merchant) . ' rejected: ' . $reason,
            'subject_type' => Borrower::class,
            'subject_id'   => $merchant->id,
            'company_id'   => $merchant->company_id,
            'meta'         => [
                'business_application_id' => $application->id,
                'reason'                  => $reason,
                'rejected_by_name'        => $this->reviewerName($request),
            ],
        ], $request);
    }

    /**
     * The BRM-onboarded merchant behind this application, if a business
     * decision should still change its status: has a parent BRM, is not staff,
     * and is neither already active nor deliberately restricted.
     */
    private function pendingBrmMerchant(BusinessApplication $application): ?Borrower
    {
        if (!$application->borrower_id) {
            return null;
        }

        $merchant = Borrower::withoutGlobalScope(CompanyScope::class)->find($application->borrower_id);
        if (!$merchant || !$merchant->borrower_parent_id) {
            return null;
        }

        $role = strtolower(trim((string) $merchant->getAttribute('role')));
        if ($role !== '' && $role !== 'merchant') {
            return null;
        }

        $status = strtolower(trim((string) $merchant->status));
        if ($status === 'active' || in_array($status, self::RESTRICTED_STATUSES, true)) {
            return null;
        }

        return $merchant;
    }

    private function sendLoginDetails(Borrower $merchant): string
    {
        if (!filter_var($merchant->email, FILTER_VALIDATE_EMAIL)) {
            return ' No login details were emailed — this merchant has no valid email address on file.';
        }

        // The BRM dashboard stores the temporary PIN encrypted in
        // borrowers.temp_password (same APP_KEY) until this email goes out.
        $storedPin = $merchant->getAttributes()['temp_password'] ?? null;

        try {
            // Legacy merchants (onboarded before the random-PIN change) have no
            // temp_password on file — their password was set to their BVN/NIN.
            $tempPassword = $storedPin
                ? Crypt::decryptString($storedPin)
                : ($merchant->getAttribute('id_value') ?: $merchant->bvn);

            if (!$tempPassword) {
                return ' No login details were emailed — send the merchant a password reset link instead.';
            }

            // Local only: surface the login details for manual testing. Never log
            // credentials in any other environment.
            if (app()->environment('local')) {
                Log::info('Merchant login details (local only)', [
                    'borrower_id'  => $merchant->id,
                    'username'     => $merchant->phone,
                    'tempPassword' => $tempPassword,
                ]);
            }

            $html = view('emails.merchant_account_approved', [
                'customerName' => $this->merchantName($merchant),
                'username'     => $merchant->phone,
                'tempPassword' => $tempPassword,
            ])->render();

            tribearcSendMail('Rex Merchant Account Creation', $html, $merchant->email);

            if ($storedPin) {
                DB::table('borrowers')->where('id', $merchant->id)->update(['temp_password' => null]);
            }

            return " Login details have been queued for {$merchant->email}.";
        } catch (\Throwable $e) {
            Log::error('Failed to send merchant login details', [
                'borrower_id' => $merchant->id,
                'error'       => $e->getMessage(),
            ]);

            return ' The login details email could not be sent — send the merchant a password reset link instead.';
        }
    }

    /** Tell the BRM who onboarded this merchant that it has been approved. */
    private function notifyBrm(Borrower $merchant, BusinessApplication $application): string
    {
        $brm = Borrower::withoutGlobalScope(CompanyScope::class)->find($merchant->borrower_parent_id);
        if (!$brm || !filter_var($brm->email, FILTER_VALIDATE_EMAIL)) {
            return '';
        }

        try {
            $accountNumber = Savings::withoutGlobalScope(CompanyScope::class)
                ->where('business_id', $application->id)
                ->where('account_type', 'business')
                ->whereNotNull('account_number')
                ->where('account_number', '!=', '')
                ->value('account_number');

            $html = view('emails.brm_merchant_approved', [
                'brmName'       => trim($brm->first_name . ' ' . $brm->last_name) ?: 'there',
                'merchantName'  => $this->merchantName($merchant),
                'businessName'  => $application->business_name ?: '—',
                'merchantPhone' => $merchant->phone,
                'accountNumber' => $accountNumber,
            ])->render();

            tribearcSendMail('Rex Merchant Approved: ' . ($application->business_name ?: $this->merchantName($merchant)), $html, $brm->email);

            return " The BRM has been notified at {$brm->email}.";
        } catch (\Throwable $e) {
            Log::error('Failed to notify BRM of merchant approval', [
                'borrower_id' => $merchant->id,
                'brm_id'      => $brm->id,
                'error'       => $e->getMessage(),
            ]);

            return '';
        }
    }

    private function merchantName(Borrower $merchant): string
    {
        return trim($merchant->first_name . ' ' . $merchant->last_name) ?: 'Customer';
    }

    private function reviewerName(?Request $request): ?string
    {
        $user = ($request ?: request())->user();

        return $user ? (trim($user->first_name . ' ' . $user->last_name) ?: $user->email) : null;
    }
}
