<?php

namespace App\Services\Notifications;

use App\Models\Borrower;
use App\Models\KycDocument;
use App\Scopes\CompanyScope;
use Illuminate\Support\Facades\Log;

/**
 * Emails a borrower the outcome of a KYC review — either the account-level KYC
 * status or a single KYC document. Sent through tribearcSendMail() so it follows
 * MAIL_PROVIDER and BCC like every other customer email.
 *
 * Each method returns a suffix for the admin's flash message describing what was sent.
 */
class KycNotificationService
{
    private const DOCUMENT_LABELS = [
        'valid_id'       => 'Valid ID',
        'nin_slip'       => 'NIN Slip',
        'utility_bill'   => 'Utility Bill',
        'bank_statement' => 'Bank Statement',
        'signature'      => 'Signature',
        'photo'          => 'Photo',
    ];

    public function notifyAccountDecision(Borrower $borrower): string
    {
        $isRejection = $borrower->kyc_status === 'rejected';
        $reviewedAt = now()->format('d M Y, h:i A');

        $view = $isRejection
            ? view('emails.kyc_rejected', [
                'customerName'    => $this->customerName($borrower),
                'rejectionReason' => (string) $borrower->rejection_reasons,
                'rejectedAt'      => $reviewedAt,
            ])
            : view('emails.kyc_approved', [
                'customerName' => $this->customerName($borrower),
                'approvedAt'   => $reviewedAt,
            ]);

        $subject = $isRejection
            ? 'Your KYC Verification Was Not Approved'
            : 'Your KYC Verification Has Been Approved';

        return $this->send($borrower, $isRejection ? 'rejection' : 'approval', $subject, $view->render());
    }

    public function notifyDocumentDecision(KycDocument $document): string
    {
        $borrower = Borrower::withoutGlobalScope(CompanyScope::class)->find($document->borrower_id);

        if (!$borrower) {
            Log::warning('KYC document email skipped: document has no borrower', [
                'document_id' => $document->id,
            ]);

            return ' No email was sent — this document is not linked to a customer.';
        }

        $isRejection = $document->status === 'rejected';
        $documentLabel = $this->documentLabel($document->document_type);

        $view = view($isRejection ? 'emails.kyc_document_rejected' : 'emails.kyc_document_approved', [
            'customerName'    => $this->customerName($borrower),
            'documentLabel'   => $documentLabel,
            'rejectionReason' => (string) $document->remarks,
            'reviewedAt'      => ($document->verified_at ?? now())->format('d M Y, h:i A'),
        ]);

        $subject = $isRejection
            ? "Your {$documentLabel} Was Not Approved"
            : "Your {$documentLabel} Has Been Approved";

        return $this->send($borrower, $isRejection ? 'rejection' : 'approval', $subject, $view->render());
    }

    private function send(Borrower $borrower, string $kind, string $subject, string $html): string
    {
        if (!filter_var($borrower->email, FILTER_VALIDATE_EMAIL)) {
            Log::warning("KYC {$kind} email skipped: borrower has no valid email", [
                'borrower_id' => $borrower->id,
            ]);

            return " No {$kind} email was sent — this customer has no valid email address on file.";
        }

        try {
            tribearcSendMail(config('app.name') . ' - ' . $subject, $html, $borrower->email);

            $article = $kind === 'approval' ? 'An' : 'A';

            return " {$article} {$kind} email has been queued for {$borrower->email}.";
        } catch (\Throwable $e) {
            Log::error("Failed to send KYC {$kind} email", [
                'borrower_id' => $borrower->id,
                'error'       => $e->getMessage(),
            ]);

            return " The {$kind} email could not be sent — please notify the customer directly.";
        }
    }

    private function customerName(Borrower $borrower): string
    {
        return trim($borrower->first_name . ' ' . $borrower->last_name) ?: 'Customer';
    }

    private function documentLabel(?string $type): string
    {
        return self::DOCUMENT_LABELS[$type] ?? ucwords(str_replace('_', ' ', (string) $type));
    }
}
