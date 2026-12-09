<?php

namespace App\Services\PublicLoan;

use App\Exceptions\ApplicantRejected;
use App\Mail\QuickFormRejected;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * What happens when a quick form is refused: an audit-log entry, and an email to the compliance address when one is
 * configured. The entry names the conflicting customer only by id, and the BVN is never written in full. A person who
 * keeps trying emails compliance once an hour, not on every attempt.
 */
class QuickFormRejections
{
    public function record(ApplicantRejected $rejection, string $email, array $form, string $loanType, ?Request $request = null): void
    {
        $request ??= request();
        $meta = [
            'reason' => $rejection->reason,
            'field' => $rejection->field,
            'verified_email' => $email,
            'phone' => $form['phone'] ?? null,
            'bvn' => $this->mask($form['bvn'] ?? null),
            'loan_type' => $loanType,
            'conflicting_borrower_id' => $rejection->conflictingBorrowerId,
            'ip' => $request->ip(),
        ];

        try {
            app(AuditLogService::class)->log([
                'action' => 'quick_form_rejected',
                'category' => 'loans',
                'severity' => 'medium',
                'company_id' => (int) config('rexcredit.company_id'),
                'subject_type' => 'borrower',
                'subject_id' => $rejection->conflictingBorrowerId,
                'message' => "Quick loan form refused ({$rejection->reason}) for {$email}",
                'meta' => $meta,
            ], $request);
        } catch (\Throwable $e) {
            Log::warning('Quick form rejection could not be audit-logged', ['error' => $e->getMessage()]);
        }

        $this->tellCompliance($rejection, $meta);
    }

    private function tellCompliance(ApplicantRejected $rejection, array $meta): void
    {
        $to = trim((string) config('rexcredit.compliance_email'));
        if ($to === '' || ! Cache::add('quick-form-rejected:' . sha1($meta['verified_email'] . '|' . $rejection->reason), 1, now()->addHour())) {
            return;
        }

        try {
            Mail::to($to)->send(new QuickFormRejected($rejection->reason, array_filter([
                'Reason' => str_replace('_', ' ', $rejection->reason),
                'Verified email' => $meta['verified_email'],
                'Phone entered' => $meta['phone'],
                'BVN entered' => $meta['bvn'],
                'Loan type' => $meta['loan_type'],
                'Conflicting customer id' => $meta['conflicting_borrower_id'] ? '#' . $meta['conflicting_borrower_id'] : null,
                'IP address' => $meta['ip'],
                'Time' => now()->toDateTimeString(),
            ], fn ($v) => filled($v))));
        } catch (\Throwable $e) {
            Log::warning('Compliance could not be emailed about a refused loan form', ['error' => $e->getMessage()]);
        }
    }

    private function mask(?string $bvn): ?string
    {
        $bvn = trim((string) $bvn);

        return $bvn === '' ? null : str_repeat('*', max(0, strlen($bvn) - 4)) . substr($bvn, -4);
    }
}
