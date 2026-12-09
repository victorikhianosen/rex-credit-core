<?php

namespace App\Services\PublicLoan;

use App\Mail\ApplicationReceived;
use App\Models\LoanApplication;
use App\Services\Portal\BusinessLoanService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * The email an applicant gets when their application is received: what they applied for, the reference, and that
 * it is pending. Sent for every way in (the /loans pages, the website forms, the portal). A mail server that is
 * down never fails an application: the application is saved first and this only logs when it cannot send.
 */
class ApplicationReceipt
{
    public const LABELS = [
        'Public Sector' => 'Public Sector Loan',
        'Personal' => 'Personal Loan',
        'Corporate' => 'Corporate Loan',
        'Top-up' => 'Loan Top-up',
        'Renewal' => 'Loan Renewal',
    ];

    public function send(LoanApplication $application, ?string $temporaryPassword = null): bool
    {
        $email = trim((string) $application->email);
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $label = self::LABELS[$application->loan_type] ?? BusinessLoanService::TYPES[$application->loan_type] ?? ucfirst((string) $application->loan_type);
        $name = trim($application->first_name . ' ' . $application->last_name);

        $rows = [
            'Reference' => $application->reference,
            'Loan type' => $label,
            'Amount requested' => '₦' . number_format((float) $application->loan_amount, 2),
            'Duration' => $application->tenor ? $application->tenor . ' ' . ($application->tenor == 1 ? 'month' : 'months') : null,
            'Purpose' => $application->purpose,
            'Submitted' => ($application->created_at ?? now())->format('j F Y'),
            'Status' => 'Pending review',
        ];

        try {
            Mail::to($email)->send(new ApplicationReceived((string) $application->reference, $label, $name, array_filter($rows, fn ($v) => filled($v)), $temporaryPassword, $email));
        } catch (\Throwable $e) {
            Log::warning('Application receipt could not be emailed', ['application' => $application->id, 'error' => $e->getMessage()]);

            return false;
        }

        return true;
    }
}
